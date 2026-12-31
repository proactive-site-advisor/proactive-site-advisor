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

        if ($table === '') {
            return false;
        }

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

        if ($table === '') {
            return false;
        }

        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT is_bot FROM $table WHERE fingerprint = %s AND record_date = %s",
            $fingerprint,
            $dateYmd
        ), ARRAY_A);

        return is_array($row) && (int)$row['is_bot'] === 1;
    }

    /**
     * Mark a fingerprint as bot and return the human pageviews that must be transferred.
     *
     * @return int Number of previously recorded human pageviews, or zero on failure/already-bot.
     */
    public static function markAsBot(string $fingerprint, string $dateYmd): int
    {
        if (QueryRunner::query('START TRANSACTION') === false) {
            return 0;
        }

        $pageviewCount = self::markAsBotInTransaction($fingerprint, $dateYmd);

        if ($pageviewCount === null) {
            QueryRunner::query('ROLLBACK');
            return 0;
        }

        if (QueryRunner::query('COMMIT') === false) {
            QueryRunner::query('ROLLBACK');
            return 0;
        }

        return $pageviewCount;
    }

    /**
     * Mark a fingerprint as bot inside an existing transaction.
     *
     * @return int|null Number of previous human pageviews; null indicates a database failure.
     */
    public static function markAsBotInTransaction(string $fingerprint, string $dateYmd): ?int
    {
        global $wpdb;

        $table = static::getTableName();

        if ($table === '') {
            return null;
        }

        // Insert a bot row if it does not exist. This serializes first-time writers
        // on the composite primary key before the row is read and locked.
        $insertResult = QueryRunner::preparedQuery(
            "INSERT IGNORE INTO $table (fingerprint, record_date, pageview_count, is_bot)
             VALUES (%s, %s, 0, 1)",
            $fingerprint,
            $dateYmd
        );

        if ($insertResult === false) {
            return null;
        }

        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT pageview_count, is_bot
             FROM $table
             WHERE fingerprint = %s AND record_date = %s
             FOR UPDATE",
            $fingerprint,
            $dateYmd
        ), ARRAY_A);

        if ($wpdb->last_error !== '' || !is_array($row)) {
            return null;
        }

        if ((int)$row['is_bot'] === 1) {
            return 0;
        }

        $pageviewCount = max(0, (int)$row['pageview_count']);

        $updateResult = QueryRunner::preparedQuery(
            "UPDATE $table
             SET is_bot = 1
             WHERE fingerprint = %s AND record_date = %s AND is_bot = 0",
            $fingerprint,
            $dateYmd
        );

        if ($updateResult === false) {
            return null;
        }

        return $pageviewCount;
    }

    /** Delete records older than the given date. */
    public static function purgeOlderThan(string $dateYmd): void
    {
        $table = static::getTableName();

        if ($table === '') {
            return;
        }

        QueryRunner::preparedQuery(
            "DELETE FROM $table WHERE record_date < %s",
            $dateYmd
        );
    }
}
