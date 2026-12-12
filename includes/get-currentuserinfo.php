<?php

declare(strict_types=1);

/**
 * Pluggable override for API endpoint requests only, loaded by AbstractApiEndpoint's constructor (once the endpoint's
 * path has matched). WordPress declares get_currentuserinfo() inside a function_exists() check after plugins load, so
 * declaring it first means ours is used instead of core's. The function_exists() check here only matters when core's
 * was already declared (e.g. an endpoint built after plugins loaded, or in tests), where redeclaring it would fatal.
 */

// Exit if accessed directly.
defined('ABSPATH') || exit;

if (!function_exists('get_currentuserinfo')) {
    /**
     * Override get_currentuserinfo to prevent a user query.
     * phpcs:disable
     * @return bool
     */
    function get_currentuserinfo(): bool
    {
        wp_set_current_user(0);
        return false;
    }
}
