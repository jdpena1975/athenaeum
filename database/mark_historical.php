<?php
/**
 * mark_historical.php
 *
 * CLI script: auto-transition APPROVED bookings whose last slot date is in the
 * past to HISTORICAL.  Safe to run via cron or manually.
 *
 * Usage:
 *   php database/mark_historical.php
 *   php database/mark_historical.php --dry-run
 */

define('APP_ROOT', dirname(__DIR__));

$dryRun = in_array('--dry-run', $argv ?? [], true);

// Bootstrap database and domain classes.
// db.php assigns $pdo when included.
require_once APP_ROOT . '/includes/db.php';
require_once APP_ROOT . '/includes/BookingStatus.php';
require_once APP_ROOT . '/includes/ApiError.php';
require_once APP_ROOT . '/includes/AuditLogger.php';
require_once APP_ROOT . '/includes/StatusManager.php';
require_once APP_ROOT . '/includes/BookingStatusService.php';

$db      = $pdo;
$service = new BookingStatusService($db, new StatusManager(), new AuditLogger($db));
$today        = date('Y-m-d');

if ($dryRun) {
    $stmt = $db->prepare(
        'SELECT b.id, MAX(s.booking_date) as last_date
         FROM bookings b
         INNER JOIN booking_slots s ON s.booking_id = b.id
         WHERE b.status = :status
         GROUP BY b.id
         HAVING MAX(s.booking_date) < :today'
    );
    $stmt->execute([':status' => BookingStatus::APPROVED, ':today' => $today]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "[dry-run] Would mark " . count($rows) . " booking(s) as HISTORICAL.\n";
    foreach ($rows as $row) {
        echo "  - {$row['id']} (last slot: {$row['last_date']})\n";
    }
    exit(0);
}

$result = $service->markPastBookingsHistorical();

echo "[mark_historical] Marked: {$result['marked']}\n";

if (!empty($result['errors'])) {
    echo "[mark_historical] Errors (" . count($result['errors']) . "):\n";
    foreach ($result['errors'] as $e) {
        $msg = $e['error']['message'] ?? 'unknown';
        echo "  - {$e['booking_id']}: {$msg}\n";
    }
    exit(1);
}

exit(0);
