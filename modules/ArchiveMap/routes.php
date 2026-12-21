<?php
// ─────────────────────────────────────────────────────────────────
// ARCHIVE MAP MANAGER (Consolidated search + CRUD in admin suite)
// ─────────────────────────────────────────────────────────────────

Flight::route('GET /admin/archive-map', function() {
    Auth::requireRole(['super_admin', 'staff_admin']);

    $query = trim((string)($_GET['q'] ?? ''));
    $recordType = 'item';
    $rangeCode = trim((string)($_GET['range'] ?? ''));
    $shelfCode = trim((string)($_GET['shelf'] ?? ''));
    $restrictedFilter = trim((string)($_GET['restricted'] ?? ''));
    if (!in_array($restrictedFilter, ['', 'only', 'hide'], true)) {
        $restrictedFilter = '';
    }
    $isHtmx = (bool)Flight::request()->header('HX-Request');
    $openAdd = ((int)($_GET['open_add'] ?? 0)) === 1;
    $addPrefillBuilding = trim((string)($_GET['add_building'] ?? ''));
    $addPrefillRoom = trim((string)($_GET['add_room'] ?? ''));
    $addPrefillRange = trim((string)($_GET['add_range'] ?? ''));
    $addPrefillShelf = trim((string)($_GET['add_shelf'] ?? ''));
    $addPrefillBox = trim((string)($_GET['add_box'] ?? ''));
    $addPrefillFindingAidRef = trim((string)($_GET['add_finding_aid_ref'] ?? ''));
    $addPrefillFindingAidId = max(0, (int)($_GET['add_finding_aid_id'] ?? 0));
    $addPrefillFindingAidTitle = trim((string)($_GET['add_finding_aid_title'] ?? ''));
    $page = max(1, (int)($_GET['page'] ?? 1));
    $perPage = max(1, min(200, (int)($_GET['per_page'] ?? 50)));
    // Admin manager defaults to full inventory view; filters narrow results from there.
    $hasActiveSearch = true;

    $errorMessage = '';
    $results = [];
    $summary = [];
    $stats = [];
    $rangeOptions = [];
    $shelfOptions = [];
    $addBuildings = [];
    $addRooms = [];
    $addRanges = [];
    $addShelves = [];
    $addBoxes = [];
    $shelfView = [];
    $boxView = [];
    $totalResults = 0;
    $totalPages = 0;
    $searchMode = 'all';
    $editRecord = null;

    try {
        $pdo = archive_open_connection();

        if (!$isHtmx) {
            $stats = archive_stats($pdo);
            $rangeOptions = archive_distinct_values($pdo, 'range_code', 128);
            $shelfOptions = archive_distinct_values($pdo, 'shelf_code', 400);

            // Location hierarchy options used by Add/Edit record modals (skipped on HTMX live search).
            $addBuildings = $pdo->query(
                    'SELECT DISTINCT
                        TRIM(COALESCE(b.code, "")) AS building_code,
                        TRIM(COALESCE(b.name, "")) AS building_name
                     FROM archive_buildings b
                     WHERE TRIM(COALESCE(b.code, "")) <> ""
                     ORDER BY b.code ASC'
            )->fetchAll();

            $addRooms = $pdo->query(
                    'SELECT DISTINCT
                                    TRIM(COALESCE(b.code, "")) AS building_code,
                        TRIM(COALESCE(b.name, "")) AS building_name,
                        TRIM(COALESCE(r.code, "")) AS room_code,
                        TRIM(COALESCE(r.name, "")) AS room_name
                     FROM archive_rooms r
                     JOIN archive_buildings b ON b.id = r.building_id
                     WHERE TRIM(COALESCE(b.code, "")) <> ""
                         AND TRIM(COALESCE(r.code, "")) <> ""
                     ORDER BY b.code ASC, r.code ASC'
            )->fetchAll();

            $addRanges = $pdo->query(
                    'SELECT DISTINCT
                                    TRIM(COALESCE(b.code, "")) AS building_code,
                        TRIM(COALESCE(b.name, "")) AS building_name,
                                    TRIM(COALESCE(r.code, "")) AS room_code,
                        TRIM(COALESCE(r.name, "")) AS room_name,
                                    TRIM(COALESCE(rg.code, "")) AS range_code
                        ,TRIM(COALESCE(rg.name, "")) AS range_name
                     FROM archive_ranges rg
                     LEFT JOIN archive_rooms r ON r.id = rg.room_id
                     LEFT JOIN archive_buildings b ON b.id = COALESCE(r.building_id, rg.building_id)
                     WHERE TRIM(COALESCE(rg.code, "")) <> ""
                     ORDER BY b.code ASC, r.code ASC, rg.code ASC'
            )->fetchAll();

            $addShelves = $pdo->query(
                    'SELECT DISTINCT
                                    TRIM(COALESCE(b.code, "")) AS building_code,
                        TRIM(COALESCE(b.name, "")) AS building_name,
                                    TRIM(COALESCE(r.code, "")) AS room_code,
                        TRIM(COALESCE(r.name, "")) AS room_name,
                                    TRIM(COALESCE(rg.code, "")) AS range_code,
                        TRIM(COALESCE(rg.name, "")) AS range_name,
                        TRIM(COALESCE(s.code, "")) AS shelf_code,
                        TRIM(COALESCE(s.name, "")) AS shelf_name
                     FROM archive_shelves s
                     LEFT JOIN archive_ranges rg ON rg.id = s.range_id
                     LEFT JOIN archive_rooms r ON r.id = rg.room_id
                     LEFT JOIN archive_buildings b ON b.id = COALESCE(r.building_id, rg.building_id)
                     WHERE TRIM(COALESCE(rg.code, "")) <> ""
                         AND TRIM(COALESCE(s.code, "")) <> ""
                     ORDER BY b.code ASC, r.code ASC, rg.code ASC, s.code ASC'
            )->fetchAll();

            $addBoxes = $pdo->query(
                    'SELECT DISTINCT
                                    TRIM(COALESCE(b.code, "")) AS building_code,
                        TRIM(COALESCE(b.name, "")) AS building_name,
                                    TRIM(COALESCE(r.code, "")) AS room_code,
                        TRIM(COALESCE(r.name, "")) AS room_name,
                                    TRIM(COALESCE(rg.code, "")) AS range_code,
                        TRIM(COALESCE(rg.name, "")) AS range_name,
                                    TRIM(COALESCE(s.code, "")) AS shelf_code,
                        TRIM(COALESCE(s.name, "")) AS shelf_name,
                        TRIM(COALESCE(c.container_identifier, "")) AS container_id,
                        TRIM(COALESCE(c.display_label, "")) AS container_label
                     FROM archive_containers c
                     JOIN archive_shelves s ON s.id = c.shelf_id
                     LEFT JOIN archive_ranges rg ON rg.id = s.range_id
                     LEFT JOIN archive_rooms r ON r.id = rg.room_id
                     LEFT JOIN archive_buildings b ON b.id = COALESCE(r.building_id, rg.building_id)
                     WHERE TRIM(COALESCE(rg.code, "")) <> ""
                         AND TRIM(COALESCE(s.code, "")) <> ""
                         AND TRIM(COALESCE(c.container_identifier, "")) <> ""
                     ORDER BY b.code ASC, r.code ASC, rg.code ASC, s.code ASC, c.container_identifier ASC'
            )->fetchAll();

            $summary = archive_search_counts($pdo, $query, $recordType, $rangeCode, $shelfCode);
            $activeTab = trim((string)($_GET['tab'] ?? 'items'));
            if ($activeTab === 'shelves' || ($query !== '' || $rangeCode !== '' || $shelfCode !== '')) {
                $shelfView = archive_shelf_view($pdo, $query, $recordType, $rangeCode, $shelfCode, 300);
            }
            if ($activeTab === 'boxes' || ($query !== '' || $rangeCode !== '' || $shelfCode !== '')) {
                $boxView = archive_box_view($pdo, $query, $recordType, $rangeCode, $shelfCode, 500);
            }
        }
        $searchData = archive_search_paginated($pdo, $query, $page, $perPage, $recordType, $rangeCode, $shelfCode, $restrictedFilter);
        $results = $searchData['results'];
        $totalResults = (int)$searchData['total'];
        $totalPages = (int)$searchData['total_pages'];
        $searchMode = (string)$searchData['search_mode'];

        if ($totalPages > 0 && $page > $totalPages) {
            $page = $totalPages;
            $searchData = archive_search_paginated($pdo, $query, $page, $perPage, $recordType, $rangeCode, $shelfCode, $restrictedFilter);
            $results = $searchData['results'];
            $totalResults = (int)$searchData['total'];
            $totalPages = (int)$searchData['total_pages'];
            $searchMode = (string)$searchData['search_mode'];
        }

    } catch (Throwable $error) {
        $errorMessage = $error->getMessage();
    }

    $notice = $_SESSION['archive_map_notice'] ?? null;
    unset($_SESSION['archive_map_notice']);

    Flight::renderLayout('admin/archive_map', [
        'error' => $errorMessage,
        'notice' => $notice,
        'query' => $query,
        'record_type' => $recordType,
        'range_code' => $rangeCode,
        'shelf_code' => $shelfCode,
        'restricted_filter' => $restrictedFilter,
        'open_add' => $openAdd,
        'add_prefill_building' => $addPrefillBuilding,
        'add_prefill_room' => $addPrefillRoom,
        'add_prefill_range' => $addPrefillRange,
        'add_prefill_shelf' => $addPrefillShelf,
        'add_prefill_box' => $addPrefillBox,
        'add_prefill_finding_aid_ref' => $addPrefillFindingAidRef,
        'add_prefill_finding_aid_id' => $addPrefillFindingAidId,
        'add_prefill_finding_aid_title' => $addPrefillFindingAidTitle,
        'has_active_search' => $hasActiveSearch,
        'page' => $page,
        'per_page' => $perPage,
        'total_results' => $totalResults,
        'total_pages' => $totalPages,
        'search_mode' => $searchMode,
        'summary' => $summary,
        'stats' => $stats,
        'results' => $results,
        'shelf_view' => $shelfView,
        'box_view' => $boxView,
        'range_options' => $rangeOptions,
        'shelf_options' => $shelfOptions,
        'add_buildings' => $addBuildings,
        'add_rooms' => $addRooms,
        'add_ranges' => $addRanges,
        'add_shelves' => $addShelves,
        'add_boxes' => $addBoxes,
    ]);
});

