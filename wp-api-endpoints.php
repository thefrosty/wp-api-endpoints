<?php

declare(strict_types=1);

/**
 * Plugin Name: WP API Endpoints
 * Plugin URI: https://github.com/thefrosty/wp-api-endpoints
 * Description: A base class for lightweight API endpoints loaded from mu-plugins: each request loads only the plugins it needs.
 * Version: 1.0.0
 * Requires PHP: 8.4
 * License: MIT
 * Author: Austin Passy
 * Author URI: https://austin.passy.co
 */

use TheFrosty\WpApiEndpoints\AbstractApiEndpoint;

// Exit if accessed directly.
defined('ABSPATH') || exit;

// Composer installs are autoloaded by the project; a release zip bundles its own vendor/.
if (!class_exists(AbstractApiEndpoint::class) && is_readable(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
}
