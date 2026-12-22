<?php

namespace ProactiveSiteAdvisor\Services\Frontend\Traffic\Helpers;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Provides access to the current request URI with percent-encoding preserved.
 *
 * @package ProactiveSiteAdvisor\Services\Frontend\Traffic\Helpers
 * @since   1.2.9
 */
class RequestUriReader
{
    /** Get the current request URI. */
    public static function get(): string
    {
        if (!isset($_SERVER['REQUEST_URI']) || !is_string($_SERVER['REQUEST_URI'])) {
            return '';
        }

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Preserve the original request URI and percent-encoding.
        return wp_unslash($_SERVER['REQUEST_URI']);
    }
}