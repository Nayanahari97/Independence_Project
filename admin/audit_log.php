<?php
// READ: shows the audit log, the record of every action, newest first.
session_start();
require '../includes/db.php';
require '../includes/functions.php';
require '../includes/check_login.php';

// Only the Administrator may use this page.
if ($user['role'] !== 'Administrator') {
    http_response_code(403);
    exit('You do not have permission to view this page.');
}

$pageTitle = 'Audit log';

// Search by user name or action, if something was typed in the search box.
$search = trim($_GET['search'] ?? '');
$searchText = '%' . $search . '%';

$stmt = $conn->prepare(
    'SELECT audit_log.created_at, users.full_name, audit_log.action, audit_log.details
     FROM audit_log
     JOIN users ON users.id = audit_log.user_id
     WHERE users.full_name LIKE ? OR audit_log.action LIKE ?
     ORDER BY audit_log.id DESC
     LIMIT 100'
);
$stmt->execute([$searchText, $searchText]);
$entries = $stmt->fetchAll();

require '../includes/header.php';
?>
<h1>Audit log</h1>

<div class="page-heading page-heading-end">
    <form method="get" class="search-form" role="search">
        <input type="search" name="search" value="<?= e($search) ?>" placeholder="Search by name or action" maxlength="100"
               aria-label="Search the audit log by name or action" <?= $search !== '' ? 'data-active' : '' ?>>
        <button type="submit" class="button">Search</button>
    </form>
</div>

<div class="card table-wrap">
    <table>
        <thead>
            <tr><th>Time</th><th>User</th><th>Action</th><th>Details</th></tr>
        </thead>
        <tbody>
            <?php if (count($entries) === 0): ?>
                <tr><td colspan="4" class="empty">No entries found.</td></tr>
            <?php endif; ?>

            <?php foreach ($entries as $entry): ?>
                <tr>
                    <!-- For example 07 Nov 2026, 18:54 -->
                    <td class="nowrap"><?= date('d M Y, H:i', strtotime($entry['created_at'])) ?></td>
                    <td><?= e($entry['full_name']) ?></td>
                    <!-- USER_REGISTERED is shown as "User registered" -->
                    <td><span class="tag"><?= ucfirst(strtolower(str_replace('_', ' ', $entry['action']))) ?></span></td>
                    <td><?= e($entry['details'] ?? '-') ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<script src="/independenceProject/assets/js/search.js"></script>
<?php require '../includes/footer.php'; ?>
