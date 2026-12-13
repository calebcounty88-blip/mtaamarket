
<?php

// Secure session configuration
if (session_status() === PHP_SESSION_NONE) {

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/mtaamarket/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();
}


// Session timeout settings
$inactivityLimit = 1800; // 30 minutes
$absoluteLimit = 28800; // 8 hours

if (isset($_SESSION['user_id'])) {

    $now = time();

    $loginTime = $_SESSION['login_time'] ?? $now;
    $lastActivity = $_SESSION['last_activity'] ?? $now;

    if (
        ($now - $lastActivity) > $inactivityLimit ||
        ($now - $loginTime) > $absoluteLimit
    ) {

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();

            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite']
            ]);
        }

        session_destroy();

    } else {

        $_SESSION['last_activity'] = $now;
    }
}


// Check whether a user is logged in
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}


// Get current user information
function currentUser(): ?array {

    if (!isLoggedIn()) {
        return null;
    }

    return [
        'user_id' => $_SESSION['user_id'] ?? null,
        'full_name' => $_SESSION['full_name'] ?? '',
        'email' => $_SESSION['email'] ?? '',
        'role' => $_SESSION['role'] ?? ''
    ];
}


// Protect pages that require login
function requireLogin(): void {

    if (!isLoggedIn()) {
        header('Location: /mtaamarket/login.php');
        exit;
    }
}


// Protect pages according to user roles
function requireRole(string ...$allowedRoles): void {

    requireLogin();

    $currentRole = $_SESSION['role'] ?? '';

    if (!in_array($currentRole, $allowedRoles, true)) {

        http_response_code(403);

        exit('403 Forbidden: You are not authorized to access this page.');
    }
}


// Generate CSRF token
function csrfToken(): string {

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}


// Verify CSRF token
function verifyCsrfToken(): bool {

    $submittedToken = $_POST['csrf_token'] ?? '';

    return is_string($submittedToken)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $submittedToken);
}


// Escape output to prevent HTML injection
function escape($value): string {

    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

