<?php
// DELETE: users are deactivated instead of deleted, so their history in the
// audit log stays. A deactivated user cannot log in. Reactivating undoes it.
session_start();
require '../includes/db.php';
require '../includes/functions.php';
require '../includes/check_login.php';

// Only the Administrator may use this page.
if ($user['role'] !== 'Administrator') {
    http_response_code(403);
    exit('You do not have permission to view this page.');
}

// This page only receives the form. Opening it directly goes back to the dashboard.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /independenceProject/admin/users.php');
    exit;
}

// Find the user.
$stmt = $conn->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$_POST['id'] ?? 0]);
$editedUser = $stmt->fetch();

if (!$editedUser) {
    $_SESSION['message'] = ['type' => 'error', 'text' => 'That user no longer exists.'];
    header('Location: /independenceProject/admin/users.php');
    exit;
}

// "1" means reactivate, "0" means deactivate.
$activate = ($_POST['active'] ?? '') === '1';
$error = '';

if (!$activate && $editedUser['id'] == $user['id']) {
    $error = 'You cannot deactivate your own account.';
}

if ($activate) {
    // Someone else may have taken this user's job (for example a new HOD) while they were inactive.
    $error = job_taken_error($conn, $editedUser, $editedUser['id']);
}

if ($error === '') {
    $stmt = $conn->prepare('UPDATE users SET is_active = ? WHERE id = ?');
    $stmt->execute([$activate ? 1 : 0, $editedUser['id']]);

    if ($activate) {
        log_action($conn, $user['id'], 'USER_REACTIVATED', $editedUser['email']);
        $_SESSION['message'] = ['type' => 'success', 'text' => $editedUser['full_name'] . ' has been reactivated.'];
    } else {
        log_action($conn, $user['id'], 'USER_DEACTIVATED', $editedUser['email']);
        $_SESSION['message'] = ['type' => 'success', 'text' => $editedUser['full_name'] . ' has been deactivated.'];
    }
} else {
    $_SESSION['message'] = ['type' => 'error', 'text' => $error];
}

header('Location: /independenceProject/admin/users.php');
exit;
