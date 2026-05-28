<?php
// ============================================================
// GMS — Increment Listing View Count
// POST JSON: { "listing_id": 1 }
// ============================================================
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed.');
}

$data      = json_decode(file_get_contents('php://input'), true);
$listingId = (int) ($data['listing_id'] ?? 0);

if ($listingId <= 0) {
    jsonResponse(false, 'Invalid listing.');
}

$pdo = getDB();
$pdo->prepare(
    'UPDATE listings SET views = views + 1 WHERE listing_id = ?'
)->execute([$listingId]);

jsonResponse(true, 'View recorded.');