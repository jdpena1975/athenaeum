<div class="flex flex-col md:flex-row gap-6">
    <aside class="w-full md:w-64">
        <?php include __DIR__ . '/../../includes/admin_menu.php'; ?>
    </aside>

    <div class="flex-1 space-y-6 min-w-0">
        <div class="card bg-base-100 shadow-xl border border-base-200">
            <div class="card-body">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                    <h2 class="card-title text-2xl">Staff Calendar</h2>
                    <button class="btn btn-outline btn-sm gap-2" onclick="document.getElementById('ical-modal').showModal()">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                        Subscribe
                    </button>
                </div>
                <div id="calendar-wrapper">
                    <?php Flight::render('admin/calendar', [
                        'month' => $month,
                        'year' => $year,
                        'days_in_month' => $days_in_month,
                        'start_day' => $start_day,
                        'booked_slots' => $booked_slots,
                        'closure_dates' => $closure_dates,
                        'closure_info' => $closure_info ?? [],
                        'settings' => $settings,
                        'slot_booking_map' => $slot_booking_map ?? [],
                        'month_bookings' => $month_bookings ?? [],
                        'all_booking_slots' => $all_booking_slots ?? [],
                        'slot_labels' => $slot_labels ?? [],
                        'closure_slot_info' => $closure_slot_info ?? [],
                    ]); ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- iCal Subscribe Modal -->