function archive_map_resolve_finding_aid_id(PDO $db, int $preferredId, string $reference): int {
    if ($preferredId > 0) {
        $stmt = $db->prepare('SELECT id FROM finding_aids WHERE id = ? LIMIT 1');
        $stmt->execute([$preferredId]);
        $id = (int)$stmt->fetchColumn();
        if ($id > 0) {
            return $id;
        }
    }

    $ref = trim($reference);
    if ($ref === '') {
        return 0;
    }

    $stmt = $db->prepare(
        'SELECT id
         FROM finding_aids
         WHERE identifier = :ref OR title = :ref
         ORDER BY id DESC
         LIMIT 1'
    );
    $stmt->execute([':ref' => $ref]);
    return (int)$stmt->fetchColumn();
}

function archive_map_link_box_to_finding_aid(
    PDO $db,
    int $findingAidId,
    int $archiveRecordId,
    string $rangeCode,
    string $shelfCode,
    string $containerId,
    string $collection
): void {
    $rangeCode = trim($rangeCode);
    $shelfCode = trim($shelfCode);
    $containerId = trim($containerId);
    $collection = trim($collection);

    if ($findingAidId <= 0 || $rangeCode === '' || $shelfCode === '' || $containerId === '') {
        return;
    }

    $aidStmt = $db->prepare('SELECT id FROM finding_aids WHERE id = ? LIMIT 1');
    $aidStmt->execute([$findingAidId]);
    if (!(int)$aidStmt->fetchColumn()) {
        return;
    }

    $componentTitle = 'Archive Map Linked Boxes';
    $componentStmt = $db->prepare(
        'SELECT id
         FROM finding_aid_components
         WHERE finding_aid_id = ? AND title = ?
         ORDER BY id ASC
         LIMIT 1'
    );
    $componentStmt->execute([$findingAidId, $componentTitle]);
    $componentId = (int)$componentStmt->fetchColumn();

    if ($componentId <= 0) {
        $insertComponent = $db->prepare(
            'INSERT INTO finding_aid_components (
                finding_aid_id, parent_component_id, component_level, component_code,
                title, date_expression, extent, scope_content, arrangement_note,
                archive_record_id, range_code, shelf_code, section_label,
                container_label, folder_label, sort_order
            ) VALUES (?, NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $insertComponent->execute([
            $findingAidId,
            'container',
            'ARCHIVE-MAP',
            $componentTitle,
            '',
            '',
            '',
            '',
            $archiveRecordId > 0 ? $archiveRecordId : null,
            $rangeCode,
            $shelfCode,
            $containerId,
            $collection,
            '',
            9999,
        ]);
        $componentId = (int)$db->lastInsertId();
    }

    $existingStmt = $db->prepare(
        'SELECT id
         FROM finding_aid_component_boxes
         WHERE finding_aid_component_id = :cid
           AND (
               (archive_record_id IS NOT NULL AND archive_record_id = :rid)
               OR (
                    COALESCE(range_code, "") = :range_code
                AND COALESCE(shelf_code, "") = :shelf_code
                AND COALESCE(section_label, "") = :section_label
                AND COALESCE(container_label, "") = :container_label
               )
           )
         LIMIT 1'
    );
    $existingStmt->execute([
        ':cid' => $componentId,
        ':rid' => $archiveRecordId,
        ':range_code' => $rangeCode,
        ':shelf_code' => $shelfCode,
        ':section_label' => $containerId,
        ':container_label' => $collection,
    ]);

    if ((int)$existingStmt->fetchColumn() > 0) {
        return;
    }

    $insertBox = $db->prepare(
        'INSERT INTO finding_aid_component_boxes (
            finding_aid_component_id,
            archive_record_id,
            range_code,
            shelf_code,
            section_label,
            container_label,
            folder_label,
            note,
            sort_order
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $insertBox->execute([
        $componentId,
        $archiveRecordId > 0 ? $archiveRecordId : null,
        $rangeCode,
        $shelfCode,
        $containerId,
        $collection,
        '',
        'Linked from Archive Map',
        9999,
    ]);
}

Flight::route('POST /admin/archive-map/create', function() {
    Auth::requireRole(['super_admin', 'staff_admin']);

    $data = Flight::request()->data;
    $returnQuery = trim((string)($data['return_query'] ?? ''));
    $redirect = '/admin/archive-map' . ($returnQuery !== '' ? ('?' . ltrim($returnQuery, '?')) : '');

    try {
        $pdo = archive_open_connection();
        $referenceCode = (string)($data['reference_code'] ?? '');
        $itemTitle = (string)($data['item_title'] ?? '');
        $description = (string)($data['description'] ?? '');
        $rangeCodeInput = (string)($data['range_code'] ?? '');
        $shelfCodeInput = (string)($data['shelf_code'] ?? '');
        $containerIdInput = (string)($data['container_id'] ?? '');
        $collectionInput = (string)($data['collection'] ?? '');
        $recordId = archive_insert_manual_record($pdo, [
            'record_type' => 'item',
            'reference_code' => $referenceCode,
            'item_title' => $itemTitle,
            'description' => $description,
            'range_code' => $rangeCodeInput,
            'shelf_code' => $shelfCodeInput,
            'container_id' => $containerIdInput,
            'collection' => $collectionInput,
            'is_unboxed' => (string)($data['is_unboxed'] ?? '0'),
            'restricted' => (string)($data['restricted'] ?? '0'),
            'source_path' => (string)($data['source_path'] ?? 'admin-archive-map-manager'),
        ]);

        $findingAidId = archive_map_resolve_finding_aid_id(
            Flight::db(),
            max(0, (int)($data['finding_aid_id'] ?? 0)),
            trim((string)($data['finding_aid_ref'] ?? ''))
        );
        if ($findingAidId > 0) {
            archive_map_link_box_to_finding_aid(
                Flight::db(),
                $findingAidId,
                $recordId,
                $rangeCodeInput,
                $shelfCodeInput,
                $containerIdInput,
                $collectionInput
            );
        }

        auditLog(Flight::db(), 'archive_map_create', 'archive_record', (string)$recordId, json_encode([
            'item_title' => $itemTitle,
            'reference_code' => $referenceCode,
            'finding_aid_id' => $findingAidId,
        ]));

        $_SESSION['archive_map_notice'] = [
            'type' => 'success',
            'message' => 'Archive record created (ID ' . $recordId . ').',
        ];
    } catch (Throwable $error) {
        $_SESSION['archive_map_notice'] = [
            'type' => 'error',
            'message' => $error->getMessage(),
        ];
    }

    Flight::redirect($redirect);
});

Flight::route('POST /admin/archive-map/update/@id', function($id) {
    Auth::requireRole(['super_admin', 'staff_admin']);

    $recordId = max(0, (int)$id);
    $data = Flight::request()->data;
    $returnQuery = trim((string)($data['return_query'] ?? ''));
    $redirect = '/admin/archive-map' . ($returnQuery !== '' ? ('?' . ltrim($returnQuery, '?')) : '');

    try {
        if ($recordId <= 0) {
            throw new InvalidArgumentException('Invalid record ID.');
        }

        $pdo = archive_open_connection();
        archive_update_manual_record($pdo, $recordId, [
            'record_type' => 'item',
            'reference_code' => (string)($data['reference_code'] ?? ''),
            'item_title' => (string)($data['item_title'] ?? ''),
            'description' => (string)($data['description'] ?? ''),
            'range_code' => (string)($data['range_code'] ?? ''),
            'shelf_code' => (string)($data['shelf_code'] ?? ''),
            'container_id' => (string)($data['container_id'] ?? ''),
            'collection' => (string)($data['collection'] ?? ''),
            'is_unboxed' => (string)($data['is_unboxed'] ?? '0'),
            'restricted' => (string)($data['restricted'] ?? '0'),
        ]);

        $findingAidId = archive_map_resolve_finding_aid_id(
            Flight::db(),
            max(0, (int)($data['finding_aid_id'] ?? 0)),
            trim((string)($data['finding_aid_ref'] ?? ''))
        );
        if ($findingAidId > 0) {
            archive_map_link_box_to_finding_aid(
                Flight::db(),
                $findingAidId,
                $recordId,
                (string)($data['range_code'] ?? ''),
                (string)($data['shelf_code'] ?? ''),
                (string)($data['container_id'] ?? ''),
                (string)($data['collection'] ?? '')
            );
        }

        auditLog(Flight::db(), 'archive_map_update', 'archive_record', (string)$recordId, json_encode([
            'item_title' => (string)($data['item_title'] ?? ''),
            'reference_code' => (string)($data['reference_code'] ?? ''),
            'finding_aid_id' => $findingAidId,
        ]));

        $_SESSION['archive_map_notice'] = [
            'type' => 'success',
            'message' => 'Archive record updated (ID ' . $recordId . ').',
        ];
    } catch (Throwable $error) {
        $_SESSION['archive_map_notice'] = [
            'type' => 'error',
            'message' => $error->getMessage(),
        ];
    }

    Flight::redirect($redirect);
});

Flight::route('GET /admin/archive-map/csv-template', function() {
    Auth::requireRole(['super_admin', 'staff_admin']);
    
    $filename = "archive_map_template.csv";
    $headers = ['range', 'shelf', 'box', 'collection', 'reference_code', 'title', 'description'];
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $fp = fopen('php://output', 'w');
    // Add UTF-8 BOM for Excel compatibility
    fprintf($fp, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($fp, $headers);
    fclose($fp);
    exit;
});

Flight::route('POST /admin/archive-map/import-csv', function() {
    Auth::requireRole(['super_admin', 'staff_admin']);
    
    $redirect = '/admin/archive-map';
    
    if (empty($_FILES['csv_file']['tmp_name'])) {
        $_SESSION['archive_map_notice'] = ['type' => 'error', 'message' => 'No file uploaded.'];
        Flight::redirect($redirect);
        return;
    }
    
    $file = $_FILES['csv_file']['tmp_name'];
    $handle = fopen($file, 'r');
    if (!$handle) {
        $_SESSION['archive_map_notice'] = ['type' => 'error', 'message' => 'Could not read uploaded file.'];
        Flight::redirect($redirect);
        return;
    }
    
    // Handle UTF-8 BOM if present
    $bom = fread($handle, 3);
    if ($bom !== "\xEF\xBB\xBF") {
        rewind($handle);
    }
    
    $header = fgetcsv($handle);
    if (!$header) {
        fclose($handle);
        $_SESSION['archive_map_notice'] = ['type' => 'error', 'message' => 'CSV file is empty or invalid.'];
        Flight::redirect($redirect);
        return;
    }
    
    // Normalize headers (trim and lowercase)
    $header = array_map(fn($h) => strtolower(trim($h)), $header);
    $headerMap = array_flip($header);
    
    // Support aliases for standard terminology
    $findCol = function($aliases) use ($headerMap) {
        foreach ($aliases as $alias) {
            if (isset($headerMap[$alias])) return $headerMap[$alias];
        }
        return -1;
    };
    
    $idxId = $findCol(['reference_code', 'identifier', 'ref_code', 'ref', 'id']);
    $idxTitle = $findCol(['title', 'item_title', 'name']);
    $idxColl = $findCol(['collection', 'container_label', 'box_name']);
    $idxBox = $findCol(['box', 'section_label', 'box_code', 'container_id']);
    $idxRange = $findCol(['range', 'range_code', 'aisle']);
    $idxShelf = $findCol(['shelf', 'shelf_code']);
    $idxDesc = $findCol(['description', 'desc', 'note']);
    $idxUnboxed = $findCol(['is_unboxed', 'unboxed']);

    $pdo = archive_open_connection();
    $successCount = 0;
    $errorCount = 0;
    $errors = [];
    
    $line = 1;
    while (($row = fgetcsv($handle)) !== false) {
        $line++;
        // Skip empty rows
        if (empty(array_filter($row))) continue;
        
        try {
            $data = [
                'identifier' => $idxId >= 0 ? ($row[$idxId] ?? '') : '',
                'title' => $idxTitle >= 0 ? ($row[$idxTitle] ?? '') : '',
                'description' => $idxDesc >= 0 ? ($row[$idxDesc] ?? '') : '',
                'range_code' => $idxRange >= 0 ? ($row[$idxRange] ?? '') : '',
                'shelf_code' => $idxShelf >= 0 ? ($row[$idxShelf] ?? '') : '',
                'section_label' => $idxBox >= 0 ? ($row[$idxBox] ?? '') : '',
                'container_label' => $idxColl >= 0 ? ($row[$idxColl] ?? '') : '',
                'is_unboxed' => $idxUnboxed >= 0 ? ($row[$idxUnboxed] ?? '0') : '0',
                'source_path' => 'csv-import-' . date('Y-m-d')
            ];
            
            if (empty($data['title'])) {
                $errorCount++;
                $errors[] = "Line $line: Title is required.";
                continue;
            }
            
            archive_insert_manual_record($pdo, $data);
            $successCount++;
        } catch (Throwable $e) {
            $errorCount++;
            $errors[] = "Line $line: " . $e->getMessage();
        }
    }
    
    fclose($handle);
    
    auditLog(Flight::db(), 'archive_map_csv_import', 'archive_record', null, json_encode([
        'success' => $successCount, 
        'errors' => $errorCount,
        'details' => array_slice($errors, 0, 10) // Store first 10 errors
    ]));
    
    $msg = "Import complete. $successCount records imported successfully.";
    if ($errorCount > 0) {
        $msg .= " $errorCount records failed. Errors: " . implode('; ', array_slice($errors, 0, 3));
        if ($errorCount > 3) $msg .= "...";
    }
    
    $_SESSION['archive_map_notice'] = [
        'type' => $errorCount === 0 ? 'success' : 'info',
        'message' => $msg,
    ];
    
    Flight::redirect($redirect);
});

Flight::route('POST /admin/archive-map/delete/@id', function($id) {
    Auth::requireRole(['super_admin', 'staff_admin']);

    $recordId = max(0, (int)$id);
    $data = Flight::request()->data;
    $returnQuery = trim((string)($data['return_query'] ?? ''));
    $redirect = '/admin/archive-map' . ($returnQuery !== '' ? ('?' . ltrim($returnQuery, '?')) : '');

    try {
        if ($recordId <= 0) {
            throw new InvalidArgumentException('Invalid record ID.');
        }

        $pdo = archive_open_connection();
        archive_delete_record($pdo, $recordId);

        auditLog(Flight::db(), 'archive_map_soft_delete', 'archive_record', (string)$recordId);

        $_SESSION['archive_map_notice'] = [
            'type' => 'success',
            'message' => 'Archive record removed from inventory (ID ' . $recordId . '). The record is soft-deleted and can be recovered from the database if needed.',
        ];
    } catch (Throwable $error) {
        $_SESSION['archive_map_notice'] = [
            'type' => 'error',
            'message' => $error->getMessage(),
        ];
    }

    Flight::redirect($redirect);
});

// ─────────────────────────────────────────────────────────────────
// ARCHIVE MAP LOCATION HIERARCHY MANAGER (buildings, rooms, shelves, containers)
// ─────────────────────────────────────────────────────────────────

function archive_map_locations_redirect(string $tab): void {
    Flight::redirect('/admin/archive-map/locations?tab=' . urlencode($tab));
}

function archive_map_locations_notice(string $type, string $message): void {
    $_SESSION['archive_map_location_notice'] = [
        'type' => $type,
        'message' => $message,
    ];
}

Flight::route('GET /admin/archive-map/locations', function() {
    Auth::requireRole(['super_admin', 'staff_admin']);

    $tab = trim((string)($_GET['tab'] ?? 'buildings'));
    $validTabs = ['buildings', 'rooms', 'ranges', 'shelves', 'containers'];
    if (!in_array($tab, $validTabs, true)) { $tab = 'buildings'; }
    $buildingFilter = max(0, (int)($_GET['building_id'] ?? 0));
    $roomFilter     = max(0, (int)($_GET['room_id']     ?? 0));
    $rangeFilter    = max(0, (int)($_GET['range_id']    ?? 0));
    $shelfFilter    = max(0, (int)($_GET['shelf_id']    ?? 0));
    $page    = max(1, (int)($_GET['page'] ?? 1));
    $perPage = 20;

    $errorMessage  = '';
    $buildings     = [];
    $rooms         = [];
    $ranges        = [];
    $shelves       = [];
    $containers    = [];
    // Cascading filter dropdown lists (narrowed by parent selection)
    $filterRooms   = [];   // rooms narrowed by building
    $filterRanges  = [];   // ranges narrowed by room
    $filterShelves = [];   // shelves narrowed by range
    // Full lists used in add/edit inline forms
    $allRooms      = [];
    $allRanges     = [];
    $allShelves    = [];
    $total      = 0;
    $totalPages = 1;

    try {
        $pdo = archive_open_connection();

        // ── helper: load rooms optionally filtered by building ──────────────
        $loadRooms = static function(PDO $pdo, int $bid): array {
            $sql = 'SELECT r.id, r.building_id, r.code, r.name, b.code AS building_code, b.name AS building_name
                    FROM archive_rooms r JOIN archive_buildings b ON b.id = r.building_id';
            $p = [];
            if ($bid > 0) { $sql .= ' WHERE r.building_id = :bid'; $p[':bid'] = $bid; }
            $sql .= ' ORDER BY b.code ASC, r.code ASC';
            $st = $pdo->prepare($sql); $st->execute($p); return $st->fetchAll();
        };

        // ── helper: load ranges optionally filtered by room/building ────────
        $loadRanges = static function(PDO $pdo, int $rid, int $bid): array {
            $sql = 'SELECT rg.id, rg.room_id, COALESCE(r.building_id, rg.building_id) AS building_id, rg.code, rg.name,
                           r.code AS room_code, r.name AS room_name,
                           b.code AS building_code, b.name AS building_name
                    FROM archive_ranges rg
                    LEFT JOIN archive_rooms r ON r.id = rg.room_id
                    LEFT JOIN archive_buildings b ON b.id = COALESCE(r.building_id, rg.building_id)';
            $p = [];
            if ($rid > 0) {
                $sql .= ' WHERE rg.room_id = :rid'; $p[':rid'] = $rid;
            } elseif ($bid > 0) {
                $sql .= ' WHERE COALESCE(r.building_id, rg.building_id) = :bid'; $p[':bid'] = $bid;
            }
            $sql .= ' ORDER BY b.code ASC, r.code ASC, rg.code ASC';
            $st = $pdo->prepare($sql); $st->execute($p); return $st->fetchAll();
        };

        // ── helper: load shelves optionally filtered by range/room ──────────
        $loadShelves = static function(PDO $pdo, int $rgid, int $rid): array {
            $sql = 'SELECT s.id, s.range_id, rg.room_id AS room_id, COALESCE(r.building_id, rg.building_id) AS building_id,
                           s.code, s.name, s.legacy_shelf_code,
                           rg.code AS range_code, rg.name AS range_name,
                           r.code AS room_code, r.name AS room_name,
                           b.code AS building_code, b.name AS building_name
                    FROM archive_shelves s
                    LEFT JOIN archive_ranges rg ON rg.id = s.range_id
                    LEFT JOIN archive_rooms r ON r.id = rg.room_id
                    LEFT JOIN archive_buildings b ON b.id = r.building_id';
            $p = [];
            if ($rgid > 0) {
                $sql .= ' WHERE s.range_id = :rgid'; $p[':rgid'] = $rgid;
            } elseif ($rid > 0) {
                $sql .= ' WHERE rg.room_id = :rid'; $p[':rid'] = $rid;
            }
            $sql .= ' ORDER BY b.code ASC, r.code ASC, rg.code ASC, s.code ASC';
            $st = $pdo->prepare($sql); $st->execute($p); return $st->fetchAll();
        };

        switch ($tab) {

            case 'buildings': {
                $total = (int)$pdo->query('SELECT COUNT(*) FROM archive_buildings')->fetchColumn();
                $totalPages = max(1, (int)ceil($total / $perPage));
                $page = min($page, $totalPages);
                $buildings = $pdo->query(
                    'SELECT id, code, name FROM archive_buildings ORDER BY code ASC'
                    . ' LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage)
                )->fetchAll();
                break;
            }

            case 'rooms': {
                $buildings = $pdo->query('SELECT id, code, name FROM archive_buildings ORDER BY code ASC')->fetchAll();
                $w = $buildingFilter > 0 ? ' WHERE r.building_id = :bid' : '';
                $p = $buildingFilter > 0 ? [':bid' => $buildingFilter] : [];
                $stC = $pdo->prepare('SELECT COUNT(*) FROM archive_rooms r' . $w);
                $stC->execute($p);
                $total = (int)$stC->fetchColumn();
                $totalPages = max(1, (int)ceil($total / $perPage));
                $page = min($page, $totalPages);
                $stD = $pdo->prepare(
                    'SELECT r.id, r.building_id, r.code, r.name, b.code AS building_code, b.name AS building_name
                     FROM archive_rooms r JOIN archive_buildings b ON b.id = r.building_id'
                    . $w . ' ORDER BY b.code ASC, r.code ASC'
                    . ' LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage)
                );
                $stD->execute($p);
                $rooms = $stD->fetchAll();
                // All buildings already loaded; rooms data IS the paginated list
                $allRooms = $pdo->query(
                    'SELECT r.id, r.building_id, r.code, r.name, b.code AS building_code, b.name AS building_name
                     FROM archive_rooms r JOIN archive_buildings b ON b.id = r.building_id
                     ORDER BY b.code ASC, r.code ASC'
                )->fetchAll();
                break;
            }

            case 'ranges': {
                $buildings    = $pdo->query('SELECT id, code, name FROM archive_buildings ORDER BY code ASC')->fetchAll();
                $filterRooms  = $loadRooms($pdo, $buildingFilter);   // narrowed by building
                $allRooms     = $loadRooms($pdo, 0);                 // unfiltered for add/edit

                $w = ''; $p = [];
                if ($roomFilter > 0)     { $w = ' WHERE rg.room_id = :rid'; $p[':rid'] = $roomFilter; }
                elseif ($buildingFilter > 0) { $w = ' WHERE COALESCE(r.building_id, rg.building_id) = :bid'; $p[':bid'] = $buildingFilter; }

                $stC = $pdo->prepare('SELECT COUNT(*) FROM archive_ranges rg LEFT JOIN archive_rooms r ON r.id = rg.room_id' . $w);
                $stC->execute($p);
                $total = (int)$stC->fetchColumn();
                $totalPages = max(1, (int)ceil($total / $perPage));
                $page = min($page, $totalPages);
                $stD = $pdo->prepare(
                    'SELECT rg.id, rg.building_id, rg.room_id, rg.code, rg.name,
                            b.code AS building_code, b.name AS building_name,
                            r.code AS room_code, r.name AS room_name
                     FROM archive_ranges rg
                     LEFT JOIN archive_rooms r ON r.id = rg.room_id
                     LEFT JOIN archive_buildings b ON b.id = COALESCE(r.building_id, rg.building_id)'
                    . $w . ' ORDER BY b.code ASC, r.code ASC, rg.code ASC'
                    . ' LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage)
                );
                $stD->execute($p);
                $ranges = $stD->fetchAll();
                break;
            }

            case 'shelves': {
                $buildings    = $pdo->query('SELECT id, code, name FROM archive_buildings ORDER BY code ASC')->fetchAll();
                $filterRooms  = $loadRooms($pdo, $buildingFilter);           // narrowed by building
                $filterRanges = $loadRanges($pdo, $roomFilter, $buildingFilter); // narrowed by room
                $allRooms     = $loadRooms($pdo, 0);
                $allRanges    = $loadRanges($pdo, 0, 0);                      // unfiltered for add/edit

                $w = ''; $p = [];
                if ($rangeFilter > 0)        { $w = ' WHERE s.range_id = :rgid'; $p[':rgid'] = $rangeFilter; }
                elseif ($roomFilter > 0)     { $w = ' WHERE rg.room_id = :rid';  $p[':rid']  = $roomFilter; }
                elseif ($buildingFilter > 0) {
                    $w = ' WHERE COALESCE(r.building_id, rg.building_id) = :bid'; $p[':bid'] = $buildingFilter;
                }

                $stC = $pdo->prepare(
                    'SELECT COUNT(*) FROM archive_shelves s
                     LEFT JOIN archive_ranges rg ON rg.id = s.range_id
                     LEFT JOIN archive_rooms r ON r.id = rg.room_id' . $w
                );
                $stC->execute($p);
                $total = (int)$stC->fetchColumn();
                $totalPages = max(1, (int)ceil($total / $perPage));
                $page = min($page, $totalPages);
                $stD = $pdo->prepare(
                    'SELECT s.id, s.range_id, s.code, s.name, s.legacy_shelf_code,
                            rg.code AS range_code, rg.name AS range_name,
                            r.code AS room_code, r.name AS room_name,
                            b.code AS building_code, b.name AS building_name
                     FROM archive_shelves s
                     LEFT JOIN archive_ranges rg ON rg.id = s.range_id
                     LEFT JOIN archive_rooms r ON r.id = rg.room_id
                     LEFT JOIN archive_buildings b ON b.id = r.building_id'
                    . $w . ' ORDER BY b.code ASC, r.code ASC, rg.code ASC, s.code ASC'
                    . ' LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage)
                );
                $stD->execute($p);
                $shelves = $stD->fetchAll();
                break;
            }

            case 'containers': {
                $buildings     = $pdo->query('SELECT id, code, name FROM archive_buildings ORDER BY code ASC')->fetchAll();
                $filterRooms   = $loadRooms($pdo, $buildingFilter);
                $filterRanges  = $loadRanges($pdo, $roomFilter, $buildingFilter);
                $filterShelves = $loadShelves($pdo, $rangeFilter, $roomFilter);
                $allRooms      = $loadRooms($pdo, 0);
                $allRanges     = $loadRanges($pdo, 0, 0);
                $allShelves    = $loadShelves($pdo, 0, 0);    // unfiltered for add/edit

                $w = ''; $p = [];
                if ($shelfFilter > 0)        { $w = ' WHERE c.shelf_id = :sid';   $p[':sid']  = $shelfFilter; }
                elseif ($rangeFilter > 0)    { $w = ' WHERE s.range_id = :rgid';  $p[':rgid'] = $rangeFilter; }
                elseif ($roomFilter > 0)     { $w = ' WHERE rg.room_id = :rid';   $p[':rid']  = $roomFilter; }
                elseif ($buildingFilter > 0) {
                    $w = ' WHERE COALESCE(r.building_id, rg.building_id) = :bid'; $p[':bid'] = $buildingFilter;
                }

                $stC = $pdo->prepare(
                    'SELECT COUNT(*) FROM archive_containers c
                     JOIN archive_shelves s ON s.id = c.shelf_id
                     LEFT JOIN archive_ranges rg ON rg.id = s.range_id
                     LEFT JOIN archive_rooms r ON r.id = rg.room_id' . $w
                );
                $stC->execute($p);
                $total = (int)$stC->fetchColumn();
                $totalPages = max(1, (int)ceil($total / $perPage));
                $page = min($page, $totalPages);
                $stD = $pdo->prepare(
                    'SELECT c.id, c.shelf_id, c.container_identifier, c.collection_name, c.display_label,
                            s.code AS shelf_code, s.name AS shelf_name,
                            r.code AS room_code, r.name AS room_name,
                            b.code AS building_code, b.name AS building_name,
                            rg.code AS range_code, rg.name AS range_name
                     FROM archive_containers c
                     JOIN archive_shelves s ON s.id = c.shelf_id
                     LEFT JOIN archive_ranges rg ON rg.id = s.range_id
                     LEFT JOIN archive_rooms r ON r.id = rg.room_id
                     LEFT JOIN archive_buildings b ON b.id = r.building_id'
                    . $w . ' ORDER BY b.code ASC, rg.code ASC, r.code ASC, s.code ASC, c.container_identifier ASC'
                    . ' LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage)
                );
                $stD->execute($p);
                $containers = $stD->fetchAll();
                break;
            }
        }
    } catch (Throwable $error) {
        $errorMessage = $error->getMessage();
    }

    $notice = $_SESSION['archive_map_location_notice'] ?? null;
    unset($_SESSION['archive_map_location_notice']);

    Flight::renderLayout('admin/archive_map_locations', [
        'tab'             => $tab,
        'error'           => $errorMessage,
        'notice'          => $notice,
        'building_filter' => $buildingFilter,
        'room_filter'     => $roomFilter,
        'range_filter'    => $rangeFilter,
        'shelf_filter'    => $shelfFilter,
        'page'            => $page,
        'total_pages'     => $totalPages,
        'total'           => $total,
        'per_page'        => $perPage,
        'buildings'       => $buildings,
        'rooms'           => $rooms,
        'ranges'          => $ranges,
        'shelves'         => $shelves,
        'containers'      => $containers,
        'filter_rooms'    => $filterRooms,
        'filter_ranges'   => $filterRanges,
        'filter_shelves'  => $filterShelves,
        'all_rooms'       => $allRooms,
        'all_ranges'      => $allRanges,
        'all_shelves'     => $allShelves,
    ]);
});

Flight::route('POST /admin/archive-map/locations/buildings/create', function() {
    Auth::requireRole(['super_admin', 'staff_admin']);
    $tab = trim((string)(Flight::request()->data['tab'] ?? 'buildings'));

    try {
        $pdo = archive_open_connection();
        $stmt = $pdo->prepare('INSERT INTO archive_buildings (code, name) VALUES (:code, :name)');
        $stmt->execute([
            ':code' => trim((string)(Flight::request()->data['code'] ?? '')),
            ':name' => trim((string)(Flight::request()->data['name'] ?? '')),
        ]);
        archive_map_locations_notice('success', 'Building created.');
    } catch (Throwable $e) {
        archive_map_locations_notice('error', $e->getMessage());
    }
    archive_map_locations_redirect($tab);
});

Flight::route('POST /admin/archive-map/locations/buildings/update/@id', function($id) {
    Auth::requireRole(['super_admin', 'staff_admin']);
    $tab = trim((string)(Flight::request()->data['tab'] ?? 'buildings'));

    try {
        $pdo = archive_open_connection();
        $stmt = $pdo->prepare('UPDATE archive_buildings SET code = :code, name = :name WHERE id = :id');
        $stmt->execute([
            ':id' => max(0, (int)$id),
            ':code' => trim((string)(Flight::request()->data['code'] ?? '')),
            ':name' => trim((string)(Flight::request()->data['name'] ?? '')),
        ]);
        archive_map_locations_notice('success', 'Building updated.');
    } catch (Throwable $e) {
        archive_map_locations_notice('error', $e->getMessage());
    }
    archive_map_locations_redirect($tab);
});

Flight::route('POST /admin/archive-map/locations/buildings/delete/@id', function($id) {
    Auth::requireRole(['super_admin', 'staff_admin']);
    $tab = trim((string)(Flight::request()->data['tab'] ?? 'buildings'));

    try {
        $pdo = archive_open_connection();
        $stmt = $pdo->prepare('DELETE FROM archive_buildings WHERE id = :id');
        $stmt->execute([':id' => max(0, (int)$id)]);
        archive_map_locations_notice('success', 'Building deleted.');
    } catch (Throwable $e) {
        archive_map_locations_notice('error', $e->getMessage());
    }
    archive_map_locations_redirect($tab);
});

Flight::route('POST /admin/archive-map/locations/ranges/create', function() {
    Auth::requireRole(['super_admin', 'staff_admin']);
    $tab = trim((string)(Flight::request()->data['tab'] ?? 'ranges'));

    try {
        $pdo = archive_open_connection();
        $roomId = max(0, (int)(Flight::request()->data['room_id'] ?? 0));
        $bStmt = $pdo->prepare('SELECT building_id FROM archive_rooms WHERE id = :id LIMIT 1');
        $bStmt->execute([':id' => $roomId]);
        $buildingId = (int)$bStmt->fetchColumn();
        if ($buildingId <= 0) {
            throw new RuntimeException('Invalid room selection.');
        }

        $stmt = $pdo->prepare('INSERT INTO archive_ranges (building_id, room_id, code, name) VALUES (:building_id, :room_id, :code, :name)');
        $stmt->execute([
            ':building_id' => $buildingId,
            ':room_id' => $roomId,
            ':code' => trim((string)(Flight::request()->data['code'] ?? '')),
            ':name' => trim((string)(Flight::request()->data['name'] ?? '')),
        ]);
        archive_map_locations_notice('success', 'Range created.');
    } catch (Throwable $e) {
        archive_map_locations_notice('error', $e->getMessage());
    }
    archive_map_locations_redirect($tab);
});

Flight::route('POST /admin/archive-map/locations/ranges/update/@id', function($id) {
    Auth::requireRole(['super_admin', 'staff_admin']);
    $tab = trim((string)(Flight::request()->data['tab'] ?? 'ranges'));

    try {
        $pdo = archive_open_connection();
        $roomId = max(0, (int)(Flight::request()->data['room_id'] ?? 0));
        $bStmt = $pdo->prepare('SELECT building_id FROM archive_rooms WHERE id = :id LIMIT 1');
        $bStmt->execute([':id' => $roomId]);
        $buildingId = (int)$bStmt->fetchColumn();
        if ($buildingId <= 0) {
            throw new RuntimeException('Invalid room selection.');
        }

        $stmt = $pdo->prepare('UPDATE archive_ranges SET building_id = :building_id, room_id = :room_id, code = :code, name = :name WHERE id = :id');
        $stmt->execute([
            ':id' => max(0, (int)$id),
            ':building_id' => $buildingId,
            ':room_id' => $roomId,
            ':code' => trim((string)(Flight::request()->data['code'] ?? '')),
            ':name' => trim((string)(Flight::request()->data['name'] ?? '')),
        ]);
        archive_map_locations_notice('success', 'Range updated.');
    } catch (Throwable $e) {
        archive_map_locations_notice('error', $e->getMessage());
    }
    archive_map_locations_redirect($tab);
});

Flight::route('POST /admin/archive-map/locations/ranges/delete/@id', function($id) {
    Auth::requireRole(['super_admin', 'staff_admin']);
    $tab = trim((string)(Flight::request()->data['tab'] ?? 'ranges'));

    try {
        $pdo = archive_open_connection();
        $stmt = $pdo->prepare('DELETE FROM archive_ranges WHERE id = :id');
        $stmt->execute([':id' => max(0, (int)$id)]);
        archive_map_locations_notice('success', 'Range deleted.');
    } catch (Throwable $e) {
        archive_map_locations_notice('error', $e->getMessage());
    }
    archive_map_locations_redirect($tab);
});

Flight::route('POST /admin/archive-map/locations/rooms/create', function() {
    Auth::requireRole(['super_admin', 'staff_admin']);
    $tab = trim((string)(Flight::request()->data['tab'] ?? 'rooms'));

    try {
        $pdo = archive_open_connection();
        $buildingId = max(0, (int)(Flight::request()->data['building_id'] ?? 0));
        if ($buildingId <= 0) {
            throw new RuntimeException('Invalid building selection.');
        }
        $stmt = $pdo->prepare('INSERT INTO archive_rooms (building_id, code, name) VALUES (:building_id, :code, :name)');
        $stmt->execute([
            ':building_id' => $buildingId,
            ':code' => trim((string)(Flight::request()->data['code'] ?? '')),
            ':name' => trim((string)(Flight::request()->data['name'] ?? '')),
        ]);
        archive_map_locations_notice('success', 'Room created.');
    } catch (Throwable $e) {
        archive_map_locations_notice('error', $e->getMessage());
    }
    archive_map_locations_redirect($tab);
});

Flight::route('POST /admin/archive-map/locations/rooms/update/@id', function($id) {
    Auth::requireRole(['super_admin', 'staff_admin']);
    $tab = trim((string)(Flight::request()->data['tab'] ?? 'rooms'));

    try {
        $pdo = archive_open_connection();
        $buildingId = max(0, (int)(Flight::request()->data['building_id'] ?? 0));
        if ($buildingId <= 0) {
            throw new RuntimeException('Invalid building selection.');
        }
        $stmt = $pdo->prepare('UPDATE archive_rooms SET building_id = :building_id, code = :code, name = :name WHERE id = :id');
        $stmt->execute([
            ':id' => max(0, (int)$id),
            ':building_id' => $buildingId,
            ':code' => trim((string)(Flight::request()->data['code'] ?? '')),
            ':name' => trim((string)(Flight::request()->data['name'] ?? '')),
        ]);
        archive_map_locations_notice('success', 'Room updated.');
    } catch (Throwable $e) {
        archive_map_locations_notice('error', $e->getMessage());
    }
    archive_map_locations_redirect($tab);
});

Flight::route('POST /admin/archive-map/locations/rooms/delete/@id', function($id) {
    Auth::requireRole(['super_admin', 'staff_admin']);
    $tab = trim((string)(Flight::request()->data['tab'] ?? 'rooms'));

    try {
        $pdo = archive_open_connection();
        $stmt = $pdo->prepare('DELETE FROM archive_rooms WHERE id = :id');
        $stmt->execute([':id' => max(0, (int)$id)]);
        archive_map_locations_notice('success', 'Room deleted.');
    } catch (Throwable $e) {
        archive_map_locations_notice('error', $e->getMessage());
    }
    archive_map_locations_redirect($tab);
});

Flight::route('POST /admin/archive-map/locations/shelves/create', function() {
    Auth::requireRole(['super_admin', 'staff_admin']);
    $tab = trim((string)(Flight::request()->data['tab'] ?? 'shelves'));

    try {
        $pdo = archive_open_connection();
        $stmt = $pdo->prepare('INSERT INTO archive_shelves (range_id, code, name, legacy_shelf_code) VALUES (:range_id, :code, :name, :legacy_shelf_code)');
        $stmt->execute([
            ':range_id' => max(0, (int)(Flight::request()->data['range_id'] ?? 0)),
            ':code' => trim((string)(Flight::request()->data['code'] ?? '')),
            ':name' => trim((string)(Flight::request()->data['name'] ?? '')),
            ':legacy_shelf_code' => trim((string)(Flight::request()->data['legacy_shelf_code'] ?? '')),
        ]);
        archive_map_locations_notice('success', 'Shelf created.');
    } catch (Throwable $e) {
        archive_map_locations_notice('error', $e->getMessage());
    }
    archive_map_locations_redirect($tab);
});

Flight::route('POST /admin/archive-map/locations/shelves/update/@id', function($id) {
    Auth::requireRole(['super_admin', 'staff_admin']);
    $tab = trim((string)(Flight::request()->data['tab'] ?? 'shelves'));

    try {
        $pdo = archive_open_connection();
        $stmt = $pdo->prepare('UPDATE archive_shelves SET range_id = :range_id, code = :code, name = :name, legacy_shelf_code = :legacy_shelf_code WHERE id = :id');
        $stmt->execute([
            ':id' => max(0, (int)$id),
            ':range_id' => max(0, (int)(Flight::request()->data['range_id'] ?? 0)),
            ':code' => trim((string)(Flight::request()->data['code'] ?? '')),
            ':name' => trim((string)(Flight::request()->data['name'] ?? '')),
            ':legacy_shelf_code' => trim((string)(Flight::request()->data['legacy_shelf_code'] ?? '')),
        ]);
        archive_map_locations_notice('success', 'Shelf updated.');
    } catch (Throwable $e) {
        archive_map_locations_notice('error', $e->getMessage());
    }
    archive_map_locations_redirect($tab);
});

Flight::route('POST /admin/archive-map/locations/shelves/delete/@id', function($id) {
    Auth::requireRole(['super_admin', 'staff_admin']);
    $tab = trim((string)(Flight::request()->data['tab'] ?? 'shelves'));

    try {
        $pdo = archive_open_connection();
        $stmt = $pdo->prepare('DELETE FROM archive_shelves WHERE id = :id');
        $stmt->execute([':id' => max(0, (int)$id)]);
        archive_map_locations_notice('success', 'Shelf deleted.');
    } catch (Throwable $e) {
        archive_map_locations_notice('error', $e->getMessage());
    }
    archive_map_locations_redirect($tab);
});

Flight::route('POST /admin/archive-map/locations/containers/create', function() {
    Auth::requireRole(['super_admin', 'staff_admin']);
    $tab = trim((string)(Flight::request()->data['tab'] ?? 'containers'));

    try {
        $pdo = archive_open_connection();
        $stmt = $pdo->prepare('INSERT INTO archive_containers (shelf_id, container_identifier, collection_name, display_label) VALUES (:shelf_id, :container_identifier, :collection_name, :display_label)');
        $stmt->execute([
            ':shelf_id' => max(0, (int)(Flight::request()->data['shelf_id'] ?? 0)),
            ':container_identifier' => trim((string)(Flight::request()->data['container_identifier'] ?? '')),
            ':collection_name' => trim((string)(Flight::request()->data['collection_name'] ?? '')),
            ':display_label' => trim((string)(Flight::request()->data['display_label'] ?? '')),
        ]);
        archive_map_locations_notice('success', 'Container created.');
    } catch (Throwable $e) {
        archive_map_locations_notice('error', $e->getMessage());
    }
    archive_map_locations_redirect($tab);
});

Flight::route('POST /admin/archive-map/locations/containers/update/@id', function($id) {
    Auth::requireRole(['super_admin', 'staff_admin']);
    $tab = trim((string)(Flight::request()->data['tab'] ?? 'containers'));

    try {
        $pdo = archive_open_connection();
        $stmt = $pdo->prepare('UPDATE archive_containers SET shelf_id = :shelf_id, container_identifier = :container_identifier, collection_name = :collection_name, display_label = :display_label WHERE id = :id');
        $stmt->execute([
            ':id' => max(0, (int)$id),
            ':shelf_id' => max(0, (int)(Flight::request()->data['shelf_id'] ?? 0)),
            ':container_identifier' => trim((string)(Flight::request()->data['container_identifier'] ?? '')),
            ':collection_name' => trim((string)(Flight::request()->data['collection_name'] ?? '')),
            ':display_label' => trim((string)(Flight::request()->data['display_label'] ?? '')),
        ]);
        archive_map_locations_notice('success', 'Container updated.');
    } catch (Throwable $e) {
        archive_map_locations_notice('error', $e->getMessage());
    }
    archive_map_locations_redirect($tab);
});

Flight::route('POST /admin/archive-map/locations/containers/delete/@id', function($id) {
    Auth::requireRole(['super_admin', 'staff_admin']);
    $tab = trim((string)(Flight::request()->data['tab'] ?? 'containers'));

    try {
        $pdo = archive_open_connection();
        $stmt = $pdo->prepare('DELETE FROM archive_containers WHERE id = :id');
        $stmt->execute([':id' => max(0, (int)$id)]);
        archive_map_locations_notice('success', 'Container deleted.');
    } catch (Throwable $e) {
        archive_map_locations_notice('error', $e->getMessage());
    }
    archive_map_locations_redirect($tab);
});


// ═══════════════════════════════════════════════════════════════════
// DACS XML EXPORT ENDPOINTS (Archive Data Export)

/**
 * Test endpoint for DACS export API
 */
Flight::route('GET /api/archive/export/test', function() {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'status' => 'ok',
        'message' => 'DACS export API is working',
        'endpoints' => [
            'Full export' => 'GET /api/archive/export/dacs',
            'Export by ID' => 'GET /api/archive/export/dacs?id=1',
            'Search export' => 'GET /api/archive/export/dacs?search=photograph',
            'JSON format' => 'GET /api/archive/export/dacs?format=json',
            'Test this endpoint' => 'GET /api/archive/export/test',
        ]
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
});
// ═══════════════════════════════════════════════════════════════════

/**
 * GET /api/archive/export/dacs
 * Export archive records as DACS-compliant XML
 * 
 * Query Parameters:
 *   - id=<id>       : Export single record by ID
 *   - search=<term> : Export filtered results matching search term
 *   - format=json   : Return as JSON instead of XML (optional)
 * 
 * Examples:
 *   GET /api/archive/export/dacs                    → Full export
 *   GET /api/archive/export/dacs?id=123              → Single record
 *   GET /api/archive/export/dacs?search=photograph → Search results
 *   GET /api/archive/export/dacs?format=json        → JSON format
 */
Flight::route('GET /api/archive/export/dacs', function() {
    try {
        // Get query parameters
        $recordId = isset(Flight::request()->query->id) ? (int)Flight::request()->query->id : null;
        $searchTerm = trim((string)(Flight::request()->query->search ?? ''));
        $format = trim((string)(Flight::request()->query->format ?? 'xml'));
        
        // Connect to archive database
        $pdo = archive_open_connection();
        
        // Fetch records
        $records = [];
        if ($recordId !== null && $recordId > 0) {
            $records = archive_export_get_records($pdo, $recordId);
        } elseif (!empty($searchTerm)) {
            $records = archive_export_get_records($pdo, null, $searchTerm);
        } else {
            $records = archive_export_get_records($pdo);
        }
        
        if ($format === 'json') {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'export_type' => 'dacs',
                'format' => 'json',
                'record_count' => count($records),
                'export_timestamp' => date('Y-m-d\TH:i:s\Z'),
                'records' => $records,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        } else {
            // XML format
            $repositoryName = Flight::getSettings()['site_title'] ?? 'Archive';
            $xml = archive_dacs_records_to_xml($records, $repositoryName);
            
            header('Content-Type: application/xml; charset=utf-8');
            header('Content-Disposition: inline; filename="archive-export-' . date('Y-m-d-His') . '.xml"');
            echo $xml;
        }
        
    } catch (Throwable $error) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'error' => 'Export failed',
            'message' => $error->getMessage(),
                'trace' => defined('DEBUG_MODE') ? $error->getTraceAsString() : null,
        ], JSON_PRETTY_PRINT);
    }
});

