<?php
// ============================================================
// GMS — Toggle Listing Status (active ↔ inactive)
// POST JSON: { "listing_id": 1 }
// Sellers can only toggle their own listings.
// Admins can toggle any listing.
// ============================================================
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

if (!isLoggedIn()) {
    jsonResponse(false, 'Access denied.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed.');
}

$data      = json_decode(file_get_contents('php://input'), true);
$listingId = (int) ($data['listing_id'] ?? 0);

if ($listingId <= 0) {
    jsonResponse(false, 'Invalid listing.');
}

$pdo = getDB();

// Build query based on role
if ($_SESSION['role'] === 'admin') {
    $stmt = $pdo->prepare(
        'SELECT listing_id, status FROM listings WHERE listing_id = ?'
    );
    $stmt->execute([$listingId]);
} else {
    $stmt = $pdo->prepare(
        'SELECT listing_id, status FROM listings
         WHERE listing_id = ? AND seller_id = ?'
    );
    $stmt->execute([$listingId, $_SESSION['user_id']]);
}

$listing = $stmt->fetch();
if (!$listing) {
    jsonResponse(false, 'Listing not found or access denied.');
}

$newStatus = $listing['status'] === 'active' ? 'inactive' : 'active';

$pdo->prepare('UPDATE listings SET status = ? WHERE listing_id = ?')
    ->execute([$newStatus, $listingId]);

jsonResponse(true, 'Listing ' . $newStatus . '.', ['new_status' => $newStatus]);