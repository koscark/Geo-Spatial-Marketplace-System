<?php
// ============================================================
// GMS — Proximity Search (Core Geo-Spatial Engine)
//
// Implements all 4 research objectives:
//   OBJ 1: Receives validated user coordinates
//   OBJ 2: Haversine distance calculation
//   OBJ 3: Radius-based filtering + proximity sorting
//   OBJ 4: Returns structured result set for display
//
// POST JSON: {
//   "user_lat":    float,   // buyer latitude
//   "user_lon":    float,   // buyer longitude
//   "radius":      int,     // 5 | 10 | 20 | 50
//   "keyword":     string,  // optional
//   "category_id": int      // optional, 0 = all
// }
// ============================================================
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/haversine.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed.');
}

$data = json_decode(file_get_contents('php://input'), true);
$userLat    = $data['user_lat']    ?? null;
$userLon    = $data['user_lon']    ?? null;
$radius     = $data['radius'] ?? 0;
$allDistances = ($radius === 'all' || $radius === 0 || $radius === '0');
$radius     = $allDistances ? 0 : (int) $radius;
$keyword    = trim($data['keyword']    ?? '');
$categoryId = (int) ($data['category_id'] ?? 0);

// ============================================================
// OBJ 1 — Validate captured coordinates
// ============================================================
if (!validateCoords($userLat, $userLon)) {
    jsonResponse(false, 'Invalid location. Please set your location and try again.');
}

$userLat = (float) $userLat;
$userLon = (float) $userLon;

// Validate radius
if (!$allDistances && !in_array($radius, [5, 10, 20, 50], true)) {
    jsonResponse(false, 'Please select a valid search radius.');
}

// ============================================================
// OBJ 3 — Bounding Box Pre-Filter (SQL stage)
// Reduces the candidate set before the expensive Haversine
// calculation runs. 1 degree latitude ≈ 111 km.
// ============================================================
$latDelta = $radius / 111.0;
$lonDelta = $radius / (111.0 * cos(deg2rad($userLat)));

$minLat = $userLat - $latDelta;
$maxLat = $userLat + $latDelta;
$minLon = $userLon - $lonDelta;
$maxLon = $userLon + $lonDelta;

// Build SQL query with optional keyword and category filters
// ============================================================
// OBJ 3 — Bounding Box Pre-Filter (SQL stage)
// Skipped entirely when "All Distances" is selected.
// ============================================================
$pdo    = getDB();
$params = [];

$sql = '
    SELECT
        l.listing_id,
        l.title,
        l.price,
        l.description,
        l.location_name,
        l.listing_lat,
        l.listing_lon,
        l.image_path,
        l.views,
        l.created_at,
        c.name       AS category,
        u.full_name  AS seller_name,
        u.phone      AS seller_phone,
        u.user_id    AS seller_id
    FROM listings l
    JOIN categories c ON l.category_id = c.category_id
    JOIN users      u ON l.seller_id   = u.user_id
    WHERE l.status = \'active\'
    AND   u.status = \'active\'
';

// Apply bounding box only when a specific radius is selected
if (!$allDistances) {
    $latDelta = $radius / 111.0;
    $lonDelta = $radius / (111.0 * cos(deg2rad($userLat)));
    $minLat   = $userLat - $latDelta;
    $maxLat   = $userLat + $latDelta;
    $minLon   = $userLon - $lonDelta;
    $maxLon   = $userLon + $lonDelta;
    $sql     .= ' AND l.listing_lat BETWEEN ? AND ?
                  AND l.listing_lon BETWEEN ? AND ?';
    $params   = [$minLat, $maxLat, $minLon, $maxLon];
}

if (!empty($keyword)) {
    $sql     .= ' AND (l.title LIKE ? OR l.description LIKE ?)';
    $params[] = '%' . $keyword . '%';
    $params[] = '%' . $keyword . '%';
}

if ($categoryId > 0) {
    $sql     .= ' AND l.category_id = ?';
    $params[] = $categoryId;
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$candidates = $stmt->fetchAll();

// ============================================================
// OBJ 2 — Haversine Distance Calculation
// Applied to each candidate from the bounding box pre-filter.
// ============================================================
$results = [];

foreach ($candidates as $listing) {
    $distance = calculateDistance(
        $userLat,
        $userLon,
        (float) $listing['listing_lat'],
        (float) $listing['listing_lon']
    );

    // ========================================================
    // OBJ 3 — Precise radius filter
    // Skipped when All Distances is selected — every listing
    // passes through regardless of distance.
    // ========================================================
    if ($allDistances || $distance <= $radius) {
        $listing['distance_km'] = $distance;
        $results[] = $listing;
    }
}

// ============================================================
// OBJ 3 — Sort by distance ascending (nearest first)
// ============================================================
usort($results, fn($a, $b) => $a['distance_km'] <=> $b['distance_km']);

// ============================================================
// Log search to search_logs for reports
// ============================================================
$userId = isLoggedIn() ? $_SESSION['user_id'] : null;

$pdo->prepare('
    INSERT INTO search_logs
        (user_id, radius_km, keyword, category_id, results_count)
    VALUES (?, ?, ?, ?, ?)
')->execute([
    $userId,
    $allDistances ? 0 : $radius,
    $keyword ?: null,
    $categoryId > 0 ? $categoryId : null,
    count($results),
]);

// ============================================================
// OBJ 4 — Build structured result set for display interface
// Format price and distance here so display layer is simple.
// Hide seller phone from guests.
// ============================================================
$isLoggedIn = isLoggedIn();

$formatted = array_map(function($l) use ($isLoggedIn) {
    return [
        'listing_id'    => $l['listing_id'],
        'title'         => htmlspecialchars($l['title']),
        'category'      => htmlspecialchars($l['category']),
        'price'         => formatPrice($l['price']),
        'price_raw'     => $l['price'],
        'description'   => htmlspecialchars(substr($l['description'], 0, 120))
                           . (strlen($l['description']) > 120 ? '...' : ''),
        'location_name' => htmlspecialchars($l['location_name']),
        'distance_km'   => $l['distance_km'],
        'distance_label'=> number_format($l['distance_km'], 2) . ' km away',
        'image_path'    => htmlspecialchars($l['image_path']),
        'seller_name'   => htmlspecialchars($l['seller_name']),
        'seller_phone'  => $isLoggedIn
                           ? htmlspecialchars($l['seller_phone'])
                           : null,
        'listing_url'   => SITE_URL . '/listing.php?id=' . $l['listing_id'],
    ];
}, $results);

jsonResponse(true, count($formatted) . ' listing(s) found.', [
    'count'    => count($formatted),
    'listings' => $formatted,
]);