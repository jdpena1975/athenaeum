<?php

declare(strict_types=1);

require_once __DIR__ . '/db_config.php';

function db_migration_current_driver(PDO $pdo): string
{
    return strtolower((string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME));
}

function db_migration_quote_identifier(string $driver, string $identifier): string
{
    if ($driver === 'mysql') {
        return '`' . str_replace('`', '``', $identifier) . '`';
    }
    return '"' . str_replace('"', '""', $identifier) . '"';
}

function db_migration_table_exists(PDO $pdo, string $driver, string $table): bool
{
    if ($driver === 'mysql') {
        $stmt = $pdo->prepare('SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ? LIMIT 1');
        $stmt->execute([$table]);
        return (bool)$stmt->fetchColumn();
    }

    if ($driver === 'pgsql') {
        $stmt = $pdo->prepare("SELECT 1 FROM information_schema.tables WHERE table_schema = 'public' AND table_name = ? LIMIT 1");
        $stmt->execute([$table]);
        return (bool)$stmt->fetchColumn();
    }

    $stmt = $pdo->prepare("SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = ? LIMIT 1");
    $stmt->execute([$table]);
    return (bool)$stmt->fetchColumn();
}

function db_migration_target_columns(PDO $pdo, string $driver, string $table): array
{
    if ($driver === 'mysql') {
        $stmt = $pdo->prepare('SELECT COLUMN_NAME FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? ORDER BY ORDINAL_POSITION');
        $stmt->execute([$table]);
        return array_map(static fn(array $row) => (string)$row['COLUMN_NAME'], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    if ($driver === 'pgsql') {
        $stmt = $pdo->prepare("SELECT column_name FROM information_schema.columns WHERE table_schema = 'public' AND table_name = ? ORDER BY ordinal_position");
        $stmt->execute([$table]);
        return array_map(static fn(array $row) => (string)$row['column_name'], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    $stmt = $pdo->query('PRAGMA table_info(' . $table . ')');
    return array_map(static fn(array $row) => (string)$row['name'], $stmt->fetchAll(PDO::FETCH_ASSOC));
}

function db_migration_known_table_order(): array
{
    return [
        'profiles',
        'bookings',
        'booking_slots',
        'closures',
        'site_settings',
        'booking_notes',
        'audit_log',
        'schema_version',
        'login_attempts',
        'notification_log',
        'module_migrations',
        'finding_aids',
        'finding_aid_components',
        'finding_aid_component_boxes',
        'core_module_registry',
    ];
}

function db_migration_sqlite_tables(PDO $source): array
{
    $stmt = $source->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name");
    return array_map(static fn(array $row) => (string)$row['name'], $stmt->fetchAll(PDO::FETCH_ASSOC));
}

function db_migrate_sqlite_to_target(PDO $source, array $targetConfig): array
{
    $sourceDriver = db_migration_current_driver($source);
    if ($sourceDriver !== 'sqlite') {
        throw new RuntimeException('Migration source must be SQLite.');
    }

    $target = db_connect_with_config($targetConfig);
    $targetDriver = db_migration_current_driver($target);
    if (!in_array($targetDriver, ['mysql', 'pgsql'], true)) {
        throw new RuntimeException('Migration target must be MySQL/MariaDB or PostgreSQL.');
    }

    if (function_exists('db_initialize_non_sqlite')) {
        db_initialize_non_sqlite($target, $targetDriver);
    }

    $sourceTables = db_migration_sqlite_tables($source);
    $ordered = db_migration_known_table_order();
    $priority = array_values(array_intersect($ordered, $sourceTables));
    $remaining = array_values(array_diff($sourceTables, $priority));
    $copyTables = array_merge($priority, $remaining);

    $copied = [];
    $skipped = [];

    $target->beginTransaction();
    try {
        // Clear destination tables in reverse dependency order.
        for ($i = count($copyTables) - 1; $i >= 0; $i--) {
            $table = $copyTables[$i];
            if (!db_migration_table_exists($target, $targetDriver, $table)) {
                continue;
            }
            $quoted = db_migration_quote_identifier($targetDriver, $table);
            $target->exec('DELETE FROM ' . $quoted);
        }

        foreach ($copyTables as $table) {
            if (!db_migration_table_exists($target, $targetDriver, $table)) {
                $skipped[] = ['table' => $table, 'reason' => 'missing target table'];
                continue;
            }

            $targetColumns = db_migration_target_columns($target, $targetDriver, $table);
            if (empty($targetColumns)) {
                $skipped[] = ['table' => $table, 'reason' => 'no target columns'];
                continue;
            }

            $rows = $source->query('SELECT * FROM "' . str_replace('"', '""', $table) . '"')->fetchAll(PDO::FETCH_ASSOC);
            if (empty($rows)) {
                $copied[] = ['table' => $table, 'rows' => 0];
                continue;
            }

            $sourceColumns = array_keys($rows[0]);
            $columns = array_values(array_intersect($sourceColumns, $targetColumns));
            if (empty($columns)) {
                $skipped[] = ['table' => $table, 'reason' => 'no compatible columns'];
                continue;
            }

            $quotedColumns = array_map(static fn(string $col) => db_migration_quote_identifier($targetDriver, $col), $columns);
            $placeholders = implode(',', array_fill(0, count($columns), '?'));
            $insertSql = 'INSERT INTO ' . db_migration_quote_identifier($targetDriver, $table)
                . ' (' . implode(',', $quotedColumns) . ') VALUES (' . $placeholders . ')';
            $insert = $target->prepare($insertSql);

            $count = 0;
            foreach ($rows as $row) {
                $values = [];
                foreach ($columns as $col) {
                    $values[] = $row[$col] ?? null;
                }
                $insert->execute($values);
                $count++;
            }

            $copied[] = ['table' => $table, 'rows' => $count];
        }

        $target->commit();
    } catch (Throwable $e) {
        if ($target->inTransaction()) {
            $target->rollBack();
        }
        throw $e;
    }

    return [
        'target_driver' => $targetDriver,
        'copied' => $copied,
        'skipped' => $skipped,
    ];
}
