<?php
// UPDATE: saves the changes to one of the user's own leave requests, from the "Edit request" panel on its details page.
// Only a Pending request, or one Returned for changes, can be changed. A returned one is sent to the approver again.
// The checks are the same as in save_leave.php: if you change a rule there, change it here too.
session_start();
require '../includes/db.php';
require '../includes/functions.php';
require '../includes/check_login.php';
require '../includes/request_functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /independenceProject/requests/my_requests.php');
    exit;
}

// =====================================================================
// 1. FIND THE REQUEST, but only if it belongs to this user (so nobody can change someone else's request)
// =====================================================================

$reference = $_POST['reference'] ?? '';

$stmt = $conn->prepare(
    'SELECT requests.id, requests.status, leave_details.document_path
     FROM requests
     JOIN leave_details ON leave_details.request_id = requests.id
     WHERE requests.reference_no = ? AND requests.applicant_id = ?'
);
$stmt->execute([$reference, $user['id']]);
$request = $stmt->fetch();

if (!$request || ($request['status'] !== 'Pending' && $request['status'] !== 'Returned')) {
    $_SESSION['message'] = ['type' => 'error', 'text' => 'This leave request can no longer be changed.'];
    header('Location: /independenceProject/requests/my_requests.php');
    exit;
}

// =====================================================================
// 2. READ WHAT WAS TYPED
// =====================================================================

// The leave type drop-down and the number of days (the same as in save_leave.php).
$leaveType = $_POST['leave_type'] ?? '';
$days = (float) ($_POST['days'] ?? 0);

$form = [
    'leave_type'     => $leaveType,
    'days'           => $days,
    'casual_days'    => $leaveType === 'casual' ? $days : 0,
    'vacation_days'  => $leaveType === 'vacation' ? $days : 0,
    'other_days'     => $leaveType === 'other' ? $days : 0,
    'start_date'     => $_POST['start_date'] ?? '',
    'end_date'       => $_POST['end_date'] ?? '',
    'resume_date'    => $_POST['resume_date'] ?? '',
    'reason'         => trim($_POST['reason'] ?? ''),
    'acting_officer' => $_POST['acting_officer'] ?? '',   // the acting officer box is commented out in the form, so this is always '' (saved as NULL)
];

// =====================================================================
// 3. CHECK IT (the same rules as a new request)
// =====================================================================

$errors = [];

// ---- The days ----
$totalDays = $form['casual_days'] + $form['vacation_days'] + $form['other_days'];

// ---- The leave type must be one of the three in the drop-down ----
if ($leaveType !== 'casual' && $leaveType !== 'vacation' && $leaveType !== 'other') {
    $errors[] = 'Choose a leave type.';
}

if ($totalDays <= 0) {
    $errors[] = 'Enter the number of days for at least one type of leave.';
}

// ---- The dates ----
if ($form['start_date'] === '' || $form['end_date'] === '' || $form['resume_date'] === '') {
    $errors[] = 'Choose the start date, end date and date of resuming duties.';
} elseif ($form['end_date'] < $form['start_date']) {
    $errors[] = 'The leave cannot end before it starts.';
} elseif ($form['resume_date'] <= $form['end_date'] || !is_real_date($form['resume_date'])) {
    $errors[] = 'The date of resuming must be after the end date of the leave.';
} elseif ($totalDays > covered_days($form['start_date'], $form['end_date'])) {
    $errors[] = 'The days applied for (' . $totalDays . ') are more than the dates cover (' . covered_days($form['start_date'], $form['end_date']) . ').';
} else {
    // The same person cannot be on leave twice on the same date.
    $sameDates = find_same_dates($conn, $user['id'], $form['start_date'], $form['end_date'], $request['id']);
    if ($sameDates) {
        $errors[] = 'You already have leave on some of these dates (' . $sameDates . ').';
    }
}

// ---- The reason ----
if ($form['reason'] === '') {
    $errors[] = 'Enter the reason for requesting leave.';
}

// ---- The declaration tick box ----
if (!isset($_POST['declaration'])) {
    $errors[] = 'Tick the box to confirm that the information is correct.';
}

// ---- The leave balance ----
// Leave uses the balance of the year it starts in: leave for January 2027 uses the 2027 balance, even if it is requested in 2026.
$leaveYear = $form['start_date'] === '' ? date('Y') : date('Y', strtotime($form['start_date']));
$remaining = leave_balance($conn, $user['id'], $leaveYear, $request['id'])['left'];

