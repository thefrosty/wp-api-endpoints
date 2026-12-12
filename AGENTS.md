# AGENTS.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Package Overview

WP API Endpoints is a `wordpress-muplugin` Composer package holding `AbstractApiEndpoint`, the base class for
lightweight API endpoints defined in a project's mu-plugins. For a request whose URI matches the endpoint's path, it
filters `option_active_plugins` down to the endpoint's list, defines `DISABLE_WP_CRON`, overrides the pluggable
`get_currentuserinfo()`, removes `widgets_init` callbacks, and answers `400` JSON on `init:99`. It was moved out of
`Frosty-Media/frosty.media` (`wp-content/mu-plugins/api-endpoints/`) so other projects can use it.

## Development Commands

```bash
# Run all tests (PHP_CodeSniffer + PHPUnit)
composer tests

# Run PHP_CodeSniffer only (lints the files changed against the default branch, or $CHANGED_FILES)
composer phpcs

# Run PHP Code Beautifier and Fixer only
composer phpcs:fix

# Run PHPUnit only
composer phpunit

# Run PHPUnit with HTML coverage report (fails under 90%)
composer phpunit:coverage

# Run Rector (use "composer test:refactor" to dry-run first)
composer refactor
```

The `phpcs.sh`/`phpcbf.sh` scripts come from the `thefrosty/wp-utilities-dev` dev dependency (`vendor/bin`).

## Code Structure

| Path                                | Purpose                                                                                     |
|-------------------------------------|---------------------------------------------------------------------------------------------|
| `src/AbstractApiEndpoint.php`       | The base class (`TheFrosty\WpApiEndpoints`), an `abstract readonly class`                    |
| `includes/get-currentuserinfo.php`  | Global `get_currentuserinfo()` override, required by the constructor (guarded)              |
| `wp-api-endpoints.php`              | mu-plugin header; loads the bundled `vendor/autoload.php` for release-zip installs only     |
| `examples/`                         | Copyable endpoint mu-plugins (EDD Software Licensing, User-Agent check, webhook secret)     |

- The class is `readonly`, so it can't have static properties: `getRequest()` caches the request in a static local.
  `isRequestFor()` takes an optional `Request` so it can be tested without that cache.
- `sendResponse()` ends with wp-utilities' `exitOrThrow()`, which throws `TerminationException` under PHPUnit.
- Keep the public/protected API backward compatible; consumers define anonymous subclasses in their mu-plugins.

## Testing

Unit tests in `tests/unit/` use `WP_UnitTestCase` with the `TheFrosty\Tests\WpApiEndpoints\TestCase` base class.
`tests/unit/Fixtures/TestEndpoint.php` is a concrete endpoint that exposes `createResponse()`/`sendResponse()`;
`TestCase::captureTermination()` captures a response's output and asserts it ended the request.

Make sure docker is running, and has a database container like "mysql:8.4", or "mariadb:11.5". To check running
containers use the command `docker ps`. If no database is running, run the following command:
`docker run --restart unless-stopped -p 3306:3306 -e MYSQL_ROOT_PASSWORD=root -e MYSQL_DATABASE=wordpress_test mysql:8.4 --mysql-native-password=ON`

## Coding Standards

- PHP 8.4+ with strict types
- PSR-12 formatting
- WordPress coding standards (via WPCS)
- Slevomat coding standards (additional rules)
- Constants in alphabetical order; no magic numbers/strings where a class constant exists (e.g. `Response::HTTP_*`)
- Run `composer phpcs` to validate, `composer phpcs:fix` to auto-fix

## Dependencies

- `thefrosty/wp-utilities` (v4) - `exitOrThrow()`
- `symfony/http-foundation` - Request and JsonResponse
- `thefrosty/wp-utilities-dev` (dev) - Shared lint scripts and the `ci-setup`/`typos` GitHub Actions

## GitHub Workflows

- `main.yml` - CI tests (PHP_CodeSniffer on PHP 8.4 and 8.5, PHPUnit, Codecov coverage)
- `publish.yml` - Build release zip (with `vendor/`) on GitHub releases
- `security.yml` - PHP security checker
- `typos.yml` - Typos check
