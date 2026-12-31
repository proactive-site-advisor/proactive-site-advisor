<?php

namespace ProactiveSiteAdvisor\Models;

use ProactiveSiteAdvisor\Abstracts\AbstractModel;
use ProactiveSiteAdvisor\Database\QueryRunner;
use ProactiveSiteAdvisor\Utils\DateTimeUtils;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Provides atomic navigation event deduplication.
 *
 * phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery -- Atomic event claims require direct database access.
 * phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching -- Deduplication requires fresh database state.
 * phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table names are trusted internal identifiers.
 * phpcs:disable PluginCheck.Security.DirectDB.UnescapedDBParameter -- Database identifiers are generated internally.
 *
 * @package ProactiveSiteAdvisor\Models
 * @since   1.3.0
 */
class NavigationEvent extends AbstractModel
{
    /** {@inheritDoc} */
    protected static string $table = 'navigation_events';

    /** {@inheritDoc} */
    protected static array $fillable = [
        'event_id',
        'expires_at',
    ];

    /** Atomically claim a navigation event ID. */
    public static function claim(string $eventId, int $ttl = 600): ?bool
    {
        $table = static::getTableName();

        if ($table === '') {
            return null;
        }

        $expiresAt = DateTimeUtils::convert(
            DateTimeUtils::timestamp() + $ttl,
            'UTC',
            'UTC'
        );

        $result = QueryRunner::preparedQuery(
            "INSERT IGNORE INTO $table (event_id, expires_at)
             VALUES (%s, %s)",
            $eventId,
            $expiresAt
        );

        if ($result === false || QueryRunner::getLastError() !== '') {
            return null;
        }

        return $result > 0;
    }

    /** Delete expired navigation event rows. */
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