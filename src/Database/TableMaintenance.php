<?php

namespace ProactiveSiteAdvisor\Database;

use ProactiveSiteAdvisor\Utils\Logger;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Handles DDL operations (table structure management) including:
 *
 * phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery -- Database schema management requires direct query execution.
 * phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching -- DDL operations do not require database caching.
 * phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Dynamic schema queries use trusted internal table definitions.
 * phpcs:disable PluginCheck.Security.DirectDB.UnescapedDBParameter -- Table and column names are validated through internal schema management.
 *
 * @package ProactiveSiteAdvisor\Database
 * @since   1.0.0
 */
class TableMaintenance
{
    /** Drop a table. */
    public static function dropTable(string $name): bool
    {
        $schema = SchemaRegistry::getTable($name);

        if (!$schema) {
            return false;
        }

        $tableName = $schema->getFullName();

        Logger::warning('Dropping database table', ['table' => $tableName]);

        $sql = "DROP TABLE IF EXISTS `$tableName`";

        $result = QueryRunner::query($sql);

        if ($result === false) {
            Logger::error('Failed to drop table', [
                'table' => $tableName,
                'error' => QueryRunner::getLastError(),
            ]);
            return false;
        }

        return true;
    }

    /** Drop all registered tables. */
    public static function dropAllTables(): void
    {
        foreach (SchemaRegistry::getTables() as $schema) {
            self::dropTable($schema->getName());
        }
    }

    /** Truncate a table. */
    public static function truncateTable(string $name): bool
    {
        $schema = SchemaRegistry::getTable($name);

        if (!$schema) {
            return false;
        }

        $tableName = $schema->getFullName();

        Logger::warning('Truncating database table', ['table' => $tableName]);

        $sql = "TRUNCATE TABLE `$tableName`";

        $result = QueryRunner::query($sql);

        if ($result === false) {
            Logger::error('Failed to truncate table', [
                'table' => $tableName,
                'error' => QueryRunner::getLastError(),
            ]);
            return false;
        }

        return true;
    }

    /** Check if a table exists. */
    public static function tableExists(string $name): bool
    {
        global $wpdb;

        $schema = SchemaRegistry::getTable($name);

        if (!$schema) {
            return false;
        }

        $tableName = $schema->getFullName();

        return $wpdb->get_var("SHOW TABLES LIKE '$tableName'") === $tableName;
    }

    /** Get table columns. */
    public static function getTableColumns(string $name): array
    {
        global $wpdb;

        $schema = SchemaRegistry::getTable($name);

        if (!$schema) {
            return [];
        }

        $tableName = $schema->getFullName();

        $columns = $wpdb->get_results("DESCRIBE $tableName", ARRAY_A);

        return $columns ?: [];
    }

    /** Check if a column exists in a table. */
    public static function columnExists(string $tableName, string $columnName): bool
    {
        $columns = self::getTableColumns($tableName);

        foreach ($columns as $column) {
            if ($column['Field'] === $columnName) {
                return true;
            }
        }

        return false;
    }

    /** Drop a column from a table. */
    public static function dropColumn(string $tableName, string $columnName): bool
    {
        $schema = SchemaRegistry::getTable($tableName);

        if (!$schema) {
            Logger::error('Table not found for dropping column', [
                'table'  => $tableName,
                'column' => $columnName,
            ]);
            return false;
        }

        $fullTableName = $schema->getFullName();

        if (!self::columnExists($tableName, $columnName)) {
            Logger::warning('Column does not exist, skipping drop', [
                'table'  => $fullTableName,
                'column' => $columnName,
            ]);
            return true;
        }

        Logger::info('Dropping column from table', [
            'table'  => $fullTableName,
            'column' => $columnName,
        ]);

        $sql = "ALTER TABLE `$fullTableName` DROP COLUMN `$columnName`";

        $result = QueryRunner::query($sql);

        if ($result === false) {
            Logger::error('Failed to drop column', [
                'table'  => $fullTableName,
                'column' => $columnName,
                'error'  => QueryRunner::getLastError(),
            ]);
            return false;
        }

        Logger::info('Column dropped successfully', [
            'table'  => $fullTableName,
            'column' => $columnName,
        ]);

        return true;
    }

