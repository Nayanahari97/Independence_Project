<?php
// UPDATE: saves the changes to one of the user's own leave requests, from the "Edit request" panel on its details page.
// Only a Pending request can be changed.
// The checks are the same as in save_leave.php: if you change a rule there, change it here too.
session_start();
require '../includes/db.php';
require '../includes/functions.php';
require '../includes/check_login.php';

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

if (!$request || $request['status'] !== 'Pending') {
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
} elseif ($form['resume_date'] <= $form['end_date']) {
    $errors[] = 'The date of resuming must be after the end date of the leave.';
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
// The same as in save_leave.php, but "requests.id <> ?" leaves out this request,
// so its old days are not counted twice.
$stmt = $conn->prepare(
    "SELECT leave_details.casual_days, leave_details.vacation_days, leave_details.other_days
     FROM requests
     JOIN leave_details ON leave_details.request_id = requests.id
     WHERE requests.applicant_id = ?
       AND requests.status IN ('Pending', 'Approved')
       AND YEAR(leave_details.start_date) = ?
       AND requests.id <> ?"
);
$stmt->execute([$user['id'], date('Y'), $request['id']]);
$oldRequests = $stmt->fetchAll();

$used = ['casual' => 0, 'vacation' => 0, 'other' => 0];
foreach ($oldRequests as $old) {
    $used['casual'] += $old['casual_days'];
    $used['vacation'] += $old['vacation_days'];
    $used['other'] += $old['other_days'];
}

$limits = leave_limits();
$remaining = [
    'casual'   => $limits['casual'] - $used['casual'],
    'vacation' => $limits['vacation'] - $used['vacation'],
    'other'    => $limits['other'] - $used['other'],
];

if ($form['casual_days'] > $remaining['casual']) {
    $errors[] = 'You have only ' . $remaining['casual'] . ' casual days left this year.';
}
if ($form['vacation_days'] > $remaining['vacation']) {
    $errors[] = 'You have only ' . $remaining['vacation'] . ' vacation days left this year.';
}
if ($form['other_days'] > $remaining['other']) {
    $errors[] = 'You have only ' . $remaining['other'] . ' other days left this year.';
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

    log_action($conn, $user['id'], 'LEAVE_UPDATED', 'Updated ' . $reference, $request['id']);
    $_SESSION['message'] = ['type' => 'success', 'text' => 'Your leave request ' . $reference . ' has been updated.'];
} else {
    // Something is wrong: send the typed values and the errors back, so the edit panel opens again.
    $_SESSION['leave_panel'] = ['values' => $form, 'errors' => $errors];
}

header('Location: /independenceProject/requests/view.php?ref=' . $reference);
exit;
