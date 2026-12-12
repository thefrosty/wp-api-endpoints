<?php

declare(strict_types=1);

/**
 * Plugin Name: Mailchimp Unsubscribe Endpoint
 * Plugin URI: https://github.com/thefrosty/wp-api-endpoints
 * Description: Endpoint for Mailchimp 'unsubscribe' webhook requests, protected by a shared secret.
 * Version: 1.2.0
 * License: MIT
 * Author: Austin Passy
 * Author URI: https://austin.passy.co
 *
 * Copy to wp-content/mu-plugins/, set MAILCHIMP_WEBHOOK_KEY in wp-config.php (or the environment), and give
 * Mailchimp the webhook URL https://example.com/mailchimp-unsub-api?key=<secret>.
 */

use Symfony\Component\HttpFoundation\Response;
use TheFrosty\WpApiEndpoints\AbstractApiEndpoint;

// Exit if accessed directly.
defined('ABSPATH') || exit;

if (AbstractApiEndpoint::isRequestFor('/mailchimp-unsub-api')) {
    /**
     * Class Mailchimp Unsub API Endpoint
     * Creates an endpoint for Mailchimp 'unsubscribe' requests.
     * Cuts the memory consumption and runtime of all remote requests.
     */
    (new readonly class (AbstractApiEndpoint::getRequest()) extends AbstractApiEndpoint {

        /**
         * Name of the wp-config.php constant (or environment variable) holding the shared secret that Mailchimp
         * sends as `?key=` on the webhook URL. Never commit the value.
         */
        private const string SECRET_NAME = 'MAILCHIMP_WEBHOOK_KEY';

        /**
         * Check the webhook key once plugins have loaded.
         */
        protected function setUp(): void
        {
            add_action('plugins_loaded', [$this, 'authorize']);
        }

        /**
         * Answer 401 unless the request carries the shared secret.
         */
        public function authorize(): void
        {
            $key = $this->getKey();
            $provided = $this->request->query->get('key');
            $provided = is_string($provided) ? $provided : '';

            // Fail closed when no secret is configured; compare in constant time.
            if ($key === '' || $provided === '' || !hash_equals($key, $provided)) {
                $this->sendResponse(
                    [
                        'status' => 'error',
                        'message' => 'You are not authorized.',
                    ],
                    Response::HTTP_UNAUTHORIZED
                );
            }
        }

        /**
         * For all Mailchimp webhook requests, we only need to load these plugins.
         * @return string[]
         */
        public function filterActivePlugins(): array
        {
            return [
                'my-mailchimp-handler/my-mailchimp-handler.php',
                'easy-digital-downloads/easy-digital-downloads.php',
            ];
        }

        /**
         * The shared secret, from the SECRET_NAME constant or the environment, or '' when neither is set.
         * @return string
         */
        private function getKey(): string
        {
            if (defined(self::SECRET_NAME)) {
                return (string)constant(self::SECRET_NAME);
            }

            return (string)getenv(self::SECRET_NAME);
        }
    });
}
