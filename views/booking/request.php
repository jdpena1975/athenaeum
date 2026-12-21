<div class="max-w-5xl mx-auto py-8 px-4">
    <div class="mb-8">
        <h1 class="text-4xl font-black tracking-tight mb-2">Request a Research Visit</h1>
        <p class="text-lg opacity-70">Select an available date and time slot, then describe your research needs.</p>
    </div>

    <?php if (isset($error)): ?>
        <div class="alert alert-error mb-6 shadow-lg">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
            <span><?= htmlspecialchars($error) ?></span>
        </div>
    <?php endif; ?>

    <form method="POST" action="/booking/submit" id="booking-form">
        <?= Auth::csrfField() ?>

        <!-- Calendar Section -->
        <div class="card bg-base-100 shadow-xl border border-base-200 mb-6">
            <div class="card-body">
                <h2 class="card-title text-xl mb-4">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                    Select Date
                </h2>

                <!-- Calendar Widget -->
                <div id="calendar-widget">
                    <!-- Header -->
                    <div class="flex items-center justify-between mb-4">
                        <button type="button" id="cal-prev" class="btn btn-ghost btn-sm btn-circle">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" /></svg>
                        </button>
                        <h3 id="cal-title" class="text-lg font-bold"></h3>
                        <button type="button" id="cal-next" class="btn btn-ghost btn-sm btn-circle">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                        </button>
                    </div>

                    <!-- Day Headers -->
                    <div class="grid grid-cols-7 text-center text-xs font-bold uppercase tracking-widest opacity-50 mb-2">
                        <div>Sun</div><div>Mon</div><div>Tue</div><div>Wed</div><div>Thu</div><div>Fri</div><div>Sat</div>
                    </div>

                    <!-- Calendar Grid -->
                    <div id="cal-grid" class="grid grid-cols-7 gap-1">
                        <!-- JS fills this -->
                    </div>

                    <!-- Loading -->
                    <div id="cal-loading" class="flex justify-center py-12 hidden">
                        <span class="loading loading-spinner loading-lg text-primary"></span>
                    </div>

                    <!-- Legend -->
                    <div class="flex flex-wrap gap-4 mt-4 text-xs opacity-70">
                        <span class="flex items-center gap-1"><span class="w-3 h-3 rounded bg-success inline-block"></span> Available</span>
                        <span class="flex items-center gap-1"><span class="w-3 h-3 rounded bg-warning inline-block"></span> Partially booked</span>
                        <span class="flex items-center gap-1"><span class="w-3 h-3 rounded bg-error inline-block"></span> Fully booked</span>
                        <span class="flex items-center gap-1"><span class="w-3 h-3 rounded bg-base-300 inline-block"></span> Unavailable</span>
                    </div>
                </div>

                <input type="hidden" name="booking_date" id="booking-date-input" value="" />
            </div>
        </div>

        <!-- Time Slots Section (hidden until date selected) -->
        <div id="slots-section" class="card bg-base-100 shadow-xl border border-base-200 mb-6 hidden">
            <div class="card-body">
                <h2 class="card-title text-xl mb-2">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    Select Time Slot(s) for <span id="selected-date-label" class="text-primary"></span>
                </h2>
                <p class="text-sm opacity-60 mb-4">Choose one or more available sessions.</p>
                <div id="slots-grid" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <!-- JS fills this -->
                </div>
            </div>
        </div>

        <!-- Research Details Section -->
        <div class="card bg-base-100 shadow-xl border border-base-200 mb-6">
            <div class="card-body">
                <h2 class="card-title text-xl mb-4">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                    Research Details
                </h2>

                <div class="form-control mb-4">
                    <label class="label"><span class="label-text font-bold">Research Purpose <span class="text-error">*</span></span></label>
                    <textarea name="research_purpose" required class="textarea textarea-bordered h-28" placeholder="Briefly describe your research goals and what you hope to find..."></textarea>
                </div>

                <div class="form-control">
                    <label class="label"><span class="label-text font-bold">Specific Materials Requested</span></label>
                    <textarea name="specific_materials" class="textarea textarea-bordered h-28" placeholder="Are there specific collections, finding aids, box numbers, or record groups you need?"></textarea>
                </div>

                <div class="mt-6 rounded-2xl border border-base-300 bg-base-200/40 p-5 space-y-4">
                    <div>
                        <h3 class="text-lg font-black text-primary">Archive Map Pull List</h3>
                        <p class="text-sm opacity-70">Search the Archive Map and attach specific items to this request.</p>
                    </div>

                    <div class="flex flex-col md:flex-row gap-3">
                        <input type="text" id="archive-search-query" class="input input-bordered flex-1" placeholder="Search titles, identifiers, ranges, shelves, or boxes" />
                        <button type="button" id="archive-search-btn" class="btn btn-primary">Search Archive Map</button>
                    </div>

                    <div id="archive-search-status" class="text-sm opacity-60"></div>
                    <div id="archive-search-results" class="grid grid-cols-1 gap-3"></div>

                    <div>
                        <div class="text-xs uppercase tracking-widest font-bold opacity-40 mb-2">Selected pull items</div>
                        <div id="archive-selected-items" class="space-y-2"></div>
                    </div>

                    <div class="form-control">
                        <label class="label"><span class="label-text font-bold">If not found in Archive Map</span></label>
                        <textarea name="archive_map_notes" class="textarea textarea-bordered h-24" placeholder="Describe items or collections you still need even if they were not found in the map."></textarea>
                    </div>

                    <input type="hidden" name="selected_materials_json" id="selected-materials-json" value="[]" />
                </div>
            </div>
        </div>

        <!-- Submit -->
        <div class="flex justify-end">
            <button type="submit" id="submit-btn" disabled class="btn btn-primary btn-lg rounded-full px-12 shadow-xl shadow-primary/20">
                Submit Request
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 ml-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" /></svg>
            </button>
        </div>
    </form>
