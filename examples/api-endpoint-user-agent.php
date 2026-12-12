<?php

declare(strict_types=1);

/**
 * Plugin Name: Custom Login Checkin Endpoint
 * Plugin URI: https://github.com/thefrosty/wp-api-endpoints
 * Description: Endpoint for Custom Login tracking 'checkin', only answered for the plugin's own User-Agent.
 * Version: 1.1.0
 * License: MIT
 * Author: Austin Passy
 * Author URI: https://austin.passy.co
 *
 * Copy to wp-content/mu-plugins/. Requests to /cl-checkin-api from any other User-Agent are refused before
 * WordPress loads a single plugin.
 */

use TheFrosty\WpApiEndpoints\AbstractApiEndpoint;

// Exit if accessed directly.
defined('ABSPATH') || exit;

if (AbstractApiEndpoint::isRequestFor('/cl-checkin-api')) {
    // Only the Custom Login plugin may check in.
    if (stripos((string)AbstractApiEndpoint::getRequest()->headers->get('User-Agent', ''), 'CustomLogin') === false) {
        die('Error: illegal api call.');
    }

    /**
     * Class CL Checkin API Endpoint
     * Creates an endpoint for Custom Login tracking 'checkin' requests.
     * The check-in itself is handled by a plugin in the list below (on `init`, before `init:99` answers 400).
     */
    (new readonly class (AbstractApiEndpoint::getRequest()) extends AbstractApiEndpoint {

        /**
         * For all Custom Login check-in requests, we only need to load these plugins.
         * @return string[]
         */
        public function filterActivePlugins(): array
        {
            return [
                'my-checkin-handler/my-checkin-handler.php',
                'easy-digital-downloads/easy-digital-downloads.php',
            ];
        }
    });
}
