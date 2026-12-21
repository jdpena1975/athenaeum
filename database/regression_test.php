<?php
define('APP_ROOT', dirname(__DIR__));
error_reporting(E_ALL);
ini_set('display_errors', '1');

require_once APP_ROOT . '/includes/db_config.php';
$pdo = require APP_ROOT . '/includes/db.php';
require_once APP_ROOT . '/includes/StatusManager.php';
require_once APP_ROOT . '/includes/BookingStatus.php';
require_once APP_ROOT . '/includes/Mailer.php';
require_once APP_ROOT . '/includes/NotificationService.php';
require_once APP_ROOT . '/includes/AuditLogger.php';
require_once APP_ROOT . '/includes/BookingStatusService.php';

$passed = 0;
$failed = 0;
$tests = [];

echo str_repeat('=', 60) . "\n";
echo "Booking System - Regression Tests\n";
echo str_repeat('=', 60) . "\n\n";

// StatusManager matrix tests
try {
    $sm = new StatusManager();
    assert($sm->canTransition('PENDING', 'APPROVED'), 'PENDING to APPROVED should work');
    assert(!$sm->canTransition('APPROVED', 'DENIED'), 'APPROVED to DENIED should fail');
    assert(!$sm->canRoleTargetStatus('Researcher', 'APPROVED'), 'Researcher cannot approve');
    assert($sm->canRoleTargetStatus('Staff', 'APPROVED'), 'Staff can approve');
    $passed++;
    $tests[] = "PASS: StatusManager transitions and role permissions";
} catch (Throwable $e) {
    $failed++;
    $tests[] = "FAIL: StatusManager - " . $e->getMessage();
}

// BookingStatus constants
try {
    assert(count(BookingStatus::all()) === 8, 'Should have 8 statuses');
    assert(BookingStatus::isValid('PENDING'), 'PENDING should be valid');
    assert(!BookingStatus::isValid('INVALID'), 'INVALID should fail');
    $passed++;
    $tests[] = "PASS: BookingStatus constants";
} catch (Throwable $e) {
    $failed++;
    $tests[] = "FAIL: BookingStatus - " . $e->getMessage();
}

// Database tables
foreach (['bookings', 'booking_slots', 'booking_notes', 'audit_log', 'notification_log', 'profiles'] as $t) {
    try {
        $pdo->query("SELECT COUNT(*) FROM $t")->fetchColumn();
        $passed++;
        $tests[] = "PASS: Table exists - $t";
    } catch (Throwable $e) {
        $failed++;
        $tests[] = "FAIL: Table missing - $t";
    }
}

// Class instantiation
try {
    $al = new AuditLogger($pdo);
    $sm = new StatusManager();
    $bss = new BookingStatusService($pdo, $sm, $al);
    $passed++;
    $tests[] = "PASS: All core classes instantiate";
} catch (Throwable $e) {
    $failed++;
    $tests[] = "FAIL: Class instantiation - " . $e->getMessage();
}

// Mailer + NotificationService
try {
    $m = new Mailer(['site_title' => 'T', 'email_from' => 't@l', 'email_method' => 'php_mail']);
    $ns = new NotificationService($pdo, $m, []);
    $passed++;
    $tests[] = "PASS: Mailer and NotificationService instantiate";
} catch (Throwable $e) {
    $failed++;
    $tests[] = "FAIL: Notification - " . $e->getMessage();
}

// Results
echo "\n";
foreach ($tests as $t) { echo "$t\n"; }
echo "\n" . str_repeat('=', 60) . "\n";
echo "Passed: $passed | Failed: $failed | Total: " . ($passed + $failed) . "\n";
echo str_repeat('=', 60) . "\n";

exit($failed > 0 ? 1 : 0);
