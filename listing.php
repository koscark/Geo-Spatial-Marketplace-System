<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$listingId = (int) ($_GET['id'] ?? 0);
if ($listingId <= 0) {
    header('Location: ' . SITE_URL . '/index.php');
    exit;
}

$pdo  = getDB();
$stmt = $pdo->prepare('
    SELECT
        l.listing_id, l.title, l.price, l.description,
        l.location_name, l.listing_lat, l.listing_lon,
        l.image_path, l.views, l.created_at, l.status,
        c.name          AS category,
        u.full_name     AS seller_name,
        u.phone         AS seller_phone,
        u.location_name AS seller_area,
        u.bio           AS seller_bio
    FROM listings l
    JOIN categories c ON l.category_id = c.category_id
    JOIN users      u ON l.seller_id   = u.user_id
    WHERE l.listing_id = ?
    AND   l.status     = \'active\'
    AND   u.status     = \'active\'
');
$stmt->execute([$listingId]);
$listing = $stmt->fetch();

if (!$listing) {
    header('Location: ' . SITE_URL . '/index.php?msg=not_found');
    exit;
}

$dist = isset($_GET['dist']) ? (float) $_GET['dist'] : null;

// Determine if image is real (not placeholder, not empty)
$hasImage = !empty($listing['image_path'])
    && $listing['image_path'] !== 'uploads/listings/placeholder.jpg';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($listing['title']) ?> — GMS</title>
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
</head>
<body>

<?php require_once __DIR__ . '/includes/nav.php'; ?>

<div class="container">

    <a href="javascript:history.back()" class="back-link">← Back to results</a>

    <div class="listing-detail">

        <!-- Image -->
        <div class="detail-image">
            <?php if ($hasImage): ?>
                <img src="<?= SITE_URL . '/' . htmlspecialchars($listing['image_path']) ?>"
                     alt="<?= htmlspecialchars($listing['title']) ?>">
            <?php else: ?>
                <div class="no-image no-image-large">No Image Available</div>
            <?php endif; ?>
        </div>

        <!-- Details -->
        <div class="detail-body">

            <div class="detail-category"><?= htmlspecialchars($listing['category']) ?></div>
            <h1 class="detail-title"><?= htmlspecialchars($listing['title']) ?></h1>
            <div class="detail-price"><?= formatPrice($listing['price']) ?></div>

            <div class="detail-location">
                📍 <?= htmlspecialchars($listing['location_name']) ?>
                <?php if ($dist !== null && $dist >= 0): ?>
                    &nbsp;<span class="distance-badge">🏃 <?= number_format($dist, 2) ?> km away</span>
                <?php endif; ?>
            </div>

            <div class="detail-section">
                <h3>Description</h3>
                <p><?= nl2br(htmlspecialchars($listing['description'])) ?></p>
            </div>

            <!-- Seller Contact -->
            <div class="seller-card">
                <h3>Seller Information</h3>
                <p class="seller-name">
                    <strong><?= htmlspecialchars($listing['seller_name']) ?></strong>
                </p>
                <?php if ($listing['seller_area']): ?>
                    <p class="seller-area">📍 <?= htmlspecialchars($listing['seller_area']) ?></p>
                <?php endif; ?>
                <?php if ($listing['seller_bio']): ?>
                    <p class="seller-bio"><?= htmlspecialchars($listing['seller_bio']) ?></p>
                <?php endif; ?>

                <?php if (isLoggedIn()): ?>
                    <div class="contact-box">
                        <p class="contact-label">Contact Seller</p>
                        <a href="tel:<?= htmlspecialchars($listing['seller_phone']) ?>"
                           class="btn btn-primary btn-contact">
                            📞 <?= htmlspecialchars($listing['seller_phone']) ?>
                        </a>
                    </div>
                <?php else: ?>
                    <div class="contact-box contact-locked">
                        <p>🔒 Log in to see the seller's contact number.</p>
                        <a href="<?= SITE_URL ?>/login.php" class="btn btn-primary">
                            Log In to Contact
                        </a>
                        <a href="<?= SITE_URL ?>/register.php" class="btn btn-secondary">
                            Register Free
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <div class="detail-meta">
                <small>
                    Posted: <?= date('d M Y', strtotime($listing['created_at'])) ?>
                    &nbsp;|&nbsp;
                    <?= $listing['views'] ?> view<?= $listing['views'] !== 1 ? 's' : '' ?>
                </small>
            </div>

        </div>
    </div>
</div>

<script>
fetch('<?= SITE_URL ?>/api/listings/view.php', {
    method:  'POST',
    headers: { 'Content-Type': 'application/json' },
    body:    JSON.stringify({ listing_id: <?= $listing['listing_id'] ?> }),
});
</script>

</body>
</html>