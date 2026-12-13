<?php
// UI ONLY: the Bursar's yearly item budgets, one for each item category.
// The Bursar adds a year's budget and edits it; the forms check what is typed but do not save yet.
// It shows sample budgets until budgets are saved in the database.
session_start();
require '../includes/db.php';
require '../includes/functions.php';
require '../includes/check_login.php';
require '../includes/sample_requests.php';
require '../includes/sample_budgets.php';

// Only the Bursar manages budgets.
if ($user['position'] !== 'Bursar') {
    http_response_code(403);
    exit('You do not have permission to view this page.');
}

$pageTitle = 'Budgets';

$budgets = sample_budgets();

// The year to show: ?year=2027 in the address, or this year.
$years = array_keys($budgets);
$year = $_GET['year'] ?? date('Y');
if (!in_array($year, $years)) {
    $year = date('Y');
}

// The item categories come from the database.
$categories = $conn->query('SELECT name FROM item_categories ORDER BY name')->fetchAll();

// One row for each category, with how much is used and left.
$rows = [];
$totals = ['allocated' => 0, 'approved' => 0, 'reserved' => 0, 'remaining' => 0];

foreach ($categories as $category) {
    $name = $category['name'];
    $allocated = $budgets[$year][$name] ?? null;   // null: no budget set yet
    $use = budget_use($sampleRequests, $name, $year);
    $remaining = ($allocated ?? 0) - $use['approved'] - $use['reserved'];

    $rows[] = [
        'category'  => $name,
        'allocated' => $allocated,
        'approved'  => $use['approved'],
        'reserved'  => $use['reserved'],
        'remaining' => $remaining,
        // How much of the budget is used, for the bar (0 to 100).
        'percent'   => $allocated ? min(100, round(($use['approved'] + $use['reserved']) / $allocated * 100)) : 0,
    ];

    $totals['allocated'] += $allocated ?? 0;
    $totals['approved'] += $use['approved'];
    $totals['reserved'] += $use['reserved'];
    $totals['remaining'] += $remaining;
}

require '../includes/header.php';
?>
<div class="page-heading">
    <h1>Item budgets</h1>
    <button type="button" class="button" data-open-panel="budget-panel" data-title="Add budget"
            data-fill-budget-year="<?= $year ?>">+ Add budget</button>
</div>

<form method="get" class="filter-bar card">
    <div>
        <label for="year">Year</label>
        <select id="year" name="year">
            <?php foreach ($years as $option): ?>
                <option value="<?= $option ?>" <?= $option == $year ? 'selected' : '' ?>><?= $option ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="filter-actions">
        <button type="submit" class="button button-outline">Show</button>
    </div>
</form>

<section class="cards">
    <div class="stat stat-blue"><span>Allocated in <?= $year ?></span><strong><?= format_rupees($totals['allocated']) ?></strong></div>
    <div class="stat stat-red"><span>Approved and reserved</span><strong><?= format_rupees($totals['approved'] + $totals['reserved']) ?></strong></div>
    <div class="stat stat-green"><span>Remaining</span><strong><?= format_rupees($totals['remaining']) ?></strong></div>
</section>

<section class="section-block">
    <h2 class="section-title">Budgets for <?= $year ?></h2>
    <div class="card table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Category</th>
                    <th class="amount">Allocated</th>
                    <th class="amount">Approved</th>
                    <th class="amount">Reserved</th>
                    <th class="amount">Remaining</th>
                    <th>Used</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><?= $row['category'] ?></td>
                        <?php if ($row['allocated'] === null): ?>
                            <td colspan="5"><span class="tag status-returned">No budget set for <?= $year ?></span></td>
                            <td>
                                <div class="table-actions">
                                    <button type="button" class="link-button" data-open-panel="budget-panel" data-title="Add budget"
                                            data-fill-budget-year="<?= $year ?>"
                                            data-fill-budget-category="<?= $row['category'] ?>">Set budget</button>
                                </div>
                            </td>
                        <?php else: ?>
                            <td class="amount"><?= format_rupees($row['allocated']) ?></td>
                            <td class="amount"><?= format_rupees($row['approved']) ?></td>
                            <td class="amount"><?= format_rupees($row['reserved']) ?></td>
                            <td class="amount <?= $row['remaining'] < 0 ? 'over-budget' : '' ?>"><strong><?= format_rupees($row['remaining']) ?></strong></td>
                            <td>
                                <div class="budget-bar" title="<?= $row['percent'] ?>% used">
                                    <span style="width: <?= $row['percent'] ?>%"></span>
                                </div>
                                <small><?= $row['percent'] ?>%</small>
                            </td>
                            <td>
                                <div class="table-actions">
                                    <button type="button" class="link-button" data-open-panel="budget-panel" data-title="Edit budget"
                                            data-fill-budget-year="<?= $year ?>"
                                            data-fill-budget-category="<?= $row['category'] ?>"
                                            data-fill-budget-amount="<?= $row['allocated'] ?>">Edit</button>
                                </div>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p class="field-help">
        Approved: item requests given final approval. Reserved: item requests you approved that are waiting for the Director.
        Remaining = Allocated − Approved − Reserved.
    </p>
</section>

<!-- ================= Add / edit budget panel (UI ONLY: it does not save yet) ================= -->
<div class="panel-backdrop" id="panel-backdrop"></div>

<aside class="slide-panel" id="budget-panel" role="dialog" aria-modal="true" aria-labelledby="budget-panel-title">
    <div class="panel-header">
        <h2 id="budget-panel-title" data-panel-title>Add budget</h2>
        <button type="button" class="link-button panel-close" data-close-panel aria-label="Close">&times;</button>
    </div>

    <form data-ui-only>
        <label for="budget-year">Year</label>
        <select id="budget-year" name="year" required>
            <?php for ($option = date('Y'); $option <= date('Y') + 1; $option++): ?>
                <option value="<?= $option ?>"><?= $option ?></option>
            <?php endfor; ?>
        </select>

        <label for="budget-category">Category</label>
        <select id="budget-category" name="category" required>
            <option value="">Choose a category</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?= $category['name'] ?>"><?= $category['name'] ?></option>
            <?php endforeach; ?>
        </select>

        <label for="budget-amount">Allocated amount (Rs)</label>
        <input type="number" id="budget-amount" name="amount" min="1" step="0.01" required>
        <p class="field-help">The amount approved for this category for the whole year.</p>

        <div class="form-actions">
            <button type="submit" class="button">Save</button>
            <button type="button" class="button button-outline" data-close-panel>Cancel</button>
        </div>
    </form>
</aside>

<script src="/independenceProject/assets/js/panels.js"></script>
<script src="/independenceProject/assets/js/forms.js"></script>
<?php require '../includes/footer.php'; ?>
