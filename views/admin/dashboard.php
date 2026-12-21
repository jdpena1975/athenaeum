<div class="flex flex-col md:flex-row gap-6">
    <aside class="w-full md:w-64">
        <?php include __DIR__ . '/../../includes/admin_menu.php'; ?>
    </aside>

    <div class="flex-1 space-y-6">
        <?php
            $sample_loaded = ($settings['sample_data_loaded'] ?? '0') === '1';
            $sample_count = (int)Flight::db()->query("SELECT COUNT(*) FROM profiles WHERE email LIKE '%@sample.museum'")->fetchColumn();
        ?>
        <?php if ($sample_loaded && $sample_count > 0): ?>
        <div class="alert shadow-lg border border-info/30">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 shrink-0 stroke-info" fill="none" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M12 2a10 10 0 100 20 10 10 0 000-20z" /></svg>
            <div>
                <h3 class="font-bold">Sample Data Active</h3>
                <p class="text-sm">This system has demo researchers, bookings, and blocked dates loaded for preview purposes.</p>
            </div>
            <form method="POST" action="/admin/clear-sample-data" onsubmit="return confirm('Remove all sample researchers, bookings, and blocked dates? This cannot be undone.')">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>" />
                <button type="submit" class="btn btn-sm btn-outline btn-error">Remove Sample Data</button>
            </form>
        </div>
        <?php endif; ?>

        <!-- Today at the Desk Strip -->
        <?php
            $today_str = date('Y-m-d');
            $today_visits = [];
            foreach ($week_bookings ?? [] as $wb) {
                $wbs = $week_booking_slots[$wb['id']] ?? [];
                foreach ($wbs as $sr) {
                    if ($sr['booking_date'] === $today_str) {
                        $today_visits[$wb['id']] = $wb;
                    }
                }
            }
        ?>
        <div class="alert bg-base-100 shadow-lg border border-primary/20 flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center font-black">
                    <?= count($today_visits) ?>
                </div>
                <div>
                    <h3 class="font-bold text-base">Today at the Desk — <?= date('l, F j, Y') ?></h3>
                    <p class="text-xs opacity-70">
                        <?= count($today_visits) === 0 ? 'No confirmed research visits scheduled for today.' : count($today_visits) . ' confirmed visit(s) scheduled today.' ?>
                    </p>
                </div>
            </div>
            <div class="flex gap-2">
                <a href="/admin/today-pulls" target="_blank" class="btn btn-primary btn-sm rounded-full">Print Today's Pull List</a>
                <a href="/admin/bookings/create" class="btn btn-outline btn-sm rounded-full">+ Walk-in / Phone Booking</a>
            </div>
        </div>

        <!-- Stats Row -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="stats shadow border border-base-200">
                <div class="stat">
                    <div class="stat-title">Pending Requests</div>
                    <div class="stat-value text-warning"><?= $pending ?? 0 ?></div>
                    <div class="stat-desc"><a href="/admin/bookings?filter=PENDING" class="link">View all</a></div>
                </div>
            </div>
            <div class="stats shadow border border-base-200">
                <div class="stat">
                    <div class="stat-title">Approved</div>
                    <div class="stat-value text-success"><?= $approved ?? 0 ?></div>
                </div>
            </div>
            <div class="stats shadow border border-base-200">
                <div class="stat">
                    <div class="stat-title">Total Requests</div>
                    <div class="stat-value text-primary"><?= $total ?? 0 ?></div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">

        <!-- Accession Processing To-Do -->
        <div class="card bg-base-100 shadow-xl border border-base-200 order-2 xl:order-2">
            <div class="card-body">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="card-title text-xl">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-secondary" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" /></svg>
                        Processing To-Do
                        <span class="badge badge-secondary badge-sm font-normal"><?= (int)($unprocessed_accession_count ?? 0) ?> unprocessed</span>
                    </h2>
                    <a href="/admin/accessions?status=unprocessed" class="btn btn-sm btn-outline">Open Full Queue</a>
                </div>

                <?php $todo_accessions = $unprocessed_accessions ?? []; ?>
                <?php if (empty($todo_accessions)): ?>
                    <div class="py-6 text-center opacity-50">
                        <p class="font-bold">Queue is clear</p>
                        <p class="text-sm">No unprocessed accessions are waiting for description.</p>
                    </div>
                <?php else: ?>
                    <div class="space-y-2 mt-2">
                        <?php foreach ($todo_accessions as $acc): ?>
                            <div class="flex items-center gap-3 p-3 rounded-lg border border-base-200 bg-base-100">
                                <input type="checkbox" class="checkbox checkbox-sm" disabled aria-label="Unprocessed accession">
                                <div class="flex-1 min-w-0">
                                    <div class="font-mono text-xs opacity-70"><?= htmlspecialchars((string)($acc['accession_number'] ?? '')) ?></div>
                                    <div class="font-semibold truncate"><?= htmlspecialchars((string)($acc['title'] ?? 'Untitled accession')) ?></div>
                                    <div class="text-xs opacity-60">
                                        <?= htmlspecialchars((string)($acc['source_name'] ?? 'Unknown source')) ?>
                                        <?php if (!empty($acc['acquisition_date'])): ?>
                                            • <?= htmlspecialchars((string)$acc['acquisition_date']) ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <a href="/admin/accessions?q=<?= urlencode((string)($acc['accession_number'] ?? '')) ?>" class="btn btn-xs btn-primary">Process</a>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <?php if ((int)($unprocessed_accession_count ?? 0) > count($todo_accessions)): ?>
                        <div class="text-center mt-3">
                            <a href="/admin/accessions?status=unprocessed" class="btn btn-sm btn-ghost">View remaining <?= (int)$unprocessed_accession_count - count($todo_accessions) ?> items</a>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>

        <?php
        // Prepare slot label lookup
        $slot_label_short = [];
        $slots_raw = json_decode($settings['booking_slots_json'] ?? '[]', true);
        foreach ($slots_raw as $sl) { $slot_label_short[$sl['id']] = $sl['label'] ?? $sl['id']; }
        $dash_modal_idx = 0; // unique modal counter
        ?>

        <!-- Requests Awaiting Approval -->
        <div class="card bg-base-100 shadow-xl border border-base-200 order-3 xl:order-3">
            <div class="card-body">
                <h2 class="card-title text-xl">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-warning" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z" /></svg>
                    Requests Awaiting Approval
                </h2>

                <?php if (!empty($expired_pending_count)): ?>
                    <div class="alert alert-warning/80 bg-warning/10 border border-warning/30 py-2.5 text-xs flex flex-wrap items-center justify-between gap-2 my-2">
                        <span><strong><?= (int)$expired_pending_count ?></strong> older pending request(s) are for dates that have already passed (hidden from active queue).</span>
                        <?php if (in_array(Auth::role(), ['super_admin', 'staff_admin'])): ?>
                            <form method="POST" action="/admin/bookings/expire-past" onsubmit="return confirm('Close all past-date pending requests as Cancelled?')">
                                <?= Auth::csrfField() ?>
                                <button type="submit" class="btn btn-xs btn-warning">Close Past Requests</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if (empty($urgent_requests)): ?>
                    <div class="py-6 text-center opacity-50">
                        <p class="font-bold">All clear!</p>
                        <p class="text-sm">No pending requests require action.</p>
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Researcher</th>
                                    <th>Submitted</th>
                                    <th>Earliest Visit</th>
                                    <th>Waiting</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($urgent_requests as $req):
                                    $created = new DateTime($req['created_at']);
                                    $now = new DateTime();
                                    $wait_days = (int) $now->diff($created)->days;
                                    $earliest = $earliest_dates[$req['id']] ?? null;
                                    $mid = 'dash-urgent-' . $dash_modal_idx;
                                    $dash_modal_idx++;
                                ?>
                                <tr class="cursor-pointer hover <?= $wait_days >= 3 ? 'bg-warning/10' : '' ?>" onclick="document.getElementById('<?= $mid ?>').showModal()">
                                    <td>
                                        <div class="font-bold"><?= htmlspecialchars(trim(($req['name_prefix'] ?? '') . ' ' . ($req['first_name'] ?? '') . ' ' . ($req['last_name'] ?? ''))) ?></div>
                                        <div class="text-xs opacity-50"><?= htmlspecialchars($req['email'] ?? '') ?></div>
                                    </td>
                                    <td class="text-sm"><?= $created->format('M j, g:i A') ?></td>
                                    <td class="text-sm"><?= $earliest ? date('M j, Y', strtotime($earliest)) : '—' ?></td>
                                    <td>
                                        <?php if ($wait_days >= 3): ?>
                                            <span class="badge badge-warning badge-sm"><?= $wait_days ?> days</span>
                                        <?php elseif ($wait_days >= 1): ?>
                                            <span class="badge badge-info badge-sm"><?= $wait_days ?> day<?= $wait_days > 1 ? 's' : '' ?></span>
                                        <?php else: ?>
                                            <span class="badge badge-ghost badge-sm">Today</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php if ($pending > 10): ?>
                        <div class="text-center mt-2">
                            <a href="/admin/bookings?filter=PENDING" class="btn btn-sm btn-outline">View all <?= $pending ?> pending requests</a>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Upcoming Schedule (next 5 business days) -->
        <div class="card bg-base-100 shadow-xl border border-base-200 order-1 xl:order-1 xl:col-span-2">
            <div class="card-body">
                <h2 class="card-title text-xl">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                    Upcoming Schedule
                    <span class="badge badge-ghost badge-sm font-normal">
                        Next 5 open days
                    </span>
                </h2>

                <?php
                // Index week bookings by date+slot with full booking data
                $bookings_by_date = [];
                foreach ($week_bookings as $wb) {
                    $wb_slots = $week_booking_slots[$wb['id']] ?? [];
                    foreach ($wb_slots as $slot_row) {
                        $bookings_by_date[$slot_row['booking_date']][] = [
                            'booking' => $wb,
                            'slot' => $slot_row['slot'],
                        ];
                    }
                }

                // Index closures
                $closures_by_date = [];
                foreach ($week_closures as $c) {
                    $closures_by_date[$c['closure_date']] = $c;
                }

                $has_events = false;
                ?>

                <div class="space-y-3">
                    <?php foreach ($business_dates as $d):
                        $day_bookings = $bookings_by_date[$d] ?? [];
                        $day_closure = $closures_by_date[$d] ?? null;
                        $is_today = ($d === date('Y-m-d'));
                        $date_obj = new DateTime($d);

                        if (empty($day_bookings) && !$day_closure) continue;
                        $has_events = true;
                    ?>
                        <div class="border border-base-300 rounded-xl overflow-hidden <?= $is_today ? 'ring-2 ring-primary' : '' ?>">
                            <div class="bg-base-200 px-4 py-2 flex items-center gap-2">
                                <span class="font-bold"><?= $date_obj->format('l, M j') ?></span>
                                <?php if ($is_today): ?>
                                    <span class="badge badge-primary badge-xs">TODAY</span>
                                <?php endif; ?>
                            </div>
                            <div class="p-4 space-y-2">
                                <?php if ($day_closure): ?>
                                    <div class="flex items-center gap-2 p-2 rounded-lg <?= $day_closure['staff_only'] ? 'bg-info/10' : 'bg-error/10' ?>">
                                        <?php if ($day_closure['staff_only']): ?>
                                            <span class="badge badge-info badge-sm">Staff Event</span>
                                        <?php else: ?>
                                            <span class="badge badge-error badge-sm">CLOSED</span>
                                        <?php endif; ?>
                                        <span class="text-sm"><?= htmlspecialchars($day_closure['reason'] ?: 'Archives closed') ?></span>
                                    </div>
                                <?php endif; ?>

                                <?php foreach ($day_bookings as $entry):
                                    $bk = $entry['booking'];
                                    $slot_id = $entry['slot'];
                                    $label = $slot_label_short[$slot_id] ?? $slot_id;
                                    $sched_mid = 'dash-sched-' . $dash_modal_idx;
                                    $dash_modal_idx++;
                                ?>
                                    <div class="flex items-center gap-3 p-2 rounded-lg bg-success/10 cursor-pointer hover:opacity-80 transition-opacity"
                                         onclick="document.getElementById('<?= $sched_mid ?>').showModal()">
                                        <span class="badge badge-success badge-sm"><?= htmlspecialchars($slot_id) ?></span>
                                        <div class="flex-1">
                                            <span class="font-medium text-sm"><?= htmlspecialchars(trim(($bk['name_prefix'] ?? '') . ' ' . ($bk['first_name'] ?? '') . ' ' . ($bk['last_name'] ?? ''))) ?></span>
                                            <span class="text-xs opacity-50 ml-1"><?= htmlspecialchars($label) ?></span>
                                        </div>
                                        <span class="badge badge-success badge-xs">CONFIRMED</span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <?php if (!$has_events): ?>
                        <div class="py-6 text-center opacity-50">
                            <p class="font-bold">No upcoming events</p>
                            <p class="text-sm">The schedule is clear for the next 5 open days.</p>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="mt-4 text-right">
                    <a href="/admin/calendar" class="btn btn-sm btn-outline btn-primary">View Full Calendar</a>
                </div>
            </div>
        </div>

        </div>
    </div>