<dialog id="ical-modal" class="modal modal-bottom sm:modal-middle">
    <div class="modal-box max-w-2xl">
        <form method="dialog"><button class="btn btn-sm btn-circle btn-ghost absolute right-4 top-4">✕</button></form>
        <h3 class="text-xl font-black mb-1">Subscribe to Calendar</h3>
        <p class="text-sm opacity-60 mb-5">Keep your calendar app in sync — approved and pending bookings update automatically.</p>

        <?php
            $proto    = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $host     = $_SERVER['HTTP_HOST'] ?? 'localhost:8000';
            $feed_url = $proto . '://' . $host . '/admin/calendar.ics?token=' . urlencode($ical_token ?? '');
            $webcal   = 'webcal://' . $host . '/admin/calendar.ics?token=' . urlencode($ical_token ?? '');
        ?>

        <!-- Feed URL copy box -->
        <div class="form-control mb-2">
            <label class="label py-0 mb-1"><span class="label-text font-bold text-xs uppercase tracking-widest">Your Personal Calendar Feed URL</span></label>
            <div class="join w-full">
                <input id="ical-url" type="text" readonly value="<?= htmlspecialchars($feed_url) ?>"
                       class="input input-bordered input-sm join-item flex-1 font-mono text-xs" />
                <button type="button" onclick="copyIcalUrl()" class="btn btn-sm join-item">
                    <svg id="copy-icon" xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" /></svg>
                    <span id="copy-label">Copy</span>
                </button>
            </div>
            <input id="ical-webcal" type="hidden" value="<?= htmlspecialchars($webcal) ?>" />
        </div>
        <div class="flex items-center gap-3 mb-6">
            <p class="text-xs opacity-50">This URL is personal and private — do not share it. If compromised, regenerate it below.</p>
            <button type="button" class="btn btn-xs btn-ghost text-error whitespace-nowrap"
                    hx-post="/admin/calendar/regenerate-token"
                    hx-target="#ical-url"
                    hx-swap="outerHTML"
                    hx-vals='{"csrf_token":"<?= htmlspecialchars(Auth::csrfToken()) ?>"}'
                    hx-confirm="This will invalidate your current feed URL. Any subscribed calendars will need to be updated. Continue?"
                    hx-on::after-request="updateWebcalLink()">
                Regenerate URL
            </button>
        </div>

        <!-- Per-client instructions tabs -->
        <div class="tabs tabs-boxed mb-4 bg-base-200 w-fit">
            <button type="button" class="tab tab-active" onclick="showIcalTab('outlook', this)">Outlook</button>
            <button type="button" class="tab" onclick="showIcalTab('apple', this)">Apple Calendar</button>
            <button type="button" class="tab" onclick="showIcalTab('google', this)">Google Calendar</button>
        </div>

        <!-- Outlook -->
        <div id="ical-tab-outlook" class="space-y-2 text-sm">
            <p class="font-bold">Outlook Desktop (Windows / Mac)</p>
            <ol class="list-decimal list-inside space-y-1 opacity-80">
                <li>Open Outlook and go to <strong>File → Account Settings → Account Settings…</strong></li>
                <li>Click the <strong>Internet Calendars</strong> tab, then <strong>New…</strong></li>
                <li>Paste the URL above and click <strong>Add</strong>.</li>
                <li>Give it a name (e.g. <em>Athenaeum Bookings</em>) and click <strong>OK → Close</strong>.</li>
                <li>Outlook will sync the calendar in the background. Refresh manually via right-click → <strong>Refresh</strong>.</li>
            </ol>
            <p class="font-bold mt-3">Outlook on the Web (Microsoft 365)</p>
            <ol class="list-decimal list-inside space-y-1 opacity-80">
                <li>In Outlook Web, click <strong>Add calendar</strong> (+ icon in the left panel).</li>
                <li>Choose <strong>Subscribe from web</strong>.</li>
                <li>Paste the URL above, give it a name, and click <strong>Import</strong>.</li>
            </ol>
        </div>

        <!-- Apple Calendar -->
        <div id="ical-tab-apple" class="hidden space-y-2 text-sm">
            <p class="font-bold">Apple Calendar (macOS)</p>
            <ol class="list-decimal list-inside space-y-1 opacity-80">
                <li>Open Apple Calendar and choose <strong>File → New Calendar Subscription…</strong></li>
                <li>Paste the URL above and click <strong>Subscribe</strong>.</li>
                <li>Set the <strong>Auto-refresh</strong> to <em>Every hour</em> or your preference, then click <strong>OK</strong>.</li>
            </ol>
            <p class="font-bold mt-3">Apple Calendar (iPhone / iPad)</p>
            <ol class="list-decimal list-inside space-y-1 opacity-80">
                <li>Go to <strong>Settings → Calendar → Accounts → Add Account → Other → Add Subscribed Calendar</strong>.</li>
                <li>Paste the URL above and tap <strong>Next → Save</strong>.</li>
                <li>The calendar appears under <em>Other</em> in the Calendar app.</li>
            </ol>
            <div class="alert alert-info text-xs mt-3 py-2">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                <span>You can also click the <strong>Quick Subscribe</strong> link:
                <a id="webcal-link" href="<?= htmlspecialchars($webcal) ?>" class="link link-primary font-bold">Open in Apple Calendar</a></span>
            </div>
        </div>

        <!-- Google Calendar -->
        <div id="ical-tab-google" class="hidden space-y-2 text-sm">
            <p class="font-bold">Google Calendar (Web)</p>
            <ol class="list-decimal list-inside space-y-1 opacity-80">
                <li>Open <a href="https://calendar.google.com" target="_blank" rel="noopener" class="link link-primary">Google Calendar</a> in your browser.</li>
                <li>Click the <strong>+</strong> next to <em>Other calendars</em> in the left sidebar.</li>
                <li>Choose <strong>From URL</strong>.</li>
                <li>Paste the URL above and click <strong>Add calendar</strong>.</li>
                <li>Google syncs the feed roughly every 12–24 hours (this is a Google limitation).</li>
            </ol>
            <div class="alert alert-warning text-xs mt-3 py-2">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                <span>Google Calendar does <strong>not</strong> support subscribing to calendars behind a login. The feed URL must be publicly accessible for Google to fetch it. If the app runs on a local network, this method won't work from Google.</span>
            </div>
        </div>

        <div class="modal-action mt-6">
            <a id="ics-download" href="<?= htmlspecialchars($feed_url) ?>" download="athenaeum-bookings.ics" class="btn btn-outline btn-sm">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
                Download .ics Snapshot
            </a>
            <form method="dialog"><button class="btn btn-sm">Close</button></form>
        </div>
    </div>
    <form method="dialog" class="modal-backdrop"><button>close</button></form>
</dialog>

<script>
function showIcalTab(name, btn) {
    ['outlook','apple','google'].forEach(t => {
        document.getElementById('ical-tab-' + t)?.classList.add('hidden');
    });
    document.getElementById('ical-tab-' + name)?.classList.remove('hidden');
    btn.closest('.tabs').querySelectorAll('.tab').forEach(b => b.classList.remove('tab-active'));
    btn.classList.add('tab-active');
}
function copyIcalUrl() {
    const url = document.getElementById('ical-url')?.value;
    if (!url) return;
    navigator.clipboard.writeText(url).then(() => {
        document.getElementById('copy-label').textContent = 'Copied!';
        setTimeout(() => document.getElementById('copy-label').textContent = 'Copy', 2000);
    });
}
function updateWebcalLink() {
    // After HTMX swaps in new ical-url, sync the webcal hidden field and all dependent links
    const newUrl = document.getElementById('ical-url')?.value ?? '';
    const webcalVal = document.getElementById('ical-webcal')?.value ?? '';
    const wl = document.getElementById('webcal-link');
    if (wl && webcalVal) wl.href = webcalVal;
    const dl = document.getElementById('ics-download');
    if (dl && newUrl) dl.href = newUrl;
}
</script>
