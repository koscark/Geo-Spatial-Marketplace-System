<?php
// ============================================================
// GMS System — Central Configuration
// ============================================================

date_default_timezone_set('Africa/Nairobi');

define('DEV_MODE', false);

define('DB_HOST', 'localhost');
define('DB_NAME', 'gms_db');
define('DB_USER', 'root');
define('DB_PASS', '');

define('SITE_URL', 'http://localhost/GMS-System');

define('SESSION_NAME', 'gms_session');

define('MAX_UPLOAD_BYTES', 2 * 1024 * 1024);
define('ALLOWED_MIME_TYPES', ['image/jpeg','image/png','image/gif','image/webp']);
define('UPLOAD_DIR', __DIR__ . '/../uploads/listings/');

define('LOG_DIR', __DIR__ . '/../logs/');