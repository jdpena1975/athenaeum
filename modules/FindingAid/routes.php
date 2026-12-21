<?php
function findingAidStatuses(): array {
    return ['draft', 'staged', 'ingested', 'published'];
}

function findingAidComponentLevels(): array {
    return ['series', 'subseries', 'file', 'item', 'container'];
}

function findingAidPayloadFromRequest($data): array {
    $status = trim((string)($data->ingest_status ?? 'draft'));
    if (!in_array($status, findingAidStatuses(), true)) {
        $status = 'draft';
    }

    return [
        'identifier' => trim((string)($data->identifier ?? '')),
        'title' => trim((string)($data->title ?? '')),
        'creator' => trim((string)($data->creator ?? '')),
        'date_expression' => trim((string)($data->date_expression ?? '')),
        'extent' => trim((string)($data->extent ?? '')),
        'abstract' => trim((string)($data->abstract ?? '')),
        'biographical_history' => trim((string)($data->biographical_history ?? '')),
        'scope_content' => trim((string)($data->scope_content ?? '')),
        'arrangement' => trim((string)($data->arrangement ?? '')),
        'access_restrictions' => trim((string)($data->access_restrictions ?? '')),
        'use_restrictions' => trim((string)($data->use_restrictions ?? '')),
        'preferred_citation' => trim((string)($data->preferred_citation ?? '')),
        'repository_name' => trim((string)($data->repository_name ?? '')),
        'language_note' => trim((string)($data->language_note ?? '')),
        'finding_aid_text' => trim((string)($data->finding_aid_text ?? '')),
        'source_filename' => trim((string)($data->source_filename ?? '')),
        'ingest_status' => $status,
    ];
}

function findingAidBaseQueryParams(): array {
    return array_filter([
        'q' => trim((string)(Flight::request()->query->q ?? '')),
        'status' => trim((string)(Flight::request()->query->status ?? '')),
    ], static fn($value) => $value !== '');
}

function findingAidComponentPayloadFromRequest($data): array {
    $levels = findingAidComponentLevels();
    $level = trim((string)($data->component_level ?? 'series'));
    if (!in_array($level, $levels, true)) {
        $level = 'series';
    }

    return [
        'parent_component_id' => max(0, (int)($data->parent_component_id ?? 0)),
        'component_level' => $level,
        'component_code' => trim((string)($data->component_code ?? '')),
        'title' => trim((string)($data->title ?? '')),
        'date_expression' => trim((string)($data->date_expression ?? '')),
        'extent' => trim((string)($data->extent ?? '')),
        'scope_content' => trim((string)($data->scope_content ?? '')),
        'arrangement_note' => trim((string)($data->arrangement_note ?? '')),
        'archive_record_id' => max(0, (int)($data->archive_record_id ?? 0)),
        'range_code' => trim((string)($data->range_code ?? '')),
        'shelf_code' => trim((string)($data->shelf_code ?? '')),
        'section_label' => trim((string)($data->section_label ?? '')),
        'container_label' => trim((string)($data->container_label ?? '')),
        'folder_label' => trim((string)($data->folder_label ?? '')),
        'sort_order' => max(0, (int)($data->sort_order ?? 0)),
    ];
}

function findingAidComponentBoxesFromRequest($data): array {
    $raw = (string)($data->boxes_json ?? '[]');
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        return [];
    }

    $boxes = [];
    foreach ($decoded as $index => $row) {
        if (!is_array($row)) {
            continue;
        }

        $rangeCode = trim((string)($row['range_code'] ?? ''));
        $shelfCode = trim((string)($row['shelf_code'] ?? ''));
        $sectionLabel = trim((string)($row['section_label'] ?? ''));
        $containerLabel = trim((string)($row['container_label'] ?? ''));
        $folderLabel = trim((string)($row['folder_label'] ?? ''));
        $note = trim((string)($row['note'] ?? ''));
        $archiveRecordId = max(0, (int)($row['archive_record_id'] ?? 0));

        if (
            $archiveRecordId <= 0 &&
            $rangeCode === '' &&
            $shelfCode === '' &&
            $sectionLabel === '' &&
            $containerLabel === '' &&
            $folderLabel === ''
        ) {
            continue;
        }

        $boxes[] = [
            'archive_record_id' => $archiveRecordId > 0 ? $archiveRecordId : null,
            'range_code' => $rangeCode,
            'shelf_code' => $shelfCode,
            'section_label' => $sectionLabel,
            'container_label' => $containerLabel,
            'folder_label' => $folderLabel,
            'note' => $note,
            'sort_order' => max(0, (int)($row['sort_order'] ?? $index)),
        ];
    }

    return $boxes;
}

