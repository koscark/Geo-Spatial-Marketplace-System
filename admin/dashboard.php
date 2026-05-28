<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole('admin');

$pdo = getDB();

// Summary stats
$totalUsers    = $pdo->query('SELECT COUNT(*) FROM users WHERE role != \'admin\'')->fetchColumn();
$pendingSellers= $pdo->query('SELECT COUNT(*) FROM users WHERE role = \'seller\' AND status = \'pending\'')->fetchColumn();
$totalListings = $pdo->query('SELECT COUNT(*) FROM listings WHERE status = \'active\'')->fetchColumn();
$searchesToday = $pdo->query('SELECT COUNT(*) FROM search_logs WHERE DATE(searched_at) = CURDATE()')->fetchColumn();
$totalViews    = $pdo->query('SELECT COALESCE(SUM(views),0) FROM listings')->fetchColumn();

// Recent registrations
$recentUsers = $pdo->query('
    SELECT full_name, email, role, status, created_at
    FROM users
    WHERE role != \'admin\'
    ORDER BY created_at DESC
    LIMIT 5
')->fetchAll();

// Recent searches
$recentSearches = $pdo->query('
    SELECT s.radius_km, s.keyword, s.results_count, s.searched_at,
           u.full_name
    FROM search_logs s
    LEFT JOIN users u ON s.user_id = u.user_id
    ORDER BY s.searched_at DESC
    LIMIT 5
')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard — GMS</title>
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
</head>
<body>

<?php require_once __DIR__ . '/../includes/nav.php'; ?>

<div class="container">
    <div class="page-header">
        <h2>Admin Dashboard</h2>
        <span class="hint">Welcome, <?= htmlspecialchars($_SESSION['full_name']) ?></span>
    </div>

    <!-- Stat Cards -->
    <div class="stat-grid">
        <div class="stat-card">
            <div class="stat-number"><?= $totalUsers ?></div>
            <div class="stat-label">Total Users</div>
        </div>
        <div class="stat-card stat-card-warning">
            <div class="stat-number"><?= $pendingSellers ?></div>
            <div class="stat-label">Pending Sellers</div>
            <?php if ($pendingSellers > 0): ?>
                <a href="<?= SITE_URL ?>/admin/users.php?filter=pending"
                   class="stat-action">Review →</a>
            <?php endif; ?>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= $totalListings ?></div>
            <div class="stat-label">Active Listings</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= $searchesToday ?></div>
            <div class="stat-label">Searches Today</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= number_format($totalViews) ?></div>
            <div class="stat-label">Total Listing Views</div>
        </div>
    </div>

    <div class="dashboard-grid">

        <!-- Recent Registrations -->
        <div class="dashboard-panel">
            <div class="panel-header">
                <h3>Recent Registrations</h3>
                <a href="<?= SITE_URL ?>/admin/users.php">View All</a>
            </div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Joined</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentUsers as $u): ?>
                    <tr>
                        <td>
                            <?= htmlspecialchars($u['full_name']) ?>
                            <br><small><?= htmlspecialchars($u['email']) ?></small>
                        </td>
                        <td><?= ucfirst($u['role']) ?></td>
                        <td>
                            <span class="badge badge-<?= $u['status'] ?>">
                                <?= ucfirst($u['status']) ?>
                            </span>
                        </td>
                        <td><?= date('d M Y', strtotime($u['created_at'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Recent Searches -->
        <div class="dashboard-panel">
            <div class="panel-header">
                <h3>Recent Searches</h3>
                <a href="<?= SITE_URL ?>/admin/reports.php">View Reports</a>
            </div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Radius</th>
                        <th>Keyword</th>
                        <th>Results</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentSearches as $s): ?>
                    <tr>
                        <td><?= htmlspecialchars($s['full_name'] ?? 'Guest') ?></td>
                        <td><?= $s['radius_km'] ?> km</td>
                        <td><?= htmlspecialchars($s['keyword'] ?? '—') ?></td>
                        <td><?= $s['results_count'] ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    </div>
</div>

</body>
</html>