<?php

declare(strict_types=1);

namespace TheFrosty\WpApiEndpoints;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use function add_action;
use function add_filter;
use function define;
use function defined;
use function dirname;
use function is_string;
use function remove_all_actions;
use function stripos;
use function TheFrosty\WpUtilities\exitOrThrow;

/**
 * Class AbstractApiEndpoint
 * Shared base for lightweight API endpoints loaded from mu-plugins. For a matching request it disables WP-Cron,
 * loads only the plugins the endpoint needs, skips widgets, skips the current user lookup, and answers
 * `400 Bad Request` on `init:99` if nothing responded first.
 * @package TheFrosty\WpApiEndpoints
 */
abstract readonly class AbstractApiEndpoint
{

    /**
     * Constructor.
     * @param Request $request
     */
    public function __construct(protected Request $request)
    {
        // Disable cron jobs for this request.
        defined('DISABLE_WP_CRON') || define('DISABLE_WP_CRON', true);

        // Declare get_currentuserinfo() before WordPress does, so no user is queried.
        if ($this->disableCurrentUser()) {
            require_once dirname(__DIR__) . '/includes/get-currentuserinfo.php';
        }

        $this->setUp();

        // Filter active plugins.
        add_filter('option_active_plugins', [$this, 'filterActivePlugins']);

        // Disable loading of any widgets.
        add_action('after_setup_theme', [$this, 'disableWidgets']);

        // Throw an error if a result hasn't been returned on init:99.
        add_action('init', [$this, 'throwApiError'], 99);
    }

    /**
     * The current request, created from the globals once and shared by every endpoint.
     * @return Request
     */
    public static function getRequest(): Request
    {
        static $request = null;
        $request ??= Request::createFromGlobals();

        return $request;
    }

    /**
     * Is the request for this endpoint's path? (`REQUEST_URI` is missing under WP-CLI and system cron, so it's cast
     * to a string.) An empty path never matches.
     * @param string $path e.g. '/edd-sl-api'.
     * @param Request|null $request Defaults to the current request.
     * @return bool
     */
    public static function isRequestFor(string $path, ?Request $request = null): bool
    {
        if ($path === '') {
            return false;
        }

        $uri = ($request ?? self::getRequest())->server->get('REQUEST_URI', '');

        return is_string($uri) && stripos($uri, $path) !== false;
    }

    /**
     * The only plugins to load for this endpoint's requests (paths relative to the plugins directory).
     * @return string[]
     */
    abstract public function filterActivePlugins(): array;

    /**
     * Disable all widgets.
     */
    public function disableWidgets(): void
    {
        remove_all_actions('widgets_init');
    }

    /**
     * By now, the API should have sent a response and died.
     * If the request reaches this hook callback, die.
     */
    public function throwApiError(): void
    {
        $this->sendResponse(
            [
                'status' => 'error',
                'message' => 'Something went wrong.',
            ],
            Response::HTTP_BAD_REQUEST
        );
    }

    /**
     * Endpoint-specific setup (constants, extra hooks). Runs in the constructor, before the shared hooks.
     */
    protected function setUp(): void
    {
    }

    /**
     * Whether to override get_currentuserinfo() so this request never looks up a user. Return false for an endpoint
     * that needs the logged-in user.
     * @return bool
     */
    protected function disableCurrentUser(): bool
    {
        return true;
    }

    /**
     * Build the JSON response for this request.
     * The status has to be on the JsonResponse itself: send() emits its own status line, which would replace any
     * status header sent before it (JsonResponse defaults to 200).
     * @param array $response
     * @param int $status A `Response::HTTP_*` status code.
     * @return JsonResponse
     */
    protected function createResponse(array $response, int $status = Response::HTTP_OK): JsonResponse
    {
        return new JsonResponse($response, $status)->prepare($this->request);
    }

    /**
     * Send a JSON response with its HTTP status and exit.
     * @param array $response
     * @param int $status A `Response::HTTP_*` status code.
     */
    protected function sendResponse(array $response, int $status = Response::HTTP_OK): never
    {
        $this->createResponse($response, $status)->send();
        exitOrThrow();
    }
}
