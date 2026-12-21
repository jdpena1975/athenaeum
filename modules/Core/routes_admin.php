<?php
// ═════════════════════════════════════════════════════════════════════
// ADMIN ROUTES (Protected via Flight::before('start') in public/index.php)
// ═══════════════════════════════════════════════════════════════════

// ── Dashboard ────────────────────────────────────────────────────
Flight::route('GET /admin', function() {
    if (!empty($_SESSION['post_setup_go_settings_once'])) {
        unset($_SESSION['post_setup_go_settings_once']);
        Flight::redirect('/admin/settings');
        return;
    }

    $db = Flight::db();
    $settings = Flight::getSettings();

    $today = date('Y-m-d');

    $pending_stmt = $db->prepare(
        "SELECT COUNT(*) FROM bookings b
         WHERE b.status = 'PENDING'
           AND COALESCE((SELECT MAX(bs.booking_date) FROM booking_slots bs WHERE bs.booking_id = b.id), ?) >= ?"
    );
    $pending_stmt->execute([$today, $today]);
    $pending = (int)$pending_stmt->fetchColumn();

    $expired_stmt = $db->prepare(
        "SELECT COUNT(*) FROM bookings b
         WHERE b.status = 'PENDING'
           AND EXISTS (SELECT 1 FROM booking_slots bs WHERE bs.booking_id = b.id)
           AND (SELECT MAX(bs.booking_date) FROM booking_slots bs WHERE bs.booking_id = b.id) < ?"
    );
    $expired_stmt->execute([$today]);
    $expired_pending_count = (int)$expired_stmt->fetchColumn();

    $approved = $db->query("SELECT COUNT(*) FROM bookings WHERE status = 'APPROVED'")->fetchColumn();
    $total = $db->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
    $unprocessed_accession_count = (int)$db->query("SELECT COUNT(*) FROM accessions WHERE processing_status = 'unprocessed'")->fetchColumn();
    $unprocessed_accessions = $db->query(
        "SELECT id, accession_number, title, acquisition_date, source_name
         FROM accessions
         WHERE processing_status = 'unprocessed'
         ORDER BY COALESCE(acquisition_date, created_at) ASC, id ASC
         LIMIT 12"
    )->fetchAll();

    // Upcoming pending requests only (past-date requests are surfaced separately as expired)
    $urgent_stmt = $db->prepare(
        "SELECT b.*, p.first_name, p.last_name, p.email, p.phone, p.affiliation
         FROM bookings b
         LEFT JOIN profiles p ON b.user_id = p.id
         WHERE b.status = 'PENDING'
           AND COALESCE((SELECT MAX(bs.booking_date) FROM booking_slots bs WHERE bs.booking_id = b.id), ?) >= ?
         ORDER BY b.created_at ASC
         LIMIT 10"
    );
    $urgent_stmt->execute([$today, $today]);
    $urgent_requests = $urgent_stmt->fetchAll();

    // Fetch all slots for urgent bookings (for modals)
    $urgent_booking_slots = [];
    $earliest_dates = [];
    if (!empty($urgent_requests)) {
        $ids = array_column($urgent_requests, 'id');
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $slot_stmt = $db->prepare(
            "SELECT booking_id, booking_date, slot FROM booking_slots
             WHERE booking_id IN ({$placeholders}) ORDER BY booking_date, slot"
        );
        $slot_stmt->execute($ids);
        foreach ($slot_stmt->fetchAll() as $row) {
            $urgent_booking_slots[$row['booking_id']][] = $row;
            if (!isset($earliest_dates[$row['booking_id']]) || $row['booking_date'] < $earliest_dates[$row['booking_id']]) {
                $earliest_dates[$row['booking_id']] = $row['booking_date'];
            }
        }
    }

    // Next 5 business days based on configured open_days
    $open_days = json_decode($settings['open_days'] ?? '[1,2,3,4,5]', true);
    $business_dates = [];
    $cursor = new DateTime();
    $limit = 60; // safety limit
    while (count($business_dates) < 5 && $limit-- > 0) {
        if (in_array((int)$cursor->format('w'), $open_days)) {
            $business_dates[] = $cursor->format('Y-m-d');
        }
        $cursor->modify('+1 day');
    }

    $range_start = $business_dates[0] ?? date('Y-m-d');
    $range_end = end($business_dates) ?: date('Y-m-d');

    // Only confirmed/approved bookings in the date range (full profile data for modals)
    $week_bookings_stmt = $db->prepare(
        "SELECT DISTINCT b.*, p.first_name, p.last_name, p.email, p.phone, p.affiliation
         FROM bookings b
         JOIN booking_slots bs ON bs.booking_id = b.id
         LEFT JOIN profiles p ON b.user_id = p.id
         WHERE bs.booking_date BETWEEN ? AND ?
         AND b.status = 'APPROVED'
         ORDER BY bs.booking_date ASC"
    );
    $week_bookings_stmt->execute([$range_start, $range_end]);
    $week_bookings = $week_bookings_stmt->fetchAll();

    // Slots for week bookings (only within range)
    $week_booking_slots = [];
    if (!empty($week_bookings)) {
        $bids = array_column($week_bookings, 'id');
        $ph = implode(',', array_fill(0, count($bids), '?'));
        $ws_stmt = $db->prepare(
            "SELECT booking_id, booking_date, slot FROM booking_slots
             WHERE booking_id IN ({$ph}) AND booking_date BETWEEN ? AND ?
             ORDER BY booking_date, slot"
        );
        $ws_stmt->execute(array_merge($bids, [$range_start, $range_end]));
        foreach ($ws_stmt->fetchAll() as $row) {
            $week_booking_slots[$row['booking_id']][] = $row;
        }
    }

    // All slots for week bookings (for modals — may include dates outside range)
    $week_all_slots = [];
    if (!empty($week_bookings)) {
        $bids = array_column($week_bookings, 'id');
        $ph = implode(',', array_fill(0, count($bids), '?'));
        $was_stmt = $db->prepare(
            "SELECT booking_id, booking_date, slot FROM booking_slots
             WHERE booking_id IN ({$ph}) ORDER BY booking_date, slot"
        );
        $was_stmt->execute($bids);
        foreach ($was_stmt->fetchAll() as $row) {
            $week_all_slots[$row['booking_id']][] = $row;
        }
    }

    // Blocked dates in range (including staff-only)
    $blocked_stmt = $db->prepare(
        "SELECT * FROM closures WHERE closure_date BETWEEN ? AND ? ORDER BY closure_date ASC"
    );
    $blocked_stmt->execute([$range_start, $range_end]);
    $week_closures = $blocked_stmt->fetchAll();

    // Slot labels for display
    $slot_config = json_decode($settings['booking_slots_json'] ?? '[]', true) ?: [];
    $slot_labels = [];
    foreach ($slot_config as $sc) {
        $slot_labels[$sc['id']] = $sc['label'] . ' (' . ($sc['time'] ?? '') . ')';
    }

    // Fetch booking notes for dashboard modals
    $booking_notes_map = [];
    $dash_all_ids = array_unique(array_merge(
        array_column($urgent_requests, 'id'),
        array_column($week_bookings, 'id')
    ));
    if (!empty($dash_all_ids)) {
        $bnph = implode(',', array_fill(0, count($dash_all_ids), '?'));
        $bn_stmt = $db->prepare("SELECT * FROM booking_notes WHERE booking_id IN ($bnph) ORDER BY created_at ASC");
        $bn_stmt->execute($dash_all_ids);
        foreach ($bn_stmt->fetchAll() as $bn) {
            $booking_notes_map[$bn['booking_id']][] = $bn;
        }
    }

    Flight::renderLayout('admin/dashboard', [
        'pending' => $pending,
        'expired_pending_count' => $expired_pending_count,
        'approved' => $approved,
        'total' => $total,
        'unprocessed_accession_count' => $unprocessed_accession_count,
        'unprocessed_accessions' => $unprocessed_accessions,
        'urgent_requests' => $urgent_requests,
        'urgent_booking_slots' => $urgent_booking_slots,
        'earliest_dates' => $earliest_dates,
        'week_bookings' => $week_bookings,
        'week_booking_slots' => $week_booking_slots,
        'week_all_slots' => $week_all_slots,
        'week_closures' => $week_closures,
        'range_start' => $range_start,
        'range_end' => $range_end,
        'business_dates' => $business_dates,
        'settings' => $settings,
        'slot_labels' => $slot_labels,
        'booking_notes_map' => $booking_notes_map,
    ]);
});

// ── Expire Past-Date Pending Requests ────────────────────────────
Flight::route('POST /admin/bookings/expire-past', function() {
    Auth::requireRole(['super_admin', 'staff_admin']);
    $db = Flight::db();
    $today = date('Y-m-d');
    $now = date('Y-m-d H:i:s');
    $staff_name = $_SESSION['user_name'] ?? 'Staff';

    $stmt = $db->prepare(
        "SELECT b.id FROM bookings b
         WHERE b.status IN ('PENDING', 'SUGGESTED')
           AND EXISTS (SELECT 1 FROM booking_slots bs WHERE bs.booking_id = b.id)
           AND (SELECT MAX(bs.booking_date) FROM booking_slots bs WHERE bs.booking_id = b.id) < ?"
    );
    $stmt->execute([$today]);
    $ids = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (!empty($ids)) {
        $upd = $db->prepare("UPDATE bookings SET status = 'CANCELLED', actioned_at = ?, actioned_by = ?, actioned_by_name = ? WHERE id = ?");
        $note = $db->prepare("INSERT INTO booking_notes (booking_id, content, note_type, author_id, author_name, created_at) VALUES (?, ?, 'communication', ?, ?, CURRENT_TIMESTAMP)");
        foreach ($ids as $bid) {
            $upd->execute([$now, Auth::user(), $staff_name, $bid]);
            try {
                $note->execute([$bid, 'Closed: requested visit date has already passed.', Auth::user(), $staff_name]);
            } catch (Throwable $e) {}
            auditLog($db, 'booking_expired_past', 'booking', (string)$bid);
        }
    }

    Flight::redirect('/admin');
});

// ── Today's Desk Pull Sheet (Printable) ──────────────────────────
Flight::route('GET /admin/today-pulls', function() {
    $db = Flight::db();
    $settings = Flight::getSettings();
    $today = date('Y-m-d');

    $stmt = $db->prepare(
        "SELECT b.*, bs.slot
         FROM bookings b
         JOIN booking_slots bs ON bs.booking_id = b.id
         WHERE bs.booking_date = ? AND b.status = 'APPROVED'
         ORDER BY bs.slot ASC, b.last_name ASC"
    );
    $stmt->execute([$today]);
    $rows = $stmt->fetchAll();

    $slot_config = json_decode($settings['booking_slots_json'] ?? '[]', true) ?: [];
    $slot_labels = [];
    foreach ($slot_config as $sc) {
        $slot_labels[$sc['id']] = ($sc['label'] ?? $sc['id']) . (!empty($sc['time']) ? ' (' . $sc['time'] . ')' : '');
    }

    Flight::render('admin/today_pulls', [
        'site_title' => $settings['site_title'] ?? 'Athenaeum',
        'settings' => $settings,
        'today' => $today,
        'rows' => $rows,
        'slot_labels' => $slot_labels,
    ]);
});

