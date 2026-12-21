<div class="flex flex-col md:flex-row gap-6">
    <aside class="w-full md:w-64">
        <?php include __DIR__ . '/../../includes/admin_menu.php'; ?>
    </aside>

    <div class="flex-1 space-y-6 min-w-0">
        <?php $error = $_GET['error'] ?? ''; $success = $_GET['success'] ?? ''; ?>
        <?php if ($error): ?>
            <div class="alert alert-error text-sm"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success text-sm"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>


        <!-- Add Staff Modal Trigger and Modal -->
        <dialog id="add-staff-modal" class="modal">
            <div class="modal-box max-w-2xl">
                <h3 class="font-bold text-lg mb-4 flex items-center gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" /></svg>
                    Add Staff Account
                </h3>
                <form method="post" action="/admin/staff/create">
                    <?= Auth::csrfField() ?>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
                        <div class="form-control">
                            <label class="label"><span class="label-text text-xs font-bold">First Name</span></label>
                            <input type="text" name="first_name" class="input input-bordered input-sm" required />
                        </div>
                        <div class="form-control">
                            <label class="label"><span class="label-text text-xs font-bold">Last Name</span></label>
                            <input type="text" name="last_name" class="input input-bordered input-sm" required />
                        </div>
                        <div class="form-control">
                            <label class="label"><span class="label-text text-xs font-bold">Email</span></label>
                            <input type="email" name="email" class="input input-bordered input-sm" required />
                        </div>
                        <div class="form-control">
                            <label class="label"><span class="label-text text-xs font-bold">Password</span></label>
                            <input type="password" name="password" minlength="6" class="input input-bordered input-sm" required />
                        </div>
                        <div class="form-control">
                            <label class="label"><span class="label-text text-xs font-bold">Role</span></label>
                            <select name="role" class="select select-bordered select-sm" required>
                                <option value="staff_view" selected>View-Only Staff</option>
                                <option value="staff_admin">Admin Staff</option>
                                <option value="super_admin">Super Admin</option>
                            </select>
                        </div>
                        <div class="form-control">
                            <label class="label"><span class="label-text text-xs font-bold">Phone</span></label>
                            <input type="tel" name="phone" class="input input-bordered input-sm" />
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 mt-2">
                        <button type="button" class="btn btn-ghost btn-sm" onclick="document.getElementById('add-staff-modal').close()">Cancel</button>
                        <button type="submit" class="btn btn-primary btn-sm">Create Staff Account</button>
                    </div>
                </form>
            </div>
            <form method="dialog" class="modal-backdrop">
                <button>close</button>
            </form>
        </dialog>

        <!-- Staff List -->
        <div class="card bg-base-100 shadow-xl border border-base-200">
            <div class="card-body">
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6">
                    <div class="flex items-center gap-4">
                        <h2 class="card-title text-2xl">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-7 w-7 text-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" /></svg>
                            Staff Accounts
                            <span class="badge badge-ghost badge-sm"><?= count($staff) ?></span>
                        </h2>
                        <button class="btn btn-primary btn-sm" onclick="document.getElementById('add-staff-modal').showModal()">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" /></svg>
                            Add Staff Account
                        </button>
                    </div>
                    <form method="get" action="/admin/staff" class="join">
                        <?php if (($show ?? 'active') === 'deactivated'): ?>
                            <input type="hidden" name="show" value="deactivated" />
                        <?php endif; ?>
                        <input type="text" name="q" value="<?= htmlspecialchars($search ?? '') ?>" placeholder="Search name, email…" class="input input-bordered input-sm join-item w-52" />
                        <button type="submit" class="btn btn-sm btn-primary join-item">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                        </button>
                        <?php if (!empty($search)): ?>
                            <a href="/admin/staff<?= ($show ?? 'active') === 'deactivated' ? '?show=deactivated' : '' ?>" class="btn btn-sm btn-ghost join-item">Clear</a>
                        <?php endif; ?>
                    </form>
                </div>

                <!-- Active / Deactivated Tabs -->
                <div class="tabs tabs-boxed mb-4 bg-base-200">
                    <a href="/admin/staff" class="tab <?= ($show ?? 'active') === 'active' ? 'tab-active' : '' ?>">Active</a>
                    <a href="/admin/staff?show=deactivated" class="tab <?= ($show ?? 'active') === 'deactivated' ? 'tab-active' : '' ?>">Deactivated</a>
                </div>

                <div class="overflow-x-auto">
                    <table class="table table-zebra border">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Phone</th>
                                <th>Joined</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($staff)): ?>
                                <tr><td colspan="6" class="text-center opacity-50 py-10">No staff accounts found.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($staff as $s): ?>
                                <tr class="hover">
                                    <td>
                                        <div class="font-bold"><?= htmlspecialchars(($s['first_name'] ?? '') . ' ' . ($s['last_name'] ?? '')) ?></div>
                                    </td>
                                    <td class="text-sm"><?= htmlspecialchars($s['email']) ?></td>
                                    <td>
                                        <?php if ($s['role'] === 'super_admin'): ?>
                                            <span class="badge badge-accent badge-sm font-bold">Super Admin</span>
                                        <?php elseif ($s['role'] === 'staff_admin'): ?>
                                            <span class="badge badge-primary badge-sm font-bold">Admin</span>
                                        <?php else: ?>
                                            <span class="badge badge-ghost badge-sm font-bold">View Only</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-sm"><?= htmlspecialchars(($s['phone'] ?? '') ?: '—') ?></td>
                                    <td class="text-xs opacity-60"><?= date('M j, Y', strtotime($s['created_at'])) ?></td>
                                    <td>
                                        <a href="/admin/staff/<?= htmlspecialchars($s['id']) ?>" class="btn btn-xs btn-outline btn-primary">View</a>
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
