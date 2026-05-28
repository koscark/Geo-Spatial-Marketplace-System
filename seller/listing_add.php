<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole('seller');

$pdo        = getDB();
$categories = $pdo->query(
    'SELECT category_id, name FROM categories WHERE status = \'active\' ORDER BY name'
)->fetchAll();

// Fetch seller's saved location as default coordinates
$stmt = $pdo->prepare(
    'SELECT profile_lat, profile_lon, location_name FROM users WHERE user_id = ?'
);
$stmt->execute([$_SESSION['user_id']]);
$seller = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Post Listing — GMS</title>
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
</head>
<body>

<?php require_once __DIR__ . '/../includes/nav.php'; ?>

<div class="container">
    <div class="page-header">
        <h2>Post New Listing</h2>
    </div>

    <div id="form_error" class="alert alert-error" style="display:none;"></div>
    <div id="form_success" class="alert alert-success" style="display:none;"></div>

    <form id="addListingForm" enctype="multipart/form-data">
        <?= csrfField() ?>

        <div class="form-group">
            <label for="title">Title <span class="required">*</span></label>
            <input type="text" id="title" name="title"
                   placeholder="e.g. Samsung Galaxy A54 128GB" required>
            <span class="error" id="title_error"></span>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="category_id">Category <span class="required">*</span></label>
                <select id="category_id" name="category_id" required>
                    <option value="">-- Select Category --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['category_id'] ?>">
                            <?= htmlspecialchars($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <span class="error" id="category_id_error"></span>
            </div>

            <div class="form-group">
                <label for="price">Price (KES) <span class="required">*</span></label>
                <input type="number" id="price" name="price"
                       min="1" step="0.01" placeholder="e.g. 15000" required>
                <span class="error" id="price_error"></span>
            </div>
        </div>

        <div class="form-group">
            <label for="description">Description <span class="required">*</span></label>
            <textarea id="description" name="description" rows="4"
                      placeholder="Describe your product in detail..."></textarea>
            <span class="error" id="description_error"></span>
        </div>

        <div class="form-group">
            <label for="image">Product Image <span class="required">*</span></label>
            <input type="file" id="image" name="image"
                   accept="image/jpeg,image/png,image/gif,image/webp" required>
            <small class="hint">JPEG, PNG, GIF or WebP. Max 2MB.</small>
            <span class="error" id="image_error"></span>
            <div id="image_preview" class="image-preview" style="display:none;">
                <img id="preview_img" src="" alt="Preview">
            </div>
        </div>

        <!-- Location Section -->
        <div class="form-section-title">📍 Listing Location</div>

        <div class="form-group">
            <label for="location_name">Area Name <span class="required">*</span></label>
            <input type="text" id="location_name" name="location_name"
                   value="<?= htmlspecialchars($seller['location_name'] ?? '') ?>"
                   placeholder="e.g. Westlands, Nairobi" required>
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
                       value="<?= htmlspecialchars($seller['profile_lat'] ?? '') ?>"
                       placeholder="e.g. -1.286389" required>
                <span class="error" id="listing_lat_error"></span>
            </div>
            <div class="form-group">
                <label for="listing_lon">Longitude <span class="required">*</span></label>
                <input type="text" id="listing_lon" name="listing_lon"
                       value="<?= htmlspecialchars($seller['profile_lon'] ?? '') ?>"
                       placeholder="e.g. 36.817223" required>
            </div>
        </div>

        <small class="hint">
            Click "Detect My Location" to auto-fill coordinates,
            or enter them manually. These determine where your listing
            appears in buyer proximity searches.
        </small>

        <div class="form-actions">
            <button type="submit" id="submitBtn" class="btn btn-primary">
                Post Listing
            </button>
            <a href="<?= SITE_URL ?>/seller/dashboard.php"
               class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<script src="<?= SITE_URL ?>/assets/js/geolocation.js"></script>
<script>
// Image preview
document.getElementById('image').addEventListener('change', function() {
    const file = this.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = e => {
            document.getElementById('preview_img').src = e.target.result;
            document.getElementById('image_preview').style.display = 'block';
        };
        reader.readAsDataURL(file);
    }
});

// Form submit
document.getElementById('addListingForm').addEventListener('submit', function(e) {
    e.preventDefault();

    // Clear errors
    document.querySelectorAll('.error').forEach(el => el.textContent = '');
    document.getElementById('form_error').style.display = 'none';
    document.getElementById('form_success').style.display = 'none';

    // Client-side validation
    const title    = document.getElementById('title').value.trim();
    const catId    = document.getElementById('category_id').value;
    const price    = document.getElementById('price').value;
    const desc     = document.getElementById('description').value.trim();
    const locName  = document.getElementById('location_name').value.trim();
    const lat      = document.getElementById('listing_lat').value.trim();
    const lon      = document.getElementById('listing_lon').value.trim();
    const image    = document.getElementById('image').files[0];

    let hasErrors = false;

    if (title.length < 3) {
        document.getElementById('title_error').textContent = 'Title must be at least 3 characters.';
        hasErrors = true;
    }
    if (!catId) {
        document.getElementById('category_id_error').textContent = 'Please select a category.';
        hasErrors = true;
    }
    if (!price || parseFloat(price) <= 0) {
        document.getElementById('price_error').textContent = 'Please enter a valid price.';
        hasErrors = true;
    }
    if (desc.length < 10) {
        document.getElementById('description_error').textContent = 'Description must be at least 10 characters.';
        hasErrors = true;
    }
    if (!locName) {
        document.getElementById('location_name_error').textContent = 'Please enter an area name.';
        hasErrors = true;
    }
    if (!lat || !lon) {
        document.getElementById('listing_lat_error').textContent = 'Please provide coordinates.';
        hasErrors = true;
    }
    if (!image) {
        document.getElementById('image_error').textContent = 'Please upload a product image.';
        hasErrors = true;
    }
    if (hasErrors) return;

    const btn = document.getElementById('submitBtn');
    btn.disabled    = true;
    btn.textContent = 'Posting...';

    const formData = new FormData(this);

    fetch('<?= SITE_URL ?>/api/listings/add.php', {
        method: 'POST',
        body:   formData,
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
            btn.textContent = 'Post Listing';
        }
    })
    .catch(() => {
        const box = document.getElementById('form_error');
        box.textContent = 'An error occurred. Please try again.';
        box.style.display = 'block';
        btn.disabled    = false;
        btn.textContent = 'Post Listing';
    });
});
</script>

</body>
</html>