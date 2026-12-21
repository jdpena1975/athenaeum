<?php
// Email & Security Settings Page
?>
<div class="flex flex-col md:flex-row gap-6">
    <aside class="w-full md:w-64">
        <?php include __DIR__ . '/../../includes/admin_menu.php'; ?>
    </aside>
    <div class="flex-1 space-y-6 min-w-0">
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success shadow-sm">
                <svg xmlns="http://www.w3.org/2000/svg" class="stroke-current shrink-0 h-6 w-6" fill="none" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                <span>Email and security settings saved successfully.</span>
            </div>
        <?php endif; ?>
        <?php if (isset($_GET['test_ok'])): ?>
            <div class="alert alert-success shadow-sm">
                <span>Test email sent successfully to <strong><?= htmlspecialchars($_GET['test_ok']) ?></strong>.</span>
            </div>
        <?php elseif (isset($_GET['test_error'])): ?>
            <div class="alert alert-error shadow-sm">
                <span>Test email failed: <?= htmlspecialchars($_GET['test_error']) ?></span>
            </div>
        <?php endif; ?>

        <div class="card bg-base-100 shadow-xl border border-base-200">
            <div class="card-body">
                <h2 class="card-title text-2xl mb-6">Email &amp; Security Settings</h2>
                <form action="/admin/settings-email" method="POST">
                    <?= Auth::csrfField() ?>
                    <?php
                    $email_method = $settings['email_method'] ?? 'php_mail';
                    $smtp_enc = $settings['smtp_encryption'] ?? 'tls';
                    ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="md:col-span-2">
                            <h3 class="font-bold text-lg mb-1 border-b pb-2">Email Notifications</h3>
                            <p class="text-sm opacity-60">Used when the system sends booking confirmations and status updates. Leave Sender Email blank to disable email sending.</p>
                        </div>
                        <div class="form-control">
                            <label class="label"><span class="label-text">Sender Email Address</span></label>
                            <input type="email" name="email_from" value="<?= htmlspecialchars($settings['email_from'] ?? '') ?>" class="input input-bordered w-full" placeholder="noreply@yourdomain.org" />
                            <label class="label"><span class="label-text-alt opacity-50">The From: address on outgoing emails.</span></label>
                        </div>
                        <div class="form-control">
                            <label class="label"><span class="label-text">Sender Display Name</span></label>
                            <input type="text" name="email_from_name" value="<?= htmlspecialchars($settings['email_from_name'] ?? '') ?>" class="input input-bordered w-full" placeholder="The Athenaeum" />
                        </div>
                        <div class="form-control">
                            <label class="label"><span class="label-text">Admin Notification Email</span></label>
                            <input type="email" name="email_admin" value="<?= htmlspecialchars($settings['email_admin'] ?? '') ?>" class="input input-bordered w-full" placeholder="archivist@yourdomain.org" />
                            <label class="label"><span class="label-text-alt opacity-50">Receives alerts when new booking requests or cancellations arrive.</span></label>
                        </div>

                        <div class="md:col-span-2 pt-2">
                            <h4 class="font-semibold text-sm uppercase tracking-wider opacity-70 mb-2">Notification Events</h4>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5">
                                <?php
                                $eventToggles = [
                                    'notify_booking_submitted' => 'Researcher receipt when booking is submitted',
                                    'notify_admin_new_booking' => 'Admin alert on new booking request',
                                    'notify_booking_approved'  => 'Researcher notice when booking is approved',
                                    'notify_booking_denied'    => 'Researcher notice when booking is denied',
                                    'notify_booking_suggested' => 'Researcher notice when alternative date is suggested',
                                    'notify_booking_cancelled' => 'Cancellation notices (researcher & admin)',
                                    'notify_booking_reschedule'=> 'Admin alert when researcher requests modification',
                                ];
                                foreach ($eventToggles as $key => $label):
                                    $checked = ($settings[$key] ?? '1') === '1';
                                ?>
                                    <label class="flex items-center gap-3 p-3 rounded-xl bg-base-200 border border-base-300 cursor-pointer">
                                        <input type="checkbox" name="<?= $key ?>" value="1" class="checkbox checkbox-sm checkbox-primary" <?= $checked ? 'checked' : '' ?> />
                                        <span class="text-sm"><?= htmlspecialchars($label) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="md:col-span-2 pt-4">
                            <h3 class="font-bold text-lg mb-1 border-b pb-2">Delivery Method</h3>
                            <p class="text-sm opacity-60">Use hosting default mail() or configure SMTP for remote mail servers.</p>
                        </div>
                        <div class="form-control md:col-span-2">
                            <label class="label"><span class="label-text">Email Method</span></label>
                            <select name="email_method" class="select select-bordered w-full max-w-md" onchange="toggleSmtpFields(this.value)">
                                <option value="php_mail" <?= $email_method === 'php_mail' ? 'selected' : '' ?>>PHP mail() (default)</option>
                                <option value="smtp" <?= $email_method === 'smtp' ? 'selected' : '' ?>>SMTP server</option>
                            </select>
                        </div>

                        <div id="smtp-fields" class="contents <?= $email_method === 'smtp' ? '' : 'hidden' ?>">
                            <div class="form-control">
                                <label class="label"><span class="label-text">SMTP Host</span></label>
                                <input type="text" name="smtp_host" value="<?= htmlspecialchars($settings['smtp_host'] ?? '') ?>" class="input input-bordered w-full" placeholder="smtp.mailgun.org" />
                            </div>
                            <div class="form-control">
                                <label class="label"><span class="label-text">SMTP Port</span></label>
                                <input type="number" name="smtp_port" value="<?= htmlspecialchars($settings['smtp_port'] ?? '587') ?>" min="1" max="65535" class="input input-bordered w-full" />
                            </div>
                            <div class="form-control">
                                <label class="label"><span class="label-text">SMTP Username</span></label>
                                <input type="text" name="smtp_user" value="<?= htmlspecialchars($settings['smtp_user'] ?? '') ?>" class="input input-bordered w-full" />
                            </div>
                            <div class="form-control">
                                <label class="label"><span class="label-text">SMTP Password</span></label>
                                <input type="password" name="smtp_password" value="<?= htmlspecialchars($settings['smtp_password'] ?? '') ?>" class="input input-bordered w-full" autocomplete="new-password" />
                            </div>
                            <div class="form-control">
                                <label class="label"><span class="label-text">Encryption</span></label>
                                <select name="smtp_encryption" class="select select-bordered w-full">
                                    <option value="tls" <?= $smtp_enc === 'tls' ? 'selected' : '' ?>>TLS</option>
                                    <option value="ssl" <?= $smtp_enc === 'ssl' ? 'selected' : '' ?>>SSL</option>
                                    <option value="none" <?= $smtp_enc === 'none' ? 'selected' : '' ?>>None</option>
                                </select>
                            </div>
                            <div class="md:col-span-2">
                                <p class="text-xs opacity-60">Credentials are saved in the local database. Prefer app passwords for third-party providers.</p>
                            </div>
                        </div>

                        <div class="md:col-span-2 pt-4">
                            <h3 class="font-bold text-lg mb-1 border-b pb-2">Session Security</h3>
                            <p class="text-sm opacity-60">Accounts will be automatically signed out after this period of inactivity.</p>
                        </div>
                        <div class="form-control">
                            <label class="label"><span class="label-text">Session Timeout (minutes)</span></label>
                            <input type="number" name="session_timeout_minutes" value="<?= htmlspecialchars($settings['session_timeout_minutes'] ?? '120') ?>" min="5" max="1440" class="input input-bordered w-full" />
                            <label class="label"><span class="label-text-alt opacity-50">Min: 5 min. Max: 1440 min (24 hrs). Default: 120 min.</span></label>
                        </div>

                        <div class="md:col-span-2 pt-4">
                            <h3 class="font-bold text-lg mb-1 border-b pb-2">Password Policy</h3>
                            <p class="text-sm opacity-60">Controls password requirements for setup and researcher registration.</p>
                        </div>
                        <div class="form-control">
                            <label class="label"><span class="label-text">Minimum Password Length</span></label>
                            <input type="number" name="password_min_length" value="<?= htmlspecialchars($settings['password_min_length'] ?? '8') ?>" min="1" max="128" class="input input-bordered w-full" />
                        </div>
                        <div class="md:col-span-2">
                            <?php
                            $pw_req_upper = ($settings['password_require_uppercase'] ?? '0') === '1';
                            $pw_req_lower = ($settings['password_require_lowercase'] ?? '0') === '1';
                            $pw_req_num   = ($settings['password_require_number'] ?? '0') === '1';
                            $pw_req_sym   = ($settings['password_require_symbol'] ?? '0') === '1';
                            ?>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mt-2">
                                <label class="flex items-center gap-3 p-3 rounded-xl bg-base-200 border border-base-300 cursor-pointer">
                                    <input type="checkbox" name="password_require_uppercase" value="1" class="checkbox checkbox-sm" <?= $pw_req_upper ? 'checked' : '' ?> />
                                    <span class="text-sm">Require uppercase letter (A-Z)</span>
                                </label>
                                <label class="flex items-center gap-3 p-3 rounded-xl bg-base-200 border border-base-300 cursor-pointer">
                                    <input type="checkbox" name="password_require_lowercase" value="1" class="checkbox checkbox-sm" <?= $pw_req_lower ? 'checked' : '' ?> />
                                    <span class="text-sm">Require lowercase letter (a-z)</span>
                                </label>
                                <label class="flex items-center gap-3 p-3 rounded-xl bg-base-200 border border-base-300 cursor-pointer">
                                    <input type="checkbox" name="password_require_number" value="1" class="checkbox checkbox-sm" <?= $pw_req_num ? 'checked' : '' ?> />
                                    <span class="text-sm">Require number (0-9)</span>
                                </label>
                                <label class="flex items-center gap-3 p-3 rounded-xl bg-base-200 border border-base-300 cursor-pointer">
                                    <input type="checkbox" name="password_require_symbol" value="1" class="checkbox checkbox-sm" <?= $pw_req_sym ? 'checked' : '' ?> />
                                    <span class="text-sm">Require symbol (e.g. ! @ #)</span>
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="card-actions justify-end mt-8">
                        <button type="submit" class="btn btn-primary">Save Email &amp; Security Settings</button>
                    </div>
                </form>
            </div>
        </div>

        <?php if (in_array(Auth::role(), ['super_admin', 'staff_admin'])): ?>
        <div class="card bg-base-100 shadow-xl border border-base-200">
            <div class="card-body">
                <h3 class="card-title text-lg">Send Test Email</h3>
                <p class="text-sm opacity-60">Verify your saved email/SMTP configuration by sending a test message.</p>
                <form action="/admin/settings-email/test" method="POST" class="flex flex-wrap gap-3 items-end mt-2">
                    <?= Auth::csrfField() ?>
                    <div class="form-control flex-1 min-w-[240px]">
                        <label class="label"><span class="label-text text-xs font-semibold">Recipient Email</span></label>
                        <input type="email" name="test_email" value="<?= htmlspecialchars($settings['email_admin'] ?: ($_SESSION['user_email'] ?? '')) ?>" class="input input-bordered input-sm w-full" required />
                    </div>
                    <button type="submit" class="btn btn-outline btn-primary btn-sm rounded-full px-6">Send Test Email</button>
                </form>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
    function toggleSmtpFields(method) {
        var smtp = document.getElementById('smtp-fields');
        if (!smtp) return;
        smtp.classList.toggle('hidden', method !== 'smtp');
    }
</script>
