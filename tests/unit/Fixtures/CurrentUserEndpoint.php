<?php

declare(strict_types=1);

namespace TheFrosty\Tests\WpApiEndpoints\Fixtures;

/**
 * Class CurrentUserEndpoint
 * An endpoint that keeps WordPress' get_currentuserinfo().
 * @package TheFrosty\Tests\WpApiEndpoints\Fixtures
 */
readonly class CurrentUserEndpoint extends TestEndpoint
{

    /**
     * Keep the current user lookup.
     * @return bool
     */
    protected function disableCurrentUser(): bool
    {
        return false;
    }
}
