<?php
// Group rows by Range -> Shelf -> Container/Box in stack-walking order
$boxes = [];
foreach ($rows as $r) {
    $rng  = trim((string)($r['range_code'] ?? '')) ?: 'Unassigned';
    $shf  = trim((string)($r['shelf_code'] ?? '')) ?: 'Unassigned';
    $cont = trim((string)($r['container_id'] ?? '')) ?: 'Unboxed / Loose';
    $coll = trim((string)($r['collection'] ?? ''));
    $boxLabel = ($cont !== 'Unboxed / Loose' && $coll !== '') ? ($cont . ' - ' . $coll) : $cont;
    $key  = $rng . '||' . $shf . '||' . $cont;
    if (!isset($boxes[$key])) {
        $boxes[$key] = [
            'range'          => $rng,
            'shelf'          => $shf,
            'container'      => $cont,
            'box_label'      => $boxLabel,
            'has_restricted' => false,
            'items'          => [],
        ];
    }
    if (!empty($r['restricted'])) {
        $boxes[$key]['has_restricted'] = true;
    }
    $boxes[$key]['items'][] = $r;
}
uksort($boxes, 'strnatcasecmp');

$filterParts = [];
if (($range_code ?? '') !== '') $filterParts[] = 'Range ' . $range_code;
if (($shelf_code ?? '') !== '') $filterParts[] = 'Shelf ' . $shelf_code;
if (($query ?? '') !== '') $filterParts[] = 'Query: "' . $query . '"';
if (($restricted_filter ?? '') === 'only') $filterParts[] = 'Restricted Only';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Archive Pull List — <?= htmlspecialchars($site_title ?? 'Athenaeum') ?></title>
<style>
  * { box-sizing: border-box; }
  body { font-family: Georgia, serif; font-size: 12px; color: #1a1a1a; margin: 0; padding: 0; background: #f5f4ed; }
  .preview-bar { background: #2d2d2d; color: #fff; padding: 12px 24px; display: flex; align-items: center; justify-content: space-between; position: sticky; top: 0; z-index: 100; }
  .preview-bar h1 { font-size: 15px; margin: 0; font-family: sans-serif; font-weight: 600; }
  .preview-bar .actions { display: flex; gap: 10px; }
  .preview-bar button { background: #c8743a; color: #fff; border: none; padding: 8px 20px; border-radius: 6px; font-size: 13px; cursor: pointer; font-family: sans-serif; font-weight: 600; }
  .preview-bar button:hover { background: #a85e2a; }
  .preview-bar button.secondary { background: #4a4a4a; }
  .preview-bar button.secondary:hover { background: #606060; }
  .page { max-width: 800px; margin: 32px auto; padding: 40px; border: 1px solid #ccc; background: #fff; }
  h2 { font-size: 22px; margin: 0 0 4px 0; letter-spacing: 0.04em; }
  .slip-meta { color: #666; font-size: 11px; margin-bottom: 24px; font-family: sans-serif; }
  hr { border: none; border-top: 2px solid #222; margin: 20px 0; }
  hr.light { border-top: 1px solid #ccc; }
  h3 { font-size: 14px; text-transform: uppercase; letter-spacing: 0.1em; margin: 24px 0 10px 0; color: #555; font-family: sans-serif; }
  table { width: 100%; border-collapse: collapse; margin-bottom: 20px; font-size: 11.5px; }
  th { background: #f0ede6; text-align: left; padding: 6px 8px; border: 1px solid #ccc; font-family: sans-serif; font-size: 11px; text-transform: uppercase; letter-spacing: 0.05em; }
  td { padding: 6px 8px; border: 1px solid #ddd; vertical-align: top; }
  .box-section { margin-bottom: 26px; page-break-inside: avoid; }
  .box-header { display: flex; align-items: baseline; gap: 12px; margin-bottom: 6px; padding-bottom: 4px; border-bottom: 1px solid #999; }
  .box-location { font-family: sans-serif; font-size: 10px; text-transform: uppercase; color: #888; letter-spacing: 0.08em; }
  .box-label { font-size: 14px; font-weight: bold; }
  .box-count { font-family: sans-serif; font-size: 10px; color: #888; margin-left: auto; }
  .restricted { display: inline-block; background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; font-family: sans-serif; font-weight: 700; font-size: 9.5px; padding: 1px 5px; border-radius: 3px; letter-spacing: 0.04em; }
  .missing-section { margin-top: 36px; page-break-before: always; }
  .missing-section h2 { font-size: 16px; }
  .missing-section td { height: 42px; }
  .staff-line { display: flex; gap: 40px; margin: 48px 0 20px 0; }
  .staff-line div { flex: 1; border-top: 1px solid #999; padding-top: 4px; font-family: sans-serif; font-size: 10px; color: #888; text-transform: uppercase; letter-spacing: 0.05em; }
  @media print {
    body { background: #fff; }
    .preview-bar { display: none; }
    .page { border: none; margin: 0; padding: 20px; max-width: 100%; }
    .missing-section { page-break-before: always; }
  }
</style>
</head>
<body>
<div class="preview-bar">
  <h1>Archive Pull List Preview</h1>
  <div class="actions">
    <button onclick="window.print()">&#128438; Print Pull List</button>
    <button class="secondary" onclick="window.close()">Close</button>
  </div>
</div>

<div class="page">
  <h2>Archive Pull List</h2>
  <div class="slip-meta">
    Generated: <?= date('n/j/Y, g:i:s A') ?> &nbsp;&bull;&nbsp;
    <?= count($rows) ?> item<?= count($rows) === 1 ? '' : 's' ?> across <?= count($boxes) ?> container<?= count($boxes) === 1 ? '' : 's' ?>
    <?php if (!empty($filterParts)): ?>
      &nbsp;&bull;&nbsp; <?= htmlspecialchars(implode(' · ', $filterParts)) ?>
    <?php endif; ?>
  </div>
  <hr>

  <?php if (empty($boxes)): ?>
    <p style="color:#666;font-style:italic;">No items matched the current filter.</p>
  <?php else: ?>
    <h3>Containers to Pull</h3>
    <table>
      <thead>
        <tr>
          <th style="width:70px;">Range</th>
          <th style="width:80px;">Shelf</th>
          <th>Container / Box</th>
          <th style="width:65px;">Items</th>
          <th style="width:85px;">Retrieved &check;</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($boxes as $box): ?>
          <tr>
            <td><?= htmlspecialchars($box['range']) ?></td>
            <td><?= htmlspecialchars($box['shelf']) ?></td>
            <td>
              <strong><?= htmlspecialchars($box['box_label']) ?></strong>
              <?php if ($box['has_restricted']): ?>
                &nbsp;<span class="restricted">RESTRICTED</span>
              <?php endif; ?>
            </td>
            <td><?= count($box['items']) ?></td>
            <td></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <hr class="light">
    <h3>Itemized Request List</h3>
    <?php foreach ($boxes as $box): ?>
      <div class="box-section">
        <div class="box-header">
          <span class="box-location"><?= htmlspecialchars($box['range']) ?> &rsaquo; <?= htmlspecialchars($box['shelf']) ?></span>
          <span class="box-label"><?= htmlspecialchars($box['box_label']) ?></span>
          <?php if ($box['has_restricted']): ?>
            <span class="restricted">CONTAINS RESTRICTED / DO NOT PAGE</span>
          <?php endif; ?>
          <span class="box-count"><?= count($box['items']) ?> item<?= count($box['items']) === 1 ? '' : 's' ?></span>
        </div>
        <table>
          <thead>
            <tr>
              <th style="width:32px;">#</th>
              <th style="width:120px;">Reference Code</th>
              <th>Item Title</th>
              <th style="width:85px;">Retrieved &check;</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($box['items'] as $idx => $r): ?>
              <tr>
                <td><?= $idx + 1 ?></td>
                <td><?= htmlspecialchars($r['reference_code'] ?: '—') ?></td>
                <td>
                  <?= htmlspecialchars($r['item_title']) ?>
                  <?php if (!empty($r['restricted'])): ?>
                    &nbsp;<span class="restricted">RESTRICTED / DO NOT PAGE</span>
                  <?php endif; ?>
                  <?php if (!empty($r['description'])): ?>
                    <div style="font-size:10.5px;color:#555;margin-top:3px;"><?= htmlspecialchars($r['description']) ?></div>
                  <?php endif; ?>
                </td>
                <td></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endforeach; ?>

    <?php
      $includeMissing = (($settings['print_include_missing_report'] ?? '1') === '1');
      $footerNote = trim((string)($settings['print_footer_note'] ?? ''));
    ?>
    <?php if ($footerNote !== ''): ?>
      <p style="font-family:sans-serif;font-size:10.5px;color:#666;margin-top:18px;border-top:1px solid #ddd;padding-top:8px;"><?= htmlspecialchars($footerNote) ?></p>
    <?php endif; ?>

    <?php if ($includeMissing): ?>
    <div class="missing-section">
      <hr>
      <h2>Missing Items Report</h2>
      <p style="font-family:sans-serif;font-size:11px;color:#666;margin-bottom:16px;">Complete this section if any requested items could not be located. Return with the pull list.</p>
      <table>
        <thead>
          <tr><th>Container / Box</th><th>Reference Code</th><th>Item Title</th><th>Notes</th></tr>
        </thead>
        <tbody>
          <?php for ($i = 0; $i < 5; $i++): ?>
            <tr><td></td><td></td><td></td><td></td></tr>
          <?php endfor; ?>
        </tbody>
      </table>
      <div class="staff-line">
        <div>Staff Name</div>
        <div>Signature</div>
        <div>Date Retrieved</div>
      </div>
    </div>
    <?php else: ?>
      <div class="staff-line">
        <div>Staff Name</div>
        <div>Signature</div>
        <div>Date Retrieved</div>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div>
</body>
</html>
