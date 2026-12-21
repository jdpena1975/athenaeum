<div class="flex flex-col md:flex-row gap-6">
    <aside class="w-full md:w-64">
        <?php include __DIR__ . '/../../includes/admin_menu.php'; ?>
    </aside>

    <div class="flex-1 space-y-6">

        <!-- Search Bar -->
        <div class="card bg-base-100 shadow-xl border border-base-200">
            <div class="card-body">
                <h2 class="card-title text-2xl mb-4">Search</h2>
                <form method="get" action="/admin/search" class="join w-full">
                    <input type="text" name="q" value="<?= htmlspecialchars($q) ?>"
                           placeholder="Search requests, notes, researchers…"
                           class="input input-bordered join-item flex-1"
                           autofocus autocomplete="off" />
                    <button type="submit" class="btn btn-primary join-item px-8">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                        Search
                    </button>
                </form>
                <?php if (strlen($q) >= 2): ?>
                    <p class="text-sm opacity-50 mt-2">
                        <?= count($bookings) + count($researchers) + count($notes) ?> result(s) for
                        <span class="font-bold text-base-content">"<?= htmlspecialchars($q) ?>"</span>
                        &mdash;
                        <?= count($bookings) ?> request(s),
                        <?= count($researchers) ?> researcher(s),
                        <?= count($notes) ?> note(s)
                    </p>
                <?php elseif ($q !== ''): ?>
                    <p class="text-sm text-warning mt-2">Enter at least 2 characters to search.</p>
                <?php endif; ?>
            </div>
        </div>

        <?php if (strlen($q) < 2 && $q === ''): ?>
        <!-- Empty state -->
        <div class="card bg-base-100 border border-base-200">
            <div class="card-body items-center text-center py-16">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-14 w-14 opacity-20 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <p class="font-bold opacity-50 text-lg">What are you looking for?</p>
                <p class="opacity-40 text-sm max-w-sm">Search across all research requests, staff notes, and researcher profiles at once.</p>
            </div>
        </div>
        <?php endif; ?>

        <?php if (strlen($q) >= 2 && empty($bookings) && empty($researchers) && empty($notes)): ?>
        <div class="card bg-base-100 border border-base-200">
            <div class="card-body items-center text-center py-16">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-14 w-14 opacity-20 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <p class="font-bold opacity-50 text-lg">No results found</p>
                <p class="opacity-40 text-sm">Try a different keyword.</p>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($bookings)): ?>
        <!-- Booking Results -->
        <div class="card bg-base-100 shadow border border-base-200">
            <div class="card-body">
                <h3 class="font-bold text-lg mb-3">
                    Research Requests
                    <span class="badge badge-ghost ml-1"><?= count($bookings) ?></span>
                </h3>
                <div class="overflow-x-auto">
                    <table class="table table-zebra border text-sm">
                        <thead>
                            <tr><th>Submitted</th><th>Patron</th><th>Purpose</th><th>Status</th><th></th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bookings as $b):
                                $badge = ['PENDING'=>'badge-warning','APPROVED'=>'badge-success','DENIED'=>'badge-error','SUGGESTED'=>'badge-info','CANCELLED'=>'badge-ghost opacity-50'][$b['status']] ?? 'badge-ghost';
                            ?>
                            <tr>
                                <td class="text-xs opacity-60 whitespace-nowrap"><?= date('M j, Y', strtotime($b['created_at'])) ?></td>
                                <td>
                                    <div class="font-bold"><?= htmlspecialchars(trim(($b['name_prefix'] ?? '') . ' ' . ($b['first_name'] ?? '') . ' ' . ($b['last_name'] ?? ''))) ?></div>
                                    <div class="text-xs opacity-50"><?= htmlspecialchars($b['email'] ?? '') ?></div>
                                </td>
                                <td class="max-w-xs truncate"><?= htmlspecialchars($b['research_purpose'] ?: '—') ?></td>
                                <td><span class="badge <?= $badge ?> badge-sm font-bold"><?= $b['status'] ?></span></td>
                                <td><a href="/admin/bookings?filter=ALL&q=<?= urlencode(substr($b['id'],0,8)) ?>" class="btn btn-xs btn-ghost">View →</a></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($researchers)): ?>
        <!-- Researcher Results -->
        <div class="card bg-base-100 shadow border border-base-200">
            <div class="card-body">
                <h3 class="font-bold text-lg mb-3">
                    Researchers
                    <span class="badge badge-ghost ml-1"><?= count($researchers) ?></span>
                </h3>
                <div class="overflow-x-auto">
                    <table class="table table-zebra border text-sm">
                        <thead>
                            <tr><th>Name</th><th>Email</th><th>Affiliation</th><th></th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($researchers as $r): ?>
                            <tr>
                                <td class="font-bold"><?= htmlspecialchars(trim(($r['name_prefix'] ?? '') . ' ' . $r['first_name'] . ' ' . $r['last_name'])) ?></td>
                                <td class="text-xs opacity-70"><?= htmlspecialchars($r['email']) ?></td>
                                <td class="text-xs opacity-70"><?= htmlspecialchars($r['affiliation'] ?? '—') ?></td>
                                <td><a href="/admin/researchers/<?= urlencode($r['id']) ?>" class="btn btn-xs btn-ghost">View →</a></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($notes)): ?>
        <!-- Note Results -->
        <div class="card bg-base-100 shadow border border-base-200">
            <div class="card-body">
                <h3 class="font-bold text-lg mb-3">
                    Notes
                    <span class="badge badge-ghost ml-1"><?= count($notes) ?></span>
                </h3>
                <div class="space-y-3">
                            <?php foreach ($notes as $n):
                                $badge = ['PENDING'=>'badge-warning','APPROVED'=>'badge-success','DENIED'=>'badge-error','SUGGESTED'=>'badge-info','CANCELLED'=>'badge-ghost opacity-50'][$n['status']] ?? 'badge-ghost';
                                $noteType = $n['note_type'] ?? 'communication';
                    ?>
                    <div class="bg-base-200 rounded-xl p-4 flex flex-col gap-1">
                        <div class="flex flex-wrap items-center gap-2 mb-1">
                            <span class="font-bold text-sm"><?= htmlspecialchars(trim(($n['name_prefix'] ?? '') . ' ' . ($n['first_name'] ?? '') . ' ' . ($n['last_name'] ?? ''))) ?></span>
                            <span class="badge <?= $badge ?> badge-xs"><?= $n['status'] ?></span>
                            <?php if ($noteType === 'internal'): ?><span class="badge badge-ghost badge-xs">Internal</span><?php endif; ?>
                            <span class="text-xs opacity-50 ml-auto"><?= htmlspecialchars($n['author_name']) ?> &mdash; <?= date('M j, Y g:i A', strtotime($n['created_at'])) ?></span>
                        </div>
                        <p class="text-sm italic"><?= nl2br(htmlspecialchars($n['content'] ?? '')) ?></p>
                        <div class="mt-1">
                            <a href="/admin/bookings?filter=ALL&q=<?= urlencode(substr($n['booking_id'],0,8)) ?>" class="btn btn-xs btn-ghost">View Request →</a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

    </div>
</div>
