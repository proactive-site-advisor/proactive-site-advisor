<?php

namespace ProactiveSiteAdvisor\Database\Schemas;

use ProactiveSiteAdvisor\Database\SchemaBuilder;
use ProactiveSiteAdvisor\Database\SchemaRegistry;
use ProactiveSiteAdvisor\Database\TableSchema;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Defines core database tables for the Proactive Site Advisor plugin.
 *
 * @package ProactiveSiteAdvisor\Database\Schemas
 * @since   1.0.0
 */
class CoreTables
{
    /** Get all table schemas for this provider. */
    public static function getSchemas(): array
    {
        return [
            self::getDailyStatsSchema(),
            self::getAlertsSchema(),
            self::getRateCountersSchema(),
            self::getDailyFingerprintSchema(),
            self::getBehaviorCountersSchema(),
            self::getNavigationEventsSchema(),
        ];
    }

    /** Register and create all core tables. */
    public static function createTables(): bool
    {
        SchemaRegistry::registerTables(self::getSchemas());

        return SchemaBuilder::createTables();
    }

    /** Daily statistics table schema. */
    public static function getDailyStatsSchema(): TableSchema
    {
        $schema = new TableSchema('daily_stats');
        $schema
            ->id()
            ->date('stats_date')
            ->int('pageviews')->default(0)
            ->int('errors_404')->default(0)
            ->json('top_404_json')->nullable()
            ->int('bot_pageviews')->default(0)
            ->json('top_bots_json')->nullable()
            ->timestamps()
            ->unique('daily_stats_unique', ['stats_date']);

        return $schema;
    }

    /** Alerts table schema. */
    public static function getAlertsSchema(): TableSchema
    {
        $schema = new TableSchema('alerts');
        $schema
            ->id()
            ->date('alert_date')
            ->varchar('type', 40)
            ->varchar('severity', 12)
            ->json('meta_json')
            ->timestamps()
            ->unique('alerts_unique', ['alert_date', 'type']);

        return $schema;
    }

    /** Rate counters table schema for burst detection. */
    public static function getRateCountersSchema(): TableSchema
    {
        $schema = new TableSchema('rate_counters');
        $schema
            ->varchar('hash', 32)
            ->int('count')->default(0)
            ->datetime('expires_at')
            ->primaryKey('hash')
            ->index('rate_counters_expires_at', ['expires_at']);

        return $schema;
    }

    public static function getDailyFingerprintSchema(): TableSchema
    {
        $schema = new TableSchema('daily_fingerprint');
        $schema
            ->varchar('fingerprint', 32)
            ->date('record_date')
            ->int('pageview_count')->default(0)
            ->boolean('is_bot')
            ->primaryKey('fingerprint, record_date')
            ->index('daily_fingerprint_record_date', ['record_date']);

        return $schema;
    }

    /** Cross-IP behavior correlation counters table schema. */
    public static function getBehaviorCountersSchema(): TableSchema
    {
        $schema = new TableSchema('behavior_counters');
        $schema
            ->varchar('behavior_hash', 32)
            ->int('time_bucket')
            ->varchar('source_hash', 32)
            ->int('event_count')->default(0)
            ->datetime('expires_at')
            ->primaryKey('behavior_hash, time_bucket, source_hash')
            ->index('behavior_counters_expires_at', ['expires_at']);

        return $schema;
    }

    /** Navigation event deduplication table schema. */
    public static function getNavigationEventsSchema(): TableSchema
    {
        $schema = new TableSchema('navigation_events');
        $schema
            ->varchar('event_id', 36)
            ->datetime('expires_at')
            ->primaryKey('event_id')
            ->index('navigation_events_expires_at', ['expires_at']);

        return $schema;
    }
}