function findingAidSaveComponentBoxes(PDO $db, int $componentId, array $boxes): void {
    $deleteStmt = $db->prepare('DELETE FROM finding_aid_component_boxes WHERE finding_aid_component_id = ?');
    $deleteStmt->execute([$componentId]);

    if (empty($boxes)) {
        $legacyClear = $db->prepare(
            'UPDATE finding_aid_components
             SET archive_record_id = NULL,
                 range_code = "",
                 shelf_code = "",
                 section_label = "",
                 container_label = "",
                 folder_label = ""
             WHERE id = ?'
        );
        $legacyClear->execute([$componentId]);
        return;
    }

    $insertStmt = $db->prepare(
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

    foreach ($boxes as $box) {
        $insertStmt->execute([
            $componentId,
            $box['archive_record_id'],
            $box['range_code'],
            $box['shelf_code'],
            $box['section_label'],
            $box['container_label'],
            $box['folder_label'],
            $box['note'],
            $box['sort_order'],
        ]);
    }

    $first = $boxes[0];
    $legacyUpdate = $db->prepare(
        'UPDATE finding_aid_components
         SET archive_record_id = ?,
             range_code = ?,
             shelf_code = ?,
             section_label = ?,
             container_label = ?,
             folder_label = ?
         WHERE id = ?'
    );
    $legacyUpdate->execute([
        $first['archive_record_id'],
        $first['range_code'],
        $first['shelf_code'],
        $first['section_label'],
        $first['container_label'],
        $first['folder_label'],
        $componentId,
    ]);
}

// ─────────────────────────────────────────────────────────────────
// FINDING AID MANAGER
// ─────────────────────────────────────────────────────────────────

Flight::route('GET /admin/finding-aids', function() {
    Auth::requireRole(['super_admin', 'staff_admin']);

    $db = Flight::db();
    $query = trim((string)(Flight::request()->query->q ?? ''));
    $status = trim((string)(Flight::request()->query->status ?? ''));
    $editId = max(0, (int)(Flight::request()->query->edit ?? 0));
    $statuses = findingAidStatuses();

    $where = [];
    $params = [];
    if ($query !== '') {
        $where[] = '(title LIKE ? OR identifier LIKE ? OR creator LIKE ? OR abstract LIKE ? OR scope_content LIKE ?)';
        $like = '%' . $query . '%';
        array_push($params, $like, $like, $like, $like, $like);
    }
    if ($status !== '' && in_array($status, $statuses, true)) {
        $where[] = 'ingest_status = ?';
        $params[] = $status;
    }

    $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';
    $stmt = $db->prepare("SELECT * FROM finding_aids {$whereSql} ORDER BY updated_at DESC, id DESC");
    $stmt->execute($params);
    $findingAids = $stmt->fetchAll();

    $editFindingAid = null;
    if ($editId > 0) {
        $editStmt = $db->prepare('SELECT * FROM finding_aids WHERE id = ? LIMIT 1');
        $editStmt->execute([$editId]);
        $editFindingAid = $editStmt->fetch() ?: null;
    }

    $counts = [];
    foreach ($statuses as $statusKey) {
        $countStmt = $db->prepare('SELECT COUNT(*) FROM finding_aids WHERE ingest_status = ?');
        $countStmt->execute([$statusKey]);
        $counts[$statusKey] = (int)$countStmt->fetchColumn();
    }

    $notice = $_SESSION['finding_aid_notice'] ?? null;
    unset($_SESSION['finding_aid_notice']);

    Flight::renderLayout('admin/finding_aids', [
        'finding_aids' => $findingAids,
        'edit_finding_aid' => $editFindingAid,
        'finding_aid_statuses' => $statuses,
        'finding_aid_counts' => $counts,
        'query' => $query,
        'status' => $status,
        'notice' => $notice,
    ]);
});

Flight::route('POST /admin/finding-aids/create', function() {
    Auth::requireRole(['super_admin', 'staff_admin']);

    $db = Flight::db();
    $data = findingAidPayloadFromRequest(Flight::request()->data);
    $redirect = '/admin/finding-aids';

    try {
        if ($data['title'] === '') {
            throw new InvalidArgumentException('Title is required.');
        }

        $stmt = $db->prepare(
            'INSERT INTO finding_aids (
                identifier, title, creator, date_expression, extent, abstract,
                biographical_history, scope_content, arrangement, access_restrictions,
                use_restrictions, preferred_citation, repository_name, language_note,
                finding_aid_text, source_filename, ingest_status, created_by, updated_by
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['identifier'],
            $data['title'],
            $data['creator'],
            $data['date_expression'],
            $data['extent'],
            $data['abstract'],
            $data['biographical_history'],
            $data['scope_content'],
            $data['arrangement'],
            $data['access_restrictions'],
            $data['use_restrictions'],
            $data['preferred_citation'],
            $data['repository_name'],
            $data['language_note'],
            $data['finding_aid_text'],
            $data['source_filename'],
            $data['ingest_status'],
            Auth::user(),
            Auth::user(),
        ]);

        $findingAidId = (int)$db->lastInsertId();
        auditLog($db, 'finding_aid_create', 'finding_aid', (string)$findingAidId, json_encode([
            'title' => $data['title'],
            'identifier' => $data['identifier'],
            'status' => $data['ingest_status'],
        ]));

        $_SESSION['finding_aid_notice'] = [
            'type' => 'success',
            'message' => 'Finding aid created (ID ' . $findingAidId . ').',
        ];
    } catch (Throwable $error) {
        $_SESSION['finding_aid_notice'] = [
            'type' => 'error',
            'message' => $error->getMessage(),
        ];
    }

    Flight::redirect($redirect);
});

Flight::route('POST /admin/finding-aids/update/@id', function($id) {
    Auth::requireRole(['super_admin', 'staff_admin']);

    $db = Flight::db();
    $findingAidId = max(0, (int)$id);
    $data = findingAidPayloadFromRequest(Flight::request()->data);
    $baseParams = findingAidBaseQueryParams();
    $baseParams['edit'] = (string)$findingAidId;
    $redirect = '/admin/finding-aids' . (count($baseParams) ? ('?' . http_build_query($baseParams)) : '');

    try {
        if ($findingAidId <= 0) {
            throw new InvalidArgumentException('Invalid finding aid ID.');
        }
        if ($data['title'] === '') {
            throw new InvalidArgumentException('Title is required.');
        }

        $stmt = $db->prepare(
            'UPDATE finding_aids SET
                identifier = ?,
                title = ?,
                creator = ?,
                date_expression = ?,
                extent = ?,
                abstract = ?,
                biographical_history = ?,
                scope_content = ?,
                arrangement = ?,
                access_restrictions = ?,
                use_restrictions = ?,
                preferred_citation = ?,
                repository_name = ?,
                language_note = ?,
                finding_aid_text = ?,
                source_filename = ?,
                ingest_status = ?,
                updated_by = ?
             WHERE id = ?'
        );
        $stmt->execute([
            $data['identifier'],
            $data['title'],
            $data['creator'],
            $data['date_expression'],
            $data['extent'],
            $data['abstract'],
            $data['biographical_history'],
            $data['scope_content'],
            $data['arrangement'],
            $data['access_restrictions'],
            $data['use_restrictions'],
            $data['preferred_citation'],
            $data['repository_name'],
            $data['language_note'],
            $data['finding_aid_text'],
            $data['source_filename'],
            $data['ingest_status'],
            Auth::user(),
            $findingAidId,
        ]);

        auditLog($db, 'finding_aid_update', 'finding_aid', (string)$findingAidId, json_encode([
            'title' => $data['title'],
            'identifier' => $data['identifier'],
            'status' => $data['ingest_status'],
        ]));

        $_SESSION['finding_aid_notice'] = [
            'type' => 'success',
            'message' => 'Finding aid updated (ID ' . $findingAidId . ').',
        ];
        $redirect = '/admin/finding-aids' . (count(findingAidBaseQueryParams()) ? ('?' . http_build_query(findingAidBaseQueryParams())) : '');
    } catch (Throwable $error) {
        $_SESSION['finding_aid_notice'] = [
            'type' => 'error',
            'message' => $error->getMessage(),
        ];
    }

    Flight::redirect($redirect);
});

