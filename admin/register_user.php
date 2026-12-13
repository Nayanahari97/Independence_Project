<?php
// CREATE: saves a new user from the "User registration form" panel on the dashboard.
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
$password = $_POST['password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';

// Keep only the details this role needs, then check everything.
$form = clean_user_details($conn, $form);
$errors = check_user_form($conn, $form, 0, true);

$passwordError = check_password($password, $confirmPassword);
if ($passwordError !== '') {
    $errors[] = $passwordError;
}

if (count($errors) === 0) {
    // Everything is correct: save the new user. The password is stored only as a hash.
    $stmt = $conn->prepare(
        'INSERT INTO users (full_name, designation, email, password_hash, role, position_id, department_id, section_id)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $form['full_name'],
        $form['designation'],
        $form['email'],
        password_hash($password, PASSWORD_DEFAULT),
        $form['role'],
        $form['position_id'],
        $form['department_id'],
        $form['section_id'],
    ]);

    log_action($conn, $user['id'], 'USER_REGISTERED', 'Registered ' . $form['email'] . ' as ' . $form['role']);
    $_SESSION['message'] = ['type' => 'success', 'text' => $form['full_name'] . ' has been registered.'];
} else {
    // Something is wrong: send the typed values and the errors back, so the panel opens again.
    // The passwords are not sent back.
    $_SESSION['user_panel'] = ['mode' => 'create', 'id' => '', 'values' => $form, 'errors' => $errors];
}

header('Location: /independenceProject/admin/users.php');
exit;
