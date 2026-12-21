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

<div class="max-w-2xl mx-auto py-12 px-4">
    <div class="card bg-base-100 shadow-2xl border border-base-200 overflow-hidden">
        <div class="bg-secondary p-8 text-secondary-content">
            <h2 class="text-3xl font-black tracking-tight">Create Your Account</h2>
            <p class="opacity-80">Please provide your details to register as a researcher.</p>
        </div>
        
        <div class="card-body p-8">
            <form action="/register" method="POST" class="space-y-5">
                <?= Auth::csrfField() ?>

                <?php if (isset($error)): ?>
                    <div class="alert alert-error text-sm">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        <span><?= htmlspecialchars($error) ?></span>
                    </div>
                <?php endif; ?>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="form-control md:col-span-2">
                        <label class="label"><span class="label-text font-bold">Prefix</span></label>
                        <select name="name_prefix" class="select select-bordered w-full max-w-xs">
                            <option value="" <?= (($old['name_prefix'] ?? '') === '') ? 'selected' : '' ?>>— None —</option>
                            <option value="Mr." <?= (($old['name_prefix'] ?? '') === 'Mr.') ? 'selected' : '' ?>>Mr.</option>
                            <option value="Mrs." <?= (($old['name_prefix'] ?? '') === 'Mrs.') ? 'selected' : '' ?>>Mrs.</option>
                            <option value="Ms." <?= (($old['name_prefix'] ?? '') === 'Ms.') ? 'selected' : '' ?>>Ms.</option>
                            <option value="Dr." <?= (($old['name_prefix'] ?? '') === 'Dr.') ? 'selected' : '' ?>>Dr.</option>
                            <option value="Prof." <?= (($old['name_prefix'] ?? '') === 'Prof.') ? 'selected' : '' ?>>Prof.</option>
                            <option value="Rev." <?= (($old['name_prefix'] ?? '') === 'Rev.') ? 'selected' : '' ?>>Rev.</option>
                        </select>
                    </div>
                    <div class="form-control">
                        <label class="label"><span class="label-text font-bold">First Name <span class="text-error">*</span></span></label>
                        <input type="text" name="first_name" value="<?= htmlspecialchars($old['first_name'] ?? '') ?>" class="input input-bordered w-full" placeholder="Juan" required />
                    </div>
                    <div class="form-control">
                        <label class="label"><span class="label-text font-bold">Last Name <span class="text-error">*</span></span></label>
                        <input type="text" name="last_name" value="<?= htmlspecialchars($old['last_name'] ?? '') ?>" class="input input-bordered w-full" placeholder="de la Cruz" required />
                    </div>
                </div>

                <div class="form-control">
                    <label class="label"><span class="label-text font-bold">Email Address <span class="text-error">*</span></span></label>
                    <input type="email" name="email" value="<?= htmlspecialchars($old['email'] ?? '') ?>" class="input input-bordered w-full" placeholder="juan@example.com" required />
                </div>

                <div class="form-control">
                    <label class="label"><span class="label-text font-bold">Phone Number <span class="text-error">*</span></span></label>
                    <input type="tel" name="phone" value="<?= htmlspecialchars($old['phone'] ?? '') ?>" class="input input-bordered w-full" placeholder="(956) 555-0100" required />
                </div>

                <div class="form-control">
                    <label class="label"><span class="label-text font-bold">Affiliation / Organization</span></label>
                    <input type="text" name="affiliation" value="<?= htmlspecialchars($old['affiliation'] ?? '') ?>" class="input input-bordered w-full" placeholder="University, Museum, Independent Researcher, etc." />
                    <label class="label"><span class="label-text-alt opacity-50">Optional — helps our archivists prepare for your visit.</span></label>
                </div>

                <div class="divider text-xs opacity-50">Account Security</div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="form-control">
                        <label class="label"><span class="label-text font-bold">Password <span class="text-error">*</span></span></label>
                        <input type="password" name="password" id="register_password" class="input input-bordered w-full" placeholder="••••••••" required minlength="<?= $min_length ?>" />
                        <label class="label"><span class="label-text-alt opacity-50">Password requirements are set by admin policy.</span></label>
                        <ul id="register-password-rules" class="text-xs space-y-1 mt-1" data-min-length="<?= $min_length ?>" data-require-uppercase="<?= !empty($policy['require_uppercase']) ? '1' : '0' ?>" data-require-lowercase="<?= !empty($policy['require_lowercase']) ? '1' : '0' ?>" data-require-number="<?= !empty($policy['require_number']) ? '1' : '0' ?>" data-require-symbol="<?= !empty($policy['require_symbol']) ? '1' : '0' ?>">
                            <li data-rule="min_length" class="opacity-70">At least <?= $min_length ?> characters</li>
                            <?php if (!empty($policy['require_uppercase'])): ?><li data-rule="uppercase" class="opacity-70">At least one uppercase letter (A-Z)</li><?php endif; ?>
                            <?php if (!empty($policy['require_lowercase'])): ?><li data-rule="lowercase" class="opacity-70">At least one lowercase letter (a-z)</li><?php endif; ?>
                            <?php if (!empty($policy['require_number'])): ?><li data-rule="number" class="opacity-70">At least one number (0-9)</li><?php endif; ?>
                            <?php if (!empty($policy['require_symbol'])): ?><li data-rule="symbol" class="opacity-70">At least one symbol (e.g. ! @ #)</li><?php endif; ?>
                        </ul>
                    </div>
                    <div class="form-control">
                        <label class="label"><span class="label-text font-bold">Confirm Password <span class="text-error">*</span></span></label>
                        <input type="password" name="password_confirm" id="register_password_confirm" class="input input-bordered w-full" placeholder="••••••••" required minlength="<?= $min_length ?>" />
                        <label class="label"><span id="register-confirm-hint" class="label-text-alt opacity-50">Passwords must match.</span></label>
                    </div>
                </div>

                <div class="card-actions mt-6">
                    <button type="submit" class="btn btn-primary w-full shadow-lg shadow-primary/20">
                        Create Account & Start Booking
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 ml-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" /></svg>
                    </button>
                </div>

                <div class="card-actions mt-2">
                    <a href="/login" class="btn btn-outline w-full">
                        I Already Have an Account
                    </a>
                </div>

                <div class="text-center mt-4 text-sm opacity-60">
                    Already have an account? <a href="/login" class="link link-primary font-bold">Login Here</a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(() => {
    const passwordInput = document.getElementById('register_password');
    const confirmInput = document.getElementById('register_password_confirm');
    const rules = document.getElementById('register-password-rules');
    const confirmHint = document.getElementById('register-confirm-hint');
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
