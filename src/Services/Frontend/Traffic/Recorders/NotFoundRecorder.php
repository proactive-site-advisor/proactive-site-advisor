<?php

namespace ProactiveSiteAdvisor\Services\Frontend\Traffic\Recorders;

use ProactiveSiteAdvisor\Models\DailyStats;
use ProactiveSiteAdvisor\Utils\DateTimeUtils;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Records verified human 404 navigation events.
 *
 * @package ProactiveSiteAdvisor\Services\Frontend\Traffic\Recorders
 * @since   1.0.0
 */
class NotFoundRecorder
{
    /** Maximum number of paths to track. */
    private const MAX_PATHS = 30;

    /** Record a validated 404 navigation path. */
    public function record(string $path): void
    {
        $parts = wp_parse_url($path);

        if (!is_array($parts) || empty($parts['path'])) {
            return;
        }

        $path = sanitize_text_field($parts['path']);

        if ($path === '') {
            return;
        }

        if (strlen($path) > 180) {
            $path = substr($path, 0, 180);
        }

        DailyStats::record404(
            DateTimeUtils::todayKey(),
            $path,
            self::MAX_PATHS
        );
    }
}