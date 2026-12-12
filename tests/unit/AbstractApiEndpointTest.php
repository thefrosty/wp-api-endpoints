<?php

declare(strict_types=1);

namespace TheFrosty\Tests\WpApiEndpoints;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use TheFrosty\Tests\WpApiEndpoints\Fixtures\CurrentUserEndpoint;
use TheFrosty\Tests\WpApiEndpoints\Fixtures\TestEndpoint;
use TheFrosty\WpApiEndpoints\AbstractApiEndpoint;
use function add_action;
use function apply_filters;
use function defined;
use function function_exists;
use function get_option;
use function has_action;
use function has_filter;
use function json_encode;
use function uniqid;

/**
 * Class AbstractApiEndpointTest
 * @package TheFrosty\Tests\WpApiEndpoints
 */
#[CoversClass(AbstractApiEndpoint::class)]
class AbstractApiEndpointTest extends TestCase
{

    /**
     * The request is created once and shared.
     */
    public function testGetRequestIsShared(): void
    {
        $this->assertInstanceOf(Request::class, AbstractApiEndpoint::getRequest());
        $this->assertSame(AbstractApiEndpoint::getRequest(), AbstractApiEndpoint::getRequest());
    }

    /**
     * Request URIs and whether they're for ENDPOINT_PATH.
     * @return array<string, array{string, bool}>
     */
    public static function requestUriProvider(): array
    {
        return [
            'exact path' => ['/edd-sl-api', true],
            'with query string' => ['/edd-sl-api?edd_action=check_license', true],
            'different case' => ['/EDD-SL-API', true],
            'other path' => ['/shop/', false],
            'site root' => ['/', false],
        ];
    }

    /**
     * isRequestFor() matches the path anywhere in the URI, case-insensitively.
     * @param string $uri
     * @param bool $expected
     */
    #[DataProvider('requestUriProvider')]
    public function testIsRequestFor(string $uri, bool $expected): void
    {
        $this->assertSame($expected, AbstractApiEndpoint::isRequestFor(self::ENDPOINT_PATH, $this->createRequest($uri)));
    }

    /**
     * No REQUEST_URI (WP-CLI, system cron) never matches.
     */
    public function testIsRequestForWithoutRequestUri(): void
    {
        $request = $this->createRequest();
        $request->server->remove('REQUEST_URI');

        $this->assertFalse(AbstractApiEndpoint::isRequestFor(self::ENDPOINT_PATH, $request));
    }

    /**
     * An empty path would match every URI, so it never matches.
     */
    public function testIsRequestForEmptyPath(): void
    {
        $this->assertFalse(AbstractApiEndpoint::isRequestFor('', $this->createRequest()));
    }

    /**
     * Without a request argument, the shared request is used.
     */
    public function testIsRequestForDefaultsToSharedRequest(): void
    {
        $this->assertFalse(AbstractApiEndpoint::isRequestFor('/wp-api-endpoints-' . uniqid()));
    }

    /**
     * The constructor disables WP-Cron, runs setUp() and registers the shared hooks.
     */
    public function testConstructorRegistersHooks(): void
    {
        $endpoint = $this->createEndpoint();

        $this->assertTrue(defined('DISABLE_WP_CRON'));
        $this->assertTrue(apply_filters(TestEndpoint::SETUP_HOOK, false));
        $this->assertSame(10, has_filter('option_active_plugins', [$endpoint, 'filterActivePlugins']));
        $this->assertSame(10, has_action('after_setup_theme', [$endpoint, 'disableWidgets']));
        $this->assertSame(99, has_action('init', [$endpoint, 'throwApiError']));
    }

    /**
     * The get_currentuserinfo() override loads without redeclaring core's (already declared under the test suite).
     */
    public function testCurrentUserOverrideLoads(): void
    {
        $this->createEndpoint();

        $this->assertTrue(function_exists('get_currentuserinfo'));
    }

    /**
     * An endpoint can keep the current user lookup and still gets the shared hooks.
     */
    public function testDisableCurrentUserCanBeTurnedOff(): void
    {
        $endpoint = new CurrentUserEndpoint($this->createRequest());

        $this->assertSame(99, has_action('init', [$endpoint, 'throwApiError']));
    }

    /**
     * Only the endpoint's plugins are active for its requests.
     */
    public function testFilterActivePlugins(): void
    {
        $this->createEndpoint();

        $this->assertSame(TestEndpoint::PLUGINS, get_option('active_plugins'));
    }

    /**
     * All widgets_init callbacks are removed.
     */
    public function testDisableWidgets(): void
    {
        add_action('widgets_init', '__return_true');
        $this->assertNotFalse(has_action('widgets_init'));

        $this->createEndpoint()->disableWidgets();

        $this->assertFalse(has_action('widgets_init'));
    }

    /**
     * The JSON response carries its own status and body.
     */
    public function testCreateResponse(): void
    {
        $data = ['status' => 'error', 'message' => 'You are not authorized.'];
        $response = $this->createEndpoint()->response($data, Response::HTTP_UNAUTHORIZED);

        $this->assertSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
        $this->assertSame('application/json', $response->headers->get('Content-Type'));
        $this->assertSame(json_encode($data), $response->getContent());
    }

    /**
     * sendResponse() outputs the JSON body and ends the request.
     */
    public function testSendResponse(): void
    {
        $data = ['status' => 'success'];
        $endpoint = $this->createEndpoint();

        $output = $this->captureTermination(static fn() => $endpoint->send($data, Response::HTTP_OK));

        $this->assertSame(json_encode($data), $output);
    }

    /**
     * A request nothing answered by init:99 gets an error response.
     */
    public function testThrowApiError(): void
    {
        $endpoint = $this->createEndpoint();

        $output = $this->captureTermination(static fn() => $endpoint->throwApiError());

        $this->assertSame(json_encode(['status' => 'error', 'message' => 'Something went wrong.']), $output);
    }
}
