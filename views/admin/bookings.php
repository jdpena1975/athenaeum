<div class="flex flex-col md:flex-row gap-6">
    <aside class="w-full md:w-64">
        <?php include __DIR__ . '/../../includes/admin_menu.php'; ?>
    </aside>

    <div class="flex-1 space-y-6 min-w-0">
        <div class="card bg-base-100 shadow-xl border border-base-200">
            <div class="card-body">
                <div class="flex flex-wrap items-center justify-between gap-4 mb-4">
                    <h2 class="card-title text-2xl">Research Requests</h2>
                    <div class="flex items-center gap-2">
                        <?php if (in_array(Auth::role(), ['super_admin','staff_admin'])): ?>
                        <a href="/admin/bookings/export?filter=<?= urlencode($filter) ?>&q=<?= urlencode($search ?? '') ?>" class="btn btn-outline btn-sm">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
                            CSV
                        </a>
                        <a href="/admin/bookings/create" class="btn btn-primary btn-sm">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                            New Request
                        </a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Filter Tabs -->
                <div class="tabs tabs-boxed mb-4 bg-base-200">
                    <?php foreach (['PENDING', 'APPROVED', 'DENIED', 'SUGGESTED', 'CANCELLED', 'ALL'] as $f): ?>
                        <a href="/admin/bookings?filter=<?= $f ?><?= !empty($search) ? '&q=' . urlencode($search) : '' ?>" class="tab <?= ($filter ?? 'PENDING') === $f ? 'tab-active' : '' ?>"><?= $f ?></a>
                    <?php endforeach; ?>
                </div>

                <!-- Search -->
                <form method="get" action="/admin/bookings" class="join mb-6">
                    <input type="hidden" name="filter" value="<?= htmlspecialchars($filter) ?>" />
                    <input type="text" name="q" value="<?= htmlspecialchars($search ?? '') ?>" placeholder="Search name, email, ID…" class="input input-bordered input-sm join-item w-64" />
                    <button type="submit" class="btn btn-sm btn-primary join-item">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                    </button>
                    <?php if (!empty($search)): ?>
                        <a href="/admin/bookings?filter=<?= htmlspecialchars($filter) ?>" class="btn btn-sm btn-ghost join-item">Clear</a>
                    <?php endif; ?>
                </form>

                <?php if (in_array(Auth::role(), ['super_admin','staff_admin'])): ?>
                <form id="bulk-form" method="POST" action="/admin/bookings/bulk-action">
                    <?= Auth::csrfField() ?>
                <?php endif; ?>

                <div class="overflow-x-auto">
                    <table class="table table-zebra border">
                        <thead>
                            <tr>
                                <?php if (in_array(Auth::role(), ['super_admin','staff_admin'])): ?>
                                <th class="w-px"><input type="checkbox" class="checkbox checkbox-xs" id="bulk-select-all" onchange="toggleAll(this)" /></th>
                                <?php endif; ?>
                                <th>Date Submitted</th>
                                <th>Patron</th>
                                <th>Visit Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($bookings)): ?>
                                <tr><td colspan="4" class="text-center opacity-50 py-10">No requests found.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($bookings as $i => $b): 
                                $badge = ['PENDING'=>'badge-warning text-white','APPROVED'=>'badge-success text-white','DENIED'=>'badge-error','SUGGESTED'=>'badge-info','CANCELLED'=>'badge-ghost opacity-50'][$b['status']] ?? 'badge-ghost';
                                $slots_for = $booking_slots[$b['id']] ?? [];
                                $visit_date = !empty($slots_for) ? date('M j, Y', strtotime($slots_for[0]['booking_date'])) : '—';
                                $unique_slot_ids = array_unique(array_column($slots_for, 'slot'));
                                $visit_slot_labels = array_values(array_filter(array_map(fn($sid) => $slot_labels[$sid] ?? null, $unique_slot_ids)));
                                $note_count = count($booking_notes_map[$b['id']] ?? []);
                            ?>
                                <tr class="cursor-pointer hover" onclick="document.getElementById('modal-<?= $i ?>').showModal()">
                                    <?php if (in_array(Auth::role(), ['super_admin','staff_admin'])): ?>
                                    <td onclick="event.stopPropagation()" class="w-px">
                                        <input type="checkbox" class="checkbox checkbox-xs" name="ids[]" value="<?= htmlspecialchars($b['id']) ?>" onchange="updateBulkBar()" />
                                    </td>
                                    <?php endif; ?>
                                    <td class="text-xs opacity-70"><?= date('M j, Y H:i', strtotime($b['created_at'])) ?></td>
                                    <td>
                                        <div class="font-bold"><?= htmlspecialchars(trim(($b['name_prefix'] ?? '') . ' ' . ($b['first_name'] ?? '') . ' ' . ($b['last_name'] ?? ''))) ?></div>
                                        <div class="text-xs opacity-50"><?= htmlspecialchars($b['affiliation'] ?? '') ?></div>
                                    </td>
                                    <td class="font-medium">
                                        <?= $visit_date ?>
                                        <?php foreach ($visit_slot_labels as $vsl): ?>
                                            <div class="text-xs opacity-60"><?= htmlspecialchars($vsl) ?></div>
                                        <?php endforeach; ?>
                                    </td>
                                    <td id="status-<?= htmlspecialchars($b['id']) ?>">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span class="badge <?= $badge ?> font-bold"><?= htmlspecialchars($b['status']) ?></span>
                                            <?php if ($note_count > 0): ?>
                                            <span class="badge badge-ghost badge-sm gap-1" title="<?= $note_count ?> note(s)">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-3 3-3-3z" /></svg>
                                                <?= $note_count ?>
                                            </span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if (($total_pages ?? 1) > 1): ?>
                <div class="flex justify-between items-center mt-4">
                    <span class="text-xs opacity-50">Showing <?= count($bookings) ?> of <?= $total_count ?> results</span>
                    <div class="join">
                        <?php for ($p = 1; $p <= $total_pages; $p++): ?>
                            <a href="/admin/bookings?filter=<?= urlencode($filter) ?>&q=<?= urlencode($search ?? '') ?>&page=<?= $p ?>"
                               class="join-item btn btn-xs <?= $p === ($page ?? 1) ? 'btn-active' : '' ?>"><?= $p ?></a>
                        <?php endfor; ?>
                    </div>
                </div>
                <?php endif; ?>

                <?php if (in_array(Auth::role(), ['super_admin','staff_admin'])): ?>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if (in_array(Auth::role(), ['super_admin','staff_admin'])): ?>
