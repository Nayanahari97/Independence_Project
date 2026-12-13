<?php
// The dashboard, shown after login. It has two versions in one file:
//   - the Administrator sees a summary of the system (users, requests, warnings, recent activity);
//     the users themselves are managed on admin/users.php
//   - staff (Applicants, Approvers, Coordinators) see their own requests and quick links
session_start();
require 'includes/db.php';
require 'includes/functions.php';
require 'includes/check_login.php';

$pageTitle = 'Dashboard';

// =====================================================================
// PART 1: GET THE DATA
// =====================================================================

if ($user['role'] === 'Administrator') {

    // ---- Administrator: a summary of the whole system ----

    // Users.
    $userCount = $conn->query('SELECT COUNT(*) FROM users')->fetchColumn();
    $activeCount = $conn->query('SELECT COUNT(*) FROM users WHERE is_active = 1')->fetchColumn();
    $inactiveCount = $conn->query('SELECT COUNT(*) FROM users WHERE is_active = 0')->fetchColumn();
    $departmentCount = $conn->query('SELECT COUNT(*) FROM departments')->fetchColumn();
    $sectionCount = $conn->query('SELECT COUNT(*) FROM sections')->fetchColumn();

    // Active users of each role, for example ['Applicant' => 2, 'Approver' => 6, ...].
    $roleCounts = [];
    foreach ($conn->query('SELECT role, COUNT(*) AS total FROM users WHERE is_active = 1 GROUP BY role ORDER BY role') as $row) {
        $roleCounts[$row['role']] = $row['total'];
    }

    // Departments with no active HOD: their staff's leave has nobody to approve it.
    $noHod = $conn->query(
        "SELECT departments.name FROM departments
         WHERE departments.id NOT IN (
             SELECT users.department_id FROM users
             JOIN positions ON positions.id = users.position_id
             WHERE positions.name = 'HOD' AND users.is_active = 1
         )
         ORDER BY departments.name"
    )->fetchAll();

    // Leave requests of each status, from the database.
    $leaveCounts = [];
    $stmt = $conn->query(
        "SELECT requests.status, COUNT(*) AS total
         FROM requests
         JOIN leave_details ON leave_details.request_id = requests.id
         GROUP BY requests.status"
    );
    foreach ($stmt as $row) {
        $leaveCounts[$row['status']] = $row['total'];
    }

    // Item requests of each status: still sample data, until item requests are saved in the database.
    require 'includes/sample_requests.php';
    $itemCounts = [];
    foreach ($sampleRequests as $request) {
        if ($request['type'] === 'Item') {
            $itemCounts[$request['status']] = ($itemCounts[$request['status']] ?? 0) + 1;
        }
    }
    $statuses = ['Pending', 'Approved', 'Rejected', 'Returned', 'Cancelled'];

    // The latest actions from the audit log.
    $recentActions = $conn->query(
        'SELECT audit_log.created_at, users.full_name, audit_log.action, audit_log.details
         FROM audit_log
         JOIN users ON users.id = audit_log.user_id
         ORDER BY audit_log.id DESC
         LIMIT 8'
    )->fetchAll();

} else {

    // ---- Staff ----
    // Leave requests come from the database. Item requests, approvals and section leave
    // are still sample data until they are saved in the database.
    require 'includes/sample_requests.php';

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

    $myRequests = $allRequests;

    // Count this user's own requests for the cards.
    $pendingCount = 0;
    $approvedCount = 0;
    $rejectedCount = 0;
    $returnedCount = 0;
    foreach ($myRequests as $request) {
        if ($request['status'] === 'Pending') {
            $pendingCount++;
        } elseif ($request['status'] === 'Approved') {
            $approvedCount++;
        } elseif ($request['status'] === 'Rejected') {
            $rejectedCount++;
        } elseif ($request['status'] === 'Returned') {
            $returnedCount++;
        }
    }

    // This year's leave balance: the same query as the leave form.
    // Days used = this year's pending and approved leave, from the database.
    $limits = leave_limits();
    $stmt = $conn->prepare(
        "SELECT leave_details.casual_days, leave_details.vacation_days, leave_details.other_days
         FROM requests
         JOIN leave_details ON leave_details.request_id = requests.id
         WHERE requests.applicant_id = ?
           AND requests.status IN ('Pending', 'Approved')
           AND YEAR(leave_details.start_date) = ?"
    );
    $stmt->execute([$user['id'], date('Y')]);

    $used = ['casual' => 0, 'vacation' => 0, 'other' => 0];
    foreach ($stmt->fetchAll() as $old) {
        $used['casual'] += $old['casual_days'];
        $used['vacation'] += $old['vacation_days'];
        $used['other'] += $old['other_days'];
    }

    // Approvers: how many requests are waiting for their decision.
    if ($user['role'] === 'Approver') {
        $waitingCount = count(sample_waiting_for($sampleRequests, $user));
    }

    // Coordinators: how many of their section's staff are on leave today.
    if ($user['role'] === 'Coordinator') {
        $onLeaveToday = 0;
        foreach (sample_section_leave($sampleRequests, $user) as $request) {
            $today = date('Y-m-d');
            if ($request['status'] === 'Approved' && $request['start'] <= $today && $request['end'] >= $today) {
                $onLeaveToday++;
            }
        }
    }
}

