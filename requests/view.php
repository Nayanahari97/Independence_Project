<?php
// READ: the details of one of the staff member's own requests, its approval history,
// and the actions they can take (edit or cancel while it is pending).
// Leave requests come from the database; item requests are still sample data.
session_start();
require '../includes/db.php';
require '../includes/functions.php';
require '../includes/check_login.php';
require '../includes/sample_requests.php';

// Only staff submit requests. The Administrator only sees the list on admin/requests.php.
if ($user['role'] === 'Administrator') {
    http_response_code(403);
    exit('You do not have permission to view this page.');
}

$pageTitle = 'Request details';

// Find the request in the address, but only if it belongs to this user:
// first in the database (leave requests), then in the sample data (item requests).
$reference = $_GET['ref'] ?? '';
// ---- First, look for a leave request in the database ----
$stmt = $conn->prepare(
    'SELECT requests.id, requests.reference_no, requests.status, requests.decision_reason,
            requests.current_position_id, requests.created_at, requests.updated_at,
            leave_details.casual_days, leave_details.vacation_days, leave_details.other_days,
            leave_details.start_date, leave_details.end_date, leave_details.resume_date,
            leave_details.reason, leave_details.acting_officer_id, leave_details.document_path,
            positions.name AS stage, acting.full_name AS acting_name
     FROM requests
     JOIN leave_details ON leave_details.request_id = requests.id
     LEFT JOIN positions ON positions.id = requests.current_position_id
     LEFT JOIN users AS acting ON acting.id = leave_details.acting_officer_id
     WHERE requests.reference_no = ? AND requests.applicant_id = ?'
);
$stmt->execute([$reference, $user['id']]);
$row = $stmt->fetch();

$request = null;
if ($row) {
    // The leave applied for, for example "Casual: 2 days, Other: 0.5 days".
    $leaveTypes = [];
    if ($row['casual_days'] > 0) {
        $leaveTypes[] = 'Casual: ' . (float) $row['casual_days'] . ' day(s)';
    }
    if ($row['vacation_days'] > 0) {
        $leaveTypes[] = 'Vacation: ' . (float) $row['vacation_days'] . ' day(s)';
    }
    if ($row['other_days'] > 0) {
        $leaveTypes[] = 'Other: ' . (float) $row['other_days'] . ' day(s)';
    }

    // The supporting document opens through document.php, which checks who is asking.
    $document = 'None';
    if ($row['document_path']) {
        $document = '<a class="ref-link" href="/independenceProject/requests/document.php?ref=' . $row['reference_no'] . '" target="_blank">View PDF</a>';
    }

    // "Where is my request?": submitted, then waiting for the approver, or cancelled.
    // (Approved and rejected steps will be added when approvals are saved in the database.)
    $steps = [['Submitted', $user['full_name'], date('d M Y, H:i', strtotime($row['created_at'])), 'done']];

    if ($row['status'] === 'Pending') {
        // The person who holds the approver position (for an HOD: the HOD of the applicant's department).
        $stmt = $conn->prepare(
            "SELECT users.full_name FROM users
             JOIN positions ON positions.id = users.position_id
             WHERE users.position_id = ? AND users.is_active = 1
               AND (positions.name <> 'HOD' OR users.department_id = ?)"
        );
        $stmt->execute([$row['current_position_id'], $user['department_id'] ?? 0]);
        $approverName = $stmt->fetchColumn();
        if (!$approverName) {
            $approverName = 'Not assigned yet';   // no active person holds that position
        }

        $steps[] = [$row['stage'] . ' decision', $approverName, 'Waiting for decision', 'current'];
    } elseif ($row['status'] === 'Cancelled') {
        $steps[] = ['Cancelled by applicant', $user['full_name'], date('d M Y, H:i', strtotime($row['updated_at'])), 'rejected'];
    }

    // The same names as the sample requests, so the page below can show both.
    $request = [
        'id'           => $row['id'],
        'reference'    => $row['reference_no'],
        'type'         => 'Leave',
        'submitted'    => date('d M Y', strtotime($row['created_at'])),
        'status'       => $row['status'],
        'stage'        => $row['stage'] ?? '',
        'details'      => [
            'Leave applied for'   => implode(', ', $leaveTypes),
            'From'                => date('d M Y', strtotime($row['start_date'])),
            'To'                  => date('d M Y', strtotime($row['end_date'])),
            'Resuming duties'     => date('d M Y', strtotime($row['resume_date'])),
            'Reason'              => $row['reason'],
            // 'Acting officer'   => $row['acting_name'] ?? 'None',   // commented out: the acting officer is not in the leave form for now
            'Supporting document' => $document,
        ],
        // The values that fill the leave form when the request is edited.
        // (request_panels.php works out the leave type for the drop-down from these three.)
        'form'         => [
            'casual_days'    => (float) $row['casual_days'],
            'vacation_days'  => (float) $row['vacation_days'],
            'other_days'     => (float) $row['other_days'],
            'start_date'     => $row['start_date'],
            'end_date'       => $row['end_date'],
            'resume_date'    => $row['resume_date'],
            'reason'         => $row['reason'],
            'acting_officer' => $row['acting_officer_id'] ?? '',
        ],
        'has_document' => $row['document_path'] !== null,
        'steps'        => $steps,
    ];
}

