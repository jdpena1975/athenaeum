<?php
$h = static fn($v): string => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');

$tab = (string)($tab ?? 'buildings');
$validTabs = ['buildings', 'rooms', 'ranges', 'shelves', 'containers'];
if (!in_array($tab, $validTabs, true)) {
    $tab = 'buildings';
}

$buildings  = is_array($buildings  ?? null) ? $buildings  : [];
$ranges     = is_array($ranges     ?? null) ? $ranges     : [];
$rooms      = is_array($rooms      ?? null) ? $rooms      : [];
$shelves    = is_array($shelves    ?? null) ? $shelves    : [];
$containers = is_array($containers ?? null) ? $containers : [];
// Cascading filter dropdowns (narrowed by parent selection)
$filterRooms   = is_array($filter_rooms   ?? null) ? $filter_rooms   : [];
$filterRanges  = is_array($filter_ranges  ?? null) ? $filter_ranges  : [];
$filterShelves = is_array($filter_shelves ?? null) ? $filter_shelves : [];
// Full lists for add / inline-edit forms
$allRooms   = is_array($all_rooms   ?? null) ? $all_rooms   : [];
$allRanges  = is_array($all_ranges  ?? null) ? $all_ranges  : [];
$allShelves = is_array($all_shelves ?? null) ? $all_shelves : [];
$buildingFilter = (int)($building_filter ?? 0);
$rangeFilter    = (int)($range_filter    ?? 0);
$roomFilter     = (int)($room_filter     ?? 0);
$shelfFilter    = (int)($shelf_filter    ?? 0);
$page       = max(1, (int)($page       ?? 1));
$totalPages = max(1, (int)($total_pages ?? 1));
$total      = max(0, (int)($total      ?? 0));
$perPage    = max(1, (int)($per_page   ?? 20));
$notice = is_array($notice ?? null) ? $notice : null;
$error = (string)($error ?? '');
$csrfToken = (string)($_SESSION['csrf_token'] ?? '');

$buildingLabel = static fn(array $row): string => (string)($row['name'] ?? $row['code'] ?? '');
$roomLabel = static fn(array $row): string => (string)($row['name'] ?? $row['code'] ?? '');
$rangeLabel = static fn(array $row): string => (string)($row['name'] ?? $row['code'] ?? '');
$shelfLabel = static fn(array $row): string => (string)($row['name'] ?? $row['code'] ?? '');

$tabUrl = static fn(string $name): string => '/admin/archive-map/locations?tab=' . urlencode($name);
$tabClass = static fn(string $name) => $name === $tab ? 'tab tab-active' : 'tab';

// Build a pagination URL preserving active filters
$pagUrl = static function(int $p) use ($tab, $buildingFilter, $rangeFilter, $roomFilter, $shelfFilter): string {
    $params = ['tab' => $tab, 'page' => $p];
    if ($buildingFilter > 0) { $params['building_id'] = $buildingFilter; }
    if ($roomFilter     > 0) { $params['room_id']     = $roomFilter;     }
    if ($rangeFilter    > 0) { $params['range_id']    = $rangeFilter;    }
    if ($shelfFilter    > 0) { $params['shelf_id']    = $shelfFilter;    }
    return '/admin/archive-map/locations?' . http_build_query($params);
};

// Pagination controls component
$renderPagination = static function() use ($page, $totalPages, $total, $perPage, $pagUrl, $h): void {
    $from = $total > 0 ? ($page - 1) * $perPage + 1 : 0;
    $to   = min($page * $perPage, $total);
    echo '<div class="flex flex-wrap items-center justify-between gap-2 mt-4">';
    echo '<span class="text-sm opacity-70">Showing ' . $from . '–' . $to . ' of ' . $total . ' record' . ($total !== 1 ? 's' : '') . '</span>';
    if ($totalPages > 1) {
        echo '<div class="join">';
        if ($page > 1) {
            echo '<a class="join-item btn btn-sm" href="' . $h($pagUrl($page - 1)) . '">«</a>';
        } else {
            echo '<button class="join-item btn btn-sm btn-disabled" disabled>«</button>';
        }
        $start = max(1, min($page - 2, $totalPages - 4));
        $end   = min($totalPages, $start + 4);
        for ($p = $start; $p <= $end; $p++) {
            $cls = ($p === $page) ? ' btn-active' : '';
            echo '<a class="join-item btn btn-sm' . $cls . '" href="' . $h($pagUrl($p)) . '">' . $p . '</a>';
        }
        if ($page < $totalPages) {
            echo '<a class="join-item btn btn-sm" href="' . $h($pagUrl($page + 1)) . '">»</a>';
        } else {
            echo '<button class="join-item btn btn-sm btn-disabled" disabled>»</button>';
        }
        echo '</div>';
    }
    echo '</div>';
};
?>

