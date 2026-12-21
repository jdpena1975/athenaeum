<?php
$h = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$findingAid = is_array($finding_aid ?? null) ? $finding_aid : [];
$linkedBoxes = is_array($linked_boxes ?? null) ? $linked_boxes : [];
$linkedComponent = is_array($linked_component ?? null) ? $linked_component : null;
$listQuery = (string)($list_query ?? '');

$backHref = '/admin/finding-aids' . ($listQuery !== '' ? ('?' . $listQuery) : '');

$findingAidId = (int)($findingAid['id'] ?? 0);
$statuses = ['draft', 'staged', 'ingested', 'published'];

$boxLabel = static function(array $box): string {
    $parts = [];
    
    // section_label contains the container_identifier
    if (trim((string)($box['section_label'] ?? '')) !== '') {
        $parts[] = trim((string)$box['section_label']);
    }
    
    // container_label contains the collection_name
    if (trim((string)($box['container_label'] ?? '')) !== '') {
        $parts[] = '[' . trim((string)$box['container_label']) . ']';
    }
    
    // Add shelf if available
    if (trim((string)($box['shelf_code'] ?? '')) !== '') {
        $parts[] = 'Shelf ' . trim((string)$box['shelf_code']);
    }
    
    // Add range if available  
    if (trim((string)($box['range_code'] ?? '')) !== '') {
        $parts[] = 'Range ' . trim((string)$box['range_code']);
    }

    return implode(' ', $parts) ?: 'Container';
};
?>