// ---- If it is not there, look in the sample data (item requests) ----
if ($request === null) {
    $request = find_sample_request($sampleRequests, $reference);
    if ($request !== null && $request['applicant'] !== $user['full_name']) {
        $request = null;
    }
}

// Leave requests from the database really save their changes (they have an id); sample ones do not.
$fromDatabase = $request !== null && isset($request['id']);

// The Edit button opens the leave or item request panel, filled in with this request.
if ($request !== null && $request['type'] === 'Leave') {
    $editPanel = 'leave-panel';
} else {
    $editPanel = 'item-panel';
}

require '../includes/header.php';
?>
<a class="back-link" href="/independenceProject/requests/my_requests.php">&larr; My requests</a>

<?php if ($request === null): ?>
    <h1>Request not found</h1>
    <p class="subtitle">You have no request with the reference "<?= $reference ?>".</p>
<?php else: ?>
    <div class="page-heading">
        <div>
            <h1><?= $request['reference'] ?></h1>
            <p class="subtitle"><?= $request['type'] ?> request · submitted <?= $request['submitted'] ?></p>
        </div>
        <span class="tag tag-large status-<?= strtolower($request['status']) ?>"><?= sample_status_text($request) ?></span>
    </div>

    <!-- Actions: a pending request can be edited or cancelled; a returned one can be corrected and sent again. -->
    <?php if (($fromDatabase && $request['status'] === 'Pending')
              || (!$fromDatabase && $request['type'] === 'Item' && ($request['status'] === 'Pending' || $request['status'] === 'Returned'))): ?>
        <!-- A leave request from the database is cancelled by cancel_leave.php. A sample request only shows the buttons. -->
        <form class="action-bar card" data-confirm="Cancel request <?= $request['reference'] ?>?"
              <?= $fromDatabase ? 'method="post" action="/independenceProject/requests/cancel_leave.php"' : 'data-ui-only' ?>>
            <input type="hidden" name="reference" value="<?= $request['reference'] ?>">
            <?php if ($request['status'] === 'Returned'): ?>
                <span>This request was returned for changes. Correct it and send it again.</span>
                <button type="button" class="button" data-open-panel="<?= $editPanel ?>" data-title="Edit and resubmit <?= $request['reference'] ?>">Edit and resubmit</button>
            <?php else: ?>
                <span>You can still change or cancel this request until it is decided.</span>
                <button type="button" class="button button-outline" data-open-panel="<?= $editPanel ?>" data-title="Edit <?= $request['reference'] ?>">Edit request</button>
            <?php endif; ?>
            <button type="submit" class="button button-danger">Cancel request</button>
        </form>
    <?php endif; ?>

    <div class="detail-layout">
        <section class="card detail-card">
            <h2>Request details</h2>
            <dl class="detail-list">
                <dt>Reference</dt><dd><?= $request['reference'] ?></dd>
                <dt>Submitted</dt><dd><?= $request['submitted'] ?></dd>
                <?php foreach ($request['details'] as $label => $value): ?>
                    <dt><?= $label ?></dt><dd><?= $value ?></dd>
                <?php endforeach; ?>
            </dl>
        </section>

        <section class="card detail-card">
            <h2>Where is my request?</h2>
            <ol class="tracker">
                <?php foreach ($request['steps'] as [$stepName, $person, $when, $state]): ?>
                    <li class="tracker-step step-<?= $state ?>">
                        <strong><?= $stepName ?></strong>
                        <span><?= $person ?></span>
                        <small><?= $when ?></small>
                    </li>
                <?php endforeach; ?>
            </ol>
        </section>
    </div>
<?php endif; ?>

<?php if ($request !== null): ?>
    <?php
    // The slide-in forms, filled in with this request for editing.
    $editRequest = $request;
    require '../includes/request_panels.php';
    ?>
<?php else: ?>
    <script src="/independenceProject/assets/js/forms.js"></script>
<?php endif; ?>
<?php require '../includes/footer.php'; ?>
