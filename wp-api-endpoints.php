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

// Exit if accessed directly.
defined('ABSPATH') || exit;

// Nothing to load: this is a Composer-only package, autoloaded by the project (TheFrosty\WpApiEndpoints).
