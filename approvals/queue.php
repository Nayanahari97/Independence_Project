<?php
// UI ONLY: the approver's queue (HOD, Bursar or Director):
// requests waiting for their decision, and the ones they have already decided.
// It shows sample data until requests are saved in the database.
session_start();
require '../includes/db.php';
require '../includes/functions.php';
require '../includes/check_login.php';
require '../includes/sample_requests.php';

// Only approvers have an approval queue.
if ($user['role'] !== 'Approver') {
    http_response_code(403);
    exit('You do not have permission to view this page.');
}

$pageTitle = 'Approvals';

$waiting = sample_waiting_for($sampleRequests, $user);
$decided = sample_decided_by($sampleRequests, $user);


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
                <tr><th>Reference</th><th>Type</th><th>Applicant</th><th>Department</th><th>Details</th><th>Submitted</th><th></th></tr>
            </thead>
            <tbody>
                <?php if (count($waiting) === 0): ?>
                    <tr><td colspan="7" class="empty">Nothing is waiting for your decision.</td></tr>
                <?php endif; ?>

                <?php foreach ($waiting as $request): ?>
                    <tr>
                        <td><a class="ref-link" href="/independenceProject/approvals/review.php?ref=<?= $request['reference'] ?>"><?= $request['reference'] ?></a></td>
                        <td><?= $request['type'] ?></td>
                        <td><?= $request['applicant'] ?></td>
                        <td><?= $request['department'] ?></td>
                        <td><?= $request['summary'] ?></td>
                        <td class="nowrap"><?= $request['submitted'] ?></td>
                        <td><a class="button button-small" href="/independenceProject/approvals/review.php?ref=<?= $request['reference'] ?>">Review</a></td>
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
                        <td><a class="ref-link" href="/independenceProject/approvals/review.php?ref=<?= $request['reference'] ?>"><?= $request['reference'] ?></a></td>
                        <td><?= $request['type'] ?></td>
                        <td><?= $request['applicant'] ?></td>
                        <td><?= $request['my_decision'] ?></td>
                        <td><?= $request['decided_on'] ?></td>
                        <td><span class="tag status-<?= strtolower($request['status']) ?>"><?= sample_status_text($request) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require '../includes/footer.php'; ?>
