<?php
// Saves an approver's decision on a request, from the buttons on approvals/review.php:
//   approve -> a leave request is finished; an item request goes to the next approver (HOD, Bursar, Director)
//   return  -> it goes back to the applicant, who can correct it and send it again
//   reject  -> it is finished
session_start();
require '../includes/db.php';
require '../includes/functions.php';
require '../includes/check_login.php';
require '../includes/request_functions.php';

if ($user['role'] !== 'Approver') {
    http_response_code(403);
    exit('You do not have permission to do this.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /independenceProject/approvals/queue.php');
    exit;
}

$reference = $_POST['reference'] ?? '';
$choice = $_POST['decision'] ?? '';
$comment = trim($_POST['comment'] ?? '');

// =====================================================================
// 1. FIND THE REQUEST, but only among the ones waiting for this approver
// =====================================================================

$request = null;
foreach (get_waiting_requests($conn, $user) as $waitingRequest) {
    if ($waitingRequest['reference'] === $reference) {
        $request = $waitingRequest;
    }
}

if ($request === null) {
    $_SESSION['message'] = ['type' => 'error', 'text' => 'This request is not waiting for your decision.'];
    header('Location: /independenceProject/approvals/queue.php');
    exit;
}

// =====================================================================
// 2. CHECK THE DECISION
// =====================================================================

$isBudgetCheck = $user['position'] === 'Bursar' && $request['type'] === 'Item';
$decisions = ['approve' => 'Approved', 'return' => 'Returned', 'reject' => 'Rejected'];
$error = '';

if (!isset($decisions[$choice])) {
    $error = 'Choose a decision.';
} elseif ($choice === 'reject' && $isBudgetCheck) {
    $error = 'The budget check can only confirm the funds or return the request.';
} elseif ($choice !== 'approve' && $comment === '') {
    $error = 'Please give a reason in the comment box.';
} elseif (mb_strlen($comment) > 300) {
    $error = 'The comment can have at most 300 characters.';
} elseif ($choice === 'approve' && $isBudgetCheck && !check_budget($conn, $request)['enough']) {
    $error = 'There is not enough money left in this budget to confirm the funds.';
}

if ($error !== '') {
    $_SESSION['message'] = ['type' => 'error', 'text' => $error];
    header('Location: /independenceProject/approvals/review.php?ref=' . $reference);
    exit;
}

// =====================================================================
// 3. WORK OUT WHAT HAPPENS NEXT
// =====================================================================

$decision = $decisions[$choice];
$newStatus = $decision;      // Approved, Returned or Rejected
$nextStage = null;           // the next approver, if there is one

// An approved item request goes to the approver after this one. The Director is the last.
if ($choice === 'approve' && $request['type'] === 'Item') {
    $route = item_route($conn);
    foreach ($route as $index => $stage) {
        if ($stage['name'] === $user['position'] && isset($route[$index + 1])) {
            $nextStage = $route[$index + 1];
            $newStatus = 'Pending';
        }
    }
}

// =====================================================================
// 4. SAVE IT (a transaction: all of it is saved, or none of it)
// =====================================================================

$conn->beginTransaction();

$stmt = $conn->prepare('SELECT id FROM positions WHERE name = ?');
$stmt->execute([$user['position']]);
$positionId = $stmt->fetchColumn();

// The WHERE checks again that it is still waiting for this position, in case it was
// cancelled, edited or decided in another window a moment ago.
$stmt = $conn->prepare(
    "UPDATE requests SET status = ?, current_position_id = ?, decision_reason = ?
     WHERE id = ? AND status = 'Pending' AND current_position_id = ?"
);
$stmt->execute([$newStatus, $nextStage['id'] ?? null, $comment === '' ? null : $comment, $request['id'], $positionId]);

if ($stmt->rowCount() === 0) {
    $conn->rollBack();
    $_SESSION['message'] = ['type' => 'error', 'text' => 'This request is not waiting for your decision any more.'];
    header('Location: /independenceProject/approvals/queue.php');
    exit;
}

$stmt = $conn->prepare('INSERT INTO decisions (request_id, approver_id, position_id, decision, comment) VALUES (?, ?, ?, ?, ?)');
$stmt->execute([$request['id'], $user['id'], $positionId, $decision, $comment === '' ? null : $comment]);

log_action($conn, $user['id'], 'REQUEST_' . strtoupper($decision), $user['position'] . ': ' . $reference, $request['id']);

// ---- Tell the applicant ----
$what = $request['type'] === 'Leave' ? 'leave request' : 'item request';
$by = $user['full_name'] . ' (' . $user['position'] . ')';
if ($nextStage !== null) {
    $nextText = $nextStage['name'] === 'Bursar' ? 'the Bursar for the budget check' : 'the ' . $nextStage['name'];
    $message = ($isBudgetCheck ? 'Your item request passed the budget check' : 'Your item request was approved by ' . $by) . ' and is now with ' . $nextText . '.';
    $kind = 'approved';
} elseif ($choice === 'approve') {
    $message = 'Your ' . $what . ' was approved by ' . $by . '.';
    $kind = 'approved';
} elseif ($choice === 'return') {
    $message = 'Your ' . $what . ' was returned by ' . $by . '. Open it to see the reason, correct it and send it again.';
    $kind = 'returned';
} else {
    $message = 'Your ' . $what . ' was not approved by ' . $by . '. Open it to see the reason.';
    $kind = 'rejected';
}
notify($conn, $request['applicant_id'], $request['id'], $kind, $message);

// ---- Tell the next approver ----
if ($nextStage !== null) {
    notify_approver($conn, $nextStage['name'], $request['department_id'], $request['id'],
        $request['applicant'] . "'s item request (" . format_rupees($request['total_cost']) . ') is waiting for your '
        . ($nextStage['name'] === 'Bursar' ? 'budget check.' : 'final approval.'));
}

// ---- Tell the HOD when the Bursar returns a request the HOD approved ----
if ($isBudgetCheck && $choice === 'return') {
    $hod = get_approver($conn, 'HOD', $request['department_id']);
    if ($hod) {
        notify($conn, $hod['id'], $request['id'], 'returned',
            'The Bursar returned ' . $request['applicant'] . "'s item request after the budget check: insufficient funds.");
    }
}

// ---- Tell the Coordinator of the applicant's section about approved leave, so work can be planned ----
if ($request['type'] === 'Leave' && $choice === 'approve') {
    $stmt = $conn->prepare(
        "SELECT coordinators.id FROM users AS coordinators
         JOIN users AS applicants ON applicants.section_id = coordinators.section_id
         WHERE applicants.id = ? AND coordinators.id <> applicants.id
           AND coordinators.role = 'Coordinator' AND coordinators.is_active = 1"
    );
    $stmt->execute([$request['applicant_id']]);
    $coordinatorId = $stmt->fetchColumn();
    if ($coordinatorId) {
        notify($conn, $coordinatorId, $request['id'], 'approved', $request['applicant'] . ' will be on leave: ' . $request['summary'] . '.');
    }
}

$conn->commit();

$done = ['approve' => $isBudgetCheck ? 'Funds confirmed for ' : 'You approved ', 'return' => 'You returned ', 'reject' => 'You rejected '];
$_SESSION['message'] = ['type' => 'success', 'text' => $done[$choice] . $reference . '.'];
header('Location: /independenceProject/approvals/queue.php');
exit;