</div>

<!-- Dashboard Modals: Urgent Requests -->
<?php
$dash_modal_idx = 0;
foreach ($urgent_requests as $req):
    $mid = 'dash-urgent-' . $dash_modal_idx;
    $dash_modal_idx++;
    $slots_for = $urgent_booking_slots[$req['id']] ?? [];
    Flight::render('admin/booking_modal', ['b' => $req, 'modal_id' => $mid, 'slots_for' => $slots_for, 'slot_labels' => $slot_labels, 'notes_for' => $booking_notes_map[$req['id']] ?? []]);
endforeach;
?>

<!-- Dashboard Modals: Schedule Bookings -->
<?php
// Deduplicate bookings that appear in multiple schedule slots
$rendered_schedule_ids = [];
foreach ($business_dates as $d):
    $day_bookings = $bookings_by_date[$d] ?? [];
    foreach ($day_bookings as $entry):
        $bk = $entry['booking'];
        if (!isset($rendered_schedule_ids[$bk['id']])):
            $rendered_schedule_ids[$bk['id']] = true;
            // Find the modal_id — we need to re-derive it
        endif;
    endforeach;
endforeach;

// Re-derive modal IDs matching the onclick references above
$dash_sched_start = count($urgent_requests); // urgent modals came first
$sched_idx = $dash_sched_start;
$rendered_ids = [];
foreach ($business_dates as $d):
    $day_bookings = $bookings_by_date[$d] ?? [];
    foreach ($day_bookings as $entry):
        $bk = $entry['booking'];
        $mid = 'dash-sched-' . $sched_idx;
        $sched_idx++;
        if (isset($rendered_ids[$bk['id'] . '-' . $d . '-' . $entry['slot']])) continue;
        $rendered_ids[$bk['id'] . '-' . $d . '-' . $entry['slot']] = true;
        $slots_for = $week_all_slots[$bk['id']] ?? [];
        Flight::render('admin/booking_modal', ['b' => $bk, 'modal_id' => $mid, 'slots_for' => $slots_for, 'slot_labels' => $slot_labels, 'notes_for' => $booking_notes_map[$bk['id']] ?? []]);
    endforeach;
endforeach;
?>
