<?php

declare(strict_types=1);

function db_migration_report_app_root(): string
{
    if (defined('APP_ROOT')) {
        return APP_ROOT;
    }

    return dirname(__DIR__);
}

function db_migration_report_path(): string
{
    return db_migration_report_app_root() . '/data/migration_reports.json';
}

function db_migration_read_reports(): array
{
    $path = db_migration_report_path();
    if (!is_file($path)) {
        return [];
    }

    $raw = file_get_contents($path);
    if ($raw === false || trim($raw) === '') {
        return [];
    }

    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        return [];
    }

    return array_values(array_filter($decoded, static fn($row) => is_array($row)));
}

function db_migration_write_report(array $report): void
{
    $path = db_migration_report_path();
    $dir = dirname($path);
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('Unable to create migration report directory.');
    }

    $reports = db_migration_read_reports();
    array_unshift($reports, $report);
    $reports = array_slice($reports, 0, 20);

    $json = json_encode($reports, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        throw new RuntimeException('Unable to encode migration report JSON.');
    }

    if (file_put_contents($path, $json, LOCK_EX) === false) {
        throw new RuntimeException('Unable to write migration report file.');
    }
}
