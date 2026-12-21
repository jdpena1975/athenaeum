<?php
$h = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$findingAids = is_array($finding_aids ?? null) ? $finding_aids : [];
$statuses = is_array($finding_aid_statuses ?? null) ? $finding_aid_statuses : ['draft', 'staged', 'ingested', 'published'];
$counts = is_array($finding_aid_counts ?? null) ? $finding_aid_counts : [];
$query = (string)($query ?? '');
$status = (string)($status ?? '');
$notice = is_array($notice ?? null) ? $notice : null;
$selected = static fn(string $value, string $selectedValue): string => $value === $selectedValue ? ' selected' : '';
$filterQuery = http_build_query(array_filter([
    'q' => $query,
    'status' => $status,
], static fn($value) => $value !== ''));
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
                    <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4">
                        <div>
                            <h1 class="card-title text-2xl font-black">Finding Aid Manager</h1>
                            <p class="text-sm opacity-70 mt-1">Create and curate separate finding aid records before building ingest workflows for uploaded documents.</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" id="open-finding-aid-add-modal" class="btn btn-primary">New Finding Aid</button>
                        </div>
                        <div class="stats stats-vertical lg:stats-horizontal shadow border border-base-200 bg-base-50">
                            <?php foreach ($statuses as $statusKey): ?>
                                <div class="stat px-4 py-3">
                                    <div class="stat-title uppercase text-[10px] tracking-widest"><?= $h($statusKey) ?></div>
                                    <div class="stat-value text-lg"><?= (int)($counts[$statusKey] ?? 0) ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <form method="get" action="/admin/finding-aids" class="grid grid-cols-1 md:grid-cols-12 gap-3 mt-6 items-end">
                        <label class="form-control md:col-span-7">
                            <span class="label-text font-semibold">Search</span>
                            <input type="text" name="q" value="<?= $h($query) ?>" class="input input-bordered" placeholder="Title, identifier, creator, summary" />
                        </label>
                        <label class="form-control md:col-span-3">
                            <span class="label-text font-semibold">Status</span>
                            <select name="status" class="select select-bordered">
                                <option value="">All statuses</option>
                                <?php foreach ($statuses as $statusKey): ?>
                                    <option value="<?= $h($statusKey) ?>"<?= $selected($statusKey, $status) ?>><?= $h(ucfirst($statusKey)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <div class="md:col-span-2 flex gap-2">
                            <button type="submit" class="btn btn-primary flex-1">Filter</button>
                            <a href="/admin/finding-aids" class="btn btn-ghost">Reset</a>
                        </div>
                    </form>

                    <div class="overflow-x-auto mt-6">
                        <table class="table table-zebra table-sm">
                            <thead>
                                <tr>
                                    <th>Title</th>
                                    <th>Identifier</th>
                                    <th>Creator</th>
                                    <th>Status</th>
                                    <th>Updated</th>
                                    <th class="text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($findingAids)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center text-sm opacity-60 py-8">No finding aids yet. Create the first descriptive document record here.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($findingAids as $findingAid): ?>
                                        <tr>
                                            <td>
                                                <a class="font-semibold link link-hover" href="/admin/finding-aids/view/<?= (int)($findingAid['id'] ?? 0) ?><?= $filterQuery !== '' ? ('?' . $filterQuery) : '' ?>"><?= $h($findingAid['title'] ?? '') ?></a>
                                                <?php if (!empty($findingAid['abstract'])): ?>
                                                    <div class="text-xs opacity-60 mt-1 line-clamp-2"><?= $h($findingAid['abstract']) ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= $h($findingAid['identifier'] ?? '') ?></td>
                                            <td><?= $h($findingAid['creator'] ?? '') ?></td>
                                            <td><span class="badge badge-outline"><?= $h($findingAid['ingest_status'] ?? 'draft') ?></span></td>
                                            <td class="text-xs"><?= $h($findingAid['updated_at'] ?? '') ?></td>
                                            <td>
                                                <div class="flex justify-end gap-2">
                                                    <a href="/admin/finding-aids/edit/<?= (int)($findingAid['id'] ?? 0) ?><?= $filterQuery !== '' ? ('?' . $filterQuery) : '' ?>" class="btn btn-xs btn-outline">Edit</a>
                                                    <a href="/admin/finding-aids/components/<?= (int)($findingAid['id'] ?? 0) ?>" class="btn btn-xs btn-ghost">Components</a>
                                                    <form method="post" action="/admin/finding-aids/delete/<?= (int)($findingAid['id'] ?? 0) ?><?= ($query !== '' || $status !== '') ? ('?' . http_build_query(array_filter(['q' => $query, 'status' => $status], static fn($value) => $value !== ''))) : '' ?>" onsubmit="return confirm('Delete this finding aid record?');">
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
    </div>
</div>

<dialog id="finding-aid-add-modal" class="modal">
    <div class="modal-box w-11/12 max-w-5xl">
        <h3 class="font-bold text-xl">New Finding Aid</h3>
        <p class="text-sm opacity-70 mt-1">Create a standalone descriptive document record without leaving the list.</p>
        <form method="post" action="/admin/finding-aids/create" class="space-y-4 mt-4">
            <?= Auth::csrfField() ?>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <label class="form-control">
                    <span class="label-text font-semibold">Identifier</span>
                    <input type="text" name="identifier" class="input input-bordered" placeholder="UA 2024-001" />
                </label>
                <label class="form-control">
                    <span class="label-text font-semibold">Status</span>
                    <select name="ingest_status" class="select select-bordered">
                        <?php foreach ($statuses as $statusKey): ?>
                            <option value="<?= $h($statusKey) ?>"<?= $selected($statusKey, 'draft') ?>><?= $h(ucfirst($statusKey)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>
            <label class="form-control">
                <span class="label-text font-semibold">Title</span>
                <input type="text" name="title" class="input input-bordered" placeholder="Papers of Jane Doe" required />
            </label>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <label class="form-control"><span class="label-text font-semibold">Creator</span><input type="text" name="creator" class="input input-bordered" placeholder="Jane Doe" /></label>
                <label class="form-control"><span class="label-text font-semibold">Dates</span><input type="text" name="date_expression" class="input input-bordered" placeholder="1968-1997, bulk 1975-1988" /></label>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <label class="form-control"><span class="label-text font-semibold">Extent</span><input type="text" name="extent" class="input input-bordered" placeholder="12 boxes, 3 oversize folders" /></label>
                <label class="form-control"><span class="label-text font-semibold">Repository</span><input type="text" name="repository_name" class="input input-bordered" placeholder="Athenaeum Archives" /></label>
            </div>
            <label class="form-control"><span class="label-text font-semibold">Abstract</span><textarea name="abstract" class="textarea textarea-bordered h-24" placeholder="Short researcher-facing summary."></textarea></label>
            <label class="form-control"><span class="label-text font-semibold">Biographical / Historical Note</span><textarea name="biographical_history" class="textarea textarea-bordered h-28" placeholder="Context for the creator or collection."></textarea></label>
            <label class="form-control"><span class="label-text font-semibold">Scope and Content</span><textarea name="scope_content" class="textarea textarea-bordered h-28" placeholder="Narrative overview of the collection content."></textarea></label>
            <label class="form-control"><span class="label-text font-semibold">Arrangement</span><textarea name="arrangement" class="textarea textarea-bordered h-24" placeholder="Series and ordering notes."></textarea></label>
            <div class="grid grid-cols-1 gap-3">
                <label class="form-control"><span class="label-text font-semibold">Access Restrictions</span><textarea name="access_restrictions" class="textarea textarea-bordered h-20" placeholder="Access notes."></textarea></label>
                <label class="form-control"><span class="label-text font-semibold">Use Restrictions</span><textarea name="use_restrictions" class="textarea textarea-bordered h-20" placeholder="Use/reproduction notes."></textarea></label>
                <label class="form-control"><span class="label-text font-semibold">Preferred Citation</span><textarea name="preferred_citation" class="textarea textarea-bordered h-20" placeholder="Preferred citation text."></textarea></label>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <label class="form-control"><span class="label-text font-semibold">Language Note</span><input type="text" name="language_note" class="input input-bordered" placeholder="Materials in English and Spanish" /></label>
                <label class="form-control"><span class="label-text font-semibold">Source Filename</span><input type="text" name="source_filename" class="input input-bordered" placeholder="jane-doe-finding-aid.docx" /></label>
            </div>
            <label class="form-control"><span class="label-text font-semibold">Raw Finding Aid Text</span><textarea name="finding_aid_text" class="textarea textarea-bordered h-40" placeholder="Paste imported text or normalized source content here."></textarea></label>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" id="close-finding-aid-add-modal" class="btn btn-ghost">Cancel</button>
                <button type="submit" class="btn btn-primary">Create Finding Aid</button>
            </div>
        </form>
    </div>
    <form method="dialog" class="modal-backdrop"><button>close</button></form>
</dialog>

<script>
(() => {
    const addModal = document.getElementById('finding-aid-add-modal');
    const openAddButton = document.getElementById('open-finding-aid-add-modal');
    const closeAddButton = document.getElementById('close-finding-aid-add-modal');

    if (openAddButton && addModal && typeof addModal.showModal === 'function') {
        openAddButton.addEventListener('click', () => addModal.showModal());
    }
    if (closeAddButton && addModal) {
        closeAddButton.addEventListener('click', () => addModal.close());
    }
})();
</script>