<div class="flex flex-col md:flex-row gap-6 p-6">
    <aside class="w-full md:w-64">
        <?php include __DIR__ . '/../../includes/admin_menu.php'; ?>
    </aside>

    <div class="flex-1 space-y-6 min-w-0">
        <div class="card bg-base-100 border border-base-200 shadow-xl">
            <div class="card-body">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-4">
                    <div>
                        <h1 class="card-title text-2xl font-black">Edit Finding Aid</h1>
                        <p class="text-sm opacity-70 mt-1">Update descriptive metadata and manage linked boxes.</p>
                    </div>
                    <div class="flex gap-2">
                        <a href="<?= $h($backHref) ?>" class="btn btn-ghost">Back to List</a>
                    </div>
                </div>

                <form method="post" action="/admin/finding-aids/update/<?= $findingAidId ?>" class="space-y-6">
                    <?= Auth::csrfField() ?>

                    <!-- Metadata Section -->
                    <fieldset class="border border-base-300 rounded-lg p-6">
                        <legend class="text-lg font-semibold px-2">Descriptive Metadata</legend>

                        <div class="space-y-4">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <label class="form-control">
                                    <span class="label-text font-semibold">Identifier</span>
                                    <input type="text" name="identifier" value="<?= $h($findingAid['identifier'] ?? '') ?>" class="input input-bordered" placeholder="UA 2024-001" />
                                </label>
                                <label class="form-control">
                                    <span class="label-text font-semibold">Status</span>
                                    <select name="ingest_status" class="select select-bordered">
                                        <?php foreach ($statuses as $statusKey): ?>
                                            <option value="<?= $h($statusKey) ?>"<?= ($findingAid['ingest_status'] ?? 'draft') === $statusKey ? ' selected' : '' ?>><?= $h(ucfirst($statusKey)) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </label>
                            </div>

                            <label class="form-control">
                                <span class="label-text font-semibold">Title *</span>
                                <input type="text" name="title" value="<?= $h($findingAid['title'] ?? '') ?>" class="input input-bordered" placeholder="Papers of Jane Doe" required />
                            </label>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <label class="form-control">
                                    <span class="label-text font-semibold">Creator</span>
                                    <input type="text" name="creator" value="<?= $h($findingAid['creator'] ?? '') ?>" class="input input-bordered" placeholder="Jane Doe" />
                                </label>
                                <label class="form-control">
                                    <span class="label-text font-semibold">Dates</span>
                                    <input type="text" name="date_expression" value="<?= $h($findingAid['date_expression'] ?? '') ?>" class="input input-bordered" placeholder="1968-1997, bulk 1975-1988" />
                                </label>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <label class="form-control">
                                    <span class="label-text font-semibold">Extent</span>
                                    <input type="text" name="extent" value="<?= $h($findingAid['extent'] ?? '') ?>" class="input input-bordered" placeholder="12 boxes, 3 oversize folders" />
                                </label>
                                <label class="form-control">
                                    <span class="label-text font-semibold">Repository</span>
                                    <input type="text" name="repository_name" value="<?= $h($findingAid['repository_name'] ?? '') ?>" class="input input-bordered" placeholder="Athenaeum Archives" />
                                </label>
                            </div>

                            <label class="form-control">
                                <span class="label-text font-semibold">Abstract</span>
                                <textarea name="abstract" class="textarea textarea-bordered h-24" placeholder="Short researcher-facing summary."><?= $h($findingAid['abstract'] ?? '') ?></textarea>
                            </label>

                            <label class="form-control">
                                <span class="label-text font-semibold">Biographical / Historical Note</span>
                                <textarea name="biographical_history" class="textarea textarea-bordered h-28" placeholder="Context for the creator or collection."><?= $h($findingAid['biographical_history'] ?? '') ?></textarea>
                            </label>

                            <label class="form-control">
                                <span class="label-text font-semibold">Scope and Content</span>
                                <textarea name="scope_content" class="textarea textarea-bordered h-28" placeholder="Narrative overview of the collection content."><?= $h($findingAid['scope_content'] ?? '') ?></textarea>
                            </label>

                            <label class="form-control">
                                <span class="label-text font-semibold">Arrangement</span>
                                <textarea name="arrangement" class="textarea textarea-bordered h-24" placeholder="Series and ordering notes."><?= $h($findingAid['arrangement'] ?? '') ?></textarea>
                            </label>

                            <div class="grid grid-cols-1 gap-4">
                                <label class="form-control">
                                    <span class="label-text font-semibold">Access Restrictions</span>
                                    <textarea name="access_restrictions" class="textarea textarea-bordered h-20" placeholder="Access notes."><?= $h($findingAid['access_restrictions'] ?? '') ?></textarea>
                                </label>
                                <label class="form-control">
                                    <span class="label-text font-semibold">Use Restrictions</span>
                                    <textarea name="use_restrictions" class="textarea textarea-bordered h-20" placeholder="Use/reproduction notes."><?= $h($findingAid['use_restrictions'] ?? '') ?></textarea>
                                </label>
                                <label class="form-control">
                                    <span class="label-text font-semibold">Preferred Citation</span>
                                    <textarea name="preferred_citation" class="textarea textarea-bordered h-20" placeholder="Preferred citation text."><?= $h($findingAid['preferred_citation'] ?? '') ?></textarea>
                                </label>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <label class="form-control">
                                    <span class="label-text font-semibold">Language Note</span>
                                    <input type="text" name="language_note" value="<?= $h($findingAid['language_note'] ?? '') ?>" class="input input-bordered" placeholder="Materials in English and Spanish" />
                                </label>
                                <label class="form-control">
                                    <span class="label-text font-semibold">Source Filename</span>
                                    <input type="text" name="source_filename" value="<?= $h($findingAid['source_filename'] ?? '') ?>" class="input input-bordered" placeholder="jane-doe-finding-aid.docx" />
                                </label>
                            </div>

                            <label class="form-control">
                                <span class="label-text font-semibold">Raw Finding Aid Text</span>
                                <textarea name="finding_aid_text" class="textarea textarea-bordered h-40" placeholder="Paste imported text or normalized source content here."><?= $h($findingAid['finding_aid_text'] ?? '') ?></textarea>
                            </label>
                        </div>
                    </fieldset>

                    <!-- Box Linking Section -->
                    <fieldset class="border border-base-300 rounded-lg p-6">
                        <legend class="text-lg font-semibold px-2">Linked Boxes</legend>
                        <p class="text-sm opacity-70 mb-4">Search for boxes and link them to this finding aid. Items within linked boxes will inherit this finding aid's association.</p>

                        <div class="space-y-4">
                            <!-- Search Section -->
                            <div class="grid grid-cols-1 gap-3 items-end">
                                <div>
                                    <label class="form-control">
                                        <span class="label-text font-semibold">Search for Boxes</span>
                                        <input 
                                            type="text" 
                                            id="box-search-input" 
                                            class="input input-bordered" 
                                            placeholder="Search by container name, collection, or shelf..."
                                        />
                                    </label>
                                    <div id="box-search-results" class="mt-2 hidden"></div>
                                </div>
                            </div>

                            <!-- Linked Boxes List -->
                            <div>
                                <h4 class="font-semibold text-sm mb-3">Currently Linked Boxes (<?= count($linkedBoxes) ?>)</h4>
                                <?php if (empty($linkedBoxes)): ?>
                                    <div class="alert alert-info text-sm">
                                        <span>No boxes linked yet. Use the search above to find and link boxes.</span>
                                    </div>
                                <?php else: ?>
                                    <div class="space-y-2">
                                        <?php foreach ($linkedBoxes as $index => $box): ?>
                                            <div class="flex items-center justify-between gap-2 p-3 bg-base-200 rounded">
                                                <span class="font-medium text-sm"><?= $h($boxLabel($box)) ?> <span class="text-xs opacity-60">(<?= (int)($box['item_count'] ?? 0) ?> items)</span></span>
                                                <button type="button" onclick="unlinkBox(<?= $findingAidId ?>, <?= $index ?>)" class="btn btn-xs btn-error btn-outline">Unlink</button>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </fieldset>

                    <!-- Action Buttons -->
                    <div class="flex justify-between gap-2 pt-4">
                        <a href="<?= $h($backHref) ?>" class="btn btn-ghost">Cancel</a>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
