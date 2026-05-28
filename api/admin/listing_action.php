<?php
// ============================================================
// GMS — Admin: Listing Action
// POST JSON: { "listing_id": 1, "action": "deactivate"|"activate"|"delete" }
// ============================================================
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

if (!isLoggedIn() || $_SESSION['role'] !== 'admin') {
    jsonResponse(false, 'Access denied.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed.');
}

$data      = json_decode(file_get_contents('php://input'), true);
$listingId = (int) ($data['listing_id'] ?? 0);
$action    = trim($data['action']    ?? '');

if ($listingId <= 0) {
    jsonResponse(false, 'Invalid listing.');
}

if (!in_array($action, ['activate', 'deactivate', 'delete'], true)) {
    jsonResponse(false, 'Invalid action.');
}

$pdo  = getDB();
$stmt = $pdo->prepare(
    'SELECT listing_id, image_path, status FROM listings WHERE listing_id = ?'
);
$stmt->execute([$listingId]);
$listing = $stmt->fetch();

if (!$listing) {
    jsonResponse(false, 'Listing not found.');
}

if ($action === 'delete') {
    $imagePath = $listing['image_path'];
    if (
        $imagePath
        && $imagePath !== 'uploads/listings/placeholder.jpg'
        && file_exists(__DIR__ . '/../../' . $imagePath)
    ) {
        unlink(__DIR__ . '/../../' . $imagePath);
    }
    $pdo->prepare('DELETE FROM listings WHERE listing_id = ?')
        ->execute([$listingId]);
    jsonResponse(true, 'Listing deleted.');
}

$newStatus = $action === 'activate' ? 'active' : 'inactive';
$pdo->prepare('UPDATE listings SET status = ? WHERE listing_id = ?')
    ->execute([$newStatus, $listingId]);

jsonResponse(true, 'Listing ' . $newStatus . '.', ['new_status' => $newStatus]);