<?php
// ═══════════════════════════════════════════════════════════════════
// BOOKING FLOW
// ═══════════════════════════════════════════════════════════════════

// API: Researcher search (for staff booking form)
Flight::route('GET /api/researchers/search', function() {
    if (!Auth::isLoggedIn() || !in_array(Auth::role(), ['super_admin', 'staff_admin', 'staff_view'])) {
        Flight::halt(403);
        return;
    }
    $q = trim(Flight::request()->query->q ?? '');
    if (strlen($q) < 2) {
        header('Content-Type: application/json');
        echo '[]';
        return;
    }
    $db = Flight::db();
    $stmt = $db->prepare(
        "SELECT id, name_prefix, first_name, last_name, email, affiliation FROM profiles
         WHERE role = 'researcher' AND deactivated_at IS NULL
         AND (first_name || ' ' || last_name LIKE ? OR email LIKE ?)
         ORDER BY last_name, first_name LIMIT 10"
    );
    $like = '%' . $q . '%';
    $stmt->execute([$like, $like]);
    header('Content-Type: application/json');
    echo json_encode($stmt->fetchAll());
});

// API: Calendar availability data (JSON)
Flight::route('GET /api/calendar-data', function() {
    if (!Auth::isLoggedIn()) {
        Flight::halt(401);
        return;
    }

    $settings = Flight::getSettings();
    $month = (int)(Flight::request()->query->month ?? date('n'));
    $year = (int)(Flight::request()->query->year ?? date('Y'));
    if ($month < 1 || $month > 12) $month = (int)date('n');
    if ($year < 2000 || $year > 2100) $year = (int)date('Y');

    $days_in_month = (int)date('t', mktime(0,0,0,$month,1,$year));
    $start_date = sprintf("%04d-%02d-01", $year, $month);
    $end_date = sprintf("%04d-%02d-%02d", $year, $month, $days_in_month);

    // Closures (exclude staff-only from public view)
    // Full-day blocks: slot IS NULL; per-slot blocks: slot = specific ID
    $stmt = Flight::db()->prepare("SELECT closure_date, slot FROM closures WHERE closure_date BETWEEN ? AND ? AND staff_only = 0");
    $stmt->execute([$start_date, $end_date]);
    $closure_rows = $stmt->fetchAll();
    $closures = []; // full-day closure dates
    $closure_slots = []; // date => [slot_id, ...]
    foreach ($closure_rows as $cr) {
        if ($cr['slot'] === null) {
            $closures[] = $cr['closure_date'];
        } else {
            $closure_slots[$cr['closure_date']][] = $cr['slot'];
        }
    }
    // Booked slot counts (PENDING or APPROVED)
    $stmt = Flight::db()->prepare(
        "SELECT bs.booking_date, bs.slot, COUNT(*) as cnt
         FROM booking_slots bs
         JOIN bookings b ON bs.booking_id = b.id
         WHERE bs.booking_date BETWEEN ? AND ?
         AND b.status IN ('PENDING','APPROVED')
         GROUP BY bs.booking_date, bs.slot"
    );
    $stmt->execute([$start_date, $end_date]);
    $booked = [];
    foreach ($stmt->fetchAll() as $r) {
        $booked[$r['booking_date']][$r['slot']] = (int)$r['cnt'];
    }

    $slots = json_decode($settings['booking_slots_json'] ?? '[]', true);
    $open_days = json_decode($settings['open_days'] ?? '[1,2,3,4,5]', true);

    header('Content-Type: application/json');
    echo json_encode([
        'month' => $month,
        'year' => $year,
        'days_in_month' => $days_in_month,
        'first_dow' => (int)date('w', mktime(0,0,0,$month,1,$year)),
        'slots' => $slots ?: [],
        'open_days' => $open_days ?: [1,2,3,4,5],
        'lead_time_days' => (int)($settings['lead_time_days'] ?? 10),
        'max_advance_days' => (int)($settings['max_advance_days'] ?? 90),
        'max_per_slot' => (int)($settings['max_researchers_per_slot'] ?? 1),
        'closures' => $closures,
        'closure_slots' => (object)$closure_slots,
        'booked' => (object)$booked,
    ]);
});

// Booking request page
Flight::route('GET /booking/request', function() {
    $settings = Flight::getSettings();
    if (($settings['internal_use_only'] ?? '0') === '1' && !in_array(Auth::role(), ['super_admin', 'staff_admin', 'staff_view'], true)) {
        Flight::redirect('/?internal_only=1');
        return;
    }
    if (!Auth::isLoggedIn()) {
        Flight::redirect('/policies');
        return;
    }
    Flight::renderLayout('booking/request');
});

// Keep legacy URL working
Flight::route('GET /booking/step1', function() {
    Flight::redirect('/booking/request');
});

