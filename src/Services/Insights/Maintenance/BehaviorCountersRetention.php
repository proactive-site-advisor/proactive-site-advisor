<?php

namespace ProactiveSiteAdvisor\Services\Insights\Maintenance;

use ProactiveSiteAdvisor\Models\BehaviorCounter;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Handles retention policy for behavior counters.
 *
 * @package ProactiveSiteAdvisor\Services\Insights\Maintenance
 * @since   1.3.0
 */
class BehaviorCountersRetention
{
    /** Purge all expired behavior counter rows. */
    public function purgeExpired(): void
    {
        BehaviorCounter::purgeExpired();
    }
}