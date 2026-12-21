<?php
// public/index.php - Flight PHP Entry Point

// Auto-detect app root: works locally (files at ../) and on shared hosting (files at ../athenaeum/)
$_appRoot = file_exists(__DIR__ . '/../flight/Flight.php')
    ? realpath(__DIR__ . '/..')
    : realpath(__DIR__ . '/../athenaeum');
if (!$_appRoot || !file_exists($_appRoot . '/flight/Flight.php')) {
    die('App root not found. Check that flight/, includes/, and views/ are uploaded correctly.');
}
define('APP_ROOT', $_appRoot);
define('PUBLIC_ROOT', __DIR__);

require APP_ROOT . '/flight/Flight.php';
require APP_ROOT . '/includes/auth.php';
require APP_ROOT . '/includes/db_config.php';
require APP_ROOT . '/includes/db_migration_report.php';
require APP_ROOT . '/includes/BookingStatus.php';
require APP_ROOT . '/includes/ApiError.php';
require APP_ROOT . '/includes/AuditLogger.php';
require APP_ROOT . '/includes/StatusManager.php';
require APP_ROOT . '/includes/BookingStatusService.php';
require APP_ROOT . '/includes/Mailer.php';
require APP_ROOT . '/includes/NotificationService.php';
require APP_ROOT . '/archive-map/lib/archive_repository.php';
require APP_ROOT . '/archive-map/lib/archive_dacs_export.php';
require APP_ROOT . '/includes/modules/bootstrap.php';

Auth::init();

if (!db_config_exists()) {
    Flight::set('flight.views.path', APP_ROOT . '/views');

    Flight::route('GET /install', function() {
        $form = db_default_config();
        Flight::render('install', ['form' => $form]);
    });

    Flight::route('POST /install', function() {
        Auth::verifyCsrf();

        $data = Flight::request()->data;
        $form = [
            'driver' => (string)($data->driver ?? 'sqlite'),
            'path' => (string)($data->path ?? db_default_sqlite_path()),
            'host' => (string)($data->host ?? '127.0.0.1'),
            'port' => (string)($data->port ?? ''),
            'database' => (string)($data->database ?? ''),
            'username' => (string)($data->username ?? ''),
            'password' => (string)($data->password ?? ''),
        ];
        $form = db_validate_config($form);
        $action = (string)($data->install_action ?? 'test');

        try {
            $pdo = db_connect_with_config($form);
            if ($action === 'install') {
                db_save_config($form);
                require APP_ROOT . '/includes/db.php';
                file_put_contents(db_install_lock_path(), date('c') . PHP_EOL, LOCK_EX);
                Flight::redirect('/setup');
                return;
            }

            Flight::render('install', [
                'form' => $form,
                'success' => 'Connection test succeeded. You can now save and initialize this database.',
            ]);
        } catch (Throwable $e) {
            Flight::render('install', [
                'form' => $form,
                'error' => 'Connection failed: ' . $e->getMessage(),
            ]);
        }
    });

    Flight::route('*', function() {
        Flight::redirect('/install');
        return false;
    });

    Flight::start();
    return;
}

// Register Database
$pdo = require APP_ROOT . '/includes/db.php';
Flight::map('db', function() use ($pdo) { return $pdo; });
Flight::map('bookingStatusService', function() use ($pdo) {
    static $service = null;
    if ($service === null) {
        $service = new BookingStatusService($pdo, new StatusManager(), new AuditLogger($pdo));
    }
    return $service;
});
Flight::map('notifications', function() use ($pdo) {
    static $svc = null;
    if ($svc === null) {
        $svc = new NotificationService($pdo, new Mailer(Flight::getSettings()), Flight::getSettings());
    }
    return $svc;
});

// Register and boot modular kernel (non-breaking foundation for phased extraction)
$moduleManager = loadPortalModuleManager(APP_ROOT);
$moduleManager->registerAll();
$moduleManager->runMigrations($pdo);
Flight::set('modules.meta', $moduleManager->metadata());
$moduleManager->bootAll();

// Configure Views Path
Flight::set('flight.views.path', APP_ROOT . '/views');

// Settings cache
$_settings_cache = null;
Flight::map('getSettings', function() use (&$_settings_cache) {
    if ($_settings_cache !== null) return $_settings_cache;
    $stmt = Flight::db()->query("SELECT key, value FROM site_settings");
    $_settings_cache = [];
    while ($row = $stmt->fetch()) {
        $_settings_cache[$row['key']] = $row['value'];
    }
    return $_settings_cache;
});

