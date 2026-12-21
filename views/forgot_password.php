<div class="max-w-lg w-full mx-auto card bg-base-100 shadow-xl border border-base-200 mt-12">
    <div class="card-body">
        <h2 class="card-title text-2xl mb-2">Reset Your Password</h2>
        <p class="text-sm opacity-70 mb-4">Enter your account email address and we'll send you a one-hour password reset link.</p>

        <?php if (!empty($error)): ?>
            <div class="alert alert-error mb-4 text-sm"><span><?= htmlspecialchars($error) ?></span></div>
        <?php endif; ?>
        <?php if (!empty($success)): ?>
            <div class="alert alert-success mb-4 text-sm"><span><?= htmlspecialchars($success) ?></span></div>
        <?php endif; ?>

        <form action="/forgot-password" method="POST" class="space-y-4">
            <?= Auth::csrfField() ?>
            <div class="form-control">
                <label class="label"><span class="label-text font-semibold">Email Address</span></label>
                <input type="email" name="email" required placeholder="you@example.com" class="input input-bordered w-full" />
            </div>
            <button type="submit" class="btn btn-primary w-full">Send Reset Link</button>
        </form>

        <div class="mt-4 text-center">
            <a href="/login" class="link link-hover text-sm">Back to Sign In</a>
        </div>
    </div>
</div>
