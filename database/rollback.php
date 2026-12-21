<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$dbFile = $root . '/data/database.sqlite';

if (!file_exists($dbFile)) {
    echo "[rollback] No database file found. Nothing to rollback.\n";
    exit(0);
}

try {
    $pdo = new PDO('sqlite:' . $dbFile);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->beginTransaction();

    $tables = [
        'login_attempts',
        'audit_log',
        'booking_notes',
        'booking_slots',
        'blocked_dates',
        'bookings',
        'site_settings',
        'profiles',
        'schema_version',
    ];

        $tables = [
            'login_attempts',
            'audit_log',
            'booking_notes',
            'booking_slots',
            'closures',
            'bookings',
            'site_settings',
            'profiles',
            'schema_version',
        ];
    foreach ($tables as $table) {
        $pdo->exec('DROP TABLE IF EXISTS ' . $table);
    }

    $pdo->commit();

    if (!unlink($dbFile)) {
        fwrite(STDERR, "[rollback] Tables dropped, but could not delete file: {$dbFile}\n");
        exit(1);
    }

    echo "[rollback] OK\n";
    echo "[rollback] Removed database file: {$dbFile}\n";
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, '[rollback] Failed: ' . $e->getMessage() . "\n");
    exit(1);
}