/**
 * GET /admin/archive-map/export/dacs
 * Admin-authenticated DACS export endpoint
 * Returns formatted XML for archive records
 */
Flight::route('GET /admin/archive-map/export/dacs', function() {
    Auth::requireRole(['super_admin', 'staff_admin']);
    
    $recordId = isset(Flight::request()->query->id) ? (int)Flight::request()->query->id : null;
    $searchTerm = trim((string)(Flight::request()->query->search ?? ''));
    
    try {
        $pdo = archive_open_connection();
        
        if ($recordId !== null) {
            $records = archive_export_get_records($pdo, $recordId);
        } elseif ($searchTerm !== '') {
            $records = archive_export_get_records($pdo, null, $searchTerm);
        } else {
            $records = archive_export_get_records($pdo);
        }
        
        $repositoryName = Flight::getSettings()['site_title'] ?? 'Archive';
        $xml = archive_dacs_records_to_xml($records, $repositoryName);
        
        header('Content-Type: application/xml; charset=utf-8');
        header('Content-Disposition: attachment; filename="archive-dacs-export-' . date('Y-m-d-His') . '.xml"');
        echo $xml;
        
    } catch (Throwable $error) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'error' => 'Export failed',
            'message' => $error->getMessage(),
        ], JSON_PRETTY_PRINT);
    }
});

