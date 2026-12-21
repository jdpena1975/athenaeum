<?php
$h = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$accessions = is_array($accessions ?? null) ? $accessions : [];
$total    = (int)($total ?? 0);
$page     = (int)($page ?? 1);
$perPage  = (int)($per_page ?? 25);
$q        = (string)($q ?? '');
$filterStatus = (string)($status ?? '');
$filterType   = (string)($type ?? '');
$notice   = is_array($notice ?? null) ? $notice : null;

$statusLabels = [
    'unprocessed' => 'Unprocessed',
    'in_progress' => 'In Progress',
    'processed'   => 'Processed',
    'closed'      => 'Closed',
];
$typeLabels = [
    'gift'     => 'Gift',
    'purchase' => 'Purchase',
    'transfer' => 'Transfer',
    'deposit'  => 'Deposit',
    'bequest'  => 'Bequest',
    'other'    => 'Other',
];
$statusBadge = [
    'unprocessed' => 'badge-warning',
    'in_progress' => 'badge-info',
    'processed'   => 'badge-success',
    'closed'      => 'badge-neutral',
];

$selected = static fn(string $value, string $current): string => $value === $current ? ' selected' : '';

$filterQuery = http_build_query(array_filter(['q' => $q, 'status' => $filterStatus, 'type' => $filterType], fn($v) => $v !== ''));
$totalPages  = $perPage > 0 ? (int)ceil($total / $perPage) : 1;
?>

<div class="flex min-h-screen bg-base-200">
  <aside class="w-64 shrink-0 p-4">
    <?php include __DIR__ . '/../../includes/admin_menu.php'; ?>
  </aside>

  <main class="flex-1 p-6 max-w-6xl">
    <div class="flex items-center justify-between mb-6">
      <div>
        <h1 class="text-2xl font-bold">Accession Manager</h1>
        <p class="text-base-content/60 text-sm mt-1">Track how materials enter the collection.</p>
      </div>
      <button class="btn btn-primary" onclick="document.getElementById('modal-create').showModal()">+ New Accession</button>
    </div>

    <?php if ($notice): ?>
    <div class="alert alert-<?= $notice['type'] === 'success' ? 'success' : 'error' ?> mb-4">
      <span><?= !empty($notice['html']) ? $notice['message'] : $h($notice['message']) ?></span>
    </div>
    <?php endif; ?>

    <!-- Filters -->
    <form method="GET" action="/admin/accessions" class="flex flex-wrap gap-2 mb-4">
      <input type="text" name="q" value="<?= $h($q) ?>" placeholder="Search number, title, source…" class="input input-bordered input-sm w-64">
      <select name="status" class="select select-bordered select-sm">
        <option value="">All statuses</option>
        <?php foreach ($statusLabels as $val => $label): ?>
        <option value="<?= $h($val) ?>"<?= $selected($val, $filterStatus) ?>><?= $h($label) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="type" class="select select-bordered select-sm">
        <option value="">All types</option>
        <?php foreach ($typeLabels as $val => $label): ?>
        <option value="<?= $h($val) ?>"<?= $selected($val, $filterType) ?>><?= $h($label) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-sm btn-neutral">Filter</button>
      <a href="/admin/accessions" class="btn btn-sm btn-ghost">Clear</a>
    </form>

    <!-- Table -->
    <div class="overflow-x-auto bg-base-100 rounded-box border border-base-200">
      <table class="table table-zebra w-full">
        <thead>
          <tr>
            <th>Accession #</th>
            <th>Title</th>
            <th>Type</th>
            <th>Date</th>
            <th>Source</th>
            <th>Status</th>
            <th>Finding Aid</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($accessions)): ?>
          <tr><td colspan="8" class="text-center text-base-content/50 py-8">No accession records found.</td></tr>
          <?php else: ?>
          <?php foreach ($accessions as $acc): ?>
          <tr>
            <td class="font-mono text-sm"><?= $h($acc['accession_number']) ?></td>
            <td><?= $h($acc['title']) ?></td>
            <td><?= $h($typeLabels[$acc['acquisition_type']] ?? $acc['acquisition_type']) ?></td>
            <td><?= $h($acc['acquisition_date'] ?? '—') ?></td>
            <td><?= $h($acc['source_name'] ?? '—') ?></td>
            <td><span class="badge <?= $statusBadge[$acc['processing_status']] ?? 'badge-neutral' ?> badge-sm"><?= $h($statusLabels[$acc['processing_status']] ?? $acc['processing_status']) ?></span></td>
            <td>
              <?php if ($acc['finding_aid_id']): ?>
              <a href="/admin/finding-aids/view/<?= (int)$acc['finding_aid_id'] ?>" class="link link-primary text-sm"><?= $h($acc['finding_aid_title'] ?? 'View') ?></a>
              <?php else: ?>
              <a href="/admin/finding-aids?q=<?= urlencode((string)($acc['title'] ?? '')) ?>" class="btn btn-xs btn-outline btn-secondary">+ Finding Aid</a>
              <?php endif; ?>
            </td>
            <td class="whitespace-nowrap">
              <a href="/admin/archive-map?open_add=1&add_finding_aid_title=<?= urlencode((string)($acc['title'] ?? '')) ?>&add_finding_aid_ref=<?= urlencode((string)($acc['accession_number'] ?? '')) ?>" class="btn btn-xs btn-outline btn-primary" title="Shelve a box/item from this accession in Archive Map">Shelve</a>
              <button class="btn btn-xs btn-ghost"
                onclick="openEditModal(<?= $h((string)json_encode([
                  'id' => (int)$acc['id'],
                  'accession_number' => (string)($acc['accession_number'] ?? ''),
                  'title' => (string)($acc['title'] ?? ''),
                  'acquisition_date' => (string)($acc['acquisition_date'] ?? ''),
                  'acquisition_type' => (string)($acc['acquisition_type'] ?? 'gift'),
                  'source_name' => (string)($acc['source_name'] ?? ''),
                  'source_contact' => (string)($acc['source_contact'] ?? ''),
                  'description' => (string)($acc['description'] ?? ''),
                  'extent' => (string)($acc['extent'] ?? ''),
                  'date_range' => (string)($acc['date_range'] ?? ''),
                  'access_restrictions' => (string)($acc['access_restrictions'] ?? ''),
                  'processing_status' => (string)($acc['processing_status'] ?? 'unprocessed'),
                  'processing_notes' => (string)($acc['processing_notes'] ?? ''),
                  'finding_aid_id' => (int)($acc['finding_aid_id'] ?? 0),
                ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>)">Edit</button>
              <form method="POST" action="/admin/accessions/delete/<?= (int)$acc['id'] ?>" class="inline" onsubmit="return confirm('Delete this accession record?')">
                <input type="hidden" name="<?= $h(session_name()) ?>" value="<?= $h(session_id()) ?>">
                <button type="submit" class="btn btn-xs btn-error btn-ghost">Delete</button>
              </form>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
    <div class="flex gap-1 mt-4 justify-center">
      <?php for ($p = 1; $p <= $totalPages; $p++): ?>
      <a href="/admin/accessions?<?= $h(http_build_query(array_merge(array_filter(['q' => $q, 'status' => $filterStatus, 'type' => $filterType], fn($v) => $v !== ''), ['page' => $p]))) ?>"
         class="btn btn-sm <?= $p === $page ? 'btn-primary' : 'btn-ghost' ?>"><?= $p ?></a>
      <?php endfor; ?>
    </div>
    <?php endif; ?>
  </main>
