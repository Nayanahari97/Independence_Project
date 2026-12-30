<?php
// The approver's queue (HOD, Bursar or Director):
// requests waiting for their decision, and the ones they have already decided.
session_start();
require '../includes/db.php';
require '../includes/functions.php';
require '../includes/check_login.php';
require '../includes/request_functions.php';
require '../includes/report_functions.php';   // for follow_request(), which finds how long a request has waited

// Only approvers have an approval queue.
if ($user['role'] !== 'Approver') {
    http_response_code(403);
    exit('You do not have permission to view this page.');
}

$pageTitle = 'Approvals';

$waiting = get_waiting_requests($conn, $user);

// How many whole days each request has waited for this approver (worked out in the same way as the Approval time report).
$history = get_request_history($conn);
foreach ($waiting as $index => $request) {
    $since = follow_request($request, $history[$request['id']] ?? [])['since'];
    $waiting[$index]['days'] = (int) floor(days_between($since, date('Y-m-d H:i:s')));
    $waiting[$index]['since'] = $since;
}

// The request that has waited longest comes first, so old requests are not forgotten.
// The approver can still open any request, for example an urgent one.
usort($waiting, fn($a, $b) => $a['since'] <=> $b['since']);

// A request that has waited more than this many days is shown in red.
$longWait = 3;

// The decisions this approver has made, newest first, each with its request's details.
$stmt = $conn->prepare('SELECT request_id, decision, created_at FROM decisions WHERE approver_id = ? ORDER BY id DESC');
$stmt->execute([$user['id']]);
$myDecisions = $stmt->fetchAll();

$requestsById = [];
foreach (get_requests($conn, 'requests.id IN (SELECT request_id FROM decisions WHERE approver_id = ?)', [$user['id']]) as $request) {
    $requestsById[$request['id']] = $request;
}

$decided = [];
foreach ($myDecisions as $row) {
    $request = $requestsById[$row['request_id']];
    $request['my_decision'] = $row['decision'];
    // The Bursar's approval of an item request is a budget check.
    if ($user['position'] === 'Bursar' && $row['decision'] === 'Approved') {
        $request['my_decision'] = 'Funds confirmed';
    }
    $request['decided_on'] = date('d M Y, H:i', strtotime($row['created_at']));
    $decided[] = $request;
}

require '../includes/header.php';
?>
<h1>Approvals</h1>

<section class="cards">
    <div class="stat stat-blue"><span>Waiting for my decision</span><strong><?= count($waiting) ?></strong></div>
    <div class="stat stat-green"><span>Decided by me</span><strong><?= count($decided) ?></strong></div>
</section>

<section class="section-block">
    <h2 class="section-title">Waiting for my decision</h2>
    <div class="card table-wrap">
        <table>
            <thead>
                <tr><th>Reference</th><th>Type</th><th>Applicant</th><th>Department</th><th>Details</th><th>Submitted</th><th>Waiting</th><th></th></tr>
            </thead>
            <tbody>
                <?php if (count($waiting) === 0): ?>
                    <tr><td colspan="8" class="empty">Nothing is waiting for your decision.</td></tr>
                <?php endif; ?>

                <?php foreach ($waiting as $request): ?>
                    <tr>
                        <td><a class="ref-link" href="/independenceProject/approvals/review.php?ref=<?= e($request['reference']) ?>"><?= e($request['reference']) ?></a></td>
                        <td><?= $request['type'] ?></td>
                        <td><?= e($request['applicant']) ?></td>
                        <td><?= e($request['department']) ?></td>
                        <td><?= e($request['summary']) ?></td>
                        <td class="nowrap"><?= $request['submitted'] ?></td>
                        <td>
                            <?php if ($request['days'] > $longWait): ?>
                                <span class="tag tag-late">Waiting <?= $request['days'] ?> days</span>
                            <?php else: ?>
                                <span class="nowrap"><?= $request['days'] === 0 ? 'Less than 1 day' : $request['days'] . ($request['days'] === 1 ? ' day' : ' days') ?></span>
                            <?php endif; ?>
                        </td>
                        <td><a class="button button-small" href="/independenceProject/approvals/review.php?ref=<?= e($request['reference']) ?>">Review</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="section-block">
    <h2 class="section-title">Decided by me</h2>
    <div class="card table-wrap">
        <table>
            <thead>
                <tr><th>Reference</th><th>Type</th><th>Applicant</th><th>My decision</th><th>When</th><th>Current status</th></tr>
            </thead>
            <tbody>
                <?php if (count($decided) === 0): ?>
                    <tr><td colspan="6" class="empty">You have not decided any requests yet.</td></tr>
                <?php endif; ?>

                <?php foreach ($decided as $request): ?>
                    <tr>
                        <td><a class="ref-link" href="/independenceProject/approvals/review.php?ref=<?= e($request['reference']) ?>"><?= e($request['reference']) ?></a></td>
                        <td><?= $request['type'] ?></td>
                        <td><?= e($request['applicant']) ?></td>
                        <td><?= $request['my_decision'] ?></td>
                        <td><?= $request['decided_on'] ?></td>
                        <td><span class="tag status-<?= strtolower($request['status']) ?>"><?= status_text($request) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require '../includes/footer.php'; ?>
