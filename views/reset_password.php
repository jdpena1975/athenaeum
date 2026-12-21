<div class="max-w-lg w-full mx-auto card bg-base-100 shadow-xl border border-base-200 mt-12">
    <div class="card-body">
        <h2 class="card-title text-2xl mb-2">Choose a New Password</h2>

        <?php if (!empty($error)): ?>
            <div class="alert alert-error mb-4 text-sm"><span><?= htmlspecialchars($error) ?></span></div>
        <?php endif; ?>

        <?php if (!empty($valid)): ?>
        <form action="/reset-password" method="POST" class="space-y-4">
            <?= Auth::csrfField() ?>
            <input type="hidden" name="token" value="<?= htmlspecialchars($token ?? '') ?>" />
            <div class="form-control">
                <label class="label"><span class="label-text font-semibold">New Password</span></label>
                <input type="password" name="password" required minlength="<?= (int)($password_policy['min_length'] ?? 8) ?>" class="input input-bordered w-full" />
            </div>
            <div class="form-control">
                <label class="label"><span class="label-text font-semibold">Confirm New Password</span></label>
                <input type="password" name="password_confirm" required minlength="<?= (int)($password_policy['min_length'] ?? 8) ?>" class="input input-bordered w-full" />
            </div>
            <button type="submit" class="btn btn-primary w-full">Update Password</button>
        </form>
        <?php endif; ?>

        <div class="mt-4 text-center">
            <a href="/login" class="link link-hover text-sm">Back to Sign In</a>
        </div>
    </div>
</div>
