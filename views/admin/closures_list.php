<div id="closures-list">
    <?php if (empty($closures)): ?>
        <div class="text-center py-8 opacity-50">
            <p class="font-bold">No closures or staff events yet.</p>
            <p class="text-sm">Add dates above to close the archives or note internal events.</p>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto w-full">
        <table class="table table-zebra border min-w-[600px]">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Scope</th>
                    <th>Type</th>
                    <th>Reason</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($closures as $c):
                    $is_staff = !empty($c['staff_only']);
                    $day_name = date('l', strtotime($c['closure_date']));
                    $is_weekend = in_array(date('w', strtotime($c['closure_date'])), ['0', '6']);
                    $has_slot = !empty($c['slot']);
                ?>
                    <tr>
                        <td>
                            <span class="font-bold"><?= date('F j, Y', strtotime($c['closure_date'])) ?></span>
                            <span class="text-xs opacity-50 ml-1"><?= $day_name ?></span>
                            <?php if ($is_weekend): ?>
                                <span class="badge badge-ghost badge-xs ml-1">Weekend</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($has_slot): ?>
                                <span class="badge badge-warning badge-xs px-2 py-1 min-w-[70px] break-words text-xs font-medium text-center flex items-center justify-center">
                                    <?= htmlspecialchars($slot_labels[$c['slot']] ?? $c['slot']) ?>
                                </span>
                            <?php else: ?>
                                <span class="badge badge-neutral badge-xs px-2 py-1 min-w-[70px] break-words text-xs font-medium text-center flex items-center justify-center">Entire Day</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($is_staff): ?>
                                <span class="badge badge-info badge-xs px-2 py-1 min-w-[70px] break-words text-xs font-medium text-center flex items-center justify-center">Staff Event</span>
                            <?php else: ?>
                                <span class="badge badge-error badge-xs px-2 py-1 min-w-[70px] break-words text-xs font-medium text-center flex items-center justify-center">Closed</span>
                            <?php endif; ?>
                        </td>
                        <td class="opacity-70">
                            <?= htmlspecialchars($c['reason'] ?: '—') ?>
                            <?php if (!empty($c['label'])): ?>
                                <span class="badge badge-outline badge-sm ml-1"><?= htmlspecialchars($c['label']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="text-right">
                            <?php if (in_array(Auth::role(), ['super_admin', 'staff_admin'])): ?>
                            <button class="btn btn-xs btn-error btn-outline"
                                    hx-post="/admin/closures/delete/<?= (int)$c['id'] ?>"
                                    hx-target="#closures-list"
                                    hx-swap="outerHTML"
                                    hx-vals='{"csrf_token":"<?= htmlspecialchars(Auth::csrfToken()) ?>"}'
                                    hx-confirm="Remove this entry?">
                                Remove
                            </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>
</div>
