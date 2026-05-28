<?php
// ============================================================
// GMS — Reset Password
// POST: { "email": "...", "code": "...", "password": "..." }
// ============================================================
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed.');
}

$data     = json_decode(file_get_contents('php://input'), true);
$email    = strtolower(trim($data['email']    ?? ''));
$code     = trim($data['code']     ?? '');
$password = $data['password'] ?? '';

// Validate inputs
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse(false, 'Please enter a valid email address.', ['field' => 'email']);
}

if (empty($code)) {
    jsonResponse(false, 'Verification code is required.', ['field' => 'code']);
}

$pwError = validatePassword($password);
if ($pwError) {
    jsonResponse(false, $pwError, ['field' => 'password']);
}

$pdo = getDB();

// Validate the reset code
$stmt = $pdo->prepare('
    SELECT code_id, expires_at
    FROM verification_codes
    WHERE email = ? AND code = ? AND purpose = \'reset\' AND used = 0
    ORDER BY created_at DESC
    LIMIT 1
');
$stmt->execute([$email, $code]);
$codeRow = $stmt->fetch();

if (!$codeRow) {
    jsonResponse(false, 'Incorrect verification code.', ['field' => 'code']);
}

if (strtotime($codeRow['expires_at']) < time()) {
    jsonResponse(false, 'Code has expired. Please request a new one.', ['field' => 'code']);
}

// Check new password is not the same as current password
$userStmt = $pdo->prepare('SELECT password_hash FROM users WHERE email = ?');
$userStmt->execute([$email]);
$userRow = $userStmt->fetch();

if ($userRow && password_verify($password, $userRow['password_hash'])) {
    jsonResponse(false, 'New password must be different from your current password.', ['field' => 'password']);
}

// Mark code used
$pdo->prepare('UPDATE verification_codes SET used = 1 WHERE code_id = ?')
    ->execute([$codeRow['code_id']]);

// Update password
$pdo->prepare(
    'UPDATE users SET password_hash = ? WHERE email = ?'
)->execute([
    password_hash($password, PASSWORD_DEFAULT),
    $email,
]);

jsonResponse(true, 'Password reset successful! Redirecting to login...');