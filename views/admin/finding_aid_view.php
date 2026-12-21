<?php
$h = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$findingAid = is_array($finding_aid ?? null) ? $finding_aid : [];
$components = is_array($components ?? null) ? $components : [];
$componentBoxMap = is_array($component_box_map ?? null) ? $component_box_map : [];
$listQuery = (string)($list_query ?? '');

$backHref = '/admin/finding-aids' . ($listQuery !== '' ? ('?' . $listQuery) : '');
$componentsHref = '/admin/finding-aids/components/' . (int)($findingAid['id'] ?? 0);

$componentChildren = [];
foreach ($components as $component) {
    $parentId = (int)($component['parent_component_id'] ?? 0);
    if (!isset($componentChildren[$parentId])) {
        $componentChildren[$parentId] = [];
    }
    $componentChildren[$parentId][] = $component;
}

$metaRows = [
    'Identifier' => (string)($findingAid['identifier'] ?? ''),
    'Creator' => (string)($findingAid['creator'] ?? ''),
    'Date(s)' => (string)($findingAid['date_expression'] ?? ''),
    'Extent' => (string)($findingAid['extent'] ?? ''),
    'Repository' => (string)($findingAid['repository_name'] ?? ''),
    'Language' => (string)($findingAid['language_note'] ?? ''),
    'Status' => (string)($findingAid['ingest_status'] ?? ''),
];

$sections = [
    'Abstract' => (string)($findingAid['abstract'] ?? ''),
    'Biographical / Historical Note' => (string)($findingAid['biographical_history'] ?? ''),
    'Scope and Content' => (string)($findingAid['scope_content'] ?? ''),
    'Arrangement' => (string)($findingAid['arrangement'] ?? ''),
    'Access Restrictions' => (string)($findingAid['access_restrictions'] ?? ''),
    'Use Restrictions' => (string)($findingAid['use_restrictions'] ?? ''),
    'Preferred Citation' => (string)($findingAid['preferred_citation'] ?? ''),
];

$boxLabel = static function(array $box): string {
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
};

$renderText = static function(string $value) use ($h): string {
    if (trim($value) === '') {
        return '';
    }
    return nl2br($h($value));
};

$renderComponentTree = null;
$renderComponentTree = static function(int $parentId, int $depth = 0) use (&$renderComponentTree, $componentChildren, $componentBoxMap, $boxLabel, $renderText, $h): string {
    $rows = $componentChildren[$parentId] ?? [];
    if (empty($rows)) {
        return '';
    }

    $html = '<div class="space-y-3">';
    foreach ($rows as $component) {
        $componentId = (int)($component['id'] ?? 0);
        $childrenHtml = $renderComponentTree($componentId, $depth + 1);
        $boxes = $componentBoxMap[$componentId] ?? [];

        $title = trim((string)($component['title'] ?? ''));
        $code = trim((string)($component['component_code'] ?? ''));
        $level = trim((string)($component['component_level'] ?? 'component'));
        $headingParts = [];
        if ($code !== '') {
            $headingParts[] = $code;
        }
        if ($title !== '') {
            $headingParts[] = $title;
        }
        $heading = implode(' - ', $headingParts);
        if ($heading === '') {
            $heading = 'Untitled component';
        }

        $html .= '<article class="border border-base-200 rounded-lg p-4 bg-base-100" style="margin-left:' . (int)($depth * 18) . 'px">';
        $html .= '<div class="flex flex-wrap items-center gap-2">';
        $html .= '<span class="badge badge-outline">' . $h(ucfirst($level)) . '</span>';
        $html .= '<h3 class="font-semibold text-base">' . $h($heading) . '</h3>';
        $html .= '</div>';

        if (trim((string)($component['date_expression'] ?? '')) !== '' || trim((string)($component['extent'] ?? '')) !== '') {
            $html .= '<div class="text-sm opacity-80 mt-1">';
            if (trim((string)($component['date_expression'] ?? '')) !== '') {
                $html .= '<span class="mr-3"><span class="font-semibold">Dates:</span> ' . $h((string)$component['date_expression']) . '</span>';
            }
            if (trim((string)($component['extent'] ?? '')) !== '') {
                $html .= '<span><span class="font-semibold">Extent:</span> ' . $h((string)$component['extent']) . '</span>';
            }
            $html .= '</div>';
        }

        if (trim((string)($component['scope_content'] ?? '')) !== '') {
            $html .= '<div class="mt-2 text-sm"><span class="font-semibold">Scope:</span> ' . $renderText((string)$component['scope_content']) . '</div>';
        }
        if (trim((string)($component['arrangement_note'] ?? '')) !== '') {
            $html .= '<div class="mt-2 text-sm"><span class="font-semibold">Arrangement Note:</span> ' . $renderText((string)$component['arrangement_note']) . '</div>';
        }

        if (!empty($boxes)) {
            $html .= '<div class="mt-3">';
            $html .= '<div class="text-xs uppercase tracking-wide opacity-70 mb-2">Containers</div>';
            $html .= '<div class="flex flex-wrap gap-2">';
            foreach ($boxes as $box) {
                $label = $boxLabel($box);
                if ($label === '') {
                    $label = '(unlabeled container)';
                }
                $html .= '<span class="badge badge-neutral badge-outline">' . $h($label) . '</span>';
            }
            $html .= '</div>';
            $html .= '</div>';
        }

        if ($childrenHtml !== '') {
            $html .= '<div class="mt-3">' . $childrenHtml . '</div>';
        }
        $html .= '</article>';
    }
    $html .= '</div>';

    return $html;
};
?>

