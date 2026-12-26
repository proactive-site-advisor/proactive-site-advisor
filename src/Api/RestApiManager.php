<?php

namespace ProactiveSiteAdvisor\Api;

use ProactiveSiteAdvisor\Abstracts\AbstractSingleton;
use ProactiveSiteAdvisor\Config\PrefixConfig;
use WP_REST_Response;
use WP_Error;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Manages REST API endpoint registration.
 *
 * @package ProactiveSiteAdvisor\Api
 * @since 1.3.0
 */
class RestApiManager extends AbstractSingleton
{
    /** REST API namespace */
    public const NAMESPACE = PrefixConfig::SLUG . '/v1';

    /** Registered controllers */
    private array $controllers = [];

    /** Register hooks. */
    public function register(): void
    {
        add_action('rest_api_init', [$this, 'registerRoutes']);
    }

    /** Add a controller. */
    public function addController(string $className): self
    {
        $this->controllers[] = $className;
        return $this;
    }

    /** Add multiple controllers. */
    public function addControllers(array $classNames): self
    {
        foreach ($classNames as $className) {
            $this->addController($className);
        }
        return $this;
    }

    /** Register all REST routes. */
    public function registerRoutes(): void
    {
        /**
         * Filter the REST API controllers.
         *
         * @param array $controllers
         * @since  1.3.0
         */
        $controllers = apply_filters('proactive_site_advisor_rest_controllers', $this->controllers);

        foreach ($controllers as $className) {
            if (class_exists($className)) {
                $controller = method_exists($className, 'instance') ? $className::instance() : new $className();
                $controller->registerRoutes();
            }
        }

        /**
         * Action fired after REST routes are registered.
         *
         * @param RestApiManager $manager
         * @since  1.3.0
         */
        do_action('proactive_site_advisor_rest_routes_registered', $this);
    }

    /** Get the API namespace. */
    public static function getNamespace(): string
    {
        /**
         * Filter the REST API namespace.
         *
         * @param string $namespace The namespace.
         */
        return apply_filters('proactive_site_advisor_rest_namespace', self::NAMESPACE);
    }

    /** Get the full URL to an endpoint. */
    public static function getEndpointUrl(string $endpoint): string
    {
        return rest_url(self::getNamespace() . '/' . ltrim($endpoint, '/'));
    }

    /** Check if REST request is authenticated. */
    public static function isAuthenticated(): bool
    {
        return is_user_logged_in();
    }

    /** Check if current user can manage options. */
    public static function canManage(): bool
    {
        return current_user_can('manage_options');
    }

    /** Create a standard success response. */
    public static function success($data = null, string $message = '', int $status = 200): WP_REST_Response
    {
        $response = [
            'success' => true,
        ];

        if ($message) {
            $response['message'] = $message;
        }

        if ($data !== null) {
            $response['data'] = $data;
        }

        return new WP_REST_Response($response, $status);
    }

    /** Create a standard error response. */
    public static function error(string $code, string $message, int $status = 400, $data = null): WP_Error
    {
        $errorData = ['status' => $status];

        if ($data !== null) {
            $errorData['data'] = $data;
        }

        return new WP_Error($code, $message, $errorData);
    }

    /** Get pagination parameters schema. */
    public static function getPaginationSchema(): array
    {
        return [
            'page'     => [
                'description'       => __('Current page of the collection.', 'proactive-site-advisor'),
                'type'              => 'integer',
                'default'           => 1,
                'minimum'           => 1,
                'sanitize_callback' => 'absint',
            ],
            'per_page' => [
                'description'       => __('Maximum number of items per page.', 'proactive-site-advisor'),
                'type'              => 'integer',
                'default'           => 10,
                'minimum'           => 1,
                'maximum'           => 100,
                'sanitize_callback' => 'absint',
            ],
        ];
    }

    /** Get search parameter schema. */
    public static function getSearchSchema(): array
    {
        return [
            'search' => [
                'description'       => __('Search term.', 'proactive-site-advisor'),
                'type'              => 'string',
                'sanitize_callback' => 'sanitize_text_field',
            ],
        ];
    }

    /** Get ordering parameters schema. */
    public static function getOrderingSchema(array $allowedOrderBy = ['id', 'date', 'title']): array
    {
        return [
            'orderby' => [
                'description'       => __('Sort collection by field.', 'proactive-site-advisor'),
                'type'              => 'string',
                'default'           => 'id',
                'enum'              => $allowedOrderBy,
                'sanitize_callback' => 'sanitize_text_field',
            ],
            'order'   => [
                'description'       => __('Order sort direction.', 'proactive-site-advisor'),
                'type'              => 'string',
                'default'           => 'desc',
                'enum'              => ['asc', 'desc'],
                'sanitize_callback' => 'sanitize_text_field',
            ],
        ];
    }
}