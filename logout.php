<?php
session_start();
require 'includes/db.php';
require 'includes/functions.php';

// Only log out when the Log out button's form is submitted.
// Just opening this page as a link does nothing.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /independenceProject/dashboard.php');
    exit;
}

if (isset($_SESSION['user_id'])) {
    log_action($conn, $_SESSION['user_id'], 'LOGOUT');
}

// Empty the session and delete it: the user is now logged out.
$_SESSION = [];
session_destroy();

header('Location: /independenceProject/login.php');
exit;
