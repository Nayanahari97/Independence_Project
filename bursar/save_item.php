<?php
// CREATE and UPDATE: saves an item of the price list, from the Bursar's "Add item" / "Edit item" panel.
// An empty id means a new item.
session_start();
require '../includes/db.php';
require '../includes/functions.php';
require '../includes/check_login.php';

if ($user['position'] !== 'Bursar') {
    http_response_code(403);
    exit('You do not have permission to do this.');
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /independenceProject/bursar/items.php');
    exit;
}

$id = $_POST['id'] ?? '';
$categoryId = $_POST['category'] ?? '';
$name = trim($_POST['name'] ?? '');
$unit = trim($_POST['unit'] ?? '');
$price = $_POST['price'] ?? '';

$error = '';

$stmt = $conn->prepare('SELECT COUNT(*) FROM item_categories WHERE id = ?');
$stmt->execute([$categoryId]);
if ($stmt->fetchColumn() == 0) {
    $error = 'Choose a category.';
} elseif ($name === '' || mb_strlen($name) > 100) {
    $error = 'Enter the item name (at most 100 characters).';
} elseif ($unit === '' || mb_strlen($unit) > 20) {
    $error = 'Enter the unit, for example each or box (at most 20 characters).';
} elseif (!is_numeric($price) || $price < 1 || $price > 10000000) {
    $error = 'Enter a price from Rs 1 to Rs 10,000,000.';
} else {
    // The same item cannot be in a category twice.
    $stmt = $conn->prepare('SELECT COUNT(*) FROM items WHERE category_id = ? AND name = ? AND id <> ?');
    $stmt->execute([$categoryId, $name, $id === '' ? 0 : $id]);
    if ($stmt->fetchColumn() > 0) {
        $error = 'This category already has an item with that name.';
    }
}

// When editing, the item must exist, and an item already used in requests stays in its category.
if ($error === '' && $id !== '') {
    $stmt = $conn->prepare('SELECT category_id FROM items WHERE id = ?');
    $stmt->execute([$id]);
    $oldCategory = $stmt->fetchColumn();

    $stmt = $conn->prepare('SELECT COUNT(*) FROM item_request_lines WHERE item_id = ?');
    $stmt->execute([$id]);
    $timesUsed = $stmt->fetchColumn();

    if ($oldCategory === false) {
        $error = 'That item no longer exists.';
    } elseif ($oldCategory != $categoryId && $timesUsed > 0) {
        $error = 'This item is used in requests, so its category cannot be changed.';
    }
}

if ($error !== '') {
    $_SESSION['message'] = ['type' => 'error', 'text' => $error];
} elseif ($id === '') {
    $stmt = $conn->prepare('INSERT INTO items (category_id, name, unit, unit_price) VALUES (?, ?, ?, ?)');
    $stmt->execute([$categoryId, $name, $unit, $price]);
    log_action($conn, $user['id'], 'ITEM_ADDED', $name . ', Rs ' . number_format($price, 2));
    $_SESSION['message'] = ['type' => 'success', 'text' => $name . ' has been added to the price list.'];
} else {
    $stmt = $conn->prepare('UPDATE items SET category_id = ?, name = ?, unit = ?, unit_price = ? WHERE id = ?');
    $stmt->execute([$categoryId, $name, $unit, $price, $id]);
    log_action($conn, $user['id'], 'ITEM_UPDATED', $name . ', Rs ' . number_format($price, 2));
    $_SESSION['message'] = ['type' => 'success', 'text' => $name . ' has been updated.'];
}

header('Location: /independenceProject/bursar/items.php');
exit;