Flight::route('POST /admin/finding-aids/delete/@id', function($id) {
    Auth::requireRole(['super_admin', 'staff_admin']);

    $db = Flight::db();
    $findingAidId = max(0, (int)$id);
    $redirect = '/admin/finding-aids' . (count(findingAidBaseQueryParams()) ? ('?' . http_build_query(findingAidBaseQueryParams())) : '');

    try {
        if ($findingAidId <= 0) {
            throw new InvalidArgumentException('Invalid finding aid ID.');
        }

        $titleStmt = $db->prepare('SELECT title FROM finding_aids WHERE id = ? LIMIT 1');
        $titleStmt->execute([$findingAidId]);
        $title = (string)($titleStmt->fetchColumn() ?: '');

        $stmt = $db->prepare('DELETE FROM finding_aids WHERE id = ?');
        $stmt->execute([$findingAidId]);

        auditLog($db, 'finding_aid_delete', 'finding_aid', (string)$findingAidId, json_encode([
            'title' => $title,
        ]));

        $_SESSION['finding_aid_notice'] = [
            'type' => 'success',
            'message' => 'Finding aid deleted.',
        ];
    } catch (Throwable $error) {
        $_SESSION['finding_aid_notice'] = [
            'type' => 'error',
            'message' => $error->getMessage(),
        ];
    }

    Flight::redirect($redirect);
});

Flight::route('GET /admin/finding-aids/view/@id', function($id) {
    Auth::requireRole(['super_admin', 'staff_admin']);

    $db = Flight::db();
    $findingAidId = max(0, (int)$id);
    if ($findingAidId <= 0) {
        Flight::redirect('/admin/finding-aids');
        return;
    }

    $aidStmt = $db->prepare('SELECT * FROM finding_aids WHERE id = ? LIMIT 1');
    $aidStmt->execute([$findingAidId]);
    $findingAid = $aidStmt->fetch();
    if (!$findingAid) {
        $_SESSION['finding_aid_notice'] = [
            'type' => 'error',
            'message' => 'Finding aid not found.',
        ];
        Flight::redirect('/admin/finding-aids' . (count(findingAidBaseQueryParams()) ? ('?' . http_build_query(findingAidBaseQueryParams())) : ''));
        return;
    }

    $componentsStmt = $db->prepare('SELECT * FROM finding_aid_components WHERE finding_aid_id = ? ORDER BY sort_order ASC, id ASC');
    $componentsStmt->execute([$findingAidId]);
    $components = $componentsStmt->fetchAll();

    $componentBoxMap = [];
    if (!empty($components)) {
        $componentIds = array_map(static fn($row) => (int)$row['id'], $components);
        $placeholders = implode(',', array_fill(0, count($componentIds), '?'));
        $boxStmt = $db->prepare(
            "SELECT *
             FROM finding_aid_component_boxes
             WHERE finding_aid_component_id IN ({$placeholders})
             ORDER BY sort_order ASC, id ASC"
        );
        $boxStmt->execute($componentIds);
        foreach ($boxStmt->fetchAll() as $box) {
            $componentBoxMap[(int)$box['finding_aid_component_id']][] = $box;
        }
    }

    $queryParams = findingAidBaseQueryParams();
    $listQuery = count($queryParams) ? http_build_query($queryParams) : '';

    Flight::renderLayout('admin/finding_aid_view', [
        'finding_aid' => $findingAid,
        'components' => $components,
        'component_box_map' => $componentBoxMap,
        'list_query' => $listQuery,
    ]);
});

Flight::route('GET /admin/finding-aids/edit/@id', function($id) {
    Auth::requireRole(['super_admin', 'staff_admin']);

    $db = Flight::db();
    $findingAidId = max(0, (int)$id);
    if ($findingAidId <= 0) {
        Flight::redirect('/admin/finding-aids');
        return;
    }

    $aidStmt = $db->prepare('SELECT * FROM finding_aids WHERE id = ? LIMIT 1');
    $aidStmt->execute([$findingAidId]);
    $findingAid = $aidStmt->fetch();
    if (!$findingAid) {
        $_SESSION['finding_aid_notice'] = [
            'type' => 'error',
            'message' => 'Finding aid not found.',
        ];
        Flight::redirect('/admin/finding-aids');
        return;
    }

    // Get the "Archive Map Linked Boxes" component for this finding aid
    $linkedComponent = null;
    $linkedComponentStmt = $db->prepare(
        'SELECT * FROM finding_aid_components 
         WHERE finding_aid_id = ? AND component_code = ? 
         LIMIT 1'
    );
    $linkedComponentStmt->execute([$findingAidId, 'ARCHIVE-MAP']);
    $linkedComponent = $linkedComponentStmt->fetch() ?: null;

    // Get all boxes linked to this finding aid with item counts
    $linkedBoxes = [];
    if ($linkedComponent) {
        $boxStmt = $db->prepare(
            'SELECT 
                fcb.*,
                (
                    SELECT COUNT(*) FROM records r
                    WHERE COALESCE(r.collection, "") = COALESCE(fcb.container_label, "")
                      AND COALESCE(r.container_id, "") = COALESCE(fcb.section_label, "")
                ) as item_count
             FROM finding_aid_component_boxes fcb
             WHERE fcb.finding_aid_component_id = ? 
             ORDER BY fcb.sort_order ASC, fcb.id ASC'
        );
        $boxStmt->execute([(int)$linkedComponent['id']]);
        $linkedBoxes = $boxStmt->fetchAll();
    }

    $queryParams = findingAidBaseQueryParams();
    $listQuery = count($queryParams) ? http_build_query($queryParams) : '';

    Flight::renderLayout('admin/finding_aid_editor', [
        'finding_aid' => $findingAid,
        'linked_boxes' => $linkedBoxes,
        'linked_component' => $linkedComponent,
        'list_query' => $listQuery,
    ]);
});

