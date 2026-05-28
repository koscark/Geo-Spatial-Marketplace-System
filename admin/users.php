<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole('admin');

$pdo = getDB();

// Filter
$filter = $_GET['filter'] ?? 'all';
$role   = $_GET['role']   ?? 'all';

$where  = ['u.role != \'admin\''];
$params = [];

if ($filter === 'pending') {
    $where[] = 'u.status = \'pending\'';
} elseif ($filter === 'suspended') {
    $where[] = 'u.status = \'suspended\'';
} elseif ($filter === 'active') {
    $where[] = 'u.status = \'active\'';
}

if ($role === 'seller') {
    $where[] = 'u.role = \'seller\'';
} elseif ($role === 'buyer') {
    $where[] = 'u.role = \'buyer\'';
}

$whereClause = 'WHERE ' . implode(' AND ', $where);

$users = $pdo->query('
    SELECT u.user_id, u.full_name, u.email, u.phone,
           u.role, u.status, u.email_verified,
           u.created_at, u.last_login,
           COUNT(l.listing_id) AS listing_count
    FROM users u
    LEFT JOIN listings l ON u.user_id = l.seller_id
    ' . $whereClause . '
    GROUP BY u.user_id
    ORDER BY u.created_at DESC
')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users — GMS Admin</title>
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
</head>
<body>

<?php require_once __DIR__ . '/../includes/nav.php'; ?>

<div class="container">
    <div class="page-header">
        <h2>User Management</h2>
        <span class="hint"><?= count($users) ?> user(s) shown</span>
    </div>

    <!-- Filters -->
    <div class="filter-bar">
        <a href="?filter=all"
           class="btn btn-sm <?= $filter === 'all' ? 'btn-primary' : 'btn-secondary' ?>">
           All
        </a>
        <a href="?filter=pending"
           class="btn btn-sm <?= $filter === 'pending' ? 'btn-primary' : 'btn-secondary' ?>">
           Pending
        </a>
        <a href="?filter=active"
           class="btn btn-sm <?= $filter === 'active' ? 'btn-primary' : 'btn-secondary' ?>">
           Active
        </a>
        <a href="?filter=suspended"
           class="btn btn-sm <?= $filter === 'suspended' ? 'btn-primary' : 'btn-secondary' ?>">
           Suspended
        </a>
        &nbsp;|&nbsp;
        <a href="?role=all"
           class="btn btn-sm <?= $role === 'all' ? 'btn-primary' : 'btn-secondary' ?>">
           All Roles
        </a>
        <a href="?role=seller"
           class="btn btn-sm <?= $role === 'seller' ? 'btn-primary' : 'btn-secondary' ?>">
           Sellers
        </a>
        <a href="?role=buyer"
           class="btn btn-sm <?= $role === 'buyer' ? 'btn-primary' : 'btn-secondary' ?>">
           Buyers
        </a>
    </div>

    <div id="action_message" class="alert" style="display:none;"></div>

    <div class="table-wrapper">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Verified</th>
                    <th>Listings</th>
                    <th>Joined</th>
                    <th>Last Login</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                <tr id="urow-<?= $u['user_id'] ?>">
                    <td>
                        <strong><?= htmlspecialchars($u['full_name']) ?></strong>
                        <br><small><?= htmlspecialchars($u['email']) ?></small>
                        <br><small><?= htmlspecialchars($u['phone']) ?></small>
                    </td>
                    <td><?= ucfirst($u['role']) ?></td>
                    <td>
                        <span class="badge badge-<?= $u['status'] ?>"
                              id="ubadge-<?= $u['user_id'] ?>">
                            <?= ucfirst($u['status']) ?>
                        </span>
                    </td>
                    <td><?= $u['email_verified'] ? '✅' : '❌' ?></td>
                    <td><?= $u['listing_count'] ?></td>
                    <td><?= date('d M Y', strtotime($u['created_at'])) ?></td>
                    <td>
                        <?= $u['last_login']
                            ? date('d M Y', strtotime($u['last_login']))
                            : '—' ?>
                    </td>
                    <td class="action-btns">
                        <?php if ($u['status'] === 'pending'): ?>
                            <button class="btn btn-sm btn-success user-action-btn"
                                    data-id="<?= $u['user_id'] ?>"
                                    data-action="approve">
                                Approve
                            </button>
                        <?php endif; ?>
                        <?php if ($u['status'] === 'active'): ?>
                            <button class="btn btn-sm btn-danger user-action-btn"
                                    data-id="<?= $u['user_id'] ?>"
                                    data-action="suspend">
                                Suspend
                            </button>
                        <?php endif; ?>
                        <?php if ($u['status'] === 'suspended'): ?>
                            <button class="btn btn-sm btn-success user-action-btn"
                                    data-id="<?= $u['user_id'] ?>"
                                    data-action="activate">
                                Activate
                            </button>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.querySelectorAll('.user-action-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        const id     = btn.dataset.id;
        const action = btn.dataset.action;
        const label  = action.charAt(0).toUpperCase() + action.slice(1);

        if (!confirm(label + ' this user?')) return;

        btn.disabled    = true;
        btn.textContent = 'Working...';

        fetch('<?= SITE_URL ?>/api/admin/user_action.php', {
            method:  'POST',
            headers: { 'Content-Type': 'application/json' },
            body:    JSON.stringify({ user_id: parseInt(id), action }),
        })
        .then(r => r.json())
        .then(data => {
            const msgBox = document.getElementById('action_message');
            msgBox.style.display = 'block';

            if (data.success) {
                msgBox.className   = 'alert alert-success';
                msgBox.textContent = data.message;

                // Update badge
                const badge = document.getElementById('ubadge-' + id);
                if (badge) {
                    badge.textContent = data.new_status.charAt(0).toUpperCase()
                                      + data.new_status.slice(1);
                    badge.className = 'badge badge-' + data.new_status;
                }

                // Reload after short delay to refresh action buttons
                setTimeout(() => location.reload(), 1200);
            } else {
                msgBox.className   = 'alert alert-error';
                msgBox.textContent = data.message;
                btn.disabled    = false;
                btn.textContent = label;
            }
        })
        .catch(() => {
            const msgBox = document.getElementById('action_message');
            msgBox.style.display = 'block';
            msgBox.className     = 'alert alert-error';
            msgBox.textContent   = 'An error occurred.';
            btn.disabled    = false;
            btn.textContent = label;
        });
    });
});
</script>

</body>
</html>