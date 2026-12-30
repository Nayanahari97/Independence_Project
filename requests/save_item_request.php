<?php
// CREATE and UPDATE: saves an item request from the "New item request" / "Edit request" panel.
//   - a new request has no reference yet: it is added, and sent to the HOD
//   - an edited request sends its reference: its items are replaced. If it had been returned, it goes back to the HOD
session_start();
require '../includes/db.php';
require '../includes/functions.php';
require '../includes/check_login.php';
require '../includes/request_functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /independenceProject/requests/my_requests.php');
    exit;
}

// Only staff without an approver position make item requests.
if (!can_request_items($user) || $user['role'] === 'Administrator') {
    http_response_code(403);
    exit('You do not have permission to do this.');
}

// =====================================================================
// 1. IF IT IS AN EDIT, FIND THE REQUEST (only this user's own, and only if it can still be changed)
// =====================================================================

$reference = $_POST['reference'] ?? '';
$editing = $reference !== '';

if ($editing) {
    $request = get_request($conn, $reference);
    if ($request === null || $request['applicant_id'] != $user['id'] || $request['type'] !== 'Item' || !can_edit_request($request)) {
        $_SESSION['message'] = ['type' => 'error', 'text' => 'This item request can no longer be changed.'];
        header('Location: /independenceProject/requests/my_requests.php');
        exit;
    }
}

// =====================================================================
// 2. READ WHAT WAS TYPED
// =====================================================================

$categoryId = $_POST['category'] ?? '';
$justification = trim($_POST['justification'] ?? '');

// The items arrive as two lists: item[] and quantity[]. The first item goes with the first quantity, and so on.
$itemIds = $_POST['item'] ?? [];
$quantities = $_POST['quantity'] ?? [];

$lines = [];
foreach ($itemIds as $index => $itemId) {
    $lines[] = ['item' => $itemId, 'quantity' => $quantities[$index] ?? ''];
}

// =====================================================================
// 3. CHECK IT
// =====================================================================

$errors = [];

$stmt = $conn->prepare('SELECT COUNT(*) FROM item_categories WHERE id = ?');
$stmt->execute([$categoryId]);
if ($stmt->fetchColumn() == 0) {
    $errors[] = 'Choose a category.';
}

if (count($lines) === 0) {
    $errors[] = 'Choose at least one item.';
}

// Each item must be in the price list, active, and in the chosen category.
// The price is read from the database here, never from the form, so it cannot be changed in the browser.
$itemQuery = $conn->prepare('SELECT unit_price FROM items WHERE id = ? AND category_id = ? AND is_active = 1');
$chosen = [];
foreach ($lines as $index => $line) {
    $itemQuery->execute([$line['item'], $categoryId]);
    $price = $itemQuery->fetchColumn();
    if ($price === false) {
        $errors[] = 'Item ' . ($index + 1) . ': choose an item of this category.';
    } elseif (in_array($line['item'], $chosen)) {
        $errors[] = 'Item ' . ($index + 1) . ' is already in the list. Change its quantity instead.';
    }
    $chosen[] = $line['item'];
    $lines[$index]['price'] = $price;

    // ctype_digit is true only for whole numbers such as "12".
    if (!ctype_digit($line['quantity']) || $line['quantity'] < 1 || $line['quantity'] > 1000) {
        $errors[] = 'Item ' . ($index + 1) . ': the quantity must be a whole number from 1 to 1000.';
    }
}

if ($justification === '') {
    $errors[] = 'Enter the justification.';
} elseif (mb_strlen($justification) > 500) {
    $errors[] = 'The justification can have at most 500 characters.';
}

$backTo = '/independenceProject/requests/' . ($editing ? 'view.php?ref=' . $reference : 'my_requests.php');

if (count($errors) > 0) {
    // Send the typed values and the errors back, so the item panel opens again.
    $_SESSION['item_panel'] = [
        'values' => ['category' => $categoryId, 'justification' => $justification, 'lines' => $lines],
        'errors' => $errors,
    ];
    header('Location: ' . $backTo);
    exit;
}