Flight::route('GET /admin/finding-aids/components/@findingAidId', function($findingAidId) {
    Auth::requireRole(['super_admin', 'staff_admin']);

    $db = Flight::db();
    $aidId = max(0, (int)$findingAidId);
    if ($aidId <= 0) {
        Flight::redirect('/admin/finding-aids');
        return;
    }

    $aidStmt = $db->prepare('SELECT * FROM finding_aids WHERE id = ? LIMIT 1');
    $aidStmt->execute([$aidId]);
    $findingAid = $aidStmt->fetch();
    if (!$findingAid) {
        $_SESSION['finding_aid_notice'] = [
            'type' => 'error',
            'message' => 'Finding aid not found.',
        ];
        Flight::redirect('/admin/finding-aids');
        return;
    }

    $componentsStmt = $db->prepare('SELECT * FROM finding_aid_components WHERE finding_aid_id = ? ORDER BY sort_order ASC, id ASC');
    $componentsStmt->execute([$aidId]);
    $components = $componentsStmt->fetchAll();

    $editId = max(0, (int)(Flight::request()->query->edit ?? 0));
    $editComponent = null;
    if ($editId > 0) {
        $editStmt = $db->prepare('SELECT * FROM finding_aid_components WHERE id = ? AND finding_aid_id = ? LIMIT 1');
        $editStmt->execute([$editId, $aidId]);
        $editComponent = $editStmt->fetch() ?: null;
    }

    $componentMap = [];
    foreach ($components as $row) {
        $componentMap[(int)$row['id']] = $row;
    }

    $componentBoxMap = [];
    if (!empty($components)) {
        $componentIds = array_map(static fn($row) => (int)$row['id'], $components);
        $placeholders = implode(',', array_fill(0, count($componentIds), '?'));
        $boxStmt = $db->prepare(
            "SELECT *
             FROM finding_aid_component_boxes
             WHERE finding_aid_component_id IN ({$placeholders})
             ORDER BY sort_order ASC, id ASC"
        );
        $boxStmt->execute($componentIds);
        foreach ($boxStmt->fetchAll() as $box) {
            $componentBoxMap[(int)$box['finding_aid_component_id']][] = $box;
        }
    }

    $editComponentBoxes = [];
    if ($editComponent) {
        $editComponentBoxes = $componentBoxMap[(int)$editComponent['id']] ?? [];
    }

    $notice = $_SESSION['finding_aid_component_notice'] ?? null;
    unset($_SESSION['finding_aid_component_notice']);

    Flight::renderLayout('admin/finding_aid_components', [
        'finding_aid' => $findingAid,
        'components' => $components,
        'component_map' => $componentMap,
        'component_box_map' => $componentBoxMap,
        'edit_component' => $editComponent,
        'edit_component_boxes' => $editComponentBoxes,
        'component_levels' => findingAidComponentLevels(),
        'notice' => $notice,
    ]);
});

Flight::route('GET /admin/finding-aids/box-search', function() {
    Auth::requireRole(['super_admin', 'staff_admin']);

    $query = trim((string)(Flight::request()->query->q ?? ''));
    header('Content-Type: application/json; charset=utf-8');

    if ($query === '' || mb_strlen($query) < 2) {
        echo json_encode(['results' => []], JSON_UNESCAPED_SLASHES);
        return;
    }

    try {
        $archivePdo = archive_open_connection();
        $like = '%' . $query . '%';
        $stmt = $archivePdo->prepare(
            "SELECT
                MIN(id) AS archive_record_id,
                COALESCE(range_code, '') AS range_code,
                COALESCE(shelf_code, '') AS shelf_code,
                COALESCE(section_label, '') AS section_label,
                COALESCE(container_label, '') AS container_label,
                COUNT(*) AS item_count,
                MIN(COALESCE(title, '')) AS sample_title
             FROM records
             WHERE deleted_at IS NULL
               AND (TRIM(COALESCE(section_label, '')) <> '' OR TRIM(COALESCE(container_label, '')) <> '')
               AND (
                    COALESCE(range_code, '') LIKE :q OR
                    COALESCE(shelf_code, '') LIKE :q OR
                    COALESCE(section_label, '') LIKE :q OR
                    COALESCE(container_label, '') LIKE :q OR
                    COALESCE(identifier, '') LIKE :q OR
                    COALESCE(title, '') LIKE :q
               )
             GROUP BY COALESCE(range_code, ''), COALESCE(shelf_code, ''), COALESCE(section_label, ''), COALESCE(container_label, '')
             ORDER BY item_count DESC, COALESCE(range_code, ''), COALESCE(shelf_code, ''), COALESCE(section_label, ''), COALESCE(container_label, '')
             LIMIT 40"
        );
        $stmt->bindValue(':q', $like, PDO::PARAM_STR);
        $stmt->execute();
        $rows = $stmt->fetchAll();

        $results = array_map(static function(array $row): array {
            $parts = array_values(array_filter([
                (string)($row['range_code'] ?? ''),
                (string)($row['shelf_code'] ?? ''),
                (string)($row['section_label'] ?? ''),
                (string)($row['container_label'] ?? ''),
            ], static fn($value) => $value !== ''));

            return [
                'archive_record_id' => (int)($row['archive_record_id'] ?? 0),
                'range_code' => (string)($row['range_code'] ?? ''),
                'shelf_code' => (string)($row['shelf_code'] ?? ''),
                'section_label' => (string)($row['section_label'] ?? ''),
                'container_label' => (string)($row['container_label'] ?? ''),
                'folder_label' => '',
                'item_count' => (int)($row['item_count'] ?? 0),
                'sample_title' => (string)($row['sample_title'] ?? ''),
                'label' => implode(' > ', $parts),
            ];
        }, $rows);

        echo json_encode(['results' => $results], JSON_UNESCAPED_SLASHES);
    } catch (Throwable $error) {
        http_response_code(500);
        echo json_encode([
            'error' => 'Archive box search failed',
            'message' => $error->getMessage(),
        ], JSON_UNESCAPED_SLASHES);
    }
});

