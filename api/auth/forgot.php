<?php
// ============================================================
// GMS — Forgot Password: Send Reset Code
// POST: { "email": "..." }
// This is a thin wrapper — it calls send_code.php logic directly.
// ============================================================
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/mailer.php';
require_once __DIR__ . '/../../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed.');
}

$data  = json_decode(file_get_contents('php://input'), true);
$email = strtolower(trim($data['email'] ?? ''));

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse(false, 'Please enter a valid email address.');
}

$pdo = getDB();

// Check if email exists and is verified
// Always return success to prevent email enumeration
$stmt = $pdo->prepare(
    'SELECT user_id, full_name FROM users
     WHERE email = ? AND email_verified = 1 AND role != \'admin\''
);
$stmt->execute([$email]);
$user = $stmt->fetch();

if ($user) {
    // Invalidate previous reset codes
    $pdo->prepare(
        'UPDATE verification_codes SET used = 1
         WHERE email = ? AND purpose = \'reset\' AND used = 0'
    )->execute([$email]);

    $code    = generateCode();
    $expires = date('Y-m-d H:i:s', strtotime('+15 minutes'));

    $pdo->prepare(
        'INSERT INTO verification_codes (email, code, purpose, expires_at)
         VALUES (?, ?, \'reset\', ?)'
    )->execute([$email, $code, $expires]);

    sendCode($email, $user['full_name'], $code, 'reset');
}

// Always return success — never reveal if email exists
if (DEV_MODE && $user) {
    jsonResponse(true, 'If that email is registered, a reset code has been sent.', [
        'dev_code'  => $code,
        'dev_email' => $email,
    ]);
} else {
    jsonResponse(true, 'If that email is registered, a reset code has been sent.');
}