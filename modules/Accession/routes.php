<?php
// ─── Accession Manager ────────────────────────────────────────────────────────

function accessionBaseQueryParams(): array {
    $allowed = ['q', 'status', 'type', 'page'];
    $params = [];
    foreach ($allowed as $k) {
        $v = trim((string)(Flight::request()->query->$k ?? ''));
        if ($v !== '') $params[$k] = $v;
    }
    return $params;
}

Flight::route('GET /admin/accessions', function() {
    Auth::requireRole(['super_admin', 'staff_admin']);

    $db = Flight::db();
    $q      = trim((string)(Flight::request()->query->q ?? ''));
    $status = trim((string)(Flight::request()->query->status ?? ''));
    $type   = trim((string)(Flight::request()->query->type ?? ''));
    $page   = max(1, (int)(Flight::request()->query->page ?? 1));
    $perPage = 25;
    $offset  = ($page - 1) * $perPage;

    $where  = ['1=1'];
    $binds  = [];
    if ($q !== '') {
        $where[] = '(a.accession_number LIKE :q OR a.title LIKE :q OR a.source_name LIKE :q)';
        $binds[':q'] = '%' . $q . '%';
    }
    if ($status !== '') {
        $where[] = 'a.processing_status = :status';
        $binds[':status'] = $status;
    }
    if ($type !== '') {
        $where[] = 'a.acquisition_type = :type';
        $binds[':type'] = $type;
    }
    $whereClause = implode(' AND ', $where);

    $totalStmt = $db->prepare("SELECT COUNT(*) FROM accessions a WHERE {$whereClause}");
    $totalStmt->execute($binds);
    $total = (int)$totalStmt->fetchColumn();

    $stmt = $db->prepare(
        "SELECT a.*, f.title AS finding_aid_title
         FROM accessions a
         LEFT JOIN finding_aids f ON f.id = a.finding_aid_id
         WHERE {$whereClause}
         ORDER BY a.acquisition_date DESC, a.id DESC
         LIMIT :limit OFFSET :offset"
    );
    foreach ($binds as $k => $v) $stmt->bindValue($k, $v);
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $accessions = $stmt->fetchAll();

    $notice = $_SESSION['accession_notice'] ?? null;
    unset($_SESSION['accession_notice']);

    Flight::renderLayout('admin/accessions', [
        'accessions'  => $accessions,
        'total'       => $total,
        'page'        => $page,
        'per_page'    => $perPage,
        'q'           => $q,
        'status'      => $status,
        'type'        => $type,
        'notice'      => $notice,
    ]);
});

Flight::route('POST /admin/accessions/create', function() {
    Auth::requireRole(['super_admin', 'staff_admin']);

    $db   = Flight::db();
    $user = Auth::user();
    $userId = (string)($user['id'] ?? '');
    $autoFindingAid = (Flight::request()->data->auto_create_finding_aid ?? '') === '1';
    $autoSeries     = (Flight::request()->data->auto_create_series ?? '') === '1';
    $fields = [
        'accession_number'  => trim((string)(Flight::request()->data->accession_number ?? '')),
        'title'             => trim((string)(Flight::request()->data->title ?? '')),
        'acquisition_date'  => trim((string)(Flight::request()->data->acquisition_date ?? '')) ?: null,
        'acquisition_type'  => trim((string)(Flight::request()->data->acquisition_type ?? 'gift')),
        'source_name'       => trim((string)(Flight::request()->data->source_name ?? '')) ?: null,
        'source_contact'    => trim((string)(Flight::request()->data->source_contact ?? '')) ?: null,
        'description'       => trim((string)(Flight::request()->data->description ?? '')) ?: null,
        'extent'            => trim((string)(Flight::request()->data->extent ?? '')) ?: null,
        'date_range'        => trim((string)(Flight::request()->data->date_range ?? '')) ?: null,
        'access_restrictions' => trim((string)(Flight::request()->data->access_restrictions ?? '')) ?: null,
        'processing_status' => trim((string)(Flight::request()->data->processing_status ?? 'unprocessed')),
        'processing_notes'  => trim((string)(Flight::request()->data->processing_notes ?? '')) ?: null,
        'finding_aid_id'    => ((int)(Flight::request()->data->finding_aid_id ?? 0)) ?: null,
        'created_by'        => $userId,
        'updated_by'        => $userId,
    ];

    try {
        if ($fields['accession_number'] === '' || $fields['title'] === '') {
            throw new RuntimeException('Accession number and title are required.');
        }

        $db->beginTransaction();

        // Auto-provision a draft Finding Aid if none is linked and the checkbox is on
        $newFindingAidId = null;
        if ($fields['finding_aid_id'] === null && $autoFindingAid) {
            $faStmt = $db->prepare(
                'INSERT INTO finding_aids (identifier, title, extent, date_expression, access_restrictions, ingest_status, created_by, updated_by)
                 VALUES (:identifier, :title, :extent, :date_expression, :access_restrictions, :ingest_status, :created_by, :updated_by)'
            );
            $faStmt->execute([
                ':identifier'          => $fields['accession_number'],
                ':title'               => $fields['title'],
                ':extent'              => $fields['extent'],
                ':date_expression'     => $fields['date_range'],
                ':access_restrictions' => $fields['access_restrictions'],
                ':ingest_status'       => 'draft',
                ':created_by'          => $userId,
                ':updated_by'          => $userId,
            ]);
            $newFindingAidId = (int)$db->lastInsertId();
            $fields['finding_aid_id'] = $newFindingAidId;
        }

        // Insert the accession
        $cols = implode(', ', array_keys($fields));
        $placeholders = implode(', ', array_map(fn($k) => ':' . $k, array_keys($fields)));
        $stmt = $db->prepare("INSERT INTO accessions ({$cols}) VALUES ({$placeholders})");
        $stmt->execute($fields);

        // Auto-provision a first Series component if requested
        if ($newFindingAidId !== null && $autoSeries) {
            $seriesStmt = $db->prepare(
                'INSERT INTO finding_aid_components (finding_aid_id, parent_component_id, component_level, title, sort_order)
                 VALUES (:finding_aid_id, NULL, :level, :title, 0)'
            );
            $seriesStmt->execute([
                ':finding_aid_id' => $newFindingAidId,
                ':level'          => 'series',
                ':title'          => 'Series I: ' . $fields['title'],
            ]);
        }

        $db->commit();

        $msg = 'Accession record created.';
        if ($newFindingAidId !== null) {
            $msg .= ' Draft finding aid <a href="/admin/finding-aids/view/' . $newFindingAidId . '" class="link">FA #' . $newFindingAidId . '</a> provisioned.';
            if ($autoSeries) $msg .= ' First series stub added.';
        }
        $_SESSION['accession_notice'] = ['type' => 'success', 'message' => $msg, 'html' => true];

    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        $_SESSION['accession_notice'] = ['type' => 'error', 'message' => $e->getMessage()];
    }

    Flight::redirect('/admin/accessions');
});