// Submit booking
Flight::route('POST /booking/submit', function() {
    if (!Auth::isLoggedIn()) {
        Flight::halt(401);
        return;
    }

    $db = Flight::db();
    $data = Flight::request()->data;
    $settings = Flight::getSettings();
    if (($settings['internal_use_only'] ?? '0') === '1' && !in_array(Auth::role(), ['super_admin', 'staff_admin', 'staff_view'], true)) {
        Flight::redirect('/?internal_only=1');
        return;
    }
    $selected_materials = json_decode((string)($data->selected_materials_json ?? '[]'), true);
    if (!is_array($selected_materials)) {
        $selected_materials = [];
    }

    // Check max open bookings per researcher
    $max_open = (int)($settings['max_open_bookings_per_researcher'] ?? 5);
    if ($max_open > 0 && Auth::role() === 'researcher') {
        $open_stmt = $db->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = ? AND status IN ('PENDING','APPROVED')");
        $open_stmt->execute([Auth::user()]);
        if ((int)$open_stmt->fetchColumn() >= $max_open) {
            Flight::renderLayout('booking/request', ['error' => "You already have the maximum of {$max_open} open booking request(s). Please wait for existing requests to complete or cancel one first."]);
            return;
        }
    }

    // Check max materials per booking
    $max_materials = (int)($settings['max_materials_per_booking'] ?? 25);
    if ($max_materials > 0 && count($selected_materials) > $max_materials) {
        Flight::renderLayout('booking/request', ['error' => "You may select at most {$max_materials} archive item(s) per visit request."]);
        return;
    }

    // Validate required fields
    if (empty($data->booking_date) || empty($data->slots) || empty($data->research_purpose)) {
        Flight::renderLayout('booking/request', ['error' => 'Please select a date, at least one time slot, and describe your research purpose.']);
        return;
    }

    $date = $data->booking_date;
    $slots = is_array($data->slots) ? $data->slots : [$data->slots];

    // Validate date format
    $dt = DateTime::createFromFormat('Y-m-d', $date);
    if (!$dt || $dt->format('Y-m-d') !== $date) {
        Flight::renderLayout('booking/request', ['error' => 'Invalid date.']);
        return;
    }

    // Check lead time & max advance window
    $lead_days = (int)($settings['lead_time_days'] ?? 10);
    $min_date = new DateTime("+{$lead_days} days");
    $min_date->setTime(0,0,0);
    if ($dt < $min_date) {
        Flight::renderLayout('booking/request', ['error' => "You must book at least {$lead_days} days in advance."]);
        return;
    }
    $max_advance_days = (int)($settings['max_advance_days'] ?? 90);
    if ($max_advance_days > 0) {
        $max_date = new DateTime("+{$max_advance_days} days");
        $max_date->setTime(23,59,59);
        if ($dt > $max_date) {
            Flight::renderLayout('booking/request', ['error' => "Visits may be scheduled at most {$max_advance_days} days in advance."]);
            return;
        }
    }

    // Check open day
    $open_days = json_decode($settings['open_days'] ?? '[1,2,3,4,5]', true);
    if (!in_array((int)$dt->format('w'), $open_days)) {
        Flight::renderLayout('booking/request', ['error' => 'The archives are closed on this day of the week.']);
        return;
    }

    // Check blocked (only non-staff-only dates block researchers)
    // Full-day block
    $stmt = $db->prepare("SELECT reason FROM closures WHERE closure_date = ? AND staff_only = 0 AND slot IS NULL");
    $stmt->execute([$date]);
    if ($stmt->fetch()) {
        Flight::renderLayout('booking/request', ['error' => 'This date is closed.']);
        return;
    }
    // Per-slot blocks
    $ph_slots = implode(',', array_fill(0, count($slots), '?'));
    $slot_block_stmt = $db->prepare(
        "SELECT slot FROM closures WHERE closure_date = ? AND staff_only = 0 AND slot IN ({$ph_slots})"
    );
    $slot_block_stmt->execute(array_merge([$date], $slots));
    $blocked_slot_list = array_column($slot_block_stmt->fetchAll(), 'slot');
    if (!empty($blocked_slot_list)) {
        Flight::renderLayout('booking/request', ['error' => 'One or more selected sessions are unavailable on this date.']);
        return;
    }

    // Validate slots exist in config
    $configured_slots = json_decode($settings['booking_slots_json'] ?? '[]', true);
    $valid_ids = array_column($configured_slots, 'id');
    foreach ($slots as $s) {
        if (!in_array($s, $valid_ids)) {
            Flight::renderLayout('booking/request', ['error' => 'Invalid time slot selected.']);
            return;
        }
    }

    // Check slot availability
    $max = (int)($settings['max_researchers_per_slot'] ?? 1);
    $placeholders = implode(',', array_fill(0, count($slots), '?'));
    $params = array_merge([$date], $slots);
    $stmt = $db->prepare(
        "SELECT bs.slot, COUNT(*) as cnt FROM booking_slots bs
         JOIN bookings b ON bs.booking_id = b.id
         WHERE bs.booking_date = ? AND bs.slot IN ({$placeholders})
         AND b.status IN ('PENDING','APPROVED')
         GROUP BY bs.slot HAVING cnt >= ?"
    );
    $stmt->execute(array_merge($params, [$max]));
    $full_slots = $stmt->fetchAll(PDO::FETCH_COLUMN);
    if (!empty($full_slots)) {
        Flight::renderLayout('booking/request', ['error' => 'One or more selected slots are no longer available.']);
        return;
    }

    // Load profile
    $profile = $db->prepare("SELECT name_prefix, first_name, last_name, email, phone, affiliation FROM profiles WHERE id = ?");
    $profile->execute([Auth::user()]);
    $profile = $profile->fetch();

    $materials_sections = [];
    $specific_materials = trim((string)($data->specific_materials ?? ''));
    if ($specific_materials !== '') {
        $materials_sections[] = "Specific materials:\n" . $specific_materials;
    }

    $pull_lines = [];
    $pull_limit = $max_materials > 0 ? $max_materials : count($selected_materials);
    foreach (array_slice($selected_materials, 0, $pull_limit) as $item) {
        if (!is_array($item)) {
            continue;
        }

        $title = trim((string)($item['title'] ?? 'Untitled item'));
        $details = [];
        if (!empty($item['identifier'])) {
            $details[] = 'ID ' . trim((string)$item['identifier']);
        }
        if (!empty($item['range_code'])) {
            $details[] = 'Range ' . trim((string)$item['range_code']);
        }
        if (!empty($item['shelf_code'])) {
            $details[] = 'Shelf ' . trim((string)$item['shelf_code']);
        }
        $pull_lines[] = '- ' . $title . (count($details) ? ' (' . implode(', ', $details) . ')' : '');
    }
    if (!empty($pull_lines)) {
        $materials_sections[] = "Archive map pull list:\n" . implode("\n", $pull_lines);
    }

    $archive_map_notes = trim((string)($data->archive_map_notes ?? ''));
    if ($archive_map_notes !== '') {
        $materials_sections[] = "Additional materials not found in archive map:\n" . $archive_map_notes;
    }

    $materials_payload = empty($materials_sections) ? '' : implode("\n\n", $materials_sections);

    try {
        $db->beginTransaction();

        $booking_id = bin2hex(random_bytes(16));
        $stmt = $db->prepare(
            "INSERT INTO bookings (id, user_id, name_prefix, first_name, last_name, email, phone, affiliation, research_purpose, specific_materials)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $booking_id, Auth::user(),
            $profile['name_prefix'] ?? '',
            $profile['first_name'], $profile['last_name'], $profile['email'],
            $profile['phone'], $profile['affiliation'],
            $data->research_purpose, $materials_payload,
        ]);

        $slot_stmt = $db->prepare("INSERT INTO booking_slots (booking_id, booking_date, slot) VALUES (?, ?, ?)");
        foreach ($slots as $slot) {
            $slot_stmt->execute([$booking_id, $date, $slot]);
        }

        $db->commit();

        // Email notifications
        Flight::notifications()->dispatch('booking_submitted', $booking_id);

        Flight::renderLayout('booking/success');
    } catch (Exception $e) {
        if ($db->inTransaction()) $db->rollBack();
        Flight::renderLayout('booking/request', ['error' => 'Error saving booking. Please try again.']);
    }
});

