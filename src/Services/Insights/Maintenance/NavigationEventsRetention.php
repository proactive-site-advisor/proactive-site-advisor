<?php

namespace ProactiveSiteAdvisor\Services\Insights\Maintenance;

use ProactiveSiteAdvisor\Models\NavigationEvent;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Handles retention policy for navigation events.
 *
 * @package ProactiveSiteAdvisor\Services\Insights\Maintenance
 * @since   1.3.0
 */
class NavigationEventsRetention
{
    /** Purge all expired navigation event rows. */
    public function purgeExpired(): void
    {
        NavigationEvent::purgeExpired();
    }
}