// =====================================================================
// PART 2: SHOW THE PAGE
// =====================================================================

require 'includes/header.php';
?>
<h1>Welcome, <?= $user['full_name'] ?></h1>

<?php if ($user['role'] === 'Administrator'): ?>

    <!-- ================= ADMINISTRATOR: a summary of the system ================= -->
    <!-- The users themselves are managed on the Users page. -->

    <?php if (count($noHod) > 0): ?>
        <!-- A warning the Administrator should act on. -->
        <a class="notice-card" href="/independenceProject/admin/users.php">
            <strong><?= count($noHod) ?></strong>
            <span>department(s) with no active HOD: <?= implode(', ', array_column($noHod, 'name')) ?>. Their staff's leave cannot be approved.</span>
            <span class="notice-link">Open users &rarr;</span>
        </a>
    <?php endif; ?>

    <section class="cards">
        <a class="stat stat-blue stat-link" href="/independenceProject/admin/users.php"><span>Registered users</span><strong><?= $userCount ?></strong></a>
        <a class="stat stat-green stat-link" href="/independenceProject/admin/users.php"><span>Active users</span><strong><?= $activeCount ?></strong></a>
        <a class="stat stat-red stat-link" href="/independenceProject/admin/users.php"><span>Inactive users</span><strong><?= $inactiveCount ?></strong></a>
        <a class="stat stat-green stat-link" href="/independenceProject/admin/departments.php"><span>Departments / sections</span><strong><?= $departmentCount ?> / <?= $sectionCount ?></strong></a>
    </section>

    <div class="summary-grid">
        <section class="section-block">
            <h2 class="section-title">Requests</h2>
            <div class="card table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Type</th>
                            <?php foreach ($statuses as $status): ?>
                                <th class="amount"><?= $status ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Leave</td>
                            <?php foreach ($statuses as $status): ?>
                                <td class="amount"><?= $leaveCounts[$status] ?? 0 ?></td>
                            <?php endforeach; ?>
                        </tr>
                        <tr>
                            <td>Item <small class="cell-note">sample data</small></td>
                            <?php foreach ($statuses as $status): ?>
                                <td class="amount"><?= $itemCounts[$status] ?? 0 ?></td>
                            <?php endforeach; ?>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p><a class="ref-link" href="/independenceProject/admin/requests.php">View all requests &rarr;</a></p>
        </section>

        <section class="section-block">
            <h2 class="section-title">Active users</h2>
            <div class="card table-wrap">
                <table class="compact-table">
                    <tbody>
                        <?php foreach ($roleCounts as $role => $total): ?>
                            <tr><td><?= $role ?></td><td class="amount"><strong><?= $total ?></strong></td></tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p><a class="ref-link" href="/independenceProject/admin/users.php">Manage users &rarr;</a></p>
        </section>
    </div>

    <section class="section-block">
        <h2 class="section-title">Recent activity</h2>
        <div class="card table-wrap">
            <table>
                <thead>
                    <tr><th>Time</th><th>User</th><th>Action</th><th>Details</th></tr>
                </thead>
                <tbody>
                    <?php if (count($recentActions) === 0): ?>
                        <tr><td colspan="4" class="empty">No activity yet.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($recentActions as $entry): ?>
                        <tr>
                            <td class="nowrap"><?= date('d M Y, H:i', strtotime($entry['created_at'])) ?></td>
                            <td><?= $entry['full_name'] ?></td>
                            <!-- LEAVE_SUBMITTED is shown as "Leave submitted" -->
                            <td><span class="tag"><?= ucfirst(strtolower(str_replace('_', ' ', $entry['action']))) ?></span></td>
                            <td><?= $entry['details'] ?? '-' ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p><a class="ref-link" href="/independenceProject/admin/audit_log.php">View the full audit log &rarr;</a></p>
    </section>

