<?php
// CREATE: saves a new leave request from the "New leave request" panel.
session_start();
require '../includes/db.php';
require '../includes/functions.php';
require '../includes/check_login.php';
require '../includes/request_functions.php';

//if the form was not filled and submitted, if you try to access this page through url, redirect to my_requests page in the UI
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /independenceProject/requests/my_requests.php');
    exit;
}

// The Director and the Administrator do not apply for leave in this system.
// The menu hides the page from them, but the check is needed here too, because a form can be sent without opening the page.
if (!can_apply_leave($user)) {
    header('Location: /independenceProject/dashboard.php');
    exit;
}

// =====================================================================
// 1. READ WHAT WAS TYPED
// =====================================================================

// The leave type drop-down (casual, vacation or other) and the number of days.
// The days are saved in the column of the chosen type; the other two types get 0.
$leaveType = $_POST['leave_type'] ?? '';
$days = (float) ($_POST['days'] ?? 0);   // float turns the typed text into a number, so half days like 0.5 work

$form = [
    'leave_type'     => $leaveType,   //left side name is our choice. right side name is the form field name in the leave form ui.
    'days'           => $days,
    'casual_days'    => $leaveType === 'casual' ? $days : 0,
    'vacation_days'  => $leaveType === 'vacation' ? $days : 0,
    'other_days'     => $leaveType === 'other' ? $days : 0,
    'start_date'     => $_POST['start_date'] ?? '',   // '' if the field doesnt sent value then use empty string as default value
    'end_date'       => $_POST['end_date'] ?? '',
    'resume_date'    => $_POST['resume_date'] ?? '',
    'reason'         => trim($_POST['reason'] ?? ''),   //trim remove extra spaces
    'acting_officer' => $_POST['acting_officer'] ?? '',   // the acting officer box is commented out in the form, so this is always '' (saved as NULL)
];

// =====================================================================
// 2. CHECK IT (the browser checks too, but that can be bypassed, so PHP checks again)
// =====================================================================

$errors = []; // a list to collect any problem we find in the form submission. it will be used to display error messages to the user

// ---- The days ----
$totalDays = $form['casual_days'] + $form['vacation_days'] + $form['other_days'];

// ---- The leave type must be one of the three in the drop-down ----
if ($leaveType !== 'casual' && $leaveType !== 'vacation' && $leaveType !== 'other') {
    $errors[] = 'Choose a leave type.';
}

if ($totalDays <= 0) {
    $errors[] = 'Enter the number of days for at least one type of leave.';
}

// ---- The dates: filled in, and in the right order ----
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
    $sameDates = find_same_dates($conn, $user['id'], $form['start_date'], $form['end_date']);
    if ($sameDates) {
        $errors[] = 'You already have leave on some of these dates (' . $sameDates . ').';
    }
}

// ---- The reason ----
if ($form['reason'] === '') {
    $errors[] = 'Enter the reason for requesting leave.';
}

// ---- The declaration tick box must be ticked ----
// An unticked box sends nothing, so we check whether it was sent at all.
if (!isset($_POST['declaration'])) {
    $errors[] = 'Tick the box to confirm that the information is correct.';
}

// ---- The leave balance ----
// Leave uses the balance of the year it starts in: leave for January 2027 uses the 2027 balance, even if it is requested in 2026.
$leaveYear = $form['start_date'] === '' ? date('Y') : date('Y', strtotime($form['start_date']));
$remaining = leave_balance($conn, $user['id'], $leaveYear)['left'];

if ($form['casual_days'] > $remaining['casual']) {
    $errors[] = 'You have only ' . $remaining['casual'] . ' casual days left in ' . $leaveYear . '.';
}
if ($form['vacation_days'] > $remaining['vacation']) {
    $errors[] = 'You have only ' . $remaining['vacation'] . ' vacation days left in ' . $leaveYear . '.';
}
if ($form['other_days'] > $remaining['other']) {
    $errors[] = 'You have only ' . $remaining['other'] . ' other days left in ' . $leaveYear . '.';
}