Flight::route('GET /admin/finding-aids/search', function() {
    Auth::requireRole(['super_admin', 'staff_admin']);

    $query = trim((string)(Flight::request()->query->q ?? ''));
    header('Content-Type: application/json; charset=utf-8');

    if ($query === '' || mb_strlen($query) < 2) {
        echo json_encode(['results' => []], JSON_UNESCAPED_SLASHES);
        return;
    }

    try {
        $db = Flight::db();
        $like = '%' . $query . '%';
        $stmt = $db->prepare(
            'SELECT id, identifier, title, creator
             FROM finding_aids
             WHERE
                COALESCE(identifier, "") LIKE :q OR
                COALESCE(title, "") LIKE :q OR
                COALESCE(creator, "") LIKE :q
             ORDER BY updated_at DESC, id DESC
             LIMIT 20'
        );
        $stmt->bindValue(':q', $like, PDO::PARAM_STR);
        $stmt->execute();
        $rows = $stmt->fetchAll();

        $results = array_map(static function(array $row): array {
            return [
                'id' => (int)($row['id'] ?? 0),
                'identifier' => (string)($row['identifier'] ?? ''),
                'title' => (string)($row['title'] ?? ''),
                'creator' => (string)($row['creator'] ?? ''),
                // Best current collection hint in this schema.
                'collection_hint' => (string)($row['title'] ?? ''),
            ];
        }, $rows);

        echo json_encode(['results' => $results], JSON_UNESCAPED_SLASHES);
    } catch (Throwable $error) {
        http_response_code(500);
        echo json_encode(['results' => [], 'error' => $error->getMessage()], JSON_UNESCAPED_SLASHES);
    }
});

// Box search for finding aid editor
Flight::route('GET /admin/finding-aids/@id/search-boxes', function($id) {
    Auth::requireRole(['super_admin', 'staff_admin']);

    $mainDb = Flight::db();
    $archiveDb = archive_open_connection();
    $findingAidId = max(0, (int)$id);
    $query = (string)(Flight::request()->query->q ?? '');

    http_response_code(200);
    header('Content-Type: application/json');

    try {
        if ($findingAidId <= 0) {
            echo json_encode(['results' => []]);
            return;
        }

        // Get the linked component for this finding aid to exclude boxes already linked
        $linkedComponentStmt = $mainDb->prepare(
            'SELECT id FROM finding_aid_components 
             WHERE finding_aid_id = ? AND component_code = ? 
             LIMIT 1'
        );
        $linkedComponentStmt->execute([$findingAidId, 'ARCHIVE-MAP']);
        $linkedComponentId = (int)($linkedComponentStmt->fetchColumn() ?: 0);

        $linkedBoxIds = [];
        if ($linkedComponentId > 0) {
            $linkedStmt = $mainDb->prepare(
                'SELECT DISTINCT container_label, section_label 
                 FROM finding_aid_component_boxes 
                 WHERE finding_aid_component_id = ?'
            );
            $linkedStmt->execute([$linkedComponentId]);
            foreach ($linkedStmt->fetchAll() as $box) {
                $linkedBoxIds[] = (string)($box['container_label'] ?? '') . '|' . (string)($box['section_label'] ?? '');
            }
        }

        // Search archive_containers and get item count from records (both in archive database)
        $sql = 'SELECT 
                    ac.id,
                    ac.container_identifier,
                    ac.collection_name,
                    ac.display_label,
                    COALESCE(s.code, "") as shelf_code,
                    COALESCE(r.code, "") as range_code,
                    (
                        SELECT COUNT(*) FROM records rec
                        WHERE COALESCE(rec.collection, "") = COALESCE(ac.collection_name, "")
                          AND COALESCE(rec.container_id, "") = COALESCE(ac.container_identifier, "")
                    ) as item_count
                FROM archive_containers ac
                LEFT JOIN archive_shelves s ON ac.shelf_id = s.id
                LEFT JOIN archive_ranges r ON s.range_id = r.id
                WHERE 1=1';
        $params = [];

        if (trim($query) !== '') {
            $sql .= ' AND (
                ac.container_identifier LIKE ? 
                OR ac.collection_name LIKE ? 
                OR ac.display_label LIKE ? 
                OR s.code LIKE ?
            )';
            $searchTerm = '%' . trim($query) . '%';
            $params = array_fill(0, 4, $searchTerm);
        }

        $sql .= ' ORDER BY ac.collection_name ASC, COALESCE(s.code, "") ASC, ac.container_identifier ASC
                  LIMIT 20';

        $stmt = $archiveDb->prepare($sql);
        $stmt->execute($params);
        $results = [];
        
        foreach ($stmt->fetchAll() as $row) {
            // Skip already linked boxes (by collection_name + container_identifier)
            $boxId = (string)($row['collection_name'] ?? '') . '|' . (string)($row['container_identifier'] ?? '');
            if (!in_array($boxId, $linkedBoxIds, true)) {
                $results[] = $row;
            }
        }

        echo json_encode(['results' => $results]);
    } catch (Throwable $error) {
        http_response_code(500);
        echo json_encode(['results' => [], 'error' => $error->getMessage()]);
    }
});

// Link a box to a finding aid
Flight::route('POST /admin/finding-aids/@id/link-box', function($id) {
    Auth::requireRole(['super_admin', 'staff_admin']);

    $mainDb = Flight::db();
    $archiveDb = archive_open_connection();
    $findingAidId = max(0, (int)$id);
    $containerId = (string)(Flight::request()->data->container_identifier ?? '');
    $collection = (string)(Flight::request()->data->collection_name ?? '');

    http_response_code(200);
    header('Content-Type: application/json');

    try {
        if ($findingAidId <= 0 || trim($containerId) === '') {
            throw new InvalidArgumentException('Invalid finding aid or box information.');
        }

        // Verify finding aid exists in main DB
        $aidStmt = $mainDb->prepare('SELECT id FROM finding_aids WHERE id = ? LIMIT 1');
        $aidStmt->execute([$findingAidId]);
        if (!$aidStmt->fetch()) {
            throw new InvalidArgumentException('Finding aid not found.');
        }

        // Look up the container in archive DB to get shelf_id
        $containerStmt = $archiveDb->prepare(
            'SELECT ac.id, ac.shelf_id,
                    COALESCE(s.code, "") as shelf_code,
                    COALESCE(r.code, "") as range_code
             FROM archive_containers ac
             LEFT JOIN archive_shelves s ON ac.shelf_id = s.id
             LEFT JOIN archive_ranges r ON s.range_id = r.id
             WHERE ac.container_identifier = ? AND ac.collection_name = ?
             LIMIT 1'
        );
        $containerStmt->execute([$containerId, $collection]);
        $container = $containerStmt->fetch();
        
        if (!$container) {
            throw new InvalidArgumentException('Container not found in archive database.');
        }

        $shelfCode = (string)($container['shelf_code'] ?? '');
        $rangeCode = (string)($container['range_code'] ?? '');

        if (trim($shelfCode) === '' || trim($rangeCode) === '') {
            throw new InvalidArgumentException('Container has incomplete location information (missing shelf or range code).');
        }

        // Use the existing helper to link the box
        archive_map_link_box_to_finding_aid($mainDb, $findingAidId, 0, $rangeCode, $shelfCode, $containerId, $collection);

        auditLog($mainDb, 'finding_aid_box_link', 'finding_aid', (string)$findingAidId, json_encode([
            'container_identifier' => $containerId,
            'collection_name' => $collection,
            'shelf_code' => $shelfCode,
            'range_code' => $rangeCode,
        ]));

        echo json_encode(['success' => true, 'message' => 'Box linked successfully.']);
    } catch (Throwable $error) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => $error->getMessage()]);
    }
});

