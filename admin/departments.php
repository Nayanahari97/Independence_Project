<?php
// The Administrator's page for departments, sections and positions.
// The Add and Edit panels are saved by save_department.php and save_section.php.
session_start();
require '../includes/db.php';
require '../includes/functions.php';
require '../includes/check_login.php';

// Only the Administrator may use this page.
if ($user['role'] !== 'Administrator') {
    http_response_code(403);
    exit('You do not have permission to view this page.');
}

$pageTitle = 'Departments';

// ---- Departments, with their HOD and number of staff ----
$departments = $conn->query('SELECT id, name FROM departments ORDER BY name')->fetchAll();

// These two queries are prepared once and run once per department in the loop below.
$hodQuery = $conn->prepare(
    "SELECT users.full_name FROM users
     JOIN positions ON positions.id = users.position_id
     WHERE positions.name = 'HOD' AND users.department_id = ? AND users.is_active = 1"
);
$staffQuery = $conn->prepare('SELECT COUNT(*) FROM users WHERE department_id = ? AND is_active = 1');

foreach ($departments as $index => $department) {
    $hodQuery->execute([$department['id']]);
    $departments[$index]['hod'] = $hodQuery->fetchColumn();      // false if there is no HOD

    $staffQuery->execute([$department['id']]);
    $departments[$index]['staff'] = $staffQuery->fetchColumn();
}

// ---- Sections, with their department and Coordinator ----
$sections = $conn->query(
    "SELECT sections.id, sections.name, sections.department_id, departments.name AS department,
            coordinators.full_name AS coordinator
     FROM sections
     JOIN departments ON departments.id = sections.department_id
     LEFT JOIN users AS coordinators
            ON coordinators.section_id = sections.id
           AND coordinators.role = 'Coordinator'
           AND coordinators.is_active = 1
     ORDER BY departments.name, sections.name"
)->fetchAll();

// ---- Positions, with how many active users hold each one ----
$positions = $conn->query(
    'SELECT positions.name, COUNT(users.id) AS holders
     FROM positions
     LEFT JOIN users ON users.position_id = positions.id AND users.is_active = 1
     GROUP BY positions.id, positions.name
     ORDER BY positions.id'
)->fetchAll();

// What each position does in the approval routes (fixed text).
$positionRoles = [
    'HOD'             => 'Approves leave, and is the first approver of item requests, for their own department.',
    'Bursar'          => 'Keeps the item price list and the yearly budget of each category. Does the budget check of item requests: confirms funds or returns them, but does not decide whether the items are needed.',
    'Director'        => 'Gives the final approval of every item request, and approves the leave of HODs and the Bursar. Does not apply for leave in this system: their leave is approved by the Vice-Chancellor, outside the system.',
];

require '../includes/header.php';
?>
<h1>Departments &amp; sections</h1>

<section class="section-block">
    <div class="page-heading">
        <h2 class="section-title">Departments</h2>
        <button type="button" class="button" data-open-panel="department-panel" data-title="Add department"
                data-fill-department-id="">+ Add department</button>
    </div>

    <div class="card table-wrap">
        <table>
            <thead>
                <tr><th>Department</th><th>Head of Department</th><th>Active staff</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($departments as $department): ?>
                    <tr>
                        <td><?= e($department['name']) ?></td>
                        <td>
                            <?php if ($department['hod']): ?>
                                <?= e($department['hod']) ?>
                            <?php else: ?>
                                <span class="tag status-returned">No active HOD</span>
                            <?php endif; ?>
                        </td>
                        <td><?= $department['staff'] ?></td>
                        <td>
                            <div class="table-actions">
                                <button type="button" class="link-button" data-open-panel="department-panel"
                                        data-title="Edit department" data-fill-department-id="<?= $department['id'] ?>"
                                        data-fill-department-name="<?= e($department['name']) ?>">Edit</button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="section-block">
    <div class="page-heading">
        <h2 class="section-title">Sections</h2>
        <button type="button" class="button" data-open-panel="section-panel" data-title="Add section"
                data-fill-section-id="">+ Add section</button>
    </div>

    <div class="card table-wrap">
        <table>
            <thead>
                <tr><th>Section</th><th>Department</th><th>Coordinator</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($sections as $section): ?>
                    <tr>
                        <td><?= e($section['name']) ?></td>
                        <td><?= e($section['department']) ?></td>
                        <td><?= e($section['coordinator'] ?? '-') ?></td>
                        <td>
                            <div class="table-actions">
                                <button type="button" class="link-button" data-open-panel="section-panel" data-title="Edit section"
                                        data-fill-section-id="<?= $section['id'] ?>"
                                        data-fill-section-name="<?= e($section['name']) ?>"
                                        data-fill-section-department="<?= $section['department_id'] ?>">Edit</button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="section-block">
    <h2 class="section-title">Approver positions</h2>

    <div class="cards">
        <?php foreach ($positions as $position): ?>
            <div class="card position-card">
                <strong><?= $position['name'] ?></strong>
                <span><?= $positionRoles[$position['name']] ?? '' ?></span>
                <small><?= $position['holders'] ?> active user(s)</small>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- ================= Slide-in panels ================= -->
<div class="panel-backdrop" id="panel-backdrop"></div>

<aside class="slide-panel" id="department-panel" role="dialog" aria-modal="true" aria-labelledby="department-panel-title">
    <div class="panel-header">
        <h2 id="department-panel-title" data-panel-title>Add department</h2>
        <button type="button" class="link-button panel-close" data-close-panel aria-label="Close">&times;</button>
    </div>

    <form method="post" action="/independenceProject/admin/save_department.php">
        <!-- Empty for a new department; the Edit button fills in its id. -->
        <input type="hidden" id="department-id" name="id" value="">
        <label for="department-name">Department name</label>
        <input type="text" id="department-name" name="name" maxlength="100" required>


        <div class="form-actions">
            <button type="submit" class="button">Save</button>
            <button type="button" class="button button-outline" data-close-panel>Cancel</button>
        </div>
    </form>
</aside>

<aside class="slide-panel" id="section-panel" role="dialog" aria-modal="true" aria-labelledby="section-panel-title">
    <div class="panel-header">
        <h2 id="section-panel-title" data-panel-title>Add section</h2>
        <button type="button" class="link-button panel-close" data-close-panel aria-label="Close">&times;</button>
    </div>

    <form method="post" action="/independenceProject/admin/save_section.php">
        <!-- Empty for a new section; the Edit button fills in its id. -->
        <input type="hidden" id="section-id" name="id" value="">
        <label for="section-department">Department</label>
        <select id="section-department" name="department" required>
            <option value="">Choose a department</option>
            <?php foreach ($departments as $department): ?>
                <option value="<?= $department['id'] ?>"><?= e($department['name']) ?></option>
            <?php endforeach; ?>
        </select>

        <label for="section-name">Section name</label>
        <input type="text" id="section-name" name="name" maxlength="100" required>


        <div class="form-actions">
            <button type="submit" class="button">Save</button>
            <button type="button" class="button button-outline" data-close-panel>Cancel</button>
        </div>
    </form>
</aside>

<script src="/independenceProject/assets/js/panels.js"></script>
<script src="/independenceProject/assets/js/forms.js"></script>
<?php require '../includes/footer.php'; ?>
