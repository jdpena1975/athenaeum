<?php
// includes/sample_data.php — Sample data seeder & cleaner
// All sample researcher emails use @sample.museum domain for easy identification.

/**
 * Seed a rich set of sample data into the database.
 * Safe to call multiple times — skips if already seeded.
 */
function seed_sample_data(PDO $pdo): void {
    // Check if already seeded
    $check = $pdo->query("SELECT value FROM site_settings WHERE key = 'sample_data_loaded'")->fetchColumn();
    if ($check === '1') return;

    $hash = password_hash('password1', PASSWORD_DEFAULT);

    // ── Read configured slots ──
    $slots_json = $pdo->query("SELECT value FROM site_settings WHERE key = 'booking_slots_json'")->fetchColumn();
    $slots = json_decode($slots_json ?: '[]', true) ?: [];

    // If no slots configured yet, create default sessions so sample data works
    if (count($slots) < 2) {
        $slots = [
            ['id' => 'A', 'label' => 'Morning Session', 'time' => '9:00 AM - 12:00 PM'],
            ['id' => 'B', 'label' => 'Afternoon Session', 'time' => '1:00 PM - 4:00 PM'],
        ];
        $pdo->prepare("INSERT OR REPLACE INTO site_settings (key, value) VALUES (?, ?)")
            ->execute(['booking_slots_json', json_encode($slots)]);
    }

    // If no open_days configured, set weekdays
    $od = $pdo->query("SELECT value FROM site_settings WHERE key = 'open_days'")->fetchColumn();
    if (!$od || $od === '[]') {
        $pdo->prepare("INSERT OR REPLACE INTO site_settings (key, value) VALUES (?, ?)")
            ->execute(['open_days', json_encode([1,2,3,4,5])]);
    }

    // ── Sample Researchers ──
    $researchers = [
        [
            'email' => 'maria.santos@sample.museum',
            'first' => 'Maria', 'last' => 'Santos',
            'affiliation' => 'UT Rio Grande Valley',
            'phone' => '(956) 555-0101',
        ],
        [
            'email' => 'james.harrington@sample.museum',
            'first' => 'James', 'last' => 'Harrington',
            'affiliation' => 'Texas A&M University',
            'phone' => '(979) 555-0202',
        ],
        [
            'email' => 'elena.garza@sample.museum',
            'first' => 'Elena', 'last' => 'Garza',
            'affiliation' => 'University of Texas at Austin',
            'phone' => '(512) 555-0303',
        ],
        [
            'email' => 'david.chen@sample.museum',
            'first' => 'David', 'last' => 'Chen',
            'affiliation' => 'Rice University',
            'phone' => '(713) 555-0404',
        ],
        [
            'email' => 'sarah.mitchell@sample.museum',
            'first' => 'Sarah', 'last' => 'Mitchell',
            'affiliation' => 'City Historical Society',
            'phone' => '(956) 555-0505',
        ],
    ];

    $now = date('Y-m-d H:i:s');
    $user_ids = [];
    $prof_stmt = $pdo->prepare(
        "INSERT OR IGNORE INTO profiles (id, email, first_name, last_name, password_hash, role, affiliation, phone, policies_accepted_at)
         VALUES (?, ?, ?, ?, ?, 'researcher', ?, ?, ?)"
    );
    foreach ($researchers as $r) {
        $uid = bin2hex(random_bytes(16));
        $prof_stmt->execute([
            $uid, $r['email'], $r['first'], $r['last'],
            $hash,
            $r['affiliation'], $r['phone'], $now,
        ]);
        $user_ids[$r['email']] = $uid;
    }

    // ── Sample Staff ──
    $staff_id = bin2hex(random_bytes(16));
    $prof_stmt2 = $pdo->prepare(
        "INSERT OR IGNORE INTO profiles (id, email, first_name, last_name, password_hash, role, phone)
         VALUES (?, ?, ?, ?, ?, ?, ?)"
    );
    $prof_stmt2->execute([
        $staff_id, 'staff.demo@sample.museum', 'Demo', 'Staff',
        $hash, 'staff_view', '(956) 555-0600',
    ]);

    // ── Sample Bookings ──
    $open_days_raw = $pdo->query("SELECT value FROM site_settings WHERE key = 'open_days'")->fetchColumn();
    $open_days = json_decode($open_days_raw ?: '[1,2,3,4,5]', true) ?: [1,2,3,4,5];

    // Helper: find next business day N days from now
    $find_biz_day = function(int $offset) use ($open_days): string {
        $d = new DateTime();
        $found = 0;
        while ($found < $offset) {
            $d->modify('+1 day');
            if (in_array((int)$d->format('w'), $open_days)) $found++;
        }
        return $d->format('Y-m-d');
    };

    $slot1 = $slots[0]['id'];
    $slot2 = $slots[1]['id'] ?? $slots[0]['id'];

    $booking_stmt = $pdo->prepare(
        "INSERT INTO bookings (id, user_id, first_name, last_name, email, phone, affiliation, research_purpose, specific_materials, status, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $note_stmt = $pdo->prepare("INSERT INTO booking_notes (booking_id, content, note_type, author_name) VALUES (?, ?, 'communication', 'System')");
    $slot_stmt = $pdo->prepare("INSERT INTO booking_slots (booking_id, booking_date, slot) VALUES (?, ?, ?)");

    $bookings = [
        // 1. Pending — Maria, 15 biz days out, slot A
        [
            'user' => 'maria.santos@sample.museum',
            'first' => 'Maria', 'last' => 'Santos',
            'purpose' => 'Researching historical family correspondence from 1920-1940 for a doctoral thesis on early 20th century philanthropy.',
            'materials' => 'Family letters, photographs, and financial records from the 1920s-1940s.',
            'status' => 'PENDING', 'notes' => null,
            'date_offset' => 15, 'slot' => $slot1,
            'created' => (new DateTime('-2 days'))->format('Y-m-d H:i:s'),
        ],
        // 2. Approved — James, 12 biz days out, slot B
        [
            'user' => 'james.harrington@sample.museum',
            'first' => 'James', 'last' => 'Harrington',
            'purpose' => 'Examining agricultural land records and irrigation district formation in Alderbrook County, 1900-1930.',
            'materials' => 'Land deeds, irrigation district maps, and county commissioner meeting minutes.',
            'status' => 'APPROVED', 'notes' => 'Materials pulled and ready in Reading Room B.',
            'date_offset' => 12, 'slot' => $slot2,
            'created' => (new DateTime('-5 days'))->format('Y-m-d H:i:s'),
        ],
        // 3. Pending — Elena, 20 biz days out, slot A
        [
            'user' => 'elena.garza@sample.museum',
            'first' => 'Elena', 'last' => 'Garza',
            'purpose' => 'Documenting the history of Mexican-American civic organizations in the Rio Grande Valley, 1950-1970.',
            'materials' => 'Club charters, membership rolls, fundraiser programs, and newspaper clippings.',
            'status' => 'PENDING', 'notes' => null,
            'date_offset' => 20, 'slot' => $slot1,
            'created' => (new DateTime('-1 day'))->format('Y-m-d H:i:s'),
        ],
        // 4. Denied — David, would have been 11 biz days out
        [
            'user' => 'david.chen@sample.museum',
            'first' => 'David', 'last' => 'Chen',
            'purpose' => 'Analyzing pre-war commercial trade routes through the regional customs district.',
            'materials' => 'Customs declarations, shipping manifests, and import/export logs.',
            'status' => 'DENIED', 'notes' => 'Requested materials are currently undergoing conservation treatment. Please try again in 60 days.',
            'date_offset' => 11, 'slot' => $slot2,
            'created' => (new DateTime('-7 days'))->format('Y-m-d H:i:s'),
        ],
        // 5. Approved — Sarah, 18 biz days out, both slots
        [
            'user' => 'sarah.mitchell@sample.museum',
            'first' => 'Sarah', 'last' => 'Mitchell',
            'purpose' => 'Compiling biographical data on founding families for the Historical Society exhibit opening in Fall.',
            'materials' => 'Family bibles, birth/death records, early photographs, and city founding documents.',
            'status' => 'APPROVED', 'notes' => 'Full-day researcher. Please prepare both morning and afternoon carts.',
            'date_offset' => 18, 'slot' => 'BOTH',
            'created' => (new DateTime('-3 days'))->format('Y-m-d H:i:s'),
        ],
        // 6. Pending — Maria again (repeat visitor), 25 biz days out, slot B
        [
            'user' => 'maria.santos@sample.museum',
            'first' => 'Maria', 'last' => 'Santos',
            'purpose' => 'Follow-up visit to review additional estate documents discovered during cataloging.',
            'materials' => 'Newly cataloged estate ledgers and personal diaries.',
            'status' => 'PENDING', 'notes' => null,
            'date_offset' => 25, 'slot' => $slot2,
            'created' => (new DateTime())->format('Y-m-d H:i:s'),
        ],
        // 7. Approved — Elena, 14 biz days out, slot B (second visit)
        [
            'user' => 'elena.garza@sample.museum',
            'first' => 'Elena', 'last' => 'Garza',
            'purpose' => 'Photographing selected documents for university digital archive project (pre-approved by archivist).',
            'materials' => 'Pre-selected documents from Collection 47 — civic organizations box 3-5.',
            'status' => 'APPROVED', 'notes' => 'Photography approved. Ensure copy stand is set up in advance.',
            'date_offset' => 14, 'slot' => $slot2,
            'created' => (new DateTime('-4 days'))->format('Y-m-d H:i:s'),
        ],
    ];

    foreach ($bookings as $b) {
        $bid = bin2hex(random_bytes(16));
        $uid = $user_ids[$b['user']];
        $bdate = $find_biz_day($b['date_offset']);

        $booking_stmt->execute([
            $bid, $uid, $b['first'], $b['last'], $b['user'],
            $researchers[array_search($b['user'], array_column($researchers, 'email'))]['phone'] ?? '',
            $researchers[array_search($b['user'], array_column($researchers, 'email'))]['affiliation'] ?? '',
            $b['purpose'], $b['materials'], $b['status'], $b['created'],
        ]);

        if (!empty($b['notes'])) {
            $note_stmt->execute([$bid, $b['notes']]);
        }

        if ($b['slot'] === 'BOTH') {
            $slot_stmt->execute([$bid, $bdate, $slot1]);
            $slot_stmt->execute([$bid, $bdate, $slot2]);
        } else {
            $slot_stmt->execute([$bid, $bdate, $b['slot']]);
        }
    }

    // ── Sample Blocked Dates ──
    $bd_stmt = $pdo->prepare("INSERT INTO blocked_dates (blocked_date, slot, reason, label, staff_only) VALUES (?, ?, ?, ?, ?)");
        // ── Sample Closures ──
        $closure_stmt = $pdo->prepare("INSERT INTO closures (closure_date, slot, reason, label, staff_only) VALUES (?, ?, ?, ?, ?)");

    // Block a date 30 biz days out (full day — building maintenance)
    $bd_stmt->execute([$find_biz_day(30), null, 'Building Maintenance', 'Planned', 0]);
        $closure_stmt->execute([$find_biz_day(30), null, 'Building Maintenance', 'Planned', 0]);

    // Block a morning slot 22 biz days out (staff event)
    $bd_stmt->execute([$find_biz_day(22), $slot1, 'Staff Training', 'Internal', 1]);
        $closure_stmt->execute([$find_biz_day(22), $slot1, 'Staff Training', 'Internal', 1]);

    // Mark as seeded
    $pdo->prepare("INSERT OR REPLACE INTO site_settings (key, value) VALUES (?, ?)")
        ->execute(['sample_data_loaded', '1']);
}

/**
 * Remove all sample data (researchers, bookings, blocked dates, staff with @sample.museum emails).
    * Remove all sample data (researchers, bookings, closures, staff with @sample.museum emails).
 */
function clear_sample_data(PDO $pdo): void {
    // Delete booking slots for sample bookings
    $pdo->exec("DELETE FROM booking_slots WHERE booking_id IN (SELECT id FROM bookings WHERE email LIKE '%@sample.museum')");

    // Delete sample bookings
    $pdo->exec("DELETE FROM bookings WHERE email LIKE '%@sample.museum'");

    // Delete sample profiles
    $pdo->exec("DELETE FROM profiles WHERE email LIKE '%@sample.museum'");

    // Delete sample blocked dates (those with labels 'Planned' or 'Internal' from seed)
    $pdo->exec("DELETE FROM blocked_dates WHERE label IN ('Planned', 'Internal')");
    // Delete sample closures (those with labels 'Planned' or 'Internal' from seed)
    $pdo->exec("DELETE FROM closures WHERE label IN ('Planned', 'Internal')");

    // Remove the seeded flag
    $pdo->exec("DELETE FROM site_settings WHERE key = 'sample_data_loaded'");
}
