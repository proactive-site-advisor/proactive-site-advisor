<?php

namespace ProactiveSiteAdvisor\Services\Frontend\Traffic\Recorders;

use ProactiveSiteAdvisor\Cache\CacheKeys;
use ProactiveSiteAdvisor\Cache\CacheManager;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Records navigation behavior reported by the browser collector.
 *
 * @package ProactiveSiteAdvisor\Services\Frontend\Traffic\Recorders
 * @since   1.0.0
 */
class NavigationBehaviorRecorder
{
    /** Time-to-live for navigation state in seconds. */
    private const TTL = 300;

    /** Maximum number of events to retain per fingerprint. */
    private const MAX_EVENTS = 20;

    /** Record a validated navigation event for a fingerprint. */
    public function recordEvent(string $fingerprint, string $path): void
    {
        if (
            $path === '' ||
            !preg_match('/^[a-f0-9]{32}$/', $fingerprint)

        ) {
            return;
        }

        $parts = wp_parse_url($path);

        if (!is_array($parts)) {
            return;
        }

        $currentPath = isset($parts['path']) && is_string($parts['path'])
            ? $parts['path']
            : '/';

        if (
            isset($parts['fragment']) &&
            is_string($parts['fragment']) &&
            (
                strpos($parts['fragment'], '/') === 0 ||
                strpos($parts['fragment'], '!') === 0
            )
        ) {
            $currentPath .= '#' . $parts['fragment'];
        }

        $currentPath = substr($currentPath, 0, 512);

        $cache = CacheManager::instance();
        $key   = CacheKeys::navigationBehavior($fingerprint);
        $state = $cache->get($key);

        if (!is_array($state)) {
            $state = [
                'pages'            => 0,
                'unique_pages'     => 0,
                'repeat_pages'     => 0,
                'timestamps'       => [],
                'intervals'        => [],
                'paths'            => [],
                'empty_refers'     => 0,
                'external_ref'     => 0,
                'burst_timestamps' => [],
            ];
        }

        foreach (['timestamps', 'intervals', 'paths', 'burst_timestamps'] as $keyName) {
            if (!isset($state[$keyName]) || !is_array($state[$keyName])) {
                $state[$keyName] = [];
            }
        }

        $now = microtime(true);

        if (!empty($state['timestamps'])) {
            $last = end($state['timestamps']);

            $state['intervals'][] = max(0, $now - (float)$last);

            if (count($state['intervals']) > self::MAX_EVENTS) {
                array_shift($state['intervals']);
            }
        }

        $state['timestamps'][] = $now;

        if (count($state['timestamps']) > self::MAX_EVENTS) {
            array_shift($state['timestamps']);
        }

        $state['burst_timestamps'] = array_values(array_filter(
            $state['burst_timestamps'],
            static function ($timestamp) use ($now): bool {
                return ($now - (float)$timestamp) <= 2;
            }
        ));

        $state['burst_timestamps'][] = $now;

        if (count($state['burst_timestamps']) > self::MAX_EVENTS) {
            array_shift($state['burst_timestamps']);
        }

        $state['pages']++;

        if (in_array($currentPath, $state['paths'], true)) {
            $state['repeat_pages']++;
        } else {
            $state['unique_pages']++;
            $state['paths'][] = $currentPath;

            if (count($state['paths']) > self::MAX_EVENTS) {
                array_shift($state['paths']);
            }
        }

        $cache->set($key, $state, self::TTL);
    }
}