// =====================================================================
// 4. SAVE IT
// =====================================================================

// The first approver of the route: the HOD.
$firstStage = item_route($conn)[0];

// A transaction saves several changes as one: if any of them fails, none of them is kept.
$conn->beginTransaction();

if ($editing) {
    // Read the request once more and lock it (FOR UPDATE), so an approver cannot decide it while it is being saved.
    $stmt = $conn->prepare('SELECT status, current_position_id FROM requests WHERE id = ? FOR UPDATE');
    $stmt->execute([$request['id']]);
    $now = $stmt->fetch();
    if ($now['status'] !== 'Returned' && !($now['status'] === 'Pending' && $now['current_position_id'] == $firstStage['id'])) {
        $conn->rollBack();
        $_SESSION['message'] = ['type' => 'error', 'text' => 'This item request can no longer be changed.'];
        header('Location: ' . $backTo);
        exit;
    }

    // Waiting for the HOD (again, if it had been returned).
    $stmt = $conn->prepare("UPDATE requests SET status = 'Pending', current_position_id = ?, decision_reason = NULL WHERE id = ?");
    $stmt->execute([$firstStage['id'], $request['id']]);
    $requestId = $request['id'];

    $stmt = $conn->prepare('UPDATE item_request_details SET category_id = ?, justification = ? WHERE request_id = ?');
    $stmt->execute([$categoryId, $justification, $requestId]);

    // Remove the old items; the new list is added below.
    $stmt = $conn->prepare('DELETE FROM item_request_lines WHERE request_id = ?');
    $stmt->execute([$requestId]);
} else {
    // The reference number, for example IR-2026-0001 (the same way as in save_leave.php).
    $prefix = 'IR-' . date('Y') . '-';
    $stmt = $conn->prepare('SELECT MAX(reference_no) FROM requests WHERE reference_no LIKE ?');
    $stmt->execute([$prefix . '%']);
    $lastNumber = (int) substr((string) $stmt->fetchColumn(), -4);
    $reference = $prefix . str_pad($lastNumber + 1, 4, '0', STR_PAD_LEFT);

    $stmt = $conn->prepare(
        "INSERT INTO requests (reference_no, request_type_id, applicant_id, current_position_id, status)
         VALUES (?, (SELECT id FROM request_types WHERE code = 'IR'), ?, ?, 'Pending')"
    );
    $stmt->execute([$reference, $user['id'], $firstStage['id']]);
    $requestId = $conn->lastInsertId();

    $stmt = $conn->prepare('INSERT INTO item_request_details (request_id, category_id, justification) VALUES (?, ?, ?)');
    $stmt->execute([$requestId, $categoryId, $justification]);
}

// One row for each item, with today's price.
$total = 0;
$stmt = $conn->prepare('INSERT INTO item_request_lines (request_id, item_id, quantity, unit_price) VALUES (?, ?, ?, ?)');
foreach ($lines as $line) {
    $stmt->execute([$requestId, $line['item'], $line['quantity'], $line['price']]);
    $total += $line['quantity'] * $line['price'];
}

// Tell the HOD about a new request, or a returned one that was sent again.
if (!$editing || $request['status'] === 'Returned') {
    notify_approver($conn, $firstStage['name'], $user['department_id'], $requestId,
        $user['full_name'] . ($editing ? ' corrected and resent' : ' submitted') . ' an item request (' . format_rupees($total) . '). It is waiting for your decision.');
}

log_action($conn, $user['id'], $editing ? 'ITEM_REQUEST_UPDATED' : 'ITEM_REQUEST_SUBMITTED',
    ($editing ? 'Updated ' : 'Submitted ') . $reference, $requestId);

$conn->commit();

$_SESSION['message'] = ['type' => 'success', 'text' => 'Your item request ' . $reference . ' has been ' . ($editing ? 'updated.' : 'submitted.')];
header('Location: ' . $backTo);
exit;