    /** Check if an index exists with the expected columns and type. */
    public static function indexExists(string $tableName, string $indexName, array $columns, bool $unique = false): bool
    {
        global $wpdb;

        $schema = SchemaRegistry::getTable($tableName);

        if (!$schema) {
            return false;
        }

        $indexes = $wpdb->get_results(
            "SHOW INDEX FROM `{$schema->getFullName()}`",
            ARRAY_A
        );

        if (!is_array($indexes)) {
            return false;
        }

        $actualColumns = [];
        $actualUnique  = null;

        foreach ($indexes as $index) {
            if ($index['Key_name'] !== $indexName) {
                continue;
            }

            $actualColumns[(int)$index['Seq_in_index']] = $index['Column_name'];
            $actualUnique                               = (int)$index['Non_unique'] === 0;
        }

        if ($actualUnique === null) {
            return false;
        }

        ksort($actualColumns);

        return array_values($actualColumns) === $columns && $actualUnique === $unique;
    }

    /** Add an index to a table. */
    public static function addIndex(string $tableName, string $indexName, array $columns, bool $unique = false): bool
    {
        $schema = SchemaRegistry::getTable($tableName);

        if (!$schema || empty($columns)) {
            return false;
        }

        $fullTableName = $schema->getFullName();

        if (self::indexExists($tableName, $indexName, $columns, $unique)) {
            return true;
        }

        $indexType  = $unique ? 'UNIQUE INDEX' : 'INDEX';
        $columnList = '`' . implode('`, `', $columns) . '`';

        Logger::info('Adding index to table', [
            'table' => $fullTableName,
            'index' => $indexName,
        ]);

        $sql = "ALTER TABLE `$fullTableName` ADD $indexType `$indexName` ($columnList)";

        $result = QueryRunner::query($sql);

        if ($result === false) {
            Logger::error('Failed to add index to table', [
                'table' => $fullTableName,
                'index' => $indexName,
                'error' => QueryRunner::getLastError(),
            ]);
            return false;
        }

        if (!self::indexExists($tableName, $indexName, $columns, $unique)) {
            Logger::error('Index verification failed', [
                'table' => $fullTableName,
                'index' => $indexName,
            ]);
            return false;
        }

        Logger::info('Index added successfully', [
            'table' => $fullTableName,
            'index' => $indexName,
        ]);

        return true;
    }

    /** Add a column to a table. */
    public static function addColumn(string $tableName, string $columnName, string $columnDefinition, string $position = ''): bool
    {
        $schema = SchemaRegistry::getTable($tableName);

        if (!$schema) {
            Logger::error('Table not found for adding column', [
                'table'  => $tableName,
                'column' => $columnName,
            ]);
            return false;
        }

        $fullTableName = $schema->getFullName();

        if (self::columnExists($tableName, $columnName)) {
            Logger::warning('Column already exists, skipping add', [
                'table'  => $fullTableName,
                'column' => $columnName,
            ]);
            return true;
        }

        $sql = "ALTER TABLE `$fullTableName` ADD COLUMN `$columnName` $columnDefinition";
        if ($position !== '') {
            $sql .= ' ' . $position;
        }

        Logger::info('Adding column to table', [
            'table'  => $fullTableName,
            'column' => $columnName,
        ]);

        $result = QueryRunner::query($sql);

        if ($result === false) {
            Logger::error('Failed to add column', [
                'table'  => $fullTableName,
                'column' => $columnName,
                'error'  => QueryRunner::getLastError(),
            ]);
            return false;
        }

        Logger::info('Column added successfully', [
            'table'  => $fullTableName,
            'column' => $columnName,
        ]);

        return true;
    }
}