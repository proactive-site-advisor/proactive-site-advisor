<?php

namespace ProactiveSiteAdvisor\Models;

use ProactiveSiteAdvisor\Abstracts\AbstractModel;
use ProactiveSiteAdvisor\Database\QueryRunner;
use ProactiveSiteAdvisor\Utils\DateTimeUtils;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Stores cross-IP behavior correlation counters.
 *
 * phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery -- Atomic correlation queries require direct database access.
 * phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching -- Correlation counters require fresh database state.
 * phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table names are trusted internal identifiers.
 * phpcs:disable PluginCheck.Security.DirectDB.UnescapedDBParameter -- Database identifiers are generated internally.
 *
 * @package ProactiveSiteAdvisor\Models
 * @since   1.3.0
 */
class BehaviorCounter extends AbstractModel
{
    /** {@inheritDoc} */
    protected static string $table = 'behavior_counters';

    /** {@inheritDoc} */
    protected static array $fillable = [
        'behavior_hash',
        'time_bucket',
        'source_hash',
        'event_count',
        'expires_at',
    ];

    /** Atomically record a behavior event for one source. */
    public static function record(
        string $behaviorHash,
        int    $timeBucket,
        string $sourceHash,
        int    $ttl
    ): bool
    {
        $table = static::getTableName();

        if ($table === '') {
            return false;
        }

        $expiresAt = DateTimeUtils::convert(
            DateTimeUtils::timestamp() + $ttl,
            'UTC',
            'UTC'
        );

        $result = QueryRunner::preparedQuery(
            "INSERT INTO $table (
                behavior_hash,
                time_bucket,
                source_hash,
                event_count,
                expires_at
            )
            VALUES (%s, %d, %s, 1, %s)
            ON DUPLICATE KEY UPDATE
                event_count = event_count + 1,
                expires_at = GREATEST(expires_at, %s)",
            $behaviorHash,
            $timeBucket,
            $sourceHash,
            $expiresAt,
            $expiresAt
        );

        return $result !== false;
    }

    /** Get source and event counts for a behavior within one time bucket. */
    public static function getCorrelationCounts(
        string $behaviorHash,
        int    $timeBucket
    ): ?array
    {
        global $wpdb;

        $table = static::getTableName();

        if ($table === '') {
            return null;
        }

        $now = DateTimeUtils::now();

        $row = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT
                    COUNT(DISTINCT source_hash) AS source_count,
                    COALESCE(SUM(event_count), 0) AS event_count
                FROM $table
                WHERE behavior_hash = %s
                  AND time_bucket = %d
                  AND expires_at > %s",
                $behaviorHash,
                $timeBucket,
                $now
            ),
            ARRAY_A
        );

        if ($wpdb->last_error !== '' || !is_array($row)) {
            return null;
        }

        return [
            'source_count' => (int)$row['source_count'],
            'event_count'  => (int)$row['event_count'],
        ];
    }

    /** Delete expired behavior counter rows. */
    public static function purgeExpired(): void
    {
        $table = static::getTableName();

        if ($table === '') {
            return;
        }

        QueryRunner::preparedQuery(
            "DELETE FROM $table WHERE expires_at < %s",
            DateTimeUtils::now()
        );
    }
}