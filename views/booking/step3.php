<div id="step-3">
    <h3 class="text-lg font-semibold mb-2">Research Details</h3>
    <p class="mb-6 text-sm opacity-70">Please provide information about your research request for <?= date('F j, Y', strtotime($booking_date)) ?> (Slots: <?= implode(', ', $slots) ?>).</p>

    <form hx-post="/booking/submit" hx-target="#booking-flow">
        <?= Auth::csrfField() ?>
        <input type="hidden" name="booking_date" value="<?= htmlspecialchars($booking_date) ?>" />
        <?php foreach ($slots as $slot): ?>
            <input type="hidden" name="slots[]" value="<?= htmlspecialchars($slot) ?>" />
        <?php endforeach; ?>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="form-control md:col-span-2">
                <label class="label"><span class="label-text font-bold">Prefix</span></label>
                <select name="name_prefix" class="select select-bordered w-full max-w-xs">
                    <?php $pfx = $profile['name_prefix'] ?? ''; ?>
                    <option value="" <?= $pfx === '' ? 'selected' : '' ?>>— None —</option>
                    <option value="Mr." <?= $pfx === 'Mr.' ? 'selected' : '' ?>>Mr.</option>
                    <option value="Mrs." <?= $pfx === 'Mrs.' ? 'selected' : '' ?>>Mrs.</option>
                    <option value="Ms." <?= $pfx === 'Ms.' ? 'selected' : '' ?>>Ms.</option>
                    <option value="Dr." <?= $pfx === 'Dr.' ? 'selected' : '' ?>>Dr.</option>
                    <option value="Prof." <?= $pfx === 'Prof.' ? 'selected' : '' ?>>Prof.</option>
                    <option value="Rev." <?= $pfx === 'Rev.' ? 'selected' : '' ?>>Rev.</option>
                </select>
            </div>
            <div class="form-control">
                <label class="label"><span class="label-text font-bold">First Name</span></label>
                <input type="text" name="first_name" value="<?= htmlspecialchars($profile['first_name'] ?? '') ?>" required class="input input-bordered w-full" />
            </div>
            <div class="form-control">
                <label class="label"><span class="label-text font-bold">Last Name</span></label>
                <input type="text" name="last_name" value="<?= htmlspecialchars($profile['last_name'] ?? '') ?>" required class="input input-bordered w-full" />
            </div>
            <div class="form-control">
                <label class="label"><span class="label-text font-bold">Email</span></label>
                <input type="email" name="email" value="<?= htmlspecialchars($profile['email'] ?? $_SESSION['user_email'] ?? '') ?>" readonly class="input input-bordered w-full bg-base-200" />
            </div>
            <div class="form-control">
                <label class="label"><span class="label-text font-bold">Phone</span></label>
                <input type="tel" name="phone" value="<?= htmlspecialchars($profile['phone'] ?? '') ?>" class="input input-bordered w-full" placeholder="(555) 000-0000" />
            </div>
        </div>

        <div class="form-control mt-4">
            <label class="label"><span class="label-text">Affiliation (Optional)</span></label>
            <input type="text" name="affiliation" value="<?= htmlspecialchars($profile['affiliation'] ?? '') ?>" class="input input-bordered w-full" placeholder="University, Museum, etc." />
        </div>

        <div class="form-control mt-4">
            <label class="label"><span class="label-text">Research Purpose</span></label>
            <textarea name="research_purpose" required class="textarea textarea-bordered h-24" placeholder="Briefly describe your research goals..."></textarea>
        </div>

        <div class="form-control mt-4">
            <label class="label"><span class="label-text">Specific Materials</span></label>
            <textarea name="specific_materials" required class="textarea textarea-bordered h-24" placeholder="Are there specific collections or boxes you need?"></textarea>
        </div>

        <div class="card-actions justify-between mt-8">
            <button type="button" class="btn btn-ghost" hx-post="/booking/step2" hx-target="#booking-flow" hx-include="[name='booking_date']">Back</button>
            <button type="submit" class="btn btn-primary">
                Submit Request
                <span class="htmx-indicator loading loading-spinner loading-sm"></span>
            </button>
        </div>
    </form>
</div>
