<?php
// Opens one of the user's own notifications: marks it as read, then goes to the page it is about.
session_start();
require 'includes/db.php';
require 'includes/functions.php';
require 'includes/check_login.php';

$stmt = $conn->prepare(
    'SELECT notifications.id, requests.reference_no, requests.applicant_id
     FROM notifications
     JOIN requests ON requests.id = notifications.request_id
     WHERE notifications.id = ? AND notifications.user_id = ?'
);
$stmt->execute([$_GET['id'] ?? 0, $user['id']]);
$notification = $stmt->fetch();

if (!$notification) {
    header('Location: /independenceProject/notifications.php');
    exit;
}

$stmt = $conn->prepare('UPDATE notifications SET is_read = 1 WHERE id = ?');
$stmt->execute([$notification['id']]);

if ($notification['applicant_id'] == $user['id']) {
    $page = 'requests/view.php?ref=' . $notification['reference_no'];       // their own request
} elseif ($user['role'] === 'Approver') {
    $page = 'approvals/review.php?ref=' . $notification['reference_no'];    // a request to decide
} else {
    $page = 'coordinator/section_leave.php';                                // leave in the Coordinator's section
}
header('Location: /independenceProject/' . $page);
exit;
