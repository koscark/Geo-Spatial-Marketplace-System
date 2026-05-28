<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole('admin');

$pdo = getDB();

// ── Section 1: All Users ──────────────────────────────────────
$allUsers = $pdo->query('
    SELECT user_id, full_name, email, phone, role, status,
           email_verified, location_name, last_login, created_at
    FROM users
    ORDER BY role, created_at DESC
')->fetchAll();

// ── Section 2: All Listings ───────────────────────────────────
$allListings = $pdo->query('
    SELECT l.listing_id, l.title, l.price, l.status, l.views,
           l.location_name, l.listing_lat, l.listing_lon,
           l.created_at, l.updated_at,
           c.name AS category,
           u.full_name AS seller_name, u.email AS seller_email
    FROM listings l
    JOIN categories c ON l.category_id = c.category_id
    JOIN users u ON l.seller_id = u.user_id
    ORDER BY l.created_at DESC
')->fetchAll();

// ── Section 3: Geo-Spatial Index ──────────────────────────────
$geoListings = $pdo->query('
    SELECT l.listing_id, l.title, l.location_name,
           l.listing_lat, l.listing_lon, l.status,
           c.name AS category,
           u.full_name AS seller_name,
           u.location_name AS seller_area
    FROM listings l
    JOIN categories c ON l.category_id = c.category_id
    JOIN users u ON l.seller_id = u.user_id
    ORDER BY l.location_name, l.title
')->fetchAll();

// ── Section 4: Seller Portfolio ───────────────────────────────
$sellers = $pdo->query('
    SELECT u.user_id, u.full_name, u.email, u.phone,
           u.location_name, u.status, u.created_at,
           COUNT(l.listing_id)                 AS listing_count,
           COALESCE(SUM(l.views), 0)           AS total_views,
           COALESCE(ROUND(AVG(l.price), 2), 0) AS avg_price,
           COALESCE(SUM(l.price), 0)           AS total_value
    FROM users u
    LEFT JOIN listings l ON u.user_id = l.seller_id
    WHERE u.role = \'seller\'
    GROUP BY u.user_id
    ORDER BY listing_count DESC
')->fetchAll();

$sellerListings = [];
foreach ($sellers as $s) {
    $st = $pdo->prepare('
        SELECT l.listing_id, l.title, l.price, l.status,
               l.views, l.location_name, l.created_at,
               c.name AS category
        FROM listings l
        JOIN categories c ON l.category_id = c.category_id
        WHERE l.seller_id = ?
        ORDER BY l.created_at DESC
    ');
    $st->execute([$s['user_id']]);
    $sellerListings[$s['user_id']] = $st->fetchAll();
}

// ── Section 5: Search Activity Log ───────────────────────────
$searchLogs = $pdo->query('
    SELECT sl.log_id, sl.radius_km, sl.keyword,
           sl.results_count, sl.searched_at,
           u.full_name AS user_name, u.role AS user_role,
           c.name AS category_name
    FROM search_logs sl
    LEFT JOIN users u ON sl.user_id = u.user_id
    LEFT JOIN categories c ON sl.category_id = c.category_id
    ORDER BY sl.searched_at DESC
')->fetchAll();

// ── Section 6: Price Distribution ────────────────────────────
$priceListings = $pdo->query('
    SELECT l.listing_id, l.title, l.price, l.status, l.location_name,
           c.name AS category,
           u.full_name AS seller_name,
           CASE
               WHEN l.price < 5000               THEN \'Under KES 5,000\'
               WHEN l.price BETWEEN 5000 AND 19999 THEN \'KES 5,000 – 19,999\'
               WHEN l.price BETWEEN 20000 AND 99999 THEN \'KES 20,000 – 99,999\'
               ELSE \'KES 100,000 and above\'
           END AS price_range
    FROM listings l
    JOIN categories c ON l.category_id = c.category_id
    JOIN users u ON l.seller_id = u.user_id
    ORDER BY l.price ASC
')->fetchAll();

// ── Section 7: Platform Activity Timeline ────────────────────
$timeline = $pdo->query('
    SELECT
        d.date_val AS activity_date,
        COALESCE(r.registrations, 0) AS registrations,
        COALESCE(r.reg_names, \'\')   AS reg_names,
        COALESCE(l.new_listings, 0)  AS new_listings,
        COALESCE(l.list_titles, \'\') AS list_titles,
        COALESCE(s.searches, 0)      AS searches
    FROM (
        SELECT CURDATE() - INTERVAL n DAY AS date_val
        FROM (
            SELECT 0 n UNION SELECT 1 UNION SELECT 2 UNION SELECT 3
            UNION SELECT 4 UNION SELECT 5 UNION SELECT 6 UNION SELECT 7
            UNION SELECT 8 UNION SELECT 9 UNION SELECT 10 UNION SELECT 11
            UNION SELECT 12 UNION SELECT 13 UNION SELECT 14 UNION SELECT 15
            UNION SELECT 16 UNION SELECT 17 UNION SELECT 18 UNION SELECT 19
            UNION SELECT 20 UNION SELECT 21 UNION SELECT 22 UNION SELECT 23
            UNION SELECT 24 UNION SELECT 25 UNION SELECT 26 UNION SELECT 27
            UNION SELECT 28 UNION SELECT 29
        ) nums
    ) d
    LEFT JOIN (
        SELECT DATE(created_at) AS reg_date,
               COUNT(*) AS registrations,
               GROUP_CONCAT(full_name ORDER BY created_at SEPARATOR \', \') AS reg_names
        FROM users WHERE role != \'admin\'
        GROUP BY DATE(created_at)
    ) r ON r.reg_date = d.date_val
    LEFT JOIN (
        SELECT DATE(created_at) AS list_date,
               COUNT(*) AS new_listings,
               GROUP_CONCAT(title ORDER BY created_at SEPARATOR \', \') AS list_titles
        FROM listings
        GROUP BY DATE(created_at)
    ) l ON l.list_date = d.date_val
    LEFT JOIN (
        SELECT DATE(searched_at) AS search_date,
               COUNT(*) AS searches
        FROM search_logs
        GROUP BY DATE(searched_at)
    ) s ON s.search_date = d.date_val
    ORDER BY d.date_val DESC
')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports — GMS Admin</title>
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
</head>
<body>

<?php require_once __DIR__ . '/../includes/nav.php'; ?>

<div class="container">

    <div class="page-header">
        <h2>System Reports</h2>
        <span class="hint">Generated: <?= date('d M Y, H:i') ?></span>
    </div>

    <!-- ══ SECTION 1: USER DIRECTORY ══════════════════════════ -->
    <div class="report-section">
        <div class="report-header">
            <h3>1. User Directory</h3>
            <a href="<?= SITE_URL ?>/api/admin/export_report.php?section=users"
               class="btn btn-sm btn-secondary">Export CSV</a>
        </div>
        <p class="hint">
            All <?= count($allUsers) ?> registered users — admins, sellers, and buyers.
        </p>
        <div class="table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Verified</th>
                        <th>Location</th>
                        <th>Joined</th>
                        <th>Last Login</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($allUsers as $i => $u): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><strong><?= htmlspecialchars($u['full_name']) ?></strong></td>
                        <td><?= htmlspecialchars($u['email']) ?></td>
                        <td><?= htmlspecialchars($u['phone']) ?></td>
                        <td>
                            <span class="badge badge-<?= $u['role'] === 'admin' ? 'active' : $u['role'] ?>">
                                <?= ucfirst($u['role']) ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge badge-<?= $u['status'] ?>">
                                <?= ucfirst($u['status']) ?>
                            </span>
                        </td>
                        <td><?= $u['email_verified'] ? '✅' : '❌' ?></td>
                        <td><?= htmlspecialchars($u['location_name'] ?? '—') ?></td>
                        <td><?= date('d M Y', strtotime($u['created_at'])) ?></td>
                        <td>
                            <?= $u['last_login']
                                ? date('d M Y', strtotime($u['last_login']))
                                : '—' ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- ══ SECTION 2: COMPLETE LISTINGS CATALOGUE ═════════════ -->
    <div class="report-section">
        <div class="report-header">
            <h3>2. Complete Listings Catalogue</h3>
            <a href="<?= SITE_URL ?>/api/admin/export_report.php?section=listings"
               class="btn btn-sm btn-secondary">Export CSV</a>
        </div>
        <p class="hint">
            All <?= count($allListings) ?> listings on the platform.
        </p>
        <div class="table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Title</th>
                        <th>Category</th>
                        <th>Price (KES)</th>
                        <th>Seller</th>
                        <th>Location</th>
                        <th>Views</th>
                        <th>Status</th>
                        <th>Posted</th>
                        <th>Last Updated</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($allListings as $i => $l): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td>
                            <a href="<?= SITE_URL ?>/listing.php?id=<?= $l['listing_id'] ?>"
                               target="_blank">
                                <?= htmlspecialchars($l['title']) ?>
                            </a>
                        </td>
                        <td><?= htmlspecialchars($l['category']) ?></td>
                        <td><?= formatPrice($l['price']) ?></td>
                        <td>
                            <?= htmlspecialchars($l['seller_name']) ?>
                            <br><small><?= htmlspecialchars($l['seller_email']) ?></small>
                        </td>
                        <td><?= htmlspecialchars($l['location_name']) ?></td>
                        <td><?= number_format($l['views']) ?></td>
                        <td>
                            <span class="badge badge-<?= $l['status'] ?>">
                                <?= ucfirst($l['status']) ?>
                            </span>
                        </td>
                        <td><?= date('d M Y', strtotime($l['created_at'])) ?></td>
                        <td><?= date('d M Y', strtotime($l['updated_at'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- ══ SECTION 3: GEO-SPATIAL INDEX ═══════════════════════ -->
    <div class="report-section">
        <div class="report-header">
            <h3>3. Geo-Spatial Listing Index</h3>
            <a href="<?= SITE_URL ?>/api/admin/export_report.php?section=geodist"
               class="btn btn-sm btn-secondary">Export CSV</a>
        </div>
        <p class="hint">
            All <?= count($geoListings) ?> listings with their stored GPS coordinates
            and area distribution.
        </p>
        <div class="table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Title</th>
                        <th>Category</th>
                        <th>Seller</th>
                        <th>Seller Area</th>
                        <th>Listing Location</th>
                        <th>Latitude</th>
                        <th>Longitude</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($geoListings as $i => $l): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><?= htmlspecialchars($l['title']) ?></td>
                        <td><?= htmlspecialchars($l['category']) ?></td>
                        <td><?= htmlspecialchars($l['seller_name']) ?></td>
                        <td><?= htmlspecialchars($l['seller_area'] ?? '—') ?></td>
                        <td><?= htmlspecialchars($l['location_name']) ?></td>
                        <td><?= $l['listing_lat'] ?></td>
                        <td><?= $l['listing_lon'] ?></td>
                        <td>
                            <span class="badge badge-<?= $l['status'] ?>">
                                <?= ucfirst($l['status']) ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- ══ SECTION 4: SELLER PORTFOLIO ════════════════════════ -->
    <div class="report-section">
        <div class="report-header">
            <h3>4. Seller Portfolio</h3>
            <a href="<?= SITE_URL ?>/api/admin/export_report.php?section=sellers"
               class="btn btn-sm btn-secondary">Export CSV</a>
        </div>
        <p class="hint">
            All <?= count($sellers) ?> sellers with their individual listing details.
        </p>

        <?php foreach ($sellers as $s): ?>
        <div class="seller-report-block">
            <div class="seller-report-header">
                <div>
                    <strong><?= htmlspecialchars($s['full_name']) ?></strong>
                    &nbsp;|&nbsp; <?= htmlspecialchars($s['email']) ?>
                    &nbsp;|&nbsp; <?= htmlspecialchars($s['phone']) ?>
                    &nbsp;|&nbsp; 📍 <?= htmlspecialchars($s['location_name'] ?? '—') ?>
                </div>
                <div class="seller-report-stats">
                    <span>📦 <?= $s['listing_count'] ?> listings</span>
                    <span>👁 <?= number_format($s['total_views']) ?> total views</span>
                    <span>💰 Avg <?= formatPrice($s['avg_price']) ?></span>
                    <span>📊 Total value <?= formatPrice($s['total_value']) ?></span>
                    <span class="badge badge-<?= $s['status'] ?>"><?= ucfirst($s['status']) ?></span>
                </div>
            </div>

            <?php $listings = $sellerListings[$s['user_id']]; ?>
            <?php if (empty($listings)): ?>
                <p style="padding:10px 0;color:#9E9E9E;font-size:0.85rem;">
                    No listings posted yet.
                </p>
            <?php else: ?>
            <div class="table-wrapper">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Title</th>
                            <th>Category</th>
                            <th>Price (KES)</th>
                            <th>Location</th>
                            <th>Views</th>
                            <th>Status</th>
                            <th>Posted</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($listings as $i => $l): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td>
                                <a href="<?= SITE_URL ?>/listing.php?id=<?= $l['listing_id'] ?>"
                                   target="_blank">
                                    <?= htmlspecialchars($l['title']) ?>
                                </a>
                            </td>
                            <td><?= htmlspecialchars($l['category']) ?></td>
                            <td><?= formatPrice($l['price']) ?></td>
                            <td><?= htmlspecialchars($l['location_name']) ?></td>
                            <td><?= number_format($l['views']) ?></td>
                            <td>
                                <span class="badge badge-<?= $l['status'] ?>">
                                    <?= ucfirst($l['status']) ?>
                                </span>
                            </td>
                            <td><?= date('d M Y', strtotime($l['created_at'])) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- ══ SECTION 5: SEARCH ACTIVITY LOG ═════════════════════ -->
    <div class="report-section">
        <div class="report-header">
            <h3>5. Search Activity Log</h3>
            <a href="<?= SITE_URL ?>/api/admin/export_report.php?section=searches"
               class="btn btn-sm btn-secondary">Export CSV</a>
        </div>
        <p class="hint">
            All <?= count($searchLogs) ?> recorded search events —
            newest first.
        </p>
        <div class="table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>User</th>
                        <th>Role</th>
                        <th>Radius</th>
                        <th>Keyword</th>
                        <th>Category Filter</th>
                        <th>Results</th>
                        <th>Date &amp; Time</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($searchLogs as $i => $s): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><?= htmlspecialchars($s['user_name'] ?? 'Guest') ?></td>
                        <td><?= $s['user_role'] ? ucfirst($s['user_role']) : 'Guest' ?></td>
                        <td>
                            <?= $s['radius_km'] > 0
                                ? $s['radius_km'] . ' km'
                                : 'All distances' ?>
                        </td>
                        <td><?= htmlspecialchars($s['keyword'] ?? '—') ?></td>
                        <td><?= htmlspecialchars($s['category_name'] ?? 'All') ?></td>
                        <td><?= $s['results_count'] ?></td>
                        <td><?= date('d M Y, H:i', strtotime($s['searched_at'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- ══ SECTION 6: PRICE DISTRIBUTION ══════════════════════ -->
    <div class="report-section">
        <div class="report-header">
            <h3>6. Price Distribution Analysis</h3>
            <a href="<?= SITE_URL ?>/api/admin/export_report.php?section=prices"
               class="btn btn-sm btn-secondary">Export CSV</a>
        </div>
        <p class="hint">
            All <?= count($priceListings) ?> listings with price range classification,
            sorted lowest to highest price.
        </p>
        <div class="table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Title</th>
                        <th>Category</th>
                        <th>Seller</th>
                        <th>Location</th>
                        <th>Price (KES)</th>
                        <th>Price Range</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($priceListings as $i => $l): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><?= htmlspecialchars($l['title']) ?></td>
                        <td><?= htmlspecialchars($l['category']) ?></td>
                        <td><?= htmlspecialchars($l['seller_name']) ?></td>
                        <td><?= htmlspecialchars($l['location_name']) ?></td>
                        <td><?= formatPrice($l['price']) ?></td>
                        <td>
                            <span class="badge badge-<?=
                                $l['price'] < 5000 ? 'active' :
                                ($l['price'] < 20000 ? 'pending' :
                                ($l['price'] < 100000 ? 'inactive' : 'suspended'))
                            ?>">
                                <?= htmlspecialchars($l['price_range']) ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge badge-<?= $l['status'] ?>">
                                <?= ucfirst($l['status']) ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- ══ SECTION 7: PLATFORM ACTIVITY TIMELINE ══════════════ -->
    <div class="report-section">
        <div class="report-header">
            <h3>7. Platform Activity Timeline</h3>
            <a href="<?= SITE_URL ?>/api/admin/export_report.php?section=timeline"
               class="btn btn-sm btn-secondary">Export CSV</a>
        </div>
        <p class="hint">
            Daily platform activity over the last 30 days —
            registrations, new listings posted, and searches conducted.
        </p>
        <div class="table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>New Registrations</th>
                        <th>Who Registered</th>
                        <th>New Listings</th>
                        <th>Listings Posted</th>
                        <th>Searches</th>
                        <th>Total Activity</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($timeline as $r):
                        $total = $r['registrations'] + $r['new_listings'] + $r['searches'];
                    ?>
                    <tr <?= $total === 0 ? 'style="opacity:0.4;"' : '' ?>>
                        <td><?= date('d M Y', strtotime($r['activity_date'])) ?></td>
                        <td>
                            <?= $r['registrations'] > 0
                                ? '<strong>' . $r['registrations'] . '</strong>'
                                : '—' ?>
                        </td>
                        <td>
                            <small><?= htmlspecialchars($r['reg_names'] ?: '—') ?></small>
                        </td>
                        <td>
                            <?= $r['new_listings'] > 0
                                ? '<strong>' . $r['new_listings'] . '</strong>'
                                : '—' ?>
                        </td>
                        <td>
                            <small><?= htmlspecialchars(
                                strlen($r['list_titles']) > 80
                                    ? substr($r['list_titles'], 0, 80) . '...'
                                    : ($r['list_titles'] ?: '—')
                            ) ?></small>
                        </td>
                        <td>
                            <?= $r['searches'] > 0
                                ? '<strong>' . $r['searches'] . '</strong>'
                                : '—' ?>
                        </td>
                        <td>
                            <?= $total > 0
                                ? '<strong>' . $total . '</strong>'
                                : '—' ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

</div><!-- end .container -->

</body>
</html>