</div>

<!-- Create Modal -->
<dialog id="modal-create" class="modal">
  <div class="modal-box max-w-2xl">
    <h3 class="font-bold text-lg mb-4">New Accession</h3>
    <form method="POST" action="/admin/accessions/create">
      <?php include __DIR__ . '/_accession_fields.php'; ?>
      <div class="modal-action mt-4">
        <button type="button" class="btn btn-ghost" onclick="document.getElementById('modal-create').close()">Cancel</button>
        <button type="submit" class="btn btn-primary">Create</button>
      </div>
    </form>
  </div>
  <form method="dialog" class="modal-backdrop"><button>close</button></form>
</dialog>

<!-- Edit Modal -->
<dialog id="modal-edit" class="modal">
  <div class="modal-box max-w-2xl">
    <h3 class="font-bold text-lg mb-4">Edit Accession</h3>
    <form method="POST" id="form-edit-accession" action="/admin/accessions/update/0">
      <?php include __DIR__ . '/_accession_fields.php'; ?>
      <div class="modal-action mt-4">
        <button type="button" class="btn btn-ghost" onclick="document.getElementById('modal-edit').close()">Cancel</button>
        <button type="submit" class="btn btn-primary">Save Changes</button>
      </div>
    </form>
  </div>
  <form method="dialog" class="modal-backdrop"><button>close</button></form>
</dialog>

<script>
function openEditModal(data) {
    const form = document.getElementById('form-edit-accession');
    form.action = '/admin/accessions/update/' + data.id;
    const fields = ['accession_number','title','acquisition_date','acquisition_type','source_name',
                    'source_contact','description','extent','date_range','access_restrictions',
                    'processing_status','processing_notes','finding_aid_id'];
    fields.forEach(name => {
        const el = form.querySelector(`[name="${name}"]`);
        if (el) el.value = data[name] ?? '';
    });
    document.getElementById('modal-edit').showModal();
}
</script>

<script>
// Hide auto-provision panel in the edit modal (it only makes sense on create)
document.getElementById('modal-edit').addEventListener('show', function() {
  this.querySelectorAll('.auto-provision-options').forEach(el => el.style.display = 'none');
});
// DaisyUI dialog fires 'toggle' not 'show', so also handle via MutationObserver
(function() {
  const editDialog = document.getElementById('modal-edit');
  new MutationObserver(() => {
    if (editDialog.open) {
      editDialog.querySelectorAll('.auto-provision-options').forEach(el => el.style.display = 'none');
    }
  }).observe(editDialog, { attributes: true, attributeFilter: ['open'] });
})();
</script>
