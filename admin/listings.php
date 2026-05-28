<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole('admin');

$pdo = getDB();

$statusFilter = $_GET['status']   ?? 'all';
$catFilter    = (int) ($_GET['cat'] ?? 0);

$where  = ['1=1'];
$params = [];

if ($statusFilter === 'active') {
    $where[] = 'l.status = \'active\'';
} elseif ($statusFilter === 'inactive') {
    $where[] = 'l.status = \'inactive\'';
}

if ($catFilter > 0) {
    $where[]  = 'l.category_id = ?';
    $params[] = $catFilter;
}

$whereClause = 'WHERE ' . implode(' AND ', $where);

$stmt = $pdo->prepare('
    SELECT l.listing_id, l.title, l.price, l.status,
           l.views, l.created_at, l.location_name,
           c.name AS category,
           u.full_name AS seller_name
    FROM listings l
    JOIN categories c ON l.category_id = c.category_id
    JOIN users      u ON l.seller_id   = u.user_id
    ' . $whereClause . '
    ORDER BY l.created_at DESC
');
$stmt->execute($params);
$listings = $stmt->fetchAll();

$categories = $pdo->query(
    'SELECT category_id, name FROM categories ORDER BY name'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Listings — GMS Admin</title>
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
</head>
<body>

<?php require_once __DIR__ . '/../includes/nav.php'; ?>

<div class="container">
    <div class="page-header">
        <h2>Listing Management</h2>
        <span class="hint"><?= count($listings) ?> listing(s) shown</span>
    </div>

    <!-- Filters -->
    <div class="filter-bar">
        <a href="?status=all"
           class="btn btn-sm <?= $statusFilter === 'all' ? 'btn-primary' : 'btn-secondary' ?>">
           All
        </a>
        <a href="?status=active"
           class="btn btn-sm <?= $statusFilter === 'active' ? 'btn-primary' : 'btn-secondary' ?>">
           Active
        </a>
        <a href="?status=inactive"
           class="btn btn-sm <?= $statusFilter === 'inactive' ? 'btn-primary' : 'btn-secondary' ?>">
           Inactive
        </a>
        &nbsp;|&nbsp;
        <select onchange="window.location='?status=<?= $statusFilter ?>&cat='+this.value"
                class="filter-select">
            <option value="0">All Categories</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat['category_id'] ?>"
                    <?= $catFilter === (int)$cat['category_id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($cat['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div id="action_message" class="alert" style="display:none;"></div>

    <div class="table-wrapper">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Seller</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Location</th>
                    <th>Views</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($listings as $l): ?>
                <tr id="lrow-<?= $l['listing_id'] ?>">
                    <td><?= htmlspecialchars($l['title']) ?></td>
                    <td><?= htmlspecialchars($l['seller_name']) ?></td>
                    <td><?= htmlspecialchars($l['category']) ?></td>
                    <td><?= formatPrice($l['price']) ?></td>
                    <td><?= htmlspecialchars($l['location_name']) ?></td>
                    <td><?= $l['views'] ?></td>
                    <td>
                        <span class="badge badge-<?= $l['status'] ?>"
                              id="lbadge-<?= $l['listing_id'] ?>">
                            <?= ucfirst($l['status']) ?>
                        </span>
                    </td>
                    <td class="action-btns">
                        <a href="<?= SITE_URL ?>/listing.php?id=<?= $l['listing_id'] ?>"
                           target="_blank"
                           class="btn btn-sm btn-secondary">View</a>
                        <button class="btn btn-sm btn-toggle listing-toggle-btn"
                                data-id="<?= $l['listing_id'] ?>"
                                data-status="<?= $l['status'] ?>">
                            <?= $l['status'] === 'active' ? 'Deactivate' : 'Activate' ?>
                        </button>
                        <button class="btn btn-sm btn-danger listing-delete-btn"
                                data-id="<?= $l['listing_id'] ?>"
                                data-title="<?= htmlspecialchars($l['title']) ?>">
                            Delete
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
const msgBox = document.getElementById('action_message');

function showMsg(text, isError) {
    msgBox.style.display = 'block';
    msgBox.className     = 'alert ' + (isError ? 'alert-error' : 'alert-success');
    msgBox.textContent   = text;
}

// Toggle status
document.querySelectorAll('.listing-toggle-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        const id     = btn.dataset.id;
        const status = btn.dataset.status;
        const action = status === 'active' ? 'deactivate' : 'activate';

        btn.disabled    = true;
        btn.textContent = 'Working...';

        fetch('<?= SITE_URL ?>/api/admin/listing_action.php', {
            method:  'POST',
            headers: { 'Content-Type': 'application/json' },
            body:    JSON.stringify({ listing_id: parseInt(id), action }),
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                showMsg(data.message, false);
                const badge = document.getElementById('lbadge-' + id);
                const ns    = data.new_status;
                badge.textContent = ns.charAt(0).toUpperCase() + ns.slice(1);
                badge.className   = 'badge badge-' + ns;
                btn.textContent   = ns === 'active' ? 'Deactivate' : 'Activate';
                btn.dataset.status = ns;
            } else {
                showMsg(data.message, true);
                btn.textContent = status === 'active' ? 'Deactivate' : 'Activate';
            }
            btn.disabled = false;
        })
        .catch(() => { showMsg('An error occurred.', true); btn.disabled = false; });
    });
});

// Delete
document.querySelectorAll('.listing-delete-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        const id    = btn.dataset.id;
        const title = btn.dataset.title;
        if (!confirm('Delete "' + title + '"?\n\nThis cannot be undone.')) return;

        btn.disabled    = true;
        btn.textContent = 'Deleting...';

        fetch('<?= SITE_URL ?>/api/admin/listing_action.php', {
            method:  'POST',
            headers: { 'Content-Type': 'application/json' },
            body:    JSON.stringify({ listing_id: parseInt(id), action: 'delete' }),
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                showMsg(data.message, false);
                const row = document.getElementById('lrow-' + id);
                if (row) row.remove();
            } else {
                showMsg(data.message, true);
                btn.disabled    = false;
                btn.textContent = 'Delete';
            }
        })
        .catch(() => { showMsg('An error occurred.', true); btn.disabled = false; });
    });
});
</script>

</body>
</html>