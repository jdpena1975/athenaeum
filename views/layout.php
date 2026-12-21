<!DOCTYPE html>
<html lang="en" data-theme="parchment">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= htmlspecialchars(Auth::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
    <title><?= htmlspecialchars($title ?? 'Athenaeum') ?></title>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <!-- Editorial typography -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=IBM+Plex+Sans:wght@400;500;600;700&family=Literata:wght@400;500&display=swap" rel="stylesheet">
    <!-- Tailwind CSS (Play CDN) -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['IBM Plex Sans', 'Arial', 'sans-serif'],
                        serif: ['Literata', 'Georgia', 'serif'],
                        mono: ['IBM Plex Mono', 'Consolas', 'monospace'],
                    },
                }
            }
        }
    </script>
    <!-- DaisyUI -->
    <link href="https://cdn.jsdelivr.net/npm/daisyui@4.10.2/dist/full.min.css" rel="stylesheet" type="text/css" />
    <!-- HTMX -->
    <script src="https://unpkg.com/htmx.org@1.9.11"></script>
    <script>
        document.addEventListener('htmx:configRequest', function (event) {
            var meta = document.querySelector('meta[name="csrf-token"]');
            if (!meta || !meta.content) {
                return;
            }

            event.detail.headers['X-CSRF-Token'] = meta.content;
            if (!event.detail.parameters.csrf_token) {
                event.detail.parameters.csrf_token = meta.content;
            }
        });
    </script>
    <style>
        /* Custom DaisyUI theme: parchment (editorial parchment palette). */
        [data-theme="parchment"] {
            color-scheme: light;
            --p: 61.6% 0.131 43;
            --pc: 97.5% 0.011 88;
            --s: 91.9% 0.017 93;
            --sc: 37.3% 0.012 92;
            --a: 68.1% 0.126 39;
            --ac: 98.1% 0.008 86;
            --n: 17.9% 0.01 94;
            --nc: 74.8% 0.018 88;
            --b1: 96.7% 0.013 92;
            --b2: 94.8% 0.013 89;
            --b3: 91.6% 0.017 93;
            --bc: 17.9% 0.01 94;
            --in: 63.4% 0.127 242;
            --inc: 97.2% 0.014 236;
            --su: 60.1% 0.096 148;
            --suc: 96.9% 0.012 152;
            --wa: 79.8% 0.112 84;
            --wac: 27.2% 0.036 83;
            --er: 51.1% 0.187 24;
            --erc: 96.8% 0.013 24;
            --rounded-box: 1rem;
            --rounded-btn: 0.75rem;
            --rounded-badge: 1.9rem;
            --animation-btn: 0.25s;
            --animation-input: 0.2s;
            --btn-focus-scale: 0.95;
            --border-btn: 1px;
            --tab-border: 1px;
            --tab-radius: 0.5rem;
        }

        html { scroll-behavior: smooth; }
        body {
            font-family: 'IBM Plex Sans', Arial, sans-serif;
            background-color: #f5f4ed;
            color: #141413;
        }
        .container {
            max-width: 1200px;
        }
        h1, h2, h3, h4, .card-title {
            font-family: 'Literata', Georgia, serif;
            font-weight: 500;
            letter-spacing: normal;
            line-height: 1.2;
            color: #141413;
        }
        p, li, label, .btn, .menu a, .label-text, input, textarea, select {
            font-family: 'IBM Plex Sans', Arial, sans-serif;
        }
        code, pre {
            font-family: 'IBM Plex Mono', Consolas, monospace;
        }
        .htmx-indicator { display: none; }
        .htmx-request .htmx-indicator { display: block; }
        .navbar:not(.bg-transparent) {
            background: color-mix(in oklab, #f5f4ed 90%, white 10%);
            border-bottom: 1px solid #e8e6dc;
            box-shadow: none;
        }
        .btn {
            border-radius: 12px;
            text-transform: none;
            font-weight: 500;
            box-shadow: #d1cfc5 0 0 0 1px;
        }
        .btn-primary {
            background: #c96442;
            border-color: #c96442;
            color: #faf9f5;
        }
        .btn-primary:hover {
            background: #b85737;
            border-color: #b85737;
        }
        .btn-primary:focus-visible,
        .btn-secondary:focus-visible,
        .btn-ghost:focus-visible,
        .btn-outline:focus-visible {
            outline: 2px solid #3898ec;
            outline-offset: 2px;
        }
        .btn-secondary {
            background: #e8e6dc;
            border-color: #d1cfc5;
            color: #4d4c48;
        }
        .btn-outline.btn-primary {
            background: transparent;
            border-color: #c96442;
            color: #c96442;
        }
        .btn-outline.btn-primary:hover {
            background: #c96442;
            border-color: #c96442;
            color: #faf9f5;
        }
        .btn.btn-disabled,
        .btn[disabled],
        .btn:disabled {
            background: #e8e6dc;
            border-color: #d1cfc5;
            color: #87867f;
            box-shadow: #d1cfc5 0 0 0 1px;
            opacity: 1;
        }
        .bg-primary .btn-primary,
        .text-primary-content .btn-primary,
        .bg-neutral .btn-primary,
        .text-neutral-content .btn-primary {
            background: #faf9f5;
            border-color: #f0eee6;
            color: #141413;
            box-shadow: #f0eee6 0 0 0 1px;
        }
        .bg-primary .btn-primary:hover,
        .text-primary-content .btn-primary:hover,
        .bg-neutral .btn-primary:hover,
        .text-neutral-content .btn-primary:hover {
            background: #e8e6dc;
            border-color: #d1cfc5;
            color: #141413;
        }
        .bg-primary .btn-outline.btn-primary,
        .text-primary-content .btn-outline.btn-primary,
        .bg-neutral .btn-outline.btn-primary,
        .text-neutral-content .btn-outline.btn-primary {
            background: transparent;
            border-color: #faf9f5;
            color: #faf9f5;
        }
        .bg-primary .btn-outline.btn-primary:hover,
        .text-primary-content .btn-outline.btn-primary:hover,
        .bg-neutral .btn-outline.btn-primary:hover,
        .text-neutral-content .btn-outline.btn-primary:hover {
            background: #faf9f5;
            border-color: #faf9f5;
            color: #141413;
        }
        .btn-ghost:hover {
            background: #e8e6dc;
            color: #141413;
        }
        .card {
            border: 1px solid #f0eee6;
            box-shadow: rgba(0, 0, 0, 0.05) 0 4px 24px;
        }
        .input, .select, .textarea {
            border-radius: 12px;
            border-color: #e8e6dc;
            background-color: #ffffff !important;
            color: #141413 !important;
        }
        .input:focus, .select:focus, .textarea:focus {
            border-color: #3898ec;
            outline: 2px solid color-mix(in srgb, #3898ec 25%, transparent);
            outline-offset: 0;
        }
        .footer {
            border-top: 1px solid #e8e6dc;
            background: #f5f4ed;
            color: #5e5d59;
        }
        .glass-panel {
            background: #faf9f5;
            backdrop-filter: blur(6px);
            border: 1px solid #f0eee6;
            box-shadow: rgba(0, 0, 0, 0.05) 0 4px 24px;
        }
    </style>
</head>
<?php $is_setup_page = (Flight::request()->url ?? '') === '/setup'; ?>
<body class="<?= !empty($full_bleed) ? 'h-screen overflow-hidden' : 'min-h-screen' ?> bg-base-200 flex flex-col">
    <!-- Premium Navbar -->
    <div class="navbar <?= !empty($full_bleed) ? 'bg-transparent absolute top-0 left-0 right-0 z-50 text-white' : 'bg-base-100/80 backdrop-blur-md shadow-sm border-b border-base-200 sticky top-0 z-50' ?> px-4 md:px-8 h-16">
        <div class="flex-1">
            <a href="/" class="flex items-center gap-3 group">
                <?php if (!empty($settings['site_logo_url'])): ?>
                    <img src="<?= htmlspecialchars($settings['site_logo_url']) ?>" alt="<?= htmlspecialchars($settings['site_title'] ?? 'Athenaeum') ?> logo" class="w-10 h-10 rounded-xl object-contain bg-white/90 p-1 shadow-md" />
                <?php else: ?>
                    <div class="w-10 h-10 bg-primary rounded-xl flex items-center justify-center text-primary-content shadow-lg shadow-primary/20 group-hover:rotate-12 transition-all">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z" /></svg>
                    </div>
                <?php endif; ?>
                <div class="flex flex-col leading-none">
                    <span class="text-lg font-black tracking-tighter uppercase whitespace-nowrap <?= !empty($full_bleed) ? 'text-white' : '' ?>"><?= htmlspecialchars($settings['site_title'] ?? 'Athenaeum') ?></span>
                    <span class="text-[10px] uppercase tracking-widest opacity-50 font-bold">Research Portal</span>
                </div>
            </a>
        </div>
        <div class="flex-none gap-4">
            <div class="menu menu-horizontal p-0 gap-2 font-bold text-sm">
                <?php if (Auth::isLoggedIn()): ?>
                    <?php if (Auth::role() === 'researcher'): ?>
                        <a href="/researcher/dashboard" class="btn btn-ghost btn-sm rounded-full hidden sm:flex">My Dashboard</a>
                        <?php if (($settings['internal_use_only'] ?? '0') !== '1'): ?>
                            <a href="/booking/request" class="btn btn-primary btn-sm rounded-full hidden sm:flex">Book Session</a>
                        <?php endif; ?>
                    <?php else: ?>
                        <a href="/admin" class="btn btn-ghost btn-sm rounded-full hidden sm:flex italic">Admin Suite</a>
                        <a href="/admin/archive-map" class="btn btn-ghost btn-sm rounded-full hidden sm:flex">Archive Map</a>
                        <a href="/admin/search" class="btn btn-ghost btn-sm btn-circle hidden sm:flex" title="Search">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                        </a>
                    <?php endif; ?>
                    
                    <div class="dropdown dropdown-end">
                        <label tabindex="0" class="btn btn-ghost btn-circle avatar placeholder">
                            <div class="bg-primary text-primary-content rounded-xl w-10 shadow-md">
                                <span class="text-xs font-black"><?= substr($_SESSION['user_name'] ?? 'U', 0, 1) ?></span>
                            </div>
                        </label>
                        <ul tabindex="0" class="mt-3 z-[1] p-2 shadow-2xl menu menu-sm dropdown-content bg-base-100 rounded-2xl w-52 border border-base-200">
                            <li class="menu-title px-4 py-3 border-b border-base-200 mb-2">
                                <span class="text-[10px] uppercase opacity-50 block mb-1">Signed in as</span>
                                <div class="font-bold text-base-content truncate"><?= htmlspecialchars($_SESSION['user_name'] ?? 'User') ?></div>
                                <div class="text-[10px] badge badge-outline mt-1 opacity-70"><?= strtoupper(Auth::role()) ?></div>
                            </li>
                            <?php if (Auth::role() === 'researcher'): ?>
                                <li><a href="/researcher/dashboard" class="py-3">Dashboard</a></li>
                            <?php else: ?>
                                <li><a href="/admin" class="py-3">Admin Dashboard</a></li>
                                <li><a href="/admin/archive-map" class="py-3">Archive Map Manager</a></li>
                                <li><a href="/admin/settings-general" class="py-3">Site Settings</a></li>
                                <?php if (in_array(Auth::role(), ['super_admin', 'staff_admin'])): ?>
                                    <li><a href="/admin/system-health" class="py-3">System Health</a></li>
                                <?php endif; ?>
                            <?php endif; ?>
                            <div class="divider my-0 opacity-50"></div>
                            <li><a href="/logout" class="text-error font-bold py-3">Logout</a></li>
                        </ul>
                    </div>
                <?php else: ?>
                    <?php if (!$is_setup_page): ?>
                        <a href="/login" class="btn btn-ghost btn-sm rounded-full px-6">Login</a>
                        <?php if (($settings['internal_use_only'] ?? '0') !== '1'): ?>
                            <a href="/policies" class="btn btn-primary btn-sm rounded-full px-6 shadow-lg shadow-primary/20">Book Session</a>
                        <?php endif; ?>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if (!empty($full_bleed)): ?>
    <main class="flex-1 flex flex-col">
        <?= $content ?>
    </main>
    <?php else: ?>
    <main class="flex-1 flex flex-col">
        <div class="container mx-auto p-4 flex-1 flex flex-col">
            <?= $content ?>
        </div>
    </main>
    <?php endif; ?>

    <footer class="footer footer-center p-4 <?= empty($full_bleed) ? 'bg-base-300 text-base-content' : 'bg-transparent absolute bottom-0 left-0 right-0 z-50 text-white' ?>">
        <aside>
            <?php
            $footerContact = array_filter([
                trim((string)($settings['institution_address'] ?? '')),
                trim((string)($settings['institution_phone'] ?? '')),
                trim((string)($settings['institution_email'] ?? '')),
            ]);
            ?>
            <p>© <?= date('Y') ?> - <?= htmlspecialchars($settings['site_title'] ?? 'Athenaeum') ?>.
            <?php if (!empty($footerContact)): ?>
                <br><span class="text-xs opacity-80"><?= htmlspecialchars(implode(' · ', $footerContact)) ?></span>
            <?php endif; ?>
            <br><span class="text-xs opacity-70">Site created by <a href="https://redportworkshop.com" target="_blank" rel="noopener" class="underline hover:text-primary">Redport Workshop</a>.</span></p>
        </aside>
    </footer>
</body>
</html>
<script>
// ── Suggest-alternative date picker helpers ───────────────────────
function loadSuggestSlots(bid, dateStr) {
    if (!dateStr) return;
    const container = document.getElementById('suggest-slots-' + bid);
    if (!container) return;
    container.innerHTML = '<span class="loading loading-spinner loading-xs"></span>';
    const parts = dateStr.split('-');
    fetch('/api/calendar-data?month=' + parseInt(parts[1]) + '&year=' + parseInt(parts[0]))
        .then(r => r.json())
        .then(data => {
            const dayOfWeek = new Date(dateStr + 'T12:00:00').getDay();
            container.innerHTML = '';
            if (!data.open_days.includes(dayOfWeek)) {
                container.innerHTML = '<p class="text-xs text-error">Archives are closed this day.</p>';
                return;
            }
            if (data.closures.includes(dateStr)) {
                container.innerHTML = '<p class="text-xs text-error">This date is fully closed.</p>';
                return;
            }
            const closureSlots = (data.closure_slots && data.closure_slots[dateStr]) || [];
            const booked       = (data.booked && data.booked[dateStr]) || {};
            if (!data.slots || !data.slots.length) {
                container.innerHTML = '<p class="text-xs opacity-40">No slots configured.</p>';
                return;
            }
            data.slots.forEach(slot => {
                const cnt  = booked[slot.id] || 0;
                const full = closureSlots.includes(slot.id) || cnt >= data.max_per_slot;
                const lbl  = document.createElement('label');
                lbl.className = 'flex items-center gap-2 text-xs ' + (full ? 'opacity-40 cursor-not-allowed' : 'cursor-pointer');
                const cb = document.createElement('input');
                cb.type = 'checkbox';
                cb.className = 'checkbox checkbox-xs';
                cb.name  = 'suggest_slot_cb_' + bid;
                cb.value = slot.label + (slot.time ? ' (' + slot.time + ')' : '');
                cb.disabled = full;
                lbl.append(cb, document.createTextNode(' ' + slot.label + (slot.time ? ' (' + slot.time + ')' : '') + (full ? ' — Full' : '')));
                container.appendChild(lbl);
            });
        })
        .catch(() => { container.innerHTML = '<p class="text-xs text-error">Could not load availability.</p>'; });
}
function composeSuggest(bid) {
    const dateEl   = document.getElementById('suggest-date-' + bid);
    const noteEl   = document.getElementById('suggest-note-' + bid);
    const hiddenEl = document.getElementById('suggest-suggestion-' + bid);
    if (!hiddenEl) return;
    const checks = document.querySelectorAll('[name="suggest_slot_cb_' + bid + '"]:checked');
    const lines  = [];
    if (dateEl && dateEl.value) {
        const d = new Date(dateEl.value + 'T12:00:00');
        lines.push('Suggested date: ' + d.toLocaleDateString('en-US', {weekday:'long', year:'numeric', month:'long', day:'numeric'}));
    }
    if (checks.length) {
        lines.push('Sessions: ' + Array.from(checks).map(c => c.value).join(', '));
    }
    if (noteEl && noteEl.value.trim()) lines.push(noteEl.value.trim());
    hiddenEl.value = lines.length ? lines.join('\n') : '(No specific date provided)';
}
</script>
