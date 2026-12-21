<div class="max-w-6xl mx-auto py-10 px-4 mt-4">
    <!-- Dashboard Header -->
    <div class="flex flex-col md:flex-row justify-between items-end mb-12 gap-6">
        <div>
            <h2 class="text-4xl font-black tracking-tight mb-2">Welcome back, <?= htmlspecialchars($user_name) ?>!</h2>
            <p class="text-lg opacity-70 font-medium text-primary">Your Research Portal</p>
        </div>
        <a href="/booking/request" class="btn btn-primary shadow-xl shadow-primary/20 rounded-full px-8">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
            New Reservation
        </a>
    </div>

    <!-- Reservations List -->
    <div class="space-y-6">
        <h3 class="text-xl font-bold border-b pb-4 border-base-300">Your Reservation Requests</h3>
        
        <?php if (empty($bookings)): ?>
            <div class="card bg-base-200 border-2 border-dashed border-base-300">
                <div class="card-body items-center text-center p-12">
                    <div class="bg-base-100 p-4 rounded-full mb-4">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-12 w-12 opacity-20" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                    </div>
                    <h4 class="text-lg font-bold opacity-60">No reservations found.</h4>
                    <p class="max-w-xs opacity-50 mb-6 text-sm">You haven't requested any research sessions yet. Ready to start your journey?</p>
                    <a href="/booking/request" class="btn btn-primary btn-sm">Make Your First Request</a>
                </div>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 gap-4">
                <?php foreach ($bookings as $b): ?>
                    <div class="card bg-base-100 border border-base-200 shadow-sm hover:shadow-md transition-shadow overflow-hidden">
                        <div class="p-6 md:p-8 flex flex-col md:flex-row justify-between items-center gap-6">
                            <div class="flex items-center gap-6">
                                <div class="bg-primary/10 p-4 rounded-2xl text-primary font-black text-center min-w-[80px]">
                                    <span class="block text-xs uppercase tracking-widest opacity-60 mb-1">Created</span>
                                    <span class="text-2xl"><?= date('M j', strtotime($b['created_at'])) ?></span>
                                </div>
                                <div>
                                    <div class="flex items-center gap-3 mb-2">
                                        <span class="text-xs uppercase tracking-widest font-black opacity-50">Status</span>
                                        <?php 
                                        $statusClass = [
                                            'PENDING' => 'badge-warning text-white',
                                            'APPROVED' => 'badge-success text-white',
                                            'DENIED' => 'badge-error',
                                            'SUGGESTED' => 'badge-info',
                                            'CANCELLED' => 'badge-ghost opacity-50'
                                        ][$b['status']] ?? 'badge-ghost';
                                        ?>
                                        <span class="badge <?= $statusClass ?> font-bold text-[10px]"><?= $b['status'] ?></span>
                                    </div>
                                    <h4 class="text-xl font-bold"><?= htmlspecialchars($b['research_purpose'] ?: 'Research Visit') ?></h4>
                                    <p class="text-sm opacity-60 font-medium">Request ID: <span class="font-mono"><?= substr($b['id'], 0, 8) ?></span></p>
                                </div>
                            </div>
                            
                            <div class="flex items-center gap-3">
                                <?php if ($b['status'] !== 'CANCELLED' && $b['status'] !== 'DENIED'): ?>
                                    <div class="dropdown dropdown-end">
                                        <button tabindex="0" class="btn btn-outline btn-sm">Request Modification</button>
                                        <div tabindex="0" class="dropdown-content z-[30] card card-compact w-72 p-4 shadow-2xl bg-base-100 border border-base-200 mt-2">
                                            <div class="card-body">
                                                <h4 class="font-bold mb-2">How can we help?</h4>
                                                <form hx-post="/researcher/modify/<?= $b['id'] ?>" hx-swap="outerHTML">
                                                    <?= Auth::csrfField() ?>
                                                    <textarea name="note" class="textarea textarea-bordered w-full h-24 mb-4 text-xs" placeholder="Describe the change you need..."></textarea>
                                                    <button type="submit" class="btn btn-primary btn-xs w-full">Send Request</button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                    <button class="btn btn-outline btn-sm btn-error" 
                                            hx-post="/researcher/cancel/<?= $b['id'] ?>" 
                                            hx-confirm="Are you sure you want to cancel this reservation request?"
                                            hx-target="closest .card"
                                            hx-swap="outerHTML"
                                            hx-vals='{"csrf_token":"<?= htmlspecialchars(Auth::csrfToken()) ?>"}'>
                                        Cancel
                                    </button>
                                <?php endif; ?>
                                <button class="btn btn-ghost btn-sm" onclick="document.getElementById('detail-<?= substr($b['id'],0,8) ?>').showModal()">Details</button>
                            </div>
                        </div>
                    </div>
                    <dialog id="detail-<?= substr($b['id'],0,8) ?>" class="modal">
                        <div class="modal-box max-w-2xl">
                            <form method="dialog"><button class="btn btn-sm btn-circle btn-ghost absolute right-4 top-4">✕</button></form>
                            <h3 class="text-2xl font-black mb-6">Request Details</h3>
                            <?php
                                $slots_for = $booking_slots[$b['id']] ?? [];
                                $slot_config = json_decode(Flight::getSettings()['booking_slots_json'] ?? '[]', true) ?: [];
                                $slot_map = [];
                                foreach ($slot_config as $sc) { $slot_map[$sc['id']] = $sc['label'] . ' (' . ($sc['time'] ?? '') . ')'; }
                            ?>
                            <?php if (!empty($slots_for)): ?>
                            <div class="mb-4">
                                <p class="text-xs opacity-50 uppercase font-black mb-2">Visit Schedule</p>
                                <?php foreach ($slots_for as $sl): ?>
                                    <div class="badge badge-outline mr-1 mb-1"><?= date('M j, Y', strtotime($sl['booking_date'])) ?> — <?= htmlspecialchars($slot_map[$sl['slot']] ?? $sl['slot']) ?></div>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <p class="text-xs opacity-50 uppercase font-black mb-2">Purpose</p>
                                    <p class="font-medium"><?= htmlspecialchars($b['research_purpose'] ?: 'N/A') ?></p>
                                </div>
                                <div>
                                    <p class="text-xs opacity-50 uppercase font-black mb-2">Materials</p>
                                    <p class="font-medium"><?= htmlspecialchars($b['specific_materials'] ?: 'N/A') ?></p>
                                </div>
                                <?php $public_notes = array_filter($booking_notes_map[$b['id']] ?? [], static function ($note) {
                                    return in_array(($note['note_type'] ?? ''), ['communication', 'researcher'], true);
                                }); if (!empty($public_notes)): ?>
                                    <div class="col-span-2">
                                        <p class="text-xs opacity-50 uppercase font-black mb-2">Messages from Staff</p>
                                        <div class="space-y-2">
                                            <?php foreach ($public_notes as $n): ?>
                                                <div class="bg-base-200 p-3 rounded-xl border-l-4 border-primary">
                                                    <p class="italic text-sm"><?= nl2br(htmlspecialchars($n['content'])) ?></p>
                                                    <p class="text-xs opacity-50 mt-1"><?= htmlspecialchars($n['author_name']) ?> &mdash; <?= date('M j, Y g:i A', strtotime($n['created_at'])) ?></p>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                <div class="col-span-2">
                                    <p class="text-xs opacity-50 uppercase font-black mb-3">Communication History</p>
                                    <div id="researcher-notes-<?= htmlspecialchars($b['id']) ?>" 
                                         class="space-y-2 mb-4 max-h-80 overflow-y-auto bg-base-100 p-3 rounded-lg border border-base-300"
                                         hx-get="/researcher/bookings/notes/<?= htmlspecialchars($b['id']) ?>"
                                         hx-trigger="revealed">
                                        <div class="text-xs text-center opacity-50 py-4">Loading notes…</div>
                                    </div>
                                    <form hx-post="/researcher/bookings/notes/<?= htmlspecialchars($b['id']) ?>" hx-target="#researcher-notes-<?= htmlspecialchars($b['id']) ?>" hx-swap="innerHTML" hx-on::after-request="if (event.detail.successful) this.reset()" class="space-y-2">
                                        <?= Auth::csrfField() ?>
                                        <textarea name="content" class="textarea textarea-bordered w-full h-16 text-sm" placeholder="Add a note about this visit…" required></textarea>
                                        <button type="submit" class="btn btn-xs btn-primary">Add Note</button>
                                    </form>
                                </div>
                                <?php if (!empty($b['actioned_at'])): ?>
                                    <div class="col-span-2">
                                        <p class="text-xs opacity-50 uppercase font-black mb-1">Status Updated</p>
                                        <p class="text-sm"><span class="font-bold"><?= htmlspecialchars($b['status']) ?></span> on <?= date('F j, Y \a\t g:i A', strtotime($b['actioned_at'])) ?> by <?= htmlspecialchars($b['actioned_by_name'] ?? 'Staff') ?></p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <form method="dialog" class="modal-backdrop"><button>close</button></form>
                    </dialog>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
