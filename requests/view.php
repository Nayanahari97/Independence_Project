<?php
// READ: the details of one of the staff member's own requests, its approval history,
// and the actions they can take (edit or cancel while it is pending or returned).
session_start();
require '../includes/db.php';
require '../includes/functions.php';
require '../includes/check_login.php';
require '../includes/request_functions.php';

// Only staff submit requests. The Administrator only sees the list on admin/requests.php.
if ($user['role'] === 'Administrator') {
    http_response_code(403);
    exit('You do not have permission to view this page.');
}

$pageTitle = 'Request details';

// Find the request in the address, but only if it belongs to this user.
$reference = $_GET['ref'] ?? '';
$request = get_request($conn, $reference);
if ($request !== null && $request['applicant_id'] != $user['id']) {
    $request = null;
}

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
    <p class="subtitle">You have no request with the reference "<?= e($reference) ?>".</p>
<?php else: ?>
    <div class="page-heading">
        <div>
            <h1><?= e($request['reference']) ?></h1>
            <p class="subtitle"><?= $request['type'] ?> request · submitted <?= $request['submitted'] ?></p>
        </div>
        <span class="tag tag-large status-<?= strtolower($request['status']) ?>"><?= status_text($request) ?></span>
    </div>

    <!-- Actions: a pending request can be edited or cancelled; a returned one can be corrected and sent again. -->
    <?php if ($request['status'] === 'Pending' || $request['status'] === 'Returned'): ?>
        <form class="action-bar card" method="post" action="/independenceProject/requests/cancel_request.php"
              data-confirm="Cancel request <?= e($request['reference']) ?>?">
            <input type="hidden" name="reference" value="<?= e($request['reference']) ?>">
            <?php if ($request['status'] === 'Returned'): ?>
                <span>This request was returned for changes. Correct it and send it again.</span>
                <button type="button" class="button" data-open-panel="<?= $editPanel ?>" data-title="Edit and resubmit <?= e($request['reference']) ?>">Edit and resubmit</button>
            <?php elseif (!can_edit_request($request)): ?>
                <span>Your HOD has approved this request, so it can no longer be changed. You can still cancel it.</span>
            <?php else: ?>
                <span>You can still change or cancel this request until it is decided.</span>
                <button type="button" class="button button-outline" data-open-panel="<?= $editPanel ?>" data-title="Edit <?= e($request['reference']) ?>">Edit request</button>
            <?php endif; ?>
            <button type="submit" class="button button-danger">Cancel request</button>
        </form>
    <?php endif; ?>

    <div class="detail-layout">
        <section class="card detail-card">
            <h2>Request details</h2>
            <dl class="detail-list">
                <dt>Reference</dt><dd><?= e($request['reference']) ?></dd>
                <dt>Submitted</dt><dd><?= $request['submitted'] ?></dd>
                <?php foreach ($request['details'] as $label => $value): ?>
                    <!-- The values are already made safe with e() in get_request(), because some contain a link or line breaks. -->
                    <dt><?= $label ?></dt><dd><?= $value ?></dd>
                <?php endforeach; ?>
            </dl>
        </section>

        <section class="card detail-card">
            <h2>Where is my request?</h2>
            <ol class="tracker">
                <?php foreach ($request['steps'] as [$stepName, $person, $when, $state]): ?>
                    <li class="tracker-step step-<?= $state ?>">
                        <strong><?= e($stepName) ?></strong>
                        <span><?= e($person) ?></span>
                        <small><?= e($when) ?></small>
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
