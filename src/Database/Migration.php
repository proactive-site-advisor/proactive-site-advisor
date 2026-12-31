<?php

namespace ProactiveSiteAdvisor\Database;

use ProactiveSiteAdvisor\Database\Schemas\CoreTables;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Handles database schema migrations.
 *
 * @package ProactiveSiteAdvisor\Database
 * @since   1.0.0
 */
class Migration
{
    /** Run all pending migrations. */
    public static function up(): bool
    {
        $migrations = [
            '1.0.1' => function () {
                return self::migrateTo101();
            },
            '1.0.2' => function () {
                return self::migrateTo102();
            },
            '1.0.3' => function () {
                return self::migrateTo103();
            },
            '1.0.4' => function () {
                return self::migrateTo104();
            },
        ];

        foreach ($migrations as $version => $callback) {
            if (!VersionManager::migrate($version, $callback)) {
                return false;
            }
        }

        return true;
    }

    /** Migration to version 1.0.1 - Drop title column from alerts table. */
    private static function migrateTo101(): bool
    {
        return TableMaintenance::dropColumn('alerts', 'title');
    }

    /** Migration to version 1.0.2 - Add bot_pageviews and top_bots_json columns to daily_stats table. */
    private static function migrateTo102(): bool
    {
        if (!TableMaintenance::addColumn(
            'daily_stats',
            'bot_pageviews',
            "INT UNSIGNED NOT NULL DEFAULT 0",
            "AFTER top_404_json"
        )) {
            return false;
        }

        return TableMaintenance::addColumn(
            'daily_stats',
            'top_bots_json',
            "longtext NULL DEFAULT NULL",
            "AFTER bot_pageviews"
        );
    }

    /** Migration to version 1.0.3 - Create rate_counters table for atomic burst detection. */
    private static function migrateTo103(): bool
    {
        SchemaRegistry::registerTable(CoreTables::getRateCountersSchema());
        SchemaRegistry::registerTable(CoreTables::getDailyFingerprintSchema());

        return SchemaBuilder::createTables();
    }

    /** Migration to version 1.0.4 - Add indexes and traffic correlation tables. */
    private static function migrateTo104(): bool
    {
        if (!TableMaintenance::addIndex(
            'rate_counters',
            'rate_counters_expires_at',
            ['expires_at']
        )) {
            return false;
        }

        if (!TableMaintenance::addIndex(
            'daily_fingerprint',
            'daily_fingerprint_record_date',
            ['record_date']
        )) {
            return false;
        }

        SchemaRegistry::registerTable(CoreTables::getBehaviorCountersSchema());
        SchemaRegistry::registerTable(CoreTables::getNavigationEventsSchema());

        return SchemaBuilder::createTables();
    }
}