// ═══════════════════════════════════════════════════════════════════
// RESEARCHER ROUTES
// ═══════════════════════════════════════════════════════════════════

Flight::route('GET /researcher/dashboard', function() {
    Auth::requireRole(['researcher']);
    $db = Flight::db();
    $user_id = Auth::user();

    $stmt = $db->prepare("SELECT * FROM bookings WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$user_id]);
    $bookings = $stmt->fetchAll();

    // Fetch slots for all bookings
    $booking_slots = [];
    if (!empty($bookings)) {
        $bids = array_column($bookings, 'id');
        $ph = implode(',', array_fill(0, count($bids), '?'));
        $sl_stmt = $db->prepare("SELECT booking_id, booking_date, slot FROM booking_slots WHERE booking_id IN ({$ph}) ORDER BY booking_date, slot");
        $sl_stmt->execute($bids);
        foreach ($sl_stmt->fetchAll() as $row) {
            $booking_slots[$row['booking_id']][] = $row;
        }
    }

    // Fetch public notes for all bookings (exclude internal notes)
    $booking_notes_map = [];
    if (!empty($bookings)) {
        $bn_ph = implode(',', array_fill(0, count($bids), '?'));
        $bn_stmt = $db->prepare("SELECT * FROM booking_notes WHERE booking_id IN ($bn_ph) AND note_type != 'internal' ORDER BY created_at ASC");
        $bn_stmt->execute($bids);
        foreach ($bn_stmt->fetchAll() as $bn) {
            $booking_notes_map[$bn['booking_id']][] = $bn;
        }
    }

    Flight::renderLayout('researcher/dashboard', [
        'bookings' => $bookings,
        'booking_slots' => $booking_slots,
        'booking_notes_map' => $booking_notes_map,
        'user_name' => $_SESSION['user_name'] ?? '',
    ]);
});

Flight::route('POST /researcher/cancel/@id', function($id) {
    Auth::requireRole(['researcher']);
    $db = Flight::db();
    $user_id = Auth::user();
    $settings = Flight::getSettings();

    // Enforce self-cancellation cutoff window (hours before earliest visit date)
    $cutoff_hours = (int)($settings['cancel_cutoff_hours'] ?? 24);
    if ($cutoff_hours > 0) {
        $earliest_stmt = $db->prepare("SELECT MIN(booking_date) FROM booking_slots WHERE booking_id = ?");
        $earliest_stmt->execute([$id]);
        $earliest = $earliest_stmt->fetchColumn();
        if ($earliest) {
            $visitTs = strtotime($earliest . ' 09:00:00');
            if ($visitTs !== false && ($visitTs - time()) < ($cutoff_hours * 3600)) {
                $msg = "Online cancellation is closed within {$cutoff_hours} hours of your visit. Please contact the archives directly.";
                if (Flight::request()->header('HX-Request')) {
                    echo '<div class="alert alert-warning text-xs py-2">' . htmlspecialchars($msg) . '</div>';
                } else {
                    Flight::redirect('/researcher/dashboard?error=' . urlencode($msg));
                }
                return;
            }
        }
    }

    $service = Flight::bookingStatusService();
    $result = $service->changeStatus(
        (string)$id,
        BookingStatus::CANCELLED,
        (string)Auth::user(),
        $_SESSION['user_name'] ?? 'Researcher',
        'Researcher',
        (string)$user_id
    );
    if (!$result['ok']) {
        if (Flight::request()->header('HX-Request')) {
            echo '<div class="alert alert-error text-xs py-2">This booking cannot be cancelled.</div>';
        } else {
            $error = $result['error'];
            $code = $error['code'] ?? 'conflict_409';
            $http = $code === 'unauthorized' ? 403 : 409;
            respondStandardError($code, $error['message'] ?? 'Unable to cancel booking.', $http, $error['details'] ?? []);
        }
        return;
    }
    $db->prepare("INSERT INTO booking_notes (booking_id, content, note_type, author_name) VALUES (?, 'Booking cancelled by researcher.', 'researcher', ?)")
       ->execute([$id, $_SESSION['user_name'] ?? 'Researcher']);
    Flight::notifications()->dispatch('booking_cancelled_by_researcher', (string)$id);

    if (Flight::request()->header('HX-Request')) {
        echo '<div class="badge badge-ghost opacity-50 font-bold">CANCELLED</div>';
    } else {
        Flight::redirect('/researcher/dashboard');
    }
});

Flight::route('POST /researcher/modify/@id', function($id) {
    Auth::requireRole(['researcher']);
    $db = Flight::db();
    $user_id = Auth::user();
    $note = trim(Flight::request()->data->note ?? '');
    if (empty($note)) {
        if (Flight::request()->header('HX-Request')) {
            echo '<div class="alert alert-error text-xs py-2 mt-4">Please provide a description.</div>';
        }
        return;
    }

    // Verify booking belongs to researcher
    $check = $db->prepare("SELECT id FROM bookings WHERE id = ? AND user_id = ?");
    $check->execute([$id, $user_id]);
    if (!$check->fetch()) {
        Flight::redirect('/researcher/dashboard');
        return;
    }

     $db->prepare("INSERT INTO booking_notes (booking_id, content, note_type, author_name) VALUES (?, ?, 'researcher', ?)")
         ->execute([$id, '[Researcher Request] ' . $note, $_SESSION['user_name'] ?? 'Researcher']);
    Flight::notifications()->dispatch('booking_reschedule_requested', (string)$id, ['note' => $note]);

    if (Flight::request()->header('HX-Request')) {
        echo '<div class="alert alert-success text-xs py-2 mt-4">Request sent.</div>';
    } else {
        Flight::redirect('/researcher/dashboard');
    }
});

// ── Researcher Notes ─────────────────────────────────────────────


