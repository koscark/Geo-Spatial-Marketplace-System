<?php
// ============================================================
// GMS — Register
// POST: { "full_name", "email", "phone", "password", "role", "code" }
// ============================================================
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed.');
}

$data     = json_decode(file_get_contents('php://input'), true);
$fullName = trim($data['full_name'] ?? '');
$email    = strtolower(trim($data['email']    ?? ''));
$phone    = trim($data['phone']    ?? '');
$password = $data['password'] ?? '';
$role     = ($data['role'] ?? '') === 'seller' ? 'seller' : 'buyer';
$code     = trim($data['code']     ?? '');
$bio      = trim($data['bio']      ?? '');

// --- Server-side validation ---

// Full name
if (strlen($fullName) < 2 || strlen($fullName) > 100) {
    jsonResponse(false, 'Full name must be 2-100 characters.', ['field' => 'full_name']);
}
if (!preg_match('/^[a-zA-Z\s\-]+$/', $fullName)) {
    jsonResponse(false, 'Full name can only contain letters, spaces, or hyphens.', ['field' => 'full_name']);
}

// Email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse(false, 'Please enter a valid email address.', ['field' => 'email']);
}

// Phone
if (!preg_match('/^\+?[0-9]{9,15}$/', $phone)) {
    jsonResponse(false, 'Please enter a valid phone number.', ['field' => 'phone']);
}

// Password
$pwError = validatePassword($password);
if ($pwError) {
    jsonResponse(false, $pwError, ['field' => 'password']);
}

// Code
if (empty($code)) {
    jsonResponse(false, 'Verification code is required.', ['field' => 'code']);
}

$pdo = getDB();

// Check email not already taken
$stmt = $pdo->prepare('SELECT user_id FROM users WHERE email = ?');
$stmt->execute([$email]);
if ($stmt->fetch()) {
    jsonResponse(false, 'This email is already registered.', ['field' => 'email']);
}

// Validate the verification code
$stmt = $pdo->prepare('
    SELECT code_id, expires_at
    FROM verification_codes
    WHERE email = ? AND code = ? AND purpose = ? AND used = 0
    ORDER BY created_at DESC
    LIMIT 1
');
$stmt->execute([$email, $code, 'register']);
$codeRow = $stmt->fetch();

if (!$codeRow) {
    jsonResponse(false, 'Incorrect verification code.', ['field' => 'code']);
}

if (strtotime($codeRow['expires_at']) < time()) {
    jsonResponse(false, 'Verification code has expired. Please request a new one.', ['field' => 'code']);
}

// Mark code as used
$pdo->prepare('UPDATE verification_codes SET used = 1 WHERE code_id = ?')
    ->execute([$codeRow['code_id']]);

// Create account
// Buyers are active immediately after verification
// Sellers stay pending until admin approves
$status = ($role === 'buyer') ? 'active' : 'pending';

$pdo->prepare('
    INSERT INTO users
        (full_name, email, password_hash, phone, role, status, email_verified, bio)
    VALUES (?, ?, ?, ?, ?, ?, 1, ?)
')->execute([
    $fullName,
    $email,
    password_hash($password, PASSWORD_DEFAULT),
    $phone,
    $role,
    $status,
    $bio,
]);

if ($role === 'seller') {
    jsonResponse(true, 'Account created. Please log in — your account is pending admin approval.', ['status' => 'pending']);
} else {
    jsonResponse(true, 'Registration successful! Redirecting to login...', ['status' => 'active']);
}