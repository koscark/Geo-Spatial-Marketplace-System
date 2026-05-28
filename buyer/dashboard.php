<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole('buyer');

$pdo  = getDB();

// Fetch categories for filter
$categories = $pdo->query(
    'SELECT category_id, name FROM categories WHERE status = \'active\' ORDER BY name'
)->fetchAll();

// Fetch buyer's saved location
$stmt = $pdo->prepare(
    'SELECT profile_lat, profile_lon, location_name FROM users WHERE user_id = ?'
);
$stmt->execute([$_SESSION['user_id']]);
$buyer = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search — GMS</title>
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
</head>
<body>

<?php require_once __DIR__ . '/../includes/nav.php'; ?>

<div class="search-section">
    <div class="search-card">

        <h2 class="search-title">Find Products Near You</h2>

        <!-- Location Bar -->
        <div class="location-bar">
            <div class="location-inputs">
                <!-- Pre-fill from saved profile location -->
                <input type="hidden" id="user_lat"
                       value="<?= htmlspecialchars($buyer['profile_lat'] ?? '') ?>">
                <input type="hidden" id="user_lon"
                       value="<?= htmlspecialchars($buyer['profile_lon'] ?? '') ?>">
                <span id="location_display" class="location-display">
                    <?php if ($buyer['profile_lat'] && $buyer['profile_lon']): ?>
                        📍 <?= htmlspecialchars($buyer['location_name'] ?? 'Saved location') ?>
                    <?php else: ?>
                        📍 Location not set
                    <?php endif; ?>
                </span>
            </div>
            <button type="button" id="detectLocationBtn" class="btn btn-secondary">
                📍 Detect Location
            </button>
        </div>

<!-- Manual location entry — always visible -->
        <div id="manual_location" class="manual-location">
            <p class="hint">Or enter coordinates manually to search from a specific location:</p>
            <div class="form-row">
                <div class="form-group">
                    <label for="manual_lat">Latitude</label>
                    <input type="text" id="manual_lat"
                           placeholder="e.g. -1.286389">
                </div>
                <div class="form-group">
                    <label for="manual_lon">Longitude</label>
                    <input type="text" id="manual_lon"
                           placeholder="e.g. 36.817223">
                </div>
                <div class="form-group form-group-btn">
                    <button type="button" id="setManualBtn" class="btn btn-secondary">
                        Set Location
                    </button>
                </div>
            </div>
        </div>

        <span id="location_status" class="location-status"></span>

        <!-- Search Form -->
        <form id="searchForm" class="search-form">
            <div class="search-row">
                <div class="search-field search-field-keyword">
                    <input type="text" id="keyword" name="keyword"
                           placeholder="What are you looking for?">
                </div>
                <div class="search-field search-field-category">
                    <select id="category_id" name="category_id">
                        <option value="0">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['category_id'] ?>">
                                <?= htmlspecialchars($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="search-field search-field-radius">
                    <select id="radius" name="radius">
                        <option value="all">All Distances</option>
                        <option value="5">Within 5 km</option>
                        <option value="10">Within 10 km</option>
                        <option value="20" selected>Within 20 km</option>
                        <option value="50">Within 50 km</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary btn-search">
                    🔍 Search
                </button>
            </div>
        </form>

        <div id="resultsCount" class="results-count"></div>
    </div>
</div>

<div class="container">
    <div id="searchResults" class="listings-grid"></div>
</div>

<script>window.GMS_SITE_URL = '<?= SITE_URL ?>';</script>
<script src="<?= SITE_URL ?>/assets/js/geolocation.js"></script>
<script src="<?= SITE_URL ?>/assets/js/search.js"></script>

<script>
// Location display + manual entry (same as index.php)
const userLatField    = document.getElementById('user_lat');
const userLonField    = document.getElementById('user_lon');
const locationDisplay = document.getElementById('location_display');
const locationStatus  = document.getElementById('location_status');

function updateLocationDisplay() {
    const lat = userLatField.value;
    const lon = userLonField.value;
    if (lat && lon) {
        locationDisplay.textContent =
            '📍 ' + parseFloat(lat).toFixed(4) + ', ' + parseFloat(lon).toFixed(4);
        locationDisplay.style.color = '#2E7D32';
    }
}

// If saved location exists, update display on load
if (userLatField.value && userLonField.value) {
    updateLocationDisplay();
}

setInterval(() => {
    if (userLatField.value && userLonField.value) updateLocationDisplay();
}, 500);

// Manual location
document.getElementById('setManualBtn')?.addEventListener('click', () => {
    const lat = parseFloat(document.getElementById('manual_lat').value.trim());
    const lon = parseFloat(document.getElementById('manual_lon').value.trim());
    if (isNaN(lat) || isNaN(lon) || lat < -90 || lat > 90 || lon < -180 || lon > 180) {
        locationStatus.textContent = 'Invalid coordinates.';
        locationStatus.style.color = '#D32F2F';
        return;
    }
    userLatField.value = lat.toFixed(6);
    userLonField.value = lon.toFixed(6);
    updateLocationDisplay();
    locationStatus.textContent = '✅ Manual location set.';
    locationStatus.style.color = '#2E7D32';
    manualDiv.style.display    = 'none';
});

// Auto-run search if buyer has a saved location
<?php if ($buyer['profile_lat'] && $buyer['profile_lon']): ?>
document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('searchForm').dispatchEvent(new Event('submit'));
});
<?php endif; ?>
</script>

</body>
</html>