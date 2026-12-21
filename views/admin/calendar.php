<?php
$prev_month = $month - 1;
$prev_year = $year;
if ($prev_month == 0) { $prev_month = 12; $prev_year--; }

$next_month = $month + 1;
$next_year = $year;
if ($next_month == 13) { $next_month = 1; $next_year++; }

$month_name = date('F Y', mktime(0, 0, 0, $month, 1, $year));
$cal_modal_idx = 0;
?>

<div id="calendar-container">
    <div class="flex justify-between items-center mb-4">
        <h3 class="text-xl font-bold"><?= $month_name ?></h3>
        <div class="join">
            <button class="btn btn-sm join-item" hx-get="/admin/calendar?month=<?= $prev_month ?>&year=<?= $prev_year ?>" hx-target="#calendar-container" hx-swap="outerHTML">«</button>
            <button class="btn btn-sm join-item" hx-get="/admin/calendar?month=<?= date('n') ?>&year=<?= date('Y') ?>" hx-target="#calendar-container" hx-swap="outerHTML">Today</button>
            <button class="btn btn-sm join-item" hx-get="/admin/calendar?month=<?= $next_month ?>&year=<?= $next_year ?>" hx-target="#calendar-container" hx-swap="outerHTML">»</button>
        </div>
    </div>

    <div class="grid grid-cols-7 gap-px bg-base-300 border border-base-300 rounded-lg overflow-hidden">
        <?php foreach (['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $day): ?>
            <div class="bg-base-200 p-2 text-center text-xs font-bold uppercase"><?= $day ?></div>
        <?php endforeach; ?>

        <?php 
        for ($i = 0; $i < $start_day; $i++) {
            echo '<div class="bg-base-100 min-h-[100px] opacity-20"></div>';
        }

        $closure_info_map = $closure_info ?? [];
        $closure_slot_map = $closure_slot_info ?? [];
        $slot_map = $slot_booking_map ?? [];

        for ($day = 1; $day <= $days_in_month; $day++) {
            $current_date = sprintf("%04d-%02d-%02d", $year, $month, $day);
            $is_closed = in_array($current_date, $closure_dates ?? []);
            $ci = $closure_info_map[$current_date] ?? null;
            $is_staff_only = $ci && !empty($ci['staff_only']);
            $day_slot_closures = $closure_slot_map[$current_date] ?? [];
            $day_entries = $slot_map[$current_date] ?? [];
            $is_today = ($current_date === date('Y-m-d'));
            ?>
            <div class="bg-base-100 min-h-[100px] p-1.5 border-t border-r border-base-200 hover:bg-base-200/50 transition-colors <?= $is_today ? 'ring-2 ring-primary ring-inset' : '' ?> <?= $is_closed && !$is_staff_only ? 'bg-error/10' : '' ?> <?= $is_staff_only ? 'bg-info/10' : '' ?>">
                <div class="text-right text-xs mb-1 flex justify-between">
                    <?php if ($is_closed && !$is_staff_only): ?>
                        <span class="badge badge-error badge-xs">CLOSED</span>
                    <?php elseif ($is_staff_only): ?>
                        <span class="badge badge-info badge-xs">STAFF</span>
                    <?php elseif (!empty($day_slot_closures)): ?>
                        <span class="badge badge-warning badge-xs">PARTIAL</span>
                    <?php endif; ?>
                    <?php if ($is_today): ?>
                        <span class="ml-auto badge badge-primary badge-sm font-bold"><?= $day ?></span>
                    <?php else: ?>
                        <span class="ml-auto opacity-50"><?= $day ?></span>
                    <?php endif; ?>
                </div>
                <?php if ($ci && !empty($ci['reason'])): ?>
                    <div class="text-[10px] opacity-60 mb-1 truncate" title="<?= htmlspecialchars($ci['reason']) ?>"><?= htmlspecialchars($ci['reason']) ?></div>
                <?php endif; ?>
                <?php foreach ($day_slot_closures as $sc): ?>
                    <div class="text-[10px] mb-0.5 truncate <?= !empty($sc['staff_only']) ? 'text-info' : 'text-error' ?>" title="<?= htmlspecialchars(($slot_labels[$sc['slot']] ?? $sc['slot']) . ': ' . ($sc['reason'] ?: 'Closed')) ?>">
                        <span class="font-bold"><?= htmlspecialchars($slot_labels[$sc['slot']] ?? $sc['slot']) ?></span>
                        <span class="opacity-60"><?= htmlspecialchars($sc['reason'] ? ' · ' . $sc['reason'] : '') ?></span>
                    </div>
                <?php endforeach; ?>
                <div class="space-y-0.5">
                    <?php foreach ($day_entries as $entry):
                        $bk = $entry['booking'];
                        $slot_id = $entry['slot'];
                        $is_pending = $bk['status'] === 'PENDING';
                        $badge_cls = $is_pending ? 'bg-warning text-warning-content' : 'bg-success text-success-content';
                        $mid = 'cal-modal-' . $cal_modal_idx;
                        $cal_modal_idx++;
                    ?>
                        <div class="flex items-center gap-1 rounded px-1 py-0.5 cursor-pointer hover:opacity-80 transition-opacity <?= $is_pending ? 'bg-warning/20' : 'bg-success/20' ?>"
                             onclick="document.getElementById('<?= $mid ?>').showModal()"
                             title="<?= htmlspecialchars(trim(($bk['name_prefix'] ?? '') . ' ' . ($bk['first_name'] ?? '') . ' ' . ($bk['last_name'] ?? '')) . ' — ' . ($slot_labels[$slot_id] ?? $slot_id)) ?>">
                            <span class="w-4 h-4 rounded-full flex items-center justify-center text-[9px] font-bold shrink-0 <?= $badge_cls ?>"><?= htmlspecialchars($slot_id) ?></span>
                            <span class="text-[10px] font-medium truncate"><?php $_pfx = $bk['name_prefix'] ?? ''; echo htmlspecialchars(($_pfx ? $_pfx . ' ' : '') . ($bk['first_name'] ?? '') . ' ' . substr($bk['last_name'] ?? '', 0, 1) . '.'); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php
        }
        ?>
    </div>

<!-- Calendar Modals -->
<?php
$cal_modal_idx = 0;
$closure_info_map2 = $closure_info ?? [];
$slot_map2 = $slot_booking_map ?? [];
for ($day = 1; $day <= $days_in_month; $day++) {
    $current_date = sprintf("%04d-%02d-%02d", $year, $month, $day);
    $day_entries = $slot_map2[$current_date] ?? [];
    foreach ($day_entries as $entry):
        $bk = $entry['booking'];
        $mid = 'cal-modal-' . $cal_modal_idx;
        $cal_modal_idx++;
        $slots_for = $all_booking_slots[$bk['id']] ?? [];
        Flight::render('admin/booking_modal', ['b' => $bk, 'modal_id' => $mid, 'slots_for' => $slots_for, 'slot_labels' => $slot_labels, 'notes_for' => $booking_notes_map[$bk['id']] ?? []]);
    endforeach;
}
?>
</div>