(() => {
    const findingAidId = <?= (int)$findingAidId ?>;
    const searchInput = document.getElementById('box-search-input');
    const resultsDiv = document.getElementById('box-search-results');

    // Search boxes as user types
    if (searchInput) {
        searchInput.addEventListener('input', debounce(async (e) => {
            const query = (e.target.value || '').trim();
            
            if (query.length < 1) {
                resultsDiv.classList.add('hidden');
                return;
            }

            try {
                const response = await fetch(`/admin/finding-aids/${findingAidId}/search-boxes?q=${encodeURIComponent(query)}`);
                const data = await response.json();
                
                if (!data.results || data.results.length === 0) {
                    resultsDiv.innerHTML = '<div class="text-sm opacity-60">No boxes found.</div>';
                    resultsDiv.classList.remove('hidden');
                    return;
                }

                let html = '<div class="bg-base-200 rounded p-2 space-y-1 max-h-64 overflow-y-auto">';
                data.results.forEach((box, idx) => {
                    // Build label from container info
                    const parts = [];
                    if (box.display_label) {
                        parts.push(box.display_label);
                    } else if (box.container_identifier) {
                        parts.push(box.container_identifier);
                    }
                    if (box.collection_name) {
                        parts.push(`[${box.collection_name}]`);
                    }
                    if (box.shelf_code) {
                        parts.push(`Shelf ${box.shelf_code}`);
                    }
                    const label = parts.join(' ') || 'Container';
                    const itemCount = box.item_count ? `(${box.item_count} items)` : '(new)';
                    
                    html += `<button 
                        type="button" 
                        class="w-full text-left px-3 py-2 rounded hover:bg-primary hover:text-primary-content text-sm"
                        onclick="linkBox(event, ${JSON.stringify(box)})"
                    ><span class="font-medium">${escapeHtml(label)}</span> <span class="text-xs opacity-70">${itemCount}</span></button>`;
                });
                html += '</div>';
                resultsDiv.innerHTML = html;
                resultsDiv.classList.remove('hidden');
            } catch (error) {
                resultsDiv.innerHTML = `<div class="text-sm text-error">Error searching: ${error.message}</div>`;
                resultsDiv.classList.remove('hidden');
            }
        }, 300));
    }

    // Link a box to the finding aid
    window.linkBox = async function(e, box) {
        e.preventDefault();
        const parts = [];
        if (box.display_label) {
            parts.push(box.display_label);
        } else if (box.container_identifier) {
            parts.push(box.container_identifier);
        }
        if (box.collection_name) parts.push(`[${box.collection_name}]`);
        const label = parts.join(' ') || 'Container';
        
        if (!confirm(`Link this box: ${label}?`)) return;

        try {
            const response = await fetch(`/admin/finding-aids/${findingAidId}/link-box`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': document.querySelector('[name="csrf_token"]')?.value || ''
                },
                body: JSON.stringify({ 
                    range_code: box.range_code || '',
                    shelf_code: box.shelf_code || '',
                    container_identifier: box.container_identifier || '',
                    collection_name: box.collection_name || ''
                })
            });

            const data = await response.json();
            if (data.success) {
                // Reload the page to show updated linked boxes
                window.location.reload();
            } else {
                alert('Error linking box: ' + (data.error || 'Unknown error'));
            }
        } catch (error) {
            alert('Error linking box: ' + error.message);
        }
    };

    // Unlink a box from the finding aid
    window.unlinkBox = async function(findingAidId, boxIndex) {
        if (!confirm('Unlink this box?')) return;

        try {
            const response = await fetch(`/admin/finding-aids/${findingAidId}/unlink-box/${boxIndex}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': document.querySelector('[name="csrf_token"]')?.value || ''
                }
            });

            const data = await response.json();
            if (data.success) {
                // Reload the page to show updated linked boxes
                window.location.reload();
            } else {
                alert('Error unlinking box: ' + (data.error || 'Unknown error'));
            }
        } catch (error) {
            alert('Error unlinking box: ' + error.message);
        }
    };

    // Debounce utility
    function debounce(func, delay) {
        let timeoutId;
        return function(...args) {
            clearTimeout(timeoutId);
            timeoutId = setTimeout(() => func.apply(this, args), delay);
        };
    }

    // Escape HTML for safe display
    function escapeHtml(text) {
        const map = {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'};
        return text.replace(/[&<>"']/g, m => map[m]);
    }
})();
</script>
