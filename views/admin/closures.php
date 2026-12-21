<div class="flex flex-col md:flex-row gap-6">
    <aside class="w-full md:w-64">
        <?php include __DIR__ . '/../../includes/admin_menu.php'; ?>
    </aside>

    <div class="flex-1 space-y-6 min-w-0">
        <div class="card bg-base-100 shadow-xl border border-base-200">
            <div class="card-body">
                <h2 class="card-title text-2xl mb-6">Closures & Staff Events</h2>
                <p class="opacity-70 mb-6 text-sm">Close entire days or individual sessions. Choose a reason from the dropdown, or select staff-only for internal events that don't affect researcher bookings.</p>

                <?php if (in_array(Auth::role(), ['super_admin', 'staff_admin'])): ?>
                <!-- Combined Add / Add Range Form -->
                <form id="closure-form"
                      class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 items-end mb-8 p-4 bg-base-200 rounded-xl"
                      hx-post="/admin/closures/add"
                      hx-target="#closures-list"
                      hx-swap="outerHTML">
                    <?= Auth::csrfField() ?>

                    <!-- Mode toggle -->
                    <div class="form-control sm:col-span-2 lg:col-span-3">
                        <div class="join">
                            <button type="button" id="mode-single" onclick="closureSetMode('single')"
                                    class="join-item btn btn-sm btn-active">Single Day</button>
                            <button type="button" id="mode-range" onclick="closureSetMode('range')"
                                    class="join-item btn btn-sm">Date Range</button>
                        </div>
                    </div>

                    <!-- Single-day date + scope -->
                    <div id="closure-single-date" class="form-control">
                        <label class="label"><span class="label-text font-bold">Date</span></label>
                        <input type="date" name="closure_date" id="closure-single-date-input" class="input input-bordered input-sm" />
                    </div>
                    <div id="closure-scope" class="form-control">
                        <label class="label"><span class="label-text font-bold">Scope</span></label>
                        <select name="scope" class="select select-bordered select-sm">
                            <option value="all">Entire Day</option>
                            <?php foreach ($slot_config as $sc): ?>
                                <option value="<?= htmlspecialchars($sc['id']) ?>"><?= htmlspecialchars($sc['label']) ?> only</option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Range start + end (hidden by default) -->
                    <div id="closure-range-start" class="form-control hidden">
                        <label class="label"><span class="label-text font-bold">Start Date</span></label>
                        <input type="date" name="range_start" id="range_start" class="input input-bordered input-sm"
                               onchange="const e=document.getElementById('range_end'); e.min=this.value; if(e.value && e.value < this.value) e.value=this.value;" />
                    </div>
                    <div id="closure-range-end" class="form-control hidden">
                        <label class="label"><span class="label-text font-bold">End Date</span></label>
                        <input type="date" name="range_end" id="range_end" class="input input-bordered input-sm" />
                    </div>

                    <!-- Shared fields -->
                    <div class="form-control">
                        <label class="label"><span class="label-text font-bold">Reason</span></label>
                        <select name="reason" class="select select-bordered select-sm">
                            <option value="Holiday">Holiday</option>
                            <option value="Maintenance">Maintenance</option>
                            <option value="Staff Training">Staff Training</option>
                            <option value="Special Event">Special Event</option>
                            <option value="Emergency Closure">Emergency Closure</option>
                            <option value="Renovation">Renovation</option>
                            <option value="Inventory / Audit">Inventory / Audit</option>
                            <option value="Weather Closure">Weather Closure</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="form-control">
                        <label class="label"><span class="label-text font-bold">Label</span></label>
                        <input type="text" name="label" placeholder="e.g. Thanksgiving" class="input input-bordered input-sm" maxlength="100" />
                    </div>
                    <div class="form-control">
                        <label class="label cursor-pointer gap-2">
                            <span class="label-text font-bold">Staff-only event</span>
                            <input type="checkbox" name="staff_only" value="1" class="toggle toggle-info toggle-sm" />
                        </label>
                        <span class="label-text-alt opacity-50 text-xs -mt-1">Won't block researcher bookings</span>
                    </div>
                    <div class="form-control flex items-end">
                        <button type="submit" id="closure-submit" class="btn btn-primary btn-sm w-full sm:w-auto">
                            Add Closure
                            <span class="htmx-indicator loading loading-spinner loading-xs"></span>
                        </button>
                    </div>
                </form>

                <script>
                function closureSetMode(mode) {
                    const form      = document.getElementById('closure-form');
                    const single    = document.getElementById('closure-single-date');
                    const scope     = document.getElementById('closure-scope');
                    const rangeS    = document.getElementById('closure-range-start');
                    const rangeE    = document.getElementById('closure-range-end');
                    const submit    = document.getElementById('closure-submit');
                    const btnSingle = document.getElementById('mode-single');
                    const btnRange  = document.getElementById('mode-range');
                    const dateInput = document.getElementById('closure-single-date-input');
                    const rsInput   = document.getElementById('range_start');
                    const reInput   = document.getElementById('range_end');

                    if (mode === 'single') {
                        single.classList.remove('hidden');
                        scope.classList.remove('hidden');
                        rangeS.classList.add('hidden');
                        rangeE.classList.add('hidden');
                        dateInput.required = true;
                        rsInput.required = false;
                        reInput.required = false;
                        btnSingle.classList.add('btn-active');
                        btnRange.classList.remove('btn-active');
                        form.setAttribute('hx-post', '/admin/closures/add');
                        submit.childNodes[0].textContent = 'Add Closure';
                    } else {
                        single.classList.add('hidden');
                        scope.classList.add('hidden');
                        rangeS.classList.remove('hidden');
                        rangeE.classList.remove('hidden');
                        dateInput.required = false;
                        rsInput.required = true;
                        reInput.required = true;
                        btnRange.classList.add('btn-active');
                        btnSingle.classList.remove('btn-active');
                        form.setAttribute('hx-post', '/admin/closures/add-range');
                        submit.childNodes[0].textContent = 'Close Range';
                    }
                    // Re-process HTMX on the form after changing hx-post
                    htmx.process(form);
                }
                </script>
                <?php endif; ?>

                <!-- List -->
                <?php Flight::render('admin/closures_list', ['closures' => $closures, 'slot_labels' => $slot_labels]); ?>
            </div>
        </div>
    </div>
</div>