// ── Staff Calendar (full page + HTMX partial) ──────────────────
// ── Admin iCal Feed ─────────────────────────────────────────────
Flight::route('GET /admin/calendar.ics', function() {
    // Token-based auth — no session required so calendar clients can subscribe
    $token = trim(Flight::request()->query->token ?? '');
    if (!$token) {
        header('HTTP/1.1 401 Unauthorized');
        header('Content-Type: text/plain');
        echo 'Missing token. Get your personal Subscribe URL from the admin calendar page.';
        exit;
    }
    $db     = Flight::db();
    $caller = $db->prepare(
        "SELECT id, role FROM profiles WHERE ical_token = ? AND role IN ('super_admin','staff_admin','staff_view') AND deactivated_at IS NULL"
    );
    $caller->execute([$token]);
    if (!$caller->fetch()) {
        header('HTTP/1.1 403 Forbidden');
        header('Content-Type: text/plain');
        echo 'Invalid or revoked token.';
        exit;
    }

    $settings = Flight::getSettings();
    $site     = $settings['site_title'] ?? 'Athenaeum';
    $tz_str   = $settings['timezone'] ?? 'UTC';

    // All future + recent approved bookings (6 months back, all future)
    $from = date('Y-m-d', strtotime('-6 months'));
    $stmt = $db->prepare(
        "SELECT b.id, b.name_prefix, b.first_name, b.last_name, b.research_purpose,
                b.status, b.created_at,
                bs.booking_date, bs.slot
         FROM bookings b
         JOIN booking_slots bs ON bs.booking_id = b.id
         WHERE b.status IN ('APPROVED','PENDING')
           AND bs.booking_date >= ?
         ORDER BY bs.booking_date ASC, bs.slot ASC"
    );
    $stmt->execute([$from]);
    $rows = $stmt->fetchAll();

    $slot_config = json_decode($settings['booking_slots_json'] ?? '[]', true) ?: [];
    $slot_labels = [];
    foreach ($slot_config as $sc) {
        $slot_labels[$sc['id']] = ($sc['label'] ?? $sc['id'])
            . (isset($sc['time']) ? ' (' . $sc['time'] . ')' : '');
        // Store start/end times for DTSTART/DTEND
    }
    // Build slot time map: id => [start_hhmm, end_hhmm]
    $slot_times = [];
    foreach ($slot_config as $sc) {
        // Parse "H:MM AM/PM - H:MM AM/PM" or "HH:MM - HH:MM" from time field
        $time_str = $sc['time'] ?? '';
        if (preg_match('/(\d{1,2}:\d{2}\s*(?:AM|PM)?)\s*[-–]\s*(\d{1,2}:\d{2}\s*(?:AM|PM)?)/i', $time_str, $m)) {
            $slot_times[$sc['id']] = [
                date('Hi', strtotime($m[1])),
                date('Hi', strtotime($m[2])),
            ];
        }
    }

    $now_utc = gmdate('Ymd\THis\Z');

    $lines = [
        'BEGIN:VCALENDAR',
        'VERSION:2.0',
        'PRODID:-//Athenaeum//Booking Calendar//EN',
        'CALSCALE:GREGORIAN',
        'METHOD:PUBLISH',
        'X-WR-CALNAME:' . $site . ' Bookings',
        'X-WR-CALDESC:Approved and pending research visit bookings',
        'X-WR-TIMEZONE:' . $tz_str,
        'REFRESH-INTERVAL;VALUE=DURATION:PT1H',
        'X-PUBLISHED-TTL:PT1H',
    ];

    foreach ($rows as $row) {
        $patron = trim(($row['name_prefix'] ?? '') . ' ' . ($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
        $slot_label = $slot_labels[$row['slot']] ?? $row['slot'];
        $summary = htmlspecialchars_decode($patron) . ' — ' . htmlspecialchars_decode($slot_label);
        $desc = 'Status: ' . $row['status']
            . '\\nPurpose: ' . str_replace(["\r\n", "\r", "\n", ',', ';'], ['\\n', '\\n', '\\n', '\\,', '\\;'], $row['research_purpose'] ?? '');

        // DTSTART / DTEND
        $date_ymd = str_replace('-', '', $row['booking_date']);
        if (isset($slot_times[$row['slot']])) {
            $dtstart = $date_ymd . 'T' . $slot_times[$row['slot']][0] . '00';
            $dtend   = $date_ymd . 'T' . $slot_times[$row['slot']][1] . '00';
            $dt_params = ';TZID=' . $tz_str;
        } else {
            // All-day event fallback
            $dtstart = $date_ymd;
            $dtend   = date('Ymd', strtotime($row['booking_date'] . ' +1 day'));
            $dt_params = ';VALUE=DATE';
        }

        // Unique UID per booking+slot
        $uid = 'booking-' . $row['id'] . '-' . $row['slot'] . '@athenaeum';

        $lines[] = 'BEGIN:VEVENT';
        $lines[] = 'UID:' . $uid;
        $lines[] = 'DTSTAMP:' . $now_utc;
        $lines[] = 'DTSTART' . $dt_params . ':' . $dtstart;
        $lines[] = 'DTEND'   . $dt_params . ':' . $dtend;
        $lines[] = 'SUMMARY:' . str_replace([',', ';'], ['\\,', '\\;'], $summary);
        $lines[] = 'DESCRIPTION:' . $desc;
        $lines[] = 'STATUS:' . ($row['status'] === 'APPROVED' ? 'CONFIRMED' : 'TENTATIVE');
        $lines[] = 'END:VEVENT';
    }

    $lines[] = 'END:VCALENDAR';

    // iCal line folding (RFC 5545: fold at 75 octets)
    $output = '';
    foreach ($lines as $line) {
        $encoded = mb_convert_encoding($line, 'UTF-8');
        while (strlen($encoded) > 75) {
            $output .= substr($encoded, 0, 75) . "\r\n ";
            $encoded = substr($encoded, 75);
        }
        $output .= $encoded . "\r\n";
    }

    header('Content-Type: text/calendar; charset=utf-8');
    header('Content-Disposition: inline; filename="athenaeum-bookings.ics"');
    header('Cache-Control: no-cache, must-revalidate');
    echo $output;
    exit;
});

// ── Admin Calendar ───────────────────────────────────────────────
// Regenerate the personal iCal token (revokes the old URL)
Flight::route('POST /admin/calendar/regenerate-token', function() {
    Auth::requireRole(['super_admin', 'staff_admin', 'staff_view']);
    $db  = Flight::db();
    $tok = bin2hex(random_bytes(24));
    $db->prepare("UPDATE profiles SET ical_token = ? WHERE id = ?")->execute([$tok, Auth::user()]);
    // Respond with HTMX partial so the modal URL updates in place
    $proto  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost:8000';
    $url    = $proto . '://' . $host . '/admin/calendar.ics?token=' . urlencode($tok);
    $webcal = 'webcal://' . $host . '/admin/calendar.ics?token=' . urlencode($tok);
    echo '<input id="ical-url" type="text" readonly value="' . htmlspecialchars($url) . '"'
       . ' class="input input-bordered input-sm join-item flex-1 font-mono text-xs" />'
       . '<input id="ical-webcal" type="hidden" value="' . htmlspecialchars($webcal) . '" />';
});

Flight::route('GET /admin/calendar', function() {
    $month = (int) (Flight::request()->query->month ?? date('n'));
    $year = (int) (Flight::request()->query->year ?? date('Y'));
    if ($month < 1 || $month > 12) $month = date('n');
    if ($year < 2000 || $year > 2100) $year = date('Y');

    $first_day = mktime(0, 0, 0, $month, 1, $year);
    $days_in_month = (int) date('t', $first_day);
    $start_day_of_week = (int) date('w', $first_day);

    $start_date = sprintf("%04d-%02d-01", $year, $month);
    $end_date = sprintf("%04d-%02d-%d", $year, $month, $days_in_month);

    $db = Flight::db();

    // Fetch bookings with profile data for the month
    $bk_stmt = $db->prepare(
        "SELECT DISTINCT b.*, p.first_name, p.last_name, p.email, p.phone, p.affiliation
         FROM bookings b
         JOIN booking_slots bs ON bs.booking_id = b.id
         LEFT JOIN profiles p ON b.user_id = p.id
         WHERE bs.booking_date BETWEEN ? AND ?
         AND b.status IN ('PENDING','APPROVED')
         ORDER BY b.created_at ASC"
    );
    $bk_stmt->execute([$start_date, $end_date]);
    $month_bookings = $bk_stmt->fetchAll();

    // Fetch slots for these bookings (within month)
    $booked_slots = [];
    $slot_booking_map = []; // date => [{booking, slot}]
    $all_booking_slots = [];
    if (!empty($month_bookings)) {
        $bids = array_column($month_bookings, 'id');
        $ph = implode(',', array_fill(0, count($bids), '?'));

        // Slots within this month (for calendar display)
        $slot_stmt = $db->prepare(
            "SELECT booking_id, booking_date, slot FROM booking_slots
             WHERE booking_id IN ({$ph}) AND booking_date BETWEEN ? AND ?
             ORDER BY booking_date, slot"
        );
        $slot_stmt->execute(array_merge($bids, [$start_date, $end_date]));
        $month_slot_rows = $slot_stmt->fetchAll();

        $bookings_by_id = [];
        foreach ($month_bookings as $mb) { $bookings_by_id[$mb['id']] = $mb; }

        foreach ($month_slot_rows as $sr) {
            $booked_slots[$sr['booking_date']][] = $sr['slot'];
            $slot_booking_map[$sr['booking_date']][] = [
                'booking' => $bookings_by_id[$sr['booking_id']],
                'slot' => $sr['slot'],
            ];
        }

        // All slots for these bookings (for modals — may span months)
        $all_stmt = $db->prepare(
            "SELECT booking_id, booking_date, slot FROM booking_slots
             WHERE booking_id IN ({$ph}) ORDER BY booking_date, slot"
        );
        $all_stmt->execute($bids);
        foreach ($all_stmt->fetchAll() as $row) {
            $all_booking_slots[$row['booking_id']][] = $row;
        }
    }

    // Blocked dates (including staff-only), supports per-slot blocks
    $stmt = $db->prepare("SELECT closure_date, slot, reason, staff_only FROM closures WHERE closure_date BETWEEN ? AND ?");
    $stmt->execute([$start_date, $end_date]);
    $closure_rows = $stmt->fetchAll();
    $closure_dates = [];
    $closure_info = []; // date => {reason, staff_only} for full-day closures
    $closure_slot_info = []; // date => [{slot, reason, staff_only}, ...]
    foreach ($closure_rows as $r) {
        if ($r['slot'] === null) {
            $closure_dates[] = $r['closure_date'];
            $closure_info[$r['closure_date']] = $r;
        } else {
            $closure_slot_info[$r['closure_date']][] = $r;
        }
    }

    $settings = Flight::getSettings();
    $slot_config = json_decode($settings['booking_slots_json'] ?? '[]', true) ?: [];
    $slot_labels = [];
    foreach ($slot_config as $sc) {
        $slot_labels[$sc['id']] = $sc['label'] . ' (' . ($sc['time'] ?? '') . ')';
    }

    // Fetch booking notes for all calendar modals
    $booking_notes_map = [];
    if (!empty($month_bookings)) {
        $bnids = array_column($month_bookings, 'id');
        $bnph = implode(',', array_fill(0, count($bnids), '?'));
        $bn_stmt = $db->prepare("SELECT * FROM booking_notes WHERE booking_id IN ($bnph) ORDER BY created_at ASC");
        $bn_stmt->execute($bnids);
        foreach ($bn_stmt->fetchAll() as $bn) {
            $booking_notes_map[$bn['booking_id']][] = $bn;
        }
    }

    $view_data = [
        'month' => $month,
        'year' => $year,
        'days_in_month' => $days_in_month,
        'start_day' => $start_day_of_week,
        'booked_slots' => $booked_slots,
        'closure_dates' => $closure_dates,
        'closure_info' => $closure_info,
        'closure_slot_info' => $closure_slot_info,
        'settings' => $settings,
        'slot_booking_map' => $slot_booking_map,
        'month_bookings' => $month_bookings,
        'all_booking_slots' => $all_booking_slots,
        'slot_labels' => $slot_labels,
        'booking_notes_map' => $booking_notes_map,
    ];

    // HTMX partial (calendar navigation clicks)
    if (Flight::request()->header('HX-Request')) {
        Flight::render('admin/calendar', $view_data);
    } else {
        // Load the current user's iCal token for the subscribe modal
        $token_row = $db->prepare("SELECT ical_token FROM profiles WHERE id = ?");
        $token_row->execute([Auth::user()]);
        $tok = $token_row->fetchColumn();
        // Auto-generate if missing (e.g. legacy account pre-migration)
        if (!$tok) {
            $tok = bin2hex(random_bytes(24));
            $db->prepare("UPDATE profiles SET ical_token = ? WHERE id = ?")->execute([$tok, Auth::user()]);
        }
        $view_data['ical_token'] = $tok;
        Flight::renderLayout('admin/calendar_page', $view_data);
    }
});

// ── Bookings Manager ────────────────────────────────────────────
Flight::route('POST /admin/bookings/bulk-action', function() {
    Auth::requireRole(['super_admin', 'staff_admin']);
    $action = Flight::request()->data->action ?? '';
    $ids    = Flight::request()->data->ids;
    if (!is_array($ids)) $ids = [];

    // Validate: IDs must be 32-char hex strings
    $ids = array_values(array_filter($ids, fn($id) => preg_match('/^[a-f0-9]{32}$/', $id)));

    if (empty($ids) || !in_array($action, ['approve', 'deny'])) {
        Flight::redirect('/admin/bookings');
        return;
    }

    $new_status  = $action === 'approve' ? 'APPROVED' : 'DENIED';
    $audit_event = 'booking_' . ($action === 'approve' ? 'approved' : 'denied');
    $db          = Flight::db();
    $staff_name  = $_SESSION['user_name'] ?? 'Unknown';
    $service     = Flight::bookingStatusService();

    foreach ($ids as $bid) {
        $result = $service->changeStatus(
            (string)$bid,
            $new_status,
            (string)Auth::user(),
            $staff_name,
            'Staff'
        );
        if (!$result['ok']) {
            continue;
        }
        auditLog($db, $audit_event, 'booking', $bid);
        $notifyEvent = $new_status === 'APPROVED' ? 'booking_approved' : 'booking_denied';
        Flight::notifications()->dispatch($notifyEvent, (string)$bid);
    }

    Flight::redirect('/admin/bookings?filter=' . ($new_status === 'APPROVED' ? 'APPROVED' : 'DENIED'));
});

Flight::route('GET /admin/bookings', function() {
    $filter = Flight::request()->query->filter ?? 'PENDING';
    $allowed = ['PENDING', 'APPROVED', 'DENIED', 'SUGGESTED', 'CANCELLED', 'ALL'];
    if (!in_array($filter, $allowed)) $filter = 'PENDING';

    $search = trim(Flight::request()->query->q ?? '');
    $per_page = 25;
    $page = max(1, (int)(Flight::request()->query->page ?? 1));
    $offset = ($page - 1) * $per_page;

    $db = Flight::db();

    // Build base WHERE
    $where = [];
    $params = [];
    if ($filter !== 'ALL') { $where[] = 'b.status = ?'; $params[] = $filter; }
    if ($search !== '') {
        $where[] = '(b.first_name LIKE ? OR b.last_name LIKE ? OR b.email LIKE ? OR b.id LIKE ?)';
        $like = "%{$search}%";
        array_push($params, $like, $like, $like, $like);
    }
    $where_sql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

    // Total count for pagination
    $count_stmt = $db->prepare("SELECT COUNT(*) FROM bookings b {$where_sql}");
    $count_stmt->execute($params);
    $total_count = (int)$count_stmt->fetchColumn();
    $total_pages = max(1, (int)ceil($total_count / $per_page));

    // Paginated results with profile join for name/email
    $stmt = $db->prepare(
        "SELECT b.*, p.first_name, p.last_name, p.email, p.phone, p.affiliation
         FROM bookings b LEFT JOIN profiles p ON b.user_id = p.id
         {$where_sql} ORDER BY b.created_at DESC LIMIT ? OFFSET ?"
    );
    $stmt->execute(array_merge($params, [$per_page, $offset]));
    $bookings = $stmt->fetchAll();

    // Fetch slots for each booking
    $booking_slots = [];
    if (!empty($bookings)) {
        $ids = array_column($bookings, 'id');
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $slot_stmt = $db->prepare("SELECT booking_id, booking_date, slot FROM booking_slots WHERE booking_id IN ({$placeholders}) ORDER BY booking_date, slot");
        $slot_stmt->execute($ids);
        foreach ($slot_stmt->fetchAll() as $s) {
            $booking_slots[$s['booking_id']][] = $s;
        }
    }

    $settings = Flight::getSettings();
    $slot_config = json_decode($settings['booking_slots_json'] ?? '[]', true) ?: [];
    $slot_labels = [];
    foreach ($slot_config as $sc) {
        $slot_labels[$sc['id']] = $sc['label'] . ' (' . $sc['time'] . ')';
    }

    // Fetch booking notes for all displayed bookings
    $booking_notes_map = [];
    if (!empty($bookings)) {
        $bn_ph = implode(',', array_fill(0, count($ids), '?'));
        $bn_stmt = $db->prepare("SELECT * FROM booking_notes WHERE booking_id IN ($bn_ph) ORDER BY created_at ASC");
        $bn_stmt->execute($ids);
        foreach ($bn_stmt->fetchAll() as $bn) {
            $booking_notes_map[$bn['booking_id']][] = $bn;
        }
    }

    Flight::renderLayout('admin/bookings', [
        'bookings'          => $bookings,
        'filter'            => $filter,
        'search'            => $search,
        'page'              => $page,
        'total_pages'       => $total_pages,
        'total_count'       => $total_count,
        'booking_slots'     => $booking_slots,
        'slot_labels'       => $slot_labels,
        'booking_notes_map' => $booking_notes_map,
    ]);
});

// ── Bookings CSV Export ──────────────────────────────────────────
Flight::route('GET /admin/bookings/export', function() {
    Auth::requireRole(['super_admin', 'staff_admin']);
    $db = Flight::db();
    $filter = Flight::request()->query->filter ?? 'ALL';
    $allowed = ['PENDING', 'APPROVED', 'DENIED', 'SUGGESTED', 'CANCELLED', 'ALL'];
    if (!in_array($filter, $allowed)) $filter = 'ALL';
    $search = trim(Flight::request()->query->q ?? '');

    $where = []; $params = [];
    if ($filter !== 'ALL') { $where[] = 'b.status = ?'; $params[] = $filter; }
    if ($search !== '') {
        $where[] = '(b.first_name LIKE ? OR b.last_name LIKE ? OR b.email LIKE ?)';
        $like = "%{$search}%";
        array_push($params, $like, $like, $like);
    }
    $where_sql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

    $stmt = $db->prepare(
        "SELECT b.id, b.first_name, b.last_name, b.email, b.phone, b.affiliation,
                b.research_purpose, b.specific_materials, b.status,
                b.actioned_by_name, b.actioned_at, b.created_at
         FROM bookings b {$where_sql} ORDER BY b.created_at DESC"
    );
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    // Earliest visit dates
    $dates_map = [];
    if (!empty($rows)) {
        $ids = array_column($rows, 'id');
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $ds = $db->prepare("SELECT booking_id, MIN(booking_date) as earliest FROM booking_slots WHERE booking_id IN ($ph) GROUP BY booking_id");
        $ds->execute($ids);
        foreach ($ds->fetchAll() as $r) { $dates_map[$r['booking_id']] = $r['earliest']; }
    }

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="bookings-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID', 'First Name', 'Last Name', 'Email', 'Phone', 'Affiliation', 'Purpose', 'Materials', 'Status', 'Visit Date', 'Actioned By', 'Actioned At', 'Submitted At']);
    foreach ($rows as $r) {
        fputcsv($out, [
            $r['id'], $r['first_name'], $r['last_name'], $r['email'], $r['phone'] ?? '',
            $r['affiliation'] ?? '', $r['research_purpose'] ?? '', $r['specific_materials'] ?? '',
            $r['status'], $dates_map[$r['id']] ?? '', $r['actioned_by_name'] ?? '',
            $r['actioned_at'] ?? '', $r['created_at'],
        ]);
    }
    fclose($out);
    exit;
});

Flight::route('POST /admin/bookings/approve/@id', function($id) {
    Auth::requireRole(['super_admin', 'staff_admin']);
    $db = Flight::db();
    $staff_name = $_SESSION['user_name'] ?? 'Unknown';
    $service = Flight::bookingStatusService();
    $result = $service->changeStatus(
        (string)$id,
        BookingStatus::APPROVED,
        (string)Auth::user(),
        $staff_name,
        'Staff'
    );
    if (!$result['ok']) {
        $error = $result['error'];
        $code = $error['code'] ?? 'conflict_409';
        $http = $code === 'invalid_transition' ? 422 : ($code === 'unauthorized' ? 403 : 409);
        respondStandardError($code, $error['message'] ?? 'Unable to approve booking.', $http, $error['details'] ?? []);
        return;
    }
    $db->prepare("INSERT INTO booking_notes (booking_id, content, note_type, author_name) VALUES (?, 'Booking approved.', 'communication', ?)")
       ->execute([$id, $staff_name]);
    auditLog($db, 'booking_approved', 'booking', $id);

    // Email researcher
    // Notify researcher
    Flight::notifications()->dispatch('booking_approved', (string)$id);

    if (Flight::request()->header('HX-Request')) {
        echo '<span class="badge badge-success font-bold">APPROVED</span>';
    } else {
        Flight::redirect('/admin/bookings');
    }
});

Flight::route('POST /admin/bookings/deny/@id', function($id) {
    Auth::requireRole(['super_admin', 'staff_admin']);
    $db = Flight::db();
    $staff_name = $_SESSION['user_name'] ?? 'Unknown';
    $service = Flight::bookingStatusService();
    $result = $service->changeStatus(
        (string)$id,
        BookingStatus::DENIED,
        (string)Auth::user(),
        $staff_name,
        'Staff'
    );
    if (!$result['ok']) {
        $error = $result['error'];
        $code = $error['code'] ?? 'conflict_409';
        $http = $code === 'invalid_transition' ? 422 : ($code === 'unauthorized' ? 403 : 409);
        respondStandardError($code, $error['message'] ?? 'Unable to deny booking.', $http, $error['details'] ?? []);
        return;
    }
    $db->prepare("INSERT INTO booking_notes (booking_id, content, note_type, author_name) VALUES (?, 'Booking denied.', 'communication', ?)")
       ->execute([$id, $staff_name]);
    auditLog($db, 'booking_denied', 'booking', $id);

    // Notify researcher
    Flight::notifications()->dispatch('booking_denied', (string)$id);

    if (Flight::request()->header('HX-Request')) {
        echo '<span class="badge badge-error font-bold">DENIED</span>';
    } else {
        Flight::redirect('/admin/bookings');
    }
});

Flight::route('POST /admin/bookings/suggest/@id', function($id) {
    Auth::requireRole(['super_admin', 'staff_admin']);
    $db = Flight::db();
    $note = Flight::request()->data->suggestion ?? '';
    if (empty(trim($note))) {
        if (Flight::request()->header('HX-Request')) {
            echo '<div class="alert alert-error text-xs py-2">Please provide a suggestion.</div>';
        } else {
            Flight::redirect('/admin/bookings');
        }
        return;
    }
    $staff_name = $_SESSION['user_name'] ?? 'Unknown';
    $service = Flight::bookingStatusService();
    $result = $service->changeStatus(
        (string)$id,
        BookingStatus::SUGGESTED,
        (string)Auth::user(),
        $staff_name,
        'Staff'
    );
    if (!$result['ok']) {
        $error = $result['error'];
        $code = $error['code'] ?? 'conflict_409';
        $http = $code === 'invalid_transition' ? 422 : ($code === 'unauthorized' ? 403 : 409);
        respondStandardError($code, $error['message'] ?? 'Unable to suggest booking update.', $http, $error['details'] ?? []);
        return;
    }
     $db->prepare("INSERT INTO booking_notes (booking_id, content, note_type, author_name) VALUES (?, ?, 'communication', ?)")
         ->execute([$id, '[Suggestion] ' . $note, $staff_name]);
    auditLog($db, 'booking_suggested', 'booking', $id);

    // Notify researcher
    Flight::notifications()->dispatch('booking_suggested', (string)$id, ['note' => $note]);

    if (Flight::request()->header('HX-Request')) {
        echo '<span class="badge badge-info font-bold">SUGGESTED</span>';
    } else {
        Flight::redirect('/admin/bookings');
    }
});

// ── Booking Notes (History/Thread) ───────────────────────────────

// ── Booking Notes Helpers ─────────────────────────────────────--

function render_staff_notes(PDO $db, string $booking_id): void {
    $stmt = $db->prepare("
        SELECT id, content, note_type, author_name, created_at 
        FROM booking_notes 
        WHERE booking_id = ? 
        ORDER BY created_at ASC
    ");
    $stmt->execute([$booking_id]);
    $notes = $stmt->fetchAll();

    if (empty($notes)) {
        echo '<div class="text-xs text-center opacity-50 py-4">No notes yet</div>';
        return;
    }
    foreach ($notes as $note) {
        $badge_class = $note['note_type'] === 'internal'
            ? 'border-amber-200 bg-amber-100 text-amber-800'
            : ($note['note_type'] === 'researcher'
                ? 'border-violet-200 bg-violet-100 text-violet-800'
                : 'border-sky-200 bg-sky-100 text-sky-800');
        $badge_label = htmlspecialchars(ucfirst($note['note_type']));
        $author = htmlspecialchars($note['author_name'] ?? '');
        $dt = htmlspecialchars($note['created_at']);
        $card_class = $note['note_type'] === 'internal'
            ? 'border-amber-200 bg-amber-50/80'
            : ($note['note_type'] === 'researcher'
                ? 'border-violet-200 bg-violet-50/80'
                : 'border-sky-200 bg-sky-50/80');
        $content = htmlspecialchars($note['content']);
        echo <<<HTML
        <div class="p-3 rounded-lg border-l-4 {$card_class}">
            <div class="flex justify-between items-start gap-2 mb-2">
                <div class="flex items-center gap-2">
                    <span class="badge badge-xs border {$badge_class}">{$badge_label}</span>
                    <span class="text-xs font-semibold">{$author}</span>
                </div>
                <span class="text-xs opacity-50">{$dt}</span>
            </div>
            <p class="text-sm whitespace-pre-line">{$content}</p>
        </div>
        HTML;
    }
}

function render_researcher_notes(PDO $db, string $booking_id): void {
    // Defence-in-depth: this function MUST NEVER return internal notes.
    // The query already enforces this, but we assert it here as a safety belt.
    $stmt = $db->prepare("
        SELECT id, content, note_type, author_name, created_at 
        FROM booking_notes 
        WHERE booking_id = ? AND note_type IN ('communication', 'researcher')
        ORDER BY created_at ASC
    ");
    $stmt->execute([$booking_id]);
    $notes = $stmt->fetchAll();

    // Strip any internal note that somehow slipped through (belt-and-suspenders).
    $notes = array_values(array_filter($notes, static fn($n) =>
        in_array($n['note_type'] ?? '', ['communication', 'researcher'], true)
    ));

    if (empty($notes)) {
        echo '<div class="text-xs text-center opacity-50 py-4">No notes yet</div>';
        return;
    }
    foreach ($notes as $note) {
        $is_staff = $note['note_type'] === 'communication';
        $label = $is_staff ? 'Archives Staff' : 'You';
        $label = htmlspecialchars($label);
        $author = htmlspecialchars($note['author_name'] ?? '');
        $dt = htmlspecialchars($note['created_at']);
        $card_class = $is_staff ? 'border-sky-200 bg-sky-50/80' : 'border-violet-200 bg-violet-50/80';
        $label_class = $is_staff ? 'text-sky-800' : 'text-violet-800';
        $content = htmlspecialchars($note['content']);
        echo <<<HTML
        <div class="p-3 rounded-lg border-l-4 {$card_class}">
            <div class="flex justify-between items-start gap-2 mb-2">
                <span class="text-xs font-semibold {$label_class}">{$label}: {$author}</span>
                <span class="text-xs opacity-50">{$dt}</span>
            </div>
            <p class="text-sm whitespace-pre-line">{$content}</p>
        </div>
        HTML;
    }
}

Flight::route('GET /admin/bookings/notes/@id', function($id) {
    Auth::requireRole(['super_admin', 'staff_admin', 'staff_view']);
    render_staff_notes(Flight::db(), $id);
});

Flight::route('POST /admin/bookings/notes/@id', function($id) {
    Auth::requireRole(['super_admin', 'staff_admin']);
    Auth::verifyCsrf();
    $db = Flight::db();
    $user_id = Auth::user();
    $author_name = $_SESSION['user_name'] ?? $_SESSION['user_email'] ?? 'Staff';
    $content = trim((string)(Flight::request()->data->content ?? ''));
    $note_type_raw = (string)(Flight::request()->data->note_type ?? 'communication');
    $allowed_note_types = ['communication', 'internal'];
    $note_type = in_array($note_type_raw, $allowed_note_types, true) ? $note_type_raw : 'communication';

    if ($content === '') {
        Flight::halt(400, 'Note content is required');
    }

    $stmt = $db->prepare("
        INSERT INTO booking_notes (booking_id, content, note_type, author_id, author_name, created_at)
        VALUES (?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
    ");
    $stmt->execute([$id, $content, $note_type, $user_id, $author_name]);

    if (Flight::request()->header('HX-Request')) {
        render_staff_notes($db, $id);
    } else {
        Flight::redirect('/admin/bookings');
    }
});

// ── Researcher Notes (Communication + own notes only) ────────────

Flight::route('GET /researcher/bookings/notes/@id', function($id) {
    Auth::requireRole(['researcher']);
    $db = Flight::db();
    $user_id = Auth::user();
    $booking_stmt = $db->prepare("SELECT id FROM bookings WHERE id = ? AND user_id = ?");
    $booking_stmt->execute([$id, $user_id]);
    $booking = $booking_stmt->fetch();
    if (!$booking) Flight::halt(403);
    render_researcher_notes($db, $id);
});

Flight::route('POST /researcher/bookings/notes/@id', function($id) {
    Auth::requireRole(['researcher']);
    Auth::verifyCsrf();
    $db = Flight::db();
    $user_id = Auth::user();
    $author_name = $_SESSION['user_name'] ?? $_SESSION['user_email'] ?? 'Researcher';
    $content = Flight::request()->data->content ?? '';
    
    if (empty($content)) {
        Flight::halt(400, 'Note content is required');
    }
    
    $booking_stmt = $db->prepare("SELECT id FROM bookings WHERE id = ? AND user_id = ?");
    $booking_stmt->execute([$id, $user_id]);
    $booking = $booking_stmt->fetch();
    if (!$booking) Flight::halt(403);
    
    $stmt = $db->prepare("
        INSERT INTO booking_notes (booking_id, content, note_type, author_id, author_name, created_at)
        VALUES (?, ?, 'researcher', ?, ?, CURRENT_TIMESTAMP)
    ");
    $stmt->execute([$id, $content, $user_id, $author_name]);
    
    if (Flight::request()->header('HX-Request')) {
        render_researcher_notes($db, $id);
    } else {
        Flight::redirect('/researcher/dashboard');
    }
});

// ── Staff-Created Booking ────────────────────────────────────────

Flight::route('GET /admin/bookings/create', function() {
    Auth::requireRole(['super_admin', 'staff_admin']);
    Flight::renderLayout('admin/create_booking');
});

Flight::route('POST /admin/bookings/create', function() {
    Auth::requireRole(['super_admin', 'staff_admin']);
    Auth::verifyCsrf();
    $db = Flight::db();
    $data = Flight::request()->data;
    $settings = Flight::getSettings();
    $selected_materials = json_decode((string)($data->selected_materials_json ?? '[]'), true);
    if (!is_array($selected_materials)) {
        $selected_materials = [];
    }

    $mode = $data->researcher_mode ?? 'existing';
    $user_id = null;
    $first = ''; $last = ''; $email = ''; $phone = ''; $affiliation = '';

    if ($mode === 'new') {
        // Create new researcher profile
        $first = trim($data->new_first_name ?? '');
        $last = trim($data->new_last_name ?? '');
        $email = trim($data->new_email ?? '');
        $phone = trim($data->new_phone ?? '');
        $affiliation = trim($data->new_affiliation ?? '');
        if (!$first || !$last || !$email) {
            Flight::renderLayout('admin/create_booking', ['error' => 'First name, last name, and email are required for new researchers.']);
            return;
        }
        // Check for duplicate email
        $exists = $db->prepare("SELECT id FROM profiles WHERE email = ?");
        $exists->execute([$email]);
        if ($exists->fetch()) {
            Flight::renderLayout('admin/create_booking', ['error' => 'A researcher with this email already exists. Please use the search instead.']);
            return;
        }
        $prefix = trim($data->new_name_prefix ?? '');
        $user_id = bin2hex(random_bytes(16));
        $temp_pass = password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT);
        $db->prepare(
            "INSERT INTO profiles (id, email, name_prefix, first_name, last_name, password_hash, role, phone, affiliation)
             VALUES (?, ?, ?, ?, ?, ?, 'researcher', ?, ?)"
        )->execute([$user_id, $email, $prefix, $first, $last, $temp_pass, $phone, $affiliation]);
    } else {
        // Existing researcher
        $user_id = trim($data->researcher_id ?? '');
        if (!$user_id) {
            Flight::renderLayout('admin/create_booking', ['error' => 'Please select a researcher.']);
            return;
        }
        $profile = $db->prepare("SELECT name_prefix, first_name, last_name, email, phone, affiliation FROM profiles WHERE id = ? AND role = 'researcher'");
        $profile->execute([$user_id]);
        $profile = $profile->fetch();
        if (!$profile) {
            Flight::renderLayout('admin/create_booking', ['error' => 'Researcher not found.']);
            return;
        }
        $prefix = $profile['name_prefix'] ?? '';
        $first = $profile['first_name'];
        $last = $profile['last_name'];
        $email = $profile['email'];
        $phone = $profile['phone'] ?? '';
        $affiliation = $profile['affiliation'] ?? '';
    }

    // Validate date
    $date = $data->booking_date ?? '';
    $dt = DateTime::createFromFormat('Y-m-d', $date);
    if (!$dt || $dt->format('Y-m-d') !== $date) {
        Flight::renderLayout('admin/create_booking', ['error' => 'Invalid date.']);
        return;
    }
    $today = new DateTime();
    $today->setTime(0,0,0);
    if ($dt < $today) {
        Flight::renderLayout('admin/create_booking', ['error' => 'Cannot book a past date.']);
        return;
    }

    // Validate open day
    $open_days = json_decode($settings['open_days'] ?? '[1,2,3,4,5]', true);
    if (!in_array((int)$dt->format('w'), $open_days)) {
        Flight::renderLayout('admin/create_booking', ['error' => 'The archives are closed on this day.']);
        return;
    }

    // Validate slots
    $slots = $data->slots ?? [];
    if (!is_array($slots) || empty($slots)) {
        Flight::renderLayout('admin/create_booking', ['error' => 'Please select at least one time slot.']);
        return;
    }
    $configured_slots = json_decode($settings['booking_slots_json'] ?? '[]', true);
    $valid_ids = array_column($configured_slots, 'id');
    foreach ($slots as $s) {
        if (!in_array($s, $valid_ids)) {
            Flight::renderLayout('admin/create_booking', ['error' => 'Invalid time slot selected.']);
            return;
        }
    }

    // Check capacity
    $max = (int)($settings['max_researchers_per_slot'] ?? 1);
    $ph = implode(',', array_fill(0, count($slots), '?'));
    $cap_stmt = $db->prepare(
        "SELECT bs.slot, COUNT(*) as cnt FROM booking_slots bs
         JOIN bookings b ON bs.booking_id = b.id
         WHERE bs.booking_date = ? AND bs.slot IN ({$ph})
         AND b.status IN ('PENDING','APPROVED')
         GROUP BY bs.slot HAVING cnt >= ?"
    );
    $cap_stmt->execute(array_merge([$date], $slots, [$max]));
    $full_slots = $cap_stmt->fetchAll(PDO::FETCH_COLUMN);
    if (!empty($full_slots)) {
        Flight::renderLayout('admin/create_booking', ['error' => 'One or more slots are at capacity.']);
        return;
    }

    // Determine status
    $status = in_array($data->status ?? '', ['PENDING', 'APPROVED']) ? $data->status : 'PENDING';

    $materials_sections = [];
    $specific_materials = trim((string)($data->specific_materials ?? ''));
    if ($specific_materials !== '') {
        $materials_sections[] = "Specific materials:\n" . $specific_materials;
    }

    $pull_lines = [];
    foreach (array_slice($selected_materials, 0, 25) as $item) {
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

    // Insert booking
    try {
        $db->beginTransaction();
        $booking_id = bin2hex(random_bytes(16));
        $db->prepare(
            "INSERT INTO bookings (id, user_id, name_prefix, first_name, last_name, email, phone, affiliation, research_purpose, specific_materials, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        )->execute([
            $booking_id, $user_id, $prefix ?? '', $first, $last, $email, $phone, $affiliation,
            $data->research_purpose ?? '', $materials_payload, $status,
        ]);
        $slot_stmt = $db->prepare("INSERT INTO booking_slots (booking_id, booking_date, slot) VALUES (?, ?, ?)");
        foreach ($slots as $slot) {
            $slot_stmt->execute([$booking_id, $date, $slot]);
        }
        $db->commit();
        Flight::redirect('/admin/bookings');
    } catch (Exception $e) {
        if ($db->inTransaction()) $db->rollBack();
        Flight::renderLayout('admin/create_booking', ['error' => 'Error saving booking. Please try again.']);
    }
});

// ── Blocked Dates ───────────────────────────────────────────────
Flight::route('GET /admin/blocked-dates', function() {
    $db = Flight::db();
    $settings = Flight::getSettings();
    $stmt = $db->query("SELECT * FROM blocked_dates ORDER BY blocked_date ASC, slot ASC");
    $dates = $stmt->fetchAll();
    $slot_config = json_decode($settings['booking_slots_json'] ?? '[]', true) ?: [];
    $slot_labels = [];
    foreach ($slot_config as $sc) { $slot_labels[$sc['id']] = $sc['label']; }
    Flight::renderLayout('admin/blocked_dates', ['blocked_dates' => $dates, 'slot_config' => $slot_config, 'slot_labels' => $slot_labels]);
});

// ── Closures ───────────────────────────────────────────────
Flight::route('GET /admin/closures', function() {
    $db = Flight::db();
    $settings = Flight::getSettings();
    $stmt = $db->query("SELECT * FROM closures ORDER BY closure_date ASC, slot ASC");
    $closures = $stmt->fetchAll();
    $slot_config = json_decode($settings['booking_slots_json'] ?? '[]', true) ?: [];
    $slot_labels = [];
    foreach ($slot_config as $sc) { $slot_labels[$sc['id']] = $sc['label']; }
    Flight::renderLayout('admin/closures', ['closures' => $closures, 'slot_config' => $slot_config, 'slot_labels' => $slot_labels]);
});
Flight::route('POST /admin/blocked-dates/add', function() {
    Auth::requireRole(['super_admin', 'staff_admin']);
    $data = Flight::request()->data;
    $db = Flight::db();

    $date = $data->blocked_date;
    $reason = $data->reason ?? '';
    $label = trim($data->label ?? '');
    $staff_only = $data->staff_only ? 1 : 0;
    $scope = $data->scope ?? 'all'; // 'all' or a slot ID

    $dt = DateTime::createFromFormat('Y-m-d', $date);
    if (!$dt || $dt->format('Y-m-d') !== $date) {
        if (Flight::request()->header('HX-Request')) {
            echo '<div class="alert alert-error text-sm py-2">Invalid date format.</div>';
            return;
        }
        Flight::redirect('/admin/blocked-dates');
        return;
    }

    $slot = ($scope === 'all') ? null : $scope;

    // Check for duplicate
    if ($slot === null) {
        $dup = $db->prepare("SELECT id FROM blocked_dates WHERE blocked_date = ? AND slot IS NULL");
        $dup->execute([$date]);
    } else {
        $dup = $db->prepare("SELECT id FROM blocked_dates WHERE blocked_date = ? AND slot = ?");
        $dup->execute([$date, $slot]);
    }
    if (!$dup->fetch()) {
        $stmt = $db->prepare("INSERT INTO blocked_dates (blocked_date, slot, reason, label, staff_only) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$date, $slot, $reason, $label, $staff_only]);
    }

    if (Flight::request()->header('HX-Request')) {
        $settings = Flight::getSettings();
        $slot_config = json_decode($settings['booking_slots_json'] ?? '[]', true) ?: [];
        $slot_labels = [];
        foreach ($slot_config as $sc) { $slot_labels[$sc['id']] = $sc['label']; }
        $stmt = $db->query("SELECT * FROM blocked_dates ORDER BY blocked_date ASC, slot ASC");
        $dates = $stmt->fetchAll();
        Flight::render('admin/blocked_dates_list', ['blocked_dates' => $dates, 'slot_labels' => $slot_labels]);
    } else {
        Flight::redirect('/admin/blocked-dates');
    }
});

Flight::route('POST /admin/closures/add', function() {
    Auth::requireRole(['super_admin', 'staff_admin']);
    $data = Flight::request()->data;
    $db = Flight::db();

    $date = $data->closure_date;
    $reason = $data->reason ?? '';
    $label = trim($data->label ?? '');
    $staff_only = $data->staff_only ? 1 : 0;
    $scope = $data->scope ?? 'all'; // 'all' or a slot ID

    $dt = DateTime::createFromFormat('Y-m-d', $date);
    if (!$dt || $dt->format('Y-m-d') !== $date) {
        if (Flight::request()->header('HX-Request')) {
            echo '<div class="alert alert-error text-sm py-2">Invalid date format.</div>';
            return;
        }
        Flight::redirect('/admin/closures');
        return;
    }

    $slot = ($scope === 'all') ? null : $scope;

    // Check for duplicate
    if ($slot === null) {
        $dup = $db->prepare("SELECT id FROM closures WHERE closure_date = ? AND slot IS NULL");
        $dup->execute([$date]);
    } else {
        $dup = $db->prepare("SELECT id FROM closures WHERE closure_date = ? AND slot = ?");
        $dup->execute([$date, $slot]);
    }
    if (!$dup->fetch()) {
        $stmt = $db->prepare("INSERT INTO closures (closure_date, slot, reason, label, staff_only) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$date, $slot, $reason, $label, $staff_only]);
    }

    if (Flight::request()->header('HX-Request')) {
        $settings = Flight::getSettings();
        $slot_config = json_decode($settings['booking_slots_json'] ?? '[]', true) ?: [];
        $slot_labels = [];
        foreach ($slot_config as $sc) { $slot_labels[$sc['id']] = $sc['label']; }
        $stmt = $db->query("SELECT * FROM closures ORDER BY closure_date ASC, slot ASC");
        $closures = $stmt->fetchAll();
        Flight::render('admin/closures_list', ['closures' => $closures, 'slot_labels' => $slot_labels]);
    } else {
        Flight::redirect('/admin/closures');
    }
});
Flight::route('POST /admin/blocked-dates/delete/@id', function($id) {
    Auth::requireRole(['super_admin', 'staff_admin']);
    $db = Flight::db();
    $stmt = $db->prepare("DELETE FROM blocked_dates WHERE id = ?");
    $stmt->execute([$id]);

    if (Flight::request()->header('HX-Request')) {
        $settings = Flight::getSettings();
        $slot_config = json_decode($settings['booking_slots_json'] ?? '[]', true) ?: [];
        $slot_labels = [];
        foreach ($slot_config as $sc) { $slot_labels[$sc['id']] = $sc['label']; }
        $stmt = $db->query("SELECT * FROM blocked_dates ORDER BY blocked_date ASC, slot ASC");
        $dates = $stmt->fetchAll();
        Flight::render('admin/blocked_dates_list', ['blocked_dates' => $dates, 'slot_labels' => $slot_labels]);
    } else {
        Flight::redirect('/admin/blocked-dates');
    }
});

Flight::route('POST /admin/closures/delete/@id', function($id) {
    Auth::requireRole(['super_admin', 'staff_admin']);
    $db = Flight::db();
    $stmt = $db->prepare("DELETE FROM closures WHERE id = ?");
    $stmt->execute([$id]);

    if (Flight::request()->header('HX-Request')) {
        $settings = Flight::getSettings();
        $slot_config = json_decode($settings['booking_slots_json'] ?? '[]', true) ?: [];
        $slot_labels = [];
        foreach ($slot_config as $sc) { $slot_labels[$sc['id']] = $sc['label']; }
        $stmt = $db->query("SELECT * FROM closures ORDER BY closure_date ASC, slot ASC");
        $closures = $stmt->fetchAll();
        Flight::render('admin/closures_list', ['closures' => $closures, 'slot_labels' => $slot_labels]);
    } else {
        Flight::redirect('/admin/closures');
    }
});
// ── Blocked Date Range ──────────────────────────────────────────
Flight::route('POST /admin/blocked-dates/add-range', function() {
    Auth::requireRole(['super_admin', 'staff_admin']);
    $data = Flight::request()->data;
    $db   = Flight::db();

    $start  = $data->range_start ?? '';
    $end    = $data->range_end   ?? '';
    $reason = $data->reason ?? 'Holiday';
    $label  = trim($data->label ?? '');
    $staff_only = $data->staff_only ? 1 : 0;

    $dt_start = DateTime::createFromFormat('Y-m-d', $start);
    $dt_end   = DateTime::createFromFormat('Y-m-d', $end);

    if (!$dt_start || $dt_start->format('Y-m-d') !== $start ||
        !$dt_end   || $dt_end->format('Y-m-d')   !== $end) {
        if (Flight::request()->header('HX-Request')) {
            echo '<div class="alert alert-error text-sm py-2">Invalid date range.</div>';
        }
        return;
    }
    if ($dt_end < $dt_start) {
        if (Flight::request()->header('HX-Request')) {
            echo '<div class="alert alert-error text-sm py-2">End date must be on or after start date.</div>';
        }
        return;
    }

    $interval = new DateInterval('P1D');
    $range = new DatePeriod($dt_start, $interval, $dt_end->modify('+1 day'));
    $dup = $db->prepare("SELECT 1 FROM blocked_dates WHERE blocked_date = ? AND slot IS NULL LIMIT 1");
    $insert = $db->prepare("INSERT INTO blocked_dates (blocked_date, slot, reason, label, staff_only) VALUES (?, NULL, ?, ?, ?)");
    $count = 0;
    foreach ($range as $day) {
        $dayValue = $day->format('Y-m-d');
        $dup->execute([$dayValue]);
        if ($dup->fetchColumn()) {
            continue;
        }
        $insert->execute([$dayValue, $reason, $label, $staff_only]);
        $count++;
    }
    auditLog($db, 'blocked_range_added', 'blocked_dates', null, "{$start} to {$end}, {$reason}");

    if (Flight::request()->header('HX-Request')) {
        $settings = Flight::getSettings();
        $slot_config = json_decode($settings['booking_slots_json'] ?? '[]', true) ?: [];
        $slot_labels = [];
        foreach ($slot_config as $sc) { $slot_labels[$sc['id']] = $sc['label']; }
        $dates = $db->query("SELECT * FROM blocked_dates ORDER BY blocked_date ASC, slot ASC")->fetchAll();
        Flight::render('admin/blocked_dates_list', ['blocked_dates' => $dates, 'slot_labels' => $slot_labels]);
    } else {
        Flight::redirect('/admin/blocked-dates');
    }
});

// ── Closure Range ──────────────────────────────────────────
Flight::route('POST /admin/closures/add-range', function() {
    Auth::requireRole(['super_admin', 'staff_admin']);
    $data = Flight::request()->data;
    $db   = Flight::db();

    $start  = $data->range_start ?? '';
    $end    = $data->range_end   ?? '';
    $reason = $data->reason ?? 'Holiday';
    $label  = trim($data->label ?? '');
    $staff_only = $data->staff_only ? 1 : 0;

    $dt_start = DateTime::createFromFormat('Y-m-d', $start);
    $dt_end   = DateTime::createFromFormat('Y-m-d', $end);

    if (!$dt_start || $dt_start->format('Y-m-d') !== $start ||
        !$dt_end   || $dt_end->format('Y-m-d')   !== $end) {
        if (Flight::request()->header('HX-Request')) {
            echo '<div class="alert alert-error text-sm py-2">Invalid date range.</div>';
        }
        return;
    }
    if ($dt_end < $dt_start) {
        if (Flight::request()->header('HX-Request')) {
            echo '<div class="alert alert-error text-sm py-2">End date must be on or after start date.</div>';
        }
        return;
    }

    $interval = new DateInterval('P1D');
    $range = new DatePeriod($dt_start, $interval, $dt_end->modify('+1 day'));
    $dup = $db->prepare("SELECT 1 FROM closures WHERE closure_date = ? AND slot IS NULL LIMIT 1");
    $insert = $db->prepare("INSERT INTO closures (closure_date, slot, reason, label, staff_only) VALUES (?, NULL, ?, ?, ?)");
    $count = 0;
    foreach ($range as $day) {
        $dayValue = $day->format('Y-m-d');
        $dup->execute([$dayValue]);
        if ($dup->fetchColumn()) {
            continue;
        }
        $insert->execute([$dayValue, $reason, $label, $staff_only]);
        $count++;
    }
    auditLog($db, 'closure_range_added', 'closures', null, "{$start} to {$end}, {$reason}");

    if (Flight::request()->header('HX-Request')) {
        $settings = Flight::getSettings();
        $slot_config = json_decode($settings['booking_slots_json'] ?? '[]', true) ?: [];
        $slot_labels = [];
        foreach ($slot_config as $sc) { $slot_labels[$sc['id']] = $sc['label']; }
        $closures = $db->query("SELECT * FROM closures ORDER BY closure_date ASC, slot ASC")->fetchAll();
        Flight::render('admin/closures_list', ['closures' => $closures, 'slot_labels' => $slot_labels]);
    } else {
        Flight::redirect('/admin/closures');
    }
});
// ── Audit Log ────────────────────────────────────────────────────
Flight::route('GET /admin/audit-log', function() {
    Auth::requireRole(['super_admin']);
    $db = Flight::db();
    $page = max(1, (int)(Flight::request()->query->page ?? 1));
    $per_page = 50;
    $offset = ($page - 1) * $per_page;

    $total = (int)$db->query("SELECT COUNT(*) FROM audit_log")->fetchColumn();
    $total_pages = max(1, (int)ceil($total / $per_page));

    $stmt = $db->prepare("SELECT * FROM audit_log ORDER BY created_at DESC LIMIT ? OFFSET ?");
    $stmt->execute([$per_page, $offset]);
    $entries = $stmt->fetchAll();

    Flight::renderLayout('admin/audit_log', [
        'entries'     => $entries,
        'page'        => $page,
        'total_pages' => $total_pages,
        'total'       => $total,
    ]);
});

// ── Global Search ───────────────────────────────────────────────
Flight::route('GET /admin/search', function() {
    Auth::requireRole(['super_admin', 'staff_admin', 'staff_view']);
    $db  = Flight::db();
    $q   = trim(Flight::request()->query->q ?? '');

    $bookings   = [];
    $researchers = [];
    $notes      = [];

    if (strlen($q) >= 2) {
        $like = '%' . $q . '%';

        // Bookings — search ID, purpose, materials, status, affiliation, name, email
        $stmt = $db->prepare(
            "SELECT b.*, p.first_name AS profile_first_name, p.last_name AS profile_last_name
             FROM bookings b
             LEFT JOIN profiles p ON b.user_id = p.id
             WHERE b.id LIKE ?
                OR b.research_purpose LIKE ?
                OR b.specific_materials LIKE ?
                OR b.status LIKE ?
                OR b.name_prefix LIKE ?
                OR b.first_name LIKE ?
                OR b.last_name LIKE ?
                OR b.email LIKE ?
                OR b.affiliation LIKE ?
             ORDER BY b.created_at DESC
             LIMIT 50"
        );
        $stmt->execute([$like,$like,$like,$like,$like,$like,$like,$like,$like]);
        $bookings = $stmt->fetchAll();

        // Researchers
        $researchers = $db->prepare(
            "SELECT p.* FROM profiles p
             WHERE p.role = 'researcher'
               AND (p.name_prefix LIKE ? OR p.first_name LIKE ? OR p.last_name LIKE ? OR p.email LIKE ?
                    OR p.affiliation LIKE ? OR p.phone LIKE ?)
             ORDER BY p.last_name ASC
             LIMIT 50"
        );
        $researchers->execute([$like,$like,$like,$like,$like,$like]);
        $researchers = $researchers->fetchAll();

        // Booking notes
        $notes = $db->prepare(
            "SELECT bn.*, b.research_purpose, b.status,
                    b.name_prefix, b.first_name, b.last_name
             FROM booking_notes bn
             JOIN bookings b ON b.id = bn.booking_id
                 WHERE bn.content LIKE ?
                OR bn.author_name LIKE ?
             ORDER BY bn.created_at DESC
             LIMIT 50"
        );
        $notes->execute([$like,$like]);
        $notes = $notes->fetchAll();
    }

    Flight::renderLayout('admin/search', [
        'q'           => $q,
        'bookings'    => $bookings,
        'researchers' => $researchers,
        'notes'       => $notes,
    ]);
});

// ── Researcher Accounts ─────────────────────────────────────────
Flight::route('GET /admin/researchers', function() {
    Auth::requireRole(['super_admin', 'staff_admin', 'staff_view']);
    $db = Flight::db();
    $search = trim(Flight::request()->query->q ?? '');
    $show = Flight::request()->query->show ?? 'active';

    $query = "SELECT p.*, (SELECT COUNT(*) FROM bookings b WHERE b.user_id = p.id) AS booking_count
              FROM profiles p WHERE p.role = 'researcher'";
    $params = [];
    if ($show === 'deactivated') {
        $query .= " AND p.deactivated_at IS NOT NULL";
    } else {
        $query .= " AND p.deactivated_at IS NULL";
    }
    if ($search !== '') {
        $query .= " AND (p.first_name LIKE ? OR p.last_name LIKE ? OR p.email LIKE ? OR p.affiliation LIKE ?)";
        $like = "%{$search}%";
        $params = [$like, $like, $like, $like];
    }
    $query .= " ORDER BY p.created_at DESC";
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $researchers = $stmt->fetchAll();
    Flight::renderLayout('admin/researchers', ['researchers' => $researchers, 'search' => $search, 'show' => $show]);
});

Flight::route('GET /admin/researchers/@id', function($id) {
    Auth::requireRole(['super_admin', 'staff_admin']);
    $db = Flight::db();
    $stmt = $db->prepare("SELECT * FROM profiles WHERE id = ? AND role = 'researcher'");
    $stmt->execute([$id]);
    $researcher = $stmt->fetch();
    if (!$researcher) { Flight::redirect('/admin/researchers'); return; }

    $bk_stmt = $db->prepare(
        "SELECT b.*, (SELECT MIN(bs.booking_date) FROM booking_slots bs WHERE bs.booking_id = b.id) AS earliest_date
         FROM bookings b WHERE b.user_id = ? ORDER BY b.created_at DESC"
    );
    $bk_stmt->execute([$id]);
    $bookings = $bk_stmt->fetchAll();

    // Fetch all slots for this researcher's bookings
    $booking_slots = [];
    if (!empty($bookings)) {
        $ids = array_column($bookings, 'id');
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $sl_stmt = $db->prepare("SELECT * FROM booking_slots WHERE booking_id IN ($placeholders) ORDER BY booking_date ASC");
        $sl_stmt->execute($ids);
        foreach ($sl_stmt->fetchAll() as $row) {
            $booking_slots[$row['booking_id']][] = $row;
        }
    }

    $settings = Flight::getSettings();
    $slot_config = json_decode($settings['booking_slots_json'] ?? '[]', true) ?: [];
    $slot_labels = [];
    foreach ($slot_config as $sc) {
        $slot_labels[$sc['id']] = $sc['label'] . ' (' . ($sc['time'] ?? '') . ')';
    }

    // Fetch booking notes for this researcher's booking modals
    $booking_notes_map = [];
    if (!empty($bookings)) {
        $bnph = implode(',', array_fill(0, count($ids), '?'));
        $bn_stmt = $db->prepare("SELECT * FROM booking_notes WHERE booking_id IN ($bnph) ORDER BY created_at ASC");
        $bn_stmt->execute($ids);
        foreach ($bn_stmt->fetchAll() as $bn) {
            $booking_notes_map[$bn['booking_id']][] = $bn;
        }
    }

    Flight::renderLayout('admin/researcher_detail', ['researcher' => $researcher, 'bookings' => $bookings, 'booking_slots' => $booking_slots, 'slot_labels' => $slot_labels, 'booking_notes_map' => $booking_notes_map]);
});

Flight::route('POST /admin/researchers/@id/update', function($id) {
    Auth::requireRole(['super_admin', 'staff_admin']);
    Auth::verifyCsrf();
    $db = Flight::db();
    $data = Flight::request()->data;

    $first = trim($data->first_name ?? '');
    $last = trim($data->last_name ?? '');

    $stmt = $db->prepare(
        "UPDATE profiles SET name_prefix = ?, first_name = ?, last_name = ?, email = ?, phone = ?, affiliation = ? WHERE id = ? AND role = 'researcher'"
    );
    $stmt->execute([
        trim($data->name_prefix ?? ''),
        $first,
        $last,
        trim($data->email ?? ''),
        trim($data->phone ?? ''),
        trim($data->affiliation ?? ''),
        $id,
    ]);
    Flight::redirect('/admin/researchers/' . $id);
});

Flight::route('POST /admin/researchers/@id/reset-password', function($id) {
    Auth::requireRole(['super_admin']);
    Auth::verifyCsrf();
    $db = Flight::db();
    $new_pass = $data = Flight::request()->data->new_password ?? '';
    if (strlen($new_pass) < 6) {
        Flight::redirect('/admin/researchers/' . $id . '?error=Password+must+be+at+least+6+characters');
        return;
    }
    $hash = password_hash($new_pass, PASSWORD_DEFAULT);
    $stmt = $db->prepare("UPDATE profiles SET password_hash = ? WHERE id = ? AND role = 'researcher'");
    $stmt->execute([$hash, $id]);
    Flight::redirect('/admin/researchers/' . $id . '?success=Password+reset');
});

Flight::route('POST /admin/researchers/@id/delete', function($id) {
    Auth::requireRole(['super_admin']);
    Auth::verifyCsrf();
    $db = Flight::db();
    $now = date('Y-m-d H:i:s');
    $stmt = $db->prepare("UPDATE profiles SET deactivated_at = ? WHERE id = ? AND role = 'researcher' AND deactivated_at IS NULL");
    $stmt->execute([$now, $id]);
    Flight::redirect('/admin/researchers');
});

Flight::route('POST /admin/researchers/@id/reactivate', function($id) {
    Auth::requireRole(['super_admin']);
    Auth::verifyCsrf();
    $db = Flight::db();
    $stmt = $db->prepare("UPDATE profiles SET deactivated_at = NULL WHERE id = ? AND role = 'researcher'");
    $stmt->execute([$id]);
    Flight::redirect('/admin/researchers/' . $id);
});

// ── Staff Management (super_admin only) ─────────────────────────
Flight::route('GET /admin/staff', function() {
    Auth::requireRole(['super_admin']);
    $db = Flight::db();
    $search = trim(Flight::request()->query->q ?? '');
    $show = Flight::request()->query->show ?? 'active';

    $query = "SELECT * FROM profiles WHERE role IN ('super_admin','staff_admin','staff_view')";
    $params = [];
    if ($show === 'deactivated') {
        $query .= " AND deactivated_at IS NOT NULL";
    } else {
        $query .= " AND deactivated_at IS NULL";
    }
    if ($search !== '') {
        $query .= " AND (first_name LIKE ? OR last_name LIKE ? OR email LIKE ?)";
        $like = "%{$search}%";
        $params = [$like, $like, $like];
    }
    $query .= " ORDER BY created_at DESC";
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $staff = $stmt->fetchAll();
    Flight::renderLayout('admin/staff', ['staff' => $staff, 'search' => $search, 'show' => $show]);
});

Flight::route('POST /admin/staff/create', function() {
    Auth::requireRole(['super_admin']);
    Auth::verifyCsrf();
    $db = Flight::db();
    $data = Flight::request()->data;

    $email = trim($data->email ?? '');
    $first = trim($data->first_name ?? '');
    $last = trim($data->last_name ?? '');
    $pass = $data->password ?? '';
    $role = $data->role ?? 'staff_view';
    $phone = trim($data->phone ?? '');

    if (!in_array($role, ['super_admin', 'staff_admin', 'staff_view'])) $role = 'staff_view';
    if (strlen($pass) < 6) {
        Flight::redirect('/admin/staff?error=Password+must+be+at+least+6+characters');
        return;
    }
    if (empty($email) || empty($first) || empty($last)) {
        Flight::redirect('/admin/staff?error=Name+and+email+are+required');
        return;
    }

    // Check duplicate email
    $chk = $db->prepare("SELECT id FROM profiles WHERE email = ?");
    $chk->execute([$email]);
    if ($chk->fetch()) {
        Flight::redirect('/admin/staff?error=Email+already+in+use');
        return;
    }

    $id = bin2hex(random_bytes(16));
    $hash = password_hash($pass, PASSWORD_DEFAULT);
    $display_name = trim($first . ' ' . $last);
    $stmt = $db->prepare(
        "INSERT INTO profiles (id, email, first_name, last_name, phone, password_hash, role, ical_token) VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->execute([$id, $email, $first, $last, $phone, $hash, $role, bin2hex(random_bytes(24))]);
    auditLog($db, 'staff_created', 'profile', $id, "{$display_name} ({$email}) as {$role}");
    Flight::redirect('/admin/staff?success=Staff+account+created');
});

Flight::route('GET /admin/staff/@id', function($id) {
    Auth::requireRole(['super_admin']);
    $db = Flight::db();
    $stmt = $db->prepare("SELECT * FROM profiles WHERE id = ? AND role IN ('super_admin','staff_admin','staff_view')");
    $stmt->execute([$id]);
    $staff_member = $stmt->fetch();
    if (!$staff_member) { Flight::redirect('/admin/staff'); return; }
    Flight::renderLayout('admin/staff_detail', ['staff_member' => $staff_member]);
});

Flight::route('POST /admin/staff/@id/update', function($id) {
    Auth::requireRole(['super_admin']);
    Auth::verifyCsrf();
    $db = Flight::db();
    $data = Flight::request()->data;
    $role = $data->role ?? 'staff_view';
    if (!in_array($role, ['super_admin', 'staff_admin', 'staff_view'])) $role = 'staff_view';

    // Prevent demoting yourself
    if ($id === Auth::user() && $role !== 'super_admin') {
        Flight::redirect('/admin/staff/' . $id . '?error=You+cannot+change+your+own+role');
        return;
    }

    $first = trim($data->first_name ?? '');
    $last = trim($data->last_name ?? '');
    $stmt = $db->prepare(
        "UPDATE profiles SET first_name = ?, last_name = ?, email = ?, phone = ?, role = ? WHERE id = ? AND role IN ('super_admin','staff_admin','staff_view')"
    );
    $stmt->execute([
        $first,
        $last,
        trim($data->email ?? ''),
        trim($data->phone ?? ''),
        $role,
        $id,
    ]);
    auditLog($db, 'staff_updated', 'profile', $id, "role={$role}");
    Flight::redirect('/admin/staff/' . $id . '?success=Changes+saved');
});

Flight::route('POST /admin/staff/@id/reset-password', function($id) {
    Auth::requireRole(['super_admin']);
    Auth::verifyCsrf();
    $db = Flight::db();
    $new_pass = Flight::request()->data->new_password ?? '';
    if (strlen($new_pass) < 6) {
        Flight::redirect('/admin/staff/' . $id . '?error=Password+must+be+at+least+6+characters');
        return;
    }
    $hash = password_hash($new_pass, PASSWORD_DEFAULT);
    $stmt = $db->prepare("UPDATE profiles SET password_hash = ? WHERE id = ? AND role IN ('super_admin','staff_admin','staff_view')");
    $stmt->execute([$hash, $id]);
    auditLog($db, 'staff_password_reset', 'profile', $id);
    Flight::redirect('/admin/staff/' . $id . '?success=Password+reset');
});

Flight::route('POST /admin/staff/@id/delete', function($id) {
    Auth::requireRole(['super_admin']);
    Auth::verifyCsrf();

    // Prevent deactivating yourself
    if ($id === Auth::user()) {
        Flight::redirect('/admin/staff/' . $id . '?error=You+cannot+deactivate+your+own+account');
        return;
    }

    $db = Flight::db();
    $now = date('Y-m-d H:i:s');
    $stmt = $db->prepare("UPDATE profiles SET deactivated_at = ? WHERE id = ? AND role IN ('super_admin','staff_admin','staff_view') AND deactivated_at IS NULL");
    $stmt->execute([$now, $id]);
    auditLog($db, 'staff_deactivated', 'profile', $id);
    Flight::redirect('/admin/staff');
});

Flight::route('POST /admin/staff/@id/reactivate', function($id) {
    Auth::requireRole(['super_admin']);
    Auth::verifyCsrf();
    $db = Flight::db();
    $stmt = $db->prepare("UPDATE profiles SET deactivated_at = NULL WHERE id = ? AND role IN ('super_admin','staff_admin','staff_view')");
    $stmt->execute([$id]);
    auditLog($db, 'staff_reactivated', 'profile', $id);
    Flight::redirect('/admin/staff/' . $id);
});

// ── Settings ────────────────────────────────────────────────────
Flight::route('GET /admin/settings', function() {
    Flight::redirect('/admin/settings-general');
});

Flight::route('GET /admin/settings-general', function() {
    Auth::requireRole(['super_admin', 'staff_admin', 'staff_view']);
    $settings = Flight::getSettings();
    Flight::renderLayout('admin/settings-general', ['settings' => $settings]);
});

Flight::route('POST /admin/settings-general', function() {
    Auth::requireRole(['super_admin', 'staff_admin']);
    $db = Flight::db();
    $data = Flight::request()->data;

    $uploaded_hero_url = null;
    if (!empty($_FILES['hero_image_file']['tmp_name']) && $_FILES['hero_image_file']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['hero_image_file'];
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (isset($allowed[$mime]) && $file['size'] <= 10 * 1024 * 1024) {
            $ext = $allowed[$mime];
            $filename = 'hero_' . time() . '.' . $ext;
            $dest = APP_ROOT . '/public/uploads/' . $filename;

            // Remove old uploaded hero if exists
            $old_url = $db->query("SELECT value FROM site_settings WHERE key = 'hero_image_url'")->fetchColumn();
            if ($old_url && str_starts_with($old_url, '/uploads/')) {
                $old_path = APP_ROOT . '/public' . $old_url;
                if (is_file($old_path)) {
                    unlink($old_path);
                }
            }

            if (move_uploaded_file($file['tmp_name'], $dest)) {
                $uploaded_hero_url = '/uploads/' . $filename;
                db_upsert_site_setting($db, 'hero_image_url', $uploaded_hero_url);
            }
        }
    }

    $uploaded_logo_url = null;
    if (!empty($_FILES['site_logo_file']['tmp_name']) && $_FILES['site_logo_file']['error'] === UPLOAD_ERR_OK) {
        $lfile = $_FILES['site_logo_file'];
        $lallowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif', 'image/svg+xml' => 'svg'];
        $lfinfo = finfo_open(FILEINFO_MIME_TYPE);
        $lmime = finfo_file($lfinfo, $lfile['tmp_name']);
        finfo_close($lfinfo);
        if (isset($lallowed[$lmime]) && $lfile['size'] <= 5 * 1024 * 1024) {
            $lfilename = 'logo_' . time() . '.' . $lallowed[$lmime];
            $ldest = PUBLIC_ROOT . '/uploads/' . $lfilename;
            $old_logo = $db->query("SELECT value FROM site_settings WHERE key = 'site_logo_url'")->fetchColumn();
            if ($old_logo && str_starts_with($old_logo, '/uploads/')) {
                $old_lpath = PUBLIC_ROOT . $old_logo;
                if (is_file($old_lpath)) unlink($old_lpath);
            }
            if (move_uploaded_file($lfile['tmp_name'], $ldest)) {
                $uploaded_logo_url = '/uploads/' . $lfilename;
                db_upsert_site_setting($db, 'site_logo_url', $uploaded_logo_url);
            }
        }
    }

    // Handle Dynamic Slots
    if (isset($data['slot_ids'])) {
        $slots = [];
        for ($i = 0; $i < count($data['slot_ids']); $i++) {
            if (!empty($data['slot_ids'][$i])) {
                $start = $data['slot_start_times'][$i] ?? '';
                $end = $data['slot_end_times'][$i] ?? '';
                // Convert 24h input to 12h display
                $start_12 = $start ? date('g:i A', strtotime($start)) : '';
                $end_12 = $end ? date('g:i A', strtotime($end)) : '';
                $slots[] = [
                    'id' => $data['slot_ids'][$i],
                    'label' => $data['slot_labels'][$i] ?? '',
                    'time' => $start_12 && $end_12 ? $start_12 . ' - ' . $end_12 : '',
                ];
            }
        }
        db_upsert_site_setting($db, 'booking_slots_json', json_encode($slots));
    }

    // Handle open days checkboxes
    $open_days_raw = $data['open_days'] ?? [];
    if (is_array($open_days_raw)) {
        $open_days = array_map('intval', $open_days_raw);
        $open_days = array_values(array_filter($open_days, fn($d) => $d >= 0 && $d <= 6));
        db_upsert_site_setting($db, 'open_days', json_encode($open_days));
    } else {
        // If nothing checked, save empty array
        db_upsert_site_setting($db, 'open_days', '[]');
    }

    $allowed_keys = [
        'site_title', 'site_logo_url', 'institution_address', 'institution_phone', 'institution_email',
        'hero_title', 'hero_description', 'hero_image_url',
        'lead_time_days', 'max_advance_days', 'operating_hours',
        'max_researchers_per_slot', 'daily_capacity',
        'max_materials_per_booking', 'max_open_bookings_per_researcher', 'cancel_cutoff_hours',
        'internal_use_only', 'internal_use_notice',
        'public_catalog_enabled', 'public_hide_restricted',
        'default_building_code', 'default_room_code',
        'print_include_missing_report', 'print_footer_note',
        'policy_version', 'timezone'
    ];

    $general_checkboxes = [
        'internal_use_only',
        'public_catalog_enabled',
        'public_hide_restricted',
        'print_include_missing_report',
    ];
    foreach ($general_checkboxes as $cb_key) {
        $data[$cb_key] = isset($data[$cb_key]) && (string)$data[$cb_key] === '1' ? '1' : '0';
    }

    foreach ($data as $key => $value) {
        if (in_array($key, ['slot_ids', 'slot_labels', 'slot_start_times', 'slot_end_times', 'booking_slots_json', 'csrf_token', 'open_days'])) continue;
        if (!in_array($key, $allowed_keys)) continue;
        if ($key === 'timezone' && !in_array($value, timezone_identifiers_list())) continue;
        
        // Skip image URL fields if we just uploaded new files
        if ($key === 'hero_image_url' && $uploaded_hero_url !== null) continue;
        if ($key === 'site_logo_url' && $uploaded_logo_url !== null) continue;

        if ($key === 'max_researchers_per_slot') $value = (string)max(1, min(100, (int)$value));
        if ($key === 'lead_time_days') $value = (string)max(0, min(365, (int)$value));
        if ($key === 'max_advance_days') $value = (string)max(0, min(1095, (int)$value));
        if ($key === 'max_materials_per_booking') $value = (string)max(0, min(200, (int)$value));
        if ($key === 'max_open_bookings_per_researcher') $value = (string)max(0, min(100, (int)$value));
        if ($key === 'cancel_cutoff_hours') $value = (string)max(0, min(720, (int)$value));
        
        db_upsert_site_setting($db, (string)$key, (string)$value);
    }

    // Keep daily_capacity in sync with max_researchers_per_slot for backward compatibility
    if (isset($data['max_researchers_per_slot'])) {
        $cap = (string)max(1, min(100, (int)$data['max_researchers_per_slot']));
        db_upsert_site_setting($db, 'daily_capacity', $cap);
    }

    auditLog($db, 'settings_general_change', 'site_settings');
    Flight::redirect('/admin/settings-general?success=1');
});

Flight::route('GET /admin/settings-email', function() {
    Auth::requireRole(['super_admin', 'staff_admin', 'staff_view']);
    $settings = Flight::getSettings();
    Flight::renderLayout('admin/settings-email', ['settings' => $settings]);
});

Flight::route('POST /admin/settings-email', function() {
    Auth::requireRole(['super_admin', 'staff_admin']);
    $db = Flight::db();
    $data = Flight::request()->data;

    $allowed_keys = [
        'email_from', 'email_from_name', 'email_admin', 'email_method',
        'smtp_host', 'smtp_port', 'smtp_user', 'smtp_password', 'smtp_encryption',
        'session_timeout_minutes', 'password_min_length',
        'password_require_uppercase', 'password_require_lowercase',
        'password_require_number', 'password_require_symbol',
        'notify_booking_submitted', 'notify_admin_new_booking',
        'notify_booking_approved', 'notify_booking_denied',
        'notify_booking_suggested', 'notify_booking_cancelled',
        'notify_booking_reschedule'
    ];

    $checkbox_settings = [
        'password_require_uppercase',
        'password_require_lowercase',
        'password_require_number',
        'password_require_symbol',
        'notify_booking_submitted',
        'notify_admin_new_booking',
        'notify_booking_approved',
        'notify_booking_denied',
        'notify_booking_suggested',
        'notify_booking_cancelled',
        'notify_booking_reschedule',
    ];
    foreach ($checkbox_settings as $cb_key) {
        $data[$cb_key] = isset($data[$cb_key]) && (string)$data[$cb_key] === '1' ? '1' : '0';
    }

    foreach ($data as $key => $value) {
        if (!in_array($key, $allowed_keys)) continue;
        if ($key === 'session_timeout_minutes') $value = max(5, min(1440, (int)$value));
        if ($key === 'email_method' && !in_array($value, ['php_mail', 'smtp'], true)) $value = 'php_mail';
        if ($key === 'smtp_port') $value = max(1, min(65535, (int)$value));
        if ($key === 'smtp_encryption' && !in_array($value, ['tls', 'ssl', 'none'], true)) $value = 'tls';
        db_upsert_site_setting($db, (string)$key, (string)$value);
    }

    auditLog($db, 'settings_email_change', 'site_settings');
    Flight::redirect('/admin/settings-email?success=1');
});

Flight::route('POST /admin/settings-email/test', function() {
    Auth::requireRole(['super_admin', 'staff_admin']);
    $to = trim((string)(Flight::request()->data->test_email ?? ''));
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        Flight::redirect('/admin/settings-email?test_error=' . urlencode('Please enter a valid recipient email address.'));
        return;
    }
    $settings = Flight::getSettings();
    if (trim((string)($settings['email_from'] ?? '')) === '') {
        Flight::redirect('/admin/settings-email?test_error=' . urlencode('Configure and save a Sender Email Address first.'));
        return;
    }
    $mailer = new Mailer($settings);
    $site = htmlspecialchars($settings['site_title'] ?? 'Athenaeum', ENT_QUOTES, 'UTF-8');
    $ok = $mailer->send(
        $to,
        "Test Email — {$site}",
        "<p>This is a test email from <strong>{$site}</strong> confirming your email delivery settings are working.</p><p>Sent at " . date('Y-m-d H:i:s T') . ".</p>"
    );
    if ($ok) {
        Flight::redirect('/admin/settings-email?test_ok=' . urlencode($to));
    } else {
        $err = $mailer->getLastError() ?: 'Delivery failed (check SMTP credentials or PHP mail() configuration).';
        Flight::redirect('/admin/settings-email?test_error=' . urlencode($err));
    }
});

Flight::route('GET /admin/settings-policies', function() {
    Auth::requireRole(['super_admin']);
    $settings = Flight::getSettings();
    Flight::renderLayout('admin/settings-policies', ['settings' => $settings]);
});

Flight::route('POST /admin/settings-policies', function() {
    Auth::requireRole(['super_admin']);
    $db = Flight::db();
    $data = Flight::request()->data;

    if (isset($data['archive_policies_html'])) {
        db_upsert_site_setting($db, 'archive_policies_html', (string)$data['archive_policies_html']);
    }
    if (isset($data['policy_version'])) {
        db_upsert_site_setting($db, 'policy_version', (string) max(1, (int) $data['policy_version']));
    }

    auditLog($db, 'settings_policies_change', 'site_settings');
    Flight::redirect('/admin/settings-policies?success=1');
});

Flight::route('POST /admin/settings', function() {
    // Legacy catch-all redirect
    Flight::redirect('/admin/settings-general');
});

// ── Database Backup & Migration ────────────────────────────────
Flight::route('POST /admin/database/backup-zip', function() {
    Auth::requireRole(['super_admin']);
    Auth::verifyCsrf();

    $cfg = db_load_config();
    $stamp = date('Y-m-d_His');
    $tmpDir = sys_get_temp_dir() . '/athenaeum_bkp_' . bin2hex(random_bytes(6));
    @mkdir($tmpDir, 0700, true);

    $filesToPack = [];
    try {
        // 1. Safe online SQLite snapshot of main portal DB
        if (($cfg['driver'] ?? 'sqlite') === 'sqlite') {
            $portalSnap = $tmpDir . '/database.sqlite';
            try {
                Flight::db()->exec("VACUUM INTO " . Flight::db()->quote($portalSnap));
            } catch (Throwable $e) {
                $src = (string)($cfg['path'] ?? db_default_sqlite_path());
                if (is_file($src)) copy($src, $portalSnap);
            }
            if (is_file($portalSnap)) {
                $filesToPack['data/database.sqlite'] = $portalSnap;
            }
        }

        // 2. Safe online SQLite snapshot of Archive Map inventory DB
        try {
            $apdo = archive_open_connection();
            $archSnap = $tmpDir . '/archive_inventory.db';
            $apdo->exec("VACUUM INTO " . $apdo->quote($archSnap));
            if (is_file($archSnap)) {
                $filesToPack['archive-map/archive_inventory.db'] = $archSnap;
            }
        } catch (Throwable $e) {}

        // 3. Uploaded media files
        $uploadsDir = PUBLIC_ROOT . '/uploads';
        if (is_dir($uploadsDir)) {
            foreach (scandir($uploadsDir) ?: [] as $entry) {
                if ($entry === '.' || $entry === '..' || $entry === '.gitkeep') continue;
                $full = $uploadsDir . '/' . $entry;
                if (is_file($full)) {
                    $filesToPack['public/uploads/' . $entry] = $full;
                }
            }
        }

        auditLog(Flight::db(), 'database_backup_downloaded', 'database', null, count($filesToPack) . ' file(s)');

        if (class_exists('ZipArchive')) {
            $zipPath = $tmpDir . "/athenaeum-backup-{$stamp}.zip";
            $zip = new ZipArchive();
            if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
                foreach ($filesToPack as $rel => $abs) {
                    $zip->addFile($abs, $rel);
                }
                $zip->close();
                header('Content-Type: application/zip');
                header('Content-Disposition: attachment; filename="athenaeum-backup-' . $stamp . '.zip"');
                header('Content-Length: ' . filesize($zipPath));
                readfile($zipPath);
                @unlink($zipPath);
            }
        } else {
            // Fallback to .tar.gz via built-in PharData
            $tarPath = $tmpDir . "/athenaeum-backup-{$stamp}.tar";
            $phar = new PharData($tarPath);
            foreach ($filesToPack as $rel => $abs) {
                $phar->addFile($abs, $rel);
            }
            $phar->compress(Phar::GZ);
            $gzPath = $tarPath . '.gz';
            header('Content-Type: application/gzip');
            header('Content-Disposition: attachment; filename="athenaeum-backup-' . $stamp . '.tar.gz"');
            header('Content-Length: ' . filesize($gzPath));
            readfile($gzPath);
            @unlink($tarPath);
            @unlink($gzPath);
        }
    } finally {
        foreach (glob($tmpDir . '/*') ?: [] as $f) {
            @unlink($f);
        }
        @rmdir($tmpDir);
    }
    exit;
});

Flight::route('GET /admin/database', function() {
    Auth::requireRole(['super_admin']);
    $cfg = db_load_config();
    $reports = db_migration_read_reports();
    $latestReport = $reports[0] ?? null;
    Flight::renderLayout('admin/database', [
        'current_driver' => $cfg['driver'] ?? 'sqlite',
        'message' => (string)($_GET['message'] ?? ''),
        'error' => (string)($_GET['error'] ?? ''),
        'latest_report' => $latestReport,
        'migration_reports' => $reports,
    ]);
});

Flight::route('POST /admin/database/migrate', function() {
    Auth::requireRole(['super_admin']);
    Auth::verifyCsrf();

    $sourceConfig = db_load_config();
    if (($sourceConfig['driver'] ?? 'sqlite') !== 'sqlite') {
        Flight::redirect('/admin/database?error=' . urlencode('Only SQLite source is supported by this upgrade wizard.'));
        return;
    }

    $data = Flight::request()->data;
    $confirm = strtoupper(trim((string)($data->confirm_phrase ?? '')));
    if ($confirm !== 'MIGRATE') {
        Flight::redirect('/admin/database?error=' . urlencode('Confirmation phrase did not match.'));
        return;
    }

    $targetConfig = db_validate_config([
        'driver' => (string)($data->driver ?? 'mysql'),
        'host' => (string)($data->host ?? '127.0.0.1'),
        'port' => (string)($data->port ?? ''),
        'database' => (string)($data->database ?? ''),
        'username' => (string)($data->username ?? ''),
        'password' => (string)($data->password ?? ''),
    ]);

    if (!in_array($targetConfig['driver'], ['mysql', 'pgsql'], true)) {
        Flight::redirect('/admin/database?error=' . urlencode('Target must be MySQL/MariaDB or PostgreSQL.'));
        return;
    }

    try {
        db_connect_with_config($targetConfig);
    } catch (Throwable $e) {
        Flight::redirect('/admin/database?error=' . urlencode('Target connection failed: ' . $e->getMessage()));
        return;
    }

    try {
        $sourcePath = (string)($sourceConfig['path'] ?? db_default_sqlite_path());
        $backupFile = '';
        $configBackup = '';
        if (is_file($sourcePath)) {
            $backupDir = APP_ROOT . '/data/backups';
            if (!is_dir($backupDir)) {
                mkdir($backupDir, 0755, true);
            }
            $backupFile = $backupDir . '/database_' . date('Ymd_His') . '.sqlite';
            copy($sourcePath, $backupFile);
        }

        $configPath = db_config_path();
        if (is_file($configPath)) {
            $configBackup = APP_ROOT . '/data/db.config.backup.' . date('Ymd_His') . '.php';
            copy($configPath, $configBackup);
        }

        require_once APP_ROOT . '/includes/db_migration.php';
        $result = db_migrate_sqlite_to_target(Flight::db(), $targetConfig);

        $copied = is_array($result['copied'] ?? null) ? $result['copied'] : [];
        $skipped = is_array($result['skipped'] ?? null) ? $result['skipped'] : [];
        db_migration_write_report([
            'run_at' => date('c'),
            'source_driver' => 'sqlite',
            'target_driver' => $targetConfig['driver'],
            'source_path' => $sourcePath,
            'backup_file' => $backupFile,
            'config_backup' => $configBackup,
            'copied' => $copied,
            'skipped' => $skipped,
            'copied_count' => count($copied),
            'skipped_count' => count($skipped),
        ]);

        db_save_config($targetConfig);

        $copiedTables = count($copied);
        auditLog(Flight::db(), 'database_migrated', 'database', null, json_encode([
            'target_driver' => $targetConfig['driver'],
            'copied_tables' => $copiedTables,
            'skipped_tables' => count($skipped),
            'copied' => array_column($copied, 'table'),
            'skipped' => array_map(static fn($row) => $row['table'] ?? '', $skipped),
        ]));

        Flight::redirect('/admin/database?message=' . urlencode('Migration completed. ' . $copiedTables . ' tables copied. Refresh to use the new database.'));
    } catch (Throwable $e) {
        Flight::redirect('/admin/database?error=' . urlencode('Migration failed: ' . $e->getMessage()));
    }
});


// ─────────────────────────────────────────────────────────────────
// SYSTEM HEALTH CHECK PAGE
// ─────────────────────────────────────────────────────────────────

Flight::route('GET /admin/system-health', function() {
    Auth::requireRole(['super_admin', 'staff_admin']);
    $db = Flight::db();
    $health = [];
    
    // Database connectivity
    try {
        $db->query("SELECT 1");
        $health['database'] = ['status' => 'OK', 'message' => 'Database connection active'];
    } catch (Exception $e) {
        $health['database'] = ['status' => 'ERROR', 'message' => $e->getMessage()];
    }
    
    // Check required tables
    $tables = [
        'bookings' => 'Core booking table',
        'booking_slots' => 'Booking date/time slots',
        'booking_notes' => 'Booking notes/messages',
        'profiles' => 'User profiles',
        'audit_log' => 'Audit trail',
        'notification_log' => 'Notification delivery log',
    ];
    
    $health['tables'] = [];
    foreach ($tables as $table => $desc) {
        try {
            $stmt = $db->query("SELECT COUNT(*) FROM $table LIMIT 1");
            $count = $stmt ? $stmt->fetchColumn() : 0;
            $health['tables'][$table] = [
                'status' => 'OK',
                'description' => $desc,
                'rows' => (int)$count
            ];
        } catch (Exception) {
            $health['tables'][$table] = [
                'status' => 'MISSING',
                'description' => $desc,
                'rows' => 0
            ];
        }
    }
    
    // Check notification system
    try {
        $settings = Flight::getSettings();
        $ns = Flight::notifications();
        $cutoff24h = date('Y-m-d H:i:s', time() - (24 * 3600));
        $recentStmt = $db->prepare("SELECT COUNT(*) FROM notification_log WHERE success = 1 AND sent_at > ?");
        $recentStmt->execute([$cutoff24h]);
        $recent = $recentStmt->fetchColumn();
        $failedStmt = $db->prepare("SELECT COUNT(*) FROM notification_log WHERE success = 0 AND sent_at > ?");
        $failedStmt->execute([$cutoff24h]);
        $failed = $failedStmt->fetchColumn();
        $health['notifications'] = [
            'status' => 'OK',
            'email_method' => $settings['email_method'] ?? 'php_mail',
            'recent_sent' => (int)$recent,
            'recent_failed' => (int)$failed,
            'email_from' => $settings['email_from'] ?? 'not configured'
        ];
    } catch (Exception $e) {
        $health['notifications'] = ['status' => 'ERROR', 'message' => $e->getMessage()];
    }
    
    // Check booking statistics
    try {
        $stats = [];
        $statuses = ['PENDING', 'APPROVED', 'DENIED', 'SUGGESTED', 'CANCELLED', 'NO_SHOW', 'HISTORICAL', 'RESCHEDULE_REQUESTED'];
        foreach ($statuses as $status) {
            $st = $db->prepare("SELECT COUNT(*) FROM bookings WHERE status = ?");
            $st->execute([$status]);
            $stats[$status] = (int)$st->fetchColumn();
        }
        $health['booking_status_counts'] = $stats;
    } catch (Exception $e) {
        $health['booking_status_counts'] = ['error' => $e->getMessage()];
    }
    
    // Check audit log
    try {
        $audit_total = $db->query("SELECT COUNT(*) FROM audit_log")->fetchColumn();
        $cutoff24h = date('Y-m-d H:i:s', time() - (24 * 3600));
        $auditStmt = $db->prepare("SELECT COUNT(*) FROM audit_log WHERE created_at > ?");
        $auditStmt->execute([$cutoff24h]);
        $audit_24h = $auditStmt->fetchColumn();
        $health['audit_log'] = [
            'total_records' => (int)$audit_total,
            'last_24_hours' => (int)$audit_24h
        ];
    } catch (Exception $e) {
        $health['audit_log'] = ['error' => $e->getMessage()];
    }
    
    // System info
    $health['system'] = [
        'php_version' => phpversion(),
        'sqlite_version' => $db->query("SELECT sqlite_version()")->fetchColumn(),
        'current_user' => $_SESSION['user_email'] ?? 'unknown',
        'current_role' => $_SESSION['user_role'] ?? 'unknown',
        'timestamp' => date('Y-m-d H:i:s T'),
        'server_time_offset' => date_default_timezone_get()
    ];
    
    Flight::renderLayout('admin/system-health', ['health' => $health]);
});

// ═════════════════════════════════════════════════════════════════
// SAMPLE DATA MANAGEMENT
// ═════════════════════════════════════════════════════════════════

Flight::route('POST /admin/clear-sample-data', function() {
    Auth::requireRole(['super_admin']);
    Auth::verifyCsrf();
    require_once APP_ROOT . '/includes/sample_data.php';
    clear_sample_data(Flight::db());
    Flight::redirect('/admin');
});

// ───────────────────────────────────────────────────────────────────
// Historical sweep: mark past-APPROVED bookings as HISTORICAL
// Actor: System (no user ID). Only super_admin may trigger manually.
// ───────────────────────────────────────────────────────────────────
Flight::route('POST /admin/run-historical-sweep', function() {
    Auth::requireRole(['super_admin', 'staff_admin']);
    Auth::verifyCsrf();

    $result = Flight::bookingStatusService()->markPastBookingsHistorical();

    $isApi = str_starts_with(Flight::request()->url, '/api/');
    if ($isApi) {
        Flight::json($result);
        return;
    }

    $_SESSION['flash_success'] = "Historical sweep complete: {$result['marked']} booking(s) marked as HISTORICAL.";
    if (!empty($result['errors'])) {
        $_SESSION['flash_error'] = count($result['errors']) . " booking(s) could not be transitioned (see audit log).";
    }

    Flight::redirect('/admin');
});

