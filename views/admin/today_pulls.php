<?php
// Group all requested materials across today's approved visits by Box (Range / Shelf / Container)
$boxPulls = [];
$generalNotes = [];
$totalRequestedItems = 0;

foreach ($rows as $r) {
    $patron = trim(($r['name_prefix'] ?? '') . ' ' . ($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? ''));
    $slotLabel = $slot_labels[$r['slot']] ?? $r['slot'];
    $rawLines = preg_split('/\r\n|\r|\n/', trim((string)($r['specific_materials'] ?? '')));
    $matchedAny = false;

    foreach ($rawLines as $line) {
        $line = trim($line);
        if ($line === '') continue;

        // Parse bracketed location tags like "[A:1 | RGABS 1 | 1971.006] Title..." or "[J:1 | RGDOC 1053] Title..."
        if (preg_match('/^\[([^\]]+)\]\s*(.*)$/', $line, $m)) {
            $matchedAny = true;
            $parts = array_values(array_filter(array_map('trim', explode('|', $m[1])), static fn($v) => $v !== ''));
            $title = trim($m[2]);
            $isRestricted = stripos($line, 'RESTRICTED') !== false || stripos($line, 'DO NOT PAGE') !== false || stripos($line, 'FRAGILE') !== false;

            $shelf = $parts[0] ?? 'Unassigned';
            $range = strpos($shelf, ':') !== false ? trim(explode(':', $shelf, 2)[0]) : $shelf;
            $box   = $parts[1] ?? 'Unboxed / Loose';
            $ref   = $parts[2] ?? '';
            $boxKey = $shelf . '||' . $box;

            if (!isset($boxPulls[$boxKey])) {
                $boxPulls[$boxKey] = [
                    'range'          => $range,
                    'shelf'          => $shelf,
                    'box'            => $box,
                    'has_restricted' => false,
                    'requests'       => [],
                ];
            }
            if ($isRestricted) {
                $boxPulls[$boxKey]['has_restricted'] = true;
            }
            $boxPulls[$boxKey]['requests'][] = [
                'patron'     => $patron,
                'slot'       => $slotLabel,
                'ref'        => $ref,
                'title'      => $title,
                'restricted' => $isRestricted,
            ];
            $totalRequestedItems++;
        } else {
            $generalNotes[] = [
                'patron' => $patron,
                'slot'   => $slotLabel,
                'text'   => $line,
            ];
        }
    }

    if (!$matchedAny && trim((string)($r['specific_materials'] ?? '')) === '') {
        $generalNotes[] = [
            'patron' => $patron,
            'slot'   => $slotLabel,
            'text'   => '(No specific boxes listed — check reading room schedule below)',
        ];
    }
}
uksort($boxPulls, 'strnatcasecmp');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Today's Pull List — <?= htmlspecialchars($site_title ?? 'Athenaeum') ?></title>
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
  .sub-meta { font-family: sans-serif; font-size: 10px; color: #666; }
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
  <h1>Today's Pull List Preview</h1>
  <div class="actions">
    <button onclick="window.print()">&#128438; Print Pull List</button>
    <button class="secondary" onclick="window.close()">Close</button>
  </div>
</div>

<div class="page">
  <h2>Reading Room Daily Pull List</h2>
  <div class="slip-meta">
    <?= htmlspecialchars($site_title ?? 'Athenaeum') ?> &nbsp;&bull;&nbsp;
    <?= date('l, F j, Y', strtotime($today)) ?> &nbsp;&bull;&nbsp;
    <?= $totalRequestedItems ?> item<?= $totalRequestedItems === 1 ? '' : 's' ?> across <?= count($boxPulls) ?> container<?= count($boxPulls) === 1 ? '' : 's' ?> &nbsp;&bull;&nbsp;
    <?= count($rows) ?> scheduled session<?= count($rows) === 1 ? '' : 's' ?>
  </div>
  <hr>

  <?php if (empty($rows)): ?>
    <p style="color:#666;font-style:italic;">No confirmed visits scheduled for today.</p>
  <?php else: ?>
    <?php if (!empty($boxPulls)): ?>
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
          <?php foreach ($boxPulls as $bp): ?>
            <tr>
              <td><?= htmlspecialchars($bp['range']) ?></td>
              <td><?= htmlspecialchars($bp['shelf']) ?></td>
              <td>
                <strong><?= htmlspecialchars($bp['box']) ?></strong>
                <?php if ($bp['has_restricted']): ?>
                  &nbsp;<span class="restricted">RESTRICTED</span>
                <?php endif; ?>
              </td>
              <td><?= count($bp['requests']) ?></td>
              <td></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>

      <hr class="light">
      <h3>Itemized Request List</h3>
      <?php foreach ($boxPulls as $bp): ?>
        <div class="box-section">
          <div class="box-header">
            <span class="box-location"><?= htmlspecialchars($bp['range']) ?> &rsaquo; <?= htmlspecialchars($bp['shelf']) ?></span>
            <span class="box-label"><?= htmlspecialchars($bp['box']) ?></span>
            <?php if ($bp['has_restricted']): ?>
              <span class="restricted">RESTRICTED / DO NOT PAGE</span>
            <?php endif; ?>
            <span class="box-count"><?= count($bp['requests']) ?> item<?= count($bp['requests']) === 1 ? '' : 's' ?></span>
          </div>
          <table>
            <thead>
              <tr>
                <th style="width:30px;">#</th>
                <th style="width:135px;">Researcher / Session</th>
                <th style="width:95px;">Reference Code</th>
                <th>Item Title</th>
                <th style="width:75px;">Retrieved &check;</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($bp['requests'] as $idx => $req): ?>
                <tr>
                  <td><?= $idx + 1 ?></td>
                  <td>
                    <strong><?= htmlspecialchars($req['patron']) ?></strong><br>
                    <span class="sub-meta"><?= htmlspecialchars($req['slot']) ?></span>
                  </td>
                  <td><?= htmlspecialchars($req['ref'] ?: '—') ?></td>
                  <td>
                    <?= htmlspecialchars($req['title']) ?>
                    <?php if ($req['restricted']): ?>
                      &nbsp;<span class="restricted">RESTRICTED</span>
                    <?php endif; ?>
                  </td>
                  <td></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>

    <?php if (!empty($generalNotes)): ?>
      <hr class="light">
      <h3>General / Unstructured Requests</h3>
      <table>
        <thead>
          <tr><th style="width:170px;">Researcher / Session</th><th>Notes</th></tr>
        </thead>
        <tbody>
          <?php foreach ($generalNotes as $gn): ?>
            <tr>
              <td>
                <strong><?= htmlspecialchars($gn['patron']) ?></strong><br>
                <span class="sub-meta"><?= htmlspecialchars($gn['slot']) ?></span>
              </td>
              <td><?= htmlspecialchars($gn['text']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>

    <hr class="light">
    <h3>Today's Reading Room Schedule</h3>
    <table>
      <thead>
        <tr><th style="width:140px;">Session</th><th style="width:180px;">Researcher</th><th>Research Purpose</th></tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td><strong><?= htmlspecialchars($slot_labels[$r['slot']] ?? $r['slot']) ?></strong></td>
            <td>
              <?= htmlspecialchars(trim(($r['name_prefix'] ?? '') . ' ' . ($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? ''))) ?>
              <?php if (!empty($r['affiliation'])): ?>
                <br><span class="sub-meta"><?= htmlspecialchars($r['affiliation']) ?></span>
              <?php endif; ?>
            </td>
            <td><?= htmlspecialchars($r['research_purpose'] ?: '—') ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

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
