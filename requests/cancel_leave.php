<?php
// DELETE (soft delete): cancels one of the user's own leave requests, from the "Cancel request" button.
// The request is not removed from the database: its status becomes Cancelled, so its history is kept
// and its days no longer count against the leave balance. Only a Pending request can be cancelled.
session_start();
require '../includes/db.php';
require '../includes/functions.php';
require '../includes/check_login.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /independenceProject/requests/my_requests.php');
    exit;
}

// Find the leave request, but only if it belongs to this user.
$reference = $_POST['reference'] ?? '';

$stmt = $conn->prepare(
    'SELECT requests.id, requests.status
     FROM requests
     JOIN leave_details ON leave_details.request_id = requests.id
     WHERE requests.reference_no = ? AND requests.applicant_id = ?'
);
$stmt->execute([$reference, $user['id']]);
$request = $stmt->fetch();

if (!$request || $request['status'] !== 'Pending') {
    $_SESSION['message'] = ['type' => 'error', 'text' => 'This leave request can no longer be cancelled.'];
    header('Location: /independenceProject/requests/my_requests.php');
    exit;
}

// Cancelled, and no longer waiting for any approver.
$stmt = $conn->prepare("UPDATE requests SET status = 'Cancelled', current_position_id = NULL WHERE id = ?");
$stmt->execute([$request['id']]);

log_action($conn, $user['id'], 'LEAVE_CANCELLED', 'Cancelled ' . $reference, $request['id']);
$_SESSION['message'] = ['type' => 'success', 'text' => 'Your leave request ' . $reference . ' has been cancelled.'];

header('Location: /independenceProject/requests/view.php?ref=' . $reference);
exit;
