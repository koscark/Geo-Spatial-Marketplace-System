<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole('admin');

$pdo = getDB();

$categories = $pdo->query('
    SELECT c.category_id, c.name, c.status,
           COUNT(l.listing_id) AS listing_count
    FROM categories c
    LEFT JOIN listings l ON c.category_id = l.category_id
                         AND l.status = \'active\'
    GROUP BY c.category_id, c.name, c.status
    ORDER BY c.status DESC, c.name
')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categories — GMS Admin</title>
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
</head>
<body>

<?php require_once __DIR__ . '/../includes/nav.php'; ?>

<div class="container">
    <div class="page-header">
        <h2>Category Management</h2>
    </div>

    <div id="action_message" class="alert" style="display:none;"></div>

    <!-- Add Category -->
    <div class="form-panel">
        <h3>Add New Category</h3>
        <div class="form-row">
            <div class="form-group">
                <input type="text" id="new_cat_name"
                       placeholder="Category name" maxlength="100">
                <span class="error" id="new_cat_error"></span>
            </div>
            <div class="form-group form-group-btn">
                <button id="addCatBtn" class="btn btn-primary">Add Category</button>
            </div>
        </div>
    </div>

    <!-- Categories Table -->
    <div class="table-wrapper">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Active Listings</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="catTableBody">
                <?php foreach ($categories as $cat): ?>
                <tr id="crow-<?= $cat['category_id'] ?>">
                    <td>
                        <span id="cname-<?= $cat['category_id'] ?>">
                            <?= htmlspecialchars($cat['name']) ?>
                        </span>
                    </td>
                    <td><?= $cat['listing_count'] ?></td>
                    <td>
                        <span class="badge badge-<?= $cat['status'] ?>"
                              id="cbadge-<?= $cat['category_id'] ?>">
                            <?= ucfirst($cat['status']) ?>
                        </span>
                    </td>
                    <td class="action-btns">
                        <button class="btn btn-sm btn-secondary cat-edit-btn"
                                data-id="<?= $cat['category_id'] ?>"
                                data-name="<?= htmlspecialchars($cat['name']) ?>">
                            Edit
                        </button>
                        <?php if ($cat['status'] === 'active'): ?>
                            <button class="btn btn-sm btn-danger cat-toggle-btn"
                                    data-id="<?= $cat['category_id'] ?>"
                                    data-action="deactivate"
                                    data-count="<?= $cat['listing_count'] ?>">
                                Deactivate
                            </button>
                        <?php else: ?>
                            <button class="btn btn-sm btn-success cat-toggle-btn"
                                    data-id="<?= $cat['category_id'] ?>"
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

    <!-- Edit Modal -->
    <div id="editModal" class="modal" style="display:none;">
        <div class="modal-content">
            <span id="closeEditModal" class="close">✕</span>
            <h3>Edit Category</h3>
            <div class="form-group">
                <label for="edit_cat_name">Category Name</label>
                <input type="text" id="edit_cat_name" maxlength="100">
                <span class="error" id="edit_cat_error"></span>
            </div>
            <input type="hidden" id="edit_cat_id">
            <button id="saveEditBtn" class="btn btn-primary">Save Changes</button>
        </div>
    </div>
</div>

<script>
const msgBox = document.getElementById('action_message');

function showMsg(text, isError) {
    msgBox.style.display = 'block';
    msgBox.className     = 'alert ' + (isError ? 'alert-error' : 'alert-success');
    msgBox.textContent   = text;
    setTimeout(() => msgBox.style.display = 'none', 4000);
}

function catAction(payload, onSuccess) {
    fetch('<?= SITE_URL ?>/api/admin/category_action.php', {
        method:  'POST',
        headers: { 'Content-Type': 'application/json' },
        body:    JSON.stringify(payload),
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            showMsg(data.message, false);
            onSuccess(data);
        } else {
            showMsg(data.message, true);
        }
    })
    .catch(() => showMsg('An error occurred.', true));
}

// Add category
document.getElementById('addCatBtn').addEventListener('click', () => {
    const name    = document.getElementById('new_cat_name').value.trim();
    const errEl   = document.getElementById('new_cat_error');
    errEl.textContent = '';
    if (!name) { errEl.textContent = 'Please enter a category name.'; return; }

    catAction({ action: 'add', name }, data => {
        document.getElementById('new_cat_name').value = '';
        // Add new row to table
        const tbody = document.getElementById('catTableBody');
        const tr    = document.createElement('tr');
        tr.id       = 'crow-' + data.category_id;
        tr.innerHTML = `
            <td><span id="cname-${data.category_id}">${data.name}</span></td>
            <td>0</td>
            <td><span class="badge badge-active" id="cbadge-${data.category_id}">Active</span></td>
            <td class="action-btns">
                <button class="btn btn-sm btn-secondary cat-edit-btn"
                        data-id="${data.category_id}" data-name="${data.name}">Edit</button>
                <button class="btn btn-sm btn-danger cat-toggle-btn"
                        data-id="${data.category_id}" data-action="deactivate" data-count="0">
                    Deactivate
                </button>
            </td>
        `;
        tbody.appendChild(tr);
        attachRowListeners(tr);
    });
});

// Toggle category
function attachToggle(btn) {
    btn.addEventListener('click', () => {
        const id     = btn.dataset.id;
        const action = btn.dataset.action;
        catAction({ action, category_id: parseInt(id) }, data => {
            const badge = document.getElementById('cbadge-' + id);
            const ns    = data.new_status;
            badge.textContent = ns.charAt(0).toUpperCase() + ns.slice(1);
            badge.className   = 'badge badge-' + ns;
            btn.textContent   = ns === 'active' ? 'Deactivate' : 'Activate';
            btn.dataset.action = ns === 'active' ? 'deactivate' : 'activate';
            btn.className     = ns === 'active'
                ? 'btn btn-sm btn-danger cat-toggle-btn'
                : 'btn btn-sm btn-success cat-toggle-btn';
        });
    });
}

// Edit category
const editModal   = document.getElementById('editModal');
const editIdField = document.getElementById('edit_cat_id');
const editName    = document.getElementById('edit_cat_name');

function attachEdit(btn) {
    btn.addEventListener('click', () => {
        editIdField.value = btn.dataset.id;
        editName.value    = btn.dataset.name;
        document.getElementById('edit_cat_error').textContent = '';
        editModal.style.display = 'flex';
    });
}

document.getElementById('closeEditModal').addEventListener('click', () => {
    editModal.style.display = 'none';
});

document.getElementById('saveEditBtn').addEventListener('click', () => {
    const id   = parseInt(editIdField.value);
    const name = editName.value.trim();
    const errEl = document.getElementById('edit_cat_error');
    errEl.textContent = '';
    if (!name) { errEl.textContent = 'Name is required.'; return; }

    catAction({ action: 'edit', category_id: id, name }, () => {
        document.getElementById('cname-' + id).textContent = name;
        document.querySelector('#crow-' + id + ' .cat-edit-btn').dataset.name = name;
        editModal.style.display = 'none';
    });
});

function attachRowListeners(row) {
    row.querySelectorAll('.cat-toggle-btn').forEach(attachToggle);
    row.querySelectorAll('.cat-edit-btn').forEach(attachEdit);
}

// Attach to existing rows
document.querySelectorAll('.cat-toggle-btn').forEach(attachToggle);
document.querySelectorAll('.cat-edit-btn').forEach(attachEdit);
</script>

</body>
</html>