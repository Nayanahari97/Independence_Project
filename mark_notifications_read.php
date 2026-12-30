<?php
// The "Mark all as read" button: marks all of this user's notifications as read.
session_start();
require 'includes/db.php';
require 'includes/functions.php';
require 'includes/check_login.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $conn->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?');
    $stmt->execute([$user['id']]);
}

header('Location: /independenceProject/notifications.php');
exit;
