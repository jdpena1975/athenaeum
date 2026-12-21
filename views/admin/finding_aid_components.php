<?php
$h = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$findingAid = is_array($finding_aid ?? null) ? $finding_aid : [];
$components = is_array($components ?? null) ? $components : [];
$componentMap = is_array($component_map ?? null) ? $component_map : [];
$componentBoxMap = is_array($component_box_map ?? null) ? $component_box_map : [];
$editComponent = is_array($edit_component ?? null) ? $edit_component : null;
$editComponentBoxes = is_array($edit_component_boxes ?? null) ? $edit_component_boxes : [];
$componentLevels = is_array($component_levels ?? null) ? $component_levels : ['series', 'subseries', 'file', 'item', 'container'];
$notice = is_array($notice ?? null) ? $notice : null;
$selected = static fn(string $value, string $selectedValue): string => $value === $selectedValue ? ' selected' : '';

$editing = $editComponent !== null;
$active = $editing ? $editComponent : [
    'id' => 0,
    'parent_component_id' => '',
    'component_level' => 'series',
    'component_code' => '',
    'title' => '',
    'date_expression' => '',
    'extent' => '',
    'scope_content' => '',
    'arrangement_note' => '',
    'archive_record_id' => '',
    'range_code' => '',
    'shelf_code' => '',
    'section_label' => '',
    'container_label' => '',
    'folder_label' => '',
    'sort_order' => '0',
];

$activeBoxes = $editing ? $editComponentBoxes : [];

function component_parent_path(array $component, array $componentMap): string {
    $parts = [];
    $current = $component;
    $guard = 0;
    while (!empty($current['parent_component_id']) && $guard++ < 20) {
        $parentId = (int)$current['parent_component_id'];
        if (!isset($componentMap[$parentId])) {
            break;
        }
        $parent = $componentMap[$parentId];
        $parts[] = (string)($parent['title'] ?? '');
        $current = $parent;
    }
    $parts = array_values(array_reverse(array_filter($parts, static fn($v) => $v !== '')));
    return implode(' > ', $parts);
}

function component_box_label(array $box): string {
    $shelf = trim((string)($box['shelf_code'] ?? ''));
    $boxCode = trim((string)($box['section_label'] ?? ''));

    $parts = [];
    if ($shelf !== '') {
        $parts[] = 'Shelf ' . $shelf;
    }
    if ($boxCode !== '') {
        $parts[] = 'Box ' . $boxCode;
    }

    return implode(' - ', $parts);
}
?>

