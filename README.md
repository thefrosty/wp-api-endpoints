# WP API Endpoints

[![PHP from Packagist](https://img.shields.io/packagist/php-v/thefrosty/wp-api-endpoints.svg)]()
[![Latest Stable Version](https://img.shields.io/packagist/v/thefrosty/wp-api-endpoints.svg)](https://packagist.org/packages/thefrosty/wp-api-endpoints)
[![License](https://img.shields.io/packagist/l/thefrosty/wp-api-endpoints.svg)](https://packagist.org/packages/thefrosty/wp-api-endpoints)
![Build Status](https://github.com/thefrosty/wp-api-endpoints/actions/workflows/main.yml/badge.svg)

A base class for lightweight API endpoints in WordPress mu-plugins. Remote requests that hit an endpoint (license
checks, update checks, webhooks, plugin telemetry) don't need your whole site: for a matching request,
`AbstractApiEndpoint`

- loads **only the plugins you list** (filters `option_active_plugins`),
- disables WP-Cron (`DISABLE_WP_CRON`),
- skips the current user lookup (overrides the pluggable `get_currentuserinfo()`),
- removes every `widgets_init` callback,
- and answers `400 Bad Request` as JSON on `init:99` if nothing responded first.

That cuts the memory and runtime of each remote request a lot (roughly half, for the EDD Software Licensing endpoint
below). Every other request is untouched: the class is only instantiated when the request URI matches your endpoint's
path.

## Requirements

- PHP 8.4 or later
- WordPress 6.7 or later
- [thefrosty/wp-utilities](https://github.com/thefrosty/wp-utilities) v4 (installed with this package)

## Installation

```bash
composer require thefrosty/wp-api-endpoints:^1.0
```

The package is a `wordpress-muplugin`, so with `composer/installers` it lands in `wp-content/mu-plugins/api-endpoints/` (set by `extra.installer-name`).
WordPress doesn't load mu-plugins in subdirectories, and it doesn't need to: the classes come from your project's
Composer autoloader, which must be loaded before mu-plugins (e.g. from `wp-config.php`). What you add are your
**endpoint files**, in the root of `wp-content/mu-plugins/`.

This is a Composer-only package: there are no release zips, and it isn't meant to be installed by hand.

## Usage

An endpoint is one mu-plugin file that:

1. checks the path with `AbstractApiEndpoint::isRequestFor()`, so nothing happens on other requests, and
2. instantiates a (usually anonymous) `readonly` subclass with `AbstractApiEndpoint::getRequest()`, implementing
   `filterActivePlugins()`.

mu-plugins load before regular plugins, which is what lets the endpoint choose which plugins load. Something in the
loaded plugins then answers the request (on `init` or earlier) and exits; if nothing does, `init:99` answers 400.

### Example: EDD Software Licensing

Easy Digital Downloads Software Licensing answers license and update checks from every installed copy of your
products. Those requests only need EDD and Software Licensing, so `wp-content/mu-plugins/api-endpoint-edd-sl.php`:

```php
<?php

declare(strict_types=1);

/**
 * Plugin Name: EDD Software Licensing Endpoint
 * Description: Endpoint for Easy Digital Downloads Software Licensing add-on.
 */

use TheFrosty\WpApiEndpoints\AbstractApiEndpoint;

defined('ABSPATH') || exit;

if (AbstractApiEndpoint::isRequestFor('/edd-sl-api')) {
    (new readonly class (AbstractApiEndpoint::getRequest()) extends AbstractApiEndpoint {

        protected function setUp(): void
        {
            // Tell Software Licensing this is an API request.
            defined('EDD_SL_DOING_API') || define('EDD_SL_DOING_API', true);
            // Prevent the session query caused by EDD.
            defined('EDD_USE_PHP_SESSIONS') || define('EDD_USE_PHP_SESSIONS', true);
        }

        public function filterActivePlugins(): array
        {
            return [
                'easy-digital-downloads/easy-digital-downloads.php',
                'edd-software-licensing/edd-software-licenses.php',
            ];
        }
    });
}
```

Then point your products' updaters (e.g. `EDD_SL_Plugin_Updater`, or
[dwnload/EddSoftwareLicenseManager](https://github.com/dwnload/EddSoftwareLicenseManager)) at
`https://example.com/edd-sl-api` instead of the site root. Software Licensing reads the `edd_action` parameter as
usual and responds before `init:99`.

### Example: refuse unknown clients early

Checks that don't need WordPress at all can run before the endpoint is built. Here only your own plugins (sending a
`User-Agent` like `AcmePlugin/2.1.0`) may post telemetry pings; anything else gets a `403` before a single plugin loads:

```php
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use TheFrosty\WpApiEndpoints\AbstractApiEndpoint;

if (AbstractApiEndpoint::isRequestFor('/telemetry-api')) {
    if (!str_starts_with((string)AbstractApiEndpoint::getRequest()->headers->get('User-Agent', ''), 'AcmePlugin/')) {
        new JsonResponse(['status' => 'error', 'message' => 'Forbidden.'], Response::HTTP_FORBIDDEN)->send();
        exit;
    }

    (new readonly class (AbstractApiEndpoint::getRequest()) extends AbstractApiEndpoint {
        public function filterActivePlugins(): array
        {
            return ['acme-telemetry/acme-telemetry.php'];
        }
    });
}
```

### Example: webhook with a shared secret

Use `setUp()` to add hooks, and `sendResponse()` to answer with a status code and exit. This one answers
`401 Unauthorized` unless the webhook carries the secret from `MAILCHIMP_WEBHOOK_KEY` (a `wp-config.php` constant or
an environment variable):

```php
use Symfony\Component\HttpFoundation\Response;
use TheFrosty\WpApiEndpoints\AbstractApiEndpoint;

if (AbstractApiEndpoint::isRequestFor('/mailchimp-unsub-api')) {
    (new readonly class (AbstractApiEndpoint::getRequest()) extends AbstractApiEndpoint {

        protected function setUp(): void
        {
            add_action('plugins_loaded', [$this, 'authorize']);
        }

        public function authorize(): void
        {
            $key = defined('MAILCHIMP_WEBHOOK_KEY') ? (string)MAILCHIMP_WEBHOOK_KEY : (string)getenv('MAILCHIMP_WEBHOOK_KEY');
            $provided = $this->request->query->get('key');

            // Fail closed when no secret is configured; compare in constant time.
            if ($key === '' || !is_string($provided) || !hash_equals($key, $provided)) {
                $this->sendResponse(
                    ['status' => 'error', 'message' => 'You are not authorized.'],
                    Response::HTTP_UNAUTHORIZED
                );
            }
        }

        public function filterActivePlugins(): array
        {
            return ['my-mailchimp-handler/my-mailchimp-handler.php'];
        }
    });
}
```

Complete, copyable versions of all three are in [`examples/`](examples).

## API

`TheFrosty\WpApiEndpoints\AbstractApiEndpoint` (an `abstract readonly` class):

| Member                                                   | Description                                                                                                                      |
|----------------------------------------------------------|----------------------------------------------------------------------------------------------------------------------------------|
| `static getRequest(): Request`                           | The current Symfony `Request`, created from the globals once and shared by every endpoint.                                       |
| `static isRequestFor(string $path, ?Request $r): bool`   | Whether the request URI contains `$path` (case-insensitive). False without a `REQUEST_URI` (WP-CLI, cron) or for an empty path.   |
| `abstract filterActivePlugins(): string[]`               | The plugins to load, as paths relative to the plugins directory (`plugin-dir/plugin-file.php`).                                 |
| `protected setUp(): void`                                | Endpoint setup (constants, hooks). Runs in the constructor, before the shared hooks are added.                                  |
| `protected disableCurrentUser(): bool`                   | Return `false` to keep WordPress' `get_currentuserinfo()` for an endpoint that needs the logged-in user. Default `true`.          |
| `protected createResponse(array $data, int $status)`     | A prepared `JsonResponse` with the status on it.                                                                                 |
| `protected sendResponse(array $data, int $status): never`| Sends the JSON response and exits (throws wp-utilities' `TerminationException` under PHPUnit instead).                           |
| `disableWidgets(): void` / `throwApiError(): void`       | The `after_setup_theme` and `init:99` callbacks.                                                                                 |
| `protected Request $request`                             | The request the endpoint was built with.                                                                                         |

### Things to know

- **Endpoint files must be in the root of `wp-content/mu-plugins/`** (or loaded from one there), so they run before
  regular plugins load.
- `filterActivePlugins()` replaces the active plugins list, so a listed plugin loads for the endpoint even if it's
  been deactivated. Keep the list to plugins that are installed.
- On multisite, network-activated plugins (`active_sitewide_plugins`) still load.
- `DISABLE_WP_CRON` is only defined if it isn't already.
- The path match is a substring match: pick paths that can't appear in ordinary URLs (`/edd-sl-api`, not `/api`).

## Development

```bash
composer tests            # PHPCS (changed files) + PHPUnit
composer phpunit          # PHPUnit only
composer phpunit:coverage # with coverage (fails under 90%)
composer phpcs:fix        # PHPCBF
composer refactor         # Rector (composer test:refactor to dry-run)
```

PHPUnit uses the WordPress test suite (`wp-phpunit/wp-phpunit`) and needs a MySQL database, by default `wordpress_test`
on `127.0.0.1` as `root`/`root` (see `tests/wp-tests-config.php`):

```bash
docker run --restart unless-stopped -p 3306:3306 -e MYSQL_ROOT_PASSWORD=root -e MYSQL_DATABASE=wordpress_test mysql:8.4 --mysql-native-password=ON
```

## Credits

The EDD Software Licensing endpoint is originally by [Danny van Kooten](https://github.com/dannyvankooten/).