// ---- The supporting document (optional): a PDF of 5 MB or less ----
// An uploaded file arrives in $_FILES, not in $_POST.
// error 4 (UPLOAD_ERR_NO_FILE) means no file was chosen, which is allowed.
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
// 3. SAVE IT (only if there are no errors)
// =====================================================================

if (count($errors) === 0) {

    // ---- The reference number, for example LV-2026-0001, LV-2026-0002 ... ----
    // Find this year's highest reference (for example LV-2026-0013), take its last 4 digits and add 1.
    // str_pad adds zeros in front: 14 becomes 0014.
    $prefix = 'LV-' . date('Y') . '-';
    $stmt = $conn->prepare('SELECT MAX(reference_no) FROM requests WHERE reference_no LIKE ?');
    $stmt->execute([$prefix . '%']);
    $lastNumber = (int) substr((string) $stmt->fetchColumn(), -4);   // no reference yet this year gives 0
    $reference = $prefix . str_pad($lastNumber + 1, 4, '0', STR_PAD_LEFT);

    // ---- Who approves it ----
    //   Staff and Coordinators -> their department's HOD
    //   HOD and Bursar         -> Director
    if ($user['position'] === 'HOD' || $user['position'] === 'Bursar') {
        $approverPosition = 'Director';
    } else {
        $approverPosition = 'HOD';
    }
    $stmt = $conn->prepare('SELECT id FROM positions WHERE name = ?');
    $stmt->execute([$approverPosition]);
    $approverPositionId = $stmt->fetchColumn();

    // ---- Save the document in uploads/leave/ under a random name, so it cannot be guessed ----
    $documentPath = null;
    if ($hasFile) {
        if (!is_dir('../uploads/leave')) {
            mkdir('../uploads/leave');
        }
        $documentPath = 'uploads/leave/' . bin2hex(random_bytes(16)) . '.pdf';
        move_uploaded_file($file['tmp_name'], '../' . $documentPath);
    }

    // ---- No acting officer chosen: save NULL (empty) ----
    $actingOfficer = $form['acting_officer'];
    if ($actingOfficer === '') {
        $actingOfficer = null;
    }

    // 1. The request itself: who applied and which approver it is waiting for. A new request is Pending.
    $stmt = $conn->prepare(
        "INSERT INTO requests (reference_no, request_type_id, applicant_id, current_position_id, status)
         VALUES (?, (SELECT id FROM request_types WHERE code = 'LV'), ?, ?, 'Pending')"
    );
    $stmt->execute([$reference, $user['id'], $approverPositionId]);

    // The id the database gave the new request, to link the leave details to it.
    $requestId = $conn->lastInsertId();

    // 2. The leave details: the days, dates, reason, acting officer and document.
    $stmt = $conn->prepare(
        'INSERT INTO leave_details (request_id, casual_days, vacation_days, other_days, start_date, end_date,
                                    resume_date, reason, acting_officer_id, document_path)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $requestId,
        $form['casual_days'],
        $form['vacation_days'],
        $form['other_days'],
        $form['start_date'],
        $form['end_date'],
        $form['resume_date'],
        $form['reason'],
        $actingOfficer,
        $documentPath,
    ]);

    // 3. Tell the approver that a request is waiting for them.
    notify_approver($conn, $approverPosition, $user['department_id'], $requestId,
        $user['full_name'] . ' applied for ' . $leaveType . ' leave (' . $days . ' days). It is waiting for your decision.');

    log_action($conn, $user['id'], 'LEAVE_SUBMITTED', 'Submitted ' . $reference, $requestId);

    $_SESSION['message'] = ['type' => 'success', 'text' => 'Your leave request ' . $reference . ' has been submitted.'];
} else {
    // Something is wrong: send the typed values and the errors back, so the leave panel opens again.
    $_SESSION['leave_panel'] = ['values' => $form, 'errors' => $errors];
}

header('Location: /independenceProject/requests/my_requests.php');
exit;
