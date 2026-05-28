<?php
// ============================================================
// GMS — Login
// POST: { "email": "...", "password": "..." }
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
$password = $data['password'] ?? '';

if (empty($email) || empty($password)) {
    jsonResponse(false, 'Please enter your email and password.');
}

$pdo  = getDB();
$stmt = $pdo->prepare('
    SELECT user_id, full_name, role, status, password_hash, email_verified
    FROM users
    WHERE email = ?
');
$stmt->execute([$email]);
$user = $stmt->fetch();

// Deliberately vague — do not reveal whether the email exists
if (!$user || !password_verify($password, $user['password_hash'])) {
    jsonResponse(false, 'Incorrect email or password.');
}

if (!$user['email_verified']) {
    jsonResponse(false, 'Please verify your email before logging in.');
}

if ($user['status'] === 'pending') {
    jsonResponse(false, 'Your seller account is awaiting admin approval.');
}

if ($user['status'] === 'suspended') {
    jsonResponse(false, 'Your account has been suspended. Please contact support.');
}

// All good — log in
loginUser($user);

// Update last_login
$pdo->prepare('UPDATE users SET last_login = NOW() WHERE user_id = ?')
    ->execute([$user['user_id']]);

// Return role so JS can redirect to the correct dashboard
$redirectMap = [
    'admin'  => SITE_URL . '/admin/dashboard.php',
    'seller' => SITE_URL . '/seller/dashboard.php',
    'buyer'  => SITE_URL . '/buyer/dashboard.php',
];

jsonResponse(true, 'Login successful!', [
    'redirect' => $redirectMap[$user['role']] ?? SITE_URL . '/index.php',
]);