<?php
/**
 * database/send_reminders.php
 *
 * CLI script for cron (e.g. daily at 7:00 AM):
 *   1. Sends 24-hour visit reminder emails to researchers with APPROVED visits tomorrow.
 *   2. Sends a "Today at the Desk" morning digest to email_admin listing today's confirmed visits.
 *
 * Idempotent: logs each reminder in notification_log so re-running never double-sends.
 * Usage: php database/send_reminders.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

define('APP_ROOT', dirname(__DIR__));
require_once APP_ROOT . '/includes/db_config.php';
$pdo = require APP_ROOT . '/includes/db.php';
require_once APP_ROOT . '/includes/Mailer.php';

$settings = [];
foreach ($pdo->query("SELECT key, value FROM site_settings")->fetchAll() as $row) {
    $settings[$row['key']] = $row['value'];
}
date_default_timezone_set($settings['timezone'] ?? 'America/Chicago');

if (trim((string)($settings['email_from'] ?? '')) === '') {
    echo "Email sender not configured (email_from is blank). Exiting.\n";
    exit(0);
}

$mailer = new Mailer($settings);
$site = htmlspecialchars($settings['site_title'] ?? 'Athenaeum', ENT_QUOTES, 'UTF-8');
$slotConfig = json_decode($settings['booking_slots_json'] ?? '[]', true) ?: [];
$slotLabels = [];
foreach ($slotConfig as $sc) {
    $slotLabels[$sc['id']] = ($sc['label'] ?? $sc['id']) . (!empty($sc['time']) ? ' (' . $sc['time'] . ')' : '');
}

$today = date('Y-m-d');
$tomorrow = date('Y-m-d', strtotime('+1 day'));

// ── 1. Researcher 24-hour visit reminders (tomorrow's APPROVED visits) ──
$stmt = $pdo->prepare(
    "SELECT DISTINCT b.id, b.first_name, b.last_name, b.email
     FROM bookings b
     JOIN booking_slots bs ON bs.booking_id = b.id
     WHERE b.status = 'APPROVED' AND bs.booking_date = ?"
);
$stmt->execute([$tomorrow]);
$tomorrowBookings = $stmt->fetchAll();

$remindersSent = 0;
foreach ($tomorrowBookings as $b) {
    $check = $pdo->prepare("SELECT 1 FROM notification_log WHERE booking_id = ? AND event = 'visit_reminder_24h' AND success = 1 LIMIT 1");
    $check->execute([$b['id']]);
    if ($check->fetchColumn()) {
        continue;
    }

    $slotStmt = $pdo->prepare("SELECT slot FROM booking_slots WHERE booking_id = ? AND booking_date = ? ORDER BY slot");
    $slotStmt->execute([$b['id'], $tomorrow]);
    $slots = array_map(fn($s) => $slotLabels[$s] ?? $s, $slotStmt->fetchAll(PDO::FETCH_COLUMN));

    $first = htmlspecialchars($b['first_name'] ?: 'Researcher', ENT_QUOTES, 'UTF-8');
    $dateNice = date('l, F j, Y', strtotime($tomorrow));
    $slotHtml = htmlspecialchars(implode(', ', $slots), ENT_QUOTES, 'UTF-8');
    $subject = "Reminder: Research Visit Tomorrow – {$site}";
    $body = "<h2 style='color:#1e3a5f'>Your research visit is tomorrow.</h2>
             <p>Hi {$first},</p>
             <p>This is a friendly reminder of your confirmed visit to <strong>{$site}</strong>:</p>
             <p><b>Date:</b> {$dateNice}<br><b>Session(s):</b> {$slotHtml}</p>
             <p>Please let us know as soon as possible if your plans change.</p>";

    $ok = $mailer->send($b['email'], $subject, $body);
    $pdo->prepare("INSERT INTO notification_log (booking_id, event, recipient_email, subject, success) VALUES (?, 'visit_reminder_24h', ?, ?, ?)")
        ->execute([$b['id'], $b['email'], $subject, $ok ? 1 : 0]);
    if ($ok) $remindersSent++;
}

// ── 2. Staff Morning Desk Digest (today's APPROVED visits) ──
$adminEmail = trim((string)($settings['email_admin'] ?? ''));
$digestSent = 0;
if ($adminEmail !== '') {
    $digestKey = 'desk_digest_' . $today;
    $check = $pdo->prepare("SELECT 1 FROM notification_log WHERE event = ? AND success = 1 LIMIT 1");
    $check->execute([$digestKey]);
    if (!$check->fetchColumn()) {
        $todayStmt = $pdo->prepare(
            "SELECT b.first_name, b.last_name, b.affiliation, b.specific_materials, bs.slot
             FROM bookings b
             JOIN booking_slots bs ON bs.booking_id = b.id
             WHERE b.status = 'APPROVED' AND bs.booking_date = ?
             ORDER BY bs.slot, b.last_name"
        );
        $todayStmt->execute([$today]);
        $visits = $todayStmt->fetchAll();

        if (!empty($visits)) {
            $dateNice = date('l, F j, Y', strtotime($today));
            $itemsHtml = '';
            foreach ($visits as $v) {
                $name = htmlspecialchars(trim($v['first_name'] . ' ' . $v['last_name']), ENT_QUOTES, 'UTF-8');
                $sl = htmlspecialchars($slotLabels[$v['slot']] ?? $v['slot'], ENT_QUOTES, 'UTF-8');
                $itemsHtml .= "<li><strong>{$sl}</strong> — {$name}</li>";
            }
            $subject = "Today at the Desk ({$dateNice}) – {$site}";
            $body = "<h2 style='color:#1e3a5f'>Today's Reading Room Schedule</h2>
                     <p>You have <strong>" . count($visits) . "</strong> confirmed session(s) scheduled for {$dateNice}:</p>
                     <ul>{$itemsHtml}</ul>
                     <p>Sign in to the Admin Dashboard to print Today's Pull List.</p>";
            $ok = $mailer->send($adminEmail, $subject, $body);
            $pdo->prepare("INSERT INTO notification_log (booking_id, event, recipient_email, subject, success) VALUES (NULL, ?, ?, ?, ?)")
                ->execute([$digestKey, $adminEmail, $subject, $ok ? 1 : 0]);
            if ($ok) $digestSent = 1;
        }
    }
}

echo "Reminders sent: {$remindersSent} | Morning desk digest sent: {$digestSent}\n";
