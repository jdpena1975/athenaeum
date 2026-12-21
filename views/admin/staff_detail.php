<?php
$s = $staff_member;
$is_deactivated = !empty($s['deactivated_at']);
$error = $_GET['error'] ?? '';
$success = $_GET['success'] ?? '';
$role_label = match($s['role']) { 'super_admin' => 'Super Admin', 'staff_admin' => 'Admin Staff', default => 'View-Only Staff' };
$is_self = ($s['id'] === ($_SESSION['user_id'] ?? ''));
?>
<div class="flex flex-col md:flex-row gap-6">
    <aside class="w-full md:w-64">
        <ul class="menu bg-base-100 w-full rounded-box border border-base-200">
            <li class="menu-title">Admin menu</li>
            <li><a href="/admin">Dashboard</a></li>
            <li><a href="/admin/calendar">Calendar</a></li>
            <li><a href="/admin/bookings">Requests</a></li>
            <li><a href="/admin/researchers">Researchers</a></li>
            <li><a href="/admin/staff" class="active">Staff</a></li>
            <li><a href="/admin/closures">Closures</a></li>
            <li><a href="/admin/archive-map">Archive Map Manager</a></li>
            <li><a href="/admin/settings-general">Site Settings</a></li>
            <li><a href="/admin/system-health">System Health</a></li>
        </ul>
    </aside>

    <div class="flex-1 space-y-6">
        <!-- Breadcrumb -->
        <div class="text-sm breadcrumbs">
            <ul>
                <li><a href="/admin/staff">Staff</a></li>
                <li><?= htmlspecialchars(($s['first_name'] ?? '') . ' ' . ($s['last_name'] ?? '')) ?></li>
            </ul>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error text-sm"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success text-sm"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <?php if ($is_deactivated): ?>
            <div class="alert alert-warning">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z" /></svg>
                <div>
                    <p class="font-bold">Account Deactivated</p>
                    <p class="text-sm">Deactivated on <?= date('F j, Y', strtotime($s['deactivated_at'])) ?>. This staff member cannot log in.</p>
                </div>
                <form method="post" action="/admin/staff/<?= htmlspecialchars($s['id']) ?>/reactivate">
                    <?= Auth::csrfField() ?>
                    <button type="submit" class="btn btn-sm btn-success">Reactivate</button>
                </form>
            </div>
        <?php endif; ?>

        <!-- Profile Card -->
        <div class="card bg-base-100 shadow-xl border border-base-200">
            <div class="card-body">
                <div class="flex items-start justify-between mb-4">
                    <h2 class="card-title text-2xl">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-7 w-7 text-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                        Edit Staff Member
                    </h2>
                    <?php if ($s['role'] === 'super_admin'): ?>
                        <span class="badge badge-accent font-bold">Super Admin</span>
                    <?php elseif ($s['role'] === 'staff_admin'): ?>
                        <span class="badge badge-primary font-bold">Admin</span>
                    <?php else: ?>
                        <span class="badge badge-ghost font-bold">View Only</span>
                    <?php endif; ?>
                </div>

                <form method="post" action="/admin/staff/<?= htmlspecialchars($s['id']) ?>/update">
                    <?= Auth::csrfField() ?>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
                        <div class="form-control">
                            <label class="label"><span class="label-text font-bold">First Name</span></label>
                            <input type="text" name="first_name" value="<?= htmlspecialchars($s['first_name'] ?? '') ?>" class="input input-bordered" required />
                        </div>
                        <div class="form-control">
                            <label class="label"><span class="label-text font-bold">Last Name</span></label>
                            <input type="text" name="last_name" value="<?= htmlspecialchars($s['last_name'] ?? '') ?>" class="input input-bordered" required />
                        </div>
                        <div class="form-control">
                            <label class="label"><span class="label-text font-bold">Email</span></label>
                            <input type="email" name="email" value="<?= htmlspecialchars($s['email']) ?>" class="input input-bordered" required />
                        </div>
                        <div class="form-control">
                            <label class="label"><span class="label-text font-bold">Phone</span></label>
                            <input type="tel" name="phone" value="<?= htmlspecialchars($s['phone'] ?? '') ?>" class="input input-bordered" />
                        </div>
                        <div class="form-control">
                            <label class="label"><span class="label-text font-bold">Role</span></label>
                            <select name="role" class="select select-bordered" <?= $is_self ? 'disabled' : '' ?>>
                                <option value="super_admin" <?= $s['role'] === 'super_admin' ? 'selected' : '' ?>>Super Admin</option>
                                <option value="staff_admin" <?= $s['role'] === 'staff_admin' ? 'selected' : '' ?>>Admin Staff</option>
                                <option value="staff_view" <?= $s['role'] === 'staff_view' ? 'selected' : '' ?>>View-Only Staff</option>
                            </select>
                            <?php if ($is_self): ?>
                                <input type="hidden" name="role" value="<?= htmlspecialchars($s['role']) ?>" />
                                <label class="label"><span class="label-text-alt opacity-50">You cannot change your own role.</span></label>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 mb-4">
                        <p class="text-xs opacity-50">Account created <?= date('F j, Y \a\t g:i A', strtotime($s['created_at'])) ?></p>
                    </div>

                    <button type="submit" class="btn btn-primary btn-sm">Save Changes</button>
                </form>
            </div>
        </div>

        <!-- Password Reset -->
        <div class="card bg-base-100 shadow-xl border border-base-200">
            <div class="card-body">
                <h3 class="card-title text-lg">Reset Password</h3>
                <form method="post" action="/admin/staff/<?= htmlspecialchars($s['id']) ?>/reset-password" class="flex items-end gap-3">
                    <?= Auth::csrfField() ?>
                    <div class="form-control flex-1">
                        <label class="label"><span class="label-text text-sm">New Password (min 6 characters)</span></label>
                        <input type="password" name="new_password" minlength="6" class="input input-bordered input-sm" required />
                    </div>
                    <button type="submit" class="btn btn-warning btn-sm" onclick="return confirm('Reset this staff member\'s password?')">Reset Password</button>
                </form>
            </div>
        </div>

        <!-- Account Management -->
        <div class="card bg-base-100 shadow-xl border <?= $is_deactivated ? 'border-success/30' : 'border-warning/30' ?>">
            <div class="card-body">
                <?php if ($is_deactivated): ?>
                    <h3 class="card-title text-lg text-success">Reactivate Account</h3>
                    <p class="text-sm opacity-60 mb-3">This account is deactivated. The staff member cannot log in. Reactivate to restore access.</p>
                    <form method="post" action="/admin/staff/<?= htmlspecialchars($s['id']) ?>/reactivate">
                        <?= Auth::csrfField() ?>
                        <button type="submit" class="btn btn-success btn-sm"
                                onclick="return confirm('Reactivate this staff account?')">
                            Reactivate Account
                        </button>
                    </form>
                <?php else: ?>
                    <h3 class="card-title text-lg text-warning">Deactivate Account</h3>
                    <?php if ($is_self): ?>
                        <p class="text-sm opacity-60">You cannot deactivate your own account.</p>
                    <?php else: ?>
                        <p class="text-sm opacity-60 mb-3">Deactivating prevents this staff member from logging in. You can reactivate later.</p>
                        <form method="post" action="/admin/staff/<?= htmlspecialchars($s['id']) ?>/delete">
                            <?= Auth::csrfField() ?>
                            <button type="submit" class="btn btn-warning btn-sm btn-outline"
                                    onclick="return confirm('Deactivate this staff account?')">
                                Deactivate Account
                            </button>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
