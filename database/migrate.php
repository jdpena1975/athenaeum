<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$dbFile = $root . '/data/database.sqlite';
$dbDir = dirname($dbFile);

if (!is_dir($dbDir)) {
    if (!mkdir($dbDir, 0755, true) && !is_dir($dbDir)) {
        fwrite(STDERR, "[migrate] Could not create DB directory: {$dbDir}\n");
        exit(1);
    }
}

if (!is_writable($dbDir)) {
    fwrite(STDERR, "[migrate] DB directory is not writable: {$dbDir}\n");
    fwrite(STDERR, "[migrate] On shared hosting, fix permissions before running migrations.\n");
    exit(1);
}

require $root . '/includes/db.php';

$required = [
    'profiles',
    'bookings',
    'booking_slots',
    'blocked_dates',
    'closures',
    'site_settings',
    'booking_notes',
    'audit_log',
    'schema_version',
    'login_attempts',
];

$check = $pdo->query("SELECT name FROM sqlite_master WHERE type='table'")->fetchAll(PDO::FETCH_COLUMN);
$missing = array_values(array_diff($required, $check));
if (!empty($missing)) {
    fwrite(STDERR, '[migrate] Missing required tables: ' . implode(', ', $missing) . "\n");
    exit(1);
}

$version = $pdo->query("SELECT version FROM schema_version WHERE id = 1")->fetchColumn();
$version = $version !== false ? (string)$version : 'unknown';

echo "[migrate] OK\n";
echo "[migrate] Database: {$dbFile}\n";
echo "[migrate] Schema version: {$version}\n";
