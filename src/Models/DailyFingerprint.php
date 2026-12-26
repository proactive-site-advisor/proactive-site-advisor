<?php

namespace ProactiveSiteAdvisor\Models;

use ProactiveSiteAdvisor\Abstracts\AbstractModel;
use ProactiveSiteAdvisor\Database\QueryRunner;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Tracks daily fingerprint pageviews for bot correction.
 *
 * phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery -- Direct database operations are required for transactional queries and row locking.
 * phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching -- Query results require fresh database state and are not suitable for caching.
 * phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table names are trusted internal identifiers.
 * phpcs:disable PluginCheck.Security.DirectDB.UnescapedDBParameter -- Database identifiers are generated internally.
 *
 * @package ProactiveSiteAdvisor\Models
 * @since   1.0.0
 */
class DailyFingerprint extends AbstractModel
{
    /** {@inheritDoc} */
    protected static string $table = 'daily_fingerprint';

    /** {@inheritDoc} */
    protected static array $fillable = [
        'fingerprint',
        'record_date',
        'pageview_count',
        'is_bot',
    ];

    /** Increment human pageview count only if the fingerprint is not marked as bot. */
    public static function incrementHumanCount(string $fingerprint, string $dateYmd): bool
    {
        $table = static::getTableName();

        $result = QueryRunner::preparedQuery(
            "INSERT INTO $table (fingerprint, record_date, pageview_count, is_bot)
         VALUES (%s, %s, 1, 0)
         ON DUPLICATE KEY UPDATE
             pageview_count = IF(is_bot = 0, pageview_count + 1, pageview_count)",
            $fingerprint,
            $dateYmd
        );

        return $result !== false && $result > 0;
    }

    /** Check if a fingerprint has been marked as bot for the given date. */
    public static function isBot(string $fingerprint, string $dateYmd): bool
    {
        global $wpdb;
        $table = static::getTableName();

        $row = (array)$wpdb->get_row($wpdb->prepare(
            "SELECT is_bot FROM $table WHERE fingerprint = %s AND record_date = %s",
            $fingerprint,
            $dateYmd
        ), ARRAY_A);

        return !empty($row) && (int)$row['is_bot'] === 1;
    }

    /**
     * Mark fingerprint as bot for today and return the number of human pageviews
     * that had been recorded before this mark.
     */
    public static function markAsBot(string $fingerprint, string $dateYmd): int
    {
        global $wpdb;
        $table = static::getTableName();

        $wpdb->query('START TRANSACTION');

        $row = (array)$wpdb->get_row($wpdb->prepare(
            "SELECT pageview_count, is_bot FROM $table WHERE fingerprint = %s AND record_date = %s FOR UPDATE",
            $fingerprint,
            $dateYmd
        ), ARRAY_A);

        $currentPageviewCount = $row ? (int)$row['pageview_count'] : 0;
        $alreadyBot           = $row ? (int)$row['is_bot'] : 0;

        if ($alreadyBot) {
            $wpdb->query('COMMIT');
            return 0;
        }

        QueryRunner::preparedQuery(
            "INSERT INTO $table (fingerprint, record_date, pageview_count, is_bot)
         VALUES (%s, %s, %d, 1)
         ON DUPLICATE KEY UPDATE is_bot = 1",
            $fingerprint,
            $dateYmd,
            $currentPageviewCount
        );

        $wpdb->query('COMMIT');
        return $currentPageviewCount;
    }

    /** Delete records older than the given date. */
    public static function purgeOlderThan(string $dateYmd): void
    {
        $table = static::getTableName();

        QueryRunner::preparedQuery(
            "DELETE FROM $table WHERE record_date < %s",
            $dateYmd
        );
    }
}