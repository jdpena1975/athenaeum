<div class="max-w-2xl w-full mx-auto card bg-base-100 shadow-xl border border-base-200 mt-12">
    <div class="card-body">
        <h2 class="card-title text-2xl mb-4">Sign In</h2>
        
        <?php 
        $login_reason = Flight::request()->query->reason ?? '';
        if ($login_reason === 'expired'): ?>
            <div class="alert alert-warning mb-4">
                <svg xmlns="http://www.w3.org/2000/svg" class="stroke-current shrink-0 h-6 w-6" fill="none" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
                <span>Your session expired due to inactivity. Please sign in again.</span>
            </div>
        <?php elseif ($login_reason === 'reset'): ?>
            <div class="alert alert-success mb-4">
                <span>Your password has been updated. Please sign in with your new password.</span>
            </div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="alert alert-error mb-4">
                <svg xmlns="http://www.w3.org/2000/svg" class="stroke-current shrink-0 h-6 w-6" fill="none" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <form action="/login" method="POST">
            <?= Auth::csrfField() ?>
            <div class="form-control w-full">
                <label class="label"><span class="label-text">Email Address</span></label>
                <input type="email" name="email" required placeholder="you@example.com" class="input input-bordered w-full" />
            </div>
            
            <div class="form-control w-full mt-4">
                <label class="label"><span class="label-text">Password</span></label>
                <input type="password" name="password" required placeholder="••••••••" class="input input-bordered w-full" />
            </div>

            <div class="form-control mt-8">
                <button type="submit" class="btn btn-primary">Login</button>
            </div>
        </form>

        <div class="mt-4 flex items-center justify-between text-sm">
            <a href="/" class="link link-hover">Back to Home</a>
            <a href="/forgot-password" class="link link-primary link-hover">Forgot your password?</a>
        </div>
    </div>
</div>
