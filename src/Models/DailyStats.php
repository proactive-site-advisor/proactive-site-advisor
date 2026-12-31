<?php

namespace ProactiveSiteAdvisor\Models;

use ProactiveSiteAdvisor\Abstracts\AbstractModel;
use ProactiveSiteAdvisor\Database\QueryRunner;
use ProactiveSiteAdvisor\Utils\DateTimeUtils;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Model for daily statistics including pageviews and 404 errors.
 *
 * phpcs:disable WordPress.DB.PreparedSQL.NotPrepared -- SQL is prepared after trusted internal identifiers are validated.
 * phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery -- Direct database operations are required for reading dynamic JSON data.
 * phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching -- Statistics require fresh database state.
 * phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table and column names are trusted internal identifiers.
 * phpcs:disable PluginCheck.Security.DirectDB.UnescapedDBParameter -- Database identifiers are generated from internal allowlists.
 *
 * @package ProactiveSiteAdvisor\Models
 * @since   1.0.0
 */
class DailyStats extends AbstractModel
{
    /** {@inheritDoc} */
    protected static string $table = 'daily_stats';

    /** {@inheritDoc} */
    protected static array $fillable = [
        'stats_date',
        'pageviews',
        'errors_404',
        'top_404_json',
        'bot_pageviews',
        'top_bots_json',
    ];

    /** {@inheritDoc} */
    protected static array $casts = [
        'pageviews'     => 'integer',
        'errors_404'    => 'integer',
        'top_404_json'  => 'json',
        'bot_pageviews' => 'integer',
        'top_bots_json' => 'json',
    ];

    /** Delete records older than the given date. */
    public static function purgeOlderThan(string $dateYmd): void
    {
        $table = static::getTableName();

        QueryRunner::preparedQuery(
            "DELETE FROM $table WHERE stats_date < %s",
            $dateYmd
        );
    }

    /** Delete the record for a specific date. */
    public static function deleteByDate(string $dateYmd): void
    {
        $table = static::getTableName();

        QueryRunner::preparedQuery(
            "DELETE FROM $table WHERE stats_date = %s",
            $dateYmd
        );
    }

    /** Ensure a row exists for the given date. */
    public static function ensureDayExists(string $dateYmd): bool
    {
        $table = static::getTableName();

        if ($table === '') {
            return false;
        }

        $nowRaw = DateTimeUtils::now();

        $result = QueryRunner::preparedQuery(
            "INSERT IGNORE INTO $table (stats_date, pageviews, errors_404, top_404_json, bot_pageviews, top_bots_json, created_at, updated_at)
         VALUES (%s, 0, 0, NULL, 0, NULL, %s, %s)",
            $dateYmd,
            $nowRaw,
            $nowRaw
        );

        return $result !== false;
    }

    /** Atomically increment a numeric column for a specific date. */
    public static function incrementAtomic(string $dateYmd, string $column, int $amount): bool
    {
        $allowedColumns = ['pageviews', 'errors_404', 'bot_pageviews'];

        if (!in_array($column, $allowedColumns, true)) {
            return false;
        }

        $amount = max(0, $amount);

        if ($amount === 0) {
            return true;
        }

        $table = static::getTableName();

        if ($table === '') {
            return false;
        }

        $nowRaw = DateTimeUtils::now();

        $result = QueryRunner::preparedQuery(
            "INSERT INTO $table (stats_date, $column, created_at, updated_at)
         VALUES (%s, %d, %s, %s)
         ON DUPLICATE KEY UPDATE
            $column = $column + %d,
            updated_at = %s",
            $dateYmd,
            $amount,
            $nowRaw,
            $nowRaw,
            $amount,
            $nowRaw
        );

        return $result !== false;
    }

    /** Transfer a count of pageviews from human to bot for correction. */
    public static function transferPageviewsToBot(string $dateYmd, int $count): bool
    {
        if ($count <= 0) {
            return true;
        }

        $table = static::getTableName();

        if ($table === '' || !static::ensureDayExists($dateYmd)) {
            return false;
        }

        $nowRaw = DateTimeUtils::now();

        $result = QueryRunner::preparedQuery(
            "UPDATE $table SET
            pageviews = IF(pageviews >= %d, pageviews - %d, 0),
            bot_pageviews = bot_pageviews + %d,
            updated_at = %s
         WHERE stats_date = %s",
            $count,
            $count,
            $count,
            $nowRaw,
            $dateYmd
        );

        return $result !== false;
    }

