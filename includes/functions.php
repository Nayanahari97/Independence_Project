<?php
// Small helper functions used by several pages.

// Show all dates and times in Sri Lanka time.
date_default_timezone_set('Asia/Colombo');

// How long a user can be inactive before they are signed out, in seconds (30 minutes).
// check_login.php uses this. To change the length, change only this number.
const SESSION_IDLE_LIMIT = 30 * 60;

// Makes text safe to show on a page. Use it for every value a user may have typed, for example e($name).
// It changes special characters such as < into codes such as &lt;, so the browser shows them
// as ordinary text and never runs them as HTML or JavaScript.
function e($text)
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

// Saves one row in the audit log: who did what. MySQL adds the time itself.
function log_action($conn, $userId, $action, $details = null, $requestId = null)
{
    $stmt = $conn->prepare('INSERT INTO audit_log (user_id, request_id, action, details) VALUES (?, ?, ?, ?)');
    $stmt->execute([$userId, $requestId, $action, $details]);
}

// Checks a new password and the "confirm password" box.
// Returns an error message, or an empty string if the password is fine.
function check_password($password, $confirmPassword)
{
    if (strlen($password) < 8) {
        return 'The password must have at least 8 characters.';
    }
    if ($password !== $confirmPassword) {
        return 'The two passwords do not match.';
    }
    return '';
}

// Who can make an item request in the system: staff without an approver position
// (Applicants and Coordinators). The HOD, Bursar and Director do not make them: they approve item requests.
function can_request_items($user)
{
    return $user['position'] === null;
}

// Who can apply for leave in the system: everyone except the Director and the Administrator.
// The Director's leave is approved by the Vice-Chancellor, outside this system.
// The Administrator account only manages the system, so it makes no requests.
function can_apply_leave($user)
{
    return $user['position'] !== 'Director' && $user['role'] !== 'Administrator';
}

// The most days of each type of leave a staff member can take in one calendar year.
function leave_limits()
{
    return [
        'casual'   => 25,
        'vacation' => 14,
        'other'    => 14,
    ];
}

// Returns the name of a position (HOD, Bursar or Director), or an empty string.
function get_position_name($conn, $positionId)
{
    $stmt = $conn->prepare('SELECT name FROM positions WHERE id = ?');
    $stmt->execute([$positionId]);
    $name = $stmt->fetchColumn();

    if ($name === false) {
        return '';
    }
    return $name;
}

// Each role needs different details, so this removes the ones the role does not use:
//   Approver      -> position (and a department only if they are an HOD)
//   Applicant     -> department and section
//   Coordinator   -> department and section
//   Administrator -> none of them
// Empty choices become null, which is saved as NULL in the database.
function clean_user_details($conn, $form)
{
    if ($form['role'] === 'Approver') {
        $form['section_id'] = '';
        if (get_position_name($conn, $form['position_id']) !== 'HOD') {
            $form['department_id'] = '';
        }
    } elseif ($form['role'] === 'Applicant' || $form['role'] === 'Coordinator') {
        $form['position_id'] = '';
    } else {
        $form['position_id'] = '';
        $form['department_id'] = '';
        $form['section_id'] = '';
    }

    foreach (['position_id', 'department_id', 'section_id'] as $field) {
        if ($form[$field] === '') {
            $form[$field] = null;
        }
    }

    return $form;
}

// Checks the register / edit user form and returns a list of error messages.
// $userId is the user being edited (0 when registering a new user).
// $isActive is false when editing a deactivated user.
function check_user_form($conn, $form, $userId, $isActive)
{
    $errors = [];

    if ($form['full_name'] === '') {
        $errors[] = 'Enter the full name.';
    }

    if ($form['designation'] === '') {
        $errors[] = 'Enter the designation (job title), for example Lecturer.';
    }

    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    } else {
        // The email must not belong to any other user.
        $stmt = $conn->prepare('SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?');
        $stmt->execute([$form['email'], $userId]);
        if ($stmt->fetchColumn() > 0) {
            $errors[] = 'This email address is already registered.';
        }
    }

    $roles = ['Applicant', 'Approver', 'Coordinator', 'Administrator'];
    if (!in_array($form['role'], $roles)) {
        $errors[] = 'Choose a role.';
    }

    if ($form['role'] === 'Approver') {
        if ($form['position_id'] === null) {
            $errors[] = 'Choose a position for the approver.';
        } elseif (get_position_name($conn, $form['position_id']) === 'HOD' && $form['department_id'] === null) {
            $errors[] = 'Choose the department of the HOD.';
        }
    }

    if ($form['role'] === 'Applicant' || $form['role'] === 'Coordinator') {
        // The section must exist and belong to the chosen department.
        $stmt = $conn->prepare('SELECT COUNT(*) FROM sections WHERE id = ? AND department_id = ?');
        $stmt->execute([$form['section_id'], $form['department_id']]);
        if ($stmt->fetchColumn() == 0) {
            $errors[] = 'Choose a department and one of its sections.';
        }
    }

    // Only check that the job is free when everything else is correct.
    // A deactivated user does not hold a job, so they are checked when reactivated instead.
    if ($errors === [] && $isActive) {
        $jobError = job_taken_error($conn, $form, $userId);
        if ($jobError !== '') {
            $errors[] = $jobError;
        }
    }

    return $errors;
}

// Only one active person can be HOD of a department, Bursar, Director,
// or Coordinator of a section.
// Returns an error message if another active user already has the job, or an empty string.
function job_taken_error($conn, $form, $userId)
{
    if ($form['role'] === 'Approver') {
        $positionName = get_position_name($conn, $form['position_id']);

        if ($positionName === 'HOD') {
            $stmt = $conn->prepare(
                'SELECT COUNT(*) FROM users
                 WHERE is_active = 1 AND id <> ? AND position_id = ? AND department_id = ?'
            );
            $stmt->execute([$userId, $form['position_id'], $form['department_id']]);
            if ($stmt->fetchColumn() > 0) {
                return 'This department already has an active HOD.';
            }
        } else {
            $stmt = $conn->prepare('SELECT COUNT(*) FROM users WHERE is_active = 1 AND id <> ? AND position_id = ?');
            $stmt->execute([$userId, $form['position_id']]);
            if ($stmt->fetchColumn() > 0) {
                return "An active $positionName is already registered.";
            }
        }
    }

    if ($form['role'] === 'Coordinator') {
        $stmt = $conn->prepare(
            "SELECT COUNT(*) FROM users
             WHERE is_active = 1 AND id <> ? AND role = 'Coordinator' AND section_id = ?"
        );
        $stmt->execute([$userId, $form['section_id']]);
        if ($stmt->fetchColumn() > 0) {
            return 'This section already has an active Coordinator.';
        }
    }

    return '';
}
