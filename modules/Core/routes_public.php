<?php
// ── First-Run Setup Redirect ─────────────────────────────────────
Flight::route('GET /setup', function() {
    $settings = Flight::getSettings();
    if (($settings['needs_setup'] ?? '0') !== '1') {
        Flight::redirect('/');
        return;
    }
    Flight::renderLayout('setup', ['password_policy' => getPasswordPolicy($settings)]);
});

Flight::route('POST /setup', function() {
    $settings = Flight::getSettings();
    if (($settings['needs_setup'] ?? '0') !== '1') {
        Flight::redirect('/');
        return;
    }

    $data = Flight::request()->data;
    $db = Flight::db();

    $first = trim((string)($data->first_name ?? ''));
    $last = trim((string)($data->last_name ?? ''));
    $email = trim((string)($data->email ?? ''));
    $password = (string)($data->password ?? '');
    $passwordConfirm = (string)($data->password_confirm ?? '');
    $policy = getPasswordPolicy($settings);

    if ($email === '' || $password === '' || $first === '' || $last === '') {
        Flight::renderLayout('setup', [
            'error' => 'All fields are required.',
            'password_policy' => $policy,
        ]);
        return;
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        Flight::renderLayout('setup', [
            'error' => 'Please enter a valid email address.',
            'password_policy' => $policy,
        ]);
        return;
    }
    $policyErrors = validatePasswordAgainstPolicy($password, $policy);
    if (!empty($policyErrors)) {
        Flight::renderLayout('setup', [
            'error' => 'Password must include ' . implode(', ', $policyErrors) . '.',
            'password_policy' => $policy,
        ]);
        return;
    }
    if ($password !== $passwordConfirm) {
        Flight::renderLayout('setup', [
            'error' => 'Passwords do not match.',
            'password_policy' => $policy,
        ]);
        return;
    }

    $id = bin2hex(random_bytes(16));
    $hash = password_hash($password, PASSWORD_DEFAULT);

    try {
        $acceptedAt = date('Y-m-d H:i:s');
        $policyVersion = currentPolicyVersion($settings);
        $stmt = $db->prepare("INSERT INTO profiles (id, email, first_name, last_name, password_hash, role, ical_token, policies_accepted_at, policies_agreed_version) VALUES (?, ?, ?, ?, ?, 'super_admin', ?, ?, ?)");
        $stmt->execute([$id, $email, $first, $last, $hash, bin2hex(random_bytes(24)), $acceptedAt, $policyVersion]);
        $db->exec("DELETE FROM site_settings WHERE key = 'needs_setup'");
        Auth::login(['id' => $id, 'email' => $email, 'first_name' => $first, 'last_name' => $last, 'role' => 'super_admin']);
        $_SESSION['post_setup_go_settings_once'] = true;
        Flight::redirect('/admin');
    } catch (Exception $e) {
        Flight::renderLayout('setup', [
            'error' => 'Could not create account. Email may already be in use.',
            'password_policy' => $policy,
        ]);
    }
});

// ── Setup guard: redirect to /setup if no admin exists ───────────
Flight::route('*', function() {
    $settings = Flight::getSettings();
    $path = Flight::request()->url;
    if (($settings['needs_setup'] ?? '0') === '1' && $path !== '/setup') {
        Flight::redirect('/setup');
        return false;
    }
    return true;
});

// ═══════════════════════════════════════════════════════════════════
// PUBLIC ROUTES
// ═══════════════════════════════════════════════════════════════════

Flight::route('/', function() {
    Flight::renderLayout('home', ['full_bleed' => true]);
});

Flight::route('GET /login', function() {
    if (Auth::isLoggedIn()) {
        Flight::redirect(Auth::role() === 'researcher' ? '/researcher/dashboard' : '/admin');
        return;
    }
    Flight::renderLayout('login');
});

Flight::route('POST /login', function() {
    $data = Flight::request()->data;
    $db = Flight::db();

    $email = strtolower(trim((string)($data->email ?? '')));
    $ip = clientIpAddress();
    if (isLoginRateLimited($db, $email, $ip, 10)) {
        Flight::renderLayout('login', ['error' => 'Too many login attempts. Please try again in about one hour.']);
        return;
    }

    $stmt = $db->prepare("SELECT * FROM profiles WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($data->password, $user['password_hash'])) {
        clearLoginAttempts($db, $email, $ip);
        if (!empty($user['deactivated_at'])) {
            Flight::renderLayout('login', ['error' => 'This account has been deactivated. Please contact the archives staff.']);
            return;
        }
        Auth::login($user);
        $requiredVersion = currentPolicyVersion(Flight::getSettings());
        if ($user['role'] === 'researcher' && userNeedsPolicyAcceptance($db, (string)$user['id'], $requiredVersion)) {
            $_SESSION['post_policy_redirect'] = '/researcher/dashboard';
            Flight::redirect('/policies?required=1');
            return;
        }
        Flight::redirect($user['role'] === 'researcher' ? '/researcher/dashboard' : '/admin');
    } else {
        recordFailedLogin($db, $email, $ip);
        Flight::renderLayout('login', ['error' => 'Invalid email or password.']);
    }
});

