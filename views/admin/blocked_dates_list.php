<div id="blocked-dates-list">
    <?php if (empty($blocked_dates)): ?>
        <div class="text-center py-8 opacity-50">
            <p class="font-bold">No blocked dates or staff events yet.</p>
            <p class="text-sm">Add dates above to close the archives or note internal events.</p>
        </div>
    <?php else: ?>
        <table class="table table-zebra border">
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
                <?php foreach ($blocked_dates as $bd):
                    $is_staff = !empty($bd['staff_only']);
                    $day_name = date('l', strtotime($bd['blocked_date']));
                    $is_weekend = in_array(date('w', strtotime($bd['blocked_date'])), ['0', '6']);
                    $has_slot = !empty($bd['slot']);
                ?>
                    <tr>
                        <td>
                            <span class="font-bold"><?= date('F j, Y', strtotime($bd['blocked_date'])) ?></span>
                            <span class="text-xs opacity-50 ml-1"><?= $day_name ?></span>
                            <?php if ($is_weekend): ?>
                                <span class="badge badge-ghost badge-xs ml-1">Weekend</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($has_slot): ?>
                                <span class="badge badge-warning badge-sm"><?= htmlspecialchars($slot_labels[$bd['slot']] ?? $bd['slot']) ?></span>
                            <?php else: ?>
                                <span class="badge badge-neutral badge-sm">Entire Day</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($is_staff): ?>
                                <span class="badge badge-info badge-sm">Staff Event</span>
                            <?php else: ?>
                                <span class="badge badge-error badge-sm">Closed</span>
                            <?php endif; ?>
                        </td>
                        <td class="opacity-70">
                            <?= htmlspecialchars($bd['reason'] ?: '—') ?>
                            <?php if (!empty($bd['label'])): ?>
                                <span class="badge badge-outline badge-sm ml-1"><?= htmlspecialchars($bd['label']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="text-right">
                            <?php if (in_array(Auth::role(), ['super_admin', 'staff_admin'])): ?>
                            <button class="btn btn-xs btn-error btn-outline"
                                    hx-post="/admin/blocked-dates/delete/<?= (int)$bd['id'] ?>"
                                    hx-target="#blocked-dates-list"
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
    <?php endif; ?>
</div>
