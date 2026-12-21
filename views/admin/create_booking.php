<div class="flex flex-col md:flex-row gap-6">
    <aside class="w-full md:w-64">
        <?php include __DIR__ . '/../../includes/admin_menu.php'; ?>
    </aside>

    <div class="flex-1 space-y-6 min-w-0">
        <div class="card bg-base-100 shadow-xl border border-base-200">
            <div class="card-body">
                <div class="flex items-center gap-3 mb-2">
                    <a href="/admin/bookings" class="btn btn-ghost btn-sm btn-circle">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" /></svg>
                    </a>
                    <h2 class="card-title text-2xl">New Research Request (Staff Entry)</h2>
                </div>
                <p class="text-sm opacity-60 mb-6">Create a booking on behalf of a researcher who cannot submit online.</p>

                <?php if (isset($error)): ?>
                    <div class="alert alert-error mb-6 shadow-lg">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        <span><?= htmlspecialchars($error) ?></span>
                    </div>
                <?php endif; ?>

                <form method="POST" action="/admin/bookings/create" id="staff-booking-form">
                    <?= Auth::csrfField() ?>

                    <!-- ── Step 1: Researcher Selection ── -->
                    <div class="card bg-base-200/50 border border-base-300 mb-6">
                        <div class="card-body">
                            <h3 class="font-bold text-lg mb-3">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 inline text-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                                Researcher
                            </h3>

                            <!-- Toggle: Existing vs New -->
                            <div class="tabs tabs-boxed mb-4 bg-base-200 w-fit">
                                <button type="button" id="tab-existing" class="tab tab-active" onclick="toggleResearcherMode('existing')">Existing Researcher</button>
                                <button type="button" id="tab-new" class="tab" onclick="toggleResearcherMode('new')">New Researcher</button>
                            </div>

                            <!-- Existing Researcher Search -->
                            <div id="researcher-existing">
                                <div class="form-control mb-3">
                                    <label class="label"><span class="label-text font-bold">Search by name or email</span></label>
                                    <input type="text" id="researcher-search" class="input input-bordered" placeholder="Start typing a name or email…" autocomplete="off" />
                                </div>
                                <div id="search-results" class="space-y-1 max-h-48 overflow-y-auto"></div>
                                <div id="selected-researcher" class="hidden mt-3 p-4 bg-primary/10 rounded-xl border border-primary/30 flex items-center justify-between">
                                    <div>
                                        <div class="font-bold" id="sel-name"></div>
                                        <div class="text-xs opacity-60" id="sel-email"></div>
                                        <div class="text-xs opacity-60" id="sel-affiliation"></div>
                                    </div>
                                    <button type="button" onclick="clearSelectedResearcher()" class="btn btn-ghost btn-sm btn-circle">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                                    </button>
                                </div>
                                <input type="hidden" name="researcher_id" id="researcher-id-input" value="" />
                            </div>

                            <!-- New Researcher Form -->
                            <div id="researcher-new" class="hidden">
                                <input type="hidden" name="researcher_mode" id="researcher-mode" value="existing" />
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div class="form-control md:col-span-2">
                                        <label class="label"><span class="label-text font-bold">Prefix</span></label>
                                        <select name="new_name_prefix" class="select select-bordered w-full max-w-xs">
                                            <option value="">— None —</option>
                                            <option value="Mr.">Mr.</option>
                                            <option value="Mrs.">Mrs.</option>
                                            <option value="Ms.">Ms.</option>
                                            <option value="Dr.">Dr.</option>
                                            <option value="Prof.">Prof.</option>
                                            <option value="Rev.">Rev.</option>
                                        </select>
                                    </div>
                                    <div class="form-control">
                                        <label class="label"><span class="label-text font-bold">First Name <span class="text-error">*</span></span></label>
                                        <input type="text" name="new_first_name" class="input input-bordered" placeholder="First name" />
                                    </div>
                                    <div class="form-control">
                                        <label class="label"><span class="label-text font-bold">Last Name <span class="text-error">*</span></span></label>
                                        <input type="text" name="new_last_name" class="input input-bordered" placeholder="Last name" />
                                    </div>
                                    <div class="form-control">
                                        <label class="label"><span class="label-text font-bold">Email <span class="text-error">*</span></span></label>
                                        <input type="email" name="new_email" class="input input-bordered" placeholder="researcher@university.edu" />
                                    </div>
                                    <div class="form-control">
                                        <label class="label"><span class="label-text font-bold">Phone</span></label>
                                        <input type="tel" name="new_phone" class="input input-bordered" placeholder="(555) 555-0000" />
                                    </div>
                                    <div class="form-control md:col-span-2">
                                        <label class="label"><span class="label-text font-bold">Affiliation</span></label>
                                        <input type="text" name="new_affiliation" class="input input-bordered" placeholder="University or organization" />
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ── Step 2: Date & Slot Selection ── -->
                    <div class="card bg-base-200/50 border border-base-300 mb-6">
                        <div class="card-body">
                            <h3 class="font-bold text-lg mb-3">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 inline text-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                                Date &amp; Time
                            </h3>

                            <!-- Calendar Widget -->
                            <div id="calendar-widget">
                                <div class="flex items-center justify-between mb-4">
                                    <button type="button" id="cal-prev" class="btn btn-ghost btn-sm btn-circle">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" /></svg>
                                    </button>
                                    <h3 id="cal-title" class="text-lg font-bold"></h3>
                                    <button type="button" id="cal-next" class="btn btn-ghost btn-sm btn-circle">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                                    </button>
                                </div>

                                <div class="grid grid-cols-7 text-center text-xs font-bold uppercase tracking-widest opacity-50 mb-2">
                                    <div>Sun</div><div>Mon</div><div>Tue</div><div>Wed</div><div>Thu</div><div>Fri</div><div>Sat</div>
                                </div>

                                <div id="cal-grid" class="grid grid-cols-7 gap-1"></div>

                                <div id="cal-loading" class="flex justify-center py-12 hidden">
                                    <span class="loading loading-spinner loading-lg text-primary"></span>
                                </div>

                                <div class="flex flex-wrap gap-4 mt-4 text-xs opacity-70">
                                    <span class="flex items-center gap-1"><span class="w-3 h-3 rounded bg-success inline-block"></span> Available</span>
                                    <span class="flex items-center gap-1"><span class="w-3 h-3 rounded bg-warning inline-block"></span> Partially booked</span>
                                    <span class="flex items-center gap-1"><span class="w-3 h-3 rounded bg-error inline-block"></span> Fully booked</span>
                                    <span class="flex items-center gap-1"><span class="w-3 h-3 rounded bg-base-300 inline-block"></span> Unavailable</span>
                                </div>
                            </div>

                            <input type="hidden" name="booking_date" id="booking-date-input" value="" />

                            <!-- Time Slots (shown after date selected) -->
                            <div id="slots-section" class="mt-4 hidden">
                                <h4 class="font-bold mb-2">
                                    Select Time Slot(s) for <span id="selected-date-label" class="text-primary"></span>
                                </h4>
                                <div id="slots-grid" class="grid grid-cols-1 sm:grid-cols-2 gap-3"></div>
                            </div>
                        </div>
                    </div>

                    <!-- ── Step 3: Research Details ── -->
                    <div class="card bg-base-200/50 border border-base-300 mb-6">
                        <div class="card-body">
                            <h3 class="font-bold text-lg mb-3">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 inline text-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                                Research Details
                            </h3>

                            <div class="form-control mb-4">
                                <label class="label"><span class="label-text font-bold">Research Purpose <span class="text-error">*</span></span></label>
                                <textarea name="research_purpose" required class="textarea textarea-bordered h-28" placeholder="Briefly describe their research goals…"></textarea>
                            </div>

                            <div class="form-control mb-4">
                                <label class="label"><span class="label-text font-bold">Specific Materials Requested</span></label>
                                <textarea name="specific_materials" class="textarea textarea-bordered h-28" placeholder="Specific collections, finding aids, box numbers…"></textarea>
                            </div>

                            <div class="mt-4 rounded-2xl border border-base-300 bg-base-100/70 p-5 space-y-4">
                                <div>
                                    <h4 class="font-black text-primary">Archive Map Pull List</h4>
                                    <p class="text-sm opacity-70">Search and attach archive-map items to this staff-created request.</p>
                                </div>

                                <div class="flex flex-col md:flex-row gap-3">
                                    <input type="text" id="archive-search-query" class="input input-bordered flex-1" placeholder="Search titles, identifiers, ranges, shelves, or boxes" />
                                    <button type="button" id="archive-search-btn" class="btn btn-primary">Search Archive Map</button>
                                    <a href="/admin/archive-map" target="_blank" rel="noopener" class="btn btn-ghost">Open Full Map</a>
                                </div>

                                <div id="archive-search-status" class="text-sm opacity-60"></div>
                                <div id="archive-search-results" class="grid grid-cols-1 gap-3"></div>

                                <div>
                                    <div class="text-xs uppercase tracking-widest font-bold opacity-40 mb-2">Selected pull items</div>
                                    <div id="archive-selected-items" class="space-y-2"></div>
                                </div>

                                <div class="form-control">
                                    <label class="label"><span class="label-text font-bold">If not found in Archive Map</span></label>
                                    <textarea name="archive_map_notes" class="textarea textarea-bordered h-24" placeholder="Describe additional materials not found in the map."></textarea>
                                </div>

                                <input type="hidden" name="selected_materials_json" id="selected-materials-json" value="[]" />
                            </div>

                            <div class="form-control">
                                <label class="label"><span class="label-text font-bold">Initial Status</span></label>
                                <select name="status" class="select select-bordered w-full max-w-xs">
                                    <option value="PENDING">Pending (default)</option>
                                    <option value="APPROVED">Approved</option>
                                </select>
                                <label class="label"><span class="label-text-alt opacity-50">Staff can pre-approve walk-in or phone requests.</span></label>
                            </div>
                        </div>
                    </div>

                    <!-- Submit -->
                    <div class="flex justify-end gap-3">
                        <a href="/admin/bookings" class="btn btn-ghost">Cancel</a>
                        <button type="submit" id="submit-btn" disabled class="btn btn-primary px-8">
                            Create Request
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 ml-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    // ── Researcher Selection ──
    let researcherMode = 'existing';
    let searchTimeout = null;

    window.toggleResearcherMode = function(mode) {
        researcherMode = mode;
        document.getElementById('researcher-mode').value = mode;
        document.getElementById('researcher-existing').classList.toggle('hidden', mode !== 'existing');
        document.getElementById('researcher-new').classList.toggle('hidden', mode !== 'new');
        document.getElementById('tab-existing').classList.toggle('tab-active', mode === 'existing');
        document.getElementById('tab-new').classList.toggle('tab-active', mode === 'new');

        // Toggle required attributes
        const newFields = document.querySelectorAll('#researcher-new input[name^="new_"]');
        newFields.forEach(f => {
            if (f.name === 'new_first_name' || f.name === 'new_last_name' || f.name === 'new_email') {
                if (mode === 'new') f.setAttribute('required', '');
                else f.removeAttribute('required');
            }
        });

        updateSubmitState();
    };

    // Researcher search with debounce
    const searchInput = document.getElementById('researcher-search');
    const searchResults = document.getElementById('search-results');

    searchInput.addEventListener('input', function() {
        clearTimeout(searchTimeout);
        const q = this.value.trim();
        if (q.length < 2) { searchResults.innerHTML = ''; return; }
        searchTimeout = setTimeout(() => searchResearchers(q), 300);
    });

    async function searchResearchers(q) {
        try {
            const resp = await fetch('/api/researchers/search?q=' + encodeURIComponent(q));
            const data = await resp.json();
            searchResults.innerHTML = '';
            if (data.length === 0) {
                searchResults.innerHTML = '<div class="text-sm opacity-50 p-2">No researchers found. Try creating a new one.</div>';
                return;
            }
            data.forEach(r => {
                const row = document.createElement('button');
                row.type = 'button';
                row.className = 'w-full text-left p-3 rounded-lg hover:bg-primary/10 border border-transparent hover:border-primary/30 transition-all';
                row.innerHTML = '<div class="font-bold">' + escHtml(((r.name_prefix || '') + ' ' + r.first_name + ' ' + r.last_name).trim()) + '</div>'
                    + '<div class="text-xs opacity-60">' + escHtml(r.email) + (r.affiliation ? ' · ' + escHtml(r.affiliation) : '') + '</div>';
                row.addEventListener('click', () => selectResearcher(r));
                searchResults.appendChild(row);
            });
        } catch(e) {
            searchResults.innerHTML = '<div class="text-sm text-error p-2">Search failed.</div>';
        }
    }

    function selectResearcher(r) {
        document.getElementById('researcher-id-input').value = r.id;
        document.getElementById('sel-name').textContent = ((r.name_prefix || '') + ' ' + r.first_name + ' ' + r.last_name).trim();
        document.getElementById('sel-email').textContent = r.email;
        document.getElementById('sel-affiliation').textContent = r.affiliation || '';
        document.getElementById('selected-researcher').classList.remove('hidden');
        searchResults.innerHTML = '';
        searchInput.value = '';
        updateSubmitState();
    }

    window.clearSelectedResearcher = function() {
        document.getElementById('researcher-id-input').value = '';
        document.getElementById('selected-researcher').classList.add('hidden');
        updateSubmitState();
    };

    // ── Calendar Widget (same as public booking) ──
    const MONTHS = ['January','February','March','April','May','June','July','August','September','October','November','December'];
    let calData = null, currentMonth = null, currentYear = null, selectedDate = null;

    const grid = document.getElementById('cal-grid');
    const title = document.getElementById('cal-title');
    const loading = document.getElementById('cal-loading');
    const slotsSection = document.getElementById('slots-section');
    const slotsGrid = document.getElementById('slots-grid');
    const dateInput = document.getElementById('booking-date-input');
    const dateLabel = document.getElementById('selected-date-label');
    const submitBtn = document.getElementById('submit-btn');
    const archiveSearchBtn = document.getElementById('archive-search-btn');
    const archiveSearchQuery = document.getElementById('archive-search-query');
    const archiveSearchStatus = document.getElementById('archive-search-status');
    const archiveSearchResults = document.getElementById('archive-search-results');
    const archiveSelectedItems = document.getElementById('archive-selected-items');
    const selectedMaterialsInput = document.getElementById('selected-materials-json');
    const selectedMaterials = [];

    function pad(n) { return n < 10 ? '0' + n : '' + n; }

    async function fetchMonth(m, y) {
        grid.innerHTML = '';
        loading.classList.remove('hidden');
        try {
            const resp = await fetch('/api/calendar-data?month=' + m + '&year=' + y);
            calData = await resp.json();
            currentMonth = calData.month;
            currentYear = calData.year;
            renderCalendar();
        } catch(e) {
            grid.innerHTML = '<div class="col-span-7 text-center text-error py-8">Failed to load calendar.</div>';
        }
        loading.classList.add('hidden');
    }

    // Staff can bypass lead time — only check open days and blocked dates
    function isDateAvailable(dateStr, dow) {
        if (!calData) return false;
        if (!calData.open_days.includes(dow)) return false;
        if (calData.blocked_dates.includes(dateStr)) return false;
        // Past dates not allowed
        const today = new Date();
        today.setHours(0,0,0,0);
        const check = new Date(dateStr + 'T00:00:00');
        if (check < today) return false;
        // Check if all slots are individually blocked
            if (calData.closures.includes(dateStr)) return false;
            // Past dates not allowed
            const today = new Date();
            today.setHours(0,0,0,0);
            const check = new Date(dateStr + 'T00:00:00');
            if (check < today) return false;
            // Check if all slots are individually closed
            const slotClosures = (calData.closure_slots && calData.closure_slots[dateStr]) || [];
        if (slotBlocks.length > 0 && calData.slots.length > 0) {
            if (calData.slots.every(s => slotBlocks.includes(s.id))) return false;
        }
        return true;
    }

    function getDateStatus(dateStr) {
        if (!calData) return 'unavailable';
        const totalSlots = calData.slots.length;
        if (totalSlots === 0) return 'unavailable';
        const booked = calData.booked[dateStr] || {};
        const slotBlocks = (calData.blocked_slots && calData.blocked_slots[dateStr]) || [];
        let fullCount = 0, anyBooked = false;
        for (const slot of calData.slots) {
            if (slotBlocks.includes(slot.id)) { fullCount++; continue; }
            const cnt = booked[slot.id] || 0;
            if (cnt >= calData.max_per_slot) fullCount++;
            if (cnt > 0) anyBooked = true;
        }
        if (fullCount >= totalSlots) return 'full';
        if (anyBooked || slotBlocks.length > 0) return 'partial';
        return 'available';
    }

    function renderCalendar() {
        title.textContent = MONTHS[currentMonth - 1] + ' ' + currentYear;
        grid.innerHTML = '';
        for (let i = 0; i < calData.first_dow; i++) {
            const cell = document.createElement('div');
            cell.className = 'h-12';
            grid.appendChild(cell);
        }
        for (let day = 1; day <= calData.days_in_month; day++) {
            const dateStr = currentYear + '-' + pad(currentMonth) + '-' + pad(day);
            const dow = (calData.first_dow + day - 1) % 7;
            const available = isDateAvailable(dateStr, dow);
            const status = available ? getDateStatus(dateStr) : 'unavailable';

            const cell = document.createElement('button');
            cell.type = 'button';
            cell.textContent = day;
            cell.dataset.date = dateStr;

            let classes = 'h-12 rounded-lg text-sm font-bold transition-all relative ';
            if (!available || status === 'unavailable' || status === 'full') {
                classes += 'text-base-content/30 bg-base-200 cursor-not-allowed';
                if (status === 'full') classes += ' ring-1 ring-error/30';
            } else if (status === 'partial') {
                classes += 'bg-warning/20 text-warning-content hover:bg-warning/40 cursor-pointer ring-1 ring-warning/40';
            } else {
                classes += 'bg-success/20 text-success-content hover:bg-success/40 cursor-pointer ring-1 ring-success/40';
            }
            if (dateStr === selectedDate) classes += ' !ring-2 !ring-primary !bg-primary/20';
            cell.className = classes;

            if (available && status !== 'full') {
                cell.addEventListener('click', () => selectDate(dateStr));
            }

            if (available && status !== 'unavailable') {
                const dot = document.createElement('span');
                dot.className = 'absolute bottom-1 left-1/2 -translate-x-1/2 w-1.5 h-1.5 rounded-full ';
                if (status === 'full') dot.className += 'bg-error';
                else if (status === 'partial') dot.className += 'bg-warning';
                else dot.className += 'bg-success';
                cell.appendChild(dot);
            }
            grid.appendChild(cell);
        }
    }

    function selectDate(dateStr) {
        selectedDate = dateStr;
        dateInput.value = dateStr;
        renderCalendar();
        const parts = dateStr.split('-');
        const dt = new Date(parts[0], parts[1]-1, parts[2]);
        dateLabel.textContent = dt.toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
        renderSlots(dateStr);
        slotsSection.classList.remove('hidden');
        slotsSection.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function renderSlots(dateStr) {
        slotsGrid.innerHTML = '';
        const booked = calData.booked[dateStr] || {};
        const slotBlocks = (calData.blocked_slots && calData.blocked_slots[dateStr]) || [];
        for (const slot of calData.slots) {
            const isSlotBlocked = slotBlocks.includes(slot.id);
            const cnt = booked[slot.id] || 0;
            const isFull = isSlotBlocked || cnt >= calData.max_per_slot;
            const label = document.createElement('label');
            label.className = 'flex items-center gap-4 p-4 rounded-xl border transition-all cursor-pointer ';
            if (isFull) label.className += 'opacity-50 cursor-not-allowed bg-base-200 border-base-300';
            else label.className += 'hover:border-primary hover:bg-primary/5 border-base-300';
            const cb = document.createElement('input');
            cb.type = 'checkbox'; cb.name = 'slots[]'; cb.value = slot.id;
            cb.className = 'checkbox checkbox-primary'; cb.disabled = isFull;
            cb.addEventListener('change', updateSubmitState);
            const info = document.createElement('div');
            info.className = 'flex-1';
            info.innerHTML = '<div class="font-bold text-primary">' + escHtml(slot.label) + '</div><div class="text-xs opacity-60">' + escHtml(slot.time) + '</div>';
            const badge = document.createElement('span');
            if (isSlotBlocked) { badge.className = 'badge badge-error badge-sm font-bold'; badge.textContent = 'Blocked'; }
            else if (isFull) { badge.className = 'badge badge-error badge-sm font-bold'; badge.textContent = 'Full'; }
            else if (cnt > 0) { badge.className = 'badge badge-warning badge-sm font-bold'; badge.textContent = cnt + '/' + calData.max_per_slot; }
            else { badge.className = 'badge badge-success badge-sm font-bold'; badge.textContent = 'Open'; }
            label.appendChild(cb); label.appendChild(info); label.appendChild(badge);
            slotsGrid.appendChild(label);
        }
    }

    function updateSubmitState() {
        const hasResearcher = researcherMode === 'new' || document.getElementById('researcher-id-input').value;
        const hasDate = !!selectedDate;
        const hasSlots = slotsGrid.querySelectorAll('input[name="slots[]"]:checked').length > 0;
        submitBtn.disabled = !(hasResearcher && hasDate && hasSlots);
    }

    function escHtml(str) {
        const d = document.createElement('div');
        d.textContent = str;
        return d.innerHTML;
    }

    function addSelectedMaterial(item) {
        if (selectedMaterials.some((existing) => existing.id === item.id)) {
            return;
        }
        selectedMaterials.push(item);
        syncSelectedMaterials();
    }

    function removeSelectedMaterial(id) {
        const idx = selectedMaterials.findIndex((item) => item.id === id);
        if (idx >= 0) {
            selectedMaterials.splice(idx, 1);
            syncSelectedMaterials();
        }
    }

    function syncSelectedMaterials() {
        selectedMaterialsInput.value = JSON.stringify(selectedMaterials);
        archiveSelectedItems.innerHTML = '';

        if (selectedMaterials.length === 0) {
            archiveSelectedItems.innerHTML = '<div class="text-sm opacity-50 italic">No archive-map materials selected yet.</div>';
            return;
        }

        selectedMaterials.forEach((item) => {
            const row = document.createElement('div');
            row.className = 'rounded-xl border border-base-300 bg-base-100 px-4 py-3 flex items-center justify-between gap-3';
            row.innerHTML = '<div><div class="font-medium">' + escHtml(item.title) + '</div><div class="text-xs opacity-60">'
                + (item.identifier ? 'ID: ' + escHtml(item.identifier) + ' · ' : '')
                + (item.range_code ? 'Range ' + escHtml(item.range_code) : '')
                + (item.shelf_code ? ' · Shelf ' + escHtml(item.shelf_code) : '')
                + '</div></div>';

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'btn btn-ghost btn-xs';
            btn.textContent = 'Remove';
            btn.addEventListener('click', () => removeSelectedMaterial(item.id));
            row.appendChild(btn);
            archiveSelectedItems.appendChild(row);
        });
    }

    document.getElementById('cal-prev').addEventListener('click', () => {
        let m = currentMonth - 1, y = currentYear;
        if (m < 1) { m = 12; y--; }
        fetchMonth(m, y);
    });
    document.getElementById('cal-next').addEventListener('click', () => {
        let m = currentMonth + 1, y = currentYear;
        if (m > 12) { m = 1; y++; }
        fetchMonth(m, y);
    });
    document.querySelector('[name="research_purpose"]').addEventListener('input', updateSubmitState);

    archiveSearchBtn.addEventListener('click', async () => {
        const query = archiveSearchQuery.value.trim();
        archiveSearchResults.innerHTML = '';

        if (!query) {
            archiveSearchStatus.textContent = 'Enter a search query to find archive map items.';
            return;
        }

        archiveSearchStatus.textContent = 'Searching archive map...';

        try {
            const response = await fetch('/api/archive/search?q=' + encodeURIComponent(query) + '&per_page=10');
            const payload = await response.json();
            const rows = Array.isArray(payload.results) ? payload.results : [];

            if (rows.length === 0) {
                archiveSearchStatus.textContent = 'No map records matched this query.';
                return;
            }

            archiveSearchStatus.textContent = 'Found ' + rows.length + ' map records.';
            rows.forEach((row) => {
                const item = {
                    id: String(row.id || ''),
                    title: String(row.title || '(untitled)'),
                    identifier: String(row.identifier || ''),
                    range_code: String(row.range_code || ''),
                    shelf_code: String(row.shelf_code || ''),
                };

                const card = document.createElement('div');
                card.className = 'rounded-xl border border-base-300 bg-base-100 p-4 flex items-start justify-between gap-3';
                card.innerHTML = '<div><div class="font-bold">' + escHtml(item.title) + '</div><div class="text-xs opacity-60">'
                    + (item.identifier ? 'ID: ' + escHtml(item.identifier) + ' · ' : '')
                    + (item.range_code ? 'Range ' + escHtml(item.range_code) : '')
                    + (item.shelf_code ? ' · Shelf ' + escHtml(item.shelf_code) : '')
                    + '</div></div>';

                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'btn btn-primary btn-xs';
                btn.textContent = 'Add';
                btn.addEventListener('click', () => addSelectedMaterial(item));
                card.appendChild(btn);

                archiveSearchResults.appendChild(card);
            });
        } catch (error) {
            archiveSearchStatus.textContent = 'Archive map search failed. Please try again.';
        }
    });

    document.getElementById('staff-booking-form').addEventListener('submit', function(e) {
        if (researcherMode === 'existing' && !document.getElementById('researcher-id-input').value) {
            e.preventDefault(); alert('Please select a researcher.'); return;
        }
        if (researcherMode === 'new') {
            const fn = document.querySelector('[name="new_first_name"]').value.trim();
            const ln = document.querySelector('[name="new_last_name"]').value.trim();
            const em = document.querySelector('[name="new_email"]').value.trim();
            if (!fn || !ln || !em) { e.preventDefault(); alert('Please fill in the new researcher details.'); return; }
        }
        if (!selectedDate) { e.preventDefault(); alert('Please select a date.'); return; }
        const checked = slotsGrid.querySelectorAll('input[name="slots[]"]:checked');
        if (checked.length === 0) { e.preventDefault(); alert('Please select at least one time slot.'); return; }
    });

    // Start calendar at current month (staff can book soon — no lead time jump)
    const now = new Date();
    syncSelectedMaterials();
    fetchMonth(now.getMonth() + 1, now.getFullYear());
})();
</script>