Flight::route('/logout', function() {
    Auth::logout();
    Flight::redirect('/');
});

// ── Self-Service Password Reset ──────────────────────────────────
Flight::route('GET /forgot-password', function() {
    Flight::renderLayout('forgot_password');
});

Flight::route('POST /forgot-password', function() {
    $db = Flight::db();
    $settings = Flight::getSettings();
    $email = strtolower(trim((string)(Flight::request()->data->email ?? '')));
    $genericMsg = 'If an active account matches that email address, a password reset link has been sent.';

    if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $stmt = $db->prepare("SELECT id, first_name, email FROM profiles WHERE lower(email) = ? AND deactivated_at IS NULL");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            $rawToken = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $rawToken);
            $expiresAt = date('Y-m-d H:i:s', time() + 3600);

            $db->prepare("INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, ?)")
               ->execute([$user['id'], $tokenHash, $expiresAt]);

            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $resetUrl = "{$scheme}://{$host}/reset-password?token={$rawToken}";
            $site = htmlspecialchars($settings['site_title'] ?? 'Athenaeum', ENT_QUOTES, 'UTF-8');
            $first = htmlspecialchars($user['first_name'] ?: 'there', ENT_QUOTES, 'UTF-8');

            $mailer = new Mailer($settings);
            $mailer->send(
                $user['email'],
                "Password Reset – {$site}",
                "<p>Hi {$first},</p>
                 <p>A password reset was requested for your {$site} account. This link expires in 1 hour:</p>
                 <p><a href=\"" . htmlspecialchars($resetUrl, ENT_QUOTES, 'UTF-8') . "\" style=\"display:inline-block;padding:10px 18px;background:#c96442;color:#fff;text-decoration:none;border-radius:8px;font-weight:bold;\">Reset Password</a></p>
                 <p style=\"font-size:12px;color:#666;\">If you did not request this, you can safely ignore this email.</p>"
            );
            auditLog($db, 'password_reset_requested', 'profile', (string)$user['id']);
        }
    }

    Flight::renderLayout('forgot_password', ['success' => $genericMsg]);
});

Flight::route('GET /reset-password', function() {
    $db = Flight::db();
    $settings = Flight::getSettings();
    $token = trim((string)(Flight::request()->query->token ?? ''));
    $valid = false;
    $error = '';

    if ($token !== '') {
        $stmt = $db->prepare("SELECT * FROM password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at >= ? LIMIT 1");
        $stmt->execute([hash('sha256', $token), date('Y-m-d H:i:s')]);
        $valid = (bool)$stmt->fetch();
    }
    if (!$valid) {
        $error = 'This password reset link is invalid or has expired. Please request a new one.';
    }

    Flight::renderLayout('reset_password', [
        'valid' => $valid,
        'token' => $token,
        'error' => $error,
        'password_policy' => getPasswordPolicy($settings),
    ]);
});

