<?php
// Shared booking detail modal partial
// Expected variables: $b (booking row with profile joins), $modal_id, $slots_for (array of slot rows), $slot_labels (array id=>label)
$badge = ['PENDING'=>'badge-warning text-white','APPROVED'=>'badge-success text-white','DENIED'=>'badge-error','SUGGESTED'=>'badge-info','CANCELLED'=>'badge-ghost opacity-50'][$b['status']] ?? 'badge-ghost';
$materials_text = (string)($b['specific_materials'] ?? '');
$materials_sections = [
    'specific' => null,
    'pull' => null,
    'additional' => null,
];
if ($materials_text !== '') {
    if (preg_match('/Specific materials:\s*(.*?)(?:\n\nArchive map pull list:|\n\nAdditional materials not found in archive map:|\z)/s', $materials_text, $m)) {
        $materials_sections['specific'] = trim($m[1]);
    }
    if (preg_match('/Archive map pull list:\s*(.*?)(?:\n\nAdditional materials not found in archive map:|\z)/s', $materials_text, $m)) {
        $materials_sections['pull'] = trim($m[1]);
    }
    if (preg_match('/Additional materials not found in archive map:\s*(.*)$/s', $materials_text, $m)) {
        $materials_sections['additional'] = trim($m[1]);
    }
}
$has_structured_materials = ($materials_sections['specific'] !== null || $materials_sections['pull'] !== null || $materials_sections['additional'] !== null);
?>
<dialog id="<?= $modal_id ?>" class="modal modal-bottom sm:modal-middle">
    <div class="modal-box max-w-2xl">
        <!-- Header -->
        <div class="flex items-start justify-between mb-6">
            <div>
                <h3 class="text-2xl font-black"><?= htmlspecialchars(trim(($b['name_prefix'] ?? '') . ' ' . ($b['first_name'] ?? '') . ' ' . ($b['last_name'] ?? ''))) ?></h3>
                <p class="text-sm opacity-60"><?= htmlspecialchars($b['affiliation'] ?? '') ?></p>
            </div>
            <span id="modal-status-<?= htmlspecialchars($b['id']) ?>" class="badge <?= $badge ?> font-bold text-sm py-3 px-4"><?= htmlspecialchars($b['status']) ?></span>
        </div>

        <div class="divider my-2"></div>

        <!-- Contact -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
            <div>
                <p class="text-xs uppercase tracking-widest font-bold opacity-40 mb-1">Email</p>
                <p class="font-medium"><?= htmlspecialchars($b['email'] ?? '') ?></p>
            </div>
            <div>
                <p class="text-xs uppercase tracking-widest font-bold opacity-40 mb-1">Phone</p>
                <p class="font-medium"><?= htmlspecialchars(($b['phone'] ?? '') ?: '—') ?></p>
            </div>
            <div>
                <p class="text-xs uppercase tracking-widest font-bold opacity-40 mb-1">Submitted</p>
                <p class="font-medium"><?= date('F j, Y \a\t g:i A', strtotime($b['created_at'])) ?></p>
            </div>
            <div>
                <p class="text-xs uppercase tracking-widest font-bold opacity-40 mb-1">Request ID</p>
                <p class="font-mono text-sm"><?= substr($b['id'], 0, 12) ?>…</p>
            </div>
        </div>

        <!-- Visit Schedule -->
        <div class="bg-base-200 rounded-xl p-4 mb-6">
            <p class="text-xs uppercase tracking-widest font-bold opacity-40 mb-3">Requested Visit Schedule</p>
            <?php if (!empty($slots_for)): ?>
                <?php 
                $by_date = [];
                foreach ($slots_for as $sf) { $by_date[$sf['booking_date']][] = $sf['slot']; }
                foreach ($by_date as $date => $sids): ?>
                    <div class="flex items-center gap-3 mb-2">
                        <span class="font-bold text-primary"><?= date('l, F j, Y', strtotime($date)) ?></span>
                    </div>
                    <div class="flex flex-wrap gap-2 mb-3 ml-4">
                        <?php foreach ($sids as $sid): ?>
                            <span class="badge badge-outline badge-sm py-2"><?= htmlspecialchars($slot_labels[$sid] ?? $sid) ?></span>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="opacity-50 text-sm">No slots recorded.</p>
            <?php endif; ?>
        </div>

        <!-- Research Details -->
        <div class="mb-4">
            <p class="text-xs uppercase tracking-widest font-bold opacity-40 mb-2">Research Purpose</p>
            <p class="leading-relaxed"><?= htmlspecialchars(($b['research_purpose'] ?? '') ?: '—') ?></p>
        </div>

        <div class="mb-6">
            <p class="text-xs uppercase tracking-widest font-bold opacity-40 mb-2">Specific Materials Requested</p>
            <?php if ($has_structured_materials): ?>
                <div class="space-y-3">
                    <?php if ($materials_sections['specific'] !== null && $materials_sections['specific'] !== ''): ?>
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider opacity-50 mb-1">Requested by researcher</p>
                            <p class="leading-relaxed whitespace-pre-line"><?= htmlspecialchars($materials_sections['specific']) ?></p>
                        </div>
                    <?php endif; ?>

                    <?php if ($materials_sections['pull'] !== null && $materials_sections['pull'] !== ''): ?>
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider opacity-50 mb-1">Archive map pull list</p>
                            <pre class="text-sm whitespace-pre-wrap bg-base-200 rounded-lg p-3"><?= htmlspecialchars($materials_sections['pull']) ?></pre>
                        </div>
                    <?php endif; ?>

                    <?php if ($materials_sections['additional'] !== null && $materials_sections['additional'] !== ''): ?>
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider opacity-50 mb-1">Additional notes</p>
                            <p class="leading-relaxed whitespace-pre-line"><?= htmlspecialchars($materials_sections['additional']) ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <p class="leading-relaxed whitespace-pre-line"><?= htmlspecialchars(($b['specific_materials'] ?? '') ?: '—') ?></p>
            <?php endif; ?>
        </div>

        <?php if (!empty($b['actioned_at'])): ?>
            <div class="bg-base-200 rounded-xl p-4 mb-6">
                <p class="text-xs uppercase tracking-widest font-bold opacity-40 mb-2">Action Record</p>
                <div class="flex flex-wrap gap-x-6 gap-y-1 text-sm">
                    <span><span class="font-bold"><?= htmlspecialchars($b['status']) ?></span> on <?= date('F j, Y \a\t g:i A', strtotime($b['actioned_at'])) ?></span>
                    <span>by <span class="font-bold"><?= htmlspecialchars($b['actioned_by_name'] ?? 'Unknown') ?></span></span>
                </div>
            </div>
        <?php endif; ?>

        <!-- Note History (Ticket-style thread) -->
        <div class="mb-6">
            <p class="text-xs uppercase tracking-widest font-bold opacity-40 mb-3">Note History</p>
            
            <div id="notes-thread-<?= htmlspecialchars($b['id']) ?>" 
                 class="space-y-3 mb-4 max-h-96 overflow-y-auto bg-base-100 p-3 rounded-lg border border-base-300"
                 hx-get="/admin/bookings/notes/<?= htmlspecialchars($b['id']) ?>"
                 hx-trigger="revealed">
                <!-- Notes will be loaded here via HTMX -->
                <div class="text-xs text-center opacity-50 py-4">Loading notes…</div>
            </div>

            <!-- Add Note Form -->
            <?php if (in_array(Auth::role(), ['super_admin', 'staff_admin'])): ?>
                <form hx-post="/admin/bookings/notes/<?= htmlspecialchars($b['id']) ?>" hx-target="#notes-thread-<?= htmlspecialchars($b['id']) ?>" hx-swap="innerHTML" hx-on::after-request="if (event.detail.successful) this.reset()" class="space-y-2">
                    <?= Auth::csrfField() ?>
                    <div class="flex gap-2 items-center mb-2">
                        <label class="flex items-center gap-2 text-sm">
                            <input type="radio" name="note_type" value="communication" checked class="radio radio-xs"> 
                            <span class="text-sky-700">Communication</span>
                            <span class="text-xs opacity-50">(visible to researcher)</span>
                        </label>
                        <label class="flex items-center gap-2 text-sm">
                            <input type="radio" name="note_type" value="internal" class="radio radio-xs">
                            <span class="text-amber-700">Internal</span>
                            <span class="text-xs opacity-50">(staff only)</span>
                        </label>
                    </div>
                    <textarea name="content" class="textarea textarea-bordered w-full h-20 text-sm" placeholder="Add a note…" required></textarea>
                    <button type="submit" class="btn btn-xs btn-primary">Add Note</button>
                </form>
            <?php else: ?>
                <!-- Researchers see notes in read-only format on their side -->
            <?php endif; ?>
        </div>

        <div class="divider my-2"></div>

        <!-- HTMX swap target (always present so actions work on every page) -->
        <span id="<?= $modal_id ?>-status-sink" class="hidden"></span>

        <!-- Actions -->
        <div class="flex flex-wrap gap-3 justify-end items-center">
            <?php if (($b['status'] === 'PENDING' || $b['status'] === 'SUGGESTED') && in_array(Auth::role(), ['super_admin', 'staff_admin'])): ?>
                <?php
                $bid = htmlspecialchars($b['id']);
                $sink = $modal_id . '-status-sink';
                $csrf = htmlspecialchars(Auth::csrfToken());
                // JS to update both the in-modal badge AND any table badge on the bookings page
                $updateBadge = function($cls, $label) use ($bid, $modal_id) {
                    $js = "var m=document.getElementById('modal-status-{$bid}');m.className='badge {$cls} font-bold text-sm py-3 px-4';m.textContent='{$label}';"
                        . "var t=document.getElementById('status-{$bid}');if(t){t.innerHTML=t.innerHTML.replace(/badge-\\w+/,'$cls').replace(/>\\w+</,'>{$label}<');}"
                        . "document.getElementById('{$modal_id}').close();";
                    return htmlspecialchars($js, ENT_QUOTES, 'UTF-8');
                };
                ?>
                <button class="btn btn-success btn-sm"
                        hx-post="/admin/bookings/approve/<?= $bid ?>"
                        hx-target="#<?= $sink ?>"
                        hx-vals='{"csrf_token":"<?= $csrf ?>"}'
                        hx-on::after-request="<?= $updateBadge('badge-success text-white', 'APPROVED') ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                    Approve
                </button>
                <button class="btn btn-error btn-sm"
                        hx-post="/admin/bookings/deny/<?= $bid ?>"
                        hx-target="#<?= $sink ?>"
                        hx-vals='{"csrf_token":"<?= $csrf ?>"}'
                        hx-on::after-request="<?= $updateBadge('badge-error', 'DENIED') ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    Deny
                </button>
                <div class="dropdown dropdown-top dropdown-end">
                    <button tabindex="0" class="btn btn-info btn-sm btn-outline">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        Suggest Time
                    </button>
                    <div tabindex="0" class="dropdown-content z-[50] card card-compact w-96 shadow-2xl bg-base-100 border border-base-200 mb-2">
                        <div class="card-body">
                            <h4 class="font-bold mb-3 text-sm">Suggest Alternative Date</h4>
                            <form hx-post="/admin/bookings/suggest/<?= $bid ?>"
                                  hx-target="#<?= $sink ?>"
                                  hx-on::before-request="composeSuggest('<?= $bid ?>')"
                                  hx-on::after-request="<?= $updateBadge('badge-info', 'SUGGESTED') ?>">
                                <?= Auth::csrfField() ?>
                                <div class="form-control mb-2">
                                    <label class="label py-0"><span class="label-text text-xs font-bold">Date</span></label>
                                    <input type="date" id="suggest-date-<?= $bid ?>"
                                           class="input input-bordered input-sm w-full"
                                           min="<?= date('Y-m-d') ?>"
                                           onchange="loadSuggestSlots('<?= $bid ?>', this.value)" />
                                </div>
                                <div id="suggest-slots-<?= $bid ?>" class="mb-2 space-y-1 min-h-[20px]">
                                    <p class="text-xs opacity-40 italic">Select a date to see available slots.</p>
                                </div>
                                <div class="form-control mb-3">
                                    <label class="label py-0"><span class="label-text text-xs font-bold">Note <span class="opacity-50 font-normal">(optional)</span></span></label>
                                    <textarea id="suggest-note-<?= $bid ?>" class="textarea textarea-bordered textarea-sm w-full h-16 text-sm" placeholder="Any additional context…"></textarea>
                                </div>
                                <input type="hidden" name="suggestion" id="suggest-suggestion-<?= $bid ?>" />
                                <button type="submit" class="btn btn-info btn-sm w-full">Send Suggestion</button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            <form method="dialog">
                <button class="btn btn-ghost btn-sm">Close</button>
            </form>
        </div>
    </div>
    <form method="dialog" class="modal-backdrop"><button>close</button></form>
</dialog>
