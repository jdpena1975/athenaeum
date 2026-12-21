<?php
// includes/auth.php - Authentication, RBAC & CSRF

class Auth {
    public static function init() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start([
                'cookie_httponly' => true,
                'cookie_samesite' => 'Strict',
                'use_strict_mode' => true,
            ]);
        }
        // Generate CSRF token if not present
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
    }

    public static function login($user) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_name'] = !empty($user['full_name'])
            ? $user['full_name']
            : (trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?: ($user['email'] ?? ''));
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    public static function logout() {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params['path'], $params['domain'],
                $params['secure'], $params['httponly']
            );
        }
        session_destroy();
    }

    public static function user() {
        return $_SESSION['user_id'] ?? null;
    }

    public static function role() {
        return $_SESSION['user_role'] ?? null;
    }

    public static function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }

    public static function requireRole($roles) {
        if (!is_array($roles)) {
            $roles = [$roles];
        }
        if (!self::isLoggedIn()) {
            Flight::redirect('/login');
            exit;
        }
        if (!in_array(self::role(), $roles)) {
            Flight::halt(403, 'Forbidden - You do not have permission to access this page.');
            exit;
        }
    }

    public static function csrfToken() {
        return $_SESSION['csrf_token'] ?? '';
    }

    public static function csrfField() {
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(self::csrfToken()) . '" />';
    }

    private static function requestCsrfToken() {
        $request = Flight::request();

        $token = (string)($request->data->csrf_token ?? '');
        if ($token !== '') {
            return $token;
        }

        $token = (string)($request->query->csrf_token ?? '');
        if ($token !== '') {
            return $token;
        }

        if (!empty($_POST['csrf_token'])) {
            return (string)$_POST['csrf_token'];
        }

        $headerToken = (string)($request->header('X-CSRF-Token') ?? '');
        if ($headerToken !== '') {
            return $headerToken;
        }

        $headerToken = (string)($request->header('X-XSRF-Token') ?? '');
        if ($headerToken !== '') {
            return $headerToken;
        }

        $contentType = (string)($_SERVER['CONTENT_TYPE'] ?? '');
        if (stripos($contentType, 'application/json') !== false) {
            $raw = file_get_contents('php://input');
            if (is_string($raw) && $raw !== '') {
                $decoded = json_decode($raw, true);
                if (is_array($decoded) && !empty($decoded['csrf_token'])) {
                    return (string)$decoded['csrf_token'];
                }
            }
        }

        return '';
    }

    public static function verifyCsrf() {
        $expected = (string)self::csrfToken();
        $token = self::requestCsrfToken();

        if ($expected === '' || $token === '' || !hash_equals($expected, $token)) {
            Flight::halt(403, 'Invalid CSRF token. Please refresh and try again.');
            exit;
        }
    }

    public static function checkTimeout($minutes) {
        if (!isset($_SESSION['user_id'])) return;
        if (!isset($_SESSION['last_activity'])) {
            $_SESSION['last_activity'] = time();
            return;
        }
        $idle = time() - (int)$_SESSION['last_activity'];
        if ($idle > (int)$minutes * 60) {
            self::logout();
            Flight::redirect('/login?reason=expired');
            exit;
        }
        $_SESSION['last_activity'] = time();
    }
}
