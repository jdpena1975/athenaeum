<div class="flex flex-col md:flex-row gap-6">
    <aside class="w-full md:w-64">
        <?php include __DIR__ . '/../../includes/admin_menu.php'; ?>
    </aside>

    <div class="flex-1 space-y-6 min-w-0">
        <div class="card bg-base-100 shadow-xl border border-base-200">
            <div class="card-body">
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6">
                    <h2 class="card-title text-2xl">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-7 w-7 text-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                        Researcher Accounts
                        <span class="badge badge-ghost badge-sm"><?= count($researchers) ?></span>
                    </h2>

                    <!-- Search -->
                    <form method="get" action="/admin/researchers" class="join">
                        <?php if (($show ?? 'active') === 'deactivated'): ?>
                            <input type="hidden" name="show" value="deactivated" />
                        <?php endif; ?>
                        <input type="text" name="q" value="<?= htmlspecialchars($search ?? '') ?>" placeholder="Search name, email, affiliation…" class="input input-bordered input-sm join-item w-64" />
                        <button type="submit" class="btn btn-sm btn-primary join-item">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                        </button>
                        <?php if (!empty($search)): ?>
                            <a href="/admin/researchers<?= ($show ?? 'active') === 'deactivated' ? '?show=deactivated' : '' ?>" class="btn btn-sm btn-ghost join-item">Clear</a>
                        <?php endif; ?>
                    </form>
                </div>

                <!-- Active / Deactivated Tabs -->
                <div class="tabs tabs-boxed mb-4 bg-base-200">
                    <a href="/admin/researchers" class="tab <?= ($show ?? 'active') === 'active' ? 'tab-active' : '' ?>">Active</a>
                    <a href="/admin/researchers?show=deactivated" class="tab <?= ($show ?? 'active') === 'deactivated' ? 'tab-active' : '' ?>">Deactivated</a>
                </div>

                <div class="overflow-x-auto">
                    <table class="table table-zebra border">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Affiliation</th>
                                <th>Phone</th>
                                <th>Bookings</th>
                                <th>Joined</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($researchers)): ?>
                                <tr><td colspan="7" class="text-center opacity-50 py-10">No researcher accounts found.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($researchers as $r): ?>
                                <tr class="hover">
                                    <td>
                                        <div class="font-bold"><?= htmlspecialchars(trim(($r['name_prefix'] ?? '') . ' ' . ($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? ''))) ?></div>
                                    </td>
                                    <td class="text-sm"><?= htmlspecialchars($r['email']) ?></td>
                                    <td class="text-sm"><?= htmlspecialchars($r['affiliation'] ?? '—') ?></td>
                                    <td class="text-sm"><?= htmlspecialchars(($r['phone'] ?? '') ?: '—') ?></td>
                                    <td>
                                        <?php if ($r['booking_count'] > 0): ?>
                                            <span class="badge badge-primary badge-sm"><?= $r['booking_count'] ?></span>
                                        <?php else: ?>
                                            <span class="badge badge-ghost badge-sm">0</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-xs opacity-60"><?= date('M j, Y', strtotime($r['created_at'])) ?></td>
                                    <td>
                                        <a href="/admin/researchers/<?= htmlspecialchars($r['id']) ?>" class="btn btn-xs btn-outline btn-primary">View</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