<div class="flex flex-col md:flex-row gap-6">
    <aside class="w-full md:w-64">
        <?php include __DIR__ . '/../../includes/admin_menu.php'; ?>
    </aside>

    <div class="flex-1 space-y-6 min-w-0">
        <section class="card bg-base-100 border border-base-200 shadow-xl">
            <div class="card-body">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 class="card-title text-2xl font-bold">Location Hierarchy Manager</h1>
                        <p class="text-sm opacity-70">Manage normalized Building, Room, Range, Shelf, and Container lookup tables.</p>
                    </div>
                    <a href="/admin/archive-map" class="btn btn-ghost btn-sm rounded-full">Back to Archive Map</a>
                </div>

                <?php if ($error !== ''): ?>
                    <div class="alert alert-error mt-4"><span><?= $h($error) ?></span></div>
                <?php endif; ?>
                <?php if ($notice): ?>
                    <div class="alert <?= ($notice['type'] ?? '') === 'success' ? 'alert-success' : 'alert-info' ?> mt-4">
                        <span><?= $h((string)($notice['message'] ?? '')) ?></span>
                    </div>
                <?php endif; ?>

                <div role="tablist" class="tabs tabs-boxed mt-4">
                    <a role="tab" class="<?= $tabClass('buildings') ?>" href="<?= $h($tabUrl('buildings')) ?>">Buildings</a>
                    <a role="tab" class="<?= $tabClass('rooms') ?>" href="<?= $h($tabUrl('rooms')) ?>">Rooms</a>
                    <a role="tab" class="<?= $tabClass('ranges') ?>" href="<?= $h($tabUrl('ranges')) ?>">Ranges</a>
                    <a role="tab" class="<?= $tabClass('shelves') ?>" href="<?= $h($tabUrl('shelves')) ?>">Shelves</a>
                    <a role="tab" class="<?= $tabClass('containers') ?>" href="<?= $h($tabUrl('containers')) ?>">Containers</a>
                </div>
            </div>
        </section>

        <?php if ($tab === 'ranges'): ?>
            <section class="card bg-base-100 border border-base-200 shadow-xl">
                <div class="card-body">
                    <h2 class="card-title">Ranges</h2>
                    <form method="get" action="/admin/archive-map/locations" class="grid grid-cols-1 md:grid-cols-4 gap-2 items-end mb-4">
                        <input type="hidden" name="tab" value="ranges">
                        <div class="form-control">
                            <label class="label"><span class="label-text">Building</span></label>
                            <select class="select select-bordered" name="building_id" onchange="this.form.room_id.value=0;this.form.submit()">
                                <option value="0">All buildings</option>
                                <?php foreach ($buildings as $b): ?>
                                    <option value="<?= (int)$b['id'] ?>"<?= ((int)$b['id'] === $buildingFilter) ? ' selected' : '' ?>><?= $h($buildingLabel($b)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-control">
                            <label class="label"><span class="label-text">Room</span></label>
                            <select class="select select-bordered" name="room_id">
                                <option value="0">All rooms</option>
                                <?php foreach ($filterRooms as $r): ?>
                                    <option value="<?= (int)$r['id'] ?>"<?= ((int)$r['id'] === $roomFilter) ? ' selected' : '' ?>><?= $h($roomLabel($r)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button class="btn btn-outline">Apply Filter</button>
                    </form>
                    <form method="post" action="/admin/archive-map/locations/ranges/create" class="grid grid-cols-1 md:grid-cols-4 gap-2 items-end">
                        <input type="hidden" name="tab" value="ranges">
                        <div class="form-control"><label class="label"><span class="label-text">Room</span></label><select class="select select-bordered" name="room_id" required><?php foreach ($allRooms as $r): ?><option value="<?= (int)$r['id'] ?>"><?= $h($roomLabel($r)) ?></option><?php endforeach; ?></select></div>
                        <div class="form-control"><label class="label"><span class="label-text">Code</span></label><input class="input input-bordered" name="code" required></div>
                        <div class="form-control"><label class="label"><span class="label-text">Name</span></label><input class="input input-bordered" name="name" required></div>
                        <button class="btn btn-primary">Add Range</button>
                    </form>
                    <div class="overflow-x-auto mt-4">
                        <table class="table table-zebra w-full">
                            <thead><tr><th>ID</th><th>Room</th><th>Code</th><th>Name</th><th></th></tr></thead>
                            <tbody>
                                <?php foreach ($ranges as $row): ?>
                                    <tr>
                                        <td><?= (int)$row['id'] ?></td>
                                        <td><?= $h(($row['building_name'] ?? $row['building_code'] ?? '') . ' / ' . ($row['room_name'] ?? $row['room_code'] ?? '')) ?></td>
                                        <td><?= $h($row['code']) ?></td>
                                        <td><?= $h($row['name']) ?></td>
                                        <td class="flex gap-2">
                                            <button
                                                type="button"
                                                class="btn btn-xs btn-primary js-edit-range"
                                                data-id="<?= (int)$row['id'] ?>"
                                                data-building-id="<?= (int)($row['building_id'] ?? 0) ?>"
                                                data-room-id="<?= (int)($row['room_id'] ?? 0) ?>"
                                                data-code="<?= $h($row['code']) ?>"
                                                data-name="<?= $h($row['name']) ?>"
                                            >Edit</button>
                                            <form method="post" action="/admin/archive-map/locations/ranges/delete/<?= (int)$row['id'] ?>" onsubmit="return confirm('Delete this range?')">
                                                <input type="hidden" name="tab" value="ranges">
                                                <button class="btn btn-xs btn-error">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <dialog id="editRangeModal" class="modal">
                        <div class="modal-box">
                            <h3 class="font-bold text-lg mb-3">Edit Range</h3>
                            <form id="editRangeForm" method="post" action="">
                                <input type="hidden" name="tab" value="ranges">
                                <div class="form-control mb-2"><label class="label"><span class="label-text">Building</span></label><select id="editRangeBuilding" class="select select-bordered"></select></div>
                                <div class="form-control mb-2"><label class="label"><span class="label-text">Room</span></label><select id="editRangeRoom" class="select select-bordered" name="room_id" required></select></div>
                                <div class="form-control mb-2"><label class="label"><span class="label-text">Code</span></label><input id="editRangeCode" class="input input-bordered" name="code" required></div>
                                <div class="form-control mb-2"><label class="label"><span class="label-text">Name</span></label><input id="editRangeName" class="input input-bordered" name="name" required></div>
                                <div class="modal-action">
                                    <button type="submit" class="btn btn-primary">Save</button>
                                    <button type="button" class="btn" onclick="document.getElementById('editRangeModal').close()">Cancel</button>
                                </div>
                            </form>
                        </div>
                        <form method="dialog" class="modal-backdrop"><button>close</button></form>
                    </dialog>
                    <?php $renderPagination(); ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($tab === 'buildings'): ?>
            <section class="card bg-base-100 border border-base-200 shadow-xl">
                <div class="card-body">
                    <h2 class="card-title">Buildings</h2>
                    <form method="post" action="/admin/archive-map/locations/buildings/create" class="grid grid-cols-1 md:grid-cols-3 gap-2 items-end">
                        <input type="hidden" name="tab" value="buildings">
                        <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
                        <div class="form-control"><label class="label"><span class="label-text">Code</span></label><input class="input input-bordered" name="code" required></div>
                        <div class="form-control"><label class="label"><span class="label-text">Name</span></label><input class="input input-bordered" name="name" required></div>
                        <button class="btn btn-primary">Add Building</button>
                    </form>
                    <div class="overflow-x-auto mt-4">
                        <table class="table table-zebra w-full">
                            <thead><tr><th>ID</th><th>Code</th><th>Name</th><th></th></tr></thead>
                            <tbody>
                                <?php foreach ($buildings as $row): ?>
                                    <tr>
                                        <td><?= (int)$row['id'] ?></td>
                                        <td><?= $h($row['code']) ?></td>
                                        <td><?= $h($row['name']) ?></td>
                                        <td class="flex gap-2">
                                            <button
                                                type="button"
                                                class="btn btn-xs btn-primary js-edit-building"
                                                data-id="<?= (int)$row['id'] ?>"
                                                data-code="<?= $h($row['code']) ?>"
                                                data-name="<?= $h($row['name']) ?>"
                                            >Edit</button>
                                            <form method="post" action="/admin/archive-map/locations/buildings/delete/<?= (int)$row['id'] ?>" onsubmit="return confirm('Delete this building?')">
                                                <input type="hidden" name="tab" value="buildings">
                                                <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
                                                <button class="btn btn-xs btn-error">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <dialog id="editBuildingModal" class="modal">
                        <div class="modal-box">
                            <h3 class="font-bold text-lg mb-3">Edit Building</h3>
                            <form id="editBuildingForm" method="post" action="">
                                <input type="hidden" name="tab" value="buildings">
                                <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
                                <div class="form-control mb-2"><label class="label"><span class="label-text">Code</span></label><input id="editBuildingCode" class="input input-bordered" name="code" required></div>
                                <div class="form-control mb-2"><label class="label"><span class="label-text">Name</span></label><input id="editBuildingName" class="input input-bordered" name="name" required></div>
                                <div class="modal-action">
                                    <button type="submit" class="btn btn-primary">Save</button>
                                    <button type="button" class="btn" onclick="document.getElementById('editBuildingModal').close()">Cancel</button>
                                </div>
                            </form>
                        </div>
                        <form method="dialog" class="modal-backdrop"><button>close</button></form>
                    </dialog>
                    <?php $renderPagination(); ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($tab === 'rooms'): ?>
            <section class="card bg-base-100 border border-base-200 shadow-xl">
                <div class="card-body">
                    <h2 class="card-title">Rooms</h2>
                    <form method="get" action="/admin/archive-map/locations" class="grid grid-cols-1 md:grid-cols-4 gap-2 items-end mb-4">
                        <input type="hidden" name="tab" value="rooms">
                        <div class="form-control md:col-span-2"><label class="label"><span class="label-text">Filter by Building (primary)</span></label><select class="select select-bordered" name="building_id"><option value="0">All buildings</option><?php foreach ($buildings as $b): ?><option value="<?= (int)$b['id'] ?>"<?= ((int)$b['id'] === $buildingFilter) ? ' selected' : '' ?>><?= $h($buildingLabel($b)) ?></option><?php endforeach; ?></select></div>
                        <button class="btn btn-outline">Apply Filter</button>
                    </form>
                    <form method="post" action="/admin/archive-map/locations/rooms/create" class="grid grid-cols-1 md:grid-cols-4 gap-2 items-end">
                        <input type="hidden" name="tab" value="rooms">
                        <div class="form-control"><label class="label"><span class="label-text">Building</span></label><select class="select select-bordered" name="building_id" required><?php foreach ($buildings as $b): ?><option value="<?= (int)$b['id'] ?>"><?= $h($buildingLabel($b)) ?></option><?php endforeach; ?></select></div>
                        <div class="form-control"><label class="label"><span class="label-text">Code</span></label><input class="input input-bordered" name="code" required></div>
                        <div class="form-control"><label class="label"><span class="label-text">Name</span></label><input class="input input-bordered" name="name" required></div>
                        <button class="btn btn-primary">Add Room</button>
                    </form>
                    <div class="overflow-x-auto mt-4">
                        <table class="table table-zebra w-full">
                            <thead><tr><th>ID</th><th>Building</th><th>Code</th><th>Name</th><th></th></tr></thead>
                            <tbody>
                                <?php foreach ($rooms as $row): ?>
                                    <tr>
                                        <td><?= (int)$row['id'] ?></td>
                                        <td><?= $h((string)($row['building_name'] ?? $row['building_code'] ?? '')) ?></td>
                                        <td><?= $h($row['code']) ?></td>
                                        <td><?= $h($row['name']) ?></td>
                                        <td class="flex gap-2">
                                            <button
                                                type="button"
                                                class="btn btn-xs btn-primary js-edit-room"
                                                data-id="<?= (int)$row['id'] ?>"
                                                data-building-id="<?= (int)$row['building_id'] ?>"
                                                data-code="<?= $h($row['code']) ?>"
                                                data-name="<?= $h($row['name']) ?>"
                                            >Edit</button>
                                            <form method="post" action="/admin/archive-map/locations/rooms/delete/<?= (int)$row['id'] ?>" onsubmit="return confirm('Delete this room?')">
                                                <input type="hidden" name="tab" value="rooms">
                                                <button class="btn btn-xs btn-error">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <dialog id="editRoomModal" class="modal">
                        <div class="modal-box">
                            <h3 class="font-bold text-lg mb-3">Edit Room</h3>
                            <form id="editRoomForm" method="post" action="">
                                <input type="hidden" name="tab" value="rooms">
                                <div class="form-control mb-2"><label class="label"><span class="label-text">Building</span></label><select id="editRoomBuilding" class="select select-bordered" name="building_id" required><?php foreach ($buildings as $b): ?><option value="<?= (int)$b['id'] ?>"><?= $h($buildingLabel($b)) ?></option><?php endforeach; ?></select></div>
                                <div class="form-control mb-2"><label class="label"><span class="label-text">Code</span></label><input id="editRoomCode" class="input input-bordered" name="code" required></div>
                                <div class="form-control mb-2"><label class="label"><span class="label-text">Name</span></label><input id="editRoomName" class="input input-bordered" name="name" required></div>
                                <div class="modal-action">
                                    <button type="submit" class="btn btn-primary">Save</button>
                                    <button type="button" class="btn" onclick="document.getElementById('editRoomModal').close()">Cancel</button>
                                </div>
                            </form>
                        </div>
                        <form method="dialog" class="modal-backdrop"><button>close</button></form>
                    </dialog>
                    <?php $renderPagination(); ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($tab === 'shelves'): ?>
            <section class="card bg-base-100 border border-base-200 shadow-xl">
                <div class="card-body">
                    <h2 class="card-title">Shelves</h2>
                    <form method="get" action="/admin/archive-map/locations" class="grid grid-cols-1 md:grid-cols-5 gap-2 items-end mb-4">
                        <input type="hidden" name="tab" value="shelves">
                        <div class="form-control">
                            <label class="label"><span class="label-text">Building</span></label>
                            <select class="select select-bordered" name="building_id" onchange="this.form.room_id.value=0;this.form.range_id.value=0;this.form.submit()">
                                <option value="0">All buildings</option>
                                <?php foreach ($buildings as $b): ?>
                                    <option value="<?= (int)$b['id'] ?>"<?= ((int)$b['id'] === $buildingFilter) ? ' selected' : '' ?>><?= $h($buildingLabel($b)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-control">
                            <label class="label"><span class="label-text">Room</span></label>
                            <select class="select select-bordered" name="room_id" onchange="this.form.range_id.value=0;this.form.submit()">
                                <option value="0">All rooms</option>
                                <?php foreach ($filterRooms as $r): ?>
                                    <option value="<?= (int)$r['id'] ?>"<?= ((int)$r['id'] === $roomFilter) ? ' selected' : '' ?>><?= $h($roomLabel($r)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-control">
                            <label class="label"><span class="label-text">Range</span></label>
                            <select class="select select-bordered" name="range_id">
                                <option value="0">All ranges</option>
                                <?php foreach ($filterRanges as $r): ?>
                                    <option value="<?= (int)$r['id'] ?>"<?= ((int)$r['id'] === $rangeFilter) ? ' selected' : '' ?>><?= $h($rangeLabel($r)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button class="btn btn-outline">Apply Filter</button>
                    </form>
                    <form method="post" action="/admin/archive-map/locations/shelves/create" class="grid grid-cols-1 md:grid-cols-5 gap-2 items-end">
                        <input type="hidden" name="tab" value="shelves">
                        <div class="form-control"><label class="label"><span class="label-text">Range</span></label><select class="select select-bordered" name="range_id" required><?php foreach ($allRanges as $r): ?><option value="<?= (int)$r['id'] ?>"><?= $h($rangeLabel($r)) ?></option><?php endforeach; ?></select></div>
                        <div class="form-control"><label class="label"><span class="label-text">Code</span></label><input class="input input-bordered" name="code" required></div>
                        <div class="form-control"><label class="label"><span class="label-text">Name</span></label><input class="input input-bordered" name="name" required></div>
                        <div class="form-control"><label class="label"><span class="label-text">Legacy Shelf</span></label><input class="input input-bordered" name="legacy_shelf_code"></div>
                        <button class="btn btn-primary">Add Shelf</button>
                    </form>
                    <div class="overflow-x-auto mt-4">
                        <table class="table table-zebra w-full">
                            <thead><tr><th>ID</th><th>Range</th><th>Code</th><th>Name</th><th>Legacy Shelf</th><th></th></tr></thead>
                            <tbody>
                                <?php foreach ($shelves as $row): ?>
                                    <tr>
                                        <td><?= (int)$row['id'] ?></td>
                                        <td><?= $h(($row['building_name'] ?? $row['building_code'] ?? '') . ' / ' . ($row['room_name'] ?? $row['room_code'] ?? '') . ' / ' . ($row['range_name'] ?? $row['range_code'] ?? '')) ?></td>
                                        <td><?= $h($row['code']) ?></td>
                                        <td><?= $h($row['name']) ?></td>
                                        <td><?= $h($row['legacy_shelf_code'] ?? '') ?></td>
                                        <td class="flex gap-2">
                                            <button
                                                type="button"
                                                class="btn btn-xs btn-primary js-edit-shelf"
                                                data-id="<?= (int)$row['id'] ?>"
                                                data-building-id="<?= (int)($row['building_id'] ?? 0) ?>"
                                                data-room-id="<?= (int)($row['room_id'] ?? 0) ?>"
                                                data-range-id="<?= (int)($row['range_id'] ?? 0) ?>"
                                                data-code="<?= $h($row['code']) ?>"
                                                data-name="<?= $h($row['name']) ?>"
                                                data-legacy-shelf-code="<?= $h($row['legacy_shelf_code'] ?? '') ?>"
                                            >Edit</button>
                                            <form method="post" action="/admin/archive-map/locations/shelves/delete/<?= (int)$row['id'] ?>" onsubmit="return confirm('Delete this shelf?')">
                                                <input type="hidden" name="tab" value="shelves">
                                                <button class="btn btn-xs btn-error">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <dialog id="editShelfModal" class="modal">
                        <div class="modal-box">
                            <h3 class="font-bold text-lg mb-3">Edit Shelf</h3>
                            <form id="editShelfForm" method="post" action="">
                                <input type="hidden" name="tab" value="shelves">
                                <div class="form-control mb-2"><label class="label"><span class="label-text">Building</span></label><select id="editShelfBuilding" class="select select-bordered"></select></div>
                                <div class="form-control mb-2"><label class="label"><span class="label-text">Room</span></label><select id="editShelfRoom" class="select select-bordered"></select></div>
                                <div class="form-control mb-2"><label class="label"><span class="label-text">Range</span></label><select id="editShelfRange" class="select select-bordered" name="range_id" required></select></div>
                                <div class="form-control mb-2"><label class="label"><span class="label-text">Code</span></label><input id="editShelfCode" class="input input-bordered" name="code" required></div>
                                <div class="form-control mb-2"><label class="label"><span class="label-text">Name</span></label><input id="editShelfName" class="input input-bordered" name="name" required></div>
                                <div class="form-control mb-2"><label class="label"><span class="label-text">Legacy Shelf</span></label><input id="editShelfLegacy" class="input input-bordered" name="legacy_shelf_code"></div>
                                <div class="modal-action">
                                    <button type="submit" class="btn btn-primary">Save</button>
                                    <button type="button" class="btn" onclick="document.getElementById('editShelfModal').close()">Cancel</button>
                                </div>
                            </form>
                        </div>
                        <form method="dialog" class="modal-backdrop"><button>close</button></form>
                    </dialog>
                    <?php $renderPagination(); ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($tab === 'containers'): ?>
            <section class="card bg-base-100 border border-base-200 shadow-xl">
                <div class="card-body">
                    <h2 class="card-title">Containers</h2>
                    <form method="get" action="/admin/archive-map/locations" class="grid grid-cols-1 md:grid-cols-4 gap-2 items-end mb-4">
                        <input type="hidden" name="tab" value="containers">
                        <div class="form-control">
                            <label class="label"><span class="label-text">Building</span></label>
                            <select class="select select-bordered" name="building_id" onchange="this.form.room_id.value=0;this.form.range_id.value=0;this.form.shelf_id.value=0;this.form.submit()">
                                <option value="0">All buildings</option>
                                <?php foreach ($buildings as $b): ?>
                                    <option value="<?= (int)$b['id'] ?>"<?= ((int)$b['id'] === $buildingFilter) ? ' selected' : '' ?>><?= $h($buildingLabel($b)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-control">
                            <label class="label"><span class="label-text">Room</span></label>
                            <select class="select select-bordered" name="room_id" onchange="this.form.range_id.value=0;this.form.shelf_id.value=0;this.form.submit()">
                                <option value="0">All rooms</option>
                                <?php foreach ($filterRooms as $r): ?>
                                    <option value="<?= (int)$r['id'] ?>"<?= ((int)$r['id'] === $roomFilter) ? ' selected' : '' ?>><?= $h($roomLabel($r)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-control">
                            <label class="label"><span class="label-text">Range</span></label>
                            <select class="select select-bordered" name="range_id" onchange="this.form.shelf_id.value=0;this.form.submit()">
                                <option value="0">All ranges</option>
                                <?php foreach ($filterRanges as $r): ?>
                                    <option value="<?= (int)$r['id'] ?>"<?= ((int)$r['id'] === $rangeFilter) ? ' selected' : '' ?>><?= $h($rangeLabel($r)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-control">
                            <label class="label"><span class="label-text">Shelf</span></label>
                            <select class="select select-bordered" name="shelf_id">
                                <option value="0">All shelves</option>
                                <?php foreach ($filterShelves as $s): ?>
                                    <option value="<?= (int)$s['id'] ?>"<?= ((int)$s['id'] === $shelfFilter) ? ' selected' : '' ?>><?= $h($shelfLabel($s)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button class="btn btn-outline md:col-span-1 self-end">Apply Filter</button>
                    </form>
                    <form method="post" action="/admin/archive-map/locations/containers/create" class="grid grid-cols-1 md:grid-cols-5 gap-2 items-end">
                        <input type="hidden" name="tab" value="containers">
                        <div class="form-control"><label class="label"><span class="label-text">Shelf</span></label><select class="select select-bordered" name="shelf_id" required><?php foreach ($allShelves as $s): ?><option value="<?= (int)$s['id'] ?>"><?= $h($shelfLabel($s)) ?></option><?php endforeach; ?></select></div>
                        <div class="form-control"><label class="label"><span class="label-text">Identifier</span></label><input class="input input-bordered" name="container_identifier" required></div>
                        <div class="form-control"><label class="label"><span class="label-text">Collection</span></label><input class="input input-bordered" name="collection_name"></div>
                        <div class="form-control"><label class="label"><span class="label-text">Display Label</span></label><input class="input input-bordered" name="display_label" required></div>
                        <button class="btn btn-primary">Add Container</button>
                    </form>
                    <div class="overflow-x-auto mt-4">
                        <table class="table table-zebra w-full">
                            <thead><tr><th>ID</th><th>Shelf</th><th>Identifier</th><th>Collection</th><th>Display Label</th><th></th></tr></thead>
                            <tbody>
                                <?php foreach ($containers as $row): ?>
                                    <tr>
                                        <td><?= (int)$row['id'] ?></td>
                                        <td><?= $h(($row['building_name'] ?? $row['building_code'] ?? '') . ' / ' . ($row['room_name'] ?? $row['room_code'] ?? '') . ' / ' . ($row['range_name'] ?? $row['range_code'] ?? '') . ' / ' . ($row['shelf_name'] ?? $row['shelf_code'] ?? '')) ?></td>
                                        <td><?= $h($row['container_identifier']) ?></td>
                                        <td><?= $h($row['collection_name'] ?? '') ?></td>
                                        <td><?= $h($row['display_label']) ?></td>
                                        <td class="flex gap-2">
                                            <a
                                                class="btn btn-xs btn-outline"
                                                href="<?= $h('/admin/archive-map?' . http_build_query([
                                                    'open_add' => 1,
                                                    'add_building' => (string)($row['building_code'] ?? ''),
                                                    'add_room' => (string)($row['room_code'] ?? ''),
                                                    'add_range' => (string)($row['range_code'] ?? ''),
                                                    'add_shelf' => (string)($row['shelf_code'] ?? ''),
                                                    'add_box' => (string)($row['container_identifier'] ?? ''),
                                                ])) ?>"
                                            >Add Record</a>
                                            <button
                                                type="button"
                                                class="btn btn-xs btn-primary js-edit-container"
                                                data-id="<?= (int)$row['id'] ?>"
                                                data-shelf-id="<?= (int)$row['shelf_id'] ?>"
                                                data-container-identifier="<?= $h($row['container_identifier']) ?>"
                                                data-collection-name="<?= $h($row['collection_name'] ?? '') ?>"
                                                data-display-label="<?= $h($row['display_label']) ?>"
                                            >Edit</button>
                                            <form method="post" action="/admin/archive-map/locations/containers/delete/<?= (int)$row['id'] ?>" onsubmit="return confirm('Delete this container?')">
                                                <input type="hidden" name="tab" value="containers">
                                                <button class="btn btn-xs btn-error">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <dialog id="editContainerModal" class="modal">
                        <div class="modal-box">
                            <h3 class="font-bold text-lg mb-3">Edit Container</h3>
                            <form id="editContainerForm" method="post" action="">
                                <input type="hidden" name="tab" value="containers">
                                <div class="form-control mb-2"><label class="label"><span class="label-text">Building</span></label><select id="editContainerBuilding" class="select select-bordered"></select></div>
                                <div class="form-control mb-2"><label class="label"><span class="label-text">Room</span></label><select id="editContainerRoom" class="select select-bordered"></select></div>
                                <div class="form-control mb-2"><label class="label"><span class="label-text">Range</span></label><select id="editContainerRange" class="select select-bordered"></select></div>
                                <div class="form-control mb-2"><label class="label"><span class="label-text">Shelf</span></label><select id="editContainerShelf" class="select select-bordered" name="shelf_id" required></select></div>
                                <div class="form-control mb-2"><label class="label"><span class="label-text">Identifier</span></label><input id="editContainerIdentifier" class="input input-bordered" name="container_identifier" required></div>
                                <div class="form-control mb-2"><label class="label"><span class="label-text">Collection</span></label><input id="editContainerCollection" class="input input-bordered" name="collection_name"></div>
                                <div class="form-control mb-2"><label class="label"><span class="label-text">Display Label</span></label><input id="editContainerLabel" class="input input-bordered" name="display_label" required></div>
                                <div class="modal-action">
                                    <button type="submit" class="btn btn-primary">Save</button>
                                    <button type="button" class="btn" onclick="document.getElementById('editContainerModal').close()">Cancel</button>
                                </div>
                            </form>
                        </div>
                        <form method="dialog" class="modal-backdrop"><button>close</button></form>
                    </dialog>
                    <?php $renderPagination(); ?>
                </div>
            </section>
        <?php endif; ?>
    </div>
</div>

<script>
(function () {
    var csrfToken = <?= json_encode($csrfToken, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?> || '';
    if (csrfToken) {
        document.querySelectorAll('form[method="post"]').forEach(function (form) {
            if (form.querySelector('input[name="csrf_token"]')) {
                return;
            }
            var input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'csrf_token';
            input.value = csrfToken;
            form.appendChild(input);
        });
    }

    var buildings = <?= json_encode(array_values($buildings), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?> || [];
    var rooms = <?= json_encode(array_values($allRooms), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?> || [];
    var ranges = <?= json_encode(array_values($allRanges), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?> || [];
    var shelves = <?= json_encode(array_values($allShelves), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?> || [];

    function toInt(value) {
        var n = parseInt(value, 10);
        return Number.isFinite(n) ? n : 0;
    }

    function fillSelect(select, items, selectedValue, labelFn) {
        if (!select) { return; }
        var selected = toInt(selectedValue);
        select.innerHTML = '';
        items.forEach(function (item) {
            var opt = document.createElement('option');
            opt.value = String(item.id);
            opt.textContent = labelFn(item);
            if (toInt(item.id) === selected) {
                opt.selected = true;
            }
            select.appendChild(opt);
        });
        if (select.options.length > 0 && select.selectedIndex < 0) {
            select.selectedIndex = 0;
        }
    }

    function roomsForBuilding(buildingId) {
        return rooms.filter(function (r) {
            return buildingId <= 0 || toInt(r.building_id) === buildingId;
        });
    }

    function rangesForHierarchy(buildingId, roomId) {
        return ranges.filter(function (r) {
            if (roomId > 0) {
                return toInt(r.room_id) === roomId;
            }
            if (buildingId > 0) {
                return toInt(r.building_id) === buildingId;
            }
            return true;
        });
    }

    function shelvesForHierarchy(buildingId, roomId, rangeId) {
        return shelves.filter(function (s) {
            if (rangeId > 0) {
                return toInt(s.range_id) === rangeId;
            }
            if (roomId > 0) {
                return toInt(s.room_id) === roomId;
            }
            if (buildingId > 0) {
                return toInt(s.building_id) === buildingId;
            }
            return true;
        });
    }

    function fillBuildings(select, selected) {
        fillSelect(select, buildings, selected, function (b) {
            return (b.name || b.code || '');
        });
    }

    function fillRooms(select, buildingId, selected) {
        fillSelect(select, roomsForBuilding(buildingId), selected, function (r) {
            return (r.name || r.code || '');
        });
    }

    function fillRanges(select, buildingId, roomId, selected) {
        fillSelect(select, rangesForHierarchy(buildingId, roomId), selected, function (r) {
            return (r.name || r.code || '');
        });
    }

    function fillShelves(select, buildingId, roomId, rangeId, selected) {
        fillSelect(select, shelvesForHierarchy(buildingId, roomId, rangeId), selected, function (s) {
            return (s.name || s.code || '');
        });
    }

    document.querySelectorAll('.js-edit-building').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var id = toInt(btn.dataset.id);
            var modal = document.getElementById('editBuildingModal');
            var form = document.getElementById('editBuildingForm');
            if (!modal || !form) { return; }
            form.action = '/admin/archive-map/locations/buildings/update/' + id;
            document.getElementById('editBuildingCode').value = btn.dataset.code || '';
            document.getElementById('editBuildingName').value = btn.dataset.name || '';
            modal.showModal();
        });
    });

    document.querySelectorAll('.js-edit-room').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var id = toInt(btn.dataset.id);
            var modal = document.getElementById('editRoomModal');
            var form = document.getElementById('editRoomForm');
            if (!modal || !form) { return; }
            form.action = '/admin/archive-map/locations/rooms/update/' + id;
            document.getElementById('editRoomBuilding').value = String(toInt(btn.dataset.buildingId));
            document.getElementById('editRoomCode').value = btn.dataset.code || '';
            document.getElementById('editRoomName').value = btn.dataset.name || '';
            modal.showModal();
        });
    });

    (function () {
        var modal = document.getElementById('editRangeModal');
        var form = document.getElementById('editRangeForm');
        var buildingSel = document.getElementById('editRangeBuilding');
        var roomSel = document.getElementById('editRangeRoom');
        if (!modal || !form || !buildingSel || !roomSel) { return; }

        function syncRangeRooms(selectedRoom) {
            fillRooms(roomSel, toInt(buildingSel.value), selectedRoom);
        }

        buildingSel.addEventListener('change', function () {
            syncRangeRooms(0);
        });

        document.querySelectorAll('.js-edit-range').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var id = toInt(btn.dataset.id);
                var buildingId = toInt(btn.dataset.buildingId);
                var roomId = toInt(btn.dataset.roomId);
                form.action = '/admin/archive-map/locations/ranges/update/' + id;
                fillBuildings(buildingSel, buildingId);
                syncRangeRooms(roomId);
                document.getElementById('editRangeCode').value = btn.dataset.code || '';
                document.getElementById('editRangeName').value = btn.dataset.name || '';
                modal.showModal();
            });
        });
    })();

    (function () {
        var modal = document.getElementById('editShelfModal');
        var form = document.getElementById('editShelfForm');
        var buildingSel = document.getElementById('editShelfBuilding');
        var roomSel = document.getElementById('editShelfRoom');
        var rangeSel = document.getElementById('editShelfRange');
        if (!modal || !form || !buildingSel || !roomSel || !rangeSel) { return; }

        function syncShelfRooms(selectedRoom) {
            fillRooms(roomSel, toInt(buildingSel.value), selectedRoom);
        }

        function syncShelfRanges(selectedRange) {
            fillRanges(rangeSel, toInt(buildingSel.value), toInt(roomSel.value), selectedRange);
        }

        buildingSel.addEventListener('change', function () {
            syncShelfRooms(0);
            syncShelfRanges(0);
        });

        roomSel.addEventListener('change', function () {
            syncShelfRanges(0);
        });

        document.querySelectorAll('.js-edit-shelf').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var id = toInt(btn.dataset.id);
                var buildingId = toInt(btn.dataset.buildingId);
                var roomId = toInt(btn.dataset.roomId);
                var rangeId = toInt(btn.dataset.rangeId);
                form.action = '/admin/archive-map/locations/shelves/update/' + id;
                fillBuildings(buildingSel, buildingId);
                syncShelfRooms(roomId);
                syncShelfRanges(rangeId);
                document.getElementById('editShelfCode').value = btn.dataset.code || '';
                document.getElementById('editShelfName').value = btn.dataset.name || '';
                document.getElementById('editShelfLegacy').value = btn.dataset.legacyShelfCode || '';
                modal.showModal();
            });
        });
    })();

    (function () {
        var modal = document.getElementById('editContainerModal');
        var form = document.getElementById('editContainerForm');
        var buildingSel = document.getElementById('editContainerBuilding');
        var roomSel = document.getElementById('editContainerRoom');
        var rangeSel = document.getElementById('editContainerRange');
        var shelfSel = document.getElementById('editContainerShelf');
        if (!modal || !form || !buildingSel || !roomSel || !rangeSel || !shelfSel) { return; }

        function syncContainerRooms(selectedRoom) {
            fillRooms(roomSel, toInt(buildingSel.value), selectedRoom);
        }

        function syncContainerRanges(selectedRange) {
            fillRanges(rangeSel, toInt(buildingSel.value), toInt(roomSel.value), selectedRange);
        }

        function syncContainerShelves(selectedShelf) {
            fillShelves(shelfSel, toInt(buildingSel.value), toInt(roomSel.value), toInt(rangeSel.value), selectedShelf);
        }

        buildingSel.addEventListener('change', function () {
            syncContainerRooms(0);
            syncContainerRanges(0);
            syncContainerShelves(0);
        });

        roomSel.addEventListener('change', function () {
            syncContainerRanges(0);
            syncContainerShelves(0);
        });

        rangeSel.addEventListener('change', function () {
            syncContainerShelves(0);
        });

        document.querySelectorAll('.js-edit-container').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var id = toInt(btn.dataset.id);
                var shelfId = toInt(btn.dataset.shelfId);
                var shelf = shelves.find(function (s) { return toInt(s.id) === shelfId; }) || {};
                var buildingId = toInt(shelf.building_id);
                var roomId = toInt(shelf.room_id);
                var rangeId = toInt(shelf.range_id);

                form.action = '/admin/archive-map/locations/containers/update/' + id;
                fillBuildings(buildingSel, buildingId);
                syncContainerRooms(roomId);
                syncContainerRanges(rangeId);
                syncContainerShelves(shelfId);
                document.getElementById('editContainerIdentifier').value = btn.dataset.containerIdentifier || '';
                document.getElementById('editContainerCollection').value = btn.dataset.collectionName || '';
                document.getElementById('editContainerLabel').value = btn.dataset.displayLabel || '';
                modal.showModal();
            });
        });
    })();
})();
</script>
