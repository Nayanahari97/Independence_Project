<?php
// The Coordinator's view of leave decisions for staff in their own section,
// so tasks can be planned around absences. The Coordinator only views; they do not approve.
session_start();
require '../includes/db.php';
require '../includes/functions.php';
require '../includes/check_login.php';
require '../includes/request_functions.php';

// Only Coordinators see a section's leave.
if ($user['role'] !== 'Coordinator') {
    http_response_code(403);
    exit('You do not have permission to view this page.');
}

$pageTitle = 'Section leave';

$today = date('Y-m-d');   // for example 2026-11-11

// The leave decisions for staff in this Coordinator's own section.
$leave = get_requests(
    $conn,
    "request_types.code = 'LV' AND requests.status IN ('Approved', 'Rejected')
     AND users.section_id = (SELECT section_id FROM users WHERE id = ?)",
    [$user['id']]
);


// Sort the approved leave into: on leave today, coming up, and already finished.
$onLeaveToday = [];
$upcoming = [];
$past = [];
foreach ($leave as $request) {
    if ($request['status'] !== 'Approved') {
        continue;   // rejected leave is only shown in the decisions table
    }
    if ($request['start'] <= $today && $request['end'] >= $today) {
        $onLeaveToday[] = $request;
    } elseif ($request['start'] > $today) {
        $upcoming[] = $request;
    } else {
        $past[] = $request;
    }
}

require '../includes/header.php';
?>
<h1>Section leave</h1>

<section class="cards">
    <div class="stat stat-red"><span>On leave today</span><strong><?= count($onLeaveToday) ?></strong></div>
    <div class="stat stat-blue"><span>Upcoming approved leave</span><strong><?= count($upcoming) ?></strong></div>
    <div class="stat stat-green"><span>All decisions</span><strong><?= count($leave) ?></strong></div>
</section>

<section class="section-block">
    <h2 class="section-title">On leave today and coming up</h2>
    <div class="card table-wrap">
        <table>
            <thead>
                <tr><th>Staff member</th><th>Leave type</th><th>From</th><th>To</th><th>Days</th><th></th></tr>
            </thead>
            <tbody>
                <?php if (count($onLeaveToday) + count($upcoming) === 0): ?>
                    <tr><td colspan="6" class="empty">No one in your section is on leave today or has upcoming leave.</td></tr>
                <?php endif; ?>

                <!-- array_merge puts the two lists together: today's first, then upcoming. -->
                <?php foreach (array_merge($onLeaveToday, $upcoming) as $request): ?>
                    <tr>
                        <td><?= e($request['applicant']) ?></td>
                        <td><?= $request['leave_type'] ?></td>
                        <td class="nowrap"><?= date('d M Y', strtotime($request['start'])) ?></td>
                        <td class="nowrap"><?= date('d M Y', strtotime($request['end'])) ?></td>
                        <td><?= $request['days'] ?></td>
                        <td>
                            <?php if (in_array($request, $onLeaveToday)): ?>
                                <span class="tag status-rejected">On leave today</span>
                            <?php else: ?>
                                <span class="tag status-pending">Upcoming</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="section-block">
    <h2 class="section-title">All leave decisions</h2>
    <div class="card table-wrap">
        <table>
            <thead>
                <tr><th>Reference</th><th>Staff member</th><th>Leave</th><th>HOD decision</th><th>Decided</th></tr>
            </thead>
            <tbody>
                <?php if (count($leave) === 0): ?>
                    <tr><td colspan="5" class="empty">No leave decisions for your section yet.</td></tr>
                <?php endif; ?>

                <?php foreach ($leave as $request): ?>
                    <tr>
                        <td><?= e($request['reference']) ?></td>
                        <td><?= e($request['applicant']) ?></td>
                        <td><?= e($request['summary']) ?></td>
                        <td><span class="tag status-<?= strtolower($request['status']) ?>"><?= $request['status'] ?></span></td>
                        <td><?= $request['decided'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require '../includes/footer.php'; ?>
