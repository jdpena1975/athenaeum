<?php
declare(strict_types=1);

function archive_default_db_candidates(): array
{
    $baseDir = dirname(__DIR__);
    $dataDirDb = realpath($baseDir . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'data');

    return [
        getenv('ARCHIVE_DB_PATH') ?: '',
        $dataDirDb ? ($dataDirDb . DIRECTORY_SEPARATOR . 'archive_inventory.db') : '',
        $baseDir . DIRECTORY_SEPARATOR . 'archive_inventory.db',
        dirname($baseDir) . DIRECTORY_SEPARATOR . 'archive_inventory.db',
        dirname($baseDir) . DIRECTORY_SEPARATOR . 'private' . DIRECTORY_SEPARATOR . 'archive_inventory.db',
    ];
}

function archive_resolve_db_path(): string
{
    foreach (archive_default_db_candidates() as $candidate) {
        if ($candidate !== '' && is_file($candidate)) {
            return $candidate;
        }
    }

    // Auto-initialize a fresh database on first run
    $envPath = getenv('ARCHIVE_DB_PATH') ?: '';
    $defaultPath = $envPath !== '' ? $envPath : (dirname(__DIR__) . DIRECTORY_SEPARATOR . 'archive_inventory.db');
    $dir = dirname($defaultPath);
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    return $defaultPath;
}

