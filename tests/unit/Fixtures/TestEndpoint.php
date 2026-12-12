<?php

declare(strict_types=1);

namespace TheFrosty\Tests\WpApiEndpoints\Fixtures;

use Symfony\Component\HttpFoundation\JsonResponse;
use TheFrosty\WpApiEndpoints\AbstractApiEndpoint;
use function add_filter;

/**
 * Class TestEndpoint
 * A concrete endpoint for the tests: a fixed plugin list, a setUp() that leaves a trace, and public access to
 * createResponse()/sendResponse().
 * @package TheFrosty\Tests\WpApiEndpoints\Fixtures
 */
readonly class TestEndpoint extends AbstractApiEndpoint
{

    public const array PLUGINS = [
        'easy-digital-downloads/easy-digital-downloads.php',
        'edd-software-licensing/edd-software-licenses.php',
    ];
    public const string SETUP_HOOK = 'wp_api_endpoints_test_setup';

    /**
     * Only load the test plugins.
     * @return string[]
     */
    public function filterActivePlugins(): array
    {
        return self::PLUGINS;
    }

    /**
     * Public access to createResponse().
     * @param array $response
     * @param int $status
     * @return JsonResponse
     */
    public function response(array $response, int $status): JsonResponse
    {
        return $this->createResponse($response, $status);
    }

    /**
     * Public access to sendResponse().
     * @param array $response
     * @param int $status
     */
    public function send(array $response, int $status): never
    {
        $this->sendResponse($response, $status);
    }

    /**
     * Leave a trace that setUp() ran.
     */
    protected function setUp(): void
    {
        add_filter(self::SETUP_HOOK, '__return_true');
    }
}
