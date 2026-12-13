<?php
// UPDATE: saves the changes from the "Edit user" panel on the dashboard.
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

// Find the user being edited.
$stmt = $conn->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$_POST['id'] ?? 0]);
$editedUser = $stmt->fetch();

if (!$editedUser) {
    $_SESSION['message'] = ['type' => 'error', 'text' => 'That user no longer exists.'];
    header('Location: /independenceProject/admin/users.php');
    exit;
}

// Read what was typed in the form.
$form = [
    'full_name'     => trim($_POST['full_name'] ?? ''),
    'designation'   => trim($_POST['designation'] ?? ''),
    'email'         => trim($_POST['email'] ?? ''),
    'role'          => $_POST['role'] ?? '',
    'position_id'   => $_POST['position_id'] ?? '',
    'department_id' => $_POST['department_id'] ?? '',
    'section_id'    => $_POST['section_id'] ?? '',
];

// Keep only the details this role needs, then check everything.
$form = clean_user_details($conn, $form);
$errors = check_user_form($conn, $form, $editedUser['id'], $editedUser['is_active'] == 1);

// The Administrator must not take away their own access to the admin pages.
if ($editedUser['id'] == $user['id'] && $form['role'] !== 'Administrator') {
    $errors[] = 'You cannot change your own role.';
}

if (count($errors) === 0) {
    $stmt = $conn->prepare(
        'UPDATE users
         SET full_name = ?, designation = ?, email = ?, role = ?, position_id = ?, department_id = ?, section_id = ?
         WHERE id = ?'
    );
    $stmt->execute([
        $form['full_name'],
        $form['designation'],
        $form['email'],
        $form['role'],
        $form['position_id'],
        $form['department_id'],
        $form['section_id'],
        $editedUser['id'],
    ]);

    log_action($conn, $user['id'], 'USER_UPDATED', 'Updated ' . $form['email'] . ' (' . $form['role'] . ')');
    $_SESSION['message'] = ['type' => 'success', 'text' => $form['full_name'] . ' has been updated.'];
} else {
    // Send the typed values and the errors back, so the panel opens again.
    $_SESSION['user_panel'] = ['mode' => 'edit', 'id' => $editedUser['id'], 'values' => $form, 'errors' => $errors];
}

header('Location: /independenceProject/admin/users.php');
exit;
