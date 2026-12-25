<?php

namespace ProactiveSiteAdvisor\Database;

use ProactiveSiteAdvisor\Utils\Logger;
use ProactiveSiteAdvisor\Utils\OptionUtils;
use ProactiveSiteAdvisor\Config\PluginMeta;
use Throwable;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Manages database schema versioning and migration execution.
 *
 * @package ProactiveSiteAdvisor\Database
 * @since   1.0.0
 */
class VersionManager
{
    /** Save the database schema version and verify persistence. */
    public static function saveVersion(?string $version = null): bool
    {
        $version = $version ?? self::getVersion();

        OptionUtils::setMeta(PluginMeta::DB_VERSION, $version);

        $savedVersion = OptionUtils::getMeta(PluginMeta::DB_VERSION);

        if ((string)$savedVersion !== $version) {
            Logger::error('Failed to save database version', [
                'expected_version' => $version,
                'saved_version'    => $savedVersion,
            ]);

            return false;
        }

        return true;
    }

    /** Get the current database schema version. */
    public static function getVersion(): string
    {
        return PROACTIVE_SITE_ADVISOR_DB_VERSION;
    }

    /** Get the installed database version. */
    public static function getInstalledVersion(): string
    {
        return (string)OptionUtils::getMeta(PluginMeta::DB_VERSION, '1.0.0');
    }

    /** Check if database needs update. */
    public static function needsUpdate(): bool
    {
        return version_compare(self::getInstalledVersion(), self::getVersion(), '<');
    }

    /** Run a database migration and save its version after success. */
    public static function migrate(string $version, callable $callback): bool
    {
        $installedVersion = self::getInstalledVersion();

        if (version_compare($installedVersion, $version, '>=')) {
            return true;
        }

        Logger::info('Running database migration', [
            'target_version'    => $version,
            'installed_version' => $installedVersion,
        ]);

        try {
            if ($callback() !== true) {
                Logger::error('Database migration callback failed', [
                    'target_version' => $version,
                ]);

                return false;
            }

            return self::saveVersion($version);
        } catch (Throwable $e) {
            Logger::error('Database migration failed', [
                'target_version' => $version,
                'error'          => $e->getMessage(),
            ]);

            return false;
        }
    }
}