<div class="flex flex-col md:flex-row gap-6">
    <aside class="w-full md:w-64">
        <?php include __DIR__ . '/../../includes/admin_menu.php'; ?>
    </aside>

    <div class="flex-1 space-y-6 min-w-0">
        <?php if ($notice): ?>
            <div class="alert <?= ($notice['type'] ?? '') === 'error' ? 'alert-error' : 'alert-success' ?> text-sm shadow">
                <span><?= $h($notice['message'] ?? '') ?></span>
            </div>
        <?php endif; ?>

        <div class="card bg-base-100 border border-base-200 shadow-xl">
            <div class="card-body">
                <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-3">
                    <div>
                        <h1 class="card-title text-2xl font-black">Finding Aid Components</h1>
                        <p class="text-sm opacity-70 mt-1">Manage hierarchical series/subseries/files and connect components to box and folder locations.</p>
                        <p class="text-sm mt-3"><span class="font-semibold">Finding Aid:</span> <?= $h($findingAid['title'] ?? '') ?> <?= !empty($findingAid['identifier']) ? ('(' . $h($findingAid['identifier']) . ')') : '' ?></p>
                    </div>
                    <div class="flex gap-2">
                        <a href="/admin/finding-aids" class="btn btn-ghost">Back to Finding Aids</a>
                    </div>
                </div>

                <div class="overflow-x-auto mt-5">
                    <table class="table table-zebra table-sm">
                        <thead>
                            <tr>
                                <th>Level</th>
                                <th>Code</th>
                                <th>Title</th>
                                <th>Parent Path</th>
                                <th>Boxes</th>
                                <th>Sort</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($components)): ?>
                                <tr>
                                    <td colspan="7" class="text-center text-sm opacity-60 py-8">No components yet. Add a series or file component below.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($components as $component): ?>
                                    <?php
                                        $componentBoxes = $componentBoxMap[(int)($component['id'] ?? 0)] ?? [];
                                        $boxCount = count($componentBoxes);
                                        $boxPreview = [];
                                        foreach (array_slice($componentBoxes, 0, 2) as $box) {
                                            $label = component_box_label($box);
                                            if ($label !== '') {
                                                $boxPreview[] = $label;
                                            }
                                        }
                                    ?>
                                    <tr>
                                        <td><span class="badge badge-outline"><?= $h($component['component_level'] ?? '') ?></span></td>
                                        <td><?= $h($component['component_code'] ?? '') ?></td>
                                        <td>
                                            <div class="font-semibold"><?= $h($component['title'] ?? '') ?></div>
                                            <?php if (!empty($component['date_expression'])): ?><div class="text-xs opacity-70"><?= $h($component['date_expression']) ?></div><?php endif; ?>
                                        </td>
                                        <td class="text-xs opacity-70"><?= $h(component_parent_path($component, $componentMap)) ?></td>
                                        <td class="text-xs">
                                            <div class="font-semibold"><?= $boxCount ?> box<?= $boxCount === 1 ? '' : 'es' ?></div>
                                            <?php foreach ($boxPreview as $preview): ?>
                                                <div class="opacity-70 truncate max-w-xs"><?= $h($preview) ?></div>
                                            <?php endforeach; ?>
                                        </td>
                                        <td><?= (int)($component['sort_order'] ?? 0) ?></td>
                                        <td>
                                            <div class="flex justify-end gap-2">
                                                <a href="/admin/finding-aids/components/<?= (int)($findingAid['id'] ?? 0) ?>?edit=<?= (int)($component['id'] ?? 0) ?>" class="btn btn-xs btn-outline">Edit</a>
                                                <form method="post" action="/admin/finding-aids/components/<?= (int)($findingAid['id'] ?? 0) ?>/delete/<?= (int)($component['id'] ?? 0) ?>" onsubmit="return confirm('Delete this component and any nested children?');">
                                                    <?= Auth::csrfField() ?>
                                                    <button type="submit" class="btn btn-xs btn-error btn-outline">Delete</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card bg-base-100 border border-base-200 shadow-xl">
            <div class="card-body">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="card-title text-xl font-black"><?= $editing ? 'Edit Component' : 'Add Component' ?></h2>
                        <p class="text-sm opacity-70">Use level + parent to build hierarchy, then assign optional box/folder mapping.</p>
                    </div>
                    <?php if ($editing): ?>
                        <a href="/admin/finding-aids/components/<?= (int)($findingAid['id'] ?? 0) ?>" class="btn btn-ghost btn-sm">Cancel</a>
                    <?php endif; ?>
                </div>

                <form method="post" action="<?= $editing
                    ? '/admin/finding-aids/components/' . (int)($findingAid['id'] ?? 0) . '/update/' . (int)($active['id'] ?? 0)
                    : '/admin/finding-aids/components/' . (int)($findingAid['id'] ?? 0) . '/create' ?>" class="space-y-4 mt-4">
                    <?= Auth::csrfField() ?>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3">
                        <label class="form-control">
                            <span class="label-text font-semibold">Level</span>
                            <select name="component_level" class="select select-bordered">
                                <?php foreach ($componentLevels as $level): ?>
                                    <option value="<?= $h($level) ?>"<?= $selected($level, (string)($active['component_level'] ?? 'series')) ?>><?= $h(ucfirst($level)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label class="form-control">
                            <span class="label-text font-semibold">Parent</span>
                            <select name="parent_component_id" class="select select-bordered">
                                <option value="0">(none)</option>
                                <?php foreach ($components as $component): ?>
                                    <?php if ($editing && (int)$component['id'] === (int)$active['id']) { continue; } ?>
                                    <option value="<?= (int)$component['id'] ?>"<?= ((int)($active['parent_component_id'] ?? 0) === (int)$component['id']) ? ' selected' : '' ?>>
                                        <?= $h((string)($component['component_level'] ?? '') . ': ' . (string)($component['title'] ?? '')) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label class="form-control">
                            <span class="label-text font-semibold">Component Code</span>
                            <input type="text" name="component_code" value="<?= $h($active['component_code'] ?? '') ?>" class="input input-bordered" placeholder="Series II" />
                        </label>
                        <label class="form-control">
                            <span class="label-text font-semibold">Sort Order</span>
                            <input type="number" min="0" name="sort_order" value="<?= $h((string)($active['sort_order'] ?? '0')) ?>" class="input input-bordered" />
                        </label>
                    </div>

                    <label class="form-control">
                        <span class="label-text font-semibold">Title</span>
                        <input type="text" name="title" value="<?= $h($active['title'] ?? '') ?>" class="input input-bordered" required />
                    </label>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <label class="form-control">
                            <span class="label-text font-semibold">Dates</span>
                            <input type="text" name="date_expression" value="<?= $h($active['date_expression'] ?? '') ?>" class="input input-bordered" placeholder="1980-1991" />
                        </label>
                        <label class="form-control">
                            <span class="label-text font-semibold">Extent</span>
                            <input type="text" name="extent" value="<?= $h($active['extent'] ?? '') ?>" class="input input-bordered" placeholder="2 boxes" />
                        </label>
                        <label class="form-control">
                            <span class="label-text font-semibold">Archive Record ID</span>
                            <input type="number" min="0" name="archive_record_id" value="<?= $h((string)($active['archive_record_id'] ?? '')) ?>" class="input input-bordered" placeholder="Optional map record id" />
                        </label>
                    </div>

                    <label class="form-control">
                        <span class="label-text font-semibold">Scope and Content</span>
                        <textarea name="scope_content" class="textarea textarea-bordered h-24" placeholder="Component summary"><?= $h($active['scope_content'] ?? '') ?></textarea>
                    </label>

                    <label class="form-control">
                        <span class="label-text font-semibold">Arrangement Note</span>
                        <textarea name="arrangement_note" class="textarea textarea-bordered h-20" placeholder="Arrangement details for this node"><?= $h($active['arrangement_note'] ?? '') ?></textarea>
                    </label>

                    <div class="divider">Container / Location Mapping</div>
                    <div class="grid grid-cols-1 gap-3">
                        <label class="form-control">
                            <span class="label-text font-semibold">Search Archive Map Boxes</span>
                            <div class="join">
                                <input type="text" id="archive-box-search-query" class="input input-bordered join-item w-full" placeholder="Type at least 2 characters (range, shelf, section, container, title, identifier)" />
                                <button type="button" id="archive-box-search-button" class="btn join-item">Search</button>
                            </div>
                            <span class="label-text-alt opacity-60">Use Add on results to assign one or more boxes to this component.</span>
                        </label>
                        <div id="archive-box-search-status" class="text-xs opacity-70"></div>
                        <div id="archive-box-search-results" class="space-y-2"></div>
                    </div>

                    <div class="divider">Assigned Boxes</div>
                    <div id="component-assigned-boxes" class="space-y-2"></div>

                    <input type="hidden" name="boxes_json" id="component-boxes-json" value="[]" />
                    <input type="hidden" name="archive_record_id" id="legacy-archive-record-id" value="<?= $h((string)($active['archive_record_id'] ?? '')) ?>" />
                    <input type="hidden" name="range_code" id="legacy-range-code" value="<?= $h((string)($active['range_code'] ?? '')) ?>" />
                    <input type="hidden" name="shelf_code" id="legacy-shelf-code" value="<?= $h((string)($active['shelf_code'] ?? '')) ?>" />
                    <input type="hidden" name="section_label" id="legacy-section-label" value="<?= $h((string)($active['section_label'] ?? '')) ?>" />
                    <input type="hidden" name="container_label" id="legacy-container-label" value="<?= $h((string)($active['container_label'] ?? '')) ?>" />
                    <input type="hidden" name="folder_label" id="legacy-folder-label" value="<?= $h((string)($active['folder_label'] ?? '')) ?>" />

                    <div class="card-actions justify-end">
                        <button type="submit" class="btn btn-primary"><?= $editing ? 'Save Component' : 'Add Component' ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
(() => {
    const searchInput = document.getElementById('archive-box-search-query');
    const searchButton = document.getElementById('archive-box-search-button');
    const searchStatus = document.getElementById('archive-box-search-status');
    const searchResults = document.getElementById('archive-box-search-results');
    const assignedBoxesContainer = document.getElementById('component-assigned-boxes');
    const boxesJsonInput = document.getElementById('component-boxes-json');

    const legacyArchiveRecordId = document.getElementById('legacy-archive-record-id');
    const legacyRangeCode = document.getElementById('legacy-range-code');
    const legacyShelfCode = document.getElementById('legacy-shelf-code');
    const legacySectionLabel = document.getElementById('legacy-section-label');
    const legacyContainerLabel = document.getElementById('legacy-container-label');
    const legacyFolderLabel = document.getElementById('legacy-folder-label');

    const initialBoxes = <?= json_encode(array_map(static function(array $row): array {
        return [
            'archive_record_id' => (int)($row['archive_record_id'] ?? 0),
            'range_code' => (string)($row['range_code'] ?? ''),
            'shelf_code' => (string)($row['shelf_code'] ?? ''),
            'section_label' => (string)($row['section_label'] ?? ''),
            'container_label' => (string)($row['container_label'] ?? ''),
            'folder_label' => (string)($row['folder_label'] ?? ''),
            'note' => (string)($row['note'] ?? ''),
            'sort_order' => (int)($row['sort_order'] ?? 0),
        ];
    }, $activeBoxes), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

    let selectedBoxes = Array.isArray(initialBoxes) ? initialBoxes : [];

    const boxKey = (box) => [
        String(box.archive_record_id || 0),
        String(box.range_code || ''),
        String(box.shelf_code || ''),
        String(box.section_label || ''),
        String(box.container_label || ''),
        String(box.folder_label || ''),
    ].join('|');

    const boxLabel = (box) => {
        const parts = [box.range_code, box.shelf_code, box.section_label, box.container_label, box.folder_label]
            .map((v) => String(v || '').trim())
            .filter((v) => v !== '');
        return parts.join(' > ');
    };

    const syncLegacyFromFirst = () => {
        const first = selectedBoxes.length ? selectedBoxes[0] : null;
        legacyArchiveRecordId.value = first ? String(first.archive_record_id || '') : '';
        legacyRangeCode.value = first ? String(first.range_code || '') : '';
        legacyShelfCode.value = first ? String(first.shelf_code || '') : '';
        legacySectionLabel.value = first ? String(first.section_label || '') : '';
        legacyContainerLabel.value = first ? String(first.container_label || '') : '';
        legacyFolderLabel.value = first ? String(first.folder_label || '') : '';
    };

    const renderAssignedBoxes = () => {
        if (!assignedBoxesContainer || !boxesJsonInput) {
            return;
        }

        selectedBoxes = selectedBoxes.map((box, index) => ({ ...box, sort_order: index }));
        boxesJsonInput.value = JSON.stringify(selectedBoxes);
        syncLegacyFromFirst();

        if (!selectedBoxes.length) {
            assignedBoxesContainer.innerHTML = '<div class="text-sm opacity-60 italic">No boxes assigned yet.</div>';
            return;
        }

        assignedBoxesContainer.innerHTML = selectedBoxes.map((box, index) => {
            const label = boxLabel(box);
            return '<div class="border border-base-200 rounded-lg p-3 bg-base-50">'
                + '<div class="flex items-center justify-between gap-3">'
                + '<div>'
                + '<div class="font-semibold text-sm">' + (label ? label.replace(/</g, '&lt;').replace(/>/g, '&gt;') : '(unlabeled)') + '</div>'
                + '<div class="text-xs opacity-70">Archive Record ID: ' + String(box.archive_record_id || '-') + '</div>'
                + '</div>'
                + '<button type="button" class="btn btn-xs btn-error btn-outline" data-remove-index="' + String(index) + '">Remove</button>'
                + '</div>'
                + '</div>';
        }).join('');

        assignedBoxesContainer.querySelectorAll('[data-remove-index]').forEach((button) => {
            button.addEventListener('click', () => {
                const index = Number(button.getAttribute('data-remove-index') || '-1');
                if (index >= 0) {
                    selectedBoxes.splice(index, 1);
                    renderAssignedBoxes();
                }
            });
        });
    };

    const renderSearchResults = (rows) => {
        if (!searchResults) {
            return;
        }
        if (!Array.isArray(rows) || rows.length === 0) {
            searchResults.innerHTML = '<div class="text-sm opacity-60 italic">No matching boxes found.</div>';
            return;
        }

        searchResults.innerHTML = rows.map((row, index) => {
            const safeLabel = String(row.label || '').replace(/</g, '&lt;').replace(/>/g, '&gt;');
            const safeTitle = String(row.sample_title || '').replace(/</g, '&lt;').replace(/>/g, '&gt;');
            const count = Number(row.item_count || 0);
            return '<div class="border border-base-200 rounded-lg p-3 flex items-start justify-between gap-3">'
                + '<div>'
                + '<div class="font-semibold text-sm">' + (safeLabel || '(unlabeled)') + '</div>'
                + '<div class="text-xs opacity-70">' + count + ' item' + (count === 1 ? '' : 's') + (safeTitle ? ' - e.g. ' + safeTitle : '') + '</div>'
                + '</div>'
                + '<button type="button" class="btn btn-xs btn-primary" data-add-index="' + String(index) + '">Add</button>'
                + '</div>';
        }).join('');

        searchResults.querySelectorAll('[data-add-index]').forEach((button) => {
            button.addEventListener('click', () => {
                const index = Number(button.getAttribute('data-add-index') || '-1');
                const row = rows[index];
                if (!row) {
                    return;
                }

                const candidate = {
                    archive_record_id: Number(row.archive_record_id || 0),
                    range_code: String(row.range_code || ''),
                    shelf_code: String(row.shelf_code || ''),
                    section_label: String(row.section_label || ''),
                    container_label: String(row.container_label || ''),
                    folder_label: String(row.folder_label || ''),
                    note: '',
                    sort_order: selectedBoxes.length,
                };

                const key = boxKey(candidate);
                const exists = selectedBoxes.some((existing) => boxKey(existing) === key);
                if (!exists) {
                    selectedBoxes.push(candidate);
                    renderAssignedBoxes();
                }
            });
        });
    };

    const runSearch = async () => {
        if (!searchInput || !searchStatus) {
            return;
        }

        const q = String(searchInput.value || '').trim();
        if (q.length < 2) {
            searchStatus.textContent = 'Type at least 2 characters to search.';
            if (searchResults) {
                searchResults.innerHTML = '';
            }
            return;
        }

        searchStatus.textContent = 'Searching archive-map boxes...';
        try {
            const response = await fetch('/admin/finding-aids/box-search?q=' + encodeURIComponent(q));
            if (!response.ok) {
                throw new Error('Search request failed with status ' + response.status);
            }
            const payload = await response.json();
            const rows = Array.isArray(payload.results) ? payload.results : [];
            searchStatus.textContent = rows.length + ' result' + (rows.length === 1 ? '' : 's') + ' found.';
            renderSearchResults(rows);
        } catch (error) {
            searchStatus.textContent = 'Search failed. Try again.';
            if (searchResults) {
                searchResults.innerHTML = '';
            }
        }
    };

    if (searchButton) {
        searchButton.addEventListener('click', runSearch);
    }
    if (searchInput) {
        searchInput.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
                runSearch();
            }
        });
    }

    renderAssignedBoxes();
})();
</script>
