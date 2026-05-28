<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$pdo = getDB();

$categories = $pdo->query(
    'SELECT category_id, name FROM categories WHERE status = \'active\' ORDER BY name'
)->fetchAll();

$recent = $pdo->query('
    SELECT l.listing_id, l.title, l.price, l.image_path,
           l.location_name, c.name AS category
    FROM listings l
    JOIN categories c ON l.category_id = c.category_id
    JOIN users u ON l.seller_id = u.user_id
    WHERE l.status = \'active\' AND u.status = \'active\'
    ORDER BY l.created_at DESC
    LIMIT 8
')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GMS — Geo-Spatial Marketplace</title>
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
</head>
<body>

<?php require_once __DIR__ . '/includes/nav.php'; ?>

<!-- Hero Section -->
<div class="hero">
    <div class="hero-content">
        <h1 class="hero-title">Find Products <span class="hero-accent">Near You</span></h1>
        <p class="hero-subtitle">
            Discover listings within your neighbourhood.
            Search by distance, not just by keyword.
        </p>
    </div>
</div>

<!-- Search Section -->
<div class="search-section">
    <div class="search-card">

        <!-- Hidden coordinate fields -->
        <input type="hidden" id="user_lat" value="">
        <input type="hidden" id="user_lon" value="">

        <!-- Location Bar -->
        <div class="location-bar">
            <span id="location_display" class="location-display">
                📍 Location not set
            </span>
            <button type="button" id="detectLocationBtn" class="btn btn-secondary">
                📍 Detect Location
            </button>
        </div>

        <span id="location_status" class="location-status"></span>

        <!-- Manual location entry — always visible -->
        <div class="manual-location">
            <p class="hint">Or enter coordinates manually to search from a specific location:</p>
            <div class="form-row">
                <div class="form-group">
                    <label for="manual_lat">Latitude</label>
                    <input type="text" id="manual_lat" placeholder="e.g. -1.286389">
                </div>
                <div class="form-group">
                    <label for="manual_lon">Longitude</label>
                    <input type="text" id="manual_lon" placeholder="e.g. 36.817223">
                </div>
                <div class="form-group form-group-btn">
                    <button type="button" id="setManualBtn" class="btn btn-secondary">
                        Set Location
                    </button>
                </div>
            </div>
        </div>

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

<!-- Search Results / Recent Listings -->
<div class="container">
    <div id="searchResults" class="listings-grid">
        <?php if (!empty($recent)): ?>
            <div class="section-label" style="grid-column:1/-1;">
                <h3>Recent Listings</h3>
                <p>Set your location and search to find products near you.</p>
            </div>
            <?php foreach ($recent as $l): ?>
                <div class="listing-card">
                    <div class="card-image">
                        <?php if ($l['image_path'] && $l['image_path'] !== 'uploads/listings/placeholder.jpg'): ?>
                            <img src="<?= SITE_URL . '/' . htmlspecialchars($l['image_path']) ?>"
                                 alt="<?= htmlspecialchars($l['title']) ?>" loading="lazy">
                        <?php else: ?>
                            <div class="no-image">No Image</div>
                        <?php endif; ?>
                    </div>
                    <div class="card-body">
                        <div class="card-category"><?= htmlspecialchars($l['category']) ?></div>
                        <h3 class="card-title"><?= htmlspecialchars($l['title']) ?></h3>
                        <div class="card-price"><?= formatPrice($l['price']) ?></div>
                        <div class="card-meta">
                            <span class="card-location">
                                📍 <?= htmlspecialchars($l['location_name']) ?>
                            </span>
                        </div>
                        <a href="<?= SITE_URL ?>/listing.php?id=<?= $l['listing_id'] ?>"
                           class="btn btn-primary btn-block">View Details</a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Set GMS_SITE_URL before loading JS files -->
<script>window.GMS_SITE_URL = '<?= SITE_URL ?>';</script>
<script src="<?= SITE_URL ?>/assets/js/geolocation.js"></script>
<script src="<?= SITE_URL ?>/assets/js/search.js"></script>
<script>
(function() {
    var userLatField    = document.getElementById('user_lat');
    var userLonField    = document.getElementById('user_lon');
    var locationDisplay = document.getElementById('location_display');
    var locationStatus  = document.getElementById('location_status');

    function updateLocationDisplay() {
        var lat = userLatField.value;
        var lon = userLonField.value;
        if (lat && lon) {
            locationDisplay.textContent =
                '📍 Location set: ' + parseFloat(lat).toFixed(4)
                + ', ' + parseFloat(lon).toFixed(4);
            locationDisplay.style.color = '#2E7D32';
        }
    }

    // Poll for geolocation.js setting the hidden fields
    setInterval(function() {
        if (userLatField.value && userLonField.value) {
            updateLocationDisplay();
        }
    }, 500);

    // Manual location set
    document.getElementById('setManualBtn').addEventListener('click', function() {
        var latVal = document.getElementById('manual_lat').value.trim();
        var lonVal = document.getElementById('manual_lon').value.trim();
        var latF   = parseFloat(latVal);
        var lonF   = parseFloat(lonVal);

        if (isNaN(latF) || isNaN(lonF) ||
            latF < -90 || latF > 90 || lonF < -180 || lonF > 180) {
            locationStatus.textContent = 'Invalid coordinates. Latitude: -90 to 90. Longitude: -180 to 180.';
            locationStatus.style.color = '#D32F2F';
            return;
        }

        userLatField.value = latF.toFixed(6);
        userLonField.value = lonF.toFixed(6);
        updateLocationDisplay();
        locationStatus.textContent = '✅ Manual location set.';
        locationStatus.style.color = '#2E7D32';
    });
})();
</script>

</body>
</html>