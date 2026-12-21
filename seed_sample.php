<?php
// seed_sample.php — Add 2 researchers who book the same day with different sessions
require __DIR__ . '/includes/db.php';

// ── Researcher 1 ──
$user1_id = bin2hex(random_bytes(16));
$hash = password_hash('password1', PASSWORD_DEFAULT);

$pdo->prepare(
    "INSERT OR IGNORE INTO profiles (id, email, first_name, last_name, password_hash, role, affiliation, phone, policies_accepted_at)
     VALUES (?, ?, ?, ?, ?, 'researcher', ?, ?, datetime('now'))"
)->execute([
    $user1_id,
    'maria.santos@utrgv.edu',
    'Maria', 'Santos',
    $hash,
    'UT Rio Grande Valley',
    '(956) 555-0101',
]);

// ── Researcher 2 ──
$user2_id = bin2hex(random_bytes(16));

$pdo->prepare(
    "INSERT OR IGNORE INTO profiles (id, email, first_name, last_name, password_hash, role, affiliation, phone, policies_accepted_at)
     VALUES (?, ?, ?, ?, ?, 'researcher', ?, ?, datetime('now'))"
)->execute([
    $user2_id,
    'james.harrington@tamu.edu',
    'James', 'Harrington',
    $hash,
    'Texas A&M University',
    '(979) 555-0202',
]);

// ── Shared booking date: next Monday from today ──
$target = new DateTime('next Monday');
$shared_date = $target->format('Y-m-d');

// Read configured slots from settings
$slots_json = $pdo->query("SELECT value FROM site_settings WHERE key = 'booking_slots_json'")->fetchColumn();
$slots = json_decode($slots_json ?: '[]', true) ?: [];

if (count($slots) < 2) {
    echo "ERROR: Need at least 2 configured sessions in Admin > Settings to seed sample bookings.\n";
    echo "Currently configured: " . count($slots) . " session(s).\n";
    exit(1);
}

$slot1 = $slots[0];
$slot2 = $slots[1];

// Booking 1 — Maria books first session
$b1_id = bin2hex(random_bytes(16));
$pdo->prepare(
    "INSERT INTO bookings (id, user_id, first_name, last_name, email, phone, affiliation, research_purpose, specific_materials, status)
     VALUES (?, ?, 'Maria', 'Santos', 'maria.santos@utrgv.edu', '(956) 555-0101', 'UT Rio Grande Valley',
             'Researching Alderbrook family correspondence from 1920-1940 for doctoral thesis on border town philanthropy.',
             'Alderbrook family letters, photographs, and financial records from the 1920s-1940s.',
             'PENDING')"
)->execute([$b1_id, $user1_id]);

$pdo->prepare("INSERT INTO booking_slots (booking_id, booking_date, slot) VALUES (?, ?, ?)")
    ->execute([$b1_id, $shared_date, $slot1['id']]);

// Booking 2 — James books second session
$b2_id = bin2hex(random_bytes(16));
$pdo->prepare(
    "INSERT INTO bookings (id, user_id, first_name, last_name, email, phone, affiliation, research_purpose, specific_materials, status)
     VALUES (?, ?, 'James', 'Harrington', 'james.harrington@tamu.edu', '(979) 555-0202', 'Texas A&M University',
             'Examining agricultural land records and irrigation district formation in Alderbrook County, 1900-1930.',
             'Land deeds, irrigation district maps, and county commissioner meeting minutes.',
             'APPROVED')"
)->execute([$b2_id, $user2_id]);

$pdo->prepare("INSERT INTO booking_slots (booking_id, booking_date, slot) VALUES (?, ?, ?)")
    ->execute([$b2_id, $shared_date, $slot2['id']]);

echo "Done! Two bookings created for {$shared_date}:\n";
echo "  Maria Santos  — {$slot1['id']} ({$slot1['label']}) — PENDING\n";
echo "  James Harrington — {$slot2['id']} ({$slot2['label']}) — APPROVED\n";