// Unlink a box from a finding aid
Flight::route('POST /admin/finding-aids/@id/unlink-box/@boxIndex', function($id, $boxIndex) {
    Auth::requireRole(['super_admin', 'staff_admin']);

    $db = Flight::db();
    $findingAidId = max(0, (int)$id);
    $boxIndexNum = max(0, (int)$boxIndex);

    http_response_code(200);
    header('Content-Type: application/json');

    try {
        if ($findingAidId <= 0 || $boxIndexNum < 0) {
            throw new InvalidArgumentException('Invalid finding aid or box ID.');
        }

        // Get the linked component
        $componentStmt = $db->prepare(
            'SELECT id FROM finding_aid_components 
             WHERE finding_aid_id = ? AND component_code = ? 
             LIMIT 1'
        );
        $componentStmt->execute([$findingAidId, 'ARCHIVE-MAP']);
        $componentId = (int)($componentStmt->fetchColumn() ?: 0);

        if ($componentId <= 0) {
            throw new InvalidArgumentException('No linked boxes component found.');
        }

        // Get the box at this index to delete it
        $boxStmt = $db->prepare(
            'SELECT id FROM finding_aid_component_boxes 
             WHERE finding_aid_component_id = ? 
             ORDER BY sort_order ASC, id ASC
             LIMIT 1 OFFSET ?'
        );
        $boxStmt->execute([$componentId, $boxIndexNum]);
        $boxId = (int)($boxStmt->fetchColumn() ?: 0);

        if ($boxId <= 0) {
            throw new InvalidArgumentException('Box not found.');
        }

        // Remove the box from the component
        $stmt = $db->prepare(
            'DELETE FROM finding_aid_component_boxes 
             WHERE id = ?'
        );
        $stmt->execute([$boxId]);

        auditLog($db, 'finding_aid_box_unlink', 'finding_aid', (string)$findingAidId, json_encode([
            'box_id' => $boxId,
        ]));

        echo json_encode(['success' => true, 'message' => 'Box unlinked successfully.']);
    } catch (Throwable $error) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => $error->getMessage()]);
    }
});

Flight::route('POST /admin/finding-aids/components/@findingAidId/create', function($findingAidId) {
    Auth::requireRole(['super_admin', 'staff_admin']);

    $db = Flight::db();
    $aidId = max(0, (int)$findingAidId);
    $redirect = '/admin/finding-aids/components/' . $aidId;

    try {
        if ($aidId <= 0) {
            throw new InvalidArgumentException('Invalid finding aid ID.');
        }

        $payload = findingAidComponentPayloadFromRequest(Flight::request()->data);
        $boxes = findingAidComponentBoxesFromRequest(Flight::request()->data);
        if ($payload['title'] === '') {
            throw new InvalidArgumentException('Component title is required.');
        }

        $parentId = $payload['parent_component_id'] > 0 ? $payload['parent_component_id'] : null;
        if ($parentId !== null) {
            $parentStmt = $db->prepare('SELECT id FROM finding_aid_components WHERE id = ? AND finding_aid_id = ? LIMIT 1');
            $parentStmt->execute([$parentId, $aidId]);
            if (!$parentStmt->fetchColumn()) {
                throw new InvalidArgumentException('Parent component is invalid for this finding aid.');
            }
        }

        $stmt = $db->prepare(
            'INSERT INTO finding_aid_components (
                finding_aid_id, parent_component_id, component_level, component_code,
                title, date_expression, extent, scope_content, arrangement_note,
                archive_record_id, range_code, shelf_code, section_label,
                container_label, folder_label, sort_order
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $aidId,
            $parentId,
            $payload['component_level'],
            $payload['component_code'],
            $payload['title'],
            $payload['date_expression'],
            $payload['extent'],
            $payload['scope_content'],
            $payload['arrangement_note'],
            $payload['archive_record_id'] > 0 ? $payload['archive_record_id'] : null,
            $payload['range_code'],
            $payload['shelf_code'],
            $payload['section_label'],
            $payload['container_label'],
            $payload['folder_label'],
            $payload['sort_order'],
        ]);

        $componentId = (int)$db->lastInsertId();
        findingAidSaveComponentBoxes($db, $componentId, $boxes);
        auditLog($db, 'finding_aid_component_create', 'finding_aid_component', (string)$componentId, json_encode([
            'finding_aid_id' => $aidId,
            'title' => $payload['title'],
            'level' => $payload['component_level'],
            'box_count' => count($boxes),
        ]));

        $_SESSION['finding_aid_component_notice'] = [
            'type' => 'success',
            'message' => 'Component added.',
        ];
    } catch (Throwable $error) {
        $_SESSION['finding_aid_component_notice'] = [
            'type' => 'error',
            'message' => $error->getMessage(),
        ];
    }

    Flight::redirect($redirect);
});

