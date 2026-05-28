<?php
// ============================================================
// GMS System — Authentication & Session Helpers
// ============================================================
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// ------------------------------------------------------------
// isLoggedIn()
// ------------------------------------------------------------
function isLoggedIn(): bool {
    return isset($_SESSION['user_id'], $_SESSION['role'], $_SESSION['status']);
}

// ------------------------------------------------------------
// requireRole($role)
// Call at the top of every protected page.
// Re-queries DB on every load to catch suspensions in real time.
// ------------------------------------------------------------
function requireRole(string $role): void {
    if (!isLoggedIn()) {
        header('Location: ' . SITE_URL . '/login.php?msg=login_required');
        exit;
    }

    if ($_SESSION['role'] !== $role) {
        header('Location: ' . SITE_URL . '/index.php?msg=access_denied');
        exit;
    }

    $pdo  = getDB();
    $stmt = $pdo->prepare('SELECT status FROM users WHERE user_id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user || $user['status'] !== 'active') {
        session_unset();
        session_destroy();
        header('Location: ' . SITE_URL . '/login.php?msg=account_inactive');
        exit;
    }
}

// ------------------------------------------------------------
// loginUser($user)
// Call after successful credential check.
// ------------------------------------------------------------
function loginUser(array $user): void {
    session_regenerate_id(true);
    $_SESSION['user_id']   = $user['user_id'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['role']      = $user['role'];
    $_SESSION['status']    = $user['status'];
}

// ------------------------------------------------------------
// logoutUser()
// ------------------------------------------------------------
function logoutUser(): void {
    session_unset();
    session_destroy();
}

// ------------------------------------------------------------
// redirectDashboard()
// Sends logged-in user to their correct dashboard.
// ------------------------------------------------------------
function redirectDashboard(): void {
    $map = [
        'admin'  => SITE_URL . '/admin/dashboard.php',
        'seller' => SITE_URL . '/seller/dashboard.php',
        'buyer'  => SITE_URL . '/buyer/dashboard.php',
    ];
    $url = $map[$_SESSION['role']] ?? SITE_URL . '/index.php';
    header('Location: ' . $url);
    exit;
}

// ------------------------------------------------------------
// CSRF Helpers
// ------------------------------------------------------------
function generateCsrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCsrfToken(string $token): bool {
    return isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function csrfField(): string {
    return '<input type="hidden" name="csrf_token" value="'
        . htmlspecialchars(generateCsrfToken()) . '">';
}

// ------------------------------------------------------------
// Flash Messages
// One-time messages stored in session, shown after redirect.
// ------------------------------------------------------------
function setFlash(string $key, string $message): void {
    $_SESSION['flash_' . $key] = $message;
}

function getFlash(string $key): ?string {
    $k = 'flash_' . $key;
    if (isset($_SESSION[$k])) {
        $msg = $_SESSION[$k];
        unset($_SESSION[$k]);
        return $msg;
    }
    return null;
}