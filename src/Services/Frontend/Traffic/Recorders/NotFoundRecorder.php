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

        $today = DateTimeUtils::todayKey();

        DailyStats::incrementAtomic($today, 'errors_404', 1);

        DailyStats::updateJsonMap(
            $today,
            'top_404_json',
            [$path => 1],
            self::MAX_PATHS
        );
    }
}