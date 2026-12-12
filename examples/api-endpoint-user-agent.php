<?php

declare(strict_types=1);

/**
 * Plugin Name: Plugin Telemetry Endpoint
 * Plugin URI: https://github.com/thefrosty/wp-api-endpoints
 * Description: Endpoint for anonymous usage pings sent by your own plugins, only answered for their User-Agent.
 * Version: 1.0.0
 * License: MIT
 * Author: Austin Passy
 * Author URI: https://austin.passy.co
 *
 * Copy to wp-content/mu-plugins/. Your plugins send their pings to https://example.com/telemetry-api with a
 * User-Agent like "AcmePlugin/2.1.0; https://customer-site.com"; anything else is refused with 403 before WordPress
 * loads a single plugin.
 */

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use TheFrosty\WpApiEndpoints\AbstractApiEndpoint;

// Exit if accessed directly.
defined('ABSPATH') || exit;

if (AbstractApiEndpoint::isRequestFor('/telemetry-api')) {
    // Only our plugins may send telemetry.
    if (!str_starts_with((string)AbstractApiEndpoint::getRequest()->headers->get('User-Agent', ''), 'AcmePlugin/')) {
        new JsonResponse(['status' => 'error', 'message' => 'Forbidden.'], Response::HTTP_FORBIDDEN)->send();
        exit;
    }

    /**
     * Class Telemetry API Endpoint
     * Creates an endpoint for plugin telemetry pings.
     * The ping itself is stored by the plugin in the list below (on `init`, before `init:99` answers 400).
     */
    (new readonly class (AbstractApiEndpoint::getRequest()) extends AbstractApiEndpoint {

        /**
         * For all telemetry requests, we only need to load the plugin that stores them.
         * @return string[]
         */
        public function filterActivePlugins(): array
        {
            return [
                'acme-telemetry/acme-telemetry.php',
            ];
        }
    });
}
