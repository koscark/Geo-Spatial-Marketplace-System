<?php
// ============================================================
// GMS — Send Verification Code
// POST: { "email": "...", "purpose": "register"|"reset" }
// ============================================================
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/mailer.php';
require_once __DIR__ . '/../../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed.');
}

$data    = json_decode(file_get_contents('php://input'), true);
$email   = strtolower(trim($data['email']   ?? ''));
$purpose = trim($data['purpose'] ?? '');

// Validate email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse(false, 'Please enter a valid email address.');
}

// Validate purpose
if (!in_array($purpose, ['register', 'reset'], true)) {
    jsonResponse(false, 'Invalid request.');
}

$pdo = getDB();

if ($purpose === 'register') {
    // Email must NOT already exist
    $stmt = $pdo->prepare('SELECT user_id FROM users WHERE email = ?');
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        jsonResponse(false, 'This email is already registered. Please log in.', ['field' => 'email']);
    }
} elseif ($purpose === 'reset') {
    // Email MUST exist and be verified
    $stmt = $pdo->prepare(
        'SELECT user_id FROM users WHERE email = ? AND email_verified = 1'
    );
    $stmt->execute([$email]);
    if (!$stmt->fetch()) {
        // Deliberately vague — do not reveal whether email exists
        jsonResponse(true, 'If that email is registered, a code has been sent.');
    }
}

// Invalidate any previous unused codes for this email + purpose
$pdo->prepare(
    'UPDATE verification_codes SET used = 1
     WHERE email = ? AND purpose = ? AND used = 0'
)->execute([$email, $purpose]);

// Generate new code
$code    = generateCode();
$expires = date('Y-m-d H:i:s', strtotime('+15 minutes'));

$pdo->prepare(
    'INSERT INTO verification_codes (email, code, purpose, expires_at)
     VALUES (?, ?, ?, ?)'
)->execute([$email, $code, $purpose, $expires]);

// Fetch name for personalised email (for reset; for register name not in DB yet)
$name = 'User';
if ($purpose === 'reset') {
    $stmt = $pdo->prepare('SELECT full_name FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $row  = $stmt->fetch();
    $name = $row['full_name'] ?? 'User';
}

sendCode($email, $name, $code, $purpose);

// Pass dev code back in response so JS can display it without a page reload
if (DEV_MODE) {
    jsonResponse(true, 'Verification code sent.', [
        'dev_code'  => $code,
        'dev_email' => $email,
    ]);
} else {
    jsonResponse(true, 'Verification code sent.');
}