<?php
// CREATE and UPDATE: saves a section, from the Administrator's section panel.
// An empty id means a new section.
session_start();
require '../includes/db.php';
require '../includes/functions.php';
require '../includes/check_login.php';

if ($user['role'] !== 'Administrator') {
    http_response_code(403);
    exit('You do not have permission to do this.');
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /independenceProject/admin/departments.php');
    exit;
}

$id = $_POST['id'] ?? '';
$departmentId = $_POST['department'] ?? '';
$name = trim($_POST['name'] ?? '');

$error = '';

$stmt = $conn->prepare('SELECT COUNT(*) FROM departments WHERE id = ?');
$stmt->execute([$departmentId]);
if ($stmt->fetchColumn() == 0) {
    $error = 'Choose a department.';
} elseif ($name === '' || mb_strlen($name) > 100) {
    $error = 'Enter the section name (at most 100 characters).';
} else {
    $stmt = $conn->prepare('SELECT COUNT(*) FROM sections WHERE department_id = ? AND name = ? AND id <> ?');
    $stmt->execute([$departmentId, $name, $id === '' ? 0 : $id]);
    if ($stmt->fetchColumn() > 0) {
        $error = 'This department already has a section with that name.';
    }
}

// When editing: a section that has users stays in its department, because its users belong to that department.
if ($error === '' && $id !== '') {
    $stmt = $conn->prepare('SELECT department_id FROM sections WHERE id = ?');
    $stmt->execute([$id]);
    $oldDepartment = $stmt->fetchColumn();

    $stmt = $conn->prepare('SELECT COUNT(*) FROM users WHERE section_id = ?');
    $stmt->execute([$id]);
    $userCount = $stmt->fetchColumn();

    if ($oldDepartment === false) {
        $error = 'That section no longer exists.';
    } elseif ($oldDepartment != $departmentId && $userCount > 0) {
        $error = 'This section has users, so it cannot be moved to another department.';
    }
}

if ($error !== '') {
    $_SESSION['message'] = ['type' => 'error', 'text' => $error];
} elseif ($id === '') {
    $stmt = $conn->prepare('INSERT INTO sections (department_id, name) VALUES (?, ?)');
    $stmt->execute([$departmentId, $name]);
    log_action($conn, $user['id'], 'SECTION_ADDED', $name);
    $_SESSION['message'] = ['type' => 'success', 'text' => $name . ' has been added.'];
} else {
    $stmt = $conn->prepare('UPDATE sections SET department_id = ?, name = ? WHERE id = ?');
    $stmt->execute([$departmentId, $name, $id]);
    log_action($conn, $user['id'], 'SECTION_UPDATED', $name);
    $_SESSION['message'] = ['type' => 'success', 'text' => $name . ' has been updated.'];
}

header('Location: /independenceProject/admin/departments.php');
exit;
