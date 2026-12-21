<?php
// includes/db.php - SQLite Connection & Auto-Installer

require_once __DIR__ . '/db_config.php';

if (!function_exists('db_connection_driver')) {
    function db_connection_driver(PDO $pdo): string
    {
        return strtolower((string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME));
    }
}

if (!function_exists('db_upsert_site_setting')) {
    function db_upsert_site_setting(PDO $pdo, string $key, string $value): void
    {
        $driver = db_connection_driver($pdo);
        if ($driver === 'pgsql') {
            $stmt = $pdo->prepare("INSERT INTO site_settings (key, value) VALUES (?, ?) ON CONFLICT (key) DO UPDATE SET value = EXCLUDED.value");
            $stmt->execute([$key, $value]);
            return;
        }

        if ($driver === 'mysql') {
            $stmt = $pdo->prepare("INSERT INTO site_settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)");
            $stmt->execute([$key, $value]);
            return;
        }

        $stmt = $pdo->prepare("INSERT OR REPLACE INTO site_settings (key, value) VALUES (?, ?)");
        $stmt->execute([$key, $value]);
    }
}

if (!function_exists('db_initialize_non_sqlite')) {
    function db_initialize_non_sqlite(PDO $pdo, string $driver): void
    {
        $isPg = $driver === 'pgsql';
        $autoId = $isPg ? 'BIGSERIAL PRIMARY KEY' : 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY';
        $boolType = $isPg ? 'SMALLINT' : 'TINYINT(1)';
        $textType = $isPg ? 'TEXT' : 'TEXT';

        $pdo->exec("CREATE TABLE IF NOT EXISTS profiles (
            id VARCHAR(64) PRIMARY KEY,
            email VARCHAR(255) UNIQUE NOT NULL,
            name_prefix VARCHAR(32),
            first_name VARCHAR(255) NOT NULL DEFAULT '',
            last_name VARCHAR(255) NOT NULL DEFAULT '',
            phone VARCHAR(64),
            affiliation {$textType},
            password_hash {$textType} NOT NULL,
            role VARCHAR(32) NOT NULL DEFAULT 'staff_view',
            ical_token VARCHAR(128),
            policies_accepted_at TIMESTAMP NULL,
            policies_agreed_version INTEGER,
            deactivated_at TIMESTAMP NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS bookings (
            id VARCHAR(64) PRIMARY KEY,
            user_id VARCHAR(64),
            name_prefix VARCHAR(32),
            first_name VARCHAR(255) NOT NULL,
            last_name VARCHAR(255) NOT NULL,
            email VARCHAR(255) NOT NULL,
            phone VARCHAR(64),
            affiliation {$textType},
            research_purpose {$textType},
            specific_materials {$textType},
            status VARCHAR(32) NOT NULL DEFAULT 'PENDING',
            actioned_at TIMESTAMP NULL,
            actioned_by VARCHAR(64),
            actioned_by_name VARCHAR(255),
            internal_notes {$textType},
            researcher_notes {$textType},
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS booking_slots (
            id {$autoId},
            booking_id VARCHAR(64) NOT NULL,
            booking_date DATE NOT NULL,
            slot VARCHAR(255) NOT NULL
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS closures (
            id {$autoId},
            closure_date DATE NOT NULL,
            slot VARCHAR(255),
            reason {$textType},
            label {$textType},
            staff_only {$boolType} NOT NULL DEFAULT 0
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS site_settings (
            key VARCHAR(191) PRIMARY KEY,
            value {$textType} NOT NULL
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS booking_notes (
            id {$autoId},
            booking_id VARCHAR(64) NOT NULL,
            content {$textType} NOT NULL,
            note_type VARCHAR(64) NOT NULL DEFAULT 'communication',
            author_id VARCHAR(64),
            author_name VARCHAR(255) NOT NULL DEFAULT 'System',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS audit_log (
            id {$autoId},
            actor_id VARCHAR(64),
            actor_name VARCHAR(255) NOT NULL DEFAULT 'System',
            action VARCHAR(191) NOT NULL,
            target_type VARCHAR(64),
            target_id VARCHAR(128),
            detail {$textType},
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS schema_version (
            id INTEGER PRIMARY KEY,
            version INTEGER NOT NULL,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS login_attempts (
            id {$autoId},
            email VARCHAR(255),
            ip_address VARCHAR(64),
            attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS password_resets (
            id {$autoId},
            user_id VARCHAR(64) NOT NULL,
            token_hash VARCHAR(64) NOT NULL,
            expires_at TIMESTAMP NOT NULL,
            used_at TIMESTAMP NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS notification_log (
            id {$autoId},
            booking_id VARCHAR(64),
            event VARCHAR(191) NOT NULL,
            recipient_email VARCHAR(255) NOT NULL,
            subject {$textType},
            success {$boolType} NOT NULL DEFAULT 0,
            sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS module_migrations (
            module_id VARCHAR(191) NOT NULL,
            migration_file VARCHAR(255) NOT NULL,
            applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (module_id, migration_file)
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS finding_aids (
            id {$autoId},
            identifier VARCHAR(255),
            title {$textType} NOT NULL,
            creator {$textType},
            date_expression {$textType},
            extent {$textType},
            abstract {$textType},
            biographical_history {$textType},
            scope_content {$textType},
            arrangement {$textType},
            access_restrictions {$textType},
            use_restrictions {$textType},
            preferred_citation {$textType},
            repository_name {$textType},
            language_note {$textType},
            finding_aid_text {$textType},
            source_filename {$textType},
            ingest_status VARCHAR(32) NOT NULL DEFAULT 'draft',
            created_by VARCHAR(64),
            updated_by VARCHAR(64),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS finding_aid_components (
            id {$autoId},
            finding_aid_id BIGINT NOT NULL,
            parent_component_id BIGINT,
            component_level VARCHAR(64) NOT NULL DEFAULT 'series',
            component_code VARCHAR(255),
            title {$textType} NOT NULL,
            date_expression {$textType},
            extent {$textType},
            scope_content {$textType},
            arrangement_note {$textType},
            archive_record_id BIGINT,
            range_code VARCHAR(255),
            shelf_code VARCHAR(255),
            section_label VARCHAR(255),
            container_label VARCHAR(255),
            folder_label VARCHAR(255),
            sort_order INTEGER NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS finding_aid_component_boxes (
            id {$autoId},
            finding_aid_component_id BIGINT NOT NULL,
            archive_record_id BIGINT,
            range_code VARCHAR(255),
            shelf_code VARCHAR(255),
            section_label VARCHAR(255),
            container_label VARCHAR(255),
            folder_label VARCHAR(255),
            note {$textType},
            sort_order INTEGER NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        $defaults = [
            ['site_title', 'Athenaeum'],
            ['site_logo_url', ''],
            ['institution_address', ''],
            ['institution_phone', ''],
            ['institution_email', ''],
            ['hero_title', 'Schedule Your Research Visit'],
            ['hero_description', 'Explore our curated collections by reserving a dedicated research session. Our archivists are here to help you uncover the stories of the past.'],
            ['hero_image_url', 'https://images.unsplash.com/photo-1507842217343-583bb7270b66?auto=format&fit=crop&q=80&w=2000'],
            ['lead_time_days', '10'],
            ['lead_time_hours', '240'],
            ['max_advance_days', '90'],
            ['operating_hours', '8:00 AM - 5:00 PM'],
            ['max_researchers_per_slot', '1'],
            ['daily_capacity', '1'],
            ['max_materials_per_booking', '25'],
            ['max_open_bookings_per_researcher', '5'],
            ['cancel_cutoff_hours', '24'],
            ['internal_use_only', '0'],
            ['internal_use_notice', 'Public online booking is currently paused. Please contact the archives directly to schedule a research visit.'],
            ['public_catalog_enabled', '1'],
            ['public_hide_restricted', '0'],
            ['default_building_code', ''],
            ['default_room_code', ''],
            ['print_include_missing_report', '1'],
            ['print_footer_note', ''],
            ['policy_version', '1'],
            ['booking_slots_json', '[]'],
            ['open_days', json_encode([1, 2, 3, 4, 5])],
            ['timezone', 'America/Chicago'],
            ['session_timeout_minutes', '120'],
            ['password_min_length', '8'],
            ['password_require_uppercase', '0'],
            ['password_require_lowercase', '0'],
            ['password_require_number', '0'],
            ['password_require_symbol', '0'],
            ['email_from', ''],
            ['email_from_name', ''],
            ['email_admin', ''],
            ['email_method', 'php_mail'],
            ['smtp_host', ''],
            ['smtp_port', '587'],
            ['smtp_user', ''],
            ['smtp_password', ''],
            ['smtp_encryption', 'tls'],
            ['notify_booking_submitted', '1'],
            ['notify_admin_new_booking', '1'],
            ['notify_booking_approved', '1'],
            ['notify_booking_denied', '1'],
            ['notify_booking_suggested', '1'],
            ['notify_booking_cancelled', '1'],
            ['notify_booking_reschedule', '1'],
        ];
        foreach ($defaults as $row) {
            $check = $pdo->prepare('SELECT 1 FROM site_settings WHERE key = ?');
            $check->execute([$row[0]]);
            if (!$check->fetchColumn()) {
                db_upsert_site_setting($pdo, $row[0], $row[1]);
            }
        }

        $schemaCheck = $pdo->query('SELECT COUNT(*) FROM schema_version')->fetchColumn();
        if ((int)$schemaCheck === 0) {
            $pdo->exec('INSERT INTO schema_version (id, version, updated_at) VALUES (1, 1, CURRENT_TIMESTAMP)');
        }

        $adminCheck = $pdo->query("SELECT COUNT(*) FROM profiles WHERE role IN ('super_admin','staff_admin')")->fetchColumn();
        if ((int)$adminCheck === 0) {
            db_upsert_site_setting($pdo, 'needs_setup', '1');
        }
    }
}

$db_config = db_load_config();
if (($db_config['driver'] ?? 'sqlite') !== 'sqlite') {
    try {
        $pdo = db_connect_with_config($db_config);
        db_initialize_non_sqlite($pdo, db_connection_driver($pdo));
    } catch (PDOException $e) {
        die('Database Connection Error: ' . htmlspecialchars($e->getMessage()));
    }
    return $pdo;
}

$db_file = (string)($db_config['path'] ?? (__DIR__ . '/../data/database.sqlite'));
$db_dir  = dirname($db_file);
if (!is_dir($db_dir)) {
    mkdir($db_dir, 0755, true);
}

try {
    $pdo = new PDO("sqlite:" . $db_file);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec("PRAGMA journal_mode=WAL");
    $pdo->exec("PRAGMA foreign_keys=ON");

    // Opening or testing an SQLite connection can create the file before
    // installation. Only a database with no application schema is new.
    $is_first_run = (int)$pdo->query("SELECT COUNT(*) FROM sqlite_master WHERE type IN ('table','view','trigger') AND name NOT LIKE 'sqlite_%'")->fetchColumn() === 0;

    if ($is_first_run) {
        $pdo->exec("
        -- 1. Profiles Table (RBAC)
        CREATE TABLE IF NOT EXISTS profiles (
            id TEXT PRIMARY KEY,
            email TEXT UNIQUE NOT NULL,
            name_prefix TEXT,
            first_name TEXT NOT NULL DEFAULT '',
            last_name TEXT NOT NULL DEFAULT '',
            phone TEXT,
            affiliation TEXT,
            password_hash TEXT NOT NULL,
            role TEXT NOT NULL DEFAULT 'staff_view',
            ical_token TEXT,
            policies_accepted_at DATETIME,
            policies_agreed_version INTEGER,
            deactivated_at DATETIME,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        -- 2. Bookings Table (Patron Research Requests)
        CREATE TABLE IF NOT EXISTS bookings (
            id TEXT PRIMARY KEY,
            user_id TEXT,
            name_prefix TEXT,
            first_name TEXT NOT NULL,
            last_name TEXT NOT NULL,
            email TEXT NOT NULL,
            phone TEXT,
            affiliation TEXT,
            research_purpose TEXT,
            specific_materials TEXT,
            status TEXT NOT NULL DEFAULT 'PENDING',
            actioned_at DATETIME,
            actioned_by TEXT,
            actioned_by_name TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES profiles(id) ON DELETE SET NULL
        );

        -- 3. Booking Slots Table
        CREATE TABLE IF NOT EXISTS booking_slots (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            booking_id TEXT NOT NULL,
            booking_date DATE NOT NULL,
            slot TEXT NOT NULL,
            FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
        );

        -- 4. Blocked Dates Table
        CREATE TABLE IF NOT EXISTS blocked_dates (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            blocked_date DATE NOT NULL,
            slot TEXT,
            reason TEXT,
            label TEXT,
            staff_only INTEGER NOT NULL DEFAULT 0
        );
            -- 4. Closures Table
            CREATE TABLE IF NOT EXISTS closures (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                closure_date DATE NOT NULL,
                slot TEXT,
                reason TEXT,
                label TEXT,
                staff_only INTEGER NOT NULL DEFAULT 0
            );

        -- 5. Site Settings Table
        CREATE TABLE IF NOT EXISTS site_settings (
            key TEXT PRIMARY KEY,
            value TEXT NOT NULL
        );

        -- 6. Booking Notes Table
        CREATE TABLE IF NOT EXISTS booking_notes (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            booking_id TEXT NOT NULL,
            content TEXT NOT NULL,
            note_type TEXT NOT NULL DEFAULT 'communication',
            author_id TEXT,
            author_name TEXT NOT NULL DEFAULT 'System',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
            FOREIGN KEY (author_id) REFERENCES profiles(id) ON DELETE SET NULL
        );

        -- 7. Audit Log Table
        CREATE TABLE IF NOT EXISTS audit_log (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            actor_id TEXT,
            actor_name TEXT NOT NULL DEFAULT 'System',
            action TEXT NOT NULL,
            target_type TEXT,
            target_id TEXT,
            detail TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (actor_id) REFERENCES profiles(id) ON DELETE SET NULL
        );

        -- 8. Schema Version Table
        CREATE TABLE IF NOT EXISTS schema_version (
            id INTEGER PRIMARY KEY CHECK (id = 1),
            version INTEGER NOT NULL,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        -- 9. Login Attempt Table (rate limiting)
        CREATE TABLE IF NOT EXISTS login_attempts (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            email TEXT,
            ip_address TEXT,
            attempted_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        -- Indexes
        CREATE INDEX IF NOT EXISTS idx_profiles_email ON profiles(email);
        CREATE INDEX IF NOT EXISTS idx_profiles_role ON profiles(role);
        CREATE INDEX IF NOT EXISTS idx_bookings_user_id ON bookings(user_id);
        CREATE INDEX IF NOT EXISTS idx_bookings_status ON bookings(status);
        CREATE INDEX IF NOT EXISTS idx_bookings_created_at ON bookings(created_at);
        CREATE INDEX IF NOT EXISTS idx_booking_slots_booking_id ON booking_slots(booking_id);
        CREATE INDEX IF NOT EXISTS idx_booking_slots_date ON booking_slots(booking_date);
        CREATE INDEX IF NOT EXISTS idx_booking_notes_booking_id ON booking_notes(booking_id);
        CREATE INDEX IF NOT EXISTS idx_booking_notes_note_type ON booking_notes(note_type);
        CREATE INDEX IF NOT EXISTS idx_blocked_dates_date ON blocked_dates(blocked_date);
            CREATE INDEX IF NOT EXISTS idx_closures_date ON closures(closure_date);
        CREATE INDEX IF NOT EXISTS idx_booking_notes_booking ON booking_notes(booking_id);
        CREATE INDEX IF NOT EXISTS idx_booking_notes_created ON booking_notes(created_at);
        CREATE INDEX IF NOT EXISTS idx_audit_log_target_id ON audit_log(target_id);
        CREATE INDEX IF NOT EXISTS idx_audit_log_created_at ON audit_log(created_at);
        CREATE INDEX IF NOT EXISTS idx_login_attempts_email ON login_attempts(email);
        CREATE INDEX IF NOT EXISTS idx_login_attempts_ip ON login_attempts(ip_address);
        CREATE INDEX IF NOT EXISTS idx_login_attempts_attempted_at ON login_attempts(attempted_at);
        ");

        $pdo->exec("INSERT OR REPLACE INTO schema_version (id, version, updated_at) VALUES (1, 1, CURRENT_TIMESTAMP)");

        // Seed site settings
        $seed = $pdo->prepare("INSERT OR IGNORE INTO site_settings (key, value) VALUES (?, ?)");
        $defaults = [
            ['site_title', 'Athenaeum'],
            ['hero_title', 'Schedule Your Research Visit'],
            ['hero_description', 'Explore our curated collections by reserving a dedicated research session. Our archivists are here to help you uncover the stories of the past.'],
            ['hero_image_url', 'https://images.unsplash.com/photo-1507842217343-583bb7270b66?auto=format&fit=crop&q=80&w=2000'],
            ['lead_time_days', '10'],
            ['lead_time_hours', '240'],
            ['operating_hours', '8:00 AM - 5:00 PM'],
            ['max_researchers_per_slot', '1'],
            ['daily_capacity', '1'],
            ['policy_version', '1'],
            ['booking_slots_json', '[]'],
            ['archive_policies_html', '<h3 class="text-xl font-bold mb-4">Researcher Agreement &amp; Policies</h3><p class="mb-4">By booking a session at the Athenaeum, you agree to the following:</p><ul class="list-disc pl-5 space-y-2 mb-6"><li>Appointments must be made at least 10 days in advance.</li><li>No food or drink is permitted in the research area.</li><li>Researchers must use pencils only; no pens are allowed.</li><li>All bags and personal items must be stored in designated lockers.</li><li>Photography of materials is subject to archivist approval.</li></ul><p class="font-semibold italic">I acknowledge and accept these terms.</p>'],
            ['open_days', json_encode([1,2,3,4,5])],
            ['timezone', 'America/Chicago'],
            ['session_timeout_minutes', '120'],
            ['password_min_length', '8'],
            ['password_require_uppercase', '0'],
            ['password_require_lowercase', '0'],
            ['password_require_number', '0'],
            ['password_require_symbol', '0'],
            ['email_from', ''],
            ['email_from_name', ''],
            ['email_admin', ''],
            ['email_method', 'php_mail'],
            ['smtp_host', ''],
            ['smtp_port', '587'],
            ['smtp_user', ''],
            ['smtp_password', ''],
            ['smtp_encryption', 'tls'],
        ];
        foreach ($defaults as $row) {
            $seed->execute($row);
        }

        // First run — prompt admin setup
        $pdo->exec("INSERT OR REPLACE INTO site_settings (key, value) VALUES ('needs_setup', '1')");
    }

    // Migrations for existing databases
    if (!$is_first_run) {
        $cols = array_column($pdo->query("PRAGMA table_info(profiles)")->fetchAll(), 'name');
        $migrations = [
            'first_name' => "ALTER TABLE profiles ADD COLUMN first_name TEXT NOT NULL DEFAULT ''",
            'last_name'  => "ALTER TABLE profiles ADD COLUMN last_name TEXT NOT NULL DEFAULT ''",
            'phone'      => "ALTER TABLE profiles ADD COLUMN phone TEXT",
            'affiliation'=> "ALTER TABLE profiles ADD COLUMN affiliation TEXT",
            'policies_accepted_at' => "ALTER TABLE profiles ADD COLUMN policies_accepted_at DATETIME",
            'policies_agreed_version' => "ALTER TABLE profiles ADD COLUMN policies_agreed_version INTEGER",
            'deactivated_at' => "ALTER TABLE profiles ADD COLUMN deactivated_at DATETIME",
        ];
        foreach ($migrations as $col => $sql) {
            if (!in_array($col, $cols)) {
                $pdo->exec($sql);
            }
        }
        if (!in_array('name_prefix', $cols)) {
            $pdo->exec("ALTER TABLE profiles ADD COLUMN name_prefix TEXT");
        }
        if (!in_array('ical_token', $cols)) {
            $pdo->exec("ALTER TABLE profiles ADD COLUMN ical_token TEXT");
        }
        // Generate ical_token for any staff accounts that don't have one
        $staff_missing_token = $pdo->query(
            "SELECT id FROM profiles WHERE role IN ('super_admin','staff_admin','staff_view') AND ical_token IS NULL"
        )->fetchAll(PDO::FETCH_COLUMN);
        foreach ($staff_missing_token as $sid) {
            $tok = bin2hex(random_bytes(24));
            $pdo->prepare("UPDATE profiles SET ical_token = ? WHERE id = ?")->execute([$tok, $sid]);
        }

        // Migration: blocked_dates -> closures table rename
        $tables = array_column($pdo->query("SELECT name FROM sqlite_master WHERE type='table'")->fetchAll(), 'name');
        $has_blocked_dates = in_array('blocked_dates', $tables);
        $has_closures = in_array('closures', $tables);
        
        if ($has_blocked_dates && !$has_closures) {
            // Rename the old table and column
            $pdo->exec("ALTER TABLE blocked_dates RENAME TO closures");
            // Rename the column blocked_date to closure_date
            // SQLite doesn't support direct column rename in ALTER TABLE, so we need to recreate the table
            $pdo->exec("BEGIN TRANSACTION");
            $pdo->exec("CREATE TABLE closures_new (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                closure_date DATE NOT NULL,
                slot TEXT,
                reason TEXT,
                label TEXT,
                staff_only INTEGER NOT NULL DEFAULT 0
            )");
            $pdo->exec("INSERT INTO closures_new SELECT id, blocked_date, slot, reason, label, staff_only FROM closures");
            $pdo->exec("DROP TABLE closures");
            $pdo->exec("ALTER TABLE closures_new RENAME TO closures");
            $pdo->exec("CREATE INDEX idx_closures_date ON closures(closure_date)");
            $pdo->exec("COMMIT");
        }

        // closures column migrations
        $closure_cols = array_column($pdo->query("PRAGMA table_info(closures)")->fetchAll(), 'name');
        if (!in_array('staff_only', $closure_cols)) {
            $pdo->exec("ALTER TABLE closures ADD COLUMN staff_only INTEGER NOT NULL DEFAULT 0");
        }
        if (!in_array('slot', $closure_cols)) {
            $pdo->exec("ALTER TABLE closures ADD COLUMN slot TEXT");
        }
        if (!in_array('label', $closure_cols)) {
            $pdo->exec("ALTER TABLE closures ADD COLUMN label TEXT");
        }

        // bookings migrations
        $bk_cols = array_column($pdo->query("PRAGMA table_info(bookings)")->fetchAll(), 'name');
        if (!in_array('actioned_at', $bk_cols)) {
            $pdo->exec("ALTER TABLE bookings ADD COLUMN actioned_at DATETIME");
        }
        if (!in_array('actioned_by', $bk_cols)) {
            $pdo->exec("ALTER TABLE bookings ADD COLUMN actioned_by TEXT");
        }
        if (!in_array('actioned_by_name', $bk_cols)) {
            $pdo->exec("ALTER TABLE bookings ADD COLUMN actioned_by_name TEXT");
        }
        if (!in_array('internal_notes', $bk_cols)) {
            $pdo->exec("ALTER TABLE bookings ADD COLUMN internal_notes TEXT");
        }
        if (!in_array('researcher_notes', $bk_cols)) {
            $pdo->exec("ALTER TABLE bookings ADD COLUMN researcher_notes TEXT");
        }
        if (!in_array('name_prefix', $bk_cols)) {
            $pdo->exec("ALTER TABLE bookings ADD COLUMN name_prefix TEXT");
        }

        // booking_notes table migration (new note history feature)
        $tables = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='booking_notes'")->fetchColumn();
        if (!$tables) {
            $pdo->exec("
                CREATE TABLE booking_notes (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    booking_id TEXT NOT NULL,
                    content TEXT NOT NULL,
                    note_type TEXT NOT NULL DEFAULT 'communication',
                    author_id TEXT,
                    author_name TEXT,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
                    FOREIGN KEY (author_id) REFERENCES profiles(id) ON DELETE SET NULL
                );
                CREATE INDEX idx_booking_notes_booking ON booking_notes(booking_id);
                CREATE INDEX idx_booking_notes_created ON booking_notes(created_at);
            ");
        }

        // Standardize booking_notes columns for mixed-schema databases.
        $bn_cols = array_column($pdo->query("PRAGMA table_info(booking_notes)")->fetchAll(), 'name');
        if (!in_array('content', $bn_cols)) {
            $pdo->exec("ALTER TABLE booking_notes ADD COLUMN content TEXT");
        }
        if (!in_array('note_type', $bn_cols)) {
            $pdo->exec("ALTER TABLE booking_notes ADD COLUMN note_type TEXT NOT NULL DEFAULT 'communication'");
        }
        if (!in_array('author_id', $bn_cols)) {
            $pdo->exec("ALTER TABLE booking_notes ADD COLUMN author_id TEXT");
        }

        $legacy_note_col = in_array('note', $bn_cols, true);
        $legacy_internal_col = in_array('is_internal', $bn_cols, true);
        if ($legacy_note_col) {
            $pdo->exec("UPDATE booking_notes SET content = COALESCE(content, note) WHERE content IS NULL OR TRIM(content) = ''");
        }
        if ($legacy_internal_col) {
            $pdo->exec("UPDATE booking_notes SET note_type = 'internal' WHERE is_internal = 1");
        }
        $pdo->exec("UPDATE booking_notes SET note_type = 'communication' WHERE note_type IS NULL OR TRIM(note_type) = ''");

        // Ensure timezone setting exists
        $pdo->exec("INSERT OR IGNORE INTO site_settings (key, value) VALUES ('timezone', 'America/Chicago')");
    }

    // Ensure schema_version exists for all databases.
    $pdo->exec("CREATE TABLE IF NOT EXISTS schema_version (
        id INTEGER PRIMARY KEY CHECK (id = 1),
        version INTEGER NOT NULL,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
    $pdo->exec("INSERT OR IGNORE INTO schema_version (id, version, updated_at) VALUES (1, 1, CURRENT_TIMESTAMP)");

    // Ensure login attempt tracking table exists for rate limiting.
    $pdo->exec("CREATE TABLE IF NOT EXISTS login_attempts (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        email TEXT,
        ip_address TEXT,
        attempted_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_login_attempts_email ON login_attempts(email)");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_login_attempts_ip ON login_attempts(ip_address)");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_login_attempts_attempted_at ON login_attempts(attempted_at)");

    // Ensure booking_notes and audit_log exist (backward compat for pre-schema DBs)
    $all_tables = array_column($pdo->query("SELECT name FROM sqlite_master WHERE type='table'")->fetchAll(PDO::FETCH_ASSOC), 'name');
    if (!in_array('booking_notes', $all_tables)) {
        $pdo->exec("CREATE TABLE booking_notes (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            booking_id TEXT NOT NULL,
            content TEXT NOT NULL,
            note_type TEXT NOT NULL DEFAULT 'communication',
            author_id TEXT,
            author_name TEXT NOT NULL DEFAULT 'System',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");
        // Migrate archivist_notes only if that column still exists (very old DBs)
        $bk_cols_check = array_column($pdo->query("PRAGMA table_info(bookings)")->fetchAll(), 'name');
        if (in_array('archivist_notes', $bk_cols_check)) {
            $mig_rows = $pdo->query("SELECT id, archivist_notes FROM bookings WHERE archivist_notes IS NOT NULL AND TRIM(archivist_notes) != ''")->fetchAll(PDO::FETCH_ASSOC);
            $mig_stmt = $pdo->prepare("INSERT INTO booking_notes (booking_id, content, note_type, author_name) VALUES (?, ?, 'communication', 'System (Migrated)')");
            foreach ($mig_rows as $mrow) {
                $mig_stmt->execute([$mrow['id'], $mrow['archivist_notes']]);
            }
        }
    } else {
        // Standardize booking_notes columns for very old DBs that already have the table.
        $bn_cols = array_column($pdo->query("PRAGMA table_info(booking_notes)")->fetchAll(), 'name');
        if (!in_array('content', $bn_cols)) {
            $pdo->exec("ALTER TABLE booking_notes ADD COLUMN content TEXT");
        }
        if (!in_array('note_type', $bn_cols)) {
            $pdo->exec("ALTER TABLE booking_notes ADD COLUMN note_type TEXT NOT NULL DEFAULT 'communication'");
        }
        if (!in_array('author_id', $bn_cols)) {
            $pdo->exec("ALTER TABLE booking_notes ADD COLUMN author_id TEXT");
        }
        if (in_array('note', $bn_cols, true)) {
            $pdo->exec("UPDATE booking_notes SET content = COALESCE(content, note) WHERE content IS NULL OR TRIM(content) = ''");
        }
        if (in_array('is_internal', $bn_cols, true)) {
            $pdo->exec("UPDATE booking_notes SET note_type = 'internal' WHERE is_internal = 1");
        }
        $pdo->exec("UPDATE booking_notes SET note_type = 'communication' WHERE note_type IS NULL OR TRIM(note_type) = ''");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_booking_notes_note_type ON booking_notes(note_type)");
    }
    if (!in_array('audit_log', $all_tables)) {
        $pdo->exec("CREATE TABLE audit_log (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            actor_id TEXT,
            actor_name TEXT NOT NULL DEFAULT 'System',
            action TEXT NOT NULL,
            target_type TEXT,
            target_id TEXT,
            detail TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");
    }

    // Notification log — records every outbound email attempt.
    $pdo->exec("CREATE TABLE IF NOT EXISTS notification_log (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        booking_id TEXT,
        event TEXT NOT NULL,
        recipient_email TEXT NOT NULL,
        subject TEXT,
        success INTEGER NOT NULL DEFAULT 0,
        sent_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_notification_log_booking ON notification_log(booking_id)");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_notification_log_sent_at ON notification_log(sent_at)");

    // Cleanup removed Firebase demo artifacts (tables + settings).
    $pdo->exec("DROP TABLE IF EXISTS firebase_registration_samples");
    $pdo->exec("DROP TABLE IF EXISTS firebase_sso_login_samples");
    $pdo->exec("DELETE FROM site_settings WHERE key IN ('firebase_demo_api_key','firebase_demo_auth_domain','firebase_demo_project_id','firebase_demo_app_id')");

    // New setting defaults — safe for both first-run and existing DBs
    $pdo->exec("INSERT OR IGNORE INTO site_settings (key, value) VALUES ('session_timeout_minutes', '120')");
    $pdo->exec("INSERT OR IGNORE INTO site_settings (key, value) VALUES ('password_min_length', '8')");
    $pdo->exec("INSERT OR IGNORE INTO site_settings (key, value) VALUES ('password_require_uppercase', '0')");
    $pdo->exec("INSERT OR IGNORE INTO site_settings (key, value) VALUES ('password_require_lowercase', '0')");
    $pdo->exec("INSERT OR IGNORE INTO site_settings (key, value) VALUES ('password_require_number', '0')");
    $pdo->exec("INSERT OR IGNORE INTO site_settings (key, value) VALUES ('password_require_symbol', '0')");
    $pdo->exec("INSERT OR IGNORE INTO site_settings (key, value) VALUES ('email_from', '')");
    $pdo->exec("INSERT OR IGNORE INTO site_settings (key, value) VALUES ('email_from_name', '')");
    $pdo->exec("INSERT OR IGNORE INTO site_settings (key, value) VALUES ('email_admin', '')");
    $pdo->exec("INSERT OR IGNORE INTO site_settings (key, value) VALUES ('email_method', 'php_mail')");
    $pdo->exec("INSERT OR IGNORE INTO site_settings (key, value) VALUES ('smtp_host', '')");
    $pdo->exec("INSERT OR IGNORE INTO site_settings (key, value) VALUES ('smtp_port', '587')");
    $pdo->exec("INSERT OR IGNORE INTO site_settings (key, value) VALUES ('smtp_user', '')");
    $pdo->exec("INSERT OR IGNORE INTO site_settings (key, value) VALUES ('smtp_password', '')");
    $pdo->exec("INSERT OR IGNORE INTO site_settings (key, value) VALUES ('smtp_encryption', 'tls')");
    $pdo->exec("INSERT OR IGNORE INTO site_settings (key, value) VALUES ('lead_time_hours', '240')");
    $pdo->exec("INSERT OR IGNORE INTO site_settings (key, value) VALUES ('daily_capacity', '1')");
    $pdo->exec("INSERT OR IGNORE INTO site_settings (key, value) VALUES ('policy_version', '1')");

    // Preserve prior policy acceptance for existing users when version tracking is introduced.
    $policy_version_current = (int)$pdo->query("SELECT value FROM site_settings WHERE key = 'policy_version'")->fetchColumn();
    if ($policy_version_current < 1) {
        $policy_version_current = 1;
    }
    $stmt = $pdo->prepare("UPDATE profiles SET policies_agreed_version = ? WHERE policies_accepted_at IS NOT NULL AND policies_agreed_version IS NULL");
    $stmt->execute([$policy_version_current]);

    // Backfill foundational integer settings from legacy keys when needed.
    $lead_days = $pdo->query("SELECT value FROM site_settings WHERE key = 'lead_time_days'")->fetchColumn();
    $lead_hours = $pdo->query("SELECT value FROM site_settings WHERE key = 'lead_time_hours'")->fetchColumn();
    if ($lead_hours === false || trim((string)$lead_hours) === '') {
        $hours = max(1, (int)$lead_days) * 24;
        $stmt = $pdo->prepare("INSERT OR REPLACE INTO site_settings (key, value) VALUES ('lead_time_hours', ?)");
        $stmt->execute([(string)$hours]);
    }

    $daily_capacity = $pdo->query("SELECT value FROM site_settings WHERE key = 'daily_capacity'")->fetchColumn();
    $legacy_capacity = $pdo->query("SELECT value FROM site_settings WHERE key = 'max_researchers_per_slot'")->fetchColumn();
    if ($daily_capacity === false || trim((string)$daily_capacity) === '') {
        $cap = max(1, (int)($legacy_capacity !== false ? $legacy_capacity : 1));
        $stmt = $pdo->prepare("INSERT OR REPLACE INTO site_settings (key, value) VALUES ('daily_capacity', ?)");
        $stmt->execute([(string)$cap]);
    }

    // Check if any admin exists — if not, mark needs_setup
    $admin_check = $pdo->query("SELECT COUNT(*) FROM profiles WHERE role IN ('super_admin','staff_admin')");
    if ((int) $admin_check->fetchColumn() === 0) {
        $pdo->exec("INSERT OR REPLACE INTO site_settings (key, value) VALUES ('needs_setup', '1')");
    }

    // Auto-load sample data on first run (must be after all tables are created)
    if ($is_first_run) {
        require_once __DIR__ . '/sample_data.php';
        seed_sample_data($pdo);
    }

} catch (PDOException $e) {
    die("Database Connection Error: " . htmlspecialchars($e->getMessage()));
}

return $pdo;