Flight::route('POST /admin/finding-aids/components/@findingAidId/update/@componentId', function($findingAidId, $componentId) {
    Auth::requireRole(['super_admin', 'staff_admin']);

    $db = Flight::db();
    $aidId = max(0, (int)$findingAidId);
    $cid = max(0, (int)$componentId);
    $redirect = '/admin/finding-aids/components/' . $aidId . '?edit=' . $cid;

    try {
        if ($aidId <= 0 || $cid <= 0) {
            throw new InvalidArgumentException('Invalid component reference.');
        }

        $existingStmt = $db->prepare('SELECT id FROM finding_aid_components WHERE id = ? AND finding_aid_id = ? LIMIT 1');
        $existingStmt->execute([$cid, $aidId]);
        if (!$existingStmt->fetchColumn()) {
            throw new InvalidArgumentException('Component not found for this finding aid.');
        }

        $payload = findingAidComponentPayloadFromRequest(Flight::request()->data);
        $boxes = findingAidComponentBoxesFromRequest(Flight::request()->data);
        if ($payload['title'] === '') {
            throw new InvalidArgumentException('Component title is required.');
        }

        $parentId = $payload['parent_component_id'] > 0 ? $payload['parent_component_id'] : null;
        if ($parentId !== null) {
            if ($parentId === $cid) {
                throw new InvalidArgumentException('A component cannot be its own parent.');
            }
            $parentStmt = $db->prepare('SELECT id FROM finding_aid_components WHERE id = ? AND finding_aid_id = ? LIMIT 1');
            $parentStmt->execute([$parentId, $aidId]);
            if (!$parentStmt->fetchColumn()) {
                throw new InvalidArgumentException('Parent component is invalid for this finding aid.');
            }
        }

        $stmt = $db->prepare(
            'UPDATE finding_aid_components SET
                parent_component_id = ?,
                component_level = ?,
                component_code = ?,
                title = ?,
                date_expression = ?,
                extent = ?,
                scope_content = ?,
                arrangement_note = ?,
                archive_record_id = ?,
                range_code = ?,
                shelf_code = ?,
                section_label = ?,
                container_label = ?,
                folder_label = ?,
                sort_order = ?
             WHERE id = ? AND finding_aid_id = ?'
        );
        $stmt->execute([
            $parentId,
            $payload['component_level'],
            $payload['component_code'],
            $payload['title'],
            $payload['date_expression'],
            $payload['extent'],
            $payload['scope_content'],
            $payload['arrangement_note'],
            $payload['archive_record_id'] > 0 ? $payload['archive_record_id'] : null,
            $payload['range_code'],
            $payload['shelf_code'],
            $payload['section_label'],
            $payload['container_label'],
            $payload['folder_label'],
            $payload['sort_order'],
            $cid,
            $aidId,
        ]);

        findingAidSaveComponentBoxes($db, $cid, $boxes);

        auditLog($db, 'finding_aid_component_update', 'finding_aid_component', (string)$cid, json_encode([
            'finding_aid_id' => $aidId,
            'title' => $payload['title'],
            'level' => $payload['component_level'],
            'box_count' => count($boxes),
        ]));

        $_SESSION['finding_aid_component_notice'] = [
            'type' => 'success',
            'message' => 'Component updated.',
        ];
        $redirect = '/admin/finding-aids/components/' . $aidId;
    } catch (Throwable $error) {
        $_SESSION['finding_aid_component_notice'] = [
            'type' => 'error',
            'message' => $error->getMessage(),
        ];
    }

    Flight::redirect($redirect);
});

Flight::route('POST /admin/finding-aids/components/@findingAidId/delete/@componentId', function($findingAidId, $componentId) {
    Auth::requireRole(['super_admin', 'staff_admin']);

    $db = Flight::db();
    $aidId = max(0, (int)$findingAidId);
    $cid = max(0, (int)$componentId);
    $redirect = '/admin/finding-aids/components/' . $aidId;

    try {
        if ($aidId <= 0 || $cid <= 0) {
            throw new InvalidArgumentException('Invalid component reference.');
        }

        $titleStmt = $db->prepare('SELECT title FROM finding_aid_components WHERE id = ? AND finding_aid_id = ? LIMIT 1');
        $titleStmt->execute([$cid, $aidId]);
        $title = $titleStmt->fetchColumn();
        if ($title === false) {
            throw new InvalidArgumentException('Component not found for this finding aid.');
        }

        $deleteStmt = $db->prepare('DELETE FROM finding_aid_components WHERE id = ? AND finding_aid_id = ?');
        $deleteStmt->execute([$cid, $aidId]);

        auditLog($db, 'finding_aid_component_delete', 'finding_aid_component', (string)$cid, json_encode([
            'finding_aid_id' => $aidId,
            'title' => (string)$title,
        ]));

        $_SESSION['finding_aid_component_notice'] = [
            'type' => 'success',
            'message' => 'Component deleted.',
        ];
    } catch (Throwable $error) {
        $_SESSION['finding_aid_component_notice'] = [
            'type' => 'error',
            'message' => $error->getMessage(),
        ];
    }

    Flight::redirect($redirect);
});


// ─── EAD 2002 Export ──────────────────────────────────────────────────────────

