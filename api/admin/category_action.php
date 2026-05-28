<?php
// ============================================================
// GMS — Admin: Category Action
// POST JSON:
//   Add:        { "action": "add",        "name": "..." }
//   Edit:       { "action": "edit",       "category_id": 1, "name": "..." }
//   Deactivate: { "action": "deactivate", "category_id": 1 }
//   Activate:   { "action": "activate",   "category_id": 1 }
// ============================================================
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

if (!isLoggedIn() || $_SESSION['role'] !== 'admin') {
    jsonResponse(false, 'Access denied.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed.');
}

$data       = json_decode(file_get_contents('php://input'), true);
$action     = trim($data['action']      ?? '');
$categoryId = (int) ($data['category_id'] ?? 0);
$name       = sanitize($data['name']    ?? '');

$pdo = getDB();

if ($action === 'add') {
    if (strlen($name) < 2 || strlen($name) > 100) {
        jsonResponse(false, 'Category name must be 2-100 characters.');
    }
    // Check duplicate
    $stmt = $pdo->prepare('SELECT category_id FROM categories WHERE name = ?');
    $stmt->execute([$name]);
    if ($stmt->fetch()) {
        jsonResponse(false, 'A category with that name already exists.');
    }
    $pdo->prepare('INSERT INTO categories (name, status) VALUES (?, \'active\')')
        ->execute([$name]);
    jsonResponse(true, 'Category added.', [
        'category_id' => (int) $pdo->lastInsertId(),
        'name'        => $name,
    ]);
}

if ($action === 'edit') {
    if ($categoryId <= 0) jsonResponse(false, 'Invalid category.');
    if (strlen($name) < 2 || strlen($name) > 100) {
        jsonResponse(false, 'Category name must be 2-100 characters.');
    }
    // Check duplicate name on a different category
    $stmt = $pdo->prepare(
        'SELECT category_id FROM categories WHERE name = ? AND category_id != ?'
    );
    $stmt->execute([$name, $categoryId]);
    if ($stmt->fetch()) {
        jsonResponse(false, 'Another category with that name already exists.');
    }
    $pdo->prepare('UPDATE categories SET name = ? WHERE category_id = ?')
        ->execute([$name, $categoryId]);
    jsonResponse(true, 'Category updated.');
}

if (in_array($action, ['activate', 'deactivate'], true)) {
    if ($categoryId <= 0) jsonResponse(false, 'Invalid category.');

    if ($action === 'deactivate') {
        // Guard: block if active listings use this category
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM listings
             WHERE category_id = ? AND status = \'active\''
        );
        $stmt->execute([$categoryId]);
        $count = (int) $stmt->fetchColumn();
        if ($count > 0) {
            jsonResponse(false,
                'Cannot deactivate: ' . $count . ' active listing(s) use this category. '
                . 'Deactivate or delete those listings first.'
            );
        }
    }

    $newStatus = $action === 'activate' ? 'active' : 'inactive';
    $pdo->prepare('UPDATE categories SET status = ? WHERE category_id = ?')
        ->execute([$newStatus, $categoryId]);
    jsonResponse(true, 'Category ' . $newStatus . '.', ['new_status' => $newStatus]);
}

jsonResponse(false, 'Invalid action.');