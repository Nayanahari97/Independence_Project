<?php
// UPDATE: sets a new temporary password for a user, from the "Reset password" panel.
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

// Find the user whose password is being reset.
$stmt = $conn->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$_POST['id'] ?? 0]);
$editedUser = $stmt->fetch();

if (!$editedUser) {
    $_SESSION['message'] = ['type' => 'error', 'text' => 'That user no longer exists.'];
    header('Location: /independenceProject/admin/users.php');
    exit;
}

$password = $_POST['password'] ?? '';
$error = check_password($password, $_POST['confirm_password'] ?? '');

if ($error === '') {
    $stmt = $conn->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
    $stmt->execute([password_hash($password, PASSWORD_DEFAULT), $editedUser['id']]);

    // The new password itself is never written to the log.
    log_action($conn, $user['id'], 'PASSWORD_RESET', 'Reset the password of ' . $editedUser['email']);
    $_SESSION['message'] = ['type' => 'success', 'text' => 'The password of ' . $editedUser['full_name'] . ' has been reset.'];
} else {
    // Send the error back, so the panel opens again.
    $_SESSION['reset_panel'] = ['id' => $editedUser['id'], 'name' => $editedUser['full_name'], 'errors' => [$error]];
}

header('Location: /independenceProject/admin/users.php');
exit;