// ── Bulk Move / Relocate Records ─────────────────────────────────
Flight::route('POST /admin/archive-map/bulk-move', function() {
    Auth::requireRole(['super_admin', 'staff_admin']);
    $data = Flight::request()->data;
    $returnQuery = trim((string)($data['return_query'] ?? ''));
    $redirect = '/admin/archive-map' . ($returnQuery !== '' ? ('?' . ltrim($returnQuery, '?')) : '');

    try {
        $ids = $data['ids'] ?? [];
        if (!is_array($ids)) {
            $ids = [];
        }
        $targetRange = trim((string)($data['target_range'] ?? ''));
        $targetShelf = trim((string)($data['target_shelf'] ?? ''));
        $targetBox   = trim((string)($data['target_container_id'] ?? ''));

        $pdo = archive_open_connection();
        $moved = archive_bulk_move_records($pdo, $ids, $targetRange, $targetShelf, $targetBox);

        auditLog(Flight::db(), 'archive_map_bulk_move', 'archive_record', null, json_encode([
            'moved' => $moved,
            'range' => $targetRange,
            'shelf' => $targetShelf,
            'container_id' => $targetBox,
        ]));

        $_SESSION['archive_map_notice'] = [
            'type' => 'success',
            'message' => "Relocated {$moved} archive record(s).",
        ];
    } catch (Throwable $error) {
        $_SESSION['archive_map_notice'] = [
            'type' => 'error',
            'message' => $error->getMessage(),
        ];
    }

    Flight::redirect($redirect);
});

