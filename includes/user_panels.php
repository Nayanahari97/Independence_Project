<?php
// The two slide-in panels on the Administrator's Users page (admin/users.php):
//   1. the user form, used both to register a new user and to edit a user
//   2. the reset password form
// admin/users.php provides $departments, $sections, $positions, $userPanel and $resetPanel.
// $userPanel and $resetPanel are filled only when a form came back with errors.

$roles = ['Applicant', 'Approver', 'Coordinator', 'Administrator'];

$isEditing = ($userPanel['mode'] ?? '') === 'edit';
$userErrors = $userPanel['errors'] ?? [];
$resetErrors = $resetPanel['errors'] ?? [];

// The values to show in the user form (empty unless a form came back with errors).
$form = $userPanel['values'] ?? [];
$form['full_name'] = $form['full_name'] ?? '';
$form['designation'] = $form['designation'] ?? '';
$form['email'] = $form['email'] ?? '';
$form['role'] = $form['role'] ?? '';
$form['position_id'] = $form['position_id'] ?? '';
$form['department_id'] = $form['department_id'] ?? '';
$form['section_id'] = $form['section_id'] ?? '';
?>
<!-- The dark background behind an open panel. -->
<div class="panel-backdrop" id="panel-backdrop"></div>

<!-- 1. User form (register or edit) -->
<aside class="slide-panel" id="user-panel" role="dialog" aria-modal="true" aria-labelledby="user-panel-title"
       data-mode="<?= $isEditing ? 'edit' : 'create' ?>" <?= count($userErrors) > 0 ? 'data-open' : '' ?>>
    <div class="panel-header">
        <h2 id="user-panel-title"><?= $isEditing ? 'Edit user' : 'User registration form' ?></h2>
        <button type="button" class="link-button panel-close" data-close-panel aria-label="Close">&times;</button>
    </div>

    <form method="post" id="user-form"
          action="/independenceProject/admin/<?= $isEditing ? 'edit_user.php' : 'register_user.php' ?>"
          data-create-url="/independenceProject/admin/register_user.php"
          data-edit-url="/independenceProject/admin/edit_user.php">

        <?php if (count($userErrors) > 0): ?>
            <div class="alert alert-error" role="alert">
                <?php foreach ($userErrors as $error): ?>
                    <div><?= e($error) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- The id of the user being edited (empty when registering). -->
        <input type="hidden" name="id" id="user-id" value="<?= e($userPanel['id'] ?? '') ?>">

        <label for="full_name">Full name</label>
        <input type="text" id="full_name" name="full_name" maxlength="100" value="<?= e($form['full_name']) ?>" required>

        <!-- The job title, as written on UCSC's forms, for example "Lecturer" or "Management Assistant". -->
        <label for="designation">Designation</label>
        <input type="text" id="designation" name="designation" maxlength="100" value="<?= e($form['designation']) ?>"
               placeholder="e.g. Lecturer, Management Assistant" required>

        <label for="email">Email address</label>
        <input type="email" id="email" name="email" maxlength="150" value="<?= e($form['email']) ?>" required>

        <!-- Passwords are only set when registering. Later changes use Reset password. -->
        <div id="password-fields">
            <label for="password">Temporary password</label>
            <input type="password" id="password" name="password" minlength="8" autocomplete="new-password" required>

            <label for="confirm_password">Confirm password</label>
            <input type="password" id="confirm_password" name="confirm_password" minlength="8" autocomplete="new-password" required>
        </div>

        <label for="role">Role</label>
        <select id="role" name="role" required>
            <option value="">Choose a role</option>
            <?php foreach ($roles as $role): ?>
                <option value="<?= $role ?>" <?= $form['role'] === $role ? 'selected' : '' ?>><?= $role ?></option>
            <?php endforeach; ?>
        </select>

        <!-- Only for Approvers. -->
        <div id="position-group">
            <label for="position_id">Position</label>
            <select id="position_id" name="position_id">
                <option value="">Choose a position</option>
                <?php foreach ($positions as $position): ?>
                    <option value="<?= $position['id'] ?>" data-name="<?= $position['name'] ?>"
                        <?= $form['position_id'] == $position['id'] ? 'selected' : '' ?>><?= $position['name'] ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- For HODs, Applicants and Coordinators. -->
        <div id="department-group">
            <label for="department_id">Department</label>
            <select id="department_id" name="department_id">
                <option value="">Choose a department</option>
                <?php foreach ($departments as $department): ?>
                    <option value="<?= $department['id'] ?>"
                        <?= $form['department_id'] == $department['id'] ? 'selected' : '' ?>><?= e($department['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- For Applicants and Coordinators. data-department says which department each section belongs to. -->
        <div id="section-group">
            <label for="section_id">Section</label>
            <select id="section_id" name="section_id">
                <option value="">Choose a section</option>
                <?php foreach ($sections as $section): ?>
                    <option value="<?= $section['id'] ?>" data-department="<?= $section['department_id'] ?>"
                        <?= $form['section_id'] == $section['id'] ? 'selected' : '' ?>><?= e($section['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-actions">
            <button type="submit" class="button" id="user-submit"><?= $isEditing ? 'Save changes' : 'Register user' ?></button>
            <button type="button" class="button button-outline" data-close-panel>Cancel</button>
        </div>
    </form>
</aside>

<!-- 2. Reset password form -->
<aside class="slide-panel" id="reset-panel" role="dialog" aria-modal="true" aria-labelledby="reset-panel-title"
       <?= count($resetErrors) > 0 ? 'data-open' : '' ?>>
    <div class="panel-header">
        <h2 id="reset-panel-title">Reset password</h2>
        <button type="button" class="link-button panel-close" data-close-panel aria-label="Close">&times;</button>
    </div>
    <p class="panel-note">New temporary password for <strong id="reset-name"><?= e($resetPanel['name'] ?? '') ?></strong></p>

    <form method="post" action="/independenceProject/admin/reset_password.php">
        <?php if (count($resetErrors) > 0): ?>
            <div class="alert alert-error" role="alert">
                <?php foreach ($resetErrors as $error): ?>
                    <div><?= e($error) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <input type="hidden" name="id" id="reset-id" value="<?= e($resetPanel['id'] ?? '') ?>">

        <label for="new_password">New password</label>
        <input type="password" id="new_password" name="password" minlength="8" autocomplete="new-password" required>

        <label for="confirm_new_password">Confirm password</label>
        <input type="password" id="confirm_new_password" name="confirm_password" minlength="8" autocomplete="new-password" required>

        <div class="form-actions">
            <button type="submit" class="button">Reset password</button>
            <button type="button" class="button button-outline" data-close-panel>Cancel</button>
        </div>
    </form>
</aside>

<script src="/independenceProject/assets/js/user_panels.js"></script>
