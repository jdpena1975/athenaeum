<?php
// General Site Settings Page
?>
<div class="flex flex-col md:flex-row gap-6">
    <aside class="w-full md:w-64">
        <?php include __DIR__ . '/../../includes/admin_menu.php'; ?>
    </aside>
    <div class="flex-1 space-y-6 min-w-0">
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success shadow-sm mb-6">
                <svg xmlns="http://www.w3.org/2000/svg" class="stroke-current shrink-0 h-6 w-6" fill="none" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                <span>General settings saved successfully.</span>
            </div>
        <?php endif; ?>

        <div class="card bg-base-100 shadow-xl border border-base-200">
            <div class="card-body">
                <h2 class="card-title text-2xl mb-6">General Site Settings</h2>
                <form action="/admin/settings-general" method="POST" enctype="multipart/form-data">
                    <?= Auth::csrfField() ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                        <!-- ── Institution Identity & Branding ── -->
                        <div class="md:col-span-2">
                            <h3 class="font-bold text-lg border-b pb-2 mb-1">Institution Identity &amp; Branding</h3>
                            <p class="text-sm opacity-60">Displayed in the navigation bar, landing page, confirmation emails, and printed Pull Lists / Paging Slips.</p>
                        </div>

                        <div class="form-control">
                            <label class="label"><span class="label-text font-semibold">Institution / Portal Name</span></label>
                            <input type="text" name="site_title" value="<?= htmlspecialchars($settings['site_title'] ?? '') ?>" class="input input-bordered w-full" placeholder="e.g. Athenaeum Research Archives" />
                        </div>
                        <div class="form-control">
                            <label class="label"><span class="label-text font-semibold">Hero Title</span></label>
                            <input type="text" name="hero_title" value="<?= htmlspecialchars($settings['hero_title'] ?? '') ?>" class="input input-bordered w-full" />
                        </div>
                        <div class="form-control">
                            <label class="label"><span class="label-text">Public Contact Email</span></label>
                            <input type="email" name="institution_email" value="<?= htmlspecialchars($settings['institution_email'] ?? '') ?>" class="input input-bordered w-full" placeholder="archives@yourmuseum.org" />
                        </div>
                        <div class="form-control">
                            <label class="label"><span class="label-text">Reading Room Phone</span></label>
                            <input type="text" name="institution_phone" value="<?= htmlspecialchars($settings['institution_phone'] ?? '') ?>" class="input input-bordered w-full" placeholder="(555) 123-4567" />
                        </div>
                        <div class="form-control md:col-span-2">
                            <label class="label"><span class="label-text">Repository / Reading Room Address</span></label>
                            <input type="text" name="institution_address" value="<?= htmlspecialchars($settings['institution_address'] ?? '') ?>" class="input input-bordered w-full" placeholder="123 Museum Way, City, ST 12345" />
                        </div>

                        <div class="form-control md:col-span-2">
                            <label class="label"><span class="label-text font-semibold">Institution Logo</span></label>
                            <?php $current_logo = $settings['site_logo_url'] ?? ''; ?>
                            <div class="flex flex-wrap items-center gap-4 mb-2">
                                <img src="<?= htmlspecialchars($current_logo) ?>" alt="Logo preview"
                                     class="h-12 w-12 rounded-xl border border-base-300 object-contain bg-white p-1 <?= $current_logo ? '' : 'hidden' ?>" id="logo-preview" />
                                <input type="file" name="site_logo_file" accept="image/jpeg,image/png,image/webp,image/gif,image/svg+xml" class="file-input file-input-bordered file-input-sm max-w-xs" onchange="previewImg(this, 'logo-preview')" />
                            </div>
                            <input type="text" name="site_logo_url" value="<?= htmlspecialchars($current_logo) ?>" class="input input-bordered w-full max-w-md input-sm" placeholder="/uploads/... or https://... (leave blank for default icon)" />
                        </div>

                        <div class="form-control md:col-span-2">
                            <label class="label"><span class="label-text">Hero Description</span></label>
                            <textarea name="hero_description" class="textarea textarea-bordered h-24"><?= htmlspecialchars($settings['hero_description'] ?? '') ?></textarea>
                        </div>
                        <div class="form-control md:col-span-2">
                            <label class="label"><span class="label-text font-semibold">Hero Background Image</span></label>
                            <?php $current_hero = $settings['hero_image_url'] ?? ''; ?>
                            <div class="mb-3">
                                <img src="<?= htmlspecialchars($current_hero) ?>" alt="Hero preview"
                                     class="rounded-xl border border-base-300 shadow-sm w-full max-w-md h-40 object-cover <?= $current_hero ? '' : 'hidden' ?>" id="hero-preview" />
                            </div>
                            <input type="file" name="hero_image_file" accept="image/jpeg,image/png,image/webp,image/gif" class="file-input file-input-bordered w-full max-w-md" onchange="previewImg(this, 'hero-preview')" />
                            <label class="label"><span class="label-text-alt opacity-50">Upload a JPG, PNG, WebP, or GIF (max 10 MB), or enter a URL below.</span></label>
                            <input type="text" name="hero_image_url" value="<?= htmlspecialchars($current_hero) ?>" class="input input-bordered w-full max-w-md mt-1 input-sm" placeholder="https://images.unsplash.com/... (optional if uploading)" />
                        </div>

                        <!-- ── Access & Public Visibility ── -->
                        <div class="md:col-span-2 pt-4">
                            <h3 class="font-bold text-lg border-b pb-2 mb-1">Access &amp; Public Visibility</h3>
                            <p class="text-sm opacity-60">Control whether outside researchers can register, submit booking requests, or browse the archive catalog.</p>
                        </div>

                        <div class="md:col-span-2 space-y-3">
                            <label class="flex items-start gap-3 p-4 rounded-xl bg-base-200 border border-base-300 cursor-pointer">
                                <input type="checkbox" name="internal_use_only" value="1" class="checkbox checkbox-primary mt-0.5" <?= ($settings['internal_use_only'] ?? '0') === '1' ? 'checked' : '' ?> />
                                <div>
                                    <div class="font-semibold text-sm">Internal Use Only (Pause Public Bookings)</div>
                                    <div class="text-xs opacity-60">Disables public registration and self-service booking while staff continue managing schedules, walk-ins, and the Archive Map internally.</div>
                                </div>
                            </label>
                            <div class="form-control">
                                <label class="label"><span class="label-text text-xs font-semibold">Public Notice (shown when Internal Use Only is enabled)</span></label>
                                <textarea name="internal_use_notice" class="textarea textarea-bordered h-20 text-sm"><?= htmlspecialchars($settings['internal_use_notice'] ?? 'Public online booking is currently paused. Please contact the archives directly to schedule a research visit.') ?></textarea>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <label class="flex items-start gap-3 p-4 rounded-xl bg-base-200 border border-base-300 cursor-pointer">
                                    <input type="checkbox" name="public_catalog_enabled" value="1" class="checkbox checkbox-primary mt-0.5" <?= ($settings['public_catalog_enabled'] ?? '1') === '1' ? 'checked' : '' ?> />
                                    <div>
                                        <div class="font-semibold text-sm">Allow Researcher Catalog Search</div>
                                        <div class="text-xs opacity-60">Lets logged-in researchers search the Archive Map when requesting materials on the booking form.</div>
                                    </div>
                                </label>
                                <label class="flex items-start gap-3 p-4 rounded-xl bg-base-200 border border-base-300 cursor-pointer">
                                    <input type="checkbox" name="public_hide_restricted" value="1" class="checkbox checkbox-primary mt-0.5" <?= ($settings['public_hide_restricted'] ?? '0') === '1' ? 'checked' : '' ?> />
                                    <div>
                                        <div class="font-semibold text-sm">Hide Restricted / Fragile Items from Researchers</div>
                                        <div class="text-xs opacity-60">Omits items flagged <code>RESTRICTED / DO NOT PAGE</code> from researcher search results (staff always see all items).</div>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <!-- ── Scheduling, Capacity & Guardrails ── -->
                        <div class="md:col-span-2 pt-4">
                            <h3 class="font-bold text-lg border-b pb-2 mb-1">Scheduling, Capacity &amp; Booking Guardrails</h3>
                            <p class="text-sm opacity-60">Configure reading room capacity (tables/rooms), booking window limits, and cancellation rules.</p>
                        </div>

                        <div class="form-control">
                            <label class="label"><span class="label-text font-semibold">Max Researchers per Session</span></label>
                            <input type="number" name="max_researchers_per_slot" value="<?= htmlspecialchars($settings['max_researchers_per_slot'] ?? ($settings['daily_capacity'] ?? '1')) ?>" min="1" max="100" class="input input-bordered w-full" />
                            <label class="label"><span class="label-text-alt opacity-50">Concurrent bookings allowed per time slot (e.g. number of tables or research rooms).</span></label>
                        </div>
                        <div class="form-control">
                            <label class="label"><span class="label-text">Operating Hours</span></label>
                            <input type="text" name="operating_hours" value="<?= htmlspecialchars($settings['operating_hours'] ?? '') ?>" class="input input-bordered w-full" placeholder="8:00 AM - 5:00 PM" />
                        </div>
                        <div class="form-control">
                            <label class="label"><span class="label-text">Minimum Lead Time (Days)</span></label>
                            <input type="number" name="lead_time_days" value="<?= htmlspecialchars($settings['lead_time_days'] ?? '10') ?>" min="0" class="input input-bordered w-full" />
                            <label class="label"><span class="label-text-alt opacity-50">Minimum days in advance required before booking (0 = same-day allowed).</span></label>
                        </div>
                        <div class="form-control">
                            <label class="label"><span class="label-text">Maximum Advance Window (Days)</span></label>
                            <input type="number" name="max_advance_days" value="<?= htmlspecialchars($settings['max_advance_days'] ?? '90') ?>" min="0" max="1095" class="input input-bordered w-full" />
                            <label class="label"><span class="label-text-alt opacity-50">How far ahead researchers can book (0 = unlimited).</span></label>
                        </div>
                        <div class="form-control">
                            <label class="label"><span class="label-text">Max Items per Booking</span></label>
                            <input type="number" name="max_materials_per_booking" value="<?= htmlspecialchars($settings['max_materials_per_booking'] ?? '25') ?>" min="0" max="200" class="input input-bordered w-full" />
                            <label class="label"><span class="label-text-alt opacity-50">Maximum archive items selectable per visit request (0 = unlimited).</span></label>
                        </div>
                        <div class="form-control">
                            <label class="label"><span class="label-text">Max Open Requests per Researcher</span></label>
                            <input type="number" name="max_open_bookings_per_researcher" value="<?= htmlspecialchars($settings['max_open_bookings_per_researcher'] ?? '5') ?>" min="0" max="100" class="input input-bordered w-full" />
                            <label class="label"><span class="label-text-alt opacity-50">Simultaneous pending/approved visits per patron (0 = unlimited).</span></label>
                        </div>
                        <div class="form-control">
                            <label class="label"><span class="label-text">Self-Cancellation Cutoff (Hours)</span></label>
                            <input type="number" name="cancel_cutoff_hours" value="<?= htmlspecialchars($settings['cancel_cutoff_hours'] ?? '24') ?>" min="0" max="720" class="input input-bordered w-full" />
                            <label class="label"><span class="label-text-alt opacity-50">Hours before the visit date after which patrons must contact staff to cancel (0 = anytime).</span></label>
                        </div>
                        <div class="form-control">
                            <label class="label"><span class="label-text">Time Zone</span></label>
                            <?php
                            $current_tz = $settings['timezone'] ?? 'America/Chicago';
                            $common_timezones = [
                                'America/New_York'    => 'Eastern Time (ET)',
                                'America/Chicago'     => 'Central Time (CT)',
                                'America/Denver'      => 'Mountain Time (MT)',
                                'America/Los_Angeles' => 'Pacific Time (PT)',
                                'America/Anchorage'   => 'Alaska Time (AKT)',
                                'Pacific/Honolulu'    => 'Hawaii Time (HT)',
                                'America/Phoenix'     => 'Arizona (no DST)',
                                'UTC'                 => 'UTC',
                            ];
                            ?>
                            <select name="timezone" class="select select-bordered w-full">
                                <?php foreach ($common_timezones as $tz => $label): ?>
                                    <option value="<?= htmlspecialchars($tz) ?>" <?= $current_tz === $tz ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($label) ?> — <?= htmlspecialchars($tz) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <label class="label"><span class="label-text-alt opacity-50">Controls how dates and times are recorded and displayed.</span></label>
                        </div>

                        <div class="form-control md:col-span-2">
                            <label class="label"><span class="label-text font-bold text-base">Open Days</span></label>
                            <p class="text-sm opacity-60 mb-3">Select which days of the week the archives are open for research visits.</p>
                            <?php
                            $open_days = json_decode($settings['open_days'] ?? '[1,2,3,4,5]', true) ?: [1,2,3,4,5];
                            $day_names = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
                            ?>
                            <div class="flex flex-wrap gap-3">
                                <?php foreach ($day_names as $i => $name): ?>
                                    <label class="flex items-center gap-2 px-4 py-2 bg-base-200 rounded-xl cursor-pointer hover:bg-base-300 transition-colors">
                                        <input type="checkbox" name="open_days[]" value="<?= $i ?>" class="checkbox checkbox-sm checkbox-primary" <?= in_array($i, $open_days) ? 'checked' : '' ?> />
                                        <span class="text-sm font-medium"><?= $name ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="form-control md:col-span-2">
                            <label class="label"><span class="label-text font-bold text-base">Daily Available Booking Sessions</span></label>
                            <div id="slots-container" class="space-y-3">
                                <?php 
                                $slots = json_decode($settings['booking_slots_json'] ?? '[]', true);
                                if (empty($slots)) $slots = [['id' => 'A', 'label' => '', 'time' => '']];
                                foreach ($slots as $index => $slot):
                                    $times = explode(' - ', $slot['time'] ?? '');
                                    $start_24 = '';
                                    $end_24 = '';
                                    if (count($times) === 2) {
                                        $s = DateTime::createFromFormat('g:i A', trim($times[0]));
                                        $e = DateTime::createFromFormat('g:i A', trim($times[1]));
                                        if ($s) $start_24 = $s->format('H:i');
                                        if ($e) $end_24 = $e->format('H:i');
                                    }
                                ?>
                                    <div class="flex flex-wrap md:flex-nowrap gap-2 items-end p-4 bg-base-200 rounded-xl border border-base-300">
                                        <div class="w-full md:w-16">
                                            <label class="label p-0"><span class="label-text-alt opacity-50 uppercase">ID</span></label>
                                            <input type="text" name="slot_ids[]" value="<?= htmlspecialchars($slot['id']) ?>" class="input input-sm input-bordered w-full font-bold" placeholder="A" required />
                                        </div>
                                        <div class="flex-1">
                                            <label class="label p-0"><span class="label-text-alt opacity-50 uppercase">Session Name</span></label>
                                            <input type="text" name="slot_labels[]" value="<?= htmlspecialchars($slot['label']) ?>" class="input input-sm input-bordered w-full" placeholder="e.g. Morning Session" required />
                                        </div>
                                        <div class="w-full md:w-32">
                                            <label class="label p-0"><span class="label-text-alt opacity-50 uppercase">Start Time</span></label>
                                            <input type="time" name="slot_start_times[]" value="<?= htmlspecialchars($start_24) ?>" class="input input-sm input-bordered w-full" required />
                                        </div>
                                        <div class="w-full md:w-32">
                                            <label class="label p-0"><span class="label-text-alt opacity-50 uppercase">End Time</span></label>
                                            <input type="time" name="slot_end_times[]" value="<?= htmlspecialchars($end_24) ?>" class="input input-sm input-bordered w-full" required />
                                        </div>
                                        <button type="button" onclick="this.parentElement.remove()" class="btn btn-sm btn-circle btn-error btn-outline">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                                        </button>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="mt-4">
                                <button type="button" onclick="addSlot()" class="btn btn-sm btn-outline btn-primary">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                                    Add Another Session
                                </button>
                            </div>
                        </div>

                        <!-- ── Archive Map & Print Preferences ── -->
                        <div class="md:col-span-2 pt-4">
                            <h3 class="font-bold text-lg border-b pb-2 mb-1">Archive Map &amp; Print Preferences</h3>
                            <p class="text-sm opacity-60">Default shelving location for new items and layout options for printed Pull Lists and Paging Slips.</p>
                        </div>

                        <div class="form-control">
                            <label class="label"><span class="label-text">Default Building Code</span></label>
                            <input type="text" name="default_building_code" value="<?= htmlspecialchars($settings['default_building_code'] ?? '') ?>" class="input input-bordered w-full" placeholder="e.g. MAIN (blank = first available)" />
                        </div>
                        <div class="form-control">
                            <label class="label"><span class="label-text">Default Room Code</span></label>
                            <input type="text" name="default_room_code" value="<?= htmlspecialchars($settings['default_room_code'] ?? '') ?>" class="input input-bordered w-full" placeholder="e.g. 2110 (blank = first available)" />
                        </div>
                        <div class="md:col-span-2">
                            <label class="flex items-start gap-3 p-4 rounded-xl bg-base-200 border border-base-300 cursor-pointer">
                                <input type="checkbox" name="print_include_missing_report" value="1" class="checkbox checkbox-primary mt-0.5" <?= ($settings['print_include_missing_report'] ?? '1') === '1' ? 'checked' : '' ?> />
                                <div>
                                    <div class="font-semibold text-sm">Include Missing Items Report Page on Printouts</div>
                                    <div class="text-xs opacity-60">Appends a second page with a Missing Items table and staff sign-off lines to Pull Lists and Paging Slips.</div>
                                </div>
                            </label>
                        </div>
                        <div class="form-control md:col-span-2">
                            <label class="label"><span class="label-text">Print Footer / Handling Note (optional)</span></label>
                            <input type="text" name="print_footer_note" value="<?= htmlspecialchars($settings['print_footer_note'] ?? '') ?>" class="input input-bordered w-full" placeholder="e.g. Return completed slip to Archivist Desk. Wear cotton gloves for photographic materials." />
                        </div>

                    </div>
                    <div class="card-actions justify-end mt-8">
                        <button type="submit" class="btn btn-primary">Save General Settings</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    function previewImg(input, targetId) {
        const preview = document.getElementById(targetId);
        if (preview && input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                preview.src = e.target.result;
                preview.classList.remove('hidden');
            };
            reader.readAsDataURL(input.files[0]);
        }
    }

    function addSlot() {
        const container = document.getElementById('slots-container');
        const div = document.createElement('div');
        div.className = 'flex flex-wrap md:flex-nowrap gap-2 items-end p-4 bg-base-200 rounded-xl border border-base-300';
        div.innerHTML = `
            <div class="w-full md:w-16">
                <label class="label p-0"><span class="label-text-alt opacity-50 uppercase">ID</span></label>
                <input type="text" name="slot_ids[]" class="input input-sm input-bordered w-full font-bold" placeholder="A" required />
            </div>
            <div class="flex-1">
                <label class="label p-0"><span class="label-text-alt opacity-50 uppercase">Session Name</span></label>
                <input type="text" name="slot_labels[]" class="input input-sm input-bordered w-full" placeholder="e.g. New Session" required />
            </div>
            <div class="w-full md:w-32">
                <label class="label p-0"><span class="label-text-alt opacity-50 uppercase">Start Time</span></label>
                <input type="time" name="slot_start_times[]" class="input input-sm input-bordered w-full" required />
            </div>
            <div class="w-full md:w-32">
                <label class="label p-0"><span class="label-text-alt opacity-50 uppercase">End Time</span></label>
                <input type="time" name="slot_end_times[]" class="input input-sm input-bordered w-full" required />
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="btn btn-sm btn-circle btn-error btn-outline">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
            </button>
        `;
        container.appendChild(div);
        div.querySelector('input').focus();
    }
</script>
