<?php
// The Administrator's reports: request summary, approval time, leave and item spending.
// This page only shows them. The numbers are worked out in includes/report_functions.php.
session_start();
require '../includes/db.php';
require '../includes/functions.php';
require '../includes/check_login.php';
require '../includes/request_functions.php';
require '../includes/report_functions.php';

// Only the Administrator may use this page.
if ($user['role'] !== 'Administrator') {
    http_response_code(403);
    exit('You do not have permission to view this page.');
}

$pageTitle = 'Reports';

$filters = read_report_filters($conn);
$report = get_report($conn, $filters);
$reportName = report_names()[$filters['report']];

// The filters as text for a link, for example "from=2026-01-01&to=2026-12-31&department=1&year=2026".
// The tabs and the download link use it, so the chosen filters are kept.
$filterText = http_build_query([
    'from'       => $filters['from'],
    'to'         => $filters['to'],
    'department' => $filters['department'],
    'year'       => $filters['year'],
]);

require '../includes/header.php';
?>
<div class="page-heading">
    <h1>Reports</h1>
    <div class="button-row no-print">
        <button type="button" class="button button-outline" onclick="window.print()">Print</button>
        <a class="button button-outline" href="/independenceProject/admin/download_report.php?report=<?= $filters['report'] ?>&amp;<?= e($filterText) ?>">Download CSV</a>
    </div>
</div>

<!-- One tab for each report. -->
<nav class="report-tabs no-print" aria-label="Reports">
    <?php foreach (report_names() as $key => $name): ?>
        <a href="?report=<?= $key ?>&amp;<?= e($filterText) ?>" <?= $key === $filters['report'] ? 'class="active" aria-current="page"' : '' ?>><?= $name ?></a>
    <?php endforeach; ?>
</nav>

<?php if ($filters['error'] !== ''): ?>
    <div class="alert alert-error" role="alert"><?= e($filters['error']) ?></div>
<?php endif; ?>

<form method="get" class="filter-bar card no-print">
    <input type="hidden" name="report" value="<?= $filters['report'] ?>">
    <?php if ($filters['report'] === 'spending'): ?>
        <!-- Budgets are set for a whole year and not for a department, so this report only needs the year. -->
        <div>
            <label for="year">Year</label>
            <select id="year" name="year">
                <?php foreach ($filters['years'] as $year): ?>
                    <option value="<?= $year ?>" <?= $year == $filters['year'] ? 'selected' : '' ?>><?= $year ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    <?php else: ?>
        <div>
            <label for="from">From</label>
            <input type="date" id="from" name="from" value="<?= $filters['from'] ?>">
        </div>
        <div>
            <label for="to">To</label>
            <input type="date" id="to" name="to" value="<?= $filters['to'] ?>">
        </div>
        <div>
            <label for="department">Department</label>
            <select id="department" name="department">
                <option value="">All departments</option>
                <?php foreach ($filters['departments'] as $department): ?>
                    <option value="<?= $department['id'] ?>" <?= $department['id'] == $filters['department'] ? 'selected' : '' ?>><?= e($department['name']) ?></option>
                <?php endforeach; ?>
                <option value="none" <?= $filters['department'] === 'none' ? 'selected' : '' ?>><?= NO_DEPARTMENT ?></option>
            </select>
        </div>
    <?php endif; ?>
    <div class="filter-actions">
        <button type="submit" class="button">Show</button>
        <a class="button button-outline" href="?report=<?= $filters['report'] ?>">Clear</a>
    </div>
</form>

<h2 class="section-title"><?= $reportName ?></h2>
<p class="report-period"><?= e(report_period($filters)) ?></p>

<section class="cards">
    <?php foreach ($report['cards'] as [$label, $value, $colour]): ?>
        <div class="stat stat-<?= $colour ?>"><span><?= $label ?></span><strong><?= e($value) ?></strong></div>
    <?php endforeach; ?>
</section>

