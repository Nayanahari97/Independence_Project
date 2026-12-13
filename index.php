<?php
// The project's front page. It only sends the visitor on:
// logged-in users go to the dashboard, everyone else to the login page.
session_start();

if (isset($_SESSION['user_id'])) {
    header('Location: /independenceProject/dashboard.php');
} else {
    header('Location: /independenceProject/login.php');
}
exit;
