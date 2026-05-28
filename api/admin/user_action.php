<?php
// ============================================================
// GMS — Admin: User Action
// POST JSON: { "user_id": 1, "action": "approve"|"suspend"|"activate" }
// ============================================================
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/mailer.php';

if (!isLoggedIn() || $_SESSION['role'] !== 'admin') {
    jsonResponse(false, 'Access denied.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed.');
}

$data      = json_decode(file_get_contents('php://input'), true);
$targetId  = (int) ($data['user_id'] ?? 0);
$action    = trim($data['action']  ?? '');

if ($targetId <= 0) {
    jsonResponse(false, 'Invalid user.');
}

if (!in_array($action, ['approve', 'suspend', 'activate'], true)) {
    jsonResponse(false, 'Invalid action.');
}

$pdo  = getDB();
$stmt = $pdo->prepare(
    'SELECT user_id, full_name, email, role, status FROM users WHERE user_id = ?'
);
$stmt->execute([$targetId]);
$target = $stmt->fetch();

if (!$target) {
    jsonResponse(false, 'User not found.');
}

// Cannot act on another admin
if ($target['role'] === 'admin') {
    jsonResponse(false, 'Cannot modify an admin account.');
}

$newStatus = match($action) {
    'approve'  => 'active',
    'activate' => 'active',
    'suspend'  => 'suspended',
};

$pdo->prepare('UPDATE users SET status = ? WHERE user_id = ?')
    ->execute([$newStatus, $targetId]);

// Send approval email when a seller is approved
if ($action === 'approve' && $target['role'] === 'seller') {
    sendApprovalEmail($target['email'], $target['full_name']);
}

$label = match($action) {
    'approve'  => 'approved',
    'activate' => 'activated',
    'suspend'  => 'suspended',
};

jsonResponse(true, 'User ' . $label . ' successfully.', [
    'new_status' => $newStatus,
]);