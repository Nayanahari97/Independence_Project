<?php
// My profile: every user can see their account details and change their own password.
// The details can only be changed by the Administrator.
// This page works fully: the new password is saved in the database.
session_start();
require 'includes/db.php';
require 'includes/functions.php';
require 'includes/check_login.php';

$pageTitle = 'My profile';

$errors = [];
$success = '';

// This part runs only when the Change password button is clicked.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Get this user's saved password hash to check the current password.
    $stmt = $conn->prepare('SELECT password_hash FROM users WHERE id = ?');
    $stmt->execute([$user['id']]);
    $savedHash = $stmt->fetchColumn();

    if (!password_verify($currentPassword, $savedHash)) {
        $errors[] = 'Your current password is not correct.';
    }

    $passwordError = check_password($newPassword, $confirmPassword);
    if ($passwordError !== '') {
        $errors[] = $passwordError;
    }

    if ($newPassword !== '' && $newPassword === $currentPassword) {
        $errors[] = 'The new password must be different from your current password.';
    }

    if (count($errors) === 0) {
        $stmt = $conn->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $stmt->execute([password_hash($newPassword, PASSWORD_DEFAULT), $user['id']]);

        log_action($conn, $user['id'], 'PASSWORD_CHANGED', 'Changed their own password');
        $success = 'Your password has been changed.';
    }
}

require 'includes/header.php';
?>
<h1>My profile</h1>

<div class="detail-layout">
    <!-- Account details (read only) -->
    <section class="card detail-card">
        <h2>Account details</h2>
        <dl class="detail-list">
            <dt>Full name</dt><dd><?= e($user['full_name']) ?></dd>
            <dt>Designation</dt><dd><?= e($user['designation'] ?? '-') ?></dd>
            <dt>Email address</dt><dd><?= e($user['email']) ?></dd>
            <dt>Role</dt><dd><?= $user['role'] ?></dd>
            <?php if ($user['position']): ?>
                <dt>Position</dt><dd><?= $user['position'] ?></dd>
            <?php endif; ?>
            <dt>Department</dt><dd><?= e($user['department'] ?? '-') ?></dd>
            <dt>Section</dt><dd><?= e($user['section'] ?? '-') ?></dd>
        </dl>
    </section>

    <!-- Change password -->
    <section class="card detail-card">
        <h2>Change password</h2>

        <?php if ($success !== ''): ?>
            <div class="alert alert-success alert-dismissible" role="status" data-dismissible>
                <span><?= e($success) ?></span>
                <button type="button" class="alert-close" aria-label="Close message">&times;</button>
            </div>
        <?php endif; ?>

        <?php if (count($errors) > 0): ?>
            <div class="alert alert-error" role="alert">
                <?php foreach ($errors as $error): ?>
                    <div><?= e($error) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post">
            <label for="current_password">Current password</label>
            <input type="password" id="current_password" name="current_password" autocomplete="current-password" required>

            <label for="new_password">New password</label>
            <input type="password" id="new_password" name="new_password" minlength="8" autocomplete="new-password" required>
            <p class="field-help">At least 8 characters.</p>

            <label for="confirm_password">Confirm new password</label>
            <input type="password" id="confirm_password" name="confirm_password" minlength="8" autocomplete="new-password" required>

            <div class="form-actions">
                <button type="submit" class="button">Change password</button>
            </div>
        </form>
    </section>
</div>

<?php require 'includes/footer.php'; ?>
