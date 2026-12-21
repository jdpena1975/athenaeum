<div class="flex flex-col md:flex-row gap-6">
    <aside class="w-full md:w-64">
        <?php include __DIR__ . '/../../includes/admin_menu.php'; ?>
    </aside>

    <div class="flex-1 space-y-6 min-w-0">
        <div class="card bg-base-100 shadow-xl border border-base-200">
            <div class="card-body">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="card-title text-2xl">Activity Log</h2>
                    <span class="badge badge-ghost badge-lg"><?= number_format($total) ?> entries</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="table table-zebra border text-sm">
                        <thead>
                            <tr>
                                <th class="whitespace-nowrap">Date / Time</th>
                                <th>Actor</th>
                                <th>Action</th>
                                <th>Target</th>
                                <th>Detail</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($entries)): ?>
                                <tr><td colspan="5" class="text-center opacity-50 py-10">No activity recorded yet.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($entries as $e):
                                $action_labels = [
                                    'booking_approved'     => ['badge-success', 'Approved'],
                                    'booking_denied'       => ['badge-error',   'Denied'],
                                    'booking_suggested'    => ['badge-info',    'Suggested Dates'],
                                    'booking_note_added'   => ['badge-ghost',   'Note Added'],
                                    'staff_created'        => ['badge-primary', 'Staff Created'],
                                    'staff_updated'        => ['badge-primary', 'Staff Updated'],
                                    'staff_deactivated'    => ['badge-warning', 'Staff Deactivated'],
                                    'staff_reactivated'    => ['badge-success', 'Staff Reactivated'],
                                    'staff_password_reset' => ['badge-warning', 'Password Reset'],
                                    'settings_saved'       => ['badge-ghost',   'Settings Saved'],
                                    'blocked_date_added'   => ['badge-ghost',   'Date Blocked'],
                                    'blocked_date_removed' => ['badge-ghost',   'Block Removed'],
                                    'blocked_range_added'  => ['badge-ghost',   'Range Blocked'],
                                ];
                                [$badge, $label] = $action_labels[$e['action']] ?? ['badge-ghost', htmlspecialchars($e['action'])];
                            ?>
                                <tr>
                                    <td class="whitespace-nowrap text-xs opacity-60"><?= date('M j, Y', strtotime($e['created_at'])) ?><br><?= date('g:i A', strtotime($e['created_at'])) ?></td>
                                    <td class="font-medium"><?= htmlspecialchars($e['actor_name'] ?? 'System') ?></td>
                                    <td><span class="badge <?= $badge ?> badge-sm"><?= $label ?></span></td>
                                    <td class="text-xs opacity-70">
                                        <?php if ($e['target_type'] && $e['target_id']): ?>
                                            <?= htmlspecialchars($e['target_type']) ?>
                                            <span class="font-mono">#<?= htmlspecialchars(substr($e['target_id'], 0, 8)) ?></span>
                                        <?php elseif ($e['target_type']): ?>
                                            <?= htmlspecialchars($e['target_type']) ?>
                                        <?php else: ?>
                                            —
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-xs opacity-70 max-w-xs truncate" title="<?= htmlspecialchars($e['detail'] ?? '') ?>"><?= htmlspecialchars($e['detail'] ?? '') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if (($total_pages ?? 1) > 1): ?>
                <div class="flex justify-between items-center mt-4">
                    <span class="text-xs opacity-50">Page <?= $page ?> of <?= $total_pages ?></span>
                    <div class="join">
                        <?php if ($page > 1): ?>
                            <a href="/admin/audit-log?page=<?= $page - 1 ?>" class="join-item btn btn-sm">‹ Prev</a>
                        <?php endif; ?>
                        <?php for ($p = max(1, $page - 3); $p <= min($total_pages, $page + 3); $p++): ?>
                            <a href="/admin/audit-log?page=<?= $p ?>" class="join-item btn btn-sm <?= $p === $page ? 'btn-active' : '' ?>"><?= $p ?></a>
                        <?php endfor; ?>
                        <?php if ($page < $total_pages): ?>
                            <a href="/admin/audit-log?page=<?= $page + 1 ?>" class="join-item btn btn-sm">Next ›</a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>

            </div>
        </div>
    </div>
</div>
