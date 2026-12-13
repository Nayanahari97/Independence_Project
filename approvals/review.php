<?php
// UI ONLY: an approver reviews one request and decides: Approve, Return for changes, or Reject.
// It shows sample data, and the decision buttons do not save anything yet.
session_start();
require '../includes/db.php';
require '../includes/functions.php';
require '../includes/check_login.php';
require '../includes/sample_requests.php';
require '../includes/sample_budgets.php';

// Only approvers review requests.
if ($user['role'] !== 'Approver') {
    http_response_code(403);
    exit('You do not have permission to view this page.');
}

$pageTitle = 'Review request';

$reference = $_GET['ref'] ?? '';
$request = find_sample_request($sampleRequests, $reference);

// The decision form is shown only if this request is waiting for this approver.
$canDecide = false;
foreach (sample_waiting_for($sampleRequests, $user) as $waitingRequest) {
    if ($waitingRequest['reference'] === $reference) {
        $canDecide = true;
    }
}

// The Bursar checks an item request against its category's budget for the year it was submitted.
// (Requests still with the HOD do not reach the Bursar, so the Bursar only checks requests the HOD approved.)
$budget = null;
if ($request !== null && $user['position'] === 'Bursar' && $request['type'] === 'Item') {
    $category = $request['details']['Category'];
    $year = substr($request['submitted'], -4);
    $allocated = sample_budgets()[$year][$category] ?? null;   // null: no budget set yet
    $use = budget_use($sampleRequests, $category, $year, $reference);

    $budget = [
        'category'  => $category,
        'year'      => $year,
        'allocated' => $allocated,
        'approved'  => $use['approved'],
        'reserved'  => $use['reserved'],
        'remaining' => ($allocated ?? 0) - $use['approved'] - $use['reserved'],
        'cost'      => rupees_to_number($request['details']['Total cost']),
    ];
    $budget['enough'] = $budget['cost'] <= $budget['remaining'];
}

require '../includes/header.php';
?>
<a class="back-link" href="/independenceProject/approvals/queue.php">&larr; Approvals</a>

<?php if ($request === null): ?>
    <h1>Request not found</h1>
    <p class="subtitle">There is no request with the reference "<?= $reference ?>".</p>
<?php else: ?>
    <div class="page-heading">
        <div>
            <h1><?= $request['reference'] ?></h1>
            <p class="subtitle"><?= $request['type'] ?> request · <?= $request['applicant'] ?> · <?= $request['department'] ?></p>
        </div>
        <span class="tag tag-large status-<?= strtolower($request['status']) ?>"><?= sample_status_text($request) ?></span>
    </div>

    <div class="detail-layout">
        <section class="card detail-card">
            <h2>Request details</h2>
            <dl class="detail-list">
                <dt>Applicant</dt><dd><?= $request['applicant'] ?></dd>
                <dt>Section</dt><dd><?= $request['section'] !== '' ? $request['section'] : '-' ?></dd>
                <dt>Submitted</dt><dd><?= $request['submitted'] ?></dd>
                <?php foreach ($request['details'] as $label => $value): ?>
                    <dt><?= $label ?></dt><dd><?= $value ?></dd>
                <?php endforeach; ?>
            </dl>

            <?php if ($budget !== null): ?>
                <!-- The Bursar's job is the budget check: the request's category budget for the year it was submitted. -->
                <?php if ($budget['allocated'] === null): ?>
                    <div class="budget-box">
                        <strong>Budget check: <?= $budget['category'] ?>, <?= $budget['year'] ?></strong>
                        <span>No budget has been set for this category for <?= $budget['year'] ?>.
                              <a href="/independenceProject/bursar/budgets.php?year=<?= $budget['year'] ?>">Set it on the Budgets page</a>.</span>
                    </div>
                <?php else: ?>
                    <div class="budget-box <?= $budget['enough'] ? 'budget-ok' : 'budget-over' ?>">
                        <strong>Budget check: <?= $budget['category'] ?>, <?= $budget['year'] ?></strong>
                        <div class="budget-figures">
                            <div><small>Allocated</small><?= format_rupees($budget['allocated']) ?></div>
                            <div><small>Approved</small><?= format_rupees($budget['approved']) ?></div>
                            <div><small>Reserved</small><?= format_rupees($budget['reserved']) ?></div>
                            <div><small>Remaining</small><strong><?= format_rupees($budget['remaining']) ?></strong></div>
                            <div><small>This request</small><strong><?= format_rupees($budget['cost']) ?></strong></div>
                        </div>
                        <?php if ($budget['enough']): ?>
                            <span>There are enough funds for this request. The prices come from the item price list.</span>
                        <?php else: ?>
                            <span>This request is more than the remaining budget, by <?= format_rupees($budget['cost'] - $budget['remaining']) ?>.
                                  Return it for changes or reject it, unless the budget is increased.</span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </section>

        <section class="card detail-card">
            <h2>Approval history</h2>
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

    <?php if ($canDecide): ?>
        <?php
        // The Bursar is not above the HOD: the HOD decides whether the items are needed,
        // and the Bursar only checks the money. So the Bursar confirms funds or returns the
        // request for insufficient funds, and cannot reject it.
        $isBudgetCheck = $user['position'] === 'Bursar' && $request['type'] === 'Item';

        if ($isBudgetCheck) {
            $decisionTitle = 'Budget check';
            $approveLabel = 'Confirm funds';
            $returnLabel = 'Return: insufficient funds';
            $commentHelp = '(required to return)';
            $commentExample = 'e.g. Only Rs 30,000 is left in this budget. Please reduce the items.';
        } elseif ($request['type'] === 'Leave') {
            // Leave uses the wording of UCSC's paper leave form: "Application approved / Not approved".
            $decisionTitle = 'Application approved / not approved';
            $approveLabel = 'Approve application';
            $returnLabel = 'Return for changes';
            $rejectLabel = 'Not approved';
            $commentHelp = '(required to return, or if not approved)';
            $commentExample = 'e.g. Please choose different dates.';
        } else {
            $decisionTitle = 'Your decision';
            $approveLabel = 'Approve';
            $returnLabel = 'Return for changes';
            $rejectLabel = 'Reject';
            $commentHelp = '(required to return or reject)';
            $commentExample = 'e.g. Please explain why these items are needed.';
        }
        ?>
        <section class="card decision-card">
            <h2><?= $decisionTitle ?></h2>
            <?php if ($isBudgetCheck): ?>
                <p class="field-help">The HOD has already agreed that these items are needed. Check only whether this category's budget has enough money.</p>
            <?php endif; ?>
            <form data-ui-only>
                <label for="comment">Comment <span class="optional"><?= $commentHelp ?></span></label>
                <textarea id="comment" name="comment" rows="3" maxlength="300" placeholder="<?= $commentExample ?>"></textarea>

                <div class="form-actions">
                    <button type="submit" class="button button-success"><?= $approveLabel ?></button>
                    <button type="submit" class="button button-warning" data-needs-comment><?= $returnLabel ?></button>
                    <?php if (!$isBudgetCheck): ?>
                        <button type="submit" class="button button-danger" data-needs-comment><?= $rejectLabel ?></button>
                    <?php endif; ?>
                </div>
            </form>
        </section>
    <?php else: ?>
        <p class="field-help">This request is not waiting for your decision.</p>
    <?php endif; ?>
<?php endif; ?>

<script src="/independenceProject/assets/js/forms.js"></script>
<?php require '../includes/footer.php'; ?>
