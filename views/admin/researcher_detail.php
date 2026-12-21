<?php
$r = $researcher;
$badge_cls = $r['policies_accepted_at'] ? 'badge-success' : 'badge-warning';
$badge_text = $r['policies_accepted_at'] ? 'Policies Accepted' : 'Policies Not Accepted';
$is_deactivated = !empty($r['deactivated_at']);
$error = $_GET['error'] ?? '';
$success = $_GET['success'] ?? '';
?>
<div class="flex flex-col md:flex-row gap-6">
    <aside class="w-full md:w-64">
        <ul class="menu bg-base-100 w-full rounded-box border border-base-200">
            <li class="menu-title">Admin menu</li>
            <li><a href="/admin">Dashboard</a></li>
            <li><a href="/admin/calendar">Calendar</a></li>
            <li><a href="/admin/bookings">Requests</a></li>
            <li><a href="/admin/researchers" class="active">Researchers</a></li>
            <?php if (Auth::role() === 'super_admin'): ?><li><a href="/admin/staff">Staff</a></li><?php endif; ?>
            <li><a href="/admin/closures">Closures</a></li>
            <?php if (in_array(Auth::role(), ['super_admin','staff_admin'])): ?><li><a href="/admin/archive-map">Archive Map Manager</a></li><?php endif; ?>
            <?php if (in_array(Auth::role(), ['super_admin','staff_admin'])): ?><li><a href="/admin/settings-general">Site Settings</a></li><?php endif; ?>
            <?php if (in_array(Auth::role(), ['super_admin','staff_admin'])): ?><li><a href="/admin/system-health">System Health</a></li><?php endif; ?>
        </ul>
    </aside>

    <div class="flex-1 space-y-6">
        <!-- Breadcrumb -->
        <div class="text-sm breadcrumbs">
            <ul>
                <li><a href="/admin/researchers">Researchers</a></li>
                <li><?= htmlspecialchars(trim(($r['name_prefix'] ?? '') . ' ' . ($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? ''))) ?></li>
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
                    <p class="text-sm">Deactivated on <?= date('F j, Y', strtotime($r['deactivated_at'])) ?>. This researcher cannot log in. Booking history is preserved.</p>
                </div>
                <form method="post" action="/admin/researchers/<?= htmlspecialchars($r['id']) ?>/reactivate">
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
                        Edit Researcher
                    </h2>
                    <span class="badge <?= $badge_cls ?> font-bold"><?= $badge_text ?></span>
                </div>

                <form method="post" action="/admin/researchers/<?= htmlspecialchars($r['id']) ?>/update">
                    <?= Auth::csrfField() ?>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
                        <div class="form-control sm:col-span-2">
                            <label class="label"><span class="label-text font-bold">Prefix</span></label>
                            <input type="text" name="name_prefix" value="<?= htmlspecialchars($r['name_prefix'] ?? '') ?>" class="input input-bordered" placeholder="Dr., Mr., Ms., etc." />
                        </div>
                        <div class="form-control">
                            <label class="label"><span class="label-text font-bold">First Name</span></label>
                            <input type="text" name="first_name" value="<?= htmlspecialchars($r['first_name'] ?? '') ?>" class="input input-bordered" required />
                        </div>
                        <div class="form-control">
                            <label class="label"><span class="label-text font-bold">Last Name</span></label>
                            <input type="text" name="last_name" value="<?= htmlspecialchars($r['last_name'] ?? '') ?>" class="input input-bordered" required />
                        </div>
                        <div class="form-control">
                            <label class="label"><span class="label-text font-bold">Email</span></label>
                            <input type="email" name="email" value="<?= htmlspecialchars($r['email']) ?>" class="input input-bordered" required />
                        </div>
                        <div class="form-control">
                            <label class="label"><span class="label-text font-bold">Phone</span></label>
                            <input type="tel" name="phone" value="<?= htmlspecialchars($r['phone'] ?? '') ?>" class="input input-bordered" />
                        </div>
                        <div class="form-control sm:col-span-2">
                            <label class="label"><span class="label-text font-bold">Affiliation</span></label>
                            <input type="text" name="affiliation" value="<?= htmlspecialchars($r['affiliation'] ?? '') ?>" class="input input-bordered" />
                        </div>
                    </div>

                    <div class="flex items-center gap-3 mb-4">
                        <p class="text-xs opacity-50">Account created <?= date('F j, Y \a\t g:i A', strtotime($r['created_at'])) ?></p>
                        <?php if ($r['policies_accepted_at']): ?>
                            <p class="text-xs opacity-50">• Policies accepted <?= date('F j, Y', strtotime($r['policies_accepted_at'])) ?></p>
                        <?php endif; ?>
                    </div>

                    <button type="submit" class="btn btn-primary btn-sm">Save Changes</button>
                </form>
            </div>
        </div>

        <!-- Password Reset (super_admin only) -->
        <div class="card bg-base-100 shadow-xl border border-base-200">
            <div class="card-body">
                <h3 class="card-title text-lg">Reset Password</h3>
                <form method="post" action="/admin/researchers/<?= htmlspecialchars($r['id']) ?>/reset-password" class="flex items-end gap-3">
                    <?= Auth::csrfField() ?>
                    <div class="form-control flex-1">
                        <label class="label"><span class="label-text text-sm">New Password (min 6 characters)</span></label>
                        <input type="password" name="new_password" minlength="6" class="input input-bordered input-sm" required />
                    </div>
                    <button type="submit" class="btn btn-warning btn-sm" onclick="return confirm('Reset this researcher\'s password?')">Reset Password</button>
                </form>
            </div>
        </div>

        <!-- Booking History -->
        <div class="card bg-base-100 shadow-xl border border-base-200">
            <div class="card-body">
                <h3 class="card-title text-lg">
                    Booking History
                    <span class="badge badge-ghost badge-sm"><?= count($bookings) ?></span>
                </h3>

                <?php if (empty($bookings)): ?>
                    <p class="text-sm opacity-50 py-4">No booking requests from this researcher.</p>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="table table-sm table-zebra">
                            <thead>
                                <tr>
                                    <th>Submitted</th>
                                    <th>Earliest Visit</th>
                                    <th>Status</th>
                                    <th>Purpose</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($bookings as $i => $bk):
                                    $badge = ['PENDING'=>'badge-warning text-white','APPROVED'=>'badge-success text-white','DENIED'=>'badge-error','SUGGESTED'=>'badge-info','CANCELLED'=>'badge-ghost'][$bk['status']] ?? 'badge-ghost';
                                    $rd_modal_id = 'rd-modal-' . $i;
                                ?>
                                    <tr class="hover cursor-pointer" onclick="document.getElementById('<?= $rd_modal_id ?>').showModal()">
                                        <td class="text-sm"><?= date('M j, Y', strtotime($bk['created_at'])) ?></td>
                                        <td class="text-sm"><?= $bk['earliest_date'] ? date('M j, Y', strtotime($bk['earliest_date'])) : '—' ?></td>
                                        <td><span class="badge <?= $badge ?> badge-sm font-bold"><?= htmlspecialchars($bk['status']) ?></span></td>
                                        <td class="text-xs max-w-xs truncate"><?= htmlspecialchars($bk['research_purpose'] ?? '—') ?></td>
                                        <td><button type="button" class="btn btn-xs btn-ghost" onclick="event.stopPropagation();document.getElementById('<?= $rd_modal_id ?>').showModal()">View</button></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Account Management -->
        <div class="card bg-base-100 shadow-xl border <?= $is_deactivated ? 'border-success/30' : 'border-warning/30' ?>">
            <div class="card-body">
                <?php if ($is_deactivated): ?>
                    <h3 class="card-title text-lg text-success">Reactivate Account</h3>
                    <p class="text-sm opacity-60 mb-3">This account is deactivated. The researcher cannot log in but their booking history is preserved. Reactivate to restore access.</p>
                    <form method="post" action="/admin/researchers/<?= htmlspecialchars($r['id']) ?>/reactivate">
                        <?= Auth::csrfField() ?>
                        <button type="submit" class="btn btn-success btn-sm"
                                onclick="return confirm('Reactivate this researcher account?')">
                            Reactivate Account
                        </button>
                    </form>
                <?php else: ?>
                    <h3 class="card-title text-lg text-warning">Deactivate Account</h3>
                    <p class="text-sm opacity-60 mb-3">Deactivating prevents the researcher from logging in. Their booking history will be preserved and remain linked. You can reactivate later.</p>
                    <form method="post" action="/admin/researchers/<?= htmlspecialchars($r['id']) ?>/delete">
                        <?= Auth::csrfField() ?>
                        <button type="submit" class="btn btn-warning btn-sm btn-outline"
                                onclick="return confirm('Deactivate this researcher account? They will no longer be able to log in.')">
                            Deactivate Account
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Booking Detail Modals -->
<?php foreach ($bookings as $i => $bk):
    $rd_modal_id = 'rd-modal-' . $i;
    $slots_for = $booking_slots[$bk['id']] ?? [];
    Flight::render('admin/booking_modal', ['b' => $bk, 'modal_id' => $rd_modal_id, 'slots_for' => $slots_for, 'slot_labels' => $slot_labels, 'notes_for' => $booking_notes_map[$bk['id']] ?? []]);
endforeach; ?>
