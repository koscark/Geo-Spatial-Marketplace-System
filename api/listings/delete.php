<?php
// ============================================================
// GMS — Delete Listing
// POST JSON: { "listing_id": 1 }
// Sellers can only delete their own listings.
// Admins can delete any listing.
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

// Fetch listing — enforce ownership for sellers
if ($_SESSION['role'] === 'admin') {
    $stmt = $pdo->prepare(
        'SELECT listing_id, image_path FROM listings WHERE listing_id = ?'
    );
    $stmt->execute([$listingId]);
} else {
    $stmt = $pdo->prepare(
        'SELECT listing_id, image_path FROM listings
         WHERE listing_id = ? AND seller_id = ?'
    );
    $stmt->execute([$listingId, $_SESSION['user_id']]);
}

$listing = $stmt->fetch();
if (!$listing) {
    jsonResponse(false, 'Listing not found or access denied.');
}

// Delete the image file from disk if it exists and is not the placeholder
$imagePath = $listing['image_path'];
if (
    $imagePath
    && $imagePath !== 'uploads/listings/placeholder.jpg'
    && file_exists(__DIR__ . '/../../' . $imagePath)
) {
    unlink(__DIR__ . '/../../' . $imagePath);
}

// Delete the listing row — search_logs FK is SET NULL so no cascade issue
$pdo->prepare('DELETE FROM listings WHERE listing_id = ?')
    ->execute([$listingId]);

jsonResponse(true, 'Listing deleted successfully.');