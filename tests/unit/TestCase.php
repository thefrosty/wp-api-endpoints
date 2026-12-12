<?php

declare(strict_types=1);

namespace TheFrosty\Tests\WpApiEndpoints;

use Symfony\Component\HttpFoundation\Request;
use TheFrosty\Tests\WpApiEndpoints\Fixtures\TestEndpoint;
use TheFrosty\WpUtilities\Exceptions\TerminationException;
use WP_UnitTestCase;
use function ob_get_clean;
use function ob_start;

/**
 * Class TestCase
 * @package TheFrosty\Tests\WpApiEndpoints
 */
abstract class TestCase extends WP_UnitTestCase
{

    public const string ENDPOINT_PATH = '/edd-sl-api';

    /**
     * A request for the given URI.
     * @param string $uri
     * @return Request
     */
    protected function createRequest(string $uri = self::ENDPOINT_PATH): Request
    {
        return Request::create($uri);
    }

    /**
     * A TestEndpoint for a request to ENDPOINT_PATH.
     * @return TestEndpoint
     */
    protected function createEndpoint(): TestEndpoint
    {
        return new TestEndpoint($this->createRequest());
    }

    /**
     * Run a callback that sends a response and exits (exitOrThrow() throws under PHPUnit), and return its output.
     * @param callable $callback
     * @return string
     */
    protected function captureTermination(callable $callback): string
    {
        $terminated = false;
        ob_start();
        try {
            $callback();
        } catch (TerminationException) {
            $terminated = true;
        } finally {
            $output = (string)ob_get_clean();
        }

        $this->assertTrue($terminated, 'Expected the response to end the request.');

        return $output;
    }
}
