<div id="step-2">
    <h3 class="text-lg font-semibold mb-2">Select Time Slots for <?= date('F j, Y', strtotime($booking_date)) ?></h3>
    <p class="mb-6 text-sm opacity-70">You can select one or more research slots. Each slot represents a 4-hour window.</p>

    <?php if (isset($error)): ?>
        <div class="alert alert-error mb-4">
            <span><?= htmlspecialchars($error) ?></span>
        </div>
    <?php endif; ?>

    <form hx-post="/booking/step3" hx-target="#booking-flow">
        <?= Auth::csrfField() ?>
        <input type="hidden" name="booking_date" value="<?= htmlspecialchars($booking_date) ?>" />
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <?php 
            $dynamic_slots = json_decode($settings['booking_slots_json'] ?? '[]', true);
            if (empty($dynamic_slots)) {
                $dynamic_slots = [
                    ['id' => 'A', 'label' => 'Morning Session', 'time' => '08:00 AM - 12:00 PM'],
                    ['id' => 'B', 'label' => 'Late Morning', 'time' => '10:00 AM - 02:00 PM'],
                    ['id' => 'C', 'label' => 'Early Afternoon', 'time' => '12:00 PM - 04:00 PM'],
                    ['id' => 'D', 'label' => 'Late Afternoon', 'time' => '01:00 PM - 05:00 PM']
                ];
            }
            foreach ($dynamic_slots as $slot): 
                $id = $slot['id'];
                $label = $slot['label'] . ' (' . ($slot['time'] ?? '') . ')';
                $is_taken = in_array($id, $taken_slots);
            ?>
                <label class="label cursor-pointer p-4 border rounded-xl hover:bg-base-200 transition-all <?= $is_taken ? 'opacity-50 cursor-not-allowed bg-base-200' : 'hover:border-primary border-base-300' ?>">
                    <div class="flex flex-col">
                        <span class="label-text font-bold text-primary"><?= htmlspecialchars($slot['label']) ?></span>
                        <span class="text-xs opacity-60"><?= htmlspecialchars($slot['time'] ?? '') ?></span>
                    </div>
                    <input type="checkbox" name="slots[]" value="<?= $id ?>" class="checkbox checkbox-primary" <?= $is_taken ? 'disabled' : '' ?> />
                </label>
            <?php endforeach; ?>
        </div>

        <div class="card-actions justify-between mt-8">
            <button type="button" class="btn btn-ghost" hx-get="/booking/step1" hx-target="#booking-flow">Back</button>
            <button type="submit" class="btn btn-primary">
                Next: Research Details
                <span class="htmx-indicator loading loading-spinner loading-sm"></span>
            </button>
        </div>
    </form>
</div>
