<?php
// ============================================================
// GMS System — General Utility Functions
// ============================================================
require_once __DIR__ . '/config.php';

// ------------------------------------------------------------
// sanitize($input)
// Always call on user-submitted strings before display.
// ------------------------------------------------------------
function sanitize(string $input): string {
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

// ------------------------------------------------------------
// formatPrice($price)
// e.g. 15000 → "KES 15,000.00"
// ------------------------------------------------------------
function formatPrice(float $price): string {
    return 'KES ' . number_format($price, 2);
}

// ------------------------------------------------------------
// validateCoords($lat, $lon)
// Returns true if both values are valid decimal coordinates.
// ------------------------------------------------------------
function validateCoords($lat, $lon): bool {
    if (!is_numeric($lat) || !is_numeric($lon)) return false;
    return ((float)$lat >= -90  && (float)$lat <= 90)
        && ((float)$lon >= -180 && (float)$lon <= 180);
}

// ------------------------------------------------------------
// generateCode()
// Returns a random 6-digit numeric string.
// ------------------------------------------------------------
function generateCode(): string {
    return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
}

// ------------------------------------------------------------
// handleImageUpload($fileArray)
// Validates and saves an uploaded image.
//
// Returns:
//   string  — relative path e.g. "uploads/listings/img_abc.jpg"
//   false   — validation failed; error in $GLOBALS['upload_error']
// ------------------------------------------------------------
function handleImageUpload(array $fileArray): string|false {
    if ($fileArray['error'] === UPLOAD_ERR_NO_FILE) {
        $GLOBALS['upload_error'] = 'An image is required.';
        return false;
    }

    if ($fileArray['error'] !== UPLOAD_ERR_OK) {
        $GLOBALS['upload_error'] = 'Upload failed. Please try again.';
        return false;
    }

    if ($fileArray['size'] > MAX_UPLOAD_BYTES) {
        $GLOBALS['upload_error'] = 'Image must be smaller than 2MB.';
        return false;
    }

    // Check real MIME type — never trust browser-supplied type
    $finfo    = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $fileArray['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mimeType, ALLOWED_MIME_TYPES, true)) {
        $GLOBALS['upload_error'] = 'Only JPEG, PNG, GIF, and WebP images are allowed.';
        return false;
    }

    $extension = match($mimeType) {
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp',
        default      => 'jpg',
    };

    $filename     = 'img_' . uniqid('', true) . '.' . $extension;
    $destination  = UPLOAD_DIR . $filename;
    $relativePath = 'uploads/listings/' . $filename;

    if (!move_uploaded_file($fileArray['tmp_name'], $destination)) {
        $GLOBALS['upload_error'] = 'Could not save image. Check folder permissions.';
        return false;
    }

    return $relativePath;
}

// ------------------------------------------------------------
// jsonResponse($success, $message, $data)
// Sends a JSON response and exits.
// Used by all api/ files.
// ------------------------------------------------------------
function jsonResponse(bool $success, string $message = '', array $data = []): void {
    header('Content-Type: application/json');
    echo json_encode(array_merge(
        ['success' => $success, 'message' => $message],
        $data
    ));
    exit;
}

// ------------------------------------------------------------
// validatePassword($password)
// Returns empty string if valid, error message if not.
// Enforced server-side to match client-side rules in main.js.
// ------------------------------------------------------------
function validatePassword(string $password): string {
    if (strlen($password) < 8 || strlen($password) > 12) {
        return 'Password must be 8-12 characters.';
    }
    if (!preg_match('/[A-Z]/', $password)) {
        return 'Password must contain at least one uppercase letter.';
    }
    if (!preg_match('/[a-z]/', $password)) {
        return 'Password must contain at least one lowercase letter.';
    }
    if (!preg_match('/[0-9]/', $password)) {
        return 'Password must contain at least one number.';
    }
    if (!preg_match('/[!@#$%^&*]/', $password)) {
        return 'Password must contain at least one special character (!@#$%^&*).';
    }
    if (in_array(strtolower($password), ['password', '12345678', 'qwerty'])) {
        return 'Password is too common. Please choose a stronger password.';
    }
    return '';
}