<?php
// The staff member's notifications, newest first: decisions on their requests,
// requests waiting for them (approvers) and leave in their section (Coordinators).
// (header.php gets this user's notifications into $myNotifications and $unreadCount.)
session_start();
require 'includes/db.php';
require 'includes/functions.php';
require 'includes/check_login.php';

// The Administrator does not receive notifications.
if ($user['role'] === 'Administrator') {
    http_response_code(403);
    exit('You do not have permission to view this page.');
}

$pageTitle = 'Notifications';

// ?show=unread in the address shows only the unread ones.
$showUnreadOnly = ($_GET['show'] ?? '') === 'unread';

require 'includes/header.php';
?>
<div class="page-heading">
    <h1>Notifications</h1>
    <form method="post" action="/independenceProject/mark_notifications_read.php">
        <button type="submit" class="button button-outline">Mark all as read</button>
    </form>
</div>

<div class="notification-tabs">
    <a class="tab-link <?= $showUnreadOnly ? '' : 'active' ?>" href="notifications.php">All (<?= count($myNotifications) ?>)</a>
    <a class="tab-link <?= $showUnreadOnly ? 'active' : '' ?>" href="notifications.php?show=unread">Unread (<?= $unreadCount ?>)</a>
</div>

<div class="card notification-list">
    <?php if (count($myNotifications) === 0 || ($showUnreadOnly && $unreadCount === 0)): ?>
        <p class="empty">You have no <?= $showUnreadOnly ? 'unread ' : '' ?>notifications.</p>
    <?php endif; ?>

    <?php foreach ($myNotifications as $notification): ?>
        <?php if ($showUnreadOnly && !$notification['unread']) continue; ?>
        <a class="notification-item <?= $notification['unread'] ? 'unread' : '' ?>" href="<?= $notification['link'] ?>">
            <span class="notification-dot dot-<?= $notification['kind'] ?>"></span>
            <span>
                <strong><?= e($notification['reference']) ?></strong> <?= e($notification['message']) ?>
                <small><?= $notification['when'] ?></small>
            </span>
        </a>
    <?php endforeach; ?>
</div>

<?php require 'includes/footer.php'; ?>