// ── Filtered CSV Export ──────────────────────────────────────────
Flight::route('GET /admin/archive-map/export/csv', function() {
    Auth::requireRole(['super_admin', 'staff_admin']);
    $query            = trim((string)($_GET['q'] ?? ''));
    $rangeCode        = trim((string)($_GET['range'] ?? ''));
    $shelfCode        = trim((string)($_GET['shelf'] ?? ''));
    $restrictedFilter = trim((string)($_GET['restricted'] ?? ''));

    $pdo = archive_open_connection();
    $data = archive_search_paginated($pdo, $query, 1, 500, 'item', $rangeCode, $shelfCode, $restrictedFilter);
    $rows = $data['results'];

    // If filtered result has more than 500 rows, stream up to 25,000 directly
    if ($data['total'] > 500) {
        $where = ['deleted_at IS NULL'];
        $params = [];
        if ($rangeCode !== '') { $where[] = 'range_code = ?'; $params[] = $rangeCode; }
        if ($shelfCode !== '') { $where[] = 'shelf_code = ?'; $params[] = $shelfCode; }
        if ($restrictedFilter === 'only') { $where[] = 'COALESCE(restricted, 0) = 1'; }
        elseif ($restrictedFilter === 'hide') { $where[] = 'COALESCE(restricted, 0) = 0'; }
        if ($query !== '') {
            $like = '%' . $query . '%';
            $where[] = '(reference_code LIKE ? OR item_title LIKE ? OR description LIKE ? OR location_path LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }
        $stmt = $pdo->prepare(
            'SELECT range_code, shelf_code, container_id, reference_code, item_title, collection, COALESCE(restricted, 0) AS restricted, description
             FROM records WHERE ' . implode(' AND ', $where) . ' ORDER BY sort_key LIMIT 25000'
        );
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
    }

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="archive-map-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Range', 'Shelf', 'Container ID', 'Reference Code', 'Title', 'Collection', 'Restricted', 'Description / Notes']);
    foreach ($rows as $r) {
        fputcsv($out, [
            $r['range_code'] ?? '',
            $r['shelf_code'] ?? '',
            $r['container_id'] ?? '',
            $r['reference_code'] ?? '',
            $r['item_title'] ?? '',
            $r['collection'] ?? '',
            !empty($r['restricted']) ? 'YES' : 'NO',
            $r['description'] ?? '',
        ]);
    }
    fclose($out);
    exit;
});

// ── Fast FTS5 Archive Search API (for Booking Pull List pickers) ──
Flight::route('GET /api/archive/search', function() {
    if (!Auth::isLoggedIn()) {
        Flight::halt(401);
        return;
    }
    $settings = Flight::getSettings();
    $isStaff = in_array(Auth::role(), ['super_admin', 'staff_admin', 'staff_view'], true);
    if (!$isStaff && ($settings['public_catalog_enabled'] ?? '1') !== '1') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['results' => [], 'total' => 0, 'disabled' => true]);
        return;
    }
    $query   = trim((string)($_GET['q'] ?? ''));
    $perPage = max(1, min(30, (int)($_GET['per_page'] ?? 10)));
    header('Content-Type: application/json; charset=utf-8');
    if (strlen($query) < 2) {
        echo json_encode(['results' => [], 'total' => 0]);
        return;
    }
    try {
        $pdo  = archive_open_connection();
        $restrictedFilter = (!$isStaff && ($settings['public_hide_restricted'] ?? '0') === '1') ? 'hide' : '';
        $data = archive_search_paginated($pdo, $query, 1, $perPage, 'item', '', '', $restrictedFilter);
        $rows = array_map(static function(array $r): array {
            return [
                'id'             => (int)$r['id'],
                'title'          => (string)($r['item_title'] ?? ''),
                'item_title'     => (string)($r['item_title'] ?? ''),
                'identifier'     => (string)($r['reference_code'] ?? ''),
                'reference_code' => (string)($r['reference_code'] ?? ''),
                'range_code'     => (string)($r['range_code'] ?? ''),
                'shelf_code'     => (string)($r['shelf_code'] ?? ''),
                'container_id'   => (string)($r['container_id'] ?? ''),
                'collection'     => (string)($r['collection'] ?? ''),
                'restricted'     => (int)($r['restricted'] ?? 0),
            ];
        }, $data['results']);
        echo json_encode(['results' => $rows, 'total' => (int)$data['total']]);
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['results' => [], 'error' => 'Search failed']);
    }
});

// ── Printable Pull List ──────────────────────────────────────────
Flight::route('GET /admin/archive-map/print', function() {
    Auth::requireRole(['super_admin', 'staff_admin', 'staff_view']);
    $query            = trim((string)($_GET['q'] ?? ''));
    $rangeCode        = trim((string)($_GET['range'] ?? ''));
    $shelfCode        = trim((string)($_GET['shelf'] ?? ''));
    $restrictedFilter = trim((string)($_GET['restricted'] ?? ''));

    $pdo = archive_open_connection();
    $data = archive_search_paginated($pdo, $query, 1, 500, 'item', $rangeCode, $shelfCode, $restrictedFilter);
    $rows = $data['results'];

    Flight::render('admin/archive_map_print', [
        'site_title' => Flight::getSettings()['site_title'] ?? 'Athenaeum',
        'settings' => Flight::getSettings(),
        'rows' => $rows,
        'query' => $query,
        'range_code' => $rangeCode,
        'shelf_code' => $shelfCode,
        'restricted_filter' => $restrictedFilter,
    ]);
});

