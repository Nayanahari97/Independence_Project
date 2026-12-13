<?php
// READ: the list of the logged-in staff member's own requests.
// Leave requests come from the database; item requests are still sample data.
session_start();
require '../includes/db.php';
require '../includes/functions.php';
require '../includes/check_login.php';
require '../includes/sample_requests.php';

// Only staff submit requests. The Administrator manages the system instead,
// and the Director (who only approves) does not apply for leave or items in this system.
if ($user['role'] === 'Administrator' || !can_apply_leave($user)) {
    http_response_code(403);
    exit('You do not have permission to view this page.');
}

$pageTitle = 'My requests';

// ---- The filters chosen at the top of the page (empty means "all") ----
$filterType = $_GET['type'] ?? '';
$filterStatus = $_GET['status'] ?? '';

// ---- This user's leave requests, from the database (newest first) ----
$stmt = $conn->prepare(
    'SELECT requests.reference_no, requests.status, requests.created_at, positions.name AS stage,
            leave_details.casual_days, leave_details.vacation_days, leave_details.other_days,
            leave_details.start_date, leave_details.end_date
     FROM requests
     JOIN leave_details ON leave_details.request_id = requests.id
     LEFT JOIN positions ON positions.id = requests.current_position_id
     WHERE requests.applicant_id = ?
     ORDER BY requests.id DESC'
);
$stmt->execute([$user['id']]);

$allRequests = [];
foreach ($stmt->fetchAll() as $row) {
    // The leave types that have days, for example "Casual and other".
    $types = [];
    if ($row['casual_days'] > 0) {
        $types[] = 'casual';
    }
    if ($row['vacation_days'] > 0) {
        $types[] = 'vacation';
    }
    if ($row['other_days'] > 0) {
        $types[] = 'other';
    }
    $totalDays = $row['casual_days'] + $row['vacation_days'] + $row['other_days'];

    // The same names as the sample requests, so the table can show both.
    $allRequests[] = [
        'reference' => $row['reference_no'],
        'type'      => 'Leave',
        'summary'   => ucfirst(implode(' and ', $types)) . ' leave, '
                       . date('d M', strtotime($row['start_date'])) . ' – ' . date('d M', strtotime($row['end_date']))
                       . ' (' . $totalDays . ' days)',
        'submitted' => date('d M Y', strtotime($row['created_at'])),
        'status'    => $row['status'],
        'stage'     => $row['stage'] ?? '',
    ];
}

// ---- Then the item requests: they are not saved in the database yet, so they come from the sample data ----
foreach (sample_my_requests($sampleRequests, $user) as $request) {
    if ($request['type'] === 'Item') {
        $allRequests[] = $request;
    }
}


// ---- Keep only the requests that match the filters ----
$requests = [];
foreach ($allRequests as $request) {
    if ($filterType !== '' && $request['type'] !== $filterType) {
        continue;
    }
    if ($filterStatus !== '' && $request['status'] !== $filterStatus) {
        continue;
    }
    $requests[] = $request;
}

$statuses = ['Pending', 'Approved', 'Rejected', 'Returned', 'Cancelled'];

require '../includes/header.php';
?>
<div class="page-heading">
    <div>
        <h1>My requests</h1>
    </div>
    <div class="button-row">
        <button type="button" class="button" data-open-panel="leave-panel" data-title="New leave request">+ New leave request</button>
        <?php if (can_request_items($user)): ?>
            <button type="button" class="button button-outline" data-open-panel="item-panel" data-title="New item request">+ New item request</button>
        <?php endif; ?>
    </div>
</div>

<form method="get" class="filter-bar card">
    <div>
        <label for="type">Type</label>
        <select id="type" name="type">
            <option value="">All types</option>
            <option value="Leave" <?= $filterType === 'Leave' ? 'selected' : '' ?>>Leave</option>
            <option value="Item" <?= $filterType === 'Item' ? 'selected' : '' ?>>Item</option>
        </select>
    </div>
    <div>
        <label for="status">Status</label>
        <select id="status" name="status">
            <option value="">All statuses</option>
            <?php foreach ($statuses as $status): ?>
                <option value="<?= $status ?>" <?= $filterStatus === $status ? 'selected' : '' ?>><?= $status ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="filter-actions">
        <button type="submit" class="button">Filter</button>
        <a class="button button-outline" href="/independenceProject/requests/my_requests.php">Clear</a>
    </div>
</form>

<div class="card table-wrap">
    <table>
        <thead>
            <tr><th>Reference</th><th>Type</th><th>Details</th><th>Submitted</th><th>Status</th></tr>
        </thead>
        <tbody>
            <?php if (count($requests) === 0): ?>
                <tr><td colspan="5" class="empty">No requests found.</td></tr>
            <?php endif; ?>

            <?php foreach ($requests as $request): ?>
                <tr>
                    <td><a class="ref-link" href="/independenceProject/requests/view.php?ref=<?= $request['reference'] ?>"><?= $request['reference'] ?></a></td>
                    <td><?= $request['type'] ?></td>
                    <td><?= $request['summary'] ?></td>
                    <td class="nowrap"><?= $request['submitted'] ?></td>
                    <td><span class="tag status-<?= strtolower($request['status']) ?>"><?= sample_status_text($request) ?></span></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- The slide-in leave and item request forms, opened by the two buttons at the top. -->
<?php require '../includes/request_panels.php'; ?>
<?php require '../includes/footer.php'; ?>
