<?php
// The Administrator's list of all leave and item requests.
// The Administrator can look at the list, but does not take part in the approvals.
session_start();
require '../includes/db.php';
require '../includes/functions.php';
require '../includes/check_login.php';
require '../includes/request_functions.php';

// Only the Administrator may use this page.
if ($user['role'] !== 'Administrator') {
    http_response_code(403);
    exit('You do not have permission to view this page.');
}

$pageTitle = 'All requests';

// ---- The filters chosen at the top of the page (empty means "all") ----
$filterType = $_GET['type'] ?? '';
$filterStatus = $_GET['status'] ?? '';
$filterDepartment = $_GET['department'] ?? '';
$search = trim($_GET['search'] ?? '');

$allRequests = get_requests($conn, '1 = 1');   // 1 = 1 is always true, so this gets every request

// ---- Keep only the requests that match every chosen filter ----
$requests = [];
foreach ($allRequests as $request) {
    if ($filterType !== '' && $request['type'] !== $filterType) {
        continue;   // skip this request
    }
    if ($filterStatus !== '' && $request['status'] !== $filterStatus) {
        continue;
    }
    if ($filterDepartment !== '' && $request['department'] !== $filterDepartment) {
        continue;
    }
    // stripos() finds text without caring about capital letters.
    if ($search !== '' && stripos($request['reference'] . ' ' . $request['applicant'], $search) === false) {
        continue;
    }
    $requests[] = $request;
}

// ---- Numbers for the cards (from all requests, not only the filtered ones) ----
$totalCount = count($allRequests);
$pendingCount = 0;
$approvedCount = 0;
$rejectedCount = 0;
foreach ($allRequests as $request) {
    if ($request['status'] === 'Pending') {
        $pendingCount++;
    } elseif ($request['status'] === 'Approved') {
        $approvedCount++;
    } elseif ($request['status'] === 'Rejected') {
        $rejectedCount++;
    }
}

// Choices for the filter drop-down lists.
$departments = $conn->query('SELECT name FROM departments ORDER BY name')->fetchAll();
$statuses = ['Pending', 'Approved', 'Rejected', 'Returned', 'Cancelled'];

require '../includes/header.php';
?>
<h1>All requests</h1>

<section class="cards">
    <div class="stat stat-blue"><span>All requests</span><strong><?= $totalCount ?></strong></div>
    <div class="stat stat-blue"><span>Pending</span><strong><?= $pendingCount ?></strong></div>
    <div class="stat stat-green"><span>Approved</span><strong><?= $approvedCount ?></strong></div>
    <div class="stat stat-red"><span>Rejected</span><strong><?= $rejectedCount ?></strong></div>
</section>

<section class="section-block">
    <!-- Filters: choosing values and clicking Filter reloads the page with them in the address. -->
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
        <div>
            <label for="department">Department</label>
            <select id="department" name="department">
                <option value="">All departments</option>
                <?php foreach ($departments as $department): ?>
                    <option value="<?= e($department['name']) ?>" <?= $filterDepartment === $department['name'] ? 'selected' : '' ?>><?= e($department['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="search">Reference or name</label>
            <input type="search" id="search" name="search" value="<?= e($search) ?>" placeholder="e.g. LV-2026 or Kamal">
        </div>
        <div class="filter-actions">
            <button type="submit" class="button">Filter</button>
            <a class="button button-outline" href="/independenceProject/admin/requests.php">Clear</a>
        </div>
    </form>

    <div class="card table-wrap">
        <table>
            <thead>
                <tr><th>Reference</th><th>Type</th><th>Applicant</th><th>Department</th><th>Details</th><th>Submitted</th><th>Status</th></tr>
            </thead>
            <tbody>
                <?php if (count($requests) === 0): ?>
                    <tr><td colspan="7" class="empty">No requests match these filters.</td></tr>
                <?php endif; ?>

                <?php foreach ($requests as $request): ?>
                    <tr>
                        <td class="nowrap"><strong><?= e($request['reference']) ?></strong></td>
                        <td><?= $request['type'] ?></td>
                        <td><?= e($request['applicant']) ?></td>
                        <td><?= e($request['department']) ?></td>
                        <td><?= e($request['summary']) ?></td>
                        <td class="nowrap"><?= $request['submitted'] ?></td>
                        <td><span class="tag status-<?= strtolower($request['status']) ?>"><?= status_text($request) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require '../includes/footer.php'; ?>