<div class="flex flex-col md:flex-row gap-6">
    <aside class="w-full md:w-64">
        <?php include __DIR__ . '/../../includes/admin_menu.php'; ?>
    </aside>

    <div class="flex-1 space-y-6 min-w-0">
        <div class="card bg-base-100 border border-base-200 shadow-xl">
            <div class="card-body">
                <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4">
                    <div>
                        <p class="text-xs uppercase tracking-widest opacity-60">Finding Aid</p>
                        <h1 class="text-2xl font-black mt-1"><?= $h((string)($findingAid['title'] ?? 'Untitled finding aid')) ?></h1>
                    </div>
                    <div class="flex gap-2">
                        <a href="<?= $h($backHref) ?>" class="btn btn-ghost">Back to List</a>
                        <a href="<?= $h($componentsHref) ?>" class="btn btn-outline">Manage Components</a>
                        <a href="/admin/finding-aids/export/ead/<?= (int)($findingAid['id'] ?? 0) ?>" class="btn btn-outline btn-sm self-center" title="Download EAD 2002 XML">&#8659; EAD Export</a>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mt-6">
                    <?php foreach ($metaRows as $label => $value): ?>
                        <?php if (trim($value) === '') continue; ?>
                        <div class="rounded-lg border border-base-200 px-4 py-3 bg-base-50">
                            <div class="text-xs uppercase tracking-widest opacity-60"><?= $h($label) ?></div>
                            <div class="text-sm mt-1"><?= $h($value) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php foreach ($sections as $heading => $text): ?>
                    <?php if (trim($text) === '') continue; ?>
                    <section class="mt-6">
                        <h2 class="text-lg font-bold"><?= $h($heading) ?></h2>
                        <div class="prose prose-sm max-w-none mt-2 text-base-content/90"><?= $renderText($text) ?></div>
                    </section>
                <?php endforeach; ?>

                <?php if (trim((string)($findingAid['source_filename'] ?? '')) !== ''): ?>
                    <section class="mt-6">
                        <h2 class="text-lg font-bold">Source File</h2>
                        <p class="text-sm mt-2"><?= $h((string)$findingAid['source_filename']) ?></p>
                    </section>
                <?php endif; ?>

                <section class="mt-8">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-xl font-bold">Container List / Components</h2>
                        <span class="badge badge-outline"><?= count($components) ?> component<?= count($components) === 1 ? '' : 's' ?></span>
                    </div>

                    <?php if (empty($components)): ?>
                        <p class="text-sm opacity-60 mt-3 italic">No components have been added yet.</p>
                    <?php else: ?>
                        <div class="mt-4">
                            <?= $renderComponentTree(0, 0) ?>
                        </div>
                    <?php endif; ?>
                </section>

                <?php if (trim((string)($findingAid['finding_aid_text'] ?? '')) !== ''): ?>
                    <section class="mt-8">
                        <h2 class="text-lg font-bold">Raw Finding Aid Text</h2>
                        <pre class="mt-2 p-4 bg-base-200 rounded-lg text-xs whitespace-pre-wrap"><?= $h((string)$findingAid['finding_aid_text']) ?></pre>
                    </section>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
