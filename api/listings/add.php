<?php
// ============================================================
// GMS — Add Listing
// POST: multipart/form-data (has image file)
// Fields: title, category_id, price, description,
//         location_name, listing_lat, listing_lon, csrf_token
// ============================================================
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

// Must be an active seller
if (!isLoggedIn() || $_SESSION['role'] !== 'seller') {
    jsonResponse(false, 'Access denied.');
}

// Re-check status in DB
$pdo  = getDB();
$stmt = $pdo->prepare('SELECT status FROM users WHERE user_id = ?');
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();
if (!$user || $user['status'] !== 'active') {
    jsonResponse(false, 'Your account is not active.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed.');
}

// Validate CSRF
if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
    jsonResponse(false, 'Invalid form submission.');
}

// Collect and validate fields
$title        = sanitize($_POST['title']         ?? '');
$categoryId   = (int) ($_POST['category_id']     ?? 0);
$price        = trim($_POST['price']             ?? '');
$description  = sanitize($_POST['description']   ?? '');
$locationName = sanitize($_POST['location_name'] ?? '');
$lat          = trim($_POST['listing_lat']        ?? '');
$lon          = trim($_POST['listing_lon']        ?? '');

// Title
if (strlen($title) < 3 || strlen($title) > 200) {
    jsonResponse(false, 'Title must be 3-200 characters.', ['field' => 'title']);
}

// Category
if ($categoryId <= 0) {
    jsonResponse(false, 'Please select a category.', ['field' => 'category_id']);
}
$catStmt = $pdo->prepare(
    'SELECT category_id FROM categories WHERE category_id = ? AND status = \'active\''
);
$catStmt->execute([$categoryId]);
if (!$catStmt->fetch()) {
    jsonResponse(false, 'Invalid category selected.', ['field' => 'category_id']);
}

// Price
if (!is_numeric($price) || (float)$price <= 0) {
    jsonResponse(false, 'Please enter a valid price.', ['field' => 'price']);
}
$price = round((float)$price, 2);

// Description
if (strlen($description) < 10) {
    jsonResponse(false, 'Description must be at least 10 characters.', ['field' => 'description']);
}

// Location name
if (strlen($locationName) < 2) {
    jsonResponse(false, 'Please enter a location name.', ['field' => 'location_name']);
}

// Coordinates
if (!validateCoords($lat, $lon)) {
    jsonResponse(false, 'Invalid coordinates. Use the location picker or enter valid values.', ['field' => 'listing_lat']);
}

// Image upload — required
if (!isset($_FILES['image'])) {
    jsonResponse(false, 'Please upload a product image.', ['field' => 'image']);
}

$imagePath = handleImageUpload($_FILES['image']);
if ($imagePath === false) {
    jsonResponse(false, $GLOBALS['upload_error'] ?? 'Image upload failed.', ['field' => 'image']);
}

// Insert listing
$pdo->prepare('
    INSERT INTO listings
        (seller_id, category_id, title, price, description,
         location_name, listing_lat, listing_lon, image_path, status)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, \'active\')
')->execute([
    $_SESSION['user_id'],
    $categoryId,
    $title,
    $price,
    $description,
    $locationName,
    (float)$lat,
    (float)$lon,
    $imagePath,
]);

jsonResponse(true, 'Listing posted successfully.', [
    'listing_id' => (int) $pdo->lastInsertId(),
]);