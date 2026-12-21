<?php
declare(strict_types=1);

require __DIR__ . '/lib/archive_repository.php';

header('Content-Type: application/json; charset=utf-8');

$query = trim((string)($_GET['q'] ?? ''));
$recordType = trim((string)($_GET['type'] ?? ''));
$rangeCode = trim((string)($_GET['range'] ?? ''));
$shelfCode = trim((string)($_GET['shelf'] ?? ''));
$boxLabel = trim((string)($_GET['box'] ?? ''));
$mode = trim((string)($_GET['mode'] ?? 'search'));
$page = (int)($_GET['page'] ?? 1);
$page = max(1, $page);
$perPageRaw = $_GET['per_page'] ?? $_GET['limit'] ?? 100;
$perPage = (int)$perPageRaw;
$perPage = max(1, min(500, $perPage));

try {
    $pdo = archive_open_connection();

    if ($mode === 'box_contents') {
        $rows = archive_box_contents($pdo, $rangeCode, $shelfCode, $boxLabel, $perPage);
        
        // Backward compatibility aliases
        $rows = array_map(function($row) {
            $row['identifier'] = $row['reference_code'] ?? '';
            $row['title'] = $row['item_title'] ?? '';
            $row['section_label'] = $row['container_id'] ?? '';
            $row['container_label'] = $row['collection'] ?? '';
            return $row;
        }, $rows);

        echo json_encode([
            'mode' => 'box_contents',
            'filters' => [
                'range_code' => $rangeCode,
                'shelf_code' => $shelfCode,
                'box_label' => $boxLabel,
                'per_page' => $perPage,
            ],
            'count' => count($rows),
            'results' => $rows,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        return;
    }

    $summary = archive_search_counts($pdo, $query, $recordType, $rangeCode, $shelfCode);
    $searchData = archive_search_paginated($pdo, $query, $page, $perPage, $recordType, $rangeCode, $shelfCode);
    
    // Backward compatibility aliases
    $results = array_map(function($row) {
        $row['identifier'] = $row['reference_code'] ?? '';
        $row['title'] = $row['item_title'] ?? '';
        $row['section_label'] = $row['container_id'] ?? '';
        $row['container_label'] = $row['collection'] ?? '';
        return $row;
    }, $searchData['results']);

    $payload = [
        'query' => $query,
        'filters' => [
            'record_type' => $recordType,
            'range_code' => $rangeCode,
            'shelf_code' => $shelfCode,
            'page' => $page,
            'per_page' => $perPage,
        ],
        'total' => (int)$searchData['total'],
        'total_pages' => (int)$searchData['total_pages'],
        'count' => count($results),
        'search_mode' => (string)$searchData['search_mode'],
        'summary' => $summary,
        'results' => $results,
    ];

    echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
} catch (Throwable $error) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Search API failed',
        'message' => $error->getMessage(),
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
}