Flight::route('POST /admin/accessions/update/@id', function($id) {
    Auth::requireRole(['super_admin', 'staff_admin']);

    $db   = Flight::db();
    $user = Auth::user();
    $accId = max(0, (int)$id);

    $fields = [
        'accession_number'  => trim((string)(Flight::request()->data->accession_number ?? '')),
        'title'             => trim((string)(Flight::request()->data->title ?? '')),
        'acquisition_date'  => trim((string)(Flight::request()->data->acquisition_date ?? '')) ?: null,
        'acquisition_type'  => trim((string)(Flight::request()->data->acquisition_type ?? 'gift')),
        'source_name'       => trim((string)(Flight::request()->data->source_name ?? '')) ?: null,
        'source_contact'    => trim((string)(Flight::request()->data->source_contact ?? '')) ?: null,
        'description'       => trim((string)(Flight::request()->data->description ?? '')) ?: null,
        'extent'            => trim((string)(Flight::request()->data->extent ?? '')) ?: null,
        'date_range'        => trim((string)(Flight::request()->data->date_range ?? '')) ?: null,
        'access_restrictions' => trim((string)(Flight::request()->data->access_restrictions ?? '')) ?: null,
        'processing_status' => trim((string)(Flight::request()->data->processing_status ?? 'unprocessed')),
        'processing_notes'  => trim((string)(Flight::request()->data->processing_notes ?? '')) ?: null,
        'finding_aid_id'    => ((int)(Flight::request()->data->finding_aid_id ?? 0)) ?: null,
        'updated_by'        => (string)($user['id'] ?? ''),
    ];

    try {
        if ($fields['accession_number'] === '' || $fields['title'] === '') {
            throw new RuntimeException('Accession number and title are required.');
        }
        $setParts = implode(', ', array_map(fn($k) => "{$k} = :{$k}", array_keys($fields)));
        $stmt = $db->prepare("UPDATE accessions SET {$setParts} WHERE id = :id");
        $fields[':id'] = $accId;
        $stmt->execute($fields);
        $_SESSION['accession_notice'] = ['type' => 'success', 'message' => 'Accession record updated.'];
    } catch (Throwable $e) {
        $_SESSION['accession_notice'] = ['type' => 'error', 'message' => $e->getMessage()];
    }

    $q = accessionBaseQueryParams();
    Flight::redirect('/admin/accessions' . (count($q) ? ('?' . http_build_query($q)) : ''));
});

Flight::route('POST /admin/accessions/delete/@id', function($id) {
    Auth::requireRole(['super_admin']);

    $db    = Flight::db();
    $accId = max(0, (int)$id);

    try {
        $stmt = $db->prepare('DELETE FROM accessions WHERE id = ?');
        $stmt->execute([$accId]);
        $_SESSION['accession_notice'] = ['type' => 'success', 'message' => 'Accession record deleted.'];
    } catch (Throwable $e) {
        $_SESSION['accession_notice'] = ['type' => 'error', 'message' => $e->getMessage()];
    }

    $q = accessionBaseQueryParams();
    Flight::redirect('/admin/accessions' . (count($q) ? ('?' . http_build_query($q)) : ''));
});

