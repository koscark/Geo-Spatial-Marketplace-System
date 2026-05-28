<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole('seller');

$pdo  = getDB();
$stmt = $pdo->prepare(
    'SELECT full_name, email, phone, location_name,
            profile_lat, profile_lon, bio
     FROM users WHERE user_id = ?'
);
$stmt->execute([$_SESSION['user_id']]);
$seller = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile — GMS</title>
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
</head>
<body>

<?php require_once __DIR__ . '/../includes/nav.php'; ?>

<div class="container">
    <div class="page-header">
        <h2>My Profile</h2>
    </div>

    <div id="form_error"   class="alert alert-error"   style="display:none;"></div>
    <div id="form_success" class="alert alert-success" style="display:none;"></div>

    <form id="profileForm">

        <div class="form-group">
            <label>Email Address</label>
            <input type="email" value="<?= htmlspecialchars($seller['email']) ?>"
                   disabled class="input-disabled">
            <small class="hint">Email cannot be changed.</small>
        </div>

        <div class="form-group">
            <label for="full_name">Full Name <span class="required">*</span></label>
            <input type="text" id="full_name" name="full_name"
                   value="<?= htmlspecialchars($seller['full_name']) ?>" required>
            <span class="error" id="full_name_error"></span>
        </div>

        <div class="form-group">
            <label for="phone">Phone Number <span class="required">*</span></label>
            <input type="tel" id="phone" name="phone"
                   value="<?= htmlspecialchars($seller['phone']) ?>" required>
            <span class="error" id="phone_error"></span>
        </div>

        <div class="form-group">
            <label for="bio">Bio <span class="optional">(optional)</span></label>
            <textarea id="bio" name="bio" rows="3"
                      placeholder="Tell buyers about yourself..."><?=
                htmlspecialchars($seller['bio'] ?? '')
            ?></textarea>
        </div>

        <div class="form-section-title">📍 Your Location</div>
        <p class="hint">This is used as the default location for new listings.</p>

        <div class="form-group">
            <label for="location_name">Area Name</label>
            <input type="text" id="location_name" name="location_name"
                   value="<?= htmlspecialchars($seller['location_name'] ?? '') ?>"
                   placeholder="e.g. Westlands, Nairobi">
        </div>

        <div class="location-capture">
            <button type="button" id="detectLocationBtn" class="btn btn-secondary">
                📍 Detect My Location
            </button>
            <span id="location_status" class="location-status"></span>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="profile_lat">Latitude</label>
                <input type="text" id="profile_lat" name="profile_lat"
                       value="<?= htmlspecialchars($seller['profile_lat'] ?? '') ?>"
                       placeholder="e.g. -1.286389">
                <span class="error" id="profile_lat_error"></span>
            </div>
            <div class="form-group">
                <label for="profile_lon">Longitude</label>
                <input type="text" id="profile_lon" name="profile_lon"
                       value="<?= htmlspecialchars($seller['profile_lon'] ?? '') ?>"
                       placeholder="e.g. 36.817223">
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" id="saveBtn" class="btn btn-primary">
                Save Profile
            </button>
        </div>
    </form>
</div>

<script src="<?= SITE_URL ?>/assets/js/geolocation.js"></script>
<script>
document.getElementById('profileForm').addEventListener('submit', function(e) {
    e.preventDefault();
    document.querySelectorAll('.error').forEach(el => el.textContent = '');
    document.getElementById('form_error').style.display   = 'none';
    document.getElementById('form_success').style.display = 'none';

    const btn = document.getElementById('saveBtn');
    btn.disabled    = true;
    btn.textContent = 'Saving...';

    fetch('<?= SITE_URL ?>/api/profile/update.php', {
        method:  'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            full_name:     document.getElementById('full_name').value.trim(),
            phone:         document.getElementById('phone').value.trim(),
            location_name: document.getElementById('location_name').value.trim(),
            profile_lat:   document.getElementById('profile_lat').value.trim(),
            profile_lon:   document.getElementById('profile_lon').value.trim(),
            bio:           document.getElementById('bio').value.trim(),
        }),
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            const box = document.getElementById('form_success');
            box.textContent = data.message;
            box.style.display = 'block';
        } else {
            const box = document.getElementById('form_error');
            box.textContent = data.message;
            box.style.display = 'block';
            if (data.field) {
                const errEl = document.getElementById(data.field + '_error');
                if (errEl) errEl.textContent = data.message;
            }
        }
        btn.disabled    = false;
        btn.textContent = 'Save Profile';
    })
    .catch(() => {
        document.getElementById('form_error').textContent = 'An error occurred.';
        document.getElementById('form_error').style.display = 'block';
        btn.disabled    = false;
        btn.textContent = 'Save Profile';
    });
});
</script>

</body>
</html>