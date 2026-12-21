<div id="step-1">
    <?php if (isset($error)): ?>
        <div class="alert alert-warning mb-4 py-2">
            <span><?= htmlspecialchars($error) ?></span>
        </div>
    <?php endif; ?>

    <p class="mb-4 text-sm opacity-70">Step 1: Select a date for your visit. Note that we require at least <?= htmlspecialchars($settings['lead_time_days'] ?? '10') ?> business days notice.</p>
    
    <form hx-post="/booking/step2" hx-target="#booking-flow" hx-swap="innerHTML">
        <?= Auth::csrfField() ?>
        <div class="form-control">
            <label class="label"><span class="label-text">Desired Booking Date</span></label>
            <input type="date" name="booking_date" 
                   value="<?= htmlspecialchars($selected_date ?? date('Y-m-d', strtotime('+' . ($settings['lead_time_days'] ?? 10) . ' days'))) ?>"
                   min="<?= date('Y-m-d', strtotime('+' . ($settings['lead_time_days'] ?? 10) . ' days')) ?>"
                   class="input input-bordered w-full" required />
        </div>

        <div class="card-actions justify-end mt-8">
            <button type="submit" class="btn btn-primary">
                Next: Select Slots
                <span class="htmx-indicator loading loading-spinner loading-sm"></span>
            </button>
        </div>
    </form>
</div>