<!-- Floating bulk action bar -->
<div id="bulk-bar" class="hidden fixed bottom-6 left-1/2 -translate-x-1/2 z-50">
    <div class="card bg-base-100 shadow-2xl border border-base-300">
        <div class="card-body py-3 px-6 flex flex-row items-center gap-4">
            <span class="font-bold text-sm"><span id="bulk-count">0</span> selected</span>
            <button form="bulk-form" type="submit" name="action" value="approve" class="btn btn-success btn-sm">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                Approve Selected
            </button>
            <button form="bulk-form" type="submit" name="action" value="deny" class="btn btn-error btn-sm">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                Deny Selected
            </button>
            <button type="button" onclick="clearBulk()" class="btn btn-ghost btn-sm">Clear</button>
        </div>
    </div>
</div>
<script>
function updateBulkBar() {
    const checked = document.querySelectorAll('[name="ids[]"]');
    const selected = Array.from(checked).filter(c => c.checked);
    document.getElementById('bulk-count').textContent = selected.length;
    document.getElementById('bulk-bar').classList.toggle('hidden', selected.length === 0);
    const all = document.getElementById('bulk-select-all');
    if (all) all.checked = selected.length > 0 && selected.length === checked.length;
}
function toggleAll(source) {
    document.querySelectorAll('[name="ids[]"]').forEach(cb => cb.checked = source.checked);
    updateBulkBar();
}
function clearBulk() {
    document.querySelectorAll('[name="ids[]"]').forEach(cb => cb.checked = false);
    const all = document.getElementById('bulk-select-all');
    if (all) all.checked = false;
    updateBulkBar();
}
</script>
<?php endif;?>

<!-- Detail Modals -->
<?php foreach ($bookings as $i => $b): 
    $slots_for = $booking_slots[$b['id']] ?? [];
    $modal_id = 'modal-' . $i;
    Flight::render('admin/booking_modal', ['b' => $b, 'modal_id' => $modal_id, 'slots_for' => $slots_for, 'slot_labels' => $slot_labels, 'notes_for' => $booking_notes_map[$b['id']] ?? []]);
endforeach; ?>