    /** Update a JSON column atomically by merging new data and keeping only top N entries. */
    public static function updateJsonMap(
        string $dateYmd,
        string $jsonColumn,
        array  $newData,
        int    $maxEntries = 30
    ): bool
    {
        $allowedColumns = ['top_404_json', 'top_bots_json'];

        if (
            $maxEntries < 1 ||
            !in_array($jsonColumn, $allowedColumns, true) ||
            QueryRunner::query('START TRANSACTION') === false
        ) {
            return false;
        }

        if (
            !static::ensureDayExists($dateYmd) ||
            !static::updateJsonMapInTransaction(
                $dateYmd,
                $jsonColumn,
                $newData,
                $maxEntries
            )
        ) {
            QueryRunner::query('ROLLBACK');
            return false;
        }

        if (QueryRunner::query('COMMIT') === false) {
            QueryRunner::query('ROLLBACK');
            return false;
        }

        return true;
    }

    /** Record a 404 count and its path in one transaction. */
    public static function record404(
        string $dateYmd,
        string $path,
        int    $maxEntries = 30
    ): bool
    {
        if (
            $path === '' ||
            $maxEntries < 1 ||
            QueryRunner::query('START TRANSACTION') === false
        ) {
            return false;
        }

        if (
            !static::ensureDayExists($dateYmd) ||
            !static::updateJsonMapInTransaction(
                $dateYmd,
                'top_404_json',
                [$path => 1],
                $maxEntries
            ) ||
            !static::incrementAtomic($dateYmd, 'errors_404', 1)
        ) {
            QueryRunner::query('ROLLBACK');
            return false;
        }

        if (QueryRunner::query('COMMIT') === false) {
            QueryRunner::query('ROLLBACK');
            return false;
        }

        return true;
    }

    /** Update a JSON map while the daily statistics row is locked by the current transaction. */
    private static function updateJsonMapInTransaction(
        string $dateYmd,
        string $jsonColumn,
        array  $newData,
        int    $maxEntries
    ): bool
    {
        global $wpdb;

        $allowedColumns = ['top_404_json', 'top_bots_json'];
        $table          = static::getTableName();

        if (
            $maxEntries < 1 ||
            $table === '' ||
            !in_array($jsonColumn, $allowedColumns, true)

        ) {
            return false;
        }

        $row = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT `$jsonColumn`
             FROM `$table`
             WHERE stats_date = %s
             FOR UPDATE",
                $dateYmd
            ),
            ARRAY_A
        );

        if ($wpdb->last_error !== '' || !is_array($row)) {
            return false;
        }

        $currentData = [];

        if (!empty($row[$jsonColumn])) {
            $decoded = json_decode($row[$jsonColumn], true);

            if (is_array($decoded)) {
                $currentData = $decoded;
            }
        }

        foreach ($newData as $key => $count) {
            if (!is_numeric($count)) {
                $count = 1;
            }

            $currentData[$key] = isset($currentData[$key])
                ? ((int)$currentData[$key] + (int)$count)
                : (int)$count;
        }

        if (count($currentData) > $maxEntries) {
            arsort($currentData);
            $currentData = array_slice(
                $currentData,
                0,
                $maxEntries,
                true
            );
        }

        $jsonValue = !empty($currentData)
            ? wp_json_encode($currentData)
            : null;

        if ($jsonValue === false) {
            return false;
        }

        $nowRaw = DateTimeUtils::now();

        $result = QueryRunner::preparedQuery(
            "UPDATE `$table`
         SET `$jsonColumn` = %s, updated_at = %s
         WHERE stats_date = %s",
            $jsonValue,
            $nowRaw,
            $dateYmd
        );

        return $result !== false && QueryRunner::getLastError() === '';
    }
}