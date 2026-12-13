<?php
// The top of every page after login: the top bar and the side navigation.
// The page must set $pageTitle and include check_login.php (which sets $user) first.

// Initials for the round badge, for example "Kamal Perera" -> "KP".
// Titles such as "Dr." are removed first.
$nameWithoutTitle = str_replace(['Prof. ', 'Dr. ', 'Mr. ', 'Mrs. ', 'Ms. '], '', $user['full_name']);
$nameParts = explode(' ', $nameWithoutTitle);
$initials = strtoupper(substr($nameParts[0], 0, 1) . substr($nameParts[1] ?? '', 0, 1));

// The file name of the page being shown, used to highlight its link in the side navigation.
$currentPage = basename($_SERVER['PHP_SELF']);

// Notifications for the bell (staff only; the Administrator does not receive any).
// __DIR__ is this file's folder, so the path works from every page.
// Real notifications from the database come first,
// then the sample notifications, which are UI ONLY until the rest are saved in the database.
require_once __DIR__ . '/sample_notifications.php';
$myNotifications = [];

$stmt = $conn->prepare(
    'SELECT requests.reference_no, notifications.message, notifications.is_read, notifications.created_at
     FROM notifications
     JOIN requests ON requests.id = notifications.request_id
     WHERE notifications.user_id = ?
     ORDER BY notifications.id DESC'
);
$stmt->execute([$user['id']]);
foreach ($stmt->fetchAll() as $row) {
    $myNotifications[] = [
        'reference' => $row['reference_no'],
        'message'   => $row['message'],
        'when'      => date('d M Y, H:i', strtotime($row['created_at'])),
        'unread'    => $row['is_read'] == 0,
        'kind'      => 'waiting',
        'link'      => '/independenceProject/dashboard.php',
    ];
}

foreach (sample_notifications($user['email']) as $notification) {
    $myNotifications[] = $notification;
}
$unreadCount = count_unread($myNotifications);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $pageTitle ?> | UCSC Document and Item Request Approval</title>
    <link rel="stylesheet" href="/independenceProject/assets/css/style.css">
</head>
<body>
<header class="topbar">
    <a class="brand" href="/independenceProject/dashboard.php">UCSC &nbsp;|&nbsp; Document and Item Request Approval</a>
    <div class="account">
        <?php if ($user['role'] !== 'Administrator'): ?>
            <!-- The bell: shows the number of unread notifications, and opens a list of the newest five. -->
            <div class="bell">
                <button type="button" class="bell-button" id="bell-button" aria-expanded="false" aria-controls="bell-menu"
                        aria-label="Notifications, <?= $unreadCount ?> unread">
                    <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true">
                        <path d="M12 3a6 6 0 0 0-6 6v3.5L4.5 15v1.5h15V15L18 12.5V9a6 6 0 0 0-6-6zm-2 15a2 2 0 0 0 4 0z" fill="currentColor"/>
                    </svg>
                    <?php if ($unreadCount > 0): ?>
                        <span class="bell-count" data-unread-count><?= $unreadCount ?></span>
                    <?php endif; ?>
                </button>

                <div class="bell-menu" id="bell-menu" hidden>
                    <div class="bell-menu-header">
                        <strong>Notifications</strong>
                        <button type="button" class="link-button" data-mark-all-read>Mark all as read</button>
                    </div>

                    <?php if (count($myNotifications) === 0): ?>
                        <p class="bell-empty">You have no notifications.</p>
                    <?php endif; ?>

                    <!-- array_slice(..., 0, 5) shows only the five newest. -->
                    <?php foreach (array_slice($myNotifications, 0, 5) as $notification): ?>
                        <a class="notification-item <?= $notification['unread'] ? 'unread' : '' ?>" href="<?= $notification['link'] ?>">
                            <span class="notification-dot dot-<?= $notification['kind'] ?>"></span>
                            <span>
                                <strong><?= $notification['reference'] ?></strong> <?= $notification['message'] ?>
                                <small><?= $notification['when'] ?></small>
                            </span>
                        </a>
                    <?php endforeach; ?>

                    <a class="bell-menu-footer" href="/independenceProject/notifications.php">View all notifications</a>
                </div>
            </div>
        <?php endif; ?>

        <!-- Clicking the name or badge opens My profile. -->
        <a class="account-link" href="/independenceProject/profile.php" title="My profile">
            <span class="avatar"><?= $initials ?></span>
            <span class="account-text">
                <strong><?= $user['full_name'] ?></strong>
                <small><?= $user['job'] ?></small>
            </span>
        </a>
        <form method="post" action="/independenceProject/logout.php">
            <button type="submit" class="link-button">Log out</button>
        </form>
    </div>
