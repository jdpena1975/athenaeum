<div class="flex flex-col md:flex-row gap-6">
    <aside class="w-full md:w-64">
        <?php include __DIR__ . '/../../includes/admin_menu.php'; ?>
    </aside>

    <div class="flex-1 space-y-6 min-w-0">
        <!-- One-Click Full Backup -->
        <div class="card bg-base-100 shadow-xl border border-base-200">
            <div class="card-body">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h2 class="card-title text-2xl">Full Archive Backup</h2>
                        <p class="text-sm opacity-70 mt-1">Download a consistent snapshot of the portal database, Archive Map inventory, and uploaded media.</p>
                    </div>
                    <form method="POST" action="/admin/database/backup-zip">
                        <?= Auth::csrfField() ?>
                        <button type="submit" class="btn btn-primary rounded-full px-6">Download Backup</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="card bg-base-100 shadow-xl border border-base-200">
            <div class="card-body">
                <h2 class="card-title text-2xl">Database Migration</h2>
                <p class="opacity-70">Current engine: <strong><?= htmlspecialchars(strtoupper($current_driver ?? 'UNKNOWN')) ?></strong></p>

                <?php if (!empty($message)): ?>
                    <div class="alert alert-success"><span><?= htmlspecialchars($message) ?></span></div>
                <?php endif; ?>
                <?php if (!empty($error)): ?>
                    <div class="alert alert-error"><span><?= htmlspecialchars($error) ?></span></div>
                <?php endif; ?>

                <div class="alert alert-warning text-sm">
                    <span>This tool is intended for one-way upgrade from SQLite to MySQL/MariaDB or PostgreSQL. A backup is created before migration starts.</span>
                </div>

                <form method="POST" action="/admin/database/migrate" class="space-y-4">
                    <?= Auth::csrfField() ?>

                    <div class="form-control">
                        <label class="label"><span class="label-text font-semibold">Target Engine</span></label>
                        <select name="driver" id="target-driver" class="select select-bordered" onchange="toggleTargetFields()">
                            <option value="mysql">MySQL / MariaDB</option>
                            <option value="pgsql">PostgreSQL</option>
                        </select>
                    </div>

                    <div class="grid md:grid-cols-2 gap-3">
                        <div class="form-control">
                            <label class="label"><span class="label-text">Host</span></label>
                            <input type="text" name="host" value="127.0.0.1" class="input input-bordered" required />
                        </div>
                        <div class="form-control">
                            <label class="label"><span class="label-text">Port</span></label>
                            <input type="number" name="port" id="target-port" value="3306" class="input input-bordered" required />
                        </div>
                        <div class="form-control">
                            <label class="label"><span class="label-text">Database</span></label>
                            <input type="text" name="database" class="input input-bordered" required />
                        </div>
                        <div class="form-control">
                            <label class="label"><span class="label-text">Username</span></label>
                            <input type="text" name="username" class="input input-bordered" required />
                        </div>
                        <div class="form-control md:col-span-2">
                            <label class="label"><span class="label-text">Password</span></label>
                            <input type="password" name="password" class="input input-bordered" />
                        </div>
                    </div>

                    <div class="form-control">
                        <label class="label"><span class="label-text">Type MIGRATE to confirm</span></label>
                        <input type="text" name="confirm_phrase" class="input input-bordered" required />
                    </div>

                    <button type="submit" class="btn btn-primary">Run Migration and Cut Over</button>
                </form>
            </div>
        </div>

        <?php if (is_array($latest_report ?? null)): ?>
            <?php
                $latest = $latest_report;
                $copiedRows = is_array($latest['copied'] ?? null) ? $latest['copied'] : [];
                $skippedRows = is_array($latest['skipped'] ?? null) ? $latest['skipped'] : [];
            ?>
            <div class="card bg-base-100 shadow-xl border border-base-200">
                <div class="card-body space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="card-title text-xl">Latest Migration Report</h3>
                        <span class="badge badge-outline"><?= htmlspecialchars((string)($latest['run_at'] ?? '')) ?></span>
                    </div>

                    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                        <div class="stat bg-base-200 rounded-xl py-3 px-4">
                            <div class="text-xs uppercase tracking-[0.12em] opacity-60">Source</div>
                            <div class="text-lg font-black"><?= htmlspecialchars(strtoupper((string)($latest['source_driver'] ?? 'sqlite'))) ?></div>
                        </div>
                        <div class="stat bg-base-200 rounded-xl py-3 px-4">
                            <div class="text-xs uppercase tracking-[0.12em] opacity-60">Target</div>
                            <div class="text-lg font-black"><?= htmlspecialchars(strtoupper((string)($latest['target_driver'] ?? ''))) ?></div>
                        </div>
                        <div class="stat bg-base-200 rounded-xl py-3 px-4">
                            <div class="text-xs uppercase tracking-[0.12em] opacity-60">Copied</div>
                            <div class="text-lg font-black"><?= (int)($latest['copied_count'] ?? count($copiedRows)) ?></div>
                        </div>
                        <div class="stat bg-base-200 rounded-xl py-3 px-4">
                            <div class="text-xs uppercase tracking-[0.12em] opacity-60">Skipped</div>
                            <div class="text-lg font-black"><?= (int)($latest['skipped_count'] ?? count($skippedRows)) ?></div>
                        </div>
                    </div>

                    <?php if (!empty($copiedRows)): ?>
                        <div>
                            <h4 class="font-semibold mb-2">Copied Tables</h4>
                            <div class="overflow-x-auto border border-base-200 rounded-xl">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Table</th>
                                            <th class="text-right">Rows Copied</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($copiedRows as $row): ?>
                                            <tr>
                                                <td><?= htmlspecialchars((string)($row['table'] ?? '')) ?></td>
                                                <td class="text-right"><?= (int)($row['rows'] ?? 0) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($skippedRows)): ?>
                        <div>
                            <h4 class="font-semibold mb-2">Skipped Tables</h4>
                            <div class="overflow-x-auto border border-base-200 rounded-xl">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Table</th>
                                            <th>Reason</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($skippedRows as $row): ?>
                                            <tr>
                                                <td><?= htmlspecialchars((string)($row['table'] ?? '')) ?></td>
                                                <td><?= htmlspecialchars((string)($row['reason'] ?? 'Skipped')) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($latest['backup_file']) || !empty($latest['config_backup'])): ?>
                        <div class="text-xs opacity-70 space-y-1">
                            <?php if (!empty($latest['backup_file'])): ?><div>SQLite backup: <?= htmlspecialchars((string)$latest['backup_file']) ?></div><?php endif; ?>
                            <?php if (!empty($latest['config_backup'])): ?><div>Config backup: <?= htmlspecialchars((string)$latest['config_backup']) ?></div><?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!empty($migration_reports) && is_array($migration_reports)): ?>
            <div class="card bg-base-100 shadow-xl border border-base-200">
                <div class="card-body space-y-3">
                    <h3 class="card-title text-xl">Recent Migration Runs</h3>
                    <div class="overflow-x-auto border border-base-200 rounded-xl">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Run At</th>
                                    <th>Source</th>
                                    <th>Target</th>
                                    <th class="text-right">Copied</th>
                                    <th class="text-right">Skipped</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($migration_reports as $report): ?>
                                    <tr>
                                        <td><?= htmlspecialchars((string)($report['run_at'] ?? '')) ?></td>
                                        <td><?= htmlspecialchars(strtoupper((string)($report['source_driver'] ?? ''))) ?></td>
                                        <td><?= htmlspecialchars(strtoupper((string)($report['target_driver'] ?? ''))) ?></td>
                                        <td class="text-right"><?= (int)($report['copied_count'] ?? 0) ?></td>
                                        <td class="text-right"><?= (int)($report['skipped_count'] ?? 0) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function toggleTargetFields() {
    const driver = document.getElementById('target-driver').value;
    const port = document.getElementById('target-port');
    port.value = driver === 'pgsql' ? '5432' : '3306';
}
</script>
