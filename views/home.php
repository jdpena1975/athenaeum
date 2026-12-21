<?php
    $day_names = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
    $open_days = json_decode($settings['open_days'] ?? '[1,2,3,4,5]', true) ?: [1,2,3,4,5];
    sort($open_days);
    $slots = json_decode($settings['booking_slots_json'] ?? '[]', true) ?: [];
    $first_day = $day_names[$open_days[0]] ?? '';
    $last_day = $day_names[$open_days[count($open_days) - 1]] ?? '';
    $day_range = (count($open_days) === 1) ? $first_day : $first_day . ' - ' . $last_day;

    $hours = '';
    if ($slots) {
        $all_times = array_filter(array_column($slots, 'time'));
        if ($all_times) {
            $parts_first = explode(' - ', reset($all_times));
            $parts_last = explode(' - ', end($all_times));
            $hours = trim($parts_first[0] ?? '') . ' - ' . trim($parts_last[1] ?? $parts_last[0] ?? '');
        }
    }
?>

<section class="relative min-h-screen overflow-hidden flex items-center px-4 pt-24 pb-24 md:pt-28 md:pb-28">
    <div class="absolute inset-0 z-0">
        <img src="<?= htmlspecialchars($settings['hero_image_url'] ?? 'https://images.unsplash.com/photo-1507842217343-583bb7270b66?auto=format&fit=crop&q=80&w=2000') ?>"
             alt="Museum background"
             class="h-full w-full object-cover" />
        <div class="absolute inset-0 bg-[linear-gradient(180deg,rgba(20,20,19,0.72)_0%,rgba(20,20,19,0.46)_34%,rgba(20,20,19,0.7)_100%)]"></div>
        <div class="absolute inset-0 bg-[radial-gradient(circle_at_top_left,rgba(201,100,66,0.22),transparent_30%),radial-gradient(circle_at_bottom_right,rgba(217,119,87,0.16),transparent_28%)]"></div>
    </div>

    <div class="container mx-auto relative z-10">
        <div class="max-w-3xl mx-auto animate-rise">
            <div class="hero-manifesto rounded-[2rem] p-8 md:p-12">
                <p class="mb-4 text-xs uppercase tracking-[0.22em] text-[#5e5d59]">Archive Research Portal</p>
                <h1 class="text-[2.9rem] md:text-[5.25rem] leading-[1.08] max-w-3xl mb-6">
                    <?= htmlspecialchars($settings['hero_title'] ?? 'Archive Your History') ?>
                </h1>
                <p class="text-lg md:text-[1.35rem] leading-relaxed text-[#5e5d59] max-w-2xl mb-8">
                    <?= htmlspecialchars($settings['hero_description'] ?? 'Connect with history through a dedicated, personalized research experience.') ?>
                </p>

                <?php if (($settings['internal_use_only'] ?? '0') === '1'): ?>
                    <div class="rounded-2xl border border-amber-300 bg-amber-50/90 p-5 mb-8 text-amber-950">
                        <div class="text-xs font-bold uppercase tracking-wider mb-1">Notice</div>
                        <p class="text-sm leading-relaxed"><?= nl2br(htmlspecialchars($settings['internal_use_notice'] ?? 'Public online booking is currently paused. Please contact the archives directly to schedule a research visit.')) ?></p>
                        <?php
                        $contactBits = array_filter([
                            trim((string)($settings['institution_phone'] ?? '')),
                            trim((string)($settings['institution_email'] ?? '')),
                        ]);
                        if (!empty($contactBits)): ?>
                            <p class="text-xs font-semibold mt-2"><?= htmlspecialchars(implode(' · ', $contactBits)) ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="flex flex-wrap gap-3 mb-10">
                        <a href="/login" class="btn btn-primary btn-lg px-8">Staff Sign In</a>
                    </div>
                <?php else: ?>
                    <div class="flex flex-wrap gap-3 mb-10">
                        <a href="/policies" class="btn btn-primary btn-lg px-8">Begin Booking</a>
                        <a href="/login" class="btn btn-secondary btn-lg px-8">Sign In</a>
                    </div>
                <?php endif; ?>

                <div class="grid gap-4 md:grid-cols-3">
                    <div class="hero-detail-card">
                        <div class="hero-detail-label">Open</div>
                        <div class="hero-detail-value"><?= htmlspecialchars($day_range) ?><?= $hours ? ' / ' . htmlspecialchars($hours) : '' ?></div>
                    </div>
                    <div class="hero-detail-card">
                        <div class="hero-detail-label">Lead Time</div>
                        <div class="hero-detail-value"><?= htmlspecialchars($settings['lead_time_days'] ?? '10') ?> business days</div>
                    </div>
                    <div class="hero-detail-card">
                        <?php
                        $contactCard = array_filter([
                            trim((string)($settings['institution_address'] ?? '')),
                            trim((string)($settings['institution_phone'] ?? '')),
                            trim((string)($settings['institution_email'] ?? '')),
                        ]);
                        ?>
                        <?php if (!empty($contactCard)): ?>
                            <div class="hero-detail-label">Contact</div>
                            <div class="hero-detail-value text-sm"><?= htmlspecialchars(implode(' · ', $contactCard)) ?></div>
                        <?php else: ?>
                            <div class="hero-detail-label">Experience</div>
                            <div class="hero-detail-value">Request tracking, policy review, and archive guidance</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
@keyframes rise {
    from {
        opacity: 0;
        transform: translateY(22px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.animate-rise {
    animation: rise 0.7s ease-out both;
}

.animate-rise-delayed {
    animation: rise 0.9s ease-out both;
}

.hero-manifesto {
    background: rgba(250, 249, 245, 0.94);
    border: 1px solid #f0eee6;
    box-shadow: rgba(0, 0, 0, 0.08) 0 16px 56px;
    backdrop-filter: blur(10px);
}

.hero-detail-card {
    background: #f5f4ed;
    border: 1px solid #e8e6dc;
    border-radius: 1rem;
    padding: 1rem;
}

.hero-detail-label {
    font-size: 0.72rem;
    letter-spacing: 0.16em;
    text-transform: uppercase;
    color: #87867f;
    margin-bottom: 0.35rem;
}

.hero-detail-value {
    color: #3d3d3a;
    line-height: 1.55;
}


@media (max-width: 767px) {
    .hero-manifesto,
    .hero-aside {
        padding: 1.5rem;
    }
}
</style>
