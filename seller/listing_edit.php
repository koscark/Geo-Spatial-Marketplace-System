<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole('seller');

$listingId = (int) ($_GET['id'] ?? 0);
if ($listingId <= 0) {
    header('Location: ' . SITE_URL . '/seller/dashboard.php');
    exit;
}

$pdo  = getDB();
$stmt = $pdo->prepare('
    SELECT l.*, c.category_id AS sel_cat
    FROM listings l
    JOIN categories c ON l.category_id = c.category_id
    WHERE l.listing_id = ? AND l.seller_id = ?
');
$stmt->execute([$listingId, $_SESSION['user_id']]);
$listing = $stmt->fetch();

if (!$listing) {
    header('Location: ' . SITE_URL . '/seller/dashboard.php');
    exit;
}

$categories = $pdo->query(
    'SELECT category_id, name FROM categories WHERE status = \'active\' ORDER BY name'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Listing — GMS</title>
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
</head>
<body>

<?php require_once __DIR__ . '/../includes/nav.php'; ?>

<div class="container">
    <div class="page-header">
        <h2>Edit Listing</h2>
    </div>

    <div id="form_error"   class="alert alert-error"   style="display:none;"></div>
    <div id="form_success" class="alert alert-success" style="display:none;"></div>

    <form id="editListingForm" enctype="multipart/form-data">
        <?= csrfField() ?>
        <input type="hidden" name="listing_id" value="<?= $listing['listing_id'] ?>">

        <div class="form-group">
            <label for="title">Title <span class="required">*</span></label>
            <input type="text" id="title" name="title"
                   value="<?= htmlspecialchars($listing['title']) ?>" required>
            <span class="error" id="title_error"></span>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="category_id">Category <span class="required">*</span></label>
                <select id="category_id" name="category_id" required>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['category_id'] ?>"
                            <?= $cat['category_id'] == $listing['category_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <span class="error" id="category_id_error"></span>
            </div>
            <div class="form-group">
                <label for="price">Price (KES) <span class="required">*</span></label>
                <input type="number" id="price" name="price"
                       value="<?= $listing['price'] ?>"
                       min="1" step="0.01" required>
                <span class="error" id="price_error"></span>
            </div>
        </div>

        <div class="form-group">
            <label for="description">Description <span class="required">*</span></label>
            <textarea id="description" name="description"
                      rows="4"><?= htmlspecialchars($listing['description']) ?></textarea>
            <span class="error" id="description_error"></span>
        </div>

        <div class="form-group">
            <label for="image">Update Image <span class="optional">(optional)</span></label>
            <?php if ($listing['image_path'] && $listing['image_path'] !== 'uploads/listings/placeholder.jpg'): ?>
                <div class="current-image">
                    <img src="<?= SITE_URL . '/' . htmlspecialchars($listing['image_path']) ?>"
                         alt="Current image" style="max-height:120px;">
                    <small>Current image. Upload a new one to replace it.</small>
                </div>
            <?php endif; ?>
            <input type="file" id="image" name="image"
                   accept="image/jpeg,image/png,image/gif,image/webp">
            <small class="hint">JPEG, PNG, GIF or WebP. Max 2MB.</small>
            <span class="error" id="image_error"></span>
        </div>

        <div class="form-section-title">📍 Listing Location</div>

        <div class="form-group">
            <label for="location_name">Area Name <span class="required">*</span></label>
            <input type="text" id="location_name" name="location_name"
                   value="<?= htmlspecialchars($listing['location_name']) ?>" required>
            <span class="error" id="location_name_error"></span>
        </div>

        <div class="location-capture">
            <button type="button" id="detectLocationBtn" class="btn btn-secondary">
                📍 Detect My Location
            </button>
            <span id="location_status" class="location-status"></span>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="listing_lat">Latitude <span class="required">*</span></label>
                <input type="text" id="listing_lat" name="listing_lat"
                       value="<?= $listing['listing_lat'] ?>" required>
                <span class="error" id="listing_lat_error"></span>
            </div>
            <div class="form-group">
                <label for="listing_lon">Longitude <span class="required">*</span></label>
                <input type="text" id="listing_lon" name="listing_lon"
                       value="<?= $listing['listing_lon'] ?>" required>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" id="submitBtn" class="btn btn-primary">
                Save Changes
            </button>
            <a href="<?= SITE_URL ?>/seller/dashboard.php"
               class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<script src="<?= SITE_URL ?>/assets/js/geolocation.js"></script>
<script>
document.getElementById('editListingForm').addEventListener('submit', function(e) {
    e.preventDefault();
    document.querySelectorAll('.error').forEach(el => el.textContent = '');
    document.getElementById('form_error').style.display   = 'none';
    document.getElementById('form_success').style.display = 'none';

    const btn = document.getElementById('submitBtn');
    btn.disabled    = true;
    btn.textContent = 'Saving...';

    fetch('<?= SITE_URL ?>/api/listings/edit.php', {
        method: 'POST',
        body:   new FormData(this),
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            const box = document.getElementById('form_success');
            box.textContent = data.message + ' Redirecting...';
            box.style.display = 'block';
            setTimeout(() => {
                window.location.href = '<?= SITE_URL ?>/seller/dashboard.php';
            }, 1500);
        } else {
            const box = document.getElementById('form_error');
            box.textContent = data.message;
            box.style.display = 'block';
            if (data.field) {
                const errEl = document.getElementById(data.field + '_error');
                if (errEl) errEl.textContent = data.message;
            }
            btn.disabled    = false;
            btn.textContent = 'Save Changes';
        }
    })
    .catch(() => {
        document.getElementById('form_error').textContent = 'An error occurred.';
        document.getElementById('form_error').style.display = 'block';
        btn.disabled    = false;
        btn.textContent = 'Save Changes';
    });
});
</script>

</body>
</html>