<?php if ($report['chart'] !== null): ?>
    <?php
    // The largest value gets the longest bar, and the others are sized against it.
    // If the largest is 0 there is no data, and a short message is shown instead.
    $chart = $report['chart'];
    $largest = 0;
    foreach ($chart['rows'] as $row) {
        $largest = max($largest, $row[1], $row[2] ?? 0);
    }
    ?>
    <section class="section-block">
        <h2 class="section-title"><?= $chart['title'] ?></h2>

        <?php if ($largest == 0): ?>
            <p class="card report-empty">There is nothing to show for this period.</p>

        <?php elseif ($chart['kind'] === 'bars'): ?>
            <!-- One horizontal bar for each row. -->
            <div class="card bar-chart">
                <?php foreach ($chart['rows'] as [$label, $value]): ?>
                    <div class="bar-row">
                        <span><?= e($label) ?></span>
                        <span class="bar-track"><span class="bar" style="width: <?= round($value / $largest * 100) ?>%"></span></span>
                        <span class="bar-value"><?= show_value($value, 'number') ?></span>
                    </div>
                <?php endforeach; ?>
            </div>

        <?php else: ?>
            <!-- Two columns for each month: leave and item requests. -->
            <div class="card month-chart">
                <div class="chart-key"><span class="key-leave">Leave</span><span class="key-item">Item</span></div>
                <div class="month-columns">
                    <?php foreach ($chart['rows'] as [$month, $leaveCount, $itemCount]): ?>
                        <div class="month">
                            <div class="month-bars">
                                <?php foreach (['leave' => $leaveCount, 'item' => $itemCount] as $type => $count): ?>
                                    <span class="month-bar month-<?= $type ?>" style="height: <?= round($count / $largest * 120) ?>px"
                                          title="<?= $month ?>, <?= $type ?>: <?= $count ?>"><?php if ($count > 0): ?><b><?= $count ?></b><?php endif; ?></span>
                                <?php endforeach; ?>
                            </div>
                            <small><?= $month ?></small>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php foreach ($report['tables'] as $table): ?>
    <?php $kinds = array_values($table['columns']);   // the kind of each column, in order ?>
    <section class="section-block">
        <h2 class="section-title"><?= $table['title'] ?></h2>
        <div class="card table-wrap">
            <table>
                <thead>
                    <tr>
                        <?php foreach ($table['columns'] as $heading => $kind): ?>
                            <th <?= $kind === 'number' || $kind === 'money' ? 'class="amount"' : '' ?>><?= e($heading) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($table['rows']) === 0): ?>
                        <tr><td colspan="<?= count($kinds) ?>" class="empty">There is nothing to show here.</td></tr>
                    <?php endif; ?>

                    <?php foreach ($table['rows'] as $row): ?>
                        <tr>
                            <?php foreach ($row as $i => $value): ?>
                                <?php if ($kinds[$i] === 'percent' && $value !== null): ?>
                                    <td>
                                        <div class="budget-bar"><span style="width: <?= min(100, $value) ?>%"></span></div>
                                        <small><?= $value ?>%</small>
                                    </td>
                                <?php else: ?>
                                    <td <?= $kinds[$i] === 'number' || $kinds[$i] === 'money' ? 'class="amount"' : '' ?>><?= e(show_value($value, $kinds[$i])) ?></td>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <?php if (isset($table['total']) && count($table['rows']) > 0): ?>
                    <tfoot>
                        <tr>
                            <?php foreach ($table['total'] as $i => $value): ?>
                                <td <?= $kinds[$i] === 'number' || $kinds[$i] === 'money' ? 'class="amount"' : '' ?>><?= $value === null ? '' : e(show_value($value, $value === '' ? 'text' : $kinds[$i])) ?></td>
                            <?php endforeach; ?>
                        </tr>
                    </tfoot>
                <?php endif; ?>
            </table>
        </div>
    </section>
<?php endforeach; ?>

<p class="field-help"><?= e($report['note']) ?></p>

<?php require '../includes/footer.php'; ?>
