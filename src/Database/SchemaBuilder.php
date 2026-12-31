<?php

namespace ProactiveSiteAdvisor\Database;

use ProactiveSiteAdvisor\Utils\Logger;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Creates or updates database tables using WordPress dbDelta() function.
 *
 * phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery -- Custom table management requires direct database queries.
 * phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching -- Database operations require fresh state and are not cacheable.
 * phpcs:disable PluginCheck.Security.DirectDB.UnescapedDBParameter -- Database identifiers are generated from trusted internal schema definitions.
 * phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table names and SQL identifiers are generated internally.
 *
 * @package ProactiveSiteAdvisor\Database
 * @since   1.0.0
 */
class SchemaBuilder
{
    /** Create or update all registered tables. */
    public static function createTables(): bool
    {
        $tables = SchemaRegistry::getTables();

        if (empty($tables)) {
            return false;
        }

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $success = true;

        foreach ($tables as $schema) {
            self::createTable($schema);

            if (!self::verifyTable($schema)) {
                $success = false;

                Logger::error('Database table verification failed', [
                    'table' => $schema->getFullName(),
                ]);
            }
        }

        return $success;
    }

    /** Create or update a single table. */
    public static function createTable(TableSchema $schema): array
    {
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $sql = $schema->toSql();

        Logger::debug('Creating database table', [
            'table' => $schema->getFullName(),
            'sql'   => $sql,
        ]);

        $result = dbDelta($sql);

        if (!empty($result)) {
            Logger::info('Database table created/updated', [
                'table'  => $schema->getFullName(),
                'result' => $result,
            ]);
        }

        return $result;
    }

    /** Verify the actual table structure against its registered schema. */
    private static function verifyTable(TableSchema $schema): bool
    {
        global $wpdb;

        $tableName = $schema->getName();

        if (!TableMaintenance::tableExists($tableName)) {
            return false;
        }

        $actualColumns   = TableMaintenance::getTableColumns($tableName);
        $expectedColumns = $schema->getColumns();

        if (empty($actualColumns) || empty($expectedColumns)) {
            return false;
        }

        $actualColumnMap = [];

        foreach ($actualColumns as $column) {
            $actualColumnMap[$column['Field']] = $column;
        }

        foreach ($expectedColumns as $name => $definition) {
            if (!isset($actualColumnMap[$name])) {
                return false;
            }

            if (!self::verifyColumn($definition, $actualColumnMap[$name])) {
                Logger::error('Database column verification failed', [
                    'table'  => $schema->getFullName(),
                    'column' => $name,
                ]);

                return false;
            }
        }

        $actualIndexes = $wpdb->get_results(
            "SHOW INDEX FROM `{$schema->getFullName()}`",
            ARRAY_A
        );

        if (!is_array($actualIndexes)) {
            return false;
        }

        return self::verifyIndexes($schema, $actualIndexes);
    }

    /** Verify a column definition against its actual database structure. */
    private static function verifyColumn(array $expected, array $actual): bool
    {
        $type = strtolower($actual['Type']);

        if (!preg_match('/^([a-z]+)(?:\((\d+)(?:,(\d+))?\))?(?:\s+unsigned)?$/', $type, $matches)) {
            return false;
        }

        $expectedType = strtolower($expected['type']);
        $actualType   = $matches[1];

        if ($expectedType !== $actualType) {
            return false;
        }

        if (isset($expected['length'])) {
            $length = (int)($matches[2] ?? 0);

            $isTinyIntBoolean = $expectedType === 'tinyint' && (int)$expected['length'] === 1;
            $isNonIntegerType = !in_array($expectedType, ['tinyint', 'smallint', 'mediumint', 'int', 'bigint'], true);

            if (($isTinyIntBoolean || $isNonIntegerType) && $length !== (int)$expected['length']) {
                return false;
            }
        }

        if (isset($expected['precision'], $expected['scale'])) {
            if (
                (int)($matches[2] ?? 0) !== (int)$expected['precision'] ||
                (int)($matches[3] ?? 0) !== (int)$expected['scale']
            ) {
                return false;
            }
        }

        $isUnsigned = strpos($type, 'unsigned') !== false;

        if (!empty($expected['unsigned']) !== $isUnsigned) {
            return false;
        }

        $isNullable = strtoupper($actual['Null']) === 'YES';

        if ($isNullable !== $expected['nullable']) {
            return false;
        }

        $isAutoIncrement = stripos((string)$actual['Extra'], 'auto_increment') !== false;

        return !empty($expected['auto_increment']) === $isAutoIncrement;
    }

    /** Verify primary, regular and unique indexes. */
    private static function verifyIndexes(TableSchema $schema, array $actualIndexes): bool
    {
        $actual = [];

        foreach ($actualIndexes as $index) {
            $name                                       = $index['Key_name'];
            $actual[$name][(int)$index['Seq_in_index']] = $index['Column_name'];
        }

        foreach ($actual as &$columns) {
            ksort($columns);
            $columns = array_values($columns);
        }
        unset($columns);

        $primaryKey = $schema->getPrimaryKey();

        if ($primaryKey !== null) {
            $expectedPrimary = array_map('trim', explode(',', $primaryKey));

            if (($actual['PRIMARY'] ?? []) !== $expectedPrimary) {
                return false;
            }
        }

        foreach ($schema->getIndexes() as $name => $columns) {
            if (($actual[$name] ?? []) !== $columns) {
                return false;
            }

            foreach ($actualIndexes as $index) {
                if (
                    $index['Key_name'] === $name &&
                    (int)$index['Non_unique'] !== 1
                ) {
                    return false;
                }
            }
        }

        foreach ($schema->getUniqueIndexes() as $name => $columns) {
            if (($actual[$name] ?? []) !== $columns) {
                return false;
            }

            foreach ($actualIndexes as $index) {
                if (
                    $index['Key_name'] === $name &&
                    (int)$index['Non_unique'] !== 0
                ) {
                    return false;
                }
            }
        }

        return true;
    }
}