Flight::route('POST /reset-password', function() {
    $db = Flight::db();
    $settings = Flight::getSettings();
    $data = Flight::request()->data;
    $token = trim((string)($data->token ?? ''));
    $password = (string)($data->password ?? '');
    $confirm = (string)($data->password_confirm ?? '');
    $policy = getPasswordPolicy($settings);

    $stmt = $db->prepare("SELECT * FROM password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at >= ? LIMIT 1");
    $stmt->execute([hash('sha256', $token), date('Y-m-d H:i:s')]);
    $reset = $stmt->fetch();

    if (!$reset) {
        Flight::renderLayout('reset_password', ['valid' => false, 'error' => 'This password reset link is invalid or has expired.']);
        return;
    }

    $policyErrors = validatePasswordAgainstPolicy($password, $policy);
    if (!empty($policyErrors)) {
        Flight::renderLayout('reset_password', [
            'valid' => true,
            'token' => $token,
            'error' => 'Password must include ' . implode(', ', $policyErrors) . '.',
            'password_policy' => $policy,
        ]);
        return;
    }
    if ($password !== $confirm) {
        Flight::renderLayout('reset_password', [
            'valid' => true,
            'token' => $token,
            'error' => 'Passwords do not match.',
            'password_policy' => $policy,
        ]);
        return;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $db->prepare("UPDATE profiles SET password_hash = ? WHERE id = ?")->execute([$hash, $reset['user_id']]);
    $db->prepare("UPDATE password_resets SET used_at = ? WHERE id = ?")->execute([date('Y-m-d H:i:s'), $reset['id']]);
    auditLog($db, 'password_reset_completed', 'profile', (string)$reset['user_id']);

    Flight::redirect('/login?reason=reset');
});

Flight::route('GET /policies', function() {
    $settings = Flight::getSettings();
    if (($settings['internal_use_only'] ?? '0') === '1' && !Auth::isLoggedIn()) {
        Flight::redirect('/?internal_only=1');
        return;
    }
    Flight::renderLayout('policies');
});

Flight::route('POST /policies/accept', function() {
    if (Auth::isLoggedIn()) {
        $db = Flight::db();
        $settings = Flight::getSettings();
        $acceptedAt = date('Y-m-d H:i:s');
        $policyVersion = currentPolicyVersion($settings);
        $stmt = $db->prepare("UPDATE profiles SET policies_accepted_at = ?, policies_agreed_version = ? WHERE id = ?");
        $stmt->execute([$acceptedAt, $policyVersion, Auth::user()]);
        auditLog($db, 'policy_accepted', 'profile', (string)Auth::user(), json_encode([
            'policy_version' => $policyVersion,
            'accepted_at' => $acceptedAt,
        ]));

        $redirect = $_SESSION['post_policy_redirect'] ?? (Auth::role() === 'researcher' ? '/researcher/dashboard' : '/admin');
        unset($_SESSION['post_policy_redirect']);
        Flight::redirect($redirect);
        return;
    }

    $_SESSION['policies_accepted'] = true;
    Flight::redirect('/register');
});

// ── Registration ─────────────────────────────────────────────────
Flight::route('GET /register', function() {
    $settings = Flight::getSettings();
    if (($settings['internal_use_only'] ?? '0') === '1') {
        Flight::redirect('/?internal_only=1');
        return;
    }
    if (Auth::isLoggedIn()) {
        Flight::redirect(Auth::role() === 'researcher' ? '/researcher/dashboard' : '/admin');
        return;
    }
    if (empty($_SESSION['policies_accepted'])) {
        Flight::redirect('/policies');
        return;
    }
    Flight::renderLayout('register', ['password_policy' => getPasswordPolicy($settings)]);
});

Flight::route('POST /register', function() {
    $data = Flight::request()->data;
    $db = Flight::db();
    $settings = Flight::getSettings();
    if (($settings['internal_use_only'] ?? '0') === '1') {
        Flight::redirect('/?internal_only=1');
        return;
    }
    $policy = getPasswordPolicy($settings);

    if (empty($_SESSION['policies_accepted'])) {
        Flight::redirect('/policies');
        return;
    }

    $required = ['first_name', 'last_name', 'email', 'phone', 'password'];
    foreach ($required as $field) {
        if (empty($data->$field)) {
            Flight::renderLayout('register', [
                'error' => 'All required fields must be filled in.',
                'old' => (array) $data,
                'password_policy' => $policy,
            ]);
            return;
        }
    }
    if (!filter_var($data->email, FILTER_VALIDATE_EMAIL)) {
        Flight::renderLayout('register', [
            'error' => 'Please enter a valid email address.',
            'old' => (array) $data,
            'password_policy' => $policy,
        ]);
        return;
    }
    $policy_errors = validatePasswordAgainstPolicy($data->password ?? '', $policy);
    if (!empty($policy_errors)) {
        Flight::renderLayout('register', [
            'error' => 'Password must include ' . implode(', ', $policy_errors) . '.',
            'old' => (array) $data,
            'password_policy' => $policy,
        ]);
        return;
    }
    if ($data->password !== $data->password_confirm) {
        Flight::renderLayout('register', [
            'error' => 'Passwords do not match.',
            'old' => (array) $data,
            'password_policy' => $policy,
        ]);
        return;
    }

    // Check if email already exists
    $check = $db->prepare("SELECT id FROM profiles WHERE email = ?");
    $check->execute([$data->email]);
    if ($check->fetch()) {
        Flight::renderLayout('register', [
            'error' => 'An account with this email already exists.',
            'old' => (array) $data,
            'password_policy' => $policy,
        ]);
        return;
    }

    $id = bin2hex(random_bytes(16));
    $hash = password_hash($data->password, PASSWORD_DEFAULT);

    try {
        $now = date('Y-m-d H:i:s');
        $policyVersion = currentPolicyVersion($settings);
        $stmt = $db->prepare("INSERT INTO profiles (id, email, name_prefix, first_name, last_name, phone, affiliation, password_hash, role, policies_accepted_at, policies_agreed_version) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'researcher', ?, ?)");
        $stmt->execute([$id, $data->email, $data->name_prefix ?? '', $data->first_name, $data->last_name, $data->phone, $data->affiliation ?? '', $hash, $now, $policyVersion]);
        Auth::login(['id' => $id, 'email' => $data->email, 'first_name' => $data->first_name, 'last_name' => $data->last_name, 'role' => 'researcher']);
        unset($_SESSION['policies_accepted']);
        Flight::redirect('/booking/request');
    } catch (Exception $e) {
        Flight::renderLayout('register', [
            'error' => 'Registration failed. Please try again.',
            'old' => (array) $data,
            'password_policy' => $policy,
        ]);
    }
});

