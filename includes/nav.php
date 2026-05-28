<?php
// ============================================================
// GMS System — Shared Navigation Bar
// Include at the top of every protected page after requireRole().
// ============================================================
$currentPage = basename($_SERVER['PHP_SELF']);

// Determine active section for highlighting
function navActive(array $pages): string {
    global $currentPage;
    return in_array($currentPage, $pages) ? 'active' : '';
}
?>
<nav class="navbar">
    <div class="nav-left">
        <a href="<?= SITE_URL ?>/index.php" class="nav-brand">
            <span class="brand-gms">GMS</span>
            <span class="brand-sub">Geo-Spatial Marketplace</span>
        </a>
    </div>

    <div class="nav-middle">
        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'buyer'): ?>
            <a href="<?= SITE_URL ?>/buyer/dashboard.php"
               class="<?= navActive(['dashboard.php']) ?>">
               Search
            </a>
            <a href="<?= SITE_URL ?>/buyer/profile.php"
               class="<?= navActive(['profile.php']) ?>">
               My Profile
            </a>

        <?php elseif (isset($_SESSION['role']) && $_SESSION['role'] === 'seller'): ?>
            <a href="<?= SITE_URL ?>/seller/dashboard.php"
               class="<?= navActive(['dashboard.php']) ?>">
               My Listings
            </a>
            <a href="<?= SITE_URL ?>/seller/listing_add.php"
               class="<?= navActive(['listing_add.php']) ?>">
               Post Listing
            </a>
            <a href="<?= SITE_URL ?>/seller/profile.php"
               class="<?= navActive(['profile.php']) ?>">
               My Profile
            </a>

        <?php elseif (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
            <a href="<?= SITE_URL ?>/admin/dashboard.php"
               class="<?= navActive(['dashboard.php']) ?>">
               Dashboard
            </a>
            <a href="<?= SITE_URL ?>/admin/users.php"
               class="<?= navActive(['users.php']) ?>">
               Users
            </a>
            <a href="<?= SITE_URL ?>/admin/listings.php"
               class="<?= navActive(['listings.php']) ?>">
               Listings
            </a>
            <a href="<?= SITE_URL ?>/admin/categories.php"
               class="<?= navActive(['categories.php']) ?>">
               Categories
            </a>
            <a href="<?= SITE_URL ?>/admin/reports.php"
               class="<?= navActive(['reports.php']) ?>">
               Reports
            </a>
        <?php endif; ?>
    </div>

    <div class="nav-right">
        <?php if (isLoggedIn()): ?>
            <span class="nav-username">
                👤 <?= htmlspecialchars($_SESSION['full_name']) ?>
            </span>
            <a href="<?= SITE_URL ?>/api/auth/logout.php" class="nav-logout">
                Logout
            </a>
        <?php else: ?>
            <a href="<?= SITE_URL ?>/login.php"
               class="<?= navActive(['login.php']) ?>">
               Login
            </a>
            <a href="<?= SITE_URL ?>/register.php"
               class="<?= navActive(['register.php']) ?>">
               Register
            </a>
        <?php endif; ?>
    </div>
</nav>