// Apply timezone from settings
$_tz_settings = Flight::getSettings();
date_default_timezone_set($_tz_settings['timezone'] ?? 'America/Chicago');

// Helper for rendering with layout
Flight::map('renderLayout', function($template, $data = []) {
    $settings = Flight::getSettings();
    $data['settings'] = $settings;
    $data['user'] = [
        'isLoggedIn' => Auth::isLoggedIn(),
        'role' => Auth::role(),
        'name' => $_SESSION['user_name'] ?? ''
    ];
    Flight::render($template, $data, 'content');
    Flight::render('layout', $data);
});

// ── Security Headers ──────────────────────────────────────────────
Flight::before('start', function() {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
});

// ── CSRF check on all POST requests ──────────────────────────────
Flight::before('start', function() {
    if (Flight::request()->method === 'POST') {
        Auth::verifyCsrf();
    }
});

// ── Session idle-timeout ──────────────────────────────────────────
Flight::before('start', function() {
    $settings = Flight::getSettings();
    Auth::checkTimeout((int)($settings['session_timeout_minutes'] ?? 120));
});

// ── Admin route authentication guard ─────────────────────────────
// Enforced in before('start') because Flight v3 checks method-specific
// routes (GET/POST) before wildcard-method routes like Flight::route('/admin*').
Flight::before('start', function() {
    $path = parse_url((string)(Flight::request()->url ?? '/'), PHP_URL_PATH) ?: '/';
    if (($path === '/admin' || str_starts_with($path, '/admin/')) && $path !== '/admin/calendar.ics') {
        Auth::requireRole(['super_admin', 'staff_admin', 'staff_view']);
    }
});

// ── Policy version gate ───────────────────────────────────────────
Flight::before('start', function() {
    if (!Auth::isLoggedIn()) {
        return;
    }

    // Policy acceptance is only required for researchers.
    // Staff and admin roles manage the archive — they are not subject to visitor terms.
    $actorRole = Auth::role();
    if ($actorRole !== 'researcher') {
        return;
    }

    $path = parse_url((string)(Flight::request()->url ?? '/'), PHP_URL_PATH) ?: '/';
    $allowed = ['/policies', '/policies/accept', '/logout', '/setup'];
    if (in_array($path, $allowed, true)) {
        return;
    }

    $settings = Flight::getSettings();
    $requiredVersion = currentPolicyVersion($settings);
    $db = Flight::db();
    if (!userNeedsPolicyAcceptance($db, (string)Auth::user(), $requiredVersion)) {
        return;
    }

    $_SESSION['post_policy_redirect'] = $path;

    if (str_starts_with($path, '/api/')) {
        respondStandardError('unauthorized', 'Policy re-acceptance is required.', 403, [
            'policy_version_required' => $requiredVersion,
        ]);
        exit;
    }

    Flight::redirect('/policies?required=1');
    exit;
});


// ── Load Shared Helpers & Lazy-Load Module Routes by URL Prefix ──
require APP_ROOT . '/includes/helpers.php';
require APP_ROOT . '/modules/Core/routes_public.php';

$_reqPath = parse_url(Flight::request()->url ?? '/', PHP_URL_PATH) ?: '/';

if (
    str_starts_with($_reqPath, '/booking') ||
    str_starts_with($_reqPath, '/researcher') ||
    str_starts_with($_reqPath, '/api/')
) {
    require APP_ROOT . '/modules/Core/routes_researcher.php';
}

if (
    str_starts_with($_reqPath, '/admin') ||
    str_starts_with($_reqPath, '/researcher/bookings/notes')
) {
    require APP_ROOT . '/modules/Core/routes_admin.php';
}

if (
    str_starts_with($_reqPath, '/admin/archive-map') ||
    str_starts_with($_reqPath, '/api/archive')
) {
    require APP_ROOT . '/modules/ArchiveMap/routes.php';
}

if (str_starts_with($_reqPath, '/admin/finding-aids')) {
    require APP_ROOT . '/modules/FindingAid/routes.php';
}

if (str_starts_with($_reqPath, '/admin/accessions')) {
    require APP_ROOT . '/modules/Accession/routes.php';
}

// Start Flight
Flight::start();