Flight::route('GET /admin/finding-aids/export/ead/@id', function($id) {
    Auth::requireRole(['super_admin', 'staff_admin']);

    $db  = Flight::db();
    $aid_id = max(0, (int)$id);
    if ($aid_id <= 0) {
        http_response_code(400);
        echo 'Invalid finding aid ID.';
        return;
    }

    $aidStmt = $db->prepare('SELECT * FROM finding_aids WHERE id = ? LIMIT 1');
    $aidStmt->execute([$aid_id]);
    $aid = $aidStmt->fetch();
    if (!$aid) {
        http_response_code(404);
        echo 'Finding aid not found.';
        return;
    }

    $compStmt = $db->prepare(
        'SELECT * FROM finding_aid_components WHERE finding_aid_id = ? ORDER BY sort_order ASC, id ASC'
    );
    $compStmt->execute([$aid_id]);
    $components = $compStmt->fetchAll();

    $xml = ead_generate_xml($aid, $components);
    $filename = 'ead-' . preg_replace('/[^a-z0-9]+/', '-', strtolower((string)($aid['identifier'] ?? $aid_id))) . '.xml';

    header('Content-Type: application/xml; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    echo $xml;
});

function ead_generate_xml(array $aid, array $components): string {
    $e = fn(string $v): string => htmlspecialchars($v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    $tag = function(string $name, string $content, array $attrs = []) use ($e): string {
        if ($content === '') return '';
        $attrStr = '';
        foreach ($attrs as $k => $v) $attrStr .= ' ' . $k . '="' . $e($v) . '"';
        return "<{$name}{$attrStr}>" . $e($content) . "</{$name}>\n";
    };

    $repoName = $aid['repository_name'] ?? '';
    $identifier = $aid['identifier'] ?? ('fa-' . $aid['id']);

    // Build <dsc> component tree
    $dsc = '';
    if (!empty($components)) {
        // Index by id for tree building
        $byId = [];
        foreach ($components as $c) $byId[(int)$c['id']] = $c;

        $renderComponent = null;
        $renderComponent = function(array $children, int $depth) use (&$renderComponent, $byId, $tag, $e): string {
            $out = '';
            foreach ($children as $c) {
                $level = $e((string)($c['component_level'] ?? 'otherlevel'));
                $attrs = ['level' => $level];
                if (!empty($c['component_code'])) $attrs['id'] = $c['component_code'];
                $out .= str_repeat('  ', $depth) . '<c' . ($depth === 0 ? '01' : sprintf('%02d', min($depth + 1, 12))) . '';
                foreach ($attrs as $k => $v) $out .= " {$k}=\"{$e($v)}\"";
                $out .= ">\n";
                $out .= str_repeat('  ', $depth + 1) . "<did>\n";
                $out .= str_repeat('  ', $depth + 2) . $tag('unittitle', (string)($c['title'] ?? ''));
                if (!empty($c['date_expression'])) {
                    $out .= str_repeat('  ', $depth + 2) . $tag('unitdate', (string)$c['date_expression']);
                }
                if (!empty($c['extent'])) {
                    $out .= str_repeat('  ', $depth + 2) . "<physdesc><extent>" . $e((string)$c['extent']) . "</extent></physdesc>\n";
                }
                if (!empty($c['range_code']) || !empty($c['container_label'])) {
                    $loc = trim(implode(' / ', array_filter([(string)($c['range_code'] ?? ''), (string)($c['shelf_code'] ?? ''), (string)($c['container_label'] ?? '')])));
                    $out .= str_repeat('  ', $depth + 2) . $tag('physloc', $loc);
                }
                $out .= str_repeat('  ', $depth + 1) . "</did>\n";
                if (!empty($c['scope_content'])) {
                    $out .= str_repeat('  ', $depth + 1) . "<scopecontent><p>" . $e((string)$c['scope_content']) . "</p></scopecontent>\n";
                }
                if (!empty($c['arrangement_note'])) {
                    $out .= str_repeat('  ', $depth + 1) . "<arrangement><p>" . $e((string)$c['arrangement_note']) . "</p></arrangement>\n";
                }
                // Recurse children
                $kids = array_filter($byId, fn($row) => (int)($row['parent_component_id'] ?? 0) === (int)$c['id']);
                if (!empty($kids)) {
                    $out .= $renderComponent(array_values($kids), $depth + 1);
                }
                $out .= str_repeat('  ', $depth) . "</c" . ($depth === 0 ? '01' : sprintf('%02d', min($depth + 1, 12))) . ">\n";
            }
            return $out;
        };

        $roots = array_values(array_filter($components, fn($c) => empty($c['parent_component_id'])));
        $dsc = "<dsc type=\"combined\">\n" . $renderComponent($roots, 0) . "</dsc>\n";
    }

    $xml  = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
    $xml .= "<!DOCTYPE ead PUBLIC \"+//ISBN 1-931666-00-8//DTD ead.dtd (Encoded Archival Description (EAD) Version 2002)//EN\" \"ead.dtd\">\n";
    $xml .= "<ead>\n";
    $xml .= "<eadheader langencoding=\"iso639-2b\" countryencoding=\"iso3166-1\" dateencoding=\"iso8601\" repositoryencoding=\"iso15511\">\n";
    $xml .= "  <eadid>" . $e($identifier) . "</eadid>\n";
    $xml .= "  <filedesc>\n";
    $xml .= "    <titlestmt><titleproper>" . $e((string)($aid['title'] ?? '')) . "</titleproper></titlestmt>\n";
    $xml .= "  </filedesc>\n";
    $xml .= "  <profiledesc><creation>Exported from Athenaeum Portal on " . $e(date('Y-m-d')) . ".</creation></profiledesc>\n";
    $xml .= "</eadheader>\n";
    $xml .= "<archdesc level=\"collection\">\n";
    $xml .= "  <did>\n";
    $xml .= "    " . $tag('unitid', $identifier);
    $xml .= "    " . $tag('unittitle', (string)($aid['title'] ?? ''));
    if (!empty($aid['creator']))         $xml .= "    <origination label=\"creator\"><persname>" . $e((string)$aid['creator']) . "</persname></origination>\n";
    if (!empty($aid['date_expression'])) $xml .= "    " . $tag('unitdate', (string)$aid['date_expression']);
    if (!empty($aid['extent']))          $xml .= "    <physdesc><extent>" . $e((string)$aid['extent']) . "</extent></physdesc>\n";
    if (!empty($repoName))               $xml .= "    <repository><corpname>" . $e($repoName) . "</corpname></repository>\n";
    if (!empty($aid['language_note']))   $xml .= "    " . $tag('langmaterial', (string)$aid['language_note']);
    $xml .= "  </did>\n";
    if (!empty($aid['abstract']))            $xml .= "  <abstract>" . $e((string)$aid['abstract']) . "</abstract>\n";
    if (!empty($aid['biographical_history'])) $xml .= "  <bioghist><p>" . $e((string)$aid['biographical_history']) . "</p></bioghist>\n";
    if (!empty($aid['scope_content']))       $xml .= "  <scopecontent><p>" . $e((string)$aid['scope_content']) . "</p></scopecontent>\n";
    if (!empty($aid['arrangement']))         $xml .= "  <arrangement><p>" . $e((string)$aid['arrangement']) . "</p></arrangement>\n";
    if (!empty($aid['access_restrictions'])) $xml .= "  <accessrestrict><p>" . $e((string)$aid['access_restrictions']) . "</p></accessrestrict>\n";
    if (!empty($aid['use_restrictions']))    $xml .= "  <userestrict><p>" . $e((string)$aid['use_restrictions']) . "</p></userestrict>\n";
    if (!empty($aid['preferred_citation']))  $xml .= "  <prefercite><p>" . $e((string)$aid['preferred_citation']) . "</p></prefercite>\n";
    $xml .= $dsc;
    $xml .= "</archdesc>\n";
    $xml .= "</ead>\n";

    return $xml;
}
