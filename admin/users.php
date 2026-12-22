<?php
// USER MANAGEMENT (CRUD 1): the Administrator's list of users, with Register, Edit, Reset password
// and Deactivate / Reactivate. The forms are saved by register_user.php, edit_user.php,
// reset_password.php and set_user_status.php, which come back to this page.
session_start();
require '../includes/db.php';
require '../includes/functions.php';
require '../includes/check_login.php';

// Only the Administrator may use this page.
if ($user['role'] !== 'Administrator') {
    http_response_code(403);
    exit('You do not have permission to view this page.');
}

$pageTitle = 'Users';


// ---- Numbers for the cards ----
$userCount = $conn->query('SELECT COUNT(*) FROM users')->fetchColumn();
$activeCount = $conn->query('SELECT COUNT(*) FROM users WHERE is_active = 1')->fetchColumn();
$inactiveCount = $conn->query('SELECT COUNT(*) FROM users WHERE is_active = 0')->fetchColumn();

// ---- the users table, filtered by the search box if something was typed ----
// With nothing typed, the pattern is '%%', which matches every user.
$search = trim($_GET['search'] ?? '');

$stmt = $conn->prepare(
    'SELECT users.id, users.full_name, users.designation, users.email, users.role, users.is_active,
            users.position_id, users.department_id, users.section_id,
            positions.name AS position, departments.name AS department, sections.name AS section
     FROM users
     LEFT JOIN positions ON positions.id = users.position_id
     LEFT JOIN departments ON departments.id = users.department_id
     LEFT JOIN sections ON sections.id = users.section_id
     WHERE users.full_name LIKE ?
     ORDER BY users.full_name'
);
// The % signs mean "anything before or after", so "sil" matches "Dr. A. Silva".
$stmt->execute(['%' . $search . '%']);
$users = $stmt->fetchAll();

// ---- choices for the drop-down lists in the user form ----
$departments = $conn->query('SELECT id, name FROM departments ORDER BY name')->fetchAll();
$sections = $conn->query('SELECT id, department_id, name FROM sections ORDER BY name')->fetchAll();
$positions = $conn->query('SELECT id, name FROM positions ORDER BY id')->fetchAll();

// ---- A form sent back by the admin pages because it had errors (shown once) ----
// (Success and error messages are shown by header.php.)
$userPanel = $_SESSION['user_panel'] ?? [];
$resetPanel = $_SESSION['reset_panel'] ?? [];
unset($_SESSION['user_panel'], $_SESSION['reset_panel']);

require '../includes/header.php';
?>
<h1>Users</h1>

<section class="cards">
    <div class="stat stat-blue"><span>Registered users</span><strong><?= $userCount ?></strong></div>
    <div class="stat stat-green"><span>Active users</span><strong><?= $activeCount ?></strong></div>
    <div class="stat stat-red"><span>Inactive users</span><strong><?= $inactiveCount ?></strong></div>
</section>

<section class="section-block">
    <div class="page-heading">
        <button type="button" class="button" id="open-register">+ Register user</button>

        <form method="get" class="search-form" role="search">
            <input type="search" name="search" value="<?= e($search) ?>" placeholder="Search by name" maxlength="100"
                   aria-label="Search users by name" <?= $search !== '' ? 'data-active' : '' ?>>
            <button type="submit" class="button">Search</button>
        </form>
    </div>

    <div class="card table-wrap">
        <table>
            <thead>
                <tr><th>Name</th><th>Email</th><th>Role</th><th>Department</th><th>Section</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php if (count($users) === 0): ?>
                    <tr><td colspan="7" class="empty">No users match "<?= e($search) ?>".</td></tr>
                <?php endif; ?>

                <?php foreach ($users as $row): ?>
                    <tr class="<?= $row['is_active'] ? '' : 'row-inactive' ?>">
                        <td>
                            <?= e($row['full_name']) ?>
                            <small class="cell-note"><?= e($row['designation'] ?? '') ?></small>
                        </td>
                        <td><?= e($row['email']) ?></td>
                        <td><?= $row['position'] ?? $row['role'] ?></td>
                        <td><?= e($row['department'] ?? '-') ?></td>
                        <td><?= e($row['section'] ?? '-') ?></td>
                        <td>
                            <?php if ($row['is_active']): ?>
                                <span class="tag tag-green">Active</span>
                            <?php else: ?>
                                <span class="tag tag-red">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="table-actions">
                                <!-- The Edit button carries this user's details as JSON, so JavaScript can fill the form.
                                     Single quotes are used around it because JSON itself uses double quotes. -->
                                <button type="button" class="link-button" data-edit-user="<?= e(json_encode($row)) ?>">Edit</button>

                                <button type="button" class="link-button" data-reset-user="<?= $row['id'] ?>" data-name="<?= e($row['full_name']) ?>">Reset password</button>

                                <!-- No Deactivate button on the Administrator's own row. -->
                                <?php if ($row['id'] != $user['id']): ?>
                                    <form method="post" action="/independenceProject/admin/set_user_status.php"
                                          data-confirm="<?= $row['is_active'] ? 'Deactivate' : 'Reactivate' ?> <?= e($row['full_name']) ?>?">
                                        <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                        <?php if ($row['is_active']): ?>
                                            <input type="hidden" name="active" value="0">
                                            <button type="submit" class="link-button link-danger">Deactivate</button>
                                        <?php else: ?>
                                            <input type="hidden" name="active" value="1">
                                            <button type="submit" class="link-button">Reactivate</button>
                                        <?php endif; ?>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- The × in the search box shows all users again. -->
<script src="/independenceProject/assets/js/search.js"></script>
<?php require '../includes/user_panels.php'; ?>

<?php require '../includes/footer.php'; ?>
