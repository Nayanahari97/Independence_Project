<?php
// CREATE and UPDATE: saves a department, from the Administrator's department panel.
// An empty id means a new department.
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
$name = trim($_POST['name'] ?? '');

// Another department must not have the same name.
$stmt = $conn->prepare('SELECT COUNT(*) FROM departments WHERE name = ? AND id <> ?');
$stmt->execute([$name, $id === '' ? 0 : $id]);
$nameTaken = $stmt->fetchColumn() > 0;

// When editing, the department must exist.
$stmt = $conn->prepare('SELECT COUNT(*) FROM departments WHERE id = ?');
$stmt->execute([$id === '' ? 0 : $id]);
$exists = $stmt->fetchColumn() > 0;

if ($name === '' || mb_strlen($name) > 100) {
    $_SESSION['message'] = ['type' => 'error', 'text' => 'Enter the department name (at most 100 characters).'];
} elseif ($nameTaken) {
    $_SESSION['message'] = ['type' => 'error', 'text' => 'There is already a department with that name.'];
} elseif ($id === '') {
    $stmt = $conn->prepare('INSERT INTO departments (name) VALUES (?)');
    $stmt->execute([$name]);
    log_action($conn, $user['id'], 'DEPARTMENT_ADDED', $name);
    $_SESSION['message'] = ['type' => 'success', 'text' => $name . ' has been added.'];
} elseif (!$exists) {
    $_SESSION['message'] = ['type' => 'error', 'text' => 'That department no longer exists.'];
} else {
    $stmt = $conn->prepare('UPDATE departments SET name = ? WHERE id = ?');
    $stmt->execute([$name, $id]);
    log_action($conn, $user['id'], 'DEPARTMENT_UPDATED', $name);
    $_SESSION['message'] = ['type' => 'success', 'text' => $name . ' has been updated.'];
}

header('Location: /independenceProject/admin/departments.php');
exit;
