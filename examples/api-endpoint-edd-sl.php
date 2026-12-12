<?php

declare(strict_types=1);

/**
 * Plugin Name: EDD Software Licensing Endpoint
 * Plugin URI: https://github.com/thefrosty/wp-api-endpoints
 * Description: Endpoint for Easy Digital Downloads Software Licensing add-on.
 * Version: 1.1.0
 * License: GPL version 2 or any later version
 * Author: Danny van Kooten
 * Author URI: https://github.com/dannyvankooten/
 *
 * Copy to wp-content/mu-plugins/ and point your products' updaters at https://example.com/edd-sl-api.
 */

use TheFrosty\WpApiEndpoints\AbstractApiEndpoint;

// Exit if accessed directly.
defined('ABSPATH') || exit;

if (AbstractApiEndpoint::isRequestFor('/edd-sl-api')) {
    /**
     * Class EDD SL API Endpoint
     * Creates an endpoint for EDD Software Licensing requests.
     * Halves the memory consumption and runtime of all remote requests.
     */
    (new readonly class (AbstractApiEndpoint::getRequest()) extends AbstractApiEndpoint {

        /**
         * Set the EDD SL constants.
         */
        protected function setUp(): void
        {
            // Set constant to use later on.
            defined('EDD_SL_DOING_API') || define('EDD_SL_DOING_API', true);

            // Prevent session query caused by EDD.
            defined('EDD_USE_PHP_SESSIONS') || define('EDD_USE_PHP_SESSIONS', true);
        }

        /**
         * For all requests to the EDD SL API, we only need to load Easy Digital Downloads + Software Licensing.
         * @return string[]
         */
        public function filterActivePlugins(): array
        {
            return [
                'easy-digital-downloads/easy-digital-downloads.php',
                'edd-software-licensing/edd-software-licenses.php',
            ];
        }
    });
}
