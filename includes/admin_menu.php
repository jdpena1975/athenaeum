<?php /* Shared Admin Sidebar Menu */ ?>
<?php
    $reqUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

    $archive_management_active = (
        str_starts_with($reqUri, '/admin/accessions') ||
        str_starts_with($reqUri, '/admin/finding-aids') ||
        str_starts_with($reqUri, '/admin/archive-map')
    );

    $research_management_active = (
        str_starts_with($reqUri, '/admin/calendar') ||
        str_starts_with($reqUri, '/admin/bookings') ||
        str_starts_with($reqUri, '/admin/researchers') ||
        str_starts_with($reqUri, '/admin/closures') ||
        str_starts_with($reqUri, '/admin/today-pulls')
    );

    $site_settings_active = str_starts_with($reqUri, '/admin/settings');

    $system_active = (
        str_starts_with($reqUri, '/admin/staff') ||
        str_starts_with($reqUri, '/admin/database') ||
        str_starts_with($reqUri, '/admin/audit-log') ||
        str_starts_with($reqUri, '/admin/system-health')
    );
?>
<ul class="menu bg-base-100 w-full rounded-box border border-base-200">
    <li class="menu-title">Admin Menu</li>
    <li><a href="/admin" class="<?= $reqUri === '/admin' ? 'active' : '' ?>">Dashboard</a></li>

    <?php if (in_array(Auth::role(), ['super_admin','staff_admin'])): ?>
    <li>
        <details <?= $archive_management_active ? 'open' : '' ?>>
            <summary>Archive Management</summary>
            <ul>
                <li><a href="/admin/accessions" class="<?= str_starts_with($reqUri, '/admin/accessions') ? 'active' : '' ?>">Accession Manager</a></li>
                <li><a href="/admin/archive-map" class="<?= str_starts_with($reqUri, '/admin/archive-map') ? 'active' : '' ?>">Archive Map Manager</a></li>
                <li><a href="/admin/finding-aids" class="<?= str_starts_with($reqUri, '/admin/finding-aids') ? 'active' : '' ?>">Finding Aid Manager</a></li>
                <li>
                    <details>
                        <summary>Import / Export</summary>
                        <ul>
                            <li><a href="/admin/archive-map/csv-template">Archive CSV Template</a></li>
                            <li><a href="/admin/archive-map/export/csv">Archive CSV Export</a></li>
                            <li><a href="/admin/archive-map/export/dacs">Archive DACS XML Export</a></li>
                        </ul>
                    </details>
                </li>
            </ul>
        </details>
    </li>
    <?php endif; ?>

    <li>
        <details <?= $research_management_active ? 'open' : '' ?>>
            <summary>Research Management</summary>
            <ul>
                <li><a href="/admin/calendar" class="<?= str_starts_with($reqUri, '/admin/calendar') ? 'active' : '' ?>">Calendar &amp; Schedule</a></li>
                <li><a href="/admin/bookings" class="<?= str_starts_with($reqUri, '/admin/bookings') ? 'active' : '' ?>">Bookings &amp; Requests</a></li>
                <li><a href="/admin/researchers" class="<?= str_starts_with($reqUri, '/admin/researchers') ? 'active' : '' ?>">Researcher Profiles</a></li>
                <li><a href="/admin/closures" class="<?= str_starts_with($reqUri, '/admin/closures') ? 'active' : '' ?>">Closures</a></li>
                <?php if (in_array(Auth::role(), ['super_admin','staff_admin'])): ?>
                <li><a href="/admin/bookings/export">Requests CSV Export</a></li>
                <?php endif; ?>
            </ul>
        </details>
    </li>

    <?php if (in_array(Auth::role(), ['super_admin','staff_admin'])): ?>
    <li>
        <details <?= $site_settings_active ? 'open' : '' ?>>
            <summary>Site Settings</summary>
            <ul>
                <li><a href="/admin/settings-general" class="<?= str_starts_with($reqUri, '/admin/settings-general') ? 'active' : '' ?>">General</a></li>
                <li><a href="/admin/settings-email" class="<?= str_starts_with($reqUri, '/admin/settings-email') ? 'active' : '' ?>">Email &amp; Security</a></li>
                <?php if (Auth::role() === 'super_admin'): ?>
                <li><a href="/admin/settings-policies" class="<?= str_starts_with($reqUri, '/admin/settings-policies') ? 'active' : '' ?>">Policies</a></li>
                <?php endif; ?>
            </ul>
        </details>
    </li>
    <?php endif; ?>

    <?php if (in_array(Auth::role(), ['super_admin','staff_admin'])): ?>
    <li>
        <details <?= $system_active ? 'open' : '' ?>>
            <summary>System</summary>
            <ul>
                <?php if (Auth::role() === 'super_admin'): ?>
                <li><a href="/admin/staff" class="<?= str_starts_with($reqUri, '/admin/staff') ? 'active' : '' ?>">Staff Accounts</a></li>
                <li><a href="/admin/database" class="<?= str_starts_with($reqUri, '/admin/database') ? 'active' : '' ?>">Database</a></li>
                <li><a href="/admin/audit-log" class="<?= str_starts_with($reqUri, '/admin/audit-log') ? 'active' : '' ?>">Activity Log</a></li>
                <?php endif; ?>
                <li><a href="/admin/system-health" class="<?= str_starts_with($reqUri, '/admin/system-health') ? 'active' : '' ?>">System Health</a></li>
            </ul>
        </details>
    </li>
    <?php endif; ?>
</ul>
