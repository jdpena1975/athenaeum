<?php
/**
 * views/admin/archive_map.php
 * Admin-side Archive Map Manager with search, grouping, and CRUD controls.
 */

$h = static fn($v): string => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$selected = static fn(string $value, string $selectedValue): string => $value === $selectedValue ? ' selected' : '';

function preferred_box_label_admin(array $row): string
{
    $containerId = trim((string)($row['container_id'] ?? ''));
    $collection = trim((string)($row['collection'] ?? ''));

    if ($containerId !== '' && $collection !== '') {
        return $containerId . ' - ' . $collection;
    }
    if ($containerId !== '') {
        return $containerId;
    }
    if ($collection !== '') {
        return $collection;
    }
    return '(unlabeled)';
}

function row_selection_payload_admin(array $row): string
{
    $payload = [
        'id' => (string)($row['id'] ?? ''),
        'record_type' => 'item',
        'reference_code' => (string)($row['reference_code'] ?? ''),
        'item_title' => (string)($row['item_title'] ?? ''),
        'range_code' => (string)($row['range_code'] ?? ''),
        'shelf_code' => (string)($row['shelf_code'] ?? ''),
        'container_id' => (string)($row['container_id'] ?? ''),
        'location_path' => (string)($row['location_path'] ?? ''),
        'box_label' => preferred_box_label_admin($row),
    ];

    return htmlspecialchars((string)json_encode($payload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8');
}

function record_payload_admin(array $row): string
{
    $payload = [
        'id' => (int)($row['id'] ?? 0),
        'reference_code' => (string)($row['reference_code'] ?? ''),
        'item_title' => (string)($row['item_title'] ?? ''),
        'description' => (string)($row['description'] ?? ''),
        'range_code' => (string)($row['range_code'] ?? ''),
        'shelf_code' => (string)($row['shelf_code'] ?? ''),
        'container_id' => (string)($row['container_id'] ?? ''),
        'collection' => (string)($row['collection'] ?? ''),
        'restricted' => (int)($row['restricted'] ?? 0),
    ];

    return htmlspecialchars((string)json_encode($payload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8');
}

$query = (string)($query ?? '');
$rangeCode = (string)($range_code ?? '');
$shelfCode = (string)($shelf_code ?? '');
$restrictedFilter = (string)($restricted_filter ?? '');
$page = (int)($page ?? 1);
$perPage = (int)($per_page ?? 50);
$totalResults = (int)($total_results ?? 0);
$totalPages = (int)($total_pages ?? 0);
$searchMode = (string)($search_mode ?? 'all');
$hasActiveSearch = (bool)($has_active_search ?? false);

$summary = is_array($summary ?? null) ? $summary : [];
$stats = is_array($stats ?? null) ? $stats : [];
$results = is_array($results ?? null) ? $results : [];
$rangeOptions = is_array($range_options ?? null) ? $range_options : [];
$shelfOptions = is_array($shelf_options ?? null) ? $shelf_options : [];
$addBuildings = is_array($add_buildings ?? null) ? $add_buildings : [];
$addRooms = is_array($add_rooms ?? null) ? $add_rooms : [];
$addRanges = is_array($add_ranges ?? null) ? $add_ranges : [];
$addShelves = is_array($add_shelves ?? null) ? $add_shelves : [];
$addBoxes = is_array($add_boxes ?? null) ? $add_boxes : [];
$shelfView = is_array($shelf_view ?? null) ? $shelf_view : [];
$boxView = is_array($box_view ?? null) ? $box_view : [];
$notice = is_array($notice ?? null) ? $notice : null;
$error = (string)($error ?? '');
$openAdd = (bool)($open_add ?? false);
$addPrefillBuilding = (string)($add_prefill_building ?? '');
$addPrefillRoom = (string)($add_prefill_room ?? '');
$addPrefillRange = (string)($add_prefill_range ?? '');
$addPrefillShelf = (string)($add_prefill_shelf ?? '');
$addPrefillBox = (string)($add_prefill_box ?? '');
$addPrefillFindingAidRef = (string)($add_prefill_finding_aid_ref ?? '');
$addPrefillFindingAidId = (int)($add_prefill_finding_aid_id ?? 0);
$addPrefillFindingAidTitle = (string)($add_prefill_finding_aid_title ?? '');

$currentQuery = http_build_query(array_filter([
    'q' => $query,
    'range' => $rangeCode,
    'shelf' => $shelfCode,
    'restricted' => $restrictedFilter,
    'page' => (string)$page,
    'per_page' => (string)$perPage,
], static fn($value) => $value !== ''));

$pageBaseParams = array_filter([
    'q' => $query,
    'range' => $rangeCode,
    'shelf' => $shelfCode,
    'restricted' => $restrictedFilter,
    'per_page' => (string)$perPage,
], static fn($value) => $value !== '');

$exportQuery = http_build_query(array_filter([
    'q' => $query,
    'range' => $rangeCode,
    'shelf' => $shelfCode,
    'restricted' => $restrictedFilter,
], static fn($value) => $value !== ''));

$pageUrl = static function(array $baseParams, int $targetPage): string {
    $params = $baseParams;
    $params['page'] = (string)$targetPage;
    return '/admin/archive-map?' . http_build_query($params);
};
?>

<style>
.view-scroll {
  max-height: 320px;
  overflow: auto;
}
.result-group {
  transition: border-color 0.18s ease;
}
/* Use primary color from layout theme */
.result-group.is-group-selected {
  border-color: #c96442;
}
.js-result-card.is-selected {
  background-color: rgba(201, 100, 66, 0.08);
}
/* Force high contrast for form elements */
.textarea, .input, .select {
  background-color: #ffffff !important;
  color: #141413 !important;
}
/* Ensure labels are readable */
.label-text {
  color: #141413 !important;
  opacity: 0.9;
}
</style>

<div class="flex flex-col md:flex-row gap-6">
    <aside class="w-full md:w-64">
        <?php include __DIR__ . '/../../includes/admin_menu.php'; ?>
    </aside>

    <div class="flex-1 space-y-6 min-w-0">
        <!-- Header & Action Bar -->
        <section class="card bg-base-100 border border-base-200 shadow-xl">
            <div class="card-body">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                    <div>
                        <h1 class="card-title text-2xl font-bold">Archive Map Manager</h1>
                        <p class="text-sm opacity-70">Bulk search, grouping, and inventory management.</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" id="open-add-record" class="btn btn-primary btn-sm rounded-full">Add New Item</button>
                        <button type="button" id="open-import-csv" class="btn btn-secondary btn-sm rounded-full">Import CSV</button>
                        <a href="/admin/archive-map/export/csv<?= $exportQuery !== '' ? ('?' . $h($exportQuery)) : '' ?>" class="btn btn-outline btn-sm rounded-full">Export CSV</a>
                        <a href="/admin/archive-map/print<?= $exportQuery !== '' ? ('?' . $h($exportQuery)) : '' ?>" target="_blank" class="btn btn-outline btn-sm rounded-full">Print Pull List</a>
                        <a href="/admin/archive-map/locations" class="btn btn-outline btn-sm rounded-full">Manage Locations</a>
                        <a href="/admin/archive-map" class="btn btn-ghost btn-sm rounded-full">Clear Filters</a>
                    </div>
                </div>

                <?php if ($error !== ''): ?>
                    <div class="alert alert-error mt-4">
                        <svg xmlns="http://www.w3.org/2000/svg" class="stroke-current shrink-0 h-6 w-6" fill="none" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        <span><?= $h($error) ?></span>
                    </div>
                <?php endif; ?>

                <?php if ($notice): ?>
                    <div class="alert <?= ($notice['type'] ?? '') === 'success' ? 'alert-success' : 'alert-info' ?> mt-4">
                        <svg xmlns="http://www.w3.org/2000/svg" class="stroke-current shrink-0 h-6 w-6" fill="none" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        <span><?= $h((string)($notice['message'] ?? '')) ?></span>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <?php if ($hasActiveSearch): ?>
            <!-- Summary Stats -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="stats shadow border border-base-200">
                    <div class="stat p-4">
                        <div class="stat-title text-[10px] uppercase font-bold opacity-50">Items</div>
                        <div class="stat-value text-xl font-bold"><?= (int)($summary['item_count'] ?? 0) ?></div>
                    </div>
                </div>
                <div class="stats shadow border border-base-200">
                    <div class="stat p-4">
                        <div class="stat-title text-[10px] uppercase font-bold opacity-50">Containers</div>
                        <div class="stat-value text-xl font-bold"><?= (int)($summary['box_group_count'] ?? 0) ?></div>
                    </div>
                </div>
                <div class="stats shadow border border-base-200">
                    <div class="stat p-4">
                        <div class="stat-title text-[10px] uppercase font-bold opacity-50">Shelves</div>
                        <div class="stat-value text-xl font-bold"><?= (int)($summary['shelf_count'] ?? 0) ?></div>
                    </div>
                </div>
                <div class="stats shadow border border-base-200">
                    <div class="stat p-4">
                        <div class="stat-title text-[10px] uppercase font-bold opacity-50">Ranges</div>
                        <div class="stat-value text-xl font-bold"><?= (int)($summary['range_count'] ?? 0) ?></div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Search Form -->
        <section class="card bg-base-100 border border-base-200 shadow-xl">
            <div class="card-body">
                <form id="archive-search-form" method="get" action="/admin/archive-map"
                      hx-get="/admin/archive-map"
                      hx-target="#archive-results-section"
                      hx-select="#archive-results-section"
                      hx-swap="outerHTML"
                      hx-push-url="true"
                      hx-indicator="#archive-live-spinner"
                      class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
                    <div class="form-control md:col-span-4">
                        <label class="label"><span class="label-text font-semibold">Search query</span></label>
                        <input class="input input-bordered w-full rounded-xl" type="search" name="q" value="<?= $h($query) ?>"
                               hx-get="/admin/archive-map"
                               hx-trigger="keyup changed delay:250ms, search"
                               hx-include="#archive-search-form"
                               hx-target="#archive-results-section"
                               hx-select="#archive-results-section"
                               hx-swap="outerHTML"
                               hx-push-url="true"
                               hx-indicator="#archive-live-spinner"
                               placeholder="Type to search live (collection, item, ref code)...">
                    </div>
                    <div class="form-control md:col-span-2">
                        <label class="label"><span class="label-text font-semibold">Range / Aisle</span></label>
                        <select class="select select-bordered rounded-xl w-full" name="range"
                                hx-get="/admin/archive-map" hx-trigger="change" hx-include="#archive-search-form"
                                hx-target="#archive-results-section" hx-select="#archive-results-section"
                                hx-swap="outerHTML" hx-push-url="true" hx-indicator="#archive-live-spinner">
                            <option value="">All ranges</option>
                            <?php foreach ($rangeOptions as $option): ?>
                                <option value="<?= $h((string)$option) ?>"<?= $selected((string)$option, $rangeCode) ?>><?= $h((string)$option) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-control md:col-span-3">
                        <label class="label"><span class="label-text font-semibold">Shelf</span></label>
                        <select class="select select-bordered rounded-xl w-full" name="shelf"
                                hx-get="/admin/archive-map" hx-trigger="change" hx-include="#archive-search-form"
                                hx-target="#archive-results-section" hx-select="#archive-results-section"
                                hx-swap="outerHTML" hx-push-url="true" hx-indicator="#archive-live-spinner">
                            <option value="">All shelves</option>
                            <?php foreach ($shelfOptions as $option): ?>
                                <option value="<?= $h((string)$option) ?>"<?= $selected((string)$option, $shelfCode) ?>><?= $h((string)$option) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-control md:col-span-2">
                        <label class="label"><span class="label-text font-semibold">Access</span></label>
                        <select class="select select-bordered rounded-xl w-full" name="restricted"
                                hx-get="/admin/archive-map" hx-trigger="change" hx-include="#archive-search-form"
                                hx-target="#archive-results-section" hx-select="#archive-results-section"
                                hx-swap="outerHTML" hx-push-url="true" hx-indicator="#archive-live-spinner">
                            <option value=""<?= $selected('', $restrictedFilter) ?>>All items</option>
                            <option value="hide"<?= $selected('hide', $restrictedFilter) ?>>Standard only</option>
                            <option value="only"<?= $selected('only', $restrictedFilter) ?>>Restricted / Fragile</option>
                        </select>
                    </div>
                    <div class="form-control md:col-span-1">
                        <label class="label"><span class="label-text font-semibold">Rows</span></label>
                        <input class="input input-bordered rounded-xl w-full" type="number" min="1" max="500" name="per_page" value="<?= $perPage ?>"
                               hx-get="/admin/archive-map" hx-trigger="change" hx-include="#archive-search-form"
                               hx-target="#archive-results-section" hx-select="#archive-results-section"
                               hx-swap="outerHTML" hx-push-url="true" hx-indicator="#archive-live-spinner">
                    </div>
                    <input type="hidden" name="page" value="1">
                    <div class="md:col-span-12 flex flex-wrap items-center gap-2 pt-2">
                        <button type="submit" class="btn btn-primary rounded-full px-6">Search Inventory</button>
                        <a href="/admin/archive-map" class="btn btn-ghost rounded-full px-6">Reset</a>
                        <span id="archive-live-spinner" class="htmx-indicator loading loading-spinner loading-sm text-primary ml-2"></span>
                    </div>
                </form>
            </div>
        </section>

        <!-- Paging Slip Floating Cart (Hidden when empty) -->
        <div id="paging-slip-cart" class="hidden fixed top-20 right-4 z-40 flex items-stretch" style="max-height:calc(100vh - 10rem);">
            <button id="paging-slip-toggle" class="flex flex-col items-center gap-2 bg-primary text-primary-content px-3 py-6 rounded-l-2xl shadow-2xl border border-primary/20 border-r-0 hover:brightness-110 active:scale-95 transition-all select-none flex-shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" class="js-toggle-chevron w-4 h-4 flex-shrink-0 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7" /></svg>
                <span class="text-[10px] font-extrabold uppercase tracking-widest" style="writing-mode:vertical-rl;transform:rotate(180deg)">Paging Slip</span>
                <span id="paging-slip-badge" class="badge badge-xs bg-white/20 text-primary-content border-0 font-bold min-w-[1.25rem]">0</span>
            </button>
            <div id="paging-slip-panel" class="w-80 flex flex-col bg-base-100 shadow-2xl border border-base-200 rounded-bl-2xl rounded-tr-2xl overflow-hidden">
                <div class="p-4 border-b border-base-200 bg-base-200/50">
                    <div class="flex items-center justify-between">
                        <h2 class="font-bold text-sm">Active Page Slip</h2>
                        <div class="flex gap-1">
                            <span class="badge badge-outline badge-xs font-bold" id="paging-slip-item-count">0</span>
                        </div>
                    </div>
                </div>
                <div id="paging-slip-groups" class="flex-1 overflow-y-auto divide-y divide-base-200 min-h-0"></div>
                <div class="p-3 border-t border-base-200 flex flex-wrap gap-2">
                    <button type="button" id="print-paging-slip" class="btn btn-primary btn-sm flex-1 rounded-full">Print / PDF</button>
                    <button type="button" id="export-paging-slip-csv" class="btn btn-outline btn-sm rounded-full" title="Download selected items as CSV">CSV</button>
                    <button type="button" id="open-bulk-move" class="btn btn-secondary btn-sm rounded-full">Move</button>
                    <button type="button" id="clear-paging-slip" class="btn btn-ghost btn-sm rounded-full text-error">Clear</button>
                </div>
            </div>
        </div>

        <?php if ($hasActiveSearch): ?>
            <!-- Shelf & Box Quick Views -->
            <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
                <details class="card bg-base-100 border border-base-200 shadow-xl" id="shelf-view-panel">
                    <summary class="cursor-pointer p-6 font-bold text-xl flex items-center justify-between">
                        <span>Shelf Summary</span>
                        <svg class="w-5 h-5 opacity-50" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                    </summary>
                    <div class="px-6 pb-6">
                        <p class="text-xs opacity-60 mb-4">Total items found grouped by range and shelf.</p>
                        <?php if (empty($shelfView)): ?>
                            <div class="alert py-2 text-sm italic">No shelves in this scope.</div>
                        <?php else: ?>
                            <div class="overflow-x-auto view-scroll rounded-xl border border-base-200">
                                <table class="table table-xs">
                                    <thead>
                                        <tr><th>Range</th><th>Shelf</th><th>Items</th></tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($shelfView as $row): ?>
                                            <tr>
                                                <td><?= $h((string)$row['range_code']) ?></td>
                                                <td><span class="badge badge-outline"><?= $h((string)$row['shelf_code']) ?></span></td>
                                                <td class="font-bold"><?= (int)$row['item_count'] ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </details>

                <details class="card bg-base-100 border border-base-200 shadow-xl" id="box-view-panel">
                    <summary class="cursor-pointer p-6 font-bold text-xl flex items-center justify-between">
                        <span>Container Summary</span>
                        <svg class="w-5 h-5 opacity-50" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                    </summary>
                    <div class="px-6 pb-6">
                        <p class="text-xs opacity-60 mb-4">Select whole containers to add to the page slip.</p>
                        <?php if (empty($boxView)): ?>
                            <div class="alert py-2 text-sm italic">No containers in this scope.</div>
                        <?php else: ?>
                            <div class="overflow-x-auto view-scroll rounded-xl border border-base-200">
                                <table class="table table-xs">
                                    <thead>
                                        <tr><th class="w-10">Slip</th><th>Shelf</th><th>Container</th><th>Items</th></tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($boxView as $row): ?>
                                            <?php 
                                            $isBoxSelectable = trim((string)$row['box_label']) !== '' && (string)$row['box_label'] !== '(unlabeled)';
                                            $boxPayload = [
                                                'id' => 'box::' . $row['range_code'] . '::' . $row['shelf_code'] . '::' . $row['box_label'],
                                                'record_type' => 'box',
                                                'reference_code' => '',
                                                'item_title' => (string)$row['box_label'],
                                                'range_code' => (string)$row['range_code'],
                                                'shelf_code' => (string)$row['shelf_code'],
                                                'box_label' => (string)$row['box_label'],
                                                'item_count' => (int)$row['item_count'],
                                            ];
                                            $boxPayloadStr = htmlspecialchars(json_encode($boxPayload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8');
                                            ?>
                                            <tr>
                                                <td>
                                                    <?php if ($isBoxSelectable): ?>
                                                        <input type="checkbox" class="checkbox checkbox-xs checkbox-primary js-box-select" data-box-selection="<?= $boxPayloadStr ?>">
                                                    <?php else: ?>
                                                        <span class="opacity-30">-</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?= $h((string)$row['shelf_code']) ?></td>
                                                <td class="font-medium truncate max-w-[200px]"><?= $h((string)$row['box_label']) ?></td>
                                                <td class="font-bold"><?= (int)$row['item_count'] ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </details>
            </div>

            <!-- Search Results List -->
            <section id="archive-results-section" class="space-y-4">
                <div class="flex items-center justify-between text-xs opacity-60">
                    <span><?= $totalResults ?> items found</span>
                    <span>Page <?= $page ?> of <?= $totalPages ?></span>
                </div>

                <?php if (empty($results)): ?>
                    <div class="alert italic">No matching records found. Try a broader search.</div>
                <?php else: ?>
                    <?php
                    // Grouping logic for the main results list
                    $groupedResults = [];
                    foreach ($results as $r) {
                        $bx = preferred_box_label_admin($r);
                        $gk = ($r['range_code'] ?? '') . '||' . ($r['shelf_code'] ?? '') . '||' . $bx;
                        if (!isset($groupedResults[$gk])) {
                            $groupedResults[$gk] = [
                                'range' => (string)($r['range_code'] ?? ''),
                                'shelf' => (string)($r['shelf_code'] ?? ''),
                                'box' => $bx,
                                'container_id' => (string)($r['container_id'] ?? ''),
                                'items' => [],
                            ];
                        }
                        $groupedResults[$gk]['items'][] = $r;
                    }
                    ?>

                    <?php foreach ($groupedResults as $groupKey => $group): ?>
                        <?php 
                        $gCount = count($group['items']);
                        $boxPayload = [
                            'id' => 'box::' . $group['range'] . '::' . $group['shelf'] . '::' . $group['box'],
                            'record_type' => 'box',
                            'item_title' => $group['box'],
                            'range_code' => $group['range'],
                            'shelf_code' => $group['shelf'],
                            'box_label' => $group['box'],
                            'item_count' => $gCount,
                        ];
                        $boxPayloadStr = htmlspecialchars(json_encode($boxPayload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8');
                        ?>
                        <article class="result-group card bg-base-100 border border-base-200 shadow overflow-hidden" 
                                 data-range="<?= $h($group['range']) ?>" 
                                 data-shelf="<?= $h($group['shelf']) ?>" 
                                 data-box="<?= $h($group['box']) ?>"
                                 data-box-selection="<?= $boxPayloadStr ?>">
                            <div class="js-group-header flex items-center gap-3 p-4 cursor-pointer select-none hover:bg-base-200/50 transition-colors" role="button">
                                <div class="flex-1 flex flex-wrap gap-2 items-center min-w-0">
                                    <span class="text-[10px] uppercase font-bold text-primary opacity-80"><?= $h($group['range']) ?> &rsaquo; <?= $h($group['shelf']) ?></span>
                                    <span class="font-bold text-base"><?= $h($group['box']) ?></span>
                                    <span class="badge badge-ghost badge-sm"><?= $gCount ?> item<?= $gCount === 1 ? '' : 's' ?></span>
                                </div>
                                <svg class="js-group-chevron w-4 h-4 opacity-40 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                            </div>
                            <div class="js-group-items border-t border-base-200 divide-y divide-base-100">
                                <?php foreach ($group['items'] as $row): ?>
                                    <div class="p-4 flex items-start gap-4 js-result-card" data-record-id="<?= $h((string)$row['id']) ?>">
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <h3 class="font-semibold leading-snug"><?= $h($row['item_title']) ?></h3>
                                                <?php if (!empty($row['restricted'])): ?>
                                                    <span class="badge badge-error badge-xs font-bold">RESTRICTED / DO NOT PAGE</span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="mt-1 flex flex-wrap gap-2 text-xs opacity-60">
                                                <?php if (!empty($row['reference_code'])): ?>
                                                    <span class="badge badge-outline badge-xs font-mono"><?= $h($row['reference_code']) ?></span>
                                                <?php endif; ?>
                                                <span>ID #<?= (int)$row['id'] ?></span>
                                            </div>
                                            <?php if (!empty($row['description'])): ?>
                                                <p class="mt-2 text-xs opacity-80 line-clamp-2"><?= $h($row['description']) ?></p>
                                            <?php endif; ?>
                                        </div>
                                        <div class="flex flex-col items-end gap-2 flex-shrink-0">
                                            <label class="flex items-center gap-2 text-xs cursor-pointer select-none">
                                                <input type="checkbox" class="checkbox checkbox-xs checkbox-primary js-pull-select" data-selection="<?= row_selection_payload_admin($row) ?>">
                                                <span>Add to Page Slip</span>
                                            </label>
                                            <div class="flex gap-1 mt-1">
                                                <button type="button" class="btn btn-ghost btn-xs text-primary js-edit-record" data-record="<?= record_payload_admin($row) ?>">Edit</button>
                                                <button type="button" class="btn btn-ghost btn-xs text-error js-open-delete-modal" 
                                                        data-delete-id="<?= (int)$row['id'] ?>" 
                                                        data-delete-title="<?= $h($row['item_title']) ?>" 
                                                        data-delete-accession="<?= $h($row['reference_code']) ?>">Delete</button>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>

                    <?php if ($totalPages > 1): ?>
                        <div class="flex justify-center gap-2 pt-6">
                            <?php if ($page > 1): ?>
                                <a href="<?= $h($pageUrl($pageBaseParams, $page - 1)) ?>"
                                   hx-get="<?= $h($pageUrl($pageBaseParams, $page - 1)) ?>"
                                   hx-target="#archive-results-section"
                                   hx-select="#archive-results-section"
                                   hx-swap="outerHTML"
                                   hx-push-url="true"
                                   hx-indicator="#archive-live-spinner"
                                   class="btn btn-ghost btn-sm rounded-full">Previous</a>
                            <?php endif; ?>
                            <span class="btn btn-disabled btn-sm rounded-full bg-base-300">Page <?= $page ?></span>
                            <?php if ($page < $totalPages): ?>
                                <a href="<?= $h($pageUrl($pageBaseParams, $page + 1)) ?>"
                                   hx-get="<?= $h($pageUrl($pageBaseParams, $page + 1)) ?>"
                                   hx-target="#archive-results-section"
                                   hx-select="#archive-results-section"
                                   hx-swap="outerHTML"
                                   hx-push-url="true"
                                   hx-indicator="#archive-live-spinner"
                                   class="btn btn-ghost btn-sm rounded-full">Next</a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </section>
        <?php else: ?>
            <!-- Empty State -->
            <article class="card bg-base-100 border border-base-200 shadow-xl p-12 text-center max-w-xl mx-auto">
                <h2 class="text-3xl font-bold mb-4">Start Managing</h2>
                <p class="opacity-60 leading-relaxed mb-6">Search the inventory by keyword, reference code, range, or shelf to manage records and create page slips.</p>
                <div class="flex justify-center gap-4">
                    <button class="btn btn-primary rounded-full px-8" onclick="document.querySelector('input[name=q]').focus()">Begin Search</button>
                </div>
            </article>
        <?php endif; ?>
    </div>
</div>

<!-- Modals -->
<dialog id="archive-add-modal" class="modal">
    <div class="modal-box w-11/12 max-w-3xl rounded-3xl">
        <h3 class="font-bold text-xl mb-4">Add Archive Record</h3>
        <form id="add-record-form" method="post" action="/admin/archive-map/create" class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['csrf_token'] ?? '') ?>">
            <input type="hidden" name="return_query" value="<?= $h($currentQuery) ?>">
            <input type="hidden" id="add-container-id-hidden" name="container_id" value="">
            <input type="hidden" id="add-finding-aid-id-hidden" name="finding_aid_id" value="">
            
            <label class="form-control md:col-span-2"><span class="label-text font-bold">Reference Code</span><input type="text" name="reference_code" class="input input-bordered w-full" placeholder="e.g. 2024.001.01"></label>
            <label class="form-control md:col-span-2"><span class="label-text font-bold">Item Title</span><input type="text" name="item_title" required class="input input-bordered w-full"></label>
            <label class="form-control"><span class="label-text font-bold">Building</span>
                <select id="add-building-code" class="select select-bordered w-full">
                    <option value="">Select building</option>
                    <?php foreach ($addBuildings as $row): ?>
                        <option value="<?= $h((string)($row['building_code'] ?? '')) ?>"><?= $h((string)($row['building_name'] ?? $row['building_code'] ?? '')) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="form-control"><span class="label-text font-bold">Room</span>
                <select id="add-room-code" class="select select-bordered w-full">
                    <option value="">Select room</option>
                </select>
            </label>
            <label class="form-control"><span class="label-text font-bold">Range / Aisle</span>
                <select id="add-range-code" name="range_code" class="select select-bordered w-full">
                    <option value="">Select range</option>
                </select>
            </label>
            <label class="form-control"><span class="label-text font-bold">Shelf</span>
                <select id="add-shelf-code" name="shelf_code" class="select select-bordered w-full">
                    <option value="">Select shelf</option>
                </select>
            </label>
            <label class="form-control"><span class="label-text font-bold">Container Selector</span>
                <select id="add-container-select" class="select select-bordered w-full">
                    <option value="">Select box</option>
                </select>
            </label>
            <label class="form-control">
                <div class="flex items-center gap-2 my-1">
                    <div class="flex-1 h-px bg-base-300"></div>
                    <span class="badge badge-primary badge-outline font-black tracking-widest">OR</span>
                    <div class="flex-1 h-px bg-base-300"></div>
                </div>
                <span class="label-text font-bold">New Container Name (Optional)</span>
                <input type="text" id="add-container-manual" class="input input-bordered w-full" placeholder="Use only if this container does not exist yet">
            </label>
            <label class="form-control"><span class="label-text font-bold">Collection</span><input type="text" id="add-collection" name="collection" class="input input-bordered w-full"></label>
            <label class="form-control md:col-span-2">
                <span class="label-text font-bold">Finding Aid Lookup (Optional)</span>
                <input type="text" id="add-finding-aid-ref" name="finding_aid_ref" class="input input-bordered w-full" placeholder="Type at least 2 characters to search finding aids" autocomplete="off">
                <div id="add-finding-aid-results" class="menu bg-base-100 border border-base-200 rounded-box mt-1 hidden max-h-56 overflow-auto"></div>
                <span class="label-text-alt opacity-70">Selecting a finding aid will auto-fill Collection when empty.</span>
            </label>
            <label class="form-control md:col-span-2"><span class="label-text font-bold">Description</span><textarea name="description" class="textarea textarea-bordered min-h-24"></textarea></label>
            <label class="md:col-span-2 flex items-center gap-3 p-3 rounded-xl bg-error/10 border border-error/30 cursor-pointer">
                <input type="checkbox" name="restricted" value="1" class="checkbox checkbox-error checkbox-sm">
                <span class="text-sm font-bold text-error">Restricted / Fragile (DO NOT PAGE original for patrons)</span>
            </label>
            
            <div class="md:col-span-2 flex justify-end gap-2 pt-4">
                <button type="button" class="btn btn-ghost rounded-full" onclick="this.closest('dialog').close()">Cancel</button>
                <button type="submit" class="btn btn-primary rounded-full px-8">Save Record</button>
            </div>
        </form>
    </div>
</dialog>

<dialog id="archive-edit-modal" class="modal">
    <div class="modal-box w-11/12 max-w-3xl rounded-3xl">
        <h3 class="font-bold text-xl mb-4">Edit Record <span id="edit-record-label" class="opacity-50"></span></h3>
        <form id="edit-record-form" method="post" action="/admin/archive-map/update/0" class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['csrf_token'] ?? '') ?>">
            <input type="hidden" name="return_query" value="<?= $h($currentQuery) ?>">
            <input type="hidden" id="edit-container-id-hidden" name="container_id" value="">
            <input type="hidden" id="edit-finding-aid-id-hidden" name="finding_aid_id" value="">
            
            <label class="form-control md:col-span-2"><span class="label-text font-bold">Reference Code</span><input type="text" id="edit-reference-code" name="reference_code" class="input input-bordered w-full"></label>
            <label class="form-control md:col-span-2"><span class="label-text font-bold">Item Title</span><input type="text" id="edit-item-title" name="item_title" required class="input input-bordered w-full"></label>
            <label class="form-control"><span class="label-text font-bold">Building</span>
                <select id="edit-building-code" class="select select-bordered w-full">
                    <option value="">Select building</option>
                    <?php foreach ($addBuildings as $row): ?>
                        <option value="<?= $h((string)($row['building_code'] ?? '')) ?>"><?= $h((string)($row['building_name'] ?? $row['building_code'] ?? '')) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="form-control"><span class="label-text font-bold">Room</span>
                <select id="edit-room-code" class="select select-bordered w-full">
                    <option value="">Select room</option>
                </select>
            </label>
            <label class="form-control"><span class="label-text font-bold">Range / Aisle</span>
                <select id="edit-range-code" name="range_code" class="select select-bordered w-full">
                    <option value="">Select range</option>
                </select>
            </label>
            <label class="form-control"><span class="label-text font-bold">Shelf</span>
                <select id="edit-shelf-code" name="shelf_code" class="select select-bordered w-full">
                    <option value="">Select shelf</option>
                </select>
            </label>
            <label class="form-control"><span class="label-text font-bold">Container Selector</span>
                <select id="edit-container-select" class="select select-bordered w-full">
                    <option value="">Select box</option>
                </select>
            </label>
            <label class="form-control">
                <div class="flex items-center gap-2 my-1">
                    <div class="flex-1 h-px bg-base-300"></div>
                    <span class="badge badge-primary badge-outline font-black tracking-widest">OR</span>
                    <div class="flex-1 h-px bg-base-300"></div>
                </div>
                <span class="label-text font-bold">New Container Name (Optional)</span>
                <input type="text" id="edit-container-manual" class="input input-bordered w-full" placeholder="Use only if this container does not exist yet">
            </label>
            <label class="form-control"><span class="label-text font-bold">Collection</span><input type="text" id="edit-collection" name="collection" class="input input-bordered w-full"></label>
            <label class="form-control md:col-span-2">
                <span class="label-text font-bold">Finding Aid Lookup (Optional)</span>
                <input type="text" id="edit-finding-aid-ref" name="finding_aid_ref" class="input input-bordered w-full" placeholder="Type at least 2 characters to search finding aids" autocomplete="off">
                <div id="edit-finding-aid-results" class="menu bg-base-100 border border-base-200 rounded-box mt-1 hidden max-h-56 overflow-auto"></div>
                <span class="label-text-alt opacity-70">Selecting a finding aid will auto-fill Collection when empty.</span>
            </label>
            <label class="form-control md:col-span-2"><span class="label-text font-bold">Description</span><textarea id="edit-description" name="description" class="textarea textarea-bordered min-h-24"></textarea></label>
            <label class="md:col-span-2 flex items-center gap-3 p-3 rounded-xl bg-error/10 border border-error/30 cursor-pointer">
                <input type="checkbox" id="edit-restricted" name="restricted" value="1" class="checkbox checkbox-error checkbox-sm">
                <span class="text-sm font-bold text-error">Restricted / Fragile (DO NOT PAGE original for patrons)</span>
            </label>
            
            <div class="md:col-span-2 flex justify-end gap-2 pt-4">
                <button type="button" class="btn btn-ghost rounded-full" onclick="this.closest('dialog').close()">Cancel</button>
                <button type="submit" class="btn btn-primary rounded-full px-8">Update Record</button>
            </div>
        </form>
    </div>
</dialog>

<dialog id="archive-bulk-move-modal" class="modal">
    <div class="modal-box max-w-lg rounded-3xl">
        <h3 class="font-bold text-xl mb-2">Relocate Selected Items</h3>
        <p class="text-sm opacity-70 mb-4">Move <strong id="bulk-move-count">0</strong> selected item(s) to a new location. Leave any field blank to keep each item's current value.</p>
        <form id="bulk-move-form" method="post" action="/admin/archive-map/bulk-move" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['csrf_token'] ?? '') ?>">
            <input type="hidden" name="return_query" value="<?= $h($currentQuery) ?>">
            <div id="bulk-move-ids"></div>
            <label class="form-control">
                <span class="label-text font-bold">Target Range</span>
                <input type="text" name="target_range" list="bulk-range-list" class="input input-bordered w-full" placeholder="e.g. A, B, J">
                <datalist id="bulk-range-list">
                    <?php foreach ($rangeOptions as $opt): ?><option value="<?= $h((string)$opt) ?>"><?php endforeach; ?>
                </datalist>
            </label>
            <label class="form-control">
                <span class="label-text font-bold">Target Shelf</span>
                <input type="text" name="target_shelf" list="bulk-shelf-list" class="input input-bordered w-full" placeholder="e.g. A:1, J:14">
                <datalist id="bulk-shelf-list">
                    <?php foreach ($shelfOptions as $opt): ?><option value="<?= $h((string)$opt) ?>"><?php endforeach; ?>
                </datalist>
            </label>
            <label class="form-control">
                <span class="label-text font-bold">Target Container / Box ID</span>
                <input type="text" name="target_container_id" class="input input-bordered w-full" placeholder="e.g. RGABS 1, RGDOC 1053">
            </label>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" class="btn btn-ghost rounded-full" onclick="this.closest('dialog').close()">Cancel</button>
                <button type="submit" class="btn btn-secondary rounded-full px-6">Relocate Items</button>
            </div>
        </form>
    </div>
    <form method="dialog" class="modal-backdrop"><button>close</button></form>
</dialog>

<dialog id="archive-delete-modal" class="modal">
    <div class="modal-box rounded-3xl">
        <h3 class="font-bold text-xl text-error mb-4">Remove from Inventory</h3>
        <p class="text-sm opacity-80 mb-4">Are you sure you want to remove this record from the active inventory?</p>
        <div class="p-4 bg-base-200 rounded-2xl text-sm mb-6">
            <div class="font-bold" id="delete-record-title"></div>
            <div class="text-xs opacity-50 font-mono mt-1" id="delete-record-accession"></div>
        </div>
        <form id="delete-record-form" method="post" action="/admin/archive-map/delete/0">
            <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['csrf_token'] ?? '') ?>">
            <input type="hidden" name="return_query" value="<?= $h($currentQuery) ?>">
            <div class="form-control mb-6">
                <label class="label cursor-pointer justify-start gap-3">
                    <input type="checkbox" id="delete-record-ack" class="checkbox checkbox-error checkbox-sm">
                    <span class="label-text font-medium">I confirm this record should be removed.</span>
                </label>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" class="btn btn-ghost rounded-full" onclick="this.closest('dialog').close()">Cancel</button>
                <button type="submit" id="confirm-delete-button" class="btn btn-error rounded-full px-8" disabled>Remove Item</button>
            </div>
        </form>
    </div>
</dialog>

<dialog id="archive-import-modal" class="modal">
    <div class="modal-box rounded-3xl w-11/12 max-w-2xl">
        <h3 class="font-bold text-2xl mb-2">Import Archive Records (CSV)</h3>
        <p class="text-base opacity-70 mb-6">Upload a CSV file to bulk-import items into the inventory. The first row must be the header row containing the column names.</p>
        
        <div class="alert alert-info rounded-2xl bg-info/10 border-info/20 text-sm mb-6 text-base-content">
            <div>
                <p class="font-bold mb-2 text-base text-base-content">CSV Column Mapping:</p>
                <ul class="space-y-2 text-base-content">
                    <li><strong>range</strong> &mdash; The aisle or range location.</li>
                    <li><strong>shelf</strong> &mdash; The specific shelf.</li>
                    <li><strong>box</strong> &mdash; Physical box or container number.</li>
                    <li><strong>collection</strong> &mdash; The name of the archival collection.</li>
                    <li><strong>reference_code</strong> &mdash; Unique ID or call number.</li>
                    <li><strong>title</strong> (Required) &mdash; The name of the item.</li>
                    <li><strong>description</strong> &mdash; Notes, dates, or context.</li>
                </ul>
                <p class="mt-4 text-xs text-base-content/70">The importer also recognizes legacy headers like 'identifier', 'title', and 'section_label'.</p>
            </div>
        </div>

        <form method="post" action="/admin/archive-map/import-csv" enctype="multipart/form-data" class="space-y-6">
            <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['csrf_token'] ?? '') ?>">
            
            <div class="form-control">
                <label class="label"><span class="label-text font-bold text-base">Select CSV File</span></label>
                <input type="file" name="csv_file" accept=".csv,text/csv" required class="file-input file-input-bordered w-full rounded-xl" />
            </div>

            <div class="flex justify-between items-center pt-2">
                <a href="/admin/archive-map/csv-template" class="btn btn-ghost btn-sm rounded-full">Download Template</a>
                <div class="flex gap-3">
                    <button type="button" class="btn btn-ghost rounded-full px-6" onclick="this.closest('dialog').close()">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-full px-10">Start Bulk Import</button>
                </div>
            </div>
        </form>
    </div>
    <form method="dialog" class="modal-backdrop"><button>close</button></form>
</dialog>

<script>
(() => {
    const addBuildings = <?= json_encode(array_values($addBuildings), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?> || [];
    const addRooms = <?= json_encode(array_values($addRooms), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?> || [];
    const addRanges = <?= json_encode(array_values($addRanges), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?> || [];
    const addShelves = <?= json_encode(array_values($addShelves), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?> || [];
    const addBoxes = <?= json_encode(array_values($addBoxes), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?> || [];
    const openAddOnLoad = <?= $openAdd ? 'true' : 'false' ?>;
    const addPrefill = {
        building: <?= json_encode($addPrefillBuilding, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
        room: <?= json_encode($addPrefillRoom, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
        range: <?= json_encode($addPrefillRange, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
        shelf: <?= json_encode($addPrefillShelf, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
        box: <?= json_encode($addPrefillBox, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
        findingAidRef: <?= json_encode($addPrefillFindingAidRef, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
        findingAidId: <?= (int)$addPrefillFindingAidId ?>,
        findingAidTitle: <?= json_encode($addPrefillFindingAidTitle, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
    };

    function uniqueSorted(values) {
        return Array.from(new Set(values.filter(v => String(v).trim() !== ''))).sort((a, b) => String(a).localeCompare(String(b)));
    }

    function firstNonEmpty() {
        for (let i = 0; i < arguments.length; i++) {
            const v = String(arguments[i] ?? '').trim();
            if (v !== '') return v;
        }
        return '';
    }

    function buildLabelMaps() {
        const maps = {
            buildingByCode: new Map(),
            roomByKey: new Map(),
            rangeByKey: new Map(),
            shelfByKey: new Map(),
            boxByKey: new Map(),
        };

        addBuildings.forEach((r) => {
            const bc = String(r.building_code || '');
            if (bc !== '' && !maps.buildingByCode.has(bc)) {
                maps.buildingByCode.set(bc, firstNonEmpty(r.building_name, r.building_code));
            }
        });

        addRooms.forEach((r) => {
            const bc = String(r.building_code || '');
            const rc = String(r.room_code || '');
            const key = `${bc}|${rc}`;
            if (bc !== '' && rc !== '' && !maps.roomByKey.has(key)) {
                maps.roomByKey.set(key, firstNonEmpty(r.room_name, r.room_code));
            }
        });

        addRanges.forEach((r) => {
            const bc = String(r.building_code || '');
            const rc = String(r.room_code || '');
            const rg = String(r.range_code || '');
            const key = `${bc}|${rc}|${rg}`;
            if (bc !== '' && rc !== '' && rg !== '' && !maps.rangeByKey.has(key)) {
                maps.rangeByKey.set(key, firstNonEmpty(r.range_name, r.range_code));
            }
        });

        addShelves.forEach((r) => {
            const rg = String(r.range_code || '');
            const sh = String(r.shelf_code || '');
            const key = `${rg}|${sh}`;
            if (rg !== '' && sh !== '' && !maps.shelfByKey.has(key)) {
                maps.shelfByKey.set(key, firstNonEmpty(r.shelf_name, r.shelf_code));
            }
        });

        addBoxes.forEach((r) => {
            const rg = String(r.range_code || '');
            const sh = String(r.shelf_code || '');
            const bx = String(r.container_id || '');
            const key = `${rg}|${sh}|${bx}`;
            if (rg !== '' && sh !== '' && bx !== '' && !maps.boxByKey.has(key)) {
                maps.boxByKey.set(key, firstNonEmpty(r.container_label, r.container_id));
            }
        });

        return maps;
    }

    const labelMaps = buildLabelMaps();

    function displayBuildingLabel(buildingCode) {
        const key = String(buildingCode || '').trim();
        return firstNonEmpty(labelMaps.buildingByCode.get(key), key);
    }

    function displayRoomLabel(buildingCode, roomCode) {
        const bc = String(buildingCode || '').trim();
        const rc = String(roomCode || '').trim();
        return firstNonEmpty(labelMaps.roomByKey.get(`${bc}|${rc}`), rc);
    }

    function displayRangeLabel(buildingCode, roomCode, rangeCode) {
        const bc = String(buildingCode || '').trim();
        const rc = String(roomCode || '').trim();
        const rg = String(rangeCode || '').trim();
        return firstNonEmpty(labelMaps.rangeByKey.get(`${bc}|${rc}|${rg}`), rg);
    }

    function displayShelfLabel(rangeCode, shelfCode) {
        const rg = String(rangeCode || '').trim();
        const sh = String(shelfCode || '').trim();
        return firstNonEmpty(labelMaps.shelfByKey.get(`${rg}|${sh}`), sh);
    }

    function displayBoxLabel(rangeCode, shelfCode, boxCode) {
        const rg = String(rangeCode || '').trim();
        const sh = String(shelfCode || '').trim();
        const bx = String(boxCode || '').trim();
        return firstNonEmpty(labelMaps.boxByKey.get(`${rg}|${sh}|${bx}`), bx);
    }

    function fillSelect(selectEl, items, selectedValue, placeholder) {
        if (!selectEl) return;
        const target = String(selectedValue ?? '');
        selectEl.innerHTML = `<option value="">${placeholder}</option>`;
        items.forEach(v => {
            const opt = document.createElement('option');
            const isObject = v && typeof v === 'object';
            const value = isObject ? String(v.value ?? '') : String(v);
            const label = isObject ? String(v.label ?? value) : value;
            opt.value = value;
            opt.textContent = label;
            if (value === target) opt.selected = true;
            selectEl.appendChild(opt);
        });
        if (target === '' && items.length === 1) {
            selectEl.value = String(items[0]);
        }
    }

    function roomsForBuilding(buildingCode) {
        const bc = String(buildingCode || '').trim();
        return uniqueSorted(addRooms.filter(r => String(r.building_code || '') === bc).map(r => String(r.room_code || '')))
            .map((roomCode) => ({ value: roomCode, label: displayRoomLabel(bc, roomCode) }));
    }

    function rangesForBuildingRoom(buildingCode, roomCode) {
        const bc = String(buildingCode || '').trim();
        const rc = String(roomCode || '').trim();
        return uniqueSorted(
            addRanges
                .filter(r => String(r.building_code || '') === bc && String(r.room_code || '') === rc)
                .map(r => String(r.range_code || ''))
        ).map((rangeCode) => ({ value: rangeCode, label: displayRangeLabel(bc, rc, rangeCode) }));
    }

    function shelvesForRange(rangeCode) {
        const rc = String(rangeCode || '').trim();
        return uniqueSorted(addShelves.filter(r => String(r.range_code || '') === rc).map(r => String(r.shelf_code || '')))
            .map((shelfCode) => ({ value: shelfCode, label: displayShelfLabel(rc, shelfCode) }));
    }

    function boxesForRangeShelf(rangeCode, shelfCode) {
        const rc = String(rangeCode || '').trim();
        const sc = String(shelfCode || '').trim();
        return uniqueSorted(
            addBoxes
                .filter(r => String(r.range_code || '') === rc && String(r.shelf_code || '') === sc)
                .map(r => String(r.container_id || ''))
        ).map((boxCode) => ({ value: boxCode, label: displayBoxLabel(rc, sc, boxCode) }));
    }

    function bindLocationCascade(cfg) {
        const buildingEl = document.getElementById(cfg.buildingId);
        const roomEl = document.getElementById(cfg.roomId);
        const rangeEl = document.getElementById(cfg.rangeId);
        const shelfEl = document.getElementById(cfg.shelfId);
        const boxSelectEl = document.getElementById(cfg.boxSelectId);
        const boxManualEl = document.getElementById(cfg.boxManualId);
        const boxHiddenEl = document.getElementById(cfg.boxHiddenId);
        const formEl = document.getElementById(cfg.formId);
        if (!buildingEl || !roomEl || !rangeEl || !shelfEl || !boxSelectEl || !boxManualEl || !boxHiddenEl || !formEl) return;

        function syncRooms(selectedRoom) {
            fillSelect(roomEl, roomsForBuilding(buildingEl.value), selectedRoom || '', 'Select room');
        }

        function syncRanges(selectedRange) {
            fillSelect(rangeEl, rangesForBuildingRoom(buildingEl.value, roomEl.value), selectedRange || '', 'Select range');
        }

        function syncShelves(selectedShelf) {
            fillSelect(shelfEl, shelvesForRange(rangeEl.value), selectedShelf || '', 'Select shelf');
        }

        function syncBoxes(selectedBox) {
            fillSelect(boxSelectEl, boxesForRangeShelf(rangeEl.value, shelfEl.value), selectedBox || '', 'Select box');
        }

        function syncHiddenBox() {
            const manual = String(boxManualEl.value || '').trim();
            boxHiddenEl.value = manual !== '' ? manual : String(boxSelectEl.value || '');
        }

        buildingEl.addEventListener('change', () => {
            syncRooms('');
            syncRanges('');
            syncShelves('');
            syncBoxes('');
            syncHiddenBox();
        });

        roomEl.addEventListener('change', () => {
            syncRanges('');
            syncShelves('');
            syncBoxes('');
            syncHiddenBox();
        });

        rangeEl.addEventListener('change', () => {
            syncShelves('');
            syncBoxes('');
            syncHiddenBox();
        });

        shelfEl.addEventListener('change', () => {
            syncBoxes('');
            syncHiddenBox();
        });

        boxSelectEl.addEventListener('change', syncHiddenBox);
        boxManualEl.addEventListener('input', syncHiddenBox);
        formEl.addEventListener('submit', syncHiddenBox);

        return {
            setValues: function(buildingCode, roomCode, rangeCode, shelfCode, boxCode) {
                buildingEl.value = String(buildingCode || '');
                syncRooms(String(roomCode || ''));
                syncRanges(String(rangeCode || ''));
                syncShelves(String(shelfCode || ''));
                syncBoxes(String(boxCode || ''));
                boxManualEl.value = '';
                syncHiddenBox();
            },
            clear: function() {
                buildingEl.value = '';
                syncRooms('');
                syncRanges('');
                syncShelves('');
                syncBoxes('');
                boxManualEl.value = '';
                syncHiddenBox();
            }
        };
    }

    function bindFindingAidLookup(cfg) {
        const inputEl = document.getElementById(cfg.inputId);
        const resultsEl = document.getElementById(cfg.resultsId);
        const hiddenIdEl = document.getElementById(cfg.hiddenId);
        const collectionEl = document.getElementById(cfg.collectionId);
        if (!inputEl || !resultsEl || !hiddenIdEl || !collectionEl) return null;

        let seq = 0;
        let timer = null;

        function escapeHtml(value) {
            return String(value || '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function clearResults() {
            resultsEl.innerHTML = '';
            resultsEl.classList.add('hidden');
        }

        function applyFindingAid(row) {
            hiddenIdEl.value = String(row.id || '');
            const label = (row.identifier ? `${row.identifier} — ` : '') + (row.title || '');
            inputEl.value = label.trim();
            if (String(collectionEl.value || '').trim() === '') {
                collectionEl.value = String(row.collection_hint || row.title || '');
            }
            clearResults();
        }

        function renderResults(rows) {
            if (!rows || rows.length === 0) {
                clearResults();
                return;
            }
            resultsEl.innerHTML = rows.map(row => {
                const label = (row.identifier ? `${row.identifier} — ` : '') + (row.title || '(untitled)');
                const creator = row.creator ? `<div class="text-xs opacity-70">${escapeHtml(row.creator)}</div>` : '';
                return `<button type="button" class="w-full text-left px-3 py-2 hover:bg-base-200 js-fa-result" data-row='${JSON.stringify(row).replace(/'/g, '&#39;')}'>
                    <div class="font-medium">${escapeHtml(label)}</div>
                    ${creator}
                </button>`;
            }).join('');
            resultsEl.classList.remove('hidden');

            resultsEl.querySelectorAll('.js-fa-result').forEach(btn => {
                btn.addEventListener('click', () => {
                    const row = JSON.parse(btn.dataset.row || '{}');
                    applyFindingAid(row);
                });
            });
        }

        async function search(q, token) {
            const url = `/admin/finding-aids/search?q=${encodeURIComponent(q)}`;
            const resp = await fetch(url, { credentials: 'same-origin' });
            if (!resp.ok) return;
            const payload = await resp.json();
            if (token !== seq) return;
            renderResults(Array.isArray(payload.results) ? payload.results : []);
        }

        inputEl.addEventListener('input', () => {
            hiddenIdEl.value = '';
            const q = String(inputEl.value || '').trim();
            if (timer) clearTimeout(timer);
            if (q.length < 2) {
                clearResults();
                return;
            }
            seq += 1;
            const token = seq;
            timer = setTimeout(() => {
                search(q, token).catch(() => clearResults());
            }, 180);
        });

        document.addEventListener('click', (e) => {
            if (!resultsEl.contains(e.target) && e.target !== inputEl) {
                clearResults();
            }
        });

        return {
            setPrefill: function(id, ref, title) {
                hiddenIdEl.value = String(id || '');
                const text = String(ref || title || '');
                if (text !== '') inputEl.value = text;
                if (String(collectionEl.value || '').trim() === '' && String(title || '').trim() !== '') {
                    collectionEl.value = String(title || '');
                }
            }
        };
    }

    const storageKey = 'athenaeum-archive-paging-slip-v3';
    const cartEl = document.getElementById('paging-slip-cart');
    const panelEl = document.getElementById('paging-slip-panel');
    const itemCountEl = document.getElementById('paging-slip-item-count');
    const badgeEl = document.getElementById('paging-slip-badge');
    const groupsEl = document.getElementById('paging-slip-groups');
    
    function loadSelection() {
        try {
            const raw = localStorage.getItem(storageKey);
            return raw ? new Map(JSON.parse(raw)) : new Map();
        } catch(e) { return new Map(); }
    }

    function saveSelection(m) {
        localStorage.setItem(storageKey, JSON.stringify(Array.from(m.entries())));
    }

    function renderSelection() {
        const sel = loadSelection();
        const items = Array.from(sel.values());
        itemCountEl.textContent = items.length;
        badgeEl.textContent = items.length;
        cartEl.classList.toggle('hidden', items.length === 0);

        // Group by Box
        const groups = {};
        items.forEach(it => {
            const gk = `${it.range_code}|${it.shelf_code}|${it.box_label}`;
            if (!groups[gk]) groups[gk] = { ...it, items: [] };
            groups[gk].items.push(it);
        });

        groupsEl.innerHTML = Object.values(groups).map(g => `
            <div class="p-3 space-y-1">
                <div class="text-[10px] uppercase font-black text-primary/60">${g.range_code} &rsaquo; ${g.shelf_code}</div>
                <div class="text-xs font-bold truncate">${g.box_label}</div>
                <ul class="space-y-1 pt-1">
                    ${g.items.map(it => `
                        <li class="flex items-start justify-between gap-2 text-[11px]">
                            <span class="truncate opacity-80" title="${String(it.item_title || '').replace(/"/g, '&quot;')}">${it.item_title || '(untitled)'}</span>
                            <button type="button" class="js-remove-slip-item text-error hover:underline font-bold flex-shrink-0" data-remove-id="${String(it.id).replace(/"/g, '&quot;')}" title="Remove from slip">&times;</button>
                        </li>
                    `).join('')}
                </ul>
            </div>
        `).join('');

        // Sync Checkboxes
        document.querySelectorAll('.js-pull-select').forEach(cb => {
            const p = JSON.parse(cb.dataset.selection);
            cb.checked = sel.has(p.id);
            cb.closest('.js-result-card')?.classList.toggle('is-selected', cb.checked);
        });
        document.querySelectorAll('.js-box-select').forEach(cb => {
            const p = JSON.parse(cb.dataset.boxSelection);
            cb.checked = sel.has(p.id);
        });
    }

    // Events
    document.addEventListener('change', e => {
        const cb = e.target.closest('.js-pull-select');
        if (!cb) return;
        const p = JSON.parse(cb.dataset.selection);
        const sel = loadSelection();
        if (cb.checked) sel.set(p.id, p);
        else sel.delete(p.id);
        saveSelection(sel);
        renderSelection();
    });

    document.addEventListener('change', e => {
        const cb = e.target.closest('.js-box-select');
        if (!cb) return;
        const p = JSON.parse(cb.dataset.boxSelection);
        const sel = loadSelection();
        if (cb.checked) sel.set(p.id, p);
        else sel.delete(p.id);
        saveSelection(sel);
        renderSelection();
    });

    document.getElementById('clear-paging-slip')?.addEventListener('click', () => {
        saveSelection(new Map());
        renderSelection();
    });

    groupsEl?.addEventListener('click', (e) => {
        const btn = e.target.closest('.js-remove-slip-item');
        if (!btn) return;
        const id = btn.dataset.removeId;
        const sel = loadSelection();
        sel.delete(id);
        saveSelection(sel);
        renderSelection();
    });

    document.getElementById('export-paging-slip-csv')?.addEventListener('click', () => {
        const sel = loadSelection();
        if (sel.size === 0) return;
        const items = Array.from(sel.values()).sort((a, b) =>
            String(a.range_code || '').localeCompare(String(b.range_code || '')) ||
            String(a.shelf_code || '').localeCompare(String(b.shelf_code || '')) ||
            String(a.box_label || '').localeCompare(String(b.box_label || ''))
        );
        const esc = (v) => '"' + String(v ?? '').replace(/"/g, '""') + '"';
        const rows = [['Range', 'Shelf', 'Container / Box', 'Reference Code', 'Item Title']];
        items.forEach(it => rows.push([it.range_code, it.shelf_code, it.box_label, it.reference_code, it.item_title]));
        const csv = rows.map(r => r.map(esc).join(',')).join('\r\n');
        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'archive-page-slip-' + new Date().toISOString().slice(0, 10) + '.csv';
        document.body.appendChild(a);
        a.click();
        a.remove();
        URL.revokeObjectURL(url);
    });

    document.getElementById('paging-slip-toggle')?.addEventListener('click', () => {
        const isCollapsed = panelEl.classList.toggle('hidden');
        document.querySelector('.js-toggle-chevron').style.transform = isCollapsed ? 'rotate(180deg)' : '';
    });

    // Modals
    const addCascade = bindLocationCascade({
        formId: 'add-record-form',
        buildingId: 'add-building-code',
        roomId: 'add-room-code',
        rangeId: 'add-range-code',
        shelfId: 'add-shelf-code',
        boxSelectId: 'add-container-select',
        boxManualId: 'add-container-manual',
        boxHiddenId: 'add-container-id-hidden',
    });

    const editCascade = bindLocationCascade({
        formId: 'edit-record-form',
        buildingId: 'edit-building-code',
        roomId: 'edit-room-code',
        rangeId: 'edit-range-code',
        shelfId: 'edit-shelf-code',
        boxSelectId: 'edit-container-select',
        boxManualId: 'edit-container-manual',
        boxHiddenId: 'edit-container-id-hidden',
    });

    const addFindingAidLookup = bindFindingAidLookup({
        inputId: 'add-finding-aid-ref',
        resultsId: 'add-finding-aid-results',
        hiddenId: 'add-finding-aid-id-hidden',
        collectionId: 'add-collection'
    });

    const editFindingAidLookup = bindFindingAidLookup({
        inputId: 'edit-finding-aid-ref',
        resultsId: 'edit-finding-aid-results',
        hiddenId: 'edit-finding-aid-id-hidden',
        collectionId: 'edit-collection'
    });

    const defaultBuildingCode = <?= json_encode(trim((string)($settings['default_building_code'] ?? '')), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const defaultRoomCode = <?= json_encode(trim((string)($settings['default_room_code'] ?? '')), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const printIncludeMissing = <?= (($settings['print_include_missing_report'] ?? '1') === '1') ? 'true' : 'false' ?>;
    const printFooterNote = <?= json_encode(trim((string)($settings['print_footer_note'] ?? '')), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const printSiteTitle = <?= json_encode(trim((string)($settings['site_title'] ?? 'Athenaeum')), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

    document.getElementById('open-add-record')?.addEventListener('click', () => {
        const defB = (defaultBuildingCode && addBuildings.find(b => b.building_code === defaultBuildingCode)?.building_code) || (addBuildings[0]?.building_code || '');
        const defR = (defaultRoomCode && addRooms.find(r => r.building_code === defB && r.room_code === defaultRoomCode)?.room_code) || (addRooms.find(r => r.building_code === defB)?.room_code || '');
        if (defB) {
            addCascade?.setValues(defB, defR, '', '', '');
        } else {
            addCascade?.clear();
        }
        const addFindingAidInput = document.getElementById('add-finding-aid-ref');
        const addFindingAidId = document.getElementById('add-finding-aid-id-hidden');
        if (addFindingAidInput) addFindingAidInput.value = '';
        if (addFindingAidId) addFindingAidId.value = '';
        document.getElementById('archive-add-modal').showModal();
    });
    document.getElementById('open-import-csv')?.addEventListener('click', () => document.getElementById('archive-import-modal').showModal());

    // Event delegation so live HTMX swaps keep collapse, edit, and delete working
    document.addEventListener('click', (e) => {
        const header = e.target.closest('.js-group-header');
        if (header) {
            const group = header.closest('.result-group');
            const items = group?.querySelector('.js-group-items');
            const chevron = header.querySelector('.js-group-chevron');
            if (items) {
                const isHidden = items.classList.toggle('hidden');
                if (chevron) chevron.style.transform = isHidden ? 'rotate(-90deg)' : '';
            }
            return;
        }

        const editBtn = e.target.closest('.js-edit-record');
        if (editBtn) {
            const p = JSON.parse(editBtn.dataset.record);
            const shelfRow = addShelves.find(s => String(s.range_code || '') === String(p.range_code || '') && String(s.shelf_code || '') === String(p.shelf_code || '')) || {};
            const form = document.getElementById('edit-record-form');
            form.action = `/admin/archive-map/update/${p.id}`;
            document.getElementById('edit-record-label').textContent = `#${p.id}`;
            document.getElementById('edit-reference-code').value = p.reference_code;
            document.getElementById('edit-item-title').value = p.item_title;
            editCascade?.setValues(shelfRow.building_code || '', shelfRow.room_code || '', p.range_code, p.shelf_code, p.container_id);
            document.getElementById('edit-collection').value = p.collection;
            const editFaInput = document.getElementById('edit-finding-aid-ref');
            const editFaId = document.getElementById('edit-finding-aid-id-hidden');
            if (editFaInput) editFaInput.value = '';
            if (editFaId) editFaId.value = '';
            document.getElementById('edit-description').value = p.description;
            const editRestr = document.getElementById('edit-restricted');
            if (editRestr) editRestr.checked = Number(p.restricted) === 1;
            document.getElementById('archive-edit-modal').showModal();
            return;
        }

        const delBtn = e.target.closest('.js-open-delete-modal');
        if (delBtn) {
            const id = delBtn.dataset.deleteId;
            const title = delBtn.dataset.deleteTitle;
            const ref = delBtn.dataset.deleteAccession;
            const form = document.getElementById('delete-record-form');
            form.action = `/admin/archive-map/delete/${id}`;
            document.getElementById('delete-record-title').textContent = title;
            document.getElementById('delete-record-accession').textContent = ref || 'No reference code';
            document.getElementById('delete-record-ack').checked = false;
            document.getElementById('confirm-delete-button').disabled = true;
            document.getElementById('archive-delete-modal').showModal();
        }
    });

    // Re-sync Paging Slip checkboxes after every live HTMX swap
    document.body.addEventListener('htmx:afterSwap', (e) => {
        if (e.target && e.target.id === 'archive-results-section') {
            renderSelection();
        }
    });

    document.getElementById('open-bulk-move')?.addEventListener('click', () => {
        const sel = loadSelection();
        const ids = Array.from(sel.keys()).map(k => parseInt(k, 10)).filter(n => n > 0);
        if (!ids.length) return;
        const container = document.getElementById('bulk-move-ids');
        container.innerHTML = '';
        ids.forEach(id => {
            const inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = 'ids[]';
            inp.value = String(id);
            container.appendChild(inp);
        });
        document.getElementById('bulk-move-count').textContent = String(ids.length);
        document.getElementById('archive-bulk-move-modal').showModal();
    });

    document.getElementById('delete-record-ack')?.addEventListener('change', e => {
        document.getElementById('confirm-delete-button').disabled = !e.target.checked;
    });

    if (openAddOnLoad) {
        addCascade?.setValues(addPrefill.building, addPrefill.room, addPrefill.range, addPrefill.shelf, addPrefill.box);
        const addManualBox = document.getElementById('add-container-manual');
        const addBoxSelect = document.getElementById('add-container-select');
        if (addPrefill.box && addManualBox && addBoxSelect && String(addBoxSelect.value) !== String(addPrefill.box)) {
            addManualBox.value = String(addPrefill.box);
            addManualBox.dispatchEvent(new Event('input'));
        }
        addFindingAidLookup?.setPrefill(addPrefill.findingAidId, addPrefill.findingAidRef, addPrefill.findingAidTitle);
        document.getElementById('archive-add-modal')?.showModal();
    }

    document.getElementById('print-paging-slip')?.addEventListener('click', () => {
        const sel = loadSelection();
        if (sel.size === 0) return;
        const items = Array.from(sel.values());
        const now = new Date().toLocaleString();

        // Group items by box
        const boxMap = {};
        items.forEach(it => {
            const key = `${it.range_code}||${it.shelf_code}||${it.box_label}`;
            if (!boxMap[key]) boxMap[key] = { range_code: it.range_code, shelf_code: it.shelf_code, box_label: it.box_label, items: [] };
            boxMap[key].items.push(it);
        });
        const groups = Object.values(boxMap);

        // Box summary rows
        const boxSummaryRows = groups.map(g => `
            <tr>
                <td>${g.range_code}</td>
                <td>${g.shelf_code}</td>
                <td><strong>${g.box_label}</strong></td>
                <td>${g.items.length}</td>
                <td style="width:60px;"></td>
            </tr>`).join('');

        // Itemized list grouped by box
        const itemizedSections = groups.map(g => `
            <div class="box-section">
                <div class="box-header">
                    <span class="box-location">${g.range_code} &rsaquo; ${g.shelf_code}</span>
                    <span class="box-label">${g.box_label}</span>
                    <span class="box-count">${g.items.length} item${g.items.length !== 1 ? 's' : ''}</span>
                </div>
                <table>
                    <thead><tr><th>#</th><th>Reference Code</th><th>Item Title</th><th>Retrieved &check;</th></tr></thead>
                    <tbody>
                        ${g.items.map((it, i) => `<tr>
                            <td style="width:30px">${i + 1}</td>
                            <td>${it.reference_code || '&mdash;'}</td>
                            <td>${it.item_title}</td>
                            <td style="width:60px;text-align:center;"></td>
                        </tr>`).join('')}
                    </tbody>
                </table>
            </div>`).join('');

        // Missing items report section (configurable in General Settings)
        const missingRows = Array.from({length: 5}, () =>
            `<tr><td style="height:48px"></td><td></td><td></td><td></td></tr>`).join('');
        const missingHtml = printIncludeMissing ? `
  <div class="missing-section">
    <hr>
    <h2>Missing Items Report</h2>
    <p style="font-family:sans-serif;font-size:11px;color:#666;margin-bottom:16px;">Complete this section if any requested items could not be located. Return with the paging slip.</p>
    <table>
      <thead><tr><th>Container / Box</th><th>Reference Code</th><th>Item Title</th><th>Notes</th></tr></thead>
      <tbody>${missingRows}</tbody>
    </table>
    <div class="staff-line">
      <div>Staff Name</div>
      <div>Signature</div>
      <div>Date Retrieved</div>
    </div>
  </div>` : `
  <div class="staff-line">
    <div>Staff Name</div>
    <div>Signature</div>
    <div>Date Retrieved</div>
  </div>`;
        const footerNoteHtml = printFooterNote
            ? `<p style="font-family:sans-serif;font-size:10.5px;color:#666;margin-top:20px;border-top:1px solid #ddd;padding-top:8px;">${printFooterNote.replace(/</g, '&lt;')}</p>`
            : '';

        const html = `<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Archive Paging Slip</title>
<style>
  * { box-sizing: border-box; }
  body { font-family: Georgia, serif; font-size: 12px; color: #1a1a1a; margin: 0; padding: 0; background: #fff; }
  .preview-bar { background: #2d2d2d; color: #fff; padding: 12px 24px; display: flex; align-items: center; justify-content: space-between; position: sticky; top: 0; z-index: 100; }
  .preview-bar h1 { font-size: 15px; margin: 0; font-family: sans-serif; }
  .preview-bar button { background: #c8743a; color: #fff; border: none; padding: 8px 20px; border-radius: 6px; font-size: 13px; cursor: pointer; font-family: sans-serif; }
  .preview-bar button:hover { background: #a85e2a; }
  .page { max-width: 800px; margin: 32px auto; padding: 40px; border: 1px solid #ccc; background: #fff; }
  h2 { font-size: 22px; margin: 0 0 4px 0; letter-spacing: 0.05em; }
  .slip-meta { color: #666; font-size: 11px; margin-bottom: 24px; font-family: sans-serif; }
  hr { border: none; border-top: 2px solid #222; margin: 20px 0; }
  hr.light { border-top: 1px solid #ccc; }
  h3 { font-size: 14px; text-transform: uppercase; letter-spacing: 0.1em; margin: 24px 0 8px 0; color: #555; font-family: sans-serif; }
  table { width: 100%; border-collapse: collapse; margin-bottom: 20px; font-size: 11.5px; }
  th { background: #f0ede6; text-align: left; padding: 6px 8px; border: 1px solid #ccc; font-family: sans-serif; font-size: 11px; text-transform: uppercase; letter-spacing: 0.05em; }
  td { padding: 6px 8px; border: 1px solid #ddd; vertical-align: top; }
  .missing-section td { padding: 12px 8px; vertical-align: top; }
  .box-section { margin-bottom: 28px; }
  .box-header { display: flex; align-items: baseline; gap: 12px; margin-bottom: 6px; padding-bottom: 4px; border-bottom: 1px solid #999; }
  .box-location { font-family: sans-serif; font-size: 10px; text-transform: uppercase; color: #888; letter-spacing: 0.08em; }
  .box-label { font-size: 14px; font-weight: bold; }
  .box-count { font-family: sans-serif; font-size: 10px; color: #888; margin-left: auto; }
  .missing-section { margin-top: 36px; page-break-before: always; }
  .missing-section h2 { font-size: 16px; }
  .staff-line { display: flex; gap: 40px; margin: 48px 0 20px 0; }
  .staff-line div { flex: 1; border-top: 1px solid #999; padding-top: 4px; font-family: sans-serif; font-size: 10px; color: #888; text-transform: uppercase; letter-spacing: 0.05em; }
  @media print {
    .preview-bar { display: none; }
    .page { border: none; margin: 0; padding: 20px; max-width: 100%; }
    .missing-section { page-break-before: always; }
  }
</style>
</head>
<body>
<div class="preview-bar">
  <h1>Archive Paging Slip Preview</h1>
  <button onclick="window.print()">&#128438; Print Slip</button>
</div>

<div class="page">
  <h2>Archive Paging Slip</h2>
  <div class="slip-meta">Generated: ${now} &nbsp;&bull;&nbsp; ${items.length} item${items.length !== 1 ? 's' : ''} across ${groups.length} container${groups.length !== 1 ? 's' : ''}</div>
  <hr>

  <h3>Containers to Pull</h3>
  <table>
    <thead>
      <tr><th>Range</th><th>Shelf</th><th>Container / Box</th><th>Items</th><th>Retrieved &check;</th></tr>
    </thead>
    <tbody>${boxSummaryRows}</tbody>
  </table>

  <hr class="light">
  <h3>Itemized Request List</h3>
  ${itemizedSections}
  ${footerNoteHtml}
  ${missingHtml}
</div>
</body>
</html>`;

        const win = window.open('', '_blank');
        win.document.write(html);
        win.document.close();
    });

    renderSelection();
})();
</script>
