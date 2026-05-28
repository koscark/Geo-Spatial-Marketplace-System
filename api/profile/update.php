<?php
// ============================================================
// GMS — Update Profile
// POST JSON: { "full_name", "phone", "location_name",
//              "profile_lat", "profile_lon", "bio" }
// ============================================================
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

if (!isLoggedIn()) {
    jsonResponse(false, 'Please log in.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed.');
}

$data         = json_decode(file_get_contents('php://input'), true);
$fullName     = trim($data['full_name']     ?? '');
$phone        = trim($data['phone']         ?? '');
$locationName = sanitize($data['location_name'] ?? '');
$lat          = $data['profile_lat'] ?? null;
$lon          = $data['profile_lon'] ?? null;
$bio          = sanitize($data['bio'] ?? '');

// Validate full name
if (strlen($fullName) < 2 || strlen($fullName) > 100) {
    jsonResponse(false, 'Full name must be 2-100 characters.', ['field' => 'full_name']);
}
if (!preg_match('/^[a-zA-Z\s\-]+$/', $fullName)) {
    jsonResponse(false, 'Full name can only contain letters, spaces, or hyphens.', ['field' => 'full_name']);
}

// Validate phone
if (!preg_match('/^\+?[0-9]{9,15}$/', $phone)) {
    jsonResponse(false, 'Please enter a valid phone number.', ['field' => 'phone']);
}

// Validate coordinates if provided
if ($lat !== null && $lon !== null && $lat !== '' && $lon !== '') {
    if (!validateCoords($lat, $lon)) {
        jsonResponse(false, 'Invalid coordinates.', ['field' => 'profile_lat']);
    }
    $lat = (float) $lat;
    $lon = (float) $lon;
} else {
    $lat = null;
    $lon = null;
}

$pdo = getDB();
$pdo->prepare('
    UPDATE users SET
        full_name     = ?,
        phone         = ?,
        location_name = ?,
        profile_lat   = ?,
        profile_lon   = ?,
        bio           = ?
    WHERE user_id = ?
')->execute([
    $fullName, $phone, $locationName,
    $lat, $lon, $bio,
    $_SESSION['user_id'],
]);

// Update session name
$_SESSION['full_name'] = $fullName;

jsonResponse(true, 'Profile updated successfully.');