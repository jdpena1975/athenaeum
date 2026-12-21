<?php
// ── Helpers ───────────────────────────────────────────────────────
function auditLog($db, $action, $target_type = null, $target_id = null, $detail = null) {
    $actor_id   = $_SESSION['user_id']   ?? null;
    $actor_name = $_SESSION['user_name'] ?? 'System';
    try {
        $db->prepare(
            "INSERT INTO audit_log (actor_id, actor_name, action, target_type, target_id, detail) VALUES (?, ?, ?, ?, ?, ?)"
        )->execute([$actor_id, $actor_name, $action, $target_type, $target_id, $detail]);
    } catch (Exception $e) { /* non-fatal */ }
}

function sendBookingEmail($to, $subject, $body_html, $settings): bool {
    // Legacy helper — delegates to Mailer so SMTP settings take effect.
    return (new Mailer($settings))->send((string)$to, (string)$subject, (string)$body_html);
}

function respondStandardError(string $code, string $message, int $httpStatus = 400, array $details = []): void {
    http_response_code($httpStatus);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(ApiError::make($code, $message, $details));
}

function clientIpAddress(): string {
    foreach (['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'] as $key) {
        if (!empty($_SERVER[$key])) {
            return trim(explode(',', (string)$_SERVER[$key])[0]);
        }
    }
    return '0.0.0.0';
}

function isLoginRateLimited(PDO $db, string $email, string $ip, int $maxAttempts = 10): bool {
    $cutoff = date('Y-m-d H:i:s', time() - 3600);
    $cleanup = $db->prepare("DELETE FROM login_attempts WHERE attempted_at < ?");
    $cleanup->execute([$cutoff]);
    $stmt = $db->prepare(
        "SELECT COUNT(*) FROM login_attempts
         WHERE attempted_at >= ?
         AND (email = ? OR ip_address = ?)"
    );
    $stmt->execute([$cutoff, $email, $ip]);
    return (int)$stmt->fetchColumn() >= $maxAttempts;
}

function recordFailedLogin(PDO $db, string $email, string $ip): void {
    $stmt = $db->prepare("INSERT INTO login_attempts (email, ip_address) VALUES (?, ?)");
    $stmt->execute([$email, $ip]);
}

function clearLoginAttempts(PDO $db, string $email, string $ip): void {
    $stmt = $db->prepare("DELETE FROM login_attempts WHERE email = ? OR ip_address = ?");
    $stmt->execute([$email, $ip]);
}

function getPasswordPolicy(array $settings): array {
    return [
        'min_length' => max(1, (int)($settings['password_min_length'] ?? 8)),
        'require_uppercase' => ($settings['password_require_uppercase'] ?? '0') === '1',
        'require_lowercase' => ($settings['password_require_lowercase'] ?? '0') === '1',
        'require_number' => ($settings['password_require_number'] ?? '0') === '1',
        'require_symbol' => ($settings['password_require_symbol'] ?? '0') === '1',
    ];
}

function validatePasswordAgainstPolicy(string $password, array $policy): array {
    $errors = [];
    if (strlen($password) < $policy['min_length']) {
        $errors[] = 'at least ' . $policy['min_length'] . ' characters';
    }
    if (!empty($policy['require_uppercase']) && !preg_match('/[A-Z]/', $password)) {
        $errors[] = 'at least one uppercase letter';
    }
    if (!empty($policy['require_lowercase']) && !preg_match('/[a-z]/', $password)) {
        $errors[] = 'at least one lowercase letter';
    }
    if (!empty($policy['require_number']) && !preg_match('/\d/', $password)) {
        $errors[] = 'at least one number';
    }
    if (!empty($policy['require_symbol']) && !preg_match('/[^A-Za-z0-9]/', $password)) {
        $errors[] = 'at least one symbol';
    }
    return $errors;
}

function currentPolicyVersion(array $settings): int {
    return max(1, (int)($settings['policy_version'] ?? 1));
}

function userNeedsPolicyAcceptance(PDO $db, string $userId, int $policyVersion): bool {
    $stmt = $db->prepare("SELECT policies_agreed_version FROM profiles WHERE id = ? LIMIT 1");
    $stmt->execute([$userId]);
    $version = $stmt->fetchColumn();
    return (int)$version < $policyVersion;
}

