<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole('seller');

$pdo  = getDB();
$stmt = $pdo->prepare('
    SELECT l.listing_id, l.title, l.price, l.status,
           l.views, l.created_at, c.name AS category
    FROM listings l
    JOIN categories c ON l.category_id = c.category_id
    WHERE l.seller_id = ?
    ORDER BY l.created_at DESC
');
$stmt->execute([$_SESSION['user_id']]);
$listings = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Listings — GMS</title>
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
</head>
<body>

<?php require_once __DIR__ . '/../includes/nav.php'; ?>

<div class="container">
    <div class="page-header">
        <h2>My Listings</h2>
        <a href="<?= SITE_URL ?>/seller/listing_add.php" class="btn btn-primary">
            + Post New Listing
        </a>
    </div>

    <?php if (empty($listings)): ?>
        <div class="empty-state">
            <p>You have not posted any listings yet.</p>
            <a href="<?= SITE_URL ?>/seller/listing_add.php" class="btn btn-primary">
                Post Your First Listing
            </a>
        </div>
    <?php else: ?>
        <div class="table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Views</th>
                        <th>Status</th>
                        <th>Posted</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($listings as $l): ?>
                    <tr id="row-<?= $l['listing_id'] ?>">
                        <td><?= htmlspecialchars($l['title']) ?></td>
                        <td><?= htmlspecialchars($l['category']) ?></td>
                        <td><?= formatPrice($l['price']) ?></td>
                        <td><?= $l['views'] ?></td>
                        <td>
                            <span class="badge badge-<?= $l['status'] ?>">
                                <?= ucfirst($l['status']) ?>
                            </span>
                        </td>
                        <td><?= date('d M Y', strtotime($l['created_at'])) ?></td>
                        <td class="action-btns">
    <a href="<?= SITE_URL ?>/seller/listing_edit.php?id=<?= $l['listing_id'] ?>"
       class="btn btn-sm btn-secondary">Edit</a>
    <button class="btn btn-sm btn-toggle"
            data-id="<?= $l['listing_id'] ?>"
            data-status="<?= $l['status'] ?>">
        <?= $l['status'] === 'active' ? 'Deactivate' : 'Activate' ?>
    </button>
    <button class="btn btn-sm btn-danger btn-delete"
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
    <?php endif; ?>
</div>

<script>
// --- Toggle Status ---
document.querySelectorAll('.btn-toggle').forEach(btn => {
    btn.addEventListener('click', () => {
        const id = btn.dataset.id;
        btn.disabled = true;

        fetch('<?= SITE_URL ?>/api/listings/toggle_status.php', {
            method:  'POST',
            headers: { 'Content-Type': 'application/json' },
            body:    JSON.stringify({ listing_id: parseInt(id) }),
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                const newStatus = data.new_status;
                const badge = document.querySelector('#row-' + id + ' .badge');
                badge.textContent = newStatus.charAt(0).toUpperCase() + newStatus.slice(1);
                badge.className   = 'badge badge-' + newStatus;
                btn.textContent   = newStatus === 'active' ? 'Deactivate' : 'Activate';
                btn.dataset.status = newStatus;
            } else {
                alert(data.message);
            }
            btn.disabled = false;
        })
        .catch(() => {
            alert('An error occurred.');
            btn.disabled = false;
        });
    });
});

// --- Delete Listing ---
document.querySelectorAll('.btn-delete').forEach(btn => {
    btn.addEventListener('click', () => {
        const id    = btn.dataset.id;
        const title = btn.dataset.title;

        if (!confirm('Delete "' + title + '"?\n\nThis cannot be undone.')) return;

        btn.disabled    = true;
        btn.textContent = 'Deleting...';

        fetch('<?= SITE_URL ?>/api/listings/delete.php', {
            method:  'POST',
            headers: { 'Content-Type': 'application/json' },
            body:    JSON.stringify({ listing_id: parseInt(id) }),
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                // Remove the row from the table instantly
                const row = document.getElementById('row-' + id);
                if (row) row.remove();

                // If table is now empty show a message
                const tbody = document.querySelector('tbody');
                if (tbody && tbody.children.length === 0) {
                    document.querySelector('.table-wrapper').innerHTML =
                        '<div class="empty-state">' +
                        '<p>You have no listings. ' +
                        '<a href="<?= SITE_URL ?>/seller/listing_add.php">Post one now</a>.' +
                        '</p></div>';
                }
            } else {
                alert(data.message);
                btn.disabled    = false;
                btn.textContent = 'Delete';
            }
        })
        .catch(() => {
            alert('An error occurred.');
            btn.disabled    = false;
            btn.textContent = 'Delete';
        });
    });
});
</script>

</body>
</html>