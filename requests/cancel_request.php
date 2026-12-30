<?php
// DELETE (soft delete): cancels one of the user's own requests (leave or items), from the "Cancel request" button.
// The request is not removed from the database: its status becomes Cancelled, so its history is kept
// and its days no longer count against the leave balance.
// Only a request that is still Pending, or was Returned for changes, can be cancelled.
session_start();
require '../includes/db.php';
require '../includes/functions.php';
require '../includes/check_login.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /independenceProject/requests/my_requests.php');
    exit;
}

// Find the request, but only if it belongs to this user.
$reference = $_POST['reference'] ?? '';

$stmt = $conn->prepare(
    'SELECT requests.id, request_types.code
     FROM requests
     JOIN request_types ON request_types.id = requests.request_type_id
     WHERE requests.reference_no = ? AND requests.applicant_id = ?'
);
$stmt->execute([$reference, $user['id']]);
$request = $stmt->fetch();

// Cancelled, and no longer waiting for any approver.
// rowCount() is how many rows were changed: 0 means it was already decided or cancelled.
$cancelled = false;
if ($request) {
    $stmt = $conn->prepare(
        "UPDATE requests SET status = 'Cancelled', current_position_id = NULL
         WHERE id = ? AND status IN ('Pending', 'Returned')"
    );
    $stmt->execute([$request['id']]);
    $cancelled = $stmt->rowCount() === 1;
}

if (!$cancelled) {
    $_SESSION['message'] = ['type' => 'error', 'text' => 'This request can no longer be cancelled.'];
    header('Location: /independenceProject/requests/my_requests.php');
    exit;
}

$isLeave = $request['code'] === 'LV';
log_action($conn, $user['id'], $isLeave ? 'LEAVE_CANCELLED' : 'ITEM_REQUEST_CANCELLED', 'Cancelled ' . $reference, $request['id']);
$_SESSION['message'] = ['type' => 'success', 'text' => 'Your ' . ($isLeave ? 'leave' : 'item') . ' request ' . $reference . ' has been cancelled.'];

header('Location: /independenceProject/requests/view.php?ref=' . $reference);
exit;
