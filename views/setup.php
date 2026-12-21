<?php
$policy = $password_policy ?? [
    'min_length' => 8,
    'require_uppercase' => false,
    'require_lowercase' => false,
    'require_number' => false,
    'require_symbol' => false,
];
$min_length = max(1, (int)($policy['min_length'] ?? 8));
?>

<div class="max-w-5xl mx-auto py-12 px-4">
    <div class="flex flex-col lg:flex-row gap-8 items-start">

        <!-- Left: Welcome panel -->
        <div class="lg:w-1/2 space-y-6">
            <div>
                <div class="badge badge-primary badge-outline mb-3">First-Time Setup</div>
                <h1 class="text-4xl font-black tracking-tight leading-tight">Welcome to<br>Athenaeum</h1>
                <p class="mt-3 text-base-content/70 text-lg">A self-contained research visit booking system for archives and special collections.</p>
            </div>

            <div class="divider"></div>

            <div class="space-y-4">
                <h2 class="font-bold text-base uppercase tracking-widest opacity-50 text-sm">Getting Started</h2>

                <div class="flex gap-4 items-start">
                    <div class="flex-shrink-0 w-8 h-8 rounded-full bg-primary text-primary-content flex items-center justify-center font-black text-sm">1</div>
                    <div>
                        <p class="font-semibold">Create your Super Admin account</p>
                        <p class="text-sm opacity-60">This is the primary administrator. Use a real email address — it will be used for system notifications.</p>
                    </div>
                </div>

                <div class="flex gap-4 items-start">
                    <div class="flex-shrink-0 w-8 h-8 rounded-full bg-base-300 text-base-content flex items-center justify-center font-black text-sm">2</div>
                    <div>
                        <p class="font-semibold">Configure your site settings</p>
                        <p class="text-sm opacity-60">Set the site name, operating hours, open days, booking sessions (e.g. Morning / Afternoon), and lead time for appointments.</p>
                    </div>
                </div>

                <div class="flex gap-4 items-start">
                    <div class="flex-shrink-0 w-8 h-8 rounded-full bg-base-300 text-base-content flex items-center justify-center font-black text-sm">3</div>
                    <div>
                        <p class="font-semibold">Review and customize your policies</p>
                        <p class="text-sm opacity-60">Researchers must accept your archive policies before registering. Edit them under Settings to reflect your institution.</p>
                    </div>
                </div>

                <div class="flex gap-4 items-start">
                    <div class="flex-shrink-0 w-8 h-8 rounded-full bg-base-300 text-base-content flex items-center justify-center font-black text-sm">4</div>
                    <div>
                        <p class="font-semibold">Share the public URL with researchers</p>
                        <p class="text-sm opacity-60">Researchers register and book sessions through the public-facing site. No admin access needed on their end.</p>
                    </div>
                </div>
            </div>

            <div class="alert bg-base-200 border-base-300 text-sm">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 flex-shrink-0 opacity-60" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                <span class="opacity-70">Demo data has been pre-loaded so you can explore the system. You can remove it any time from <strong>Admin &rsaquo; Settings</strong>.</span>
            </div>
        </div>

        <!-- Right: Account creation form -->
        <div class="lg:w-1/2 w-full">
            <div class="card bg-base-100 shadow-2xl border border-base-200 overflow-hidden">
                <div class="bg-primary p-8 text-primary-content">
                    <h2 class="text-2xl font-black tracking-tight">Create Admin Account</h2>
                    <p class="opacity-80 text-sm mt-1">This will be the first Super Admin for the system.</p>
                </div>

                <div class="card-body p-8">
                    <form action="/setup" method="POST" class="space-y-6">
                        <?= Auth::csrfField() ?>

                        <?php if (isset($error)): ?>
                            <div class="alert alert-error text-sm">
                                <span><?= htmlspecialchars($error) ?></span>
                            </div>
                        <?php endif; ?>

                        <div class="grid grid-cols-2 gap-4">
                            <div class="form-control">
                                <label class="label"><span class="label-text font-bold">First Name</span></label>
                                <input type="text" name="first_name" class="input input-bordered w-full" placeholder="Jane" required />
                            </div>
                            <div class="form-control">
                                <label class="label"><span class="label-text font-bold">Last Name</span></label>
                                <input type="text" name="last_name" class="input input-bordered w-full" placeholder="Smith" required />
                            </div>
                        </div>

                        <div class="form-control">
                            <label class="label"><span class="label-text font-bold">Email Address</span></label>
                            <input type="email" name="email" class="input input-bordered w-full" placeholder="admin@example.com" required />
                        </div>

                        <div class="form-control">
                            <label class="label"><span class="label-text font-bold">Password</span></label>
                            <input type="password" name="password" id="password" class="input input-bordered w-full" placeholder="••••••••" required minlength="<?= $min_length ?>" />
                            <label class="label"><span class="label-text-alt opacity-50">Password requirements are set by admin policy.</span></label>
                            <ul id="setup-password-rules" class="text-xs space-y-1 mt-1" data-min-length="<?= $min_length ?>" data-require-uppercase="<?= !empty($policy['require_uppercase']) ? '1' : '0' ?>" data-require-lowercase="<?= !empty($policy['require_lowercase']) ? '1' : '0' ?>" data-require-number="<?= !empty($policy['require_number']) ? '1' : '0' ?>" data-require-symbol="<?= !empty($policy['require_symbol']) ? '1' : '0' ?>">
                                <li data-rule="min_length" class="opacity-70">At least <?= $min_length ?> characters</li>
                                <?php if (!empty($policy['require_uppercase'])): ?><li data-rule="uppercase" class="opacity-70">At least one uppercase letter (A-Z)</li><?php endif; ?>
                                <?php if (!empty($policy['require_lowercase'])): ?><li data-rule="lowercase" class="opacity-70">At least one lowercase letter (a-z)</li><?php endif; ?>
                                <?php if (!empty($policy['require_number'])): ?><li data-rule="number" class="opacity-70">At least one number (0-9)</li><?php endif; ?>
                                <?php if (!empty($policy['require_symbol'])): ?><li data-rule="symbol" class="opacity-70">At least one symbol (e.g. ! @ #)</li><?php endif; ?>
                            </ul>
                        </div>

                        <div class="form-control">
                            <label class="label"><span class="label-text font-bold">Confirm Password</span></label>
                            <input type="password" name="password_confirm" id="password_confirm" class="input input-bordered w-full" placeholder="••••••••" required minlength="<?= $min_length ?>" />
                            <label class="label"><span id="setup-confirm-hint" class="label-text-alt opacity-50">Passwords must match.</span></label>
                        </div>

                        <div class="card-actions mt-2">
                            <button type="submit" class="btn btn-primary w-full shadow-lg shadow-primary/20">
                                Create Admin Account &amp; Continue
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    </div>
</div>

<script>
(() => {
    const passwordInput = document.getElementById('password');
    const confirmInput = document.getElementById('password_confirm');
    const rules = document.getElementById('setup-password-rules');
    const confirmHint = document.getElementById('setup-confirm-hint');
    if (!passwordInput || !confirmInput || !rules) return;

    const minLength = parseInt(rules.dataset.minLength || '8', 10);
    const requireUpper = rules.dataset.requireUppercase === '1';
    const requireLower = rules.dataset.requireLowercase === '1';
    const requireNumber = rules.dataset.requireNumber === '1';
    const requireSymbol = rules.dataset.requireSymbol === '1';

    const checks = {
        min_length: (value) => value.length >= minLength,
        uppercase: (value) => /[A-Z]/.test(value),
        lowercase: (value) => /[a-z]/.test(value),
        number: (value) => /\d/.test(value),
        symbol: (value) => /[^A-Za-z0-9]/.test(value),
    };

    function setRuleState(ruleName, ok) {
        const item = rules.querySelector(`[data-rule="${ruleName}"]`);
        if (!item) return;
        item.classList.toggle('text-success', ok);
        item.classList.toggle('opacity-70', !ok);
    }

    function validatePassword() {
        const value = passwordInput.value;
        const failures = [];

        const minOk = checks.min_length(value);
        setRuleState('min_length', minOk);
        if (!minOk) failures.push(`at least ${minLength} characters`);

        if (requireUpper) {
            const ok = checks.uppercase(value);
            setRuleState('uppercase', ok);
            if (!ok) failures.push('an uppercase letter');
        }
        if (requireLower) {
            const ok = checks.lowercase(value);
            setRuleState('lowercase', ok);
            if (!ok) failures.push('a lowercase letter');
        }
        if (requireNumber) {
            const ok = checks.number(value);
            setRuleState('number', ok);
            if (!ok) failures.push('a number');
        }
        if (requireSymbol) {
            const ok = checks.symbol(value);
            setRuleState('symbol', ok);
            if (!ok) failures.push('a symbol');
        }

        passwordInput.setCustomValidity(failures.length ? `Password must include ${failures.join(', ')}.` : '');
    }

    function validateConfirm() {
        if (confirmInput.value && confirmInput.value !== passwordInput.value) {
            confirmInput.setCustomValidity('Passwords do not match');
            if (confirmHint) {
                confirmHint.textContent = 'Passwords do not match.';
                confirmHint.classList.add('text-error');
            }
            return;
        }

        confirmInput.setCustomValidity('');
        if (confirmHint) {
            confirmHint.textContent = 'Passwords must match.';
            confirmHint.classList.remove('text-error');
        }
    }

    passwordInput.addEventListener('input', () => {
        validatePassword();
        validateConfirm();
    });
    confirmInput.addEventListener('input', validateConfirm);

    validatePassword();
    validateConfirm();
})();
</script>