</div>

<script>
(function() {
    const MONTHS = ['January','February','March','April','May','June','July','August','September','October','November','December'];

    let calData = null;
    let currentMonth = null;
    let currentYear = null;
    let selectedDate = null;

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

    function todayStr() {
        const d = new Date();
        return d.getFullYear() + '-' + pad(d.getMonth()+1) + '-' + pad(d.getDate());
    }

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

    function isDateAvailable(dateStr, dow) {
        if (!calData) return false;
        // Not an open day
        if (!calData.open_days.includes(dow)) return false;
        // Fully blocked (entire day)
        if (calData.blocked_dates.includes(dateStr)) return false;
        // Before lead time
        const today = new Date();
        today.setHours(0,0,0,0);
        const lead = new Date(today);
        lead.setDate(lead.getDate() + calData.lead_time_days);
        const check = new Date(dateStr + 'T00:00:00');
        if (check < lead) return false;
        // Check if all slots are blocked individually
        const slotBlocks = (calData.blocked_slots && calData.blocked_slots[dateStr]) || [];
        if (slotBlocks.length > 0 && calData.slots.length > 0) {
            const allBlocked = calData.slots.every(s => slotBlocks.includes(s.id));
            if (allBlocked) return false;
        }
        return true;
    }

    function getDateStatus(dateStr) {
        // Returns: 'available', 'partial', 'full', 'unavailable'
        if (!calData) return 'unavailable';
        const totalSlots = calData.slots.length;
        if (totalSlots === 0) return 'unavailable';
        const booked = calData.booked[dateStr] || {};
        const slotBlocks = (calData.blocked_slots && calData.blocked_slots[dateStr]) || [];
        let fullCount = 0;
        let anyBooked = false;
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

        // Empty cells before first day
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
                if (status === 'full') {
                    classes += ' ring-1 ring-error/30';
                }
            } else if (status === 'partial') {
                classes += 'bg-warning/20 text-warning-content hover:bg-warning/40 cursor-pointer ring-1 ring-warning/40';
            } else {
                classes += 'bg-success/20 text-success-content hover:bg-success/40 cursor-pointer ring-1 ring-success/40';
            }

            if (dateStr === selectedDate) {
                classes += ' !ring-2 !ring-primary !bg-primary/20';
            }

            cell.className = classes;

            if (available && status !== 'full') {
                cell.addEventListener('click', () => selectDate(dateStr));
            }

            // Dot indicator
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

        // Re-render to update selection highlight
        renderCalendar();

        // Format date for display
        const parts = dateStr.split('-');
        const dt = new Date(parts[0], parts[1]-1, parts[2]);
        dateLabel.textContent = dt.toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });

        // Render slots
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
            if (isFull) {
                label.className += 'opacity-50 cursor-not-allowed bg-base-200 border-base-300';
            } else {
                label.className += 'hover:border-primary hover:bg-primary/5 border-base-300';
            }

            const cb = document.createElement('input');
            cb.type = 'checkbox';
            cb.name = 'slots[]';
            cb.value = slot.id;
            cb.className = 'checkbox checkbox-primary';
            cb.disabled = isFull;
            cb.addEventListener('change', updateSubmitState);

            const info = document.createElement('div');
            info.className = 'flex-1';
            info.innerHTML = '<div class="font-bold text-primary">' + escHtml(slot.label) + '</div>'
                + '<div class="text-xs opacity-60">' + escHtml(slot.time) + '</div>';

            const badge = document.createElement('span');
            if (isSlotBlocked) {
                badge.className = 'badge badge-error badge-sm font-bold';
                badge.textContent = 'Blocked';
            } else if (isFull) {
                badge.className = 'badge badge-error badge-sm font-bold';
                badge.textContent = 'Full';
            } else if (cnt > 0) {
                badge.className = 'badge badge-warning badge-sm font-bold';
                badge.textContent = cnt + '/' + calData.max_per_slot;
            } else {
                badge.className = 'badge badge-success badge-sm font-bold';
                badge.textContent = 'Open';
            }

            label.appendChild(cb);
            label.appendChild(info);
            label.appendChild(badge);
            slotsGrid.appendChild(label);
        }
    }

    function updateSubmitState() {
        const checked = slotsGrid.querySelectorAll('input[name="slots[]"]:checked');
        const hasPurpose = document.querySelector('[name="research_purpose"]').value.trim().length > 0;
        submitBtn.disabled = !(selectedDate && checked.length > 0);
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

    // Event listeners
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
                    title: String(row.item_title || row.title || '(untitled)'),
                    identifier: String(row.reference_code || row.identifier || ''),
                    range_code: String(row.range_code || ''),
                    shelf_code: String(row.shelf_code || ''),
                    container_id: String(row.container_id || ''),
                    restricted: Number(row.restricted || 0) === 1,
                };

                const card = document.createElement('div');
                card.className = 'rounded-xl border border-base-300 bg-base-100 p-4 flex items-start justify-between gap-3';
                card.innerHTML = '<div><div class="font-bold flex flex-wrap items-center gap-2">'
                    + escHtml(item.title)
                    + (item.restricted ? '<span class="badge badge-error badge-xs font-bold">RESTRICTED</span>' : '')
                    + '</div><div class="text-xs opacity-60">'
                    + (item.identifier ? 'Ref: ' + escHtml(item.identifier) + ' · ' : '')
                    + (item.container_id ? escHtml(item.container_id) + ' · ' : '')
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

    // Form validation
    document.getElementById('booking-form').addEventListener('submit', function(e) {
        if (!selectedDate) { e.preventDefault(); alert('Please select a date.'); return; }
        const checked = slotsGrid.querySelectorAll('input[name="slots[]"]:checked');
        if (checked.length === 0) { e.preventDefault(); alert('Please select at least one time slot.'); return; }
    });

    // Initial load: jump to first available month (lead_time_days from now)
    function init() {
        const today = new Date();
        // Start from the month containing the first bookable date
        const first = new Date(today);
        first.setDate(first.getDate() + 10); // use 10 as default, will adjust after first fetch
        fetchMonth(first.getMonth() + 1, first.getFullYear());
    }

    syncSelectedMaterials();
    init();
})();
</script>
