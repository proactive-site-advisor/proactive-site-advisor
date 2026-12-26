<?php

namespace ProactiveSiteAdvisor\Abstracts;

use ProactiveSiteAdvisor\Api\RestApiManager;
use WP_REST_Controller;
use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Base class for REST API controllers.
 *
 * @package ProactiveSiteAdvisor\Abstracts
 * @version 1.3.0
 */
abstract class AbstractRestController extends WP_REST_Controller
{
    /**
     * Endpoint namespace
     *
     * @var string
     */
    protected $namespace;

    /**
     * Endpoint base path
     *
     * @var string
     */
    protected $rest_base;

    /** Constructor. */
    public function __construct()
    {
        $this->namespace = RestApiManager::getNamespace();
    }

    /** Register routes. Override in child class. */
    abstract public function registerRoutes(): void;

    /** Check if the request has read permission.
     *
     * @param WP_REST_Request $request Request object.
     */
    public function get_items_permissions_check($request): bool
    {
        return true;
    }

    /**
     * Check if the request has read permission for a single item.
     *
     * @param WP_REST_Request $request Request object.
     */
    public function get_item_permissions_check($request): bool
    {
        return $this->get_items_permissions_check($request);
    }

    /**
     * Check if the request has create permission.
     *
     * @param WP_REST_Request $request Request object.
     * @return bool|WP_Error
     */
    public function create_item_permissions_check($request)
    {
        if (!is_user_logged_in()) {
            return $this->unauthorizedError();
        }

        if (!current_user_can('manage_options')) {
            return $this->forbiddenError();
        }

        return true;
    }

    /**
     * Check if the request has update permission.
     *
     * @param WP_REST_Request $request Request object.
     * @return bool|WP_Error
     */
    public function update_item_permissions_check($request)
    {
        return $this->create_item_permissions_check($request);
    }

    /**
     * Check if the request has delete permission.
     *
     * @param WP_REST_Request $request Request object.
     * @return bool|WP_Error
     */
    public function delete_item_permissions_check($request)
    {
        return $this->create_item_permissions_check($request);
    }

    /**
     * Create a success response.
     *
     * @param mixed $data Response data.
     * @param string $message
     * @param int $status
     * @return WP_REST_Response
     */
    protected function success($data = null, string $message = '', int $status = 200): WP_REST_Response
    {
        return RestApiManager::success($data, $message, $status);
    }

    /**
     * Create an error response.
     *
     * @param string $code Error code.
     * @param string $message Error message.
     * @param int $status HTTP status code.
     * @param mixed $data Additional data.
     * @return WP_Error
     */
    protected function error(string $code, string $message, int $status = 400, $data = null): WP_Error
    {
        return RestApiManager::error($code, $message, $status, $data);
    }

    /** Create a not found error. */
    protected function notFoundError(string $message = ''): WP_Error
    {
        return $this->error(
            'not_found',
            $message ?: __('Resource not found.', 'proactive-site-advisor'),
            404
        );
    }

    /** Create an unauthorized error. */
    protected function unauthorizedError(string $message = ''): WP_Error
    {
        return $this->error(
            'unauthorized',
            $message ?: __('You must be logged in to access this resource.', 'proactive-site-advisor'),
            401
        );
    }

    /** Create a forbidden error. */
    protected function forbiddenError(string $message = ''): WP_Error
    {
        return $this->error(
            'forbidden',
            $message ?: __('You do not have permission to access this resource.', 'proactive-site-advisor'),
            403
        );
    }

    /** Create a validation error. */
    protected function validationError(string $message = '', array $errors = []): WP_Error
    {
        return $this->error(
            'validation_error',
            $message ?: __('Validation failed.', 'proactive-site-advisor'),
            422,
            ['errors' => $errors]
        );
    }

    /** Create a server error. */
    protected function serverError(string $message = ''): WP_Error
    {
        return $this->error(
            'server_error',
            $message ?: __('An unexpected error occurred.', 'proactive-site-advisor'),
            500
        );
    }

    /** Get pagination parameters from request. */
    protected function getPagination(WP_REST_Request $request): array
    {
        return [
            'page'     => (int)$request->get_param('page') ?: 1,
            'per_page' => (int)$request->get_param('per_page') ?: 10,
        ];
    }

    /** Get ordering parameters from request. */
    protected function getOrdering(
        WP_REST_Request $request,
        string          $defaultOrderBy = 'id',
        string          $defaultOrder = 'desc'
    ): array
    {
        return [
            'orderby' => $request->get_param('orderby') ?: $defaultOrderBy,
            'order'   => strtoupper($request->get_param('order') ?: $defaultOrder),
        ];
    }

    /** Create a paginated response. */
    protected function paginatedResponse(array $items, int $total, int $page, int $perPage): WP_REST_Response
    {
        $totalPages = ceil($total / $perPage);

        $response = new WP_REST_Response([
            'success' => true,
            'data'    => $items,
            'meta'    => [
                'total'       => $total,
                'page'        => $page,
                'per_page'    => $perPage,
                'total_pages' => $totalPages,
            ],
        ]);

        $response->header('X-WP-Total', $total);
        $response->header('X-WP-TotalPages', $totalPages);

        return $response;
    }

    /**
     * Validate required fields.
     * @return true|WP_Error
     */
    protected function validateRequired(WP_REST_Request $request, array $fields)
    {
        $errors = [];

        foreach ($fields as $field) {
            $value = $request->get_param($field);

            if ($value === null || $value === '') {
                $errors[$field] = sprintf(
                /* translators: %s: field name */
                    __('%s is required.', 'proactive-site-advisor'),
                    $field
                );
            }
        }

        if (!empty($errors)) {
            return $this->validationError(__('Validation failed.', 'proactive-site-advisor'), $errors);
        }

        return true;
    }

    /** Get the ID parameter from request. */
    protected function getId(WP_REST_Request $request, string $param = 'id'): int
    {
        return (int)$request->get_param($param);
    }

    /** Get common collection parameters schema. */
    public function get_collection_params(): array
    {
        return array_merge(
            RestApiManager::getPaginationSchema(),
            RestApiManager::getSearchSchema(),
            RestApiManager::getOrderingSchema()
        );
    }

    /** Sanitize request parameters. */
    protected function sanitizeParams(WP_REST_Request $request, array $schema): array
    {
        $params = [];

        foreach ($schema as $key => $config) {
            $value = $request->get_param($key);

            if ($value !== null && isset($config['sanitize_callback'])) {
                $params[$key] = call_user_func($config['sanitize_callback'], $value);
            } else {
                $params[$key] = $value ?? ($config['default'] ?? null);
            }
        }

        return $params;
    }
}