<?php else: ?>

    <!-- ================= STAFF ================= -->

    <!-- Approvers and Coordinators see a reminder of their extra job first. -->
    <?php if ($user['role'] === 'Approver'): ?>
        <a class="notice-card" href="/independenceProject/approvals/queue.php">
            <strong><?= $waitingCount ?></strong>
            <span>request(s) waiting for your decision as <?= $user['position'] ?></span>
            <span class="notice-link">Open approvals &rarr;</span>
        </a>
    <?php endif; ?>

    <?php if ($user['role'] === 'Coordinator'): ?>
        <a class="notice-card" href="/independenceProject/coordinator/section_leave.php">
            <strong><?= $onLeaveToday ?></strong>
            <span>staff member(s) of the <?= $user['section'] ?> on leave today</span>
            <span class="notice-link">Open section leave &rarr;</span>
        </a>
    <?php endif; ?>

    <!-- Requests sent back to this user: they need to correct and resend them. -->
    <?php if ($returnedCount > 0): ?>
        <a class="notice-card" href="/independenceProject/requests/my_requests.php?status=Returned">
            <strong><?= $returnedCount ?></strong>
            <span>request(s) returned to you for changes. Correct them and send them again.</span>
            <span class="notice-link">Open &rarr;</span>
        </a>
    <?php endif; ?>

    <!-- The Director does not apply for leave or items, so they only see their approvals notice and notifications. -->
    <?php if (can_apply_leave($user)): ?>

    <!-- ---- Summary: my requests ---- -->
    <section class="cards">
        <div class="stat stat-blue"><span>My pending requests</span><strong><?= $pendingCount ?></strong></div>
        <div class="stat stat-green"><span>Approved</span><strong><?= $approvedCount ?></strong></div>
        <div class="stat stat-red"><span>Rejected</span><strong><?= $rejectedCount ?></strong></div>
        <div class="stat stat-blue"><span>Returned to me</span><strong><?= $returnedCount ?></strong></div>
    </section>

    <div class="summary-grid summary-grid-even">
        <!-- ---- Summary: my leave balance this year ---- -->
        <section class="section-block">
            <h2 class="section-title">My <?= date('Y') ?> leave balance</h2>
            <div class="card table-wrap">
                <table>
                    <thead>
                        <tr><th>Leave type</th><th class="amount">Allowed</th><th class="amount">Used</th><th class="amount">Left</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach (['casual' => 'Casual', 'vacation' => 'Vacation', 'other' => 'Other'] as $key => $label): ?>
                            <tr>
                                <td><?= $label ?></td>
                                <td class="amount"><?= $limits[$key] ?></td>
                                <td class="amount"><?= $used[$key] ?></td>
                                <td class="amount"><strong><?= $limits[$key] - $used[$key] ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="field-help">Pending leave is counted as used until it is decided.</p>
        </section>

        <!-- ---- Summary: my latest notifications ($myNotifications comes from header.php) ---- -->
        <section class="section-block">
            <h2 class="section-title">Latest notifications</h2>
            <div class="card notification-list">
                <?php if (count($myNotifications) === 0): ?>
                    <p class="empty">You have no notifications.</p>
                <?php endif; ?>
                <!-- array_slice(..., 0, 3) shows only the three newest. -->
                <?php foreach (array_slice($myNotifications, 0, 3) as $notification): ?>
                    <a class="notification-item <?= $notification['unread'] ? 'unread' : '' ?>" href="<?= $notification['link'] ?>">
                        <span class="notification-dot dot-<?= $notification['kind'] ?>"></span>
                        <span>
                            <strong><?= $notification['reference'] ?></strong> <?= $notification['message'] ?>
                            <small><?= $notification['when'] ?></small>
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
            <p><a class="ref-link" href="/independenceProject/notifications.php">View all notifications &rarr;</a></p>
        </section>
    </div>

    <!-- ---- My recent requests (new requests are made on the My requests page) ---- -->
    <section class="section-block">
        <h2 class="section-title">My recent requests</h2>

        <div class="card table-wrap table-spaced">
            <table>
                <thead>
                    <tr><th>Reference</th><th>Type</th><th>Details</th><th>Submitted</th><th>Status</th></tr>
                </thead>
                <tbody>
                    <?php if (count($myRequests) === 0): ?>
                        <tr><td colspan="5" class="empty">You have not submitted any requests yet.</td></tr>
                    <?php endif; ?>

                    <!-- array_slice(..., 0, 5) shows only the five newest requests. -->
                    <?php foreach (array_slice($myRequests, 0, 5) as $request): ?>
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
        <p><a class="ref-link" href="/independenceProject/requests/my_requests.php">View all requests &rarr;</a></p>
    </section>

    <?php else: ?>

    <!-- ---- The Director: latest notifications only ---- -->
    <section class="section-block">
        <h2 class="section-title">Latest notifications</h2>
        <div class="card notification-list">
            <?php if (count($myNotifications) === 0): ?>
                <p class="empty">You have no notifications.</p>
            <?php endif; ?>
            <?php foreach (array_slice($myNotifications, 0, 5) as $notification): ?>
                <a class="notification-item <?= $notification['unread'] ? 'unread' : '' ?>" href="<?= $notification['link'] ?>">
                    <span class="notification-dot dot-<?= $notification['kind'] ?>"></span>
                    <span>
                        <strong><?= $notification['reference'] ?></strong> <?= $notification['message'] ?>
                        <small><?= $notification['when'] ?></small>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
        <p><a class="ref-link" href="/independenceProject/notifications.php">View all notifications &rarr;</a></p>
    </section>

    <?php endif; ?>


<?php endif; ?>

<?php require 'includes/footer.php'; ?>
