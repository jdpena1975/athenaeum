<div class="flex flex-col md:flex-row gap-6">
    <aside class="w-full md:w-64">
        <?php include __DIR__ . '/../../includes/admin_menu.php'; ?>
    </aside>

    <div class="flex-1 space-y-6 min-w-0">
        <div class="card bg-base-100 shadow-xl border border-base-200">
            <div class="card-body">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                    <h2 class="card-title text-2xl">System Health</h2>
                    <span class="badge badge-ghost badge-lg">
                        Refreshed: <span id="refresh-time" class="font-mono ml-1"><?php echo htmlspecialchars($health['system']['timestamp'] ?? 'N/A'); ?></span>
                    </span>
                </div>

                <h3 class="font-bold text-lg mb-3">System Information</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-2">
                    <div>
                        <div class="text-sm opacity-60">PHP Version</div>
                        <div class="font-mono text-base"><?php echo htmlspecialchars($health['system']['php_version'] ?? 'N/A'); ?></div>
                    </div>
                    <div>
                        <div class="text-sm opacity-60">SQLite Version</div>
                        <div class="font-mono text-base"><?php echo htmlspecialchars($health['system']['sqlite_version'] ?? 'N/A'); ?></div>
                    </div>
                    <div>
                        <div class="text-sm opacity-60">Current User</div>
                        <div class="font-mono text-sm"><?php echo htmlspecialchars($health['system']['current_user'] ?? 'N/A'); ?></div>
                    </div>
                    <div>
                        <div class="text-sm opacity-60">Current Role</div>
                        <div><span class="badge badge-primary"><?php echo htmlspecialchars($health['system']['current_role'] ?? 'N/A'); ?></span></div>
                    </div>
                    <div>
                        <div class="text-sm opacity-60">Timezone</div>
                        <div class="font-mono text-sm"><?php echo htmlspecialchars($health['system']['server_time_offset'] ?? 'N/A'); ?></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card bg-base-100 shadow-xl border border-base-200">
            <div class="card-body">
                <h3 class="font-bold text-lg mb-4">Database Status</h3>
                <div class="flex flex-wrap items-center gap-3 mb-4">
                    <span class="badge <?php echo (($health['database']['status'] ?? '') === 'OK' ? 'badge-success' : 'badge-error'); ?> badge-lg"><?php echo htmlspecialchars($health['database']['status'] ?? 'UNKNOWN'); ?></span>
                    <span class="text-sm opacity-70"><?php echo htmlspecialchars($health['database']['message'] ?? ''); ?></span>
                </div>

                <div class="overflow-x-auto">
                    <table class="table table-zebra border text-sm">
                        <thead>
                            <tr>
                                <th>Table</th>
                                <th>Description</th>
                                <th>Status</th>
                                <th class="text-right">Rows</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($health['tables'] ?? [] as $table => $info): ?>
                            <tr>
                                <td class="font-mono"><?php echo htmlspecialchars($table); ?></td>
                                <td><?php echo htmlspecialchars($info['description'] ?? ''); ?></td>
                                <td><span class="badge <?php echo (($info['status'] ?? '') === 'OK' ? 'badge-success' : 'badge-error'); ?> badge-sm"><?php echo htmlspecialchars($info['status'] ?? 'UNKNOWN'); ?></span></td>
                                <td class="text-right"><?php echo number_format((int)($info['rows'] ?? 0)); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card bg-base-100 shadow-xl border border-base-200">
            <div class="card-body">
                <h3 class="font-bold text-lg mb-4">Booking Status Distribution</h3>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                    <?php
                    $statuses = ['PENDING' => 'info', 'APPROVED' => 'success', 'DENIED' => 'error', 'SUGGESTED' => 'warning', 'CANCELLED' => 'error', 'NO_SHOW' => 'error', 'HISTORICAL' => 'ghost', 'RESCHEDULE_REQUESTED' => 'info'];
                    foreach ($health['booking_status_counts'] ?? [] as $status => $count):
                        if (isset($statuses[$status])):
                    ?>
                    <div class="stat bg-base-200 rounded-xl p-4">
                        <div class="stat-title text-xs"><?php echo htmlspecialchars($status); ?></div>
                        <div class="stat-value text-2xl"><?php echo number_format((int)$count); ?></div>
                    </div>
                    <?php endif; endforeach; ?>
                </div>
            </div>
        </div>

        <div class="card bg-base-100 shadow-xl border border-base-200">
            <div class="card-body">
                <h3 class="font-bold text-lg mb-4">Notification System</h3>
                <?php if (isset($health['notifications']['status'])): ?>
                    <div class="mb-4">
                        <span class="badge <?php echo (($health['notifications']['status'] ?? '') === 'OK' ? 'badge-success' : 'badge-error'); ?> badge-lg"><?php echo htmlspecialchars($health['notifications']['status']); ?></span>
                    </div>

                    <?php if (($health['notifications']['status'] ?? '') === 'OK'): ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                        <div>
                            <div class="opacity-60">Email Method</div>
                            <div class="font-mono"><?php echo htmlspecialchars($health['notifications']['email_method'] ?? 'N/A'); ?></div>
                        </div>
                        <div>
                            <div class="opacity-60">From Address</div>
                            <div class="font-mono"><?php echo htmlspecialchars($health['notifications']['email_from'] ?? 'N/A'); ?></div>
                        </div>
                        <div>
                            <div class="opacity-60">Sent (24h)</div>
                            <div class="font-bold text-success"><?php echo number_format((int)($health['notifications']['recent_sent'] ?? 0)); ?></div>
                        </div>
                        <div>
                            <div class="opacity-60">Failed (24h)</div>
                            <div class="font-bold <?php echo (((int)($health['notifications']['recent_failed'] ?? 0)) > 0 ? 'text-error' : 'text-success'); ?>"><?php echo number_format((int)($health['notifications']['recent_failed'] ?? 0)); ?></div>
                        </div>
                    </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="card bg-base-100 shadow-xl border border-base-200">
            <div class="card-body">
                <h3 class="font-bold text-lg mb-4">Audit Log</h3>
                <?php if (!isset($health['audit_log']['error'])): ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="stat bg-base-200 rounded-xl p-4">
                            <div class="stat-title">Total Records</div>
                            <div class="stat-value text-3xl"><?php echo number_format((int)($health['audit_log']['total_records'] ?? 0)); ?></div>
                        </div>
                        <div class="stat bg-base-200 rounded-xl p-4">
                            <div class="stat-title">Last 24 Hours</div>
                            <div class="stat-value text-3xl"><?php echo number_format((int)($health['audit_log']['last_24_hours'] ?? 0)); ?></div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="alert alert-error"><span><?php echo htmlspecialchars($health['audit_log']['error']); ?></span></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="alert alert-info text-sm">
            <span class="font-mono">Tip: Reload this page to refresh system health status.</span>
        </div>
    </div>
</div>