if ($form['casual_days'] > $remaining['casual']) {
    $errors[] = 'You have only ' . $remaining['casual'] . ' casual days left in ' . $leaveYear . '.';
}
if ($form['vacation_days'] > $remaining['vacation']) {
    $errors[] = 'You have only ' . $remaining['vacation'] . ' vacation days left in ' . $leaveYear . '.';
}
if ($form['other_days'] > $remaining['other']) {
    $errors[] = 'You have only ' . $remaining['other'] . ' other days left in ' . $leaveYear . '.';
}

// ---- A new supporting document (optional) ----
$file = $_FILES['document'] ?? null;
$hasFile = isset($_FILES['document']) && $file['error'] !== UPLOAD_ERR_NO_FILE;

if ($hasFile) {
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 5 * 1024 * 1024) {
        $errors[] = 'The document must be 5 MB or smaller.';
    } elseif (strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) !== 'pdf') {
        $errors[] = 'The document must be a PDF file.';
    }
}

// =====================================================================
// 4. SAVE THE CHANGES (only if there are no errors)
// =====================================================================

if (count($errors) === 0) {

    // Who approves it: the same rule as in save_leave.php.
    if ($user['position'] === 'HOD' || $user['position'] === 'Bursar') {
        $approverPosition = 'Director';
    } else {
        $approverPosition = 'HOD';
    }

    // A transaction saves several changes as one: if any of them fails, none of them is kept.
    // FOR UPDATE locks the request, so the approver cannot decide it while it is being saved.
    $conn->beginTransaction();
    $stmt = $conn->prepare('SELECT status FROM requests WHERE id = ? FOR UPDATE');
    $stmt->execute([$request['id']]);
    $statusNow = $stmt->fetchColumn();
    if ($statusNow !== 'Pending' && $statusNow !== 'Returned') {
        $conn->rollBack();
        $_SESSION['message'] = ['type' => 'error', 'text' => 'This leave request can no longer be changed.'];
        header('Location: /independenceProject/requests/my_requests.php');
        exit;
    }

    // A new document replaces the old one. If no file was chosen, the old one is kept.
    $documentPath = $request['document_path'];
    if ($hasFile) {
        if (!is_dir('../uploads/leave')) {
            mkdir('../uploads/leave');
        }
        $documentPath = 'uploads/leave/' . bin2hex(random_bytes(16)) . '.pdf';
        move_uploaded_file($file['tmp_name'], '../' . $documentPath);
    }

    // No acting officer chosen: save NULL (empty).
    $actingOfficer = $form['acting_officer'];
    if ($actingOfficer === '') {
        $actingOfficer = null;
    }

    $stmt = $conn->prepare(
        'UPDATE leave_details
         SET casual_days = ?, vacation_days = ?, other_days = ?, start_date = ?, end_date = ?,
             resume_date = ?, reason = ?, acting_officer_id = ?, document_path = ?
         WHERE request_id = ?'
    );
    $stmt->execute([
        $form['casual_days'],
        $form['vacation_days'],
        $form['other_days'],
        $form['start_date'],
        $form['end_date'],
        $form['resume_date'],
        $form['reason'],
        $actingOfficer,
        $documentPath,
        $request['id'],
    ]);

    // It was returned: make it Pending again and tell the approver.
    if ($statusNow === 'Returned') {
        $stmt = $conn->prepare(
            "UPDATE requests SET status = 'Pending', decision_reason = NULL,
                    current_position_id = (SELECT id FROM positions WHERE name = ?)
             WHERE id = ?"
        );
        $stmt->execute([$approverPosition, $request['id']]);
        notify_approver($conn, $approverPosition, $user['department_id'], $request['id'],
            $user['full_name'] . ' corrected and resent a leave request. It is waiting for your decision.');
    }

    log_action($conn, $user['id'], 'LEAVE_UPDATED', 'Updated ' . $reference, $request['id']);
    $conn->commit();
    $_SESSION['message'] = ['type' => 'success', 'text' => 'Your leave request ' . $reference . ' has been updated.'];
} else {
    // Something is wrong: send the typed values and the errors back, so the edit panel opens again.
    $_SESSION['leave_panel'] = ['values' => $form, 'errors' => $errors];
}

header('Location: /independenceProject/requests/view.php?ref=' . $reference);
exit;