function archive_bootstrap_schema(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS sources (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        source_path TEXT NOT NULL,
        sha256 TEXT NOT NULL,
        imported_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
        line_count INTEGER NOT NULL DEFAULT 0
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS records (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        source_id INTEGER NOT NULL DEFAULT 1,
        record_type TEXT NOT NULL DEFAULT 'item',
        reference_code TEXT NOT NULL DEFAULT '',
        item_title TEXT NOT NULL,
        description TEXT NOT NULL DEFAULT '',
        range_code TEXT NOT NULL DEFAULT '',
        shelf_code TEXT NOT NULL DEFAULT '',
        container_id TEXT NOT NULL DEFAULT '',
        collection TEXT NOT NULL DEFAULT '',
        location_path TEXT NOT NULL DEFAULT '',
        raw_text TEXT NOT NULL DEFAULT '',
        source_path TEXT NOT NULL DEFAULT '',
        start_line INTEGER NOT NULL DEFAULT 0,
        end_line INTEGER NOT NULL DEFAULT 0,
        sort_key TEXT NOT NULL DEFAULT '',
        deleted_at TEXT DEFAULT NULL,
        building_id INTEGER DEFAULT NULL,
        room_id INTEGER DEFAULT NULL,
        shelf_id INTEGER DEFAULT NULL,
        container_ref_id INTEGER DEFAULT NULL,
        restricted INTEGER NOT NULL DEFAULT 0
    )");

    $pdo->exec("CREATE VIRTUAL TABLE IF NOT EXISTS records_fts USING fts5(
        reference_code,
        item_title,
        description,
        location_path,
        raw_text,
        content='records',
        content_rowid='id'
    )");
}

function archive_open_connection(): PDO
{
    $dbPath = archive_resolve_db_path();

    $pdo = new PDO('sqlite:' . $dbPath, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    // WAL mode improves concurrency; ignore if directory is read-only
    try { $pdo->exec('PRAGMA journal_mode=WAL'); } catch (Throwable $e) {}
    $pdo->exec('PRAGMA busy_timeout = 5000');
    try { $pdo->exec('PRAGMA synchronous=NORMAL'); } catch (Throwable $e) {}

    // Run one-time migrations guarded by PRAGMA user_version so we never
    // rewrite all 20,000+ rows on every page load.
    $schemaVersion = (int) $pdo->query('PRAGMA user_version')->fetchColumn();
    if ($schemaVersion < 2) {
        if ($schemaVersion < 1) {
            try { archive_bootstrap_schema($pdo); } catch (Throwable $e) {}
            try { archive_migrate_terminology($pdo); } catch (Throwable $e) {}
            try { archive_ensure_item_only_record_type($pdo); } catch (Throwable $e) {}
            try { archive_ensure_soft_delete_column($pdo); } catch (Throwable $e) {}
            try { archive_ensure_location_hierarchy($pdo); } catch (Throwable $e) {}
            try { archive_ensure_record_location_foreign_keys($pdo); } catch (Throwable $e) {}
        }
        try {
            $cols = array_column($pdo->query('PRAGMA table_info(records)')->fetchAll(), 'name');
            if (!in_array('restricted', $cols, true)) {
                $pdo->exec('ALTER TABLE records ADD COLUMN restricted INTEGER NOT NULL DEFAULT 0');
            }
            $pdo->exec('CREATE INDEX IF NOT EXISTS idx_records_del_range_shelf ON records(deleted_at, range_code, shelf_code)');
            $pdo->exec('CREATE INDEX IF NOT EXISTS idx_records_del_container ON records(deleted_at, container_id)');
            $pdo->exec('CREATE INDEX IF NOT EXISTS idx_records_del_ref ON records(deleted_at, reference_code)');
            $pdo->exec('CREATE INDEX IF NOT EXISTS idx_records_del_sort ON records(deleted_at, sort_key)');
            $pdo->exec('CREATE INDEX IF NOT EXISTS idx_records_restricted ON records(restricted)');
            $pdo->exec('PRAGMA user_version = 2');
        } catch (Throwable $e) {}
    }

    return $pdo;
}

/**
 * Migration: Rename legacy terminology to professional archival terms.
 * identifier -> reference_code
 * container_label -> collection
 * section_label -> container_id
 * title -> item_title
 */
function archive_migrate_terminology(PDO $pdo): void
{
    $columns = array_column($pdo->query("PRAGMA table_info(records)")->fetchAll(), 'name');
    if (empty($columns)) return;

    $toRename = [
        'identifier' => 'reference_code',
        'container_label' => 'collection',
        'section_label' => 'container_id',
        'title' => 'item_title'
    ];

    $renamedAny = false;
    foreach ($toRename as $old => $new) {
        if (in_array($old, $columns) && !in_array($new, $columns)) {
            try {
                $pdo->exec("ALTER TABLE records RENAME COLUMN {$old} TO {$new}");
                $renamedAny = true;
            } catch (Throwable $e) {
                // Ignore errors if RENAME COLUMN is not supported or fails
            }
        }
    }

    // If we renamed columns or if FTS is missing/stale, refresh the FTS table.
    if ($renamedAny || !archive_fts_available($pdo)) {
        // Drop old FTS if exists (might have old column names)
        $pdo->exec("DROP TABLE IF EXISTS records_fts");
        
        // Recreate FTS table with new column names
        try {
            $pdo->exec("
                CREATE VIRTUAL TABLE records_fts USING fts5(
                    reference_code, 
                    item_title, 
                    description, 
                    location_path, 
                    raw_text, 
                    content='records', 
                    content_rowid='id'
                )
            ");
            // Rebuild index
            $pdo->exec("INSERT INTO records_fts(records_fts) VALUES('rebuild')");
        } catch (Throwable $e) {
            // Fallback to FTS4 if FTS5 is not available
            try {
                $pdo->exec("
                    CREATE VIRTUAL TABLE records_fts USING fts4(
                        reference_code, 
                        item_title, 
                        description, 
                        location_path, 
                        raw_text, 
                        content='records'
                    )
                ");
            } catch (Throwable $e2) {
                // FTS not supported at all, skip.
            }
        }
    }
}

function archive_ensure_soft_delete_column(PDO $pdo): void
{
    // Add deleted_at column if not present (one-time migration, idempotent).
    $columns = $pdo->query("PRAGMA table_info(records)")->fetchAll(PDO::FETCH_ASSOC);
    $hasColumn = false;
    foreach ($columns as $col) {
        if ((string)($col['name'] ?? '') === 'deleted_at') {
            $hasColumn = true;
            break;
        }
    }
    if (!$hasColumn) {
        $pdo->exec("ALTER TABLE records ADD COLUMN deleted_at TEXT DEFAULT NULL");
    }
}

function archive_ensure_item_only_record_type(PDO $pdo): void
{
    // Only run the UPDATE if there are actually legacy non-item records to fix.
    $hasLegacy = (bool) $pdo->query("SELECT 1 FROM records WHERE record_type <> 'item' LIMIT 1")->fetchColumn();
    if ($hasLegacy) {
        $pdo->exec("UPDATE records SET record_type = 'item' WHERE record_type <> 'item'");
    }

    // Check if triggers already exist before attempting to create them (avoids unnecessary writes).
    $insertTriggerExists = (bool) $pdo->query("SELECT 1 FROM sqlite_master WHERE type='trigger' AND name='records_item_only_insert'")->fetchColumn();
    if (!$insertTriggerExists) {
        $pdo->exec(
            "CREATE TRIGGER IF NOT EXISTS records_item_only_insert
             BEFORE INSERT ON records
             WHEN NEW.record_type <> 'item'
             BEGIN
                 SELECT RAISE(ABORT, 'record_type must be item');
             END"
        );
    }

    $updateTriggerExists = (bool) $pdo->query("SELECT 1 FROM sqlite_master WHERE type='trigger' AND name='records_item_only_update'")->fetchColumn();
    if (!$updateTriggerExists) {
        $pdo->exec(
            "CREATE TRIGGER IF NOT EXISTS records_item_only_update
             BEFORE UPDATE OF record_type ON records
             WHEN NEW.record_type <> 'item'
             BEGIN
                 SELECT RAISE(ABORT, 'record_type must be item');
             END"
        );
    }
}

/**
 * Migration: create normalized location hierarchy and backfill from legacy record fields.
 *
 * Hierarchy:
 * buildings -> ranges -> rooms -> shelves -> containers
 *
 * Source mapping from records:
 * - range.code      <= range_code
 * - shelf.code      <= shelf_code
 * - container ID    <= container_id (fallback: collection)
 * - container label <= container_id + collection composite when available
 */
function archive_ensure_location_hierarchy(PDO $pdo): void
{
    // 1) Create tables (idempotent)
    $pdo->exec("CREATE TABLE IF NOT EXISTS archive_buildings (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        code TEXT NOT NULL UNIQUE,
        name TEXT NOT NULL,
        created_at TEXT DEFAULT CURRENT_TIMESTAMP,
        updated_at TEXT DEFAULT CURRENT_TIMESTAMP
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS archive_rooms (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        building_id INTEGER NOT NULL,
        code TEXT NOT NULL,
        name TEXT NOT NULL,
        created_at TEXT DEFAULT CURRENT_TIMESTAMP,
        updated_at TEXT DEFAULT CURRENT_TIMESTAMP,
        UNIQUE(building_id, code),
        FOREIGN KEY (building_id) REFERENCES archive_buildings(id) ON DELETE CASCADE
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS archive_ranges (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        building_id INTEGER NOT NULL,
        room_id INTEGER DEFAULT NULL,
        code TEXT NOT NULL,
        name TEXT NOT NULL,
        created_at TEXT DEFAULT CURRENT_TIMESTAMP,
        updated_at TEXT DEFAULT CURRENT_TIMESTAMP,
        UNIQUE(building_id, code),
        FOREIGN KEY (building_id) REFERENCES archive_buildings(id) ON DELETE CASCADE,
        FOREIGN KEY (room_id) REFERENCES archive_rooms(id) ON DELETE SET NULL
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS archive_shelves (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        range_id INTEGER DEFAULT NULL,
        code TEXT NOT NULL,
        name TEXT NOT NULL,
        legacy_range_code TEXT,
        legacy_shelf_code TEXT,
        created_at TEXT DEFAULT CURRENT_TIMESTAMP,
        updated_at TEXT DEFAULT CURRENT_TIMESTAMP,
        UNIQUE(range_id, code),
        FOREIGN KEY (range_id) REFERENCES archive_ranges(id) ON DELETE CASCADE
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS archive_containers (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        shelf_id INTEGER NOT NULL,
        container_identifier TEXT NOT NULL,
        collection_name TEXT NOT NULL DEFAULT '',
        display_label TEXT NOT NULL,
        created_at TEXT DEFAULT CURRENT_TIMESTAMP,
        updated_at TEXT DEFAULT CURRENT_TIMESTAMP,
        UNIQUE(shelf_id, container_identifier, collection_name),
        FOREIGN KEY (shelf_id) REFERENCES archive_shelves(id) ON DELETE CASCADE
    )");

    // Ensure archive_ranges has room_id for the ranges -> rooms link.
    $rangeColumns = array_column($pdo->query("PRAGMA table_info(archive_ranges)")->fetchAll(PDO::FETCH_ASSOC), 'name');
    if (!in_array('room_id', $rangeColumns, true)) {
        $pdo->exec("ALTER TABLE archive_ranges ADD COLUMN room_id INTEGER DEFAULT NULL");
        $rangeColumns[] = 'room_id';
    }

    // Migrate legacy archive_shelves(room_id, ...) table to archive_shelves(range_id, ...).
    $shelfColumns = array_column($pdo->query("PRAGMA table_info(archive_shelves)")->fetchAll(PDO::FETCH_ASSOC), 'name');
    if (!in_array('range_id', $shelfColumns, true)) {
        $pdo->exec("ALTER TABLE archive_shelves RENAME TO archive_shelves_legacy");
        $pdo->exec("CREATE TABLE archive_shelves (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            range_id INTEGER DEFAULT NULL,
            code TEXT NOT NULL,
            name TEXT NOT NULL,
            legacy_range_code TEXT,
            legacy_shelf_code TEXT,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP,
            updated_at TEXT DEFAULT CURRENT_TIMESTAMP,
            UNIQUE(range_id, code),
            FOREIGN KEY (range_id) REFERENCES archive_ranges(id) ON DELETE CASCADE
        )");

        $pdo->exec("INSERT OR IGNORE INTO archive_shelves (
                id, range_id, code, name, legacy_range_code, legacy_shelf_code, created_at, updated_at
            )
            SELECT
                s.id,
                COALESCE(
                    (
                        SELECT rg.id
                        FROM archive_ranges rg
                        WHERE rg.code = CASE
                            WHEN TRIM(COALESCE(s.legacy_range_code, '')) = '' THEN 'UNASSIGNED'
                            ELSE TRIM(s.legacy_range_code)
                        END
                        LIMIT 1
                    ),
                    (
                        SELECT r.range_id
                        FROM archive_rooms r
                        WHERE r.id = s.room_id
                        LIMIT 1
                    ),
                    (SELECT id FROM archive_ranges ORDER BY id LIMIT 1)
                ) AS range_id,
                s.code,
                s.name,
                s.legacy_range_code,
                s.legacy_shelf_code,
                s.created_at,
                s.updated_at
            FROM archive_shelves_legacy s");

        $pdo->exec("DROP TABLE archive_shelves_legacy");
    }

    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_archive_rooms_building ON archive_rooms(building_id)");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_archive_ranges_room ON archive_ranges(room_id)");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_archive_ranges_building ON archive_ranges(building_id)");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_archive_shelves_range ON archive_shelves(range_id)");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_archive_containers_shelf ON archive_containers(shelf_id)");

    // 2) Ensure one default building exists for current single-site datasets
    $pdo->exec("INSERT OR IGNORE INTO archive_buildings(code, name) VALUES ('MAIN', 'Main Building')");

    // 3) Backfill ranges from range_code (blank range -> UNASSIGNED)
    $pdo->exec("INSERT OR IGNORE INTO archive_ranges (building_id, code, name)
        SELECT
            b.id,
            x.range_code,
            CASE
                WHEN x.range_code = 'UNASSIGNED' THEN 'Unassigned Range'
                ELSE x.range_code
            END
        FROM (
            SELECT DISTINCT
                CASE
                    WHEN TRIM(COALESCE(range_code, '')) = '' THEN 'UNASSIGNED'
                    ELSE TRIM(range_code)
                END AS range_code
            FROM records
            WHERE deleted_at IS NULL
        ) x
        CROSS JOIN (SELECT id FROM archive_buildings WHERE code = 'MAIN' LIMIT 1) b
    ");

    // 4) Associate ranges to rooms. Prefer matching room code; then fallback to room 2110; then first room.
    $pdo->exec("UPDATE archive_ranges
        SET room_id = COALESCE(
            (
                SELECT r.id
                FROM archive_rooms r
                WHERE r.building_id = archive_ranges.building_id
                  AND r.code = archive_ranges.code
                LIMIT 1
            ),
            (
                SELECT r.id
                FROM archive_rooms r
                WHERE r.building_id = archive_ranges.building_id
                  AND r.code = '2110'
                LIMIT 1
            ),
            (
                SELECT r.id
                FROM archive_rooms r
                WHERE r.building_id = archive_ranges.building_id
                ORDER BY r.id ASC
                LIMIT 1
            )
        )
        WHERE room_id IS NULL");

    // Keep range.building_id synchronized from its room for compatibility with older queries.
    $pdo->exec("UPDATE archive_ranges
        SET building_id = (
            SELECT r.building_id
            FROM archive_rooms r
            WHERE r.id = archive_ranges.room_id
            LIMIT 1
        )
        WHERE room_id IS NOT NULL");

    // 5) Backfill shelves from (range_code, shelf_code) (blank shelf -> UNASSIGNED)
    $pdo->exec("INSERT OR IGNORE INTO archive_shelves (range_id, code, name, legacy_range_code, legacy_shelf_code)
        SELECT
            rg.id,
            x.shelf_code,
            CASE
                WHEN x.shelf_code = 'UNASSIGNED' THEN 'Unassigned Shelf'
                ELSE x.shelf_code
            END,
            x.range_code,
            x.shelf_code
        FROM (
            SELECT DISTINCT
                CASE
                    WHEN TRIM(COALESCE(range_code, '')) = '' THEN 'UNASSIGNED'
                    ELSE TRIM(range_code)
                END AS range_code,
                CASE
                    WHEN TRIM(COALESCE(shelf_code, '')) = '' THEN 'UNASSIGNED'
                    ELSE TRIM(shelf_code)
                END AS shelf_code
            FROM records
            WHERE deleted_at IS NULL
        ) x
        JOIN archive_ranges rg ON rg.code = x.range_code
        JOIN archive_buildings b ON b.id = rg.building_id AND b.code = 'MAIN'
    ");

    // Ensure shelves have a range_id when possible.
    $pdo->exec("UPDATE archive_shelves
        SET range_id = (
            SELECT rg.id
            FROM archive_ranges rg
            WHERE rg.code = CASE
                WHEN TRIM(COALESCE(archive_shelves.legacy_range_code, '')) = '' THEN 'UNASSIGNED'
                ELSE TRIM(archive_shelves.legacy_range_code)
            END
            LIMIT 1
        )
        WHERE range_id IS NULL");

    // 6) Backfill containers from (range_code, shelf_code, container_id, collection)
    $pdo->exec("INSERT OR IGNORE INTO archive_containers (shelf_id, container_identifier, collection_name, display_label)
        SELECT
            s.id,
            x.container_identifier,
            x.collection_name,
            CASE
                WHEN x.container_identifier <> '' AND x.collection_name <> '' THEN x.container_identifier || ' - ' || x.collection_name
                WHEN x.container_identifier <> '' THEN x.container_identifier
                WHEN x.collection_name <> '' THEN x.collection_name
                ELSE '(unlabeled)'
            END AS display_label
        FROM (
            SELECT DISTINCT
                CASE
                    WHEN TRIM(COALESCE(range_code, '')) = '' THEN 'UNASSIGNED'
                    ELSE TRIM(range_code)
                END AS range_code,
                CASE
                    WHEN TRIM(COALESCE(shelf_code, '')) = '' THEN 'UNASSIGNED'
                    ELSE TRIM(shelf_code)
                END AS shelf_code,
                CASE
                    WHEN TRIM(COALESCE(container_id, '')) <> '' THEN TRIM(container_id)
                    WHEN TRIM(COALESCE(collection, '')) <> '' THEN TRIM(collection)
                    ELSE ''
                END AS container_identifier,
                TRIM(COALESCE(collection, '')) AS collection_name
            FROM records
            WHERE deleted_at IS NULL
        ) x
        JOIN archive_ranges rg ON rg.code = x.range_code
        JOIN archive_buildings b ON b.id = rg.building_id AND b.code = 'MAIN'
        JOIN archive_shelves s ON s.range_id = rg.id AND s.code = x.shelf_code
        WHERE x.container_identifier <> '' OR x.collection_name <> ''
    ");

    // Repair orphaned container.shelf_id references after hierarchy migrations.
    $pdo->exec("UPDATE archive_containers
        SET shelf_id = (
            SELECT s.id
            FROM records r
            JOIN archive_ranges rg ON rg.code = CASE
                WHEN TRIM(COALESCE(r.range_code, '')) = '' THEN 'UNASSIGNED'
                ELSE TRIM(r.range_code)
            END
            JOIN archive_shelves s ON s.range_id = rg.id
                AND s.code = CASE
                    WHEN TRIM(COALESCE(r.shelf_code, '')) = '' THEN 'UNASSIGNED'
                    ELSE TRIM(r.shelf_code)
                END
            WHERE (
                CASE
                    WHEN TRIM(COALESCE(r.container_id, '')) <> '' THEN TRIM(r.container_id)
                    WHEN TRIM(COALESCE(r.collection, '')) <> '' THEN TRIM(r.collection)
                    ELSE ''
                END
            ) = archive_containers.container_identifier
              AND TRIM(COALESCE(r.collection, '')) = archive_containers.collection_name
            LIMIT 1
        )
        WHERE shelf_id NOT IN (SELECT id FROM archive_shelves)");
}

/**
 * Migration: add nullable location FK reference columns on records and backfill.
 *
 * This preserves existing text fields (range_code, shelf_code, container_id, collection)
 * while associating each record with normalized building/room/shelf/container IDs.
 */
function archive_ensure_record_location_foreign_keys(PDO $pdo): void
{
    $columns = array_column($pdo->query("PRAGMA table_info(records)")->fetchAll(PDO::FETCH_ASSOC), 'name');

    if (!in_array('building_id', $columns, true)) {
        $pdo->exec("ALTER TABLE records ADD COLUMN building_id INTEGER DEFAULT NULL");
    }
    if (!in_array('room_id', $columns, true)) {
        $pdo->exec("ALTER TABLE records ADD COLUMN room_id INTEGER DEFAULT NULL");
    }
    if (!in_array('shelf_id', $columns, true)) {
        $pdo->exec("ALTER TABLE records ADD COLUMN shelf_id INTEGER DEFAULT NULL");
    }
    if (!in_array('container_ref_id', $columns, true)) {
        $pdo->exec("ALTER TABLE records ADD COLUMN container_ref_id INTEGER DEFAULT NULL");
    }

    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_records_building_id ON records(building_id)");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_records_room_id ON records(room_id)");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_records_shelf_id ON records(shelf_id)");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_records_container_ref_id ON records(container_ref_id)");

    // Default all records to MAIN building when unset.
    $pdo->exec("UPDATE records
        SET building_id = (SELECT id FROM archive_buildings WHERE code = 'MAIN' LIMIT 1)
        WHERE building_id IS NULL");

    // Backfill room reference from range_code via range -> room.
    $pdo->exec("UPDATE records
        SET room_id = COALESCE(
            (
                SELECT rg.room_id
                FROM archive_ranges rg
                WHERE rg.code = CASE
                    WHEN TRIM(COALESCE(records.range_code, '')) = '' THEN 'UNASSIGNED'
                    ELSE TRIM(records.range_code)
                END
                LIMIT 1
            ),
            (
                SELECT r.id
                FROM archive_rooms r
                JOIN archive_buildings b ON b.id = r.building_id
                WHERE b.code = 'MAIN'
                  AND r.code = '2110'
                LIMIT 1
            )
        )
        WHERE room_id IS NULL");

    // Keep building_id synchronized with room_id if available.
    $pdo->exec("UPDATE records
        SET building_id = (
            SELECT r.building_id
            FROM archive_rooms r
            WHERE r.id = records.room_id
            LIMIT 1
        )
        WHERE room_id IS NOT NULL");

    // Backfill shelf reference from range + shelf_code.
    $pdo->exec("UPDATE records
        SET shelf_id = (
            SELECT s.id
            FROM archive_shelves s
            JOIN archive_ranges rg ON rg.id = s.range_id
            WHERE rg.code = CASE
                  WHEN TRIM(COALESCE(records.range_code, '')) = '' THEN 'UNASSIGNED'
                  ELSE TRIM(records.range_code)
              END
              AND s.code = CASE
                  WHEN TRIM(COALESCE(records.shelf_code, '')) = '' THEN 'UNASSIGNED'
                  ELSE TRIM(records.shelf_code)
              END
            LIMIT 1
        )
        WHERE shelf_id IS NULL");

    // Backfill container reference from shelf + identifier/collection pair.
    $pdo->exec("UPDATE records
        SET container_ref_id = (
            SELECT c.id
            FROM archive_containers c
            JOIN archive_shelves s ON s.id = c.shelf_id
            JOIN archive_ranges rg ON rg.id = s.range_id
            WHERE rg.code = CASE
                  WHEN TRIM(COALESCE(records.range_code, '')) = '' THEN 'UNASSIGNED'
                  ELSE TRIM(records.range_code)
              END
              AND s.code = CASE
                  WHEN TRIM(COALESCE(records.shelf_code, '')) = '' THEN 'UNASSIGNED'
                  ELSE TRIM(records.shelf_code)
              END
              AND c.container_identifier = CASE
                  WHEN TRIM(COALESCE(records.container_id, '')) <> '' THEN TRIM(records.container_id)
                  WHEN TRIM(COALESCE(records.collection, '')) <> '' THEN TRIM(records.collection)
                  ELSE ''
              END
              AND c.collection_name = TRIM(COALESCE(records.collection, ''))
            LIMIT 1
        )
        WHERE container_ref_id IS NULL
          AND (
              TRIM(COALESCE(records.container_id, '')) <> ''
              OR TRIM(COALESCE(records.collection, '')) <> ''
          )");
}

function archive_fts_available(PDO $pdo): bool
{
    $statement = $pdo->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name = 'records_fts'");
    return (bool)$statement->fetchColumn();
}

function archive_stats(PDO $pdo): array
{
    $sql = "
        SELECT
            COUNT(*) AS record_count,
            COUNT(DISTINCT range_code) AS range_count,
            COUNT(DISTINCT shelf_code) AS shelf_count,
            SUM(CASE WHEN record_type = 'item' THEN 1 ELSE 0 END) AS item_count,
            SUM(CASE WHEN record_type = 'container' THEN 1 ELSE 0 END) AS container_count,
            SUM(CASE WHEN record_type = 'note' THEN 1 ELSE 0 END) AS note_count
        FROM records
        WHERE deleted_at IS NULL
    ";

    $row = $pdo->query($sql)->fetch();
    return $row ?: [];
}

function archive_distinct_values(PDO $pdo, string $columnName, int $limit = 200): array
{
    $allowed = ['record_type', 'range_code', 'shelf_code'];
    if (!in_array($columnName, $allowed, true)) {
        throw new InvalidArgumentException('Unsupported column: ' . $columnName);
    }

    $statement = $pdo->prepare("
        SELECT {$columnName}
        FROM records
        WHERE {$columnName} <> '' AND deleted_at IS NULL
        GROUP BY {$columnName}
        ORDER BY {$columnName}
        LIMIT :limit
    ");
    $statement->bindValue(':limit', max(1, min(1000, $limit)), PDO::PARAM_INT);
    $statement->execute();

    $values = [];
    while (($row = $statement->fetch()) !== false) {
        $values[] = (string)$row[$columnName];
    }

    return $values;
}

function archive_bind_params(PDOStatement $statement, array $params): void
{
    foreach ($params as $key => $value) {
        $statement->bindValue($key, $value, PDO::PARAM_STR);
    }
}

function archive_count_box_groups(PDO $pdo, string $innerSql, array $params): int
{
    $sql = "
        SELECT COUNT(*)
        FROM (
            SELECT
                s.range_code,
                s.shelf_code,
                CASE
                    WHEN s.container_id <> '' AND s.collection <> '' THEN s.container_id || ' - ' || s.collection
                    WHEN s.container_id <> '' THEN s.container_id
                    WHEN s.collection <> '' THEN s.collection
                    ELSE '(unlabeled)'
                END AS box_label
            FROM (
                {$innerSql}
            ) s
            WHERE (s.container_id <> '' OR s.collection <> '')
            GROUP BY s.range_code, s.shelf_code, box_label
        ) grouped_boxes
    ";

    $statement = $pdo->prepare($sql);
    archive_bind_params($statement, $params);
    $statement->execute();
    return (int)$statement->fetchColumn();
}

function archive_search(PDO $pdo, string $query, int $limit, string $recordType, string $rangeCode, string $shelfCode): array
{
    $pageData = archive_search_paginated($pdo, $query, 1, $limit, $recordType, $rangeCode, $shelfCode);
    return $pageData['results'];
}

function archive_prepare_fts_query(string $query): string
{
    $query = trim($query);
    if ($query === '') {
        return $query;
    }

    $parts = preg_split('/(\s+)/u', $query, -1, PREG_SPLIT_DELIM_CAPTURE);
    if ($parts === false) {
        return $query;
    }

    $operators = ['AND', 'OR', 'NOT', 'NEAR'];
    $output = [];

    foreach ($parts as $part) {
        if ($part === '' || preg_match('/^\s+$/u', $part) === 1) {
            $output[] = $part;
            continue;
        }

        $upper = strtoupper($part);
        if (in_array($upper, $operators, true)) {
            $output[] = $part;
            continue;
        }

        if (strpos($part, '"') !== false || strpos($part, ':') !== false || strpos($part, '*') !== false || strpos($part, '(') !== false || strpos($part, ')') !== false) {
            $output[] = $part;
            continue;
        }

        if (preg_match('/^[\p{L}\p{N}_-]{3,}$/u', $part) === 1) {
            $output[] = $part . '*';
            continue;
        }

        $output[] = $part;
    }

    return implode('', $output);
}

function archive_search_paginated(
    PDO $pdo,
    string $query,
    int $page,
    int $perPage,
    string $recordType,
    string $rangeCode,
    string $shelfCode,
    string $restrictedFilter = ''
): array {
    $query = trim($query);
    $ftsQuery = archive_prepare_fts_query($query);
    $page = max(1, $page);
    $perPage = max(1, min(500, $perPage));
    $offset = ($page - 1) * $perPage;

    $filters = ['r.deleted_at IS NULL'];
    $filterParams = [];

    if ($recordType !== '') {
        $filters[] = 'r.record_type = :record_type';
        $filterParams[':record_type'] = $recordType;
    }
    if ($rangeCode !== '') {
        $filters[] = 'r.range_code = :range_code';
        $filterParams[':range_code'] = $rangeCode;
    }
    if ($shelfCode !== '') {
        $filters[] = 'r.shelf_code = :shelf_code';
        $filterParams[':shelf_code'] = $shelfCode;
    }
    if ($restrictedFilter === 'only') {
        $filters[] = 'COALESCE(r.restricted, 0) = 1';
    } elseif ($restrictedFilter === 'hide') {
        $filters[] = 'COALESCE(r.restricted, 0) = 0';
    }

    $whereSuffix = ' AND ' . implode(' AND ', $filters);

    if ($ftsQuery !== '' && archive_fts_available($pdo)) {
        try {
            $countSql = "
                SELECT COUNT(*)
                FROM records_fts
                JOIN records r ON r.id = records_fts.rowid
                WHERE records_fts MATCH :query {$whereSuffix}
            ";
            $countStatement = $pdo->prepare($countSql);
            $countStatement->bindValue(':query', $ftsQuery, PDO::PARAM_STR);
            foreach ($filterParams as $key => $value) {
                $countStatement->bindValue($key, $value, PDO::PARAM_STR);
            }
            $countStatement->execute();
            $total = (int)$countStatement->fetchColumn();

            $sql = "
                SELECT
                    r.id,
                    r.record_type,
                    r.reference_code,
                    r.item_title,
                    r.description,
                    r.range_code,
                    r.shelf_code,
                    r.location_path,
                    r.container_id,
                    r.collection,
                    COALESCE(r.restricted, 0) AS restricted,
                    r.start_line,
                    bm25(records_fts) AS score
                FROM records_fts
                JOIN records r ON r.id = records_fts.rowid
                WHERE records_fts MATCH :query {$whereSuffix}
                ORDER BY score, r.sort_key
                LIMIT :limit OFFSET :offset
            ";

            $statement = $pdo->prepare($sql);
            $statement->bindValue(':query', $ftsQuery, PDO::PARAM_STR);
            foreach ($filterParams as $key => $value) {
                $statement->bindValue($key, $value, PDO::PARAM_STR);
            }
            $statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
            $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
            $statement->execute();

            $results = $statement->fetchAll();
            $totalPages = $total > 0 ? (int)ceil($total / $perPage) : 0;

            return [
                'results' => $results,
                'total' => $total,
                'page' => $page,
                'per_page' => $perPage,
                'total_pages' => $totalPages,
                'search_mode' => 'fts',
            ];
        } catch (Throwable $error) {
            // Fall back to LIKE search if FTS query syntax fails.
        }
    }

    if ($query !== '') {
        $likeTerm = '%' . $query . '%';

        $countSql = "
            SELECT COUNT(*)
            FROM records r
            WHERE (
                r.reference_code LIKE :like_term OR
                r.item_title LIKE :like_term OR
                r.description LIKE :like_term OR
                r.location_path LIKE :like_term OR
                r.raw_text LIKE :like_term
            ) {$whereSuffix}
        ";
        $countStatement = $pdo->prepare($countSql);
        $countStatement->bindValue(':like_term', $likeTerm, PDO::PARAM_STR);
        foreach ($filterParams as $key => $value) {
            $countStatement->bindValue($key, $value, PDO::PARAM_STR);
        }
        $countStatement->execute();
        $total = (int)$countStatement->fetchColumn();

        $sql = "
            SELECT
                r.id,
                r.record_type,
                r.reference_code,
                r.item_title,
                r.description,
                r.range_code,
                r.shelf_code,
                r.location_path,
                r.container_id,
                r.collection,
                COALESCE(r.restricted, 0) AS restricted,
                r.start_line,
                0.0 AS score
            FROM records r
            WHERE (
                r.reference_code LIKE :like_term OR
                r.item_title LIKE :like_term OR
                r.description LIKE :like_term OR
                r.location_path LIKE :like_term OR
                r.raw_text LIKE :like_term
            ) {$whereSuffix}
            ORDER BY r.sort_key
            LIMIT :limit OFFSET :offset
        ";

        $statement = $pdo->prepare($sql);
        $statement->bindValue(':like_term', $likeTerm, PDO::PARAM_STR);
        foreach ($filterParams as $key => $value) {
            $statement->bindValue($key, $value, PDO::PARAM_STR);
        }
        $statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        $results = $statement->fetchAll();
        $totalPages = $total > 0 ? (int)ceil($total / $perPage) : 0;

        return [
            'results' => $results,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $totalPages,
            'search_mode' => 'like',
        ];
    }

    $countSql = "
        SELECT COUNT(*)
        FROM records r
        WHERE 1=1 {$whereSuffix}
    ";
    $countStatement = $pdo->prepare($countSql);
    foreach ($filterParams as $key => $value) {
        $countStatement->bindValue($key, $value, PDO::PARAM_STR);
    }
    $countStatement->execute();
    $total = (int)$countStatement->fetchColumn();

    $sql = "
        SELECT
            r.id,
            r.record_type,
            r.reference_code,
            r.item_title,
            r.description,
            r.range_code,
            r.shelf_code,
            r.location_path,
            r.container_id,
            r.collection,
            COALESCE(r.restricted, 0) AS restricted,
            r.start_line,
            0.0 AS score
        FROM records r
        WHERE 1=1 {$whereSuffix}
        ORDER BY r.sort_key
        LIMIT :limit OFFSET :offset
    ";

    $statement = $pdo->prepare($sql);
    foreach ($filterParams as $key => $value) {
        $statement->bindValue($key, $value, PDO::PARAM_STR);
    }
    $statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
    $statement->execute();

    $results = $statement->fetchAll();
    $totalPages = $total > 0 ? (int)ceil($total / $perPage) : 0;

    return [
        'results' => $results,
        'total' => $total,
        'page' => $page,
        'per_page' => $perPage,
        'total_pages' => $totalPages,
        'search_mode' => 'all',
    ];
}

function archive_search_counts(PDO $pdo, string $query, string $recordType, string $rangeCode, string $shelfCode): array
{
    $query = trim($query);
    $ftsQuery = archive_prepare_fts_query($query);

    $filters = ['r.deleted_at IS NULL'];
    $filterParams = [];

    if ($recordType !== '') {
        $filters[] = 'r.record_type = :record_type';
        $filterParams[':record_type'] = $recordType;
    }
    if ($rangeCode !== '') {
        $filters[] = 'r.range_code = :range_code';
        $filterParams[':range_code'] = $rangeCode;
    }
    if ($shelfCode !== '') {
        $filters[] = 'r.shelf_code = :shelf_code';
        $filterParams[':shelf_code'] = $shelfCode;
    }

    $whereSuffix = ' AND ' . implode(' AND ', $filters);

    $summarySelect = "
        SELECT
            COUNT(*) AS record_count,
            SUM(CASE WHEN x.record_type = 'item' THEN 1 ELSE 0 END) AS item_count,
            SUM(CASE WHEN x.record_type = 'container' THEN 1 ELSE 0 END) AS container_count,
            SUM(CASE WHEN x.record_type = 'note' THEN 1 ELSE 0 END) AS note_count,
            COUNT(DISTINCT x.range_code) AS range_count,
            COUNT(DISTINCT x.shelf_code) AS shelf_count
        FROM (
            %s
        ) x
    ";

    if ($ftsQuery !== '' && archive_fts_available($pdo)) {
        try {
            $innerSql = "
                SELECT r.record_type, r.range_code, r.shelf_code, r.container_id, r.collection
                FROM records_fts
                JOIN records r ON r.id = records_fts.rowid
                WHERE records_fts MATCH :query {$whereSuffix}
            ";
            $statement = $pdo->prepare(sprintf($summarySelect, $innerSql));
            $statement->bindValue(':query', $ftsQuery, PDO::PARAM_STR);
            archive_bind_params($statement, $filterParams);
            $statement->execute();
            $row = $statement->fetch();
            $boxGroupCount = archive_count_box_groups($pdo, $innerSql, array_merge([':query' => $ftsQuery], $filterParams));
            return [
                'record_count' => (int)($row['record_count'] ?? 0),
                'item_count' => (int)($row['item_count'] ?? 0),
                'container_count' => (int)($row['container_count'] ?? 0),
                'container_record_count' => (int)($row['container_count'] ?? 0),
                'box_group_count' => $boxGroupCount,
                'note_count' => (int)($row['note_count'] ?? 0),
                'range_count' => (int)($row['range_count'] ?? 0),
                'shelf_count' => (int)($row['shelf_count'] ?? 0),
                'search_mode' => 'fts',
            ];
        } catch (Throwable $error) {
            // Fall back to LIKE summary on syntax/runtime issues.
        }
    }

    if ($query !== '') {
        $likeTerm = '%' . $query . '%';
        $innerSql = "
            SELECT r.record_type, r.range_code, r.shelf_code, r.container_id, r.collection
            FROM records r
            WHERE (
                r.reference_code LIKE :like_term OR
                r.item_title LIKE :like_term OR
                r.description LIKE :like_term OR
                r.location_path LIKE :like_term OR
                r.raw_text LIKE :like_term
            ) {$whereSuffix}
        ";
        $statement = $pdo->prepare(sprintf($summarySelect, $innerSql));
        $statement->bindValue(':like_term', $likeTerm, PDO::PARAM_STR);
        archive_bind_params($statement, $filterParams);
        $statement->execute();
        $row = $statement->fetch();
        $boxGroupCount = archive_count_box_groups($pdo, $innerSql, array_merge([':like_term' => $likeTerm], $filterParams));
        return [
            'record_count' => (int)($row['record_count'] ?? 0),
            'item_count' => (int)($row['item_count'] ?? 0),
            'container_count' => (int)($row['container_count'] ?? 0),
            'container_record_count' => (int)($row['container_count'] ?? 0),
            'box_group_count' => $boxGroupCount,
            'note_count' => (int)($row['note_count'] ?? 0),
            'range_count' => (int)($row['range_count'] ?? 0),
            'shelf_count' => (int)($row['shelf_count'] ?? 0),
            'search_mode' => 'like',
        ];
    }

    $innerSql = "
        SELECT r.record_type, r.range_code, r.shelf_code, r.container_id, r.collection
        FROM records r
        WHERE 1=1 {$whereSuffix}
    ";
    $statement = $pdo->prepare(sprintf($summarySelect, $innerSql));
    archive_bind_params($statement, $filterParams);
    $statement->execute();
    $row = $statement->fetch();
    $boxGroupCount = archive_count_box_groups($pdo, $innerSql, $filterParams);
    return [
        'record_count' => (int)($row['record_count'] ?? 0),
        'item_count' => (int)($row['item_count'] ?? 0),
        'container_count' => (int)($row['container_count'] ?? 0),
        'container_record_count' => (int)($row['container_count'] ?? 0),
        'box_group_count' => $boxGroupCount,
        'note_count' => (int)($row['note_count'] ?? 0),
        'range_count' => (int)($row['range_count'] ?? 0),
        'shelf_count' => (int)($row['shelf_count'] ?? 0),
        'search_mode' => 'all',
    ];
}

function archive_shelf_view(PDO $pdo, string $query, string $recordType, string $rangeCode, string $shelfCode, int $limit = 400): array
{
    $query = trim($query);
    $ftsQuery = archive_prepare_fts_query($query);
    $limit = max(1, min(1000, $limit));

    $filters = ['r.deleted_at IS NULL'];
    $filterParams = [];

    if ($recordType !== '') {
        $filters[] = 'r.record_type = :record_type';
        $filterParams[':record_type'] = $recordType;
    }
    if ($rangeCode !== '') {
        $filters[] = 'r.range_code = :range_code';
        $filterParams[':range_code'] = $rangeCode;
    }
    if ($shelfCode !== '') {
        $filters[] = 'r.shelf_code = :shelf_code';
        $filterParams[':shelf_code'] = $shelfCode;
    }

    $whereSuffix = ' AND ' . implode(' AND ', $filters);

    $wrapper = "
        SELECT
            CASE
                WHEN TRIM(COALESCE(x.range_code, '')) <> '' THEN x.range_code
                ELSE '(unranged)'
            END AS range_code,
            CASE
                WHEN TRIM(COALESCE(x.shelf_code, '')) <> '' THEN x.shelf_code
                ELSE '(unshelved)'
            END AS shelf_code,
            COUNT(*) AS record_count,
            SUM(CASE WHEN x.record_type = 'item' THEN 1 ELSE 0 END) AS item_count
        FROM (
            %s
        ) x
        GROUP BY
            CASE
                WHEN TRIM(COALESCE(x.range_code, '')) <> '' THEN x.range_code
                ELSE '(unranged)'
            END,
            CASE
                WHEN TRIM(COALESCE(x.shelf_code, '')) <> '' THEN x.shelf_code
                ELSE '(unshelved)'
            END
        ORDER BY range_code, shelf_code
        LIMIT :limit
    ";

    if ($ftsQuery !== '' && archive_fts_available($pdo)) {
        try {
            $inner = "
                SELECT r.range_code, r.shelf_code, r.record_type
                FROM records_fts
                JOIN records r ON r.id = records_fts.rowid
                WHERE records_fts MATCH :query {$whereSuffix}
            ";
            $statement = $pdo->prepare(sprintf($wrapper, $inner));
            $statement->bindValue(':query', $ftsQuery, PDO::PARAM_STR);
            foreach ($filterParams as $key => $value) {
                $statement->bindValue($key, $value, PDO::PARAM_STR);
            }
            $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
            $statement->execute();
            return $statement->fetchAll();
        } catch (Throwable $error) {
            // Fall back to LIKE scope if FTS query syntax fails.
        }
    }

    if ($query !== '') {
        $likeTerm = '%' . $query . '%';
        $inner = "
            SELECT r.range_code, r.shelf_code, r.record_type
            FROM records r
            WHERE (
                r.reference_code LIKE :like_term OR
                r.item_title LIKE :like_term OR
                r.description LIKE :like_term OR
                r.location_path LIKE :like_term OR
                r.raw_text LIKE :like_term
            ) {$whereSuffix}
        ";
        $statement = $pdo->prepare(sprintf($wrapper, $inner));
        $statement->bindValue(':like_term', $likeTerm, PDO::PARAM_STR);
        foreach ($filterParams as $key => $value) {
            $statement->bindValue($key, $value, PDO::PARAM_STR);
        }
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll();
    }

    $inner = "
        SELECT r.range_code, r.shelf_code, r.record_type
        FROM records r
        WHERE 1=1 {$whereSuffix}
    ";
    $statement = $pdo->prepare(sprintf($wrapper, $inner));
    foreach ($filterParams as $key => $value) {
        $statement->bindValue($key, $value, PDO::PARAM_STR);
    }
    $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
    $statement->execute();
    return $statement->fetchAll();
}

function archive_box_view(PDO $pdo, string $query, string $recordType, string $rangeCode, string $shelfCode, int $limit = 500): array
{
    $query = trim($query);
    $ftsQuery = archive_prepare_fts_query($query);
    $limit = max(1, min(2000, $limit));

    $filters = ['r.deleted_at IS NULL'];
    $filterParams = [];

    if ($recordType !== '') {
        $filters[] = 'r.record_type = :record_type';
        $filterParams[':record_type'] = $recordType;
    }
    if ($rangeCode !== '') {
        $filters[] = 'r.range_code = :range_code';
        $filterParams[':range_code'] = $rangeCode;
    }
    if ($shelfCode !== '') {
        $filters[] = 'r.shelf_code = :shelf_code';
        $filterParams[':shelf_code'] = $shelfCode;
    }

    $whereSuffix = ' AND ' . implode(' AND ', $filters);

    $wrapper = "
        SELECT
            x.range_code,
            x.shelf_code,
            CASE
                WHEN x.container_id <> '' AND x.collection <> '' THEN x.container_id || ' - ' || x.collection
                WHEN x.container_id <> '' THEN x.container_id
                WHEN x.collection <> '' THEN x.collection
                ELSE '(unlabeled)'
            END AS box_label,
            COUNT(*) AS record_count,
            SUM(CASE WHEN x.record_type = 'item' THEN 1 ELSE 0 END) AS item_count
        FROM (
            %s
        ) x
        WHERE (x.container_id <> '' OR x.collection <> '')
        GROUP BY x.range_code, x.shelf_code, box_label
        ORDER BY x.range_code, x.shelf_code, box_label
        LIMIT :limit
    ";

    if ($ftsQuery !== '' && archive_fts_available($pdo)) {
        try {
            $inner = "
                SELECT r.range_code, r.shelf_code, r.container_id, r.collection, r.record_type
                FROM records_fts
                JOIN records r ON r.id = records_fts.rowid
                WHERE records_fts MATCH :query {$whereSuffix}
            ";
            $statement = $pdo->prepare(sprintf($wrapper, $inner));
            $statement->bindValue(':query', $ftsQuery, PDO::PARAM_STR);
            foreach ($filterParams as $key => $value) {
                $statement->bindValue($key, $value, PDO::PARAM_STR);
            }
            $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
            $statement->execute();
            return $statement->fetchAll();
        } catch (Throwable $error) {
            // Fall back to LIKE scope if FTS query syntax fails.
        }
    }

    if ($query !== '') {
        $likeTerm = '%' . $query . '%';
        $inner = "
            SELECT r.range_code, r.shelf_code, r.container_id, r.collection, r.record_type
            FROM records r
            WHERE (
                r.reference_code LIKE :like_term OR
                r.item_title LIKE :like_term OR
                r.description LIKE :like_term OR
                r.location_path LIKE :like_term OR
                r.raw_text LIKE :like_term
            ) {$whereSuffix}
        ";
        $statement = $pdo->prepare(sprintf($wrapper, $inner));
        $statement->bindValue(':like_term', $likeTerm, PDO::PARAM_STR);
        foreach ($filterParams as $key => $value) {
            $statement->bindValue($key, $value, PDO::PARAM_STR);
        }
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll();
    }

    $inner = "
        SELECT r.range_code, r.shelf_code, r.container_id, r.collection, r.record_type
        FROM records r
        WHERE 1=1 {$whereSuffix}
    ";
    $statement = $pdo->prepare(sprintf($wrapper, $inner));
    foreach ($filterParams as $key => $value) {
        $statement->bindValue($key, $value, PDO::PARAM_STR);
    }
    $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
    $statement->execute();
    return $statement->fetchAll();
}

function archive_box_contents(PDO $pdo, string $rangeCode, string $shelfCode, string $boxLabel, int $limit = 500): array
{
    $rangeCode = trim($rangeCode);
    $shelfCode = trim($shelfCode);
    $boxLabel = trim($boxLabel);
    $limit = max(1, min(5000, $limit));

    if ($boxLabel === '') {
        return [];
    }

    $sql = "
        SELECT
            r.id,
            r.record_type,
            r.reference_code,
            r.item_title,
            r.description,
            r.range_code,
            r.shelf_code,
            r.container_id,
            r.collection,
            r.location_path,
            r.start_line
        FROM records r
        WHERE r.deleted_at IS NULL
          AND (
            CASE
                WHEN TRIM(COALESCE(r.container_id, '')) <> '' AND TRIM(COALESCE(r.collection, '')) <> '' THEN TRIM(r.container_id) || ' - ' || TRIM(r.collection)
                WHEN TRIM(COALESCE(r.container_id, '')) <> '' THEN TRIM(r.container_id)
                WHEN TRIM(COALESCE(r.collection, '')) <> '' THEN TRIM(r.collection)
                ELSE '(unlabeled)'
            END
          ) = :box_label
          AND (:range_code = '' OR r.range_code = :range_code)
          AND (:shelf_code = '' OR r.shelf_code = :shelf_code)
        ORDER BY r.sort_key
        LIMIT :limit
    ";

    $statement = $pdo->prepare($sql);
    $statement->bindValue(':box_label', $boxLabel, PDO::PARAM_STR);
    $statement->bindValue(':range_code', $rangeCode, PDO::PARAM_STR);
    $statement->bindValue(':shelf_code', $shelfCode, PDO::PARAM_STR);
    $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
    $statement->execute();

    return $statement->fetchAll();
}

function archive_normalize_whitespace(string $value): string
{
    $trimmed = trim($value);
    if ($trimmed === '') {
        return '';
    }

    $normalized = preg_replace('/\s+/u', ' ', $trimmed);
    return $normalized === null ? $trimmed : $normalized;
}

function archive_sync_record_location_links(
    PDO $pdo,
    int $recordId,
    string $rangeCode,
    string $shelfCode,
    string $containerId,
    string $collection
): void {
    $rangeCode = archive_normalize_whitespace($rangeCode);
    $shelfCode = archive_normalize_whitespace($shelfCode);
    $containerId = archive_normalize_whitespace($containerId);
    $collection = archive_normalize_whitespace($collection);

    $buildingId = null;
    $roomId = null;
    $shelfId = null;
    $containerRefId = null;

    if ($rangeCode !== '' && $shelfCode !== '') {
        $shelfStmt = $pdo->prepare(
            'SELECT s.id AS shelf_id, rg.room_id AS room_id, rg.building_id AS building_id
             FROM archive_shelves s
             JOIN archive_ranges rg ON rg.id = s.range_id
             WHERE rg.code = :range_code AND s.code = :shelf_code
             LIMIT 1'
        );
        $shelfStmt->execute([
            ':range_code' => $rangeCode,
            ':shelf_code' => $shelfCode,
        ]);
        $shelfRow = $shelfStmt->fetch(PDO::FETCH_ASSOC);
        if ($shelfRow) {
            $shelfId = (int)($shelfRow['shelf_id'] ?? 0);
            $roomValue = (int)($shelfRow['room_id'] ?? 0);
            $buildingValue = (int)($shelfRow['building_id'] ?? 0);
            $roomId = $roomValue > 0 ? $roomValue : null;
            $buildingId = $buildingValue > 0 ? $buildingValue : null;
        }
    }

    if ($containerId !== '' && $shelfId !== null) {
        $findContainerStmt = $pdo->prepare(
            'SELECT id
             FROM archive_containers
             WHERE shelf_id = :shelf_id
               AND container_identifier = :container_identifier
               AND collection_name = :collection_name
             LIMIT 1'
        );
        $findContainerStmt->execute([
            ':shelf_id' => $shelfId,
            ':container_identifier' => $containerId,
            ':collection_name' => $collection,
        ]);
        $existingContainerId = (int)$findContainerStmt->fetchColumn();

        if ($existingContainerId > 0) {
            $containerRefId = $existingContainerId;
        } else {
            $displayLabel = $containerId;
            if ($collection !== '') {
                $displayLabel .= ' - ' . $collection;
            }

            $insertContainerStmt = $pdo->prepare(
                'INSERT INTO archive_containers (shelf_id, container_identifier, collection_name, display_label)
                 VALUES (:shelf_id, :container_identifier, :collection_name, :display_label)'
            );
            $insertContainerStmt->execute([
                ':shelf_id' => $shelfId,
                ':container_identifier' => $containerId,
                ':collection_name' => $collection,
                ':display_label' => $displayLabel,
            ]);
            $containerRefId = (int)$pdo->lastInsertId();
        }
    }

    $syncStmt = $pdo->prepare(
        'UPDATE records
         SET building_id = :building_id,
             room_id = :room_id,
             shelf_id = :shelf_id,
             container_ref_id = :container_ref_id
         WHERE id = :id'
    );
    $syncStmt->execute([
        ':building_id' => $buildingId,
        ':room_id' => $roomId,
        ':shelf_id' => $shelfId,
        ':container_ref_id' => $containerRefId,
        ':id' => $recordId,
    ]);
}

function archive_insert_manual_record(PDO $pdo, array $input): int
{
    $recordType = 'item';
    $referenceCode = archive_normalize_whitespace((string)($input['reference_code'] ?? $input['identifier'] ?? ''));
    $itemTitle = archive_normalize_whitespace((string)($input['item_title'] ?? $input['title'] ?? ''));
    $description = trim((string)($input['description'] ?? ''));
    $rangeCode = archive_normalize_whitespace((string)($input['range_code'] ?? ''));
    $shelfCode = archive_normalize_whitespace((string)($input['shelf_code'] ?? ''));
    $containerId = archive_normalize_whitespace((string)($input['container_id'] ?? $input['section_label'] ?? ''));
    $collection = archive_normalize_whitespace((string)($input['collection'] ?? $input['container_label'] ?? ''));
    $sourcePath = archive_normalize_whitespace((string)($input['source_path'] ?? 'manual-entry-web-form'));
    $isUnboxed = (string)($input['is_unboxed'] ?? '') === '1';

    if ($itemTitle === '') {
        throw new InvalidArgumentException('Item title is required.');
    }

    if ($isUnboxed) {
        $containerId = '';
        if ($description === '') {
            throw new InvalidArgumentException('Description is required when Unboxed item is checked.');
        }
    } elseif ($containerId === '') {
        throw new InvalidArgumentException('Container ID is required unless Unboxed item is checked.');
    }

    if (!$isUnboxed && ($rangeCode === '' || $shelfCode === '')) {
        throw new InvalidArgumentException('Range and shelf are required for boxed items.');
    }

    if ($sourcePath === '') {
        $sourcePath = 'manual-entry-web-form';
    }

    $locationParts = [];
    foreach ([$rangeCode, $shelfCode, $containerId, $collection] as $part) {
        if ($part !== '') {
            $locationParts[] = $part;
        }
    }
    $locationPath = implode(' > ', $locationParts);

    $rawText = $itemTitle;
    if ($description !== '') {
        $rawText .= "\n" . $description;
    }

    $sortParts = [];
    foreach ([$rangeCode, $shelfCode, $containerId, $collection, $referenceCode, $itemTitle] as $part) {
        if ($part !== '') {
            $sortParts[] = $part;
        }
    }
    $sortKey = implode(' | ', $sortParts);

    $shaPayload = implode('|', [$recordType, $referenceCode, $itemTitle, $description, $locationPath, microtime(true)]);
    $sha256 = hash('sha256', $shaPayload);

    $pdo->beginTransaction();
    try {
        $sourceStatement = $pdo->prepare(
            'INSERT INTO sources (source_path, sha256, line_count) VALUES (:source_path, :sha256, :line_count)'
        );
        $sourceStatement->execute([
            ':source_path' => $sourcePath,
            ':sha256' => $sha256,
            ':line_count' => 0,
        ]);
        $sourceId = (int)$pdo->lastInsertId();

        $restricted = !empty($input['restricted']) && (string)$input['restricted'] === '1' ? 1 : 0;

        $recordStatement = $pdo->prepare(
            'INSERT INTO records (
                source_id, record_type, reference_code, item_title, description, range_code,
                shelf_code, container_id, collection, location_path, raw_text,
                source_path, start_line, end_line, sort_key, restricted
            ) VALUES (
                :source_id, :record_type, :reference_code, :item_title, :description, :range_code,
                :shelf_code, :container_id, :collection, :location_path, :raw_text,
                :source_path, :start_line, :end_line, :sort_key, :restricted
            )'
        );
        $recordStatement->execute([
            ':source_id' => $sourceId,
            ':record_type' => $recordType,
            ':reference_code' => $referenceCode,
            ':item_title' => $itemTitle,
            ':description' => $description,
            ':range_code' => $rangeCode,
            ':shelf_code' => $shelfCode,
            ':container_id' => $containerId,
            ':collection' => $collection,
            ':location_path' => $locationPath,
            ':raw_text' => $rawText,
            ':source_path' => $sourcePath,
            ':start_line' => 0,
            ':end_line' => 0,
            ':sort_key' => $sortKey,
            ':restricted' => $restricted,
        ]);
        $recordId = (int)$pdo->lastInsertId();

        archive_sync_record_location_links($pdo, $recordId, $rangeCode, $shelfCode, $containerId, $collection);

        if (archive_fts_available($pdo)) {
            $ftsStatement = $pdo->prepare(
                'INSERT INTO records_fts (rowid, reference_code, item_title, description, location_path, raw_text)
                 VALUES (:rowid, :reference_code, :item_title, :description, :location_path, :raw_text)'
            );
            $ftsStatement->execute([
                ':rowid' => $recordId,
                ':reference_code' => $referenceCode,
                ':item_title' => $itemTitle,
                ':description' => $description,
                ':location_path' => $locationPath,
                ':raw_text' => $rawText,
            ]);
        }

        $pdo->commit();
        return $recordId;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function archive_get_record(PDO $pdo, int $recordId): ?array
{
    $statement = $pdo->prepare(
        'SELECT id, source_id, record_type, reference_code, item_title, description, range_code, shelf_code,
                container_id, collection, COALESCE(restricted, 0) AS restricted, source_path
         FROM records
         WHERE id = :id'
    );
    $statement->bindValue(':id', $recordId, PDO::PARAM_INT);
    $statement->execute();
    $row = $statement->fetch();
    return $row === false ? null : $row;
}

function archive_update_manual_record(PDO $pdo, int $recordId, array $input): bool
{
    $existing = archive_get_record($pdo, $recordId);
    if (!$existing) {
        throw new InvalidArgumentException('Record not found.');
    }

    $recordType = 'item';
    $referenceCode = archive_normalize_whitespace((string)($input['reference_code'] ?? $input['identifier'] ?? $existing['reference_code'] ?? ''));
    $itemTitle = archive_normalize_whitespace((string)($input['item_title'] ?? $input['title'] ?? $existing['item_title'] ?? ''));
    $description = trim((string)($input['description'] ?? $existing['description'] ?? ''));
    $rangeCode = archive_normalize_whitespace((string)($input['range_code'] ?? $existing['range_code'] ?? ''));
    $shelfCode = archive_normalize_whitespace((string)($input['shelf_code'] ?? $existing['shelf_code'] ?? ''));
    $containerId = archive_normalize_whitespace((string)($input['container_id'] ?? $input['section_label'] ?? $existing['container_id'] ?? ''));
    $collection = archive_normalize_whitespace((string)($input['collection'] ?? $input['container_label'] ?? $existing['collection'] ?? ''));
    $sourcePath = archive_normalize_whitespace((string)($input['source_path'] ?? $existing['source_path'] ?? 'manual-entry-web-form'));
    $isUnboxed = (string)($input['is_unboxed'] ?? '') === '1';

    if ($itemTitle === '') {
        throw new InvalidArgumentException('Item title is required.');
    }

    if ($isUnboxed) {
        $containerId = '';
        if ($description === '') {
            throw new InvalidArgumentException('Description is required when Unboxed item is checked.');
        }
    } elseif ($containerId === '') {
        throw new InvalidArgumentException('Container ID is required unless Unboxed item is checked.');
    }

    if (!$isUnboxed && ($rangeCode === '' || $shelfCode === '')) {
        throw new InvalidArgumentException('Range and shelf are required for boxed items.');
    }

    if ($sourcePath === '') {
        $sourcePath = 'manual-entry-web-form';
    }

    $locationParts = [];
    foreach ([$rangeCode, $shelfCode, $containerId, $collection] as $part) {
        if ($part !== '') {
            $locationParts[] = $part;
        }
    }
    $locationPath = implode(' > ', $locationParts);

    $rawText = $itemTitle;
    if ($description !== '') {
        $rawText .= "\n" . $description;
    }

    $sortParts = [];
    foreach ([$rangeCode, $shelfCode, $containerId, $collection, $referenceCode, $itemTitle] as $part) {
        if ($part !== '') {
            $sortParts[] = $part;
        }
    }
    $sortKey = implode(' | ', $sortParts);

    $pdo->beginTransaction();
    try {
        $restricted = array_key_exists('restricted', $input)
            ? ((string)$input['restricted'] === '1' ? 1 : 0)
            : (int)($existing['restricted'] ?? 0);

        $recordStatement = $pdo->prepare(
            'UPDATE records
             SET record_type = :record_type,
                 reference_code = :reference_code,
                 item_title = :item_title,
                 description = :description,
                 range_code = :range_code,
                 shelf_code = :shelf_code,
                 container_id = :container_id,
                 collection = :collection,
                 location_path = :location_path,
                 raw_text = :raw_text,
                 source_path = :source_path,
                 sort_key = :sort_key,
                 restricted = :restricted
             WHERE id = :id'
        );
        $recordStatement->execute([
            ':record_type' => $recordType,
            ':reference_code' => $referenceCode,
            ':item_title' => $itemTitle,
            ':description' => $description,
            ':range_code' => $rangeCode,
            ':shelf_code' => $shelfCode,
            ':container_id' => $containerId,
            ':collection' => $collection,
            ':location_path' => $locationPath,
            ':raw_text' => $rawText,
            ':source_path' => $sourcePath,
            ':sort_key' => $sortKey,
            ':restricted' => $restricted,
            ':id' => $recordId,
        ]);

        archive_sync_record_location_links($pdo, $recordId, $rangeCode, $shelfCode, $containerId, $collection);

        if (archive_fts_available($pdo)) {
            $pdo->prepare('DELETE FROM records_fts WHERE rowid = :rowid')->execute([':rowid' => $recordId]);
            $ftsStatement = $pdo->prepare(
                'INSERT INTO records_fts (rowid, reference_code, item_title, description, location_path, raw_text)
                 VALUES (:rowid, :reference_code, :item_title, :description, :location_path, :raw_text)'
            );
            $ftsStatement->execute([
                ':rowid' => $recordId,
                ':reference_code' => $referenceCode,
                ':item_title' => $itemTitle,
                ':description' => $description,
                ':location_path' => $locationPath,
                ':raw_text' => $rawText,
            ]);
        }

        $pdo->commit();
        return true;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function archive_delete_record(PDO $pdo, int $recordId): bool
{
    $existing = archive_get_record($pdo, $recordId);
    if (!$existing) {
        throw new InvalidArgumentException('Record not found.');
    }

    $pdo->beginTransaction();
    try {
        // Soft delete: mark the row as deleted and remove from FTS so it no longer appears in searches.
        $softDeleteStatement = $pdo->prepare(
            "UPDATE records SET deleted_at = datetime('now') WHERE id = :id AND deleted_at IS NULL"
        );
        $softDeleteStatement->bindValue(':id', $recordId, PDO::PARAM_INT);
        $softDeleteStatement->execute();

        if ($softDeleteStatement->rowCount() === 0) {
            $pdo->rollBack();
            throw new InvalidArgumentException('Record not found or already removed.');
        }

        if (archive_fts_available($pdo)) {
            $pdo->prepare('DELETE FROM records_fts WHERE rowid = :rowid')->execute([':rowid' => $recordId]);
        }

        $pdo->commit();
        return true;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function archive_bulk_move_records(PDO $pdo, array $ids, string $rangeCode, string $shelfCode, string $containerId = ''): int
{
    $cleanIds = array_values(array_unique(array_filter(array_map('intval', $ids), static fn($id) => $id > 0)));
    if (empty($cleanIds)) {
        return 0;
    }
    $rangeCode   = archive_normalize_whitespace($rangeCode);
    $shelfCode   = archive_normalize_whitespace($shelfCode);
    $containerId = archive_normalize_whitespace($containerId);
    if ($rangeCode === '' && $shelfCode === '' && $containerId === '') {
        throw new InvalidArgumentException('Specify at least a target Range, Shelf, or Container ID.');
    }

    $ftsAvailable = archive_fts_available($pdo);
    $moved = 0;

    $pdo->beginTransaction();
    try {
        $fetchStmt = $pdo->prepare('SELECT * FROM records WHERE id = :id AND deleted_at IS NULL');
        $updStmt   = $pdo->prepare(
            'UPDATE records
             SET range_code = :range_code,
                 shelf_code = :shelf_code,
                 container_id = :container_id,
                 location_path = :location_path,
                 sort_key = :sort_key
             WHERE id = :id'
        );
        $delFts = $ftsAvailable ? $pdo->prepare('DELETE FROM records_fts WHERE rowid = :rowid') : null;
        $insFts = $ftsAvailable ? $pdo->prepare(
            'INSERT INTO records_fts (rowid, reference_code, item_title, description, location_path, raw_text)
             VALUES (:rowid, :reference_code, :item_title, :description, :location_path, :raw_text)'
        ) : null;

        foreach ($cleanIds as $id) {
            $fetchStmt->execute([':id' => $id]);
            $row = $fetchStmt->fetch();
            if (!$row) continue;

            $newRange = $rangeCode !== '' ? $rangeCode : (string)$row['range_code'];
            $newShelf = $shelfCode !== '' ? $shelfCode : (string)$row['shelf_code'];
            $newCont  = $containerId !== '' ? $containerId : (string)$row['container_id'];
            $coll     = (string)$row['collection'];

            $locPath = implode(' > ', array_filter([$newRange, $newShelf, $newCont, $coll], static fn($v) => $v !== ''));
            $sortKey = implode(' | ', array_filter([$newRange, $newShelf, $newCont, $coll, (string)$row['reference_code'], (string)$row['item_title']], static fn($v) => $v !== ''));

            $updStmt->execute([
                ':range_code' => $newRange,
                ':shelf_code' => $newShelf,
                ':container_id' => $newCont,
                ':location_path' => $locPath,
                ':sort_key' => $sortKey,
                ':id' => $id,
            ]);

            archive_sync_record_location_links($pdo, $id, $newRange, $newShelf, $newCont, $coll);

            if ($ftsAvailable && $delFts && $insFts) {
                $delFts->execute([':rowid' => $id]);
                $insFts->execute([
                    ':rowid' => $id,
                    ':reference_code' => (string)$row['reference_code'],
                    ':item_title' => (string)$row['item_title'],
                    ':description' => (string)$row['description'],
                    ':location_path' => $locPath,
                    ':raw_text' => (string)$row['raw_text'],
                ]);
            }
            $moved++;
        }

        $pdo->commit();
        return $moved;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}