</header>
<div class="layout">
    <nav class="sidebar" aria-label="Main navigation">
        <a href="/independenceProject/dashboard.php" class="<?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">Dashboard</a>

        <?php if ($user['role'] === 'Administrator'): ?>
            <!-- User management (register, edit, reset password, deactivate). -->
            <a href="/independenceProject/admin/users.php" class="<?= $currentPage === 'users.php' ? 'active' : '' ?>">Users</a>
            <a href="/independenceProject/admin/requests.php" class="<?= $currentPage === 'requests.php' ? 'active' : '' ?>">All requests</a>
            <a href="/independenceProject/admin/departments.php" class="<?= $currentPage === 'departments.php' ? 'active' : '' ?>">Departments</a>
            <a href="/independenceProject/admin/audit_log.php" class="<?= $currentPage === 'audit_log.php' ? 'active' : '' ?>">Audit log</a>
        <?php elseif (can_apply_leave($user)): ?>
            <!-- Every staff member except the Director (Applicant, Approver, Coordinator) can submit requests.
                 The leave and item request forms open as slide-in panels from My requests and the dashboard. -->
            <a href="/independenceProject/requests/my_requests.php" class="<?= $currentPage === 'my_requests.php' || $currentPage === 'view.php' ? 'active' : '' ?>">My requests</a>
        <?php endif; ?>

        <?php if ($user['role'] === 'Approver'): ?>
            <a href="/independenceProject/approvals/queue.php" class="<?= $currentPage === 'queue.php' || $currentPage === 'review.php' ? 'active' : '' ?>">Approvals</a>
        <?php endif; ?>

        <?php if ($user['position'] === 'Bursar'): ?>
            <!-- The Bursar keeps the item price list and sets the yearly budget of each category. -->
            <a href="/independenceProject/bursar/items.php" class="<?= $currentPage === 'items.php' ? 'active' : '' ?>">Item price list</a>
            <a href="/independenceProject/bursar/budgets.php" class="<?= $currentPage === 'budgets.php' ? 'active' : '' ?>">Budgets</a>
        <?php endif; ?>

        <?php if ($user['role'] === 'Coordinator'): ?>
            <a href="/independenceProject/coordinator/section_leave.php" class="<?= $currentPage === 'section_leave.php' ? 'active' : '' ?>">Section leave</a>
        <?php endif; ?>

        <?php if ($user['role'] !== 'Administrator'): ?>
            <a href="/independenceProject/notifications.php" class="<?= $currentPage === 'notifications.php' ? 'active' : '' ?>">
                Notifications
                <?php if ($unreadCount > 0): ?>
                    <span class="sidebar-count" data-unread-count><?= $unreadCount ?></span>
                <?php endif; ?>
            </a>
        <?php endif; ?>

        <!-- Everyone: their own account. -->
        <a href="/independenceProject/profile.php" class="sidebar-bottom <?= $currentPage === 'profile.php' ? 'active' : '' ?>">My profile</a>
    </nav>
    <main class="page">
    <?php
    // A message saved by the page that ran before this one, for example
    // "Your leave request LV-2026-0001 has been submitted." It is shown once, then removed.
    // (The Administrator's dashboard shows its own messages, so they are already removed here.)
    $flash = $_SESSION['message'] ?? null;
    unset($_SESSION['message']);
    ?>
    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] ?> alert-dismissible" role="status" data-dismissible>
            <span><?= $flash['text'] ?></span>
            <button type="button" class="alert-close" aria-label="Close message">&times;</button>
        </div>
    <?php endif; ?>
