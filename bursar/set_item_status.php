<?php
// DELETE: items are deactivated instead of deleted, so old requests still show them.
// A deactivated item cannot be requested. Reactivating undoes it.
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

$stmt = $conn->prepare('SELECT id, name FROM items WHERE id = ?');
$stmt->execute([$_POST['id'] ?? 0]);
$item = $stmt->fetch();

if (!$item) {
    $_SESSION['message'] = ['type' => 'error', 'text' => 'That item no longer exists.'];
} else {
    // "1" means reactivate, "0" means deactivate.
    $activate = ($_POST['active'] ?? '') === '1';

    // updated_at = updated_at keeps the "Price updated" date, because the price did not change.
    $stmt = $conn->prepare('UPDATE items SET is_active = ?, updated_at = updated_at WHERE id = ?');
    $stmt->execute([$activate ? 1 : 0, $item['id']]);

    log_action($conn, $user['id'], $activate ? 'ITEM_REACTIVATED' : 'ITEM_DEACTIVATED', $item['name']);
    $_SESSION['message'] = ['type' => 'success', 'text' => $item['name'] . ' has been ' . ($activate ? 'reactivated.' : 'deactivated.')];
}

header('Location: /independenceProject/bursar/items.php');
exit;
