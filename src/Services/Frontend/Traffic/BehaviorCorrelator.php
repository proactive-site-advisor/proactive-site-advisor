<?php

namespace ProactiveSiteAdvisor\Services\Frontend\Traffic;

use ProactiveSiteAdvisor\Database\QueryRunner;
use ProactiveSiteAdvisor\Models\BehaviorCounter;
use ProactiveSiteAdvisor\Models\NavigationEvent;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Correlates similar navigation behavior across independent IP addresses.
 *
 * @package ProactiveSiteAdvisor\Services\Frontend\Traffic
 * @since   1.3.0
 */
class BehaviorCorrelator
{
    /** Correlation time bucket in seconds. */
    private const BUCKET_SECONDS = 120;

    /** Counter expiration time in seconds. */
    private const COUNTER_TTL = 300;

    /** Navigation event deduplication lifetime in seconds. */
    private const EVENT_TTL = 600;

    /** Minimum independent sources required for correlation. */
    private const MIN_SOURCES = 4;

    /** Minimum navigation events required for correlation. */
    private const MIN_EVENTS = 6;

    /** Record and evaluate one navigation event. */
    public function record(
        string $eventId,
        string $previousPath,
        string $path,
        string $ip,
        string $userAgent
    ): array
    {
        if (!$this->isValidEventId($eventId)) {
            return $this->result(false, false, 0, 0, 'invalid_event_id');
        }

        if (QueryRunner::query('START TRANSACTION') === false) {
            return $this->result(false, false, 0, 0, 'database_error');
        }

        $claimed = NavigationEvent::claim($eventId, self::EVENT_TTL);

        if ($claimed !== true) {
            QueryRunner::query('ROLLBACK');

            return $this->result(
                false,
                false,
                0,
                0,
                $claimed === false ? 'duplicate' : 'database_error'
            );
        }

        $path         = $this->normalizePath($path);
        $previousPath = $this->normalizePath($previousPath);

        if (
            $previousPath === '' ||
            $path === '' ||
            $userAgent === '' ||
            !filter_var($ip, FILTER_VALIDATE_IP)
        ) {
            if (QueryRunner::query('COMMIT') === false) {
                QueryRunner::query('ROLLBACK');

                return $this->result(false, false, 0, 0, 'database_error');
            }

            return $this->result(true, false, 0, 0, 'insufficient_correlation_data');
        }

        $behaviorHash = $this->generateBehaviorHash(
            $previousPath,
            $path,
            $userAgent
        );

        $sourceHash = $this->generateSourceHash($ip);

        if ($behaviorHash === '' || $sourceHash === '') {
            if (QueryRunner::query('COMMIT') === false) {
                QueryRunner::query('ROLLBACK');

                return $this->result(false, false, 0, 0, 'database_error');
            }

            return $this->result(true, false, 0, 0, 'invalid_signature');
        }

        $currentBucket = intdiv(time(), self::BUCKET_SECONDS) * self::BUCKET_SECONDS;

        if (!BehaviorCounter::record(
            $behaviorHash,
            $currentBucket,
            $sourceHash,
            self::COUNTER_TTL
        )) {
            QueryRunner::query('ROLLBACK');

            return $this->result(false, false, 0, 0, 'database_error');
        }

        $counts = BehaviorCounter::getCorrelationCounts(
            $behaviorHash,
            $currentBucket
        );

        if ($counts === null) {
            QueryRunner::query('ROLLBACK');

            return $this->result(false, false, 0, 0, 'database_error');
        }

        if (QueryRunner::query('COMMIT') === false) {
            QueryRunner::query('ROLLBACK');

            return $this->result(false, false, 0, 0, 'database_error');
        }

        $correlated = (
            $counts['source_count'] >= self::MIN_SOURCES &&
            $counts['event_count'] >= self::MIN_EVENTS
        );

        return $this->result(
            true,
            $correlated,
            $counts['source_count'],
            $counts['event_count']
        );
    }

    /** Generate a cross-IP behavior signature. */
    private function generateBehaviorHash(
        string $previousPath,
        string $path,
        string $userAgent
    ): string
    {
        $previousPath = $this->normalizePath($previousPath);
        $path         = $this->normalizePath($path);
        $userAgent    = $this->normalizeUserAgent($userAgent);

        if ($previousPath === '' || $path === '' || $userAgent === '') {
            return '';
        }

        return substr(
            hash('sha256', $previousPath . '|' . $path . '|' . $userAgent),
            0,
            32
        );
    }

    /** Generate a stable, non-reversible source identifier. */
    private function generateSourceHash(string $ip): string
    {
        if (!function_exists('wp_salt')) {
            return '';
        }

        $salt = wp_salt();

        if (!is_string($salt) || $salt === '') {
            return '';
        }

        return substr(
            hash_hmac('sha256', $ip, $salt),
            0,
            32
        );
    }

    /** Normalize a navigation path without query parameters. */
    private function normalizePath(string $path): string
    {
        $parsedPath = wp_parse_url($path, PHP_URL_PATH);

        if (!is_string($parsedPath) || $parsedPath === '') {
            return '';
        }

        $normalized = preg_replace('#/+#', '/', $parsedPath);
        $normalized = '/' . ltrim((string)$normalized, '/');

        $fragment = wp_parse_url($path, PHP_URL_FRAGMENT);

        if (
            is_string($fragment) &&
            (
                strpos($fragment, '/') === 0 ||
                strpos($fragment, '!') === 0
            )
        ) {
            $normalized .= '#' . $fragment;
        }

        if ($normalized !== '/') {
            $normalized = untrailingslashit($normalized);
        }

        return substr($normalized, 0, 512);
    }

    /** Normalize the user agent to its browser family. */
    private function normalizeUserAgent(string $userAgent): string
    {
        $userAgent = strtolower($userAgent);

        $patterns = [
            'edge'            => '/edg(e|a|ios)?\//',
            'opera'           => '/opr\//',
            'brave'           => '/brave\//',
            'vivaldi'         => '/vivaldi\//',
            'headless-chrome' => '/headlesschrome\//',
            'chromium'        => '/chromium\//',
            'chrome'          => '/chrome\//',
            'firefox'         => '/firefox\//',
            'safari'          => '/safari\//',
        ];

        foreach ($patterns as $family => $pattern) {
            if (preg_match($pattern, $userAgent)) {
                return $family;
            }
        }

        return '';
    }

    /** Validate a UUID event identifier. */
    private function isValidEventId(string $eventId): bool
    {
        return (bool)preg_match(
            '/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/i',
            $eventId
        );
    }

    /** Build a consistent service response. */
    private function result(
        bool   $accepted,
        bool   $correlated,
        int    $sourceCount,
        int    $eventCount,
        string $reason = ''
    ): array
    {
        return [
            'accepted'     => $accepted,
            'correlated'   => $correlated,
            'source_count' => $sourceCount,
            'event_count'  => $eventCount,
            'reason'       => $reason,
        ];
    }
}