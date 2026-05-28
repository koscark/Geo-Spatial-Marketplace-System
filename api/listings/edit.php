<?php
// ============================================================
// GMS — Edit Listing
// POST: multipart/form-data
// Fields: listing_id, title, category_id, price, description,
//         location_name, listing_lat, listing_lon,
//         csrf_token, image (optional)
// ============================================================
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

if (!isLoggedIn() || $_SESSION['role'] !== 'seller') {
    jsonResponse(false, 'Access denied.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed.');
}

if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
    jsonResponse(false, 'Invalid form submission.');
}

$listingId    = (int) ($_POST['listing_id']      ?? 0);
$title        = sanitize($_POST['title']         ?? '');
$categoryId   = (int) ($_POST['category_id']     ?? 0);
$price        = trim($_POST['price']             ?? '');
$description  = sanitize($_POST['description']   ?? '');
$locationName = sanitize($_POST['location_name'] ?? '');
$lat          = trim($_POST['listing_lat']        ?? '');
$lon          = trim($_POST['listing_lon']        ?? '');

// Confirm listing belongs to this seller
$pdo  = getDB();
$stmt = $pdo->prepare(
    'SELECT listing_id, image_path FROM listings
     WHERE listing_id = ? AND seller_id = ?'
);
$stmt->execute([$listingId, $_SESSION['user_id']]);
$existing = $stmt->fetch();

if (!$existing) {
    jsonResponse(false, 'Listing not found or access denied.');
}

// Validate fields
if (strlen($title) < 3 || strlen($title) > 200) {
    jsonResponse(false, 'Title must be 3-200 characters.', ['field' => 'title']);
}
if ($categoryId <= 0) {
    jsonResponse(false, 'Please select a category.', ['field' => 'category_id']);
}
if (!is_numeric($price) || (float)$price <= 0) {
    jsonResponse(false, 'Please enter a valid price.', ['field' => 'price']);
}
$price = round((float)$price, 2);
if (strlen($description) < 10) {
    jsonResponse(false, 'Description must be at least 10 characters.', ['field' => 'description']);
}
if (strlen($locationName) < 2) {
    jsonResponse(false, 'Please enter a location name.', ['field' => 'location_name']);
}
if (!validateCoords($lat, $lon)) {
    jsonResponse(false, 'Invalid coordinates.', ['field' => 'listing_lat']);
}

// Handle optional new image
$imagePath = $existing['image_path'];
if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
    $newPath = handleImageUpload($_FILES['image']);
    if ($newPath === false) {
        jsonResponse(false, $GLOBALS['upload_error'] ?? 'Image upload failed.', ['field' => 'image']);
    }
    // Delete old image file if it exists and is not the placeholder
    if (
        $imagePath !== 'uploads/listings/placeholder.jpg'
        && file_exists(__DIR__ . '/../../' . $imagePath)
    ) {
        unlink(__DIR__ . '/../../' . $imagePath);
    }
    $imagePath = $newPath;
}

$pdo->prepare('
    UPDATE listings SET
        category_id   = ?,
        title         = ?,
        price         = ?,
        description   = ?,
        location_name = ?,
        listing_lat   = ?,
        listing_lon   = ?,
        image_path    = ?
    WHERE listing_id = ? AND seller_id = ?
')->execute([
    $categoryId, $title, $price, $description,
    $locationName, (float)$lat, (float)$lon,
    $imagePath, $listingId, $_SESSION['user_id'],
]);

jsonResponse(true, 'Listing updated successfully.');