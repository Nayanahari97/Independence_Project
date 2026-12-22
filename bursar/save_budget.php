<?php
// CREATE and UPDATE: saves the budget of one category for one year, from the Bursar's budget panel.
// If that category already has a budget for the year, its amount is changed.
session_start();
require '../includes/db.php';
require '../includes/functions.php';
require '../includes/check_login.php';
require '../includes/request_functions.php';

if ($user['position'] !== 'Bursar') {
    http_response_code(403);
    exit('You do not have permission to do this.');
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /independenceProject/bursar/budgets.php');
    exit;
}

$year = $_POST['year'] ?? '';
$categoryId = $_POST['category'] ?? '';
$amount = $_POST['amount'] ?? '';
$thisYear = date('Y');

$stmt = $conn->prepare('SELECT name FROM item_categories WHERE id = ?');
$stmt->execute([$categoryId]);
$categoryName = $stmt->fetchColumn();

$error = '';
if ($year != $thisYear && $year != $thisYear + 1) {
    $error = 'A budget can only be set for this year or next year.';
    $year = $thisYear;
} elseif ($categoryName === false) {
    $error = 'Choose a category.';
} elseif (!is_numeric($amount) || $amount < 1 || $amount > 1000000000) {
    $error = 'Enter an amount from Rs 1 to Rs 1,000,000,000.';
} else {
    // The budget cannot be less than the money already approved or reserved from it.
    $use = budget_use($conn, $categoryId, $year);
    if ($amount < $use['approved'] + $use['reserved']) {
        $error = 'The amount cannot be less than ' . format_rupees($use['approved'] + $use['reserved']) . ', which is already approved or reserved.';
    }
}

if ($error !== '') {
    $_SESSION['message'] = ['type' => 'error', 'text' => $error];
} else {
    // ON DUPLICATE KEY UPDATE: if this category and year already have a row, change it instead of adding one.
    $stmt = $conn->prepare(
        'INSERT INTO budgets (category_id, year, amount) VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE amount = VALUES(amount)'
    );
    $stmt->execute([$categoryId, $year, $amount]);
    log_action($conn, $user['id'], 'BUDGET_SET', $categoryName . ', ' . $year . ': ' . format_rupees($amount));
    $_SESSION['message'] = ['type' => 'success', 'text' => 'The ' . $year . ' budget of ' . $categoryName . ' is now ' . format_rupees($amount) . '.'];
}

header('Location: /independenceProject/bursar/budgets.php?year=' . $year);
exit;
