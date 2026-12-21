<?php
// seed_finding_aids_demo.php
// Adds demo finding aids and ties their components to real archive-map boxes.

declare(strict_types=1);

require __DIR__ . '/includes/db.php';
require __DIR__ . '/archive-map/lib/archive_repository.php';

/** @var PDO $pdo */

function groupedArchiveBoxes(PDO $archivePdo, int $limit = 40): array
{
    $sql = "
        SELECT
            MIN(id) AS archive_record_id,
            COALESCE(range_code, '') AS range_code,
            COALESCE(shelf_code, '') AS shelf_code,
            COALESCE(container_id, '') AS container_id,
            COALESCE(collection, '') AS collection,
            COUNT(*) AS item_count
        FROM records
        WHERE deleted_at IS NULL
          AND (TRIM(COALESCE(container_id, '')) <> '' OR TRIM(COALESCE(collection, '')) <> '')
        GROUP BY COALESCE(range_code, ''), COALESCE(shelf_code, ''), COALESCE(container_id, ''), COALESCE(collection, '')
        ORDER BY item_count DESC, COALESCE(range_code, ''), COALESCE(shelf_code, ''), COALESCE(container_id, ''), COALESCE(collection, '')
        LIMIT :limit
    ";

    $stmt = $archivePdo->prepare($sql);
    $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

function pickBoxes(array $boxes, int $start, int $count): array
{
    if ($count <= 0 || empty($boxes)) {
        return [];
    }

    $out = [];
    $n = count($boxes);
    for ($i = 0; $i < $count; $i++) {
        $out[] = $boxes[($start + $i) % $n];
    }

    return $out;
}

function insertComponentWithBoxes(PDO $pdo, int $findingAidId, ?int $parentId, int $sort, string $level, string $code, string $title, string $scope, array $boxes): int
{
    $first = $boxes[0] ?? null;

    $stmt = $pdo->prepare(
        'INSERT INTO finding_aid_components (
            finding_aid_id, parent_component_id, component_level, component_code,
            title, date_expression, extent, scope_content, arrangement_note,
            archive_record_id, range_code, shelf_code, section_label, container_label, folder_label,
            sort_order
         ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );

    $stmt->execute([
        $findingAidId,
        $parentId,
        $level,
        $code,
        $title,
        '',
        '',
        $scope,
        '',
        $first ? (int)$first['archive_record_id'] : null,
        $first ? (string)$first['range_code'] : '',
        $first ? (string)$first['shelf_code'] : '',
        $first ? (string)$first['container_id'] : '',
        $first ? (string)$first['collection'] : '',
        '',
        $sort,
    ]);

    $componentId = (int)$pdo->lastInsertId();

    if (!empty($boxes)) {
        $boxStmt = $pdo->prepare(
            'INSERT INTO finding_aid_component_boxes (
                finding_aid_component_id, archive_record_id, range_code, shelf_code,
                section_label, container_label, folder_label, note, sort_order
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );

        foreach ($boxes as $idx => $box) {
            $boxStmt->execute([
                $componentId,
                (int)$box['archive_record_id'],
                (string)$box['range_code'],
                (string)$box['shelf_code'],
                (string)$box['container_id'],
                (string)$box['collection'],
                '',
                'Demo link to archive-map grouped location',
                $idx,
            ]);
        }
    }

    return $componentId;
}

$archivePdo = archive_open_connection();
$boxes = groupedArchiveBoxes($archivePdo, 60);

if (count($boxes) < 6) {
    fwrite(STDERR, "Not enough archive-map box groups found (need at least 6).\n");
    exit(1);
}

$demoFindingAids = [
    [
        'identifier' => 'DEMO-FA-003',
        'title' => 'Demo Finding Aid: Civic Organizations Records',
        'creator' => 'Municipal Records Office',
        'abstract' => 'Demonstration aid for civic organization records linked to archive-map boxes.',
        'scope_content' => 'Meeting records, membership files, and event planning materials.',
        'series' => [
            ['code' => 'Series I', 'title' => 'Governance Files', 'scope' => 'Bylaws, charters, and executive records.', 'box_count' => 2],
            ['code' => 'Series II', 'title' => 'Programs and Events', 'scope' => 'Event plans, flyers, and attendance logs.', 'box_count' => 2],
        ],
    ],
    [
        'identifier' => 'DEMO-FA-004',
        'title' => 'Demo Finding Aid: Regional Oral History Project',
        'creator' => 'Regional Heritage Initiative',
        'abstract' => 'Demonstration aid for oral history transcripts and recordings.',
        'scope_content' => 'Interviews, transcripts, metadata sheets, and release forms.',
        'series' => [
            ['code' => 'Series I', 'title' => 'Interview Transcripts', 'scope' => 'Transcript binders and editorial notes.', 'box_count' => 3],
            ['code' => 'Series II', 'title' => 'Audio Documentation', 'scope' => 'Session logs and media handling documentation.', 'box_count' => 1],
        ],
    ],
    [
        'identifier' => 'DEMO-FA-005',
        'title' => 'Demo Finding Aid: Community Development Collection',
        'creator' => 'Planning and Development Department',
        'abstract' => 'Demonstration aid for planning reports and neighborhood files.',
        'scope_content' => 'Project reports, maps, correspondence, and public hearing notes.',
        'series' => [
            ['code' => 'Series I', 'title' => 'Planning Reports', 'scope' => 'Annual and special planning reports.', 'box_count' => 2],
            ['code' => 'Series II', 'title' => 'Neighborhood Case Files', 'scope' => 'Project correspondence and hearing packets.', 'box_count' => 2],
        ],
    ],
];

$insertAidStmt = $pdo->prepare(
    'INSERT INTO finding_aids (
        identifier, title, creator, date_expression, extent, abstract,
        biographical_history, scope_content, arrangement, access_restrictions,
        use_restrictions, preferred_citation, repository_name, language_note,
        finding_aid_text, source_filename, ingest_status, created_by, updated_by
     ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
);

$existsStmt = $pdo->prepare('SELECT id FROM finding_aids WHERE identifier = ? LIMIT 1');

$created = 0;
$skipped = 0;
$boxCursor = 0;

$pdo->beginTransaction();
try {
    foreach ($demoFindingAids as $aid) {
        $existsStmt->execute([$aid['identifier']]);
        $existingId = (int)($existsStmt->fetchColumn() ?: 0);

        if ($existingId > 0) {
            $skipped++;
            $boxCursor += 3;
            continue;
        }

        $insertAidStmt->execute([
            $aid['identifier'],
            $aid['title'],
            $aid['creator'],
            '1950-2005',
            'Demo extent; linked to archive-map boxes',
            $aid['abstract'],
            '',
            $aid['scope_content'],
            'Arranged in series.',
            'None for demo data.',
            'Educational and internal demonstration use.',
            $aid['title'] . ', Demo Repository.',
            'Athenaeum Archives (Demo)',
            'Materials in English.',
            'This is generated demo finding aid content tied to archive-map box groups.',
            '',
            'draft',
            null,
            null,
        ]);

        $findingAidId = (int)$pdo->lastInsertId();

        $sort = 0;
        foreach ($aid['series'] as $series) {
            $seriesBoxes = pickBoxes($boxes, $boxCursor, (int)$series['box_count']);
            $boxCursor += (int)$series['box_count'];

            insertComponentWithBoxes(
                $pdo,
                $findingAidId,
                null,
                $sort,
                'series',
                (string)$series['code'],
                (string)$series['title'],
                (string)$series['scope'],
                $seriesBoxes
            );
            $sort++;
        }

        $created++;
    }

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    throw $e;
}

echo "Demo finding aid seed complete. Created: {$created}, skipped existing: {$skipped}.\n";
