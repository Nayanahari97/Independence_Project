<?php
// The slide-in panels for staff: the leave application form and the item request form.
// They are included on the staff dashboard, My requests and the request details page,
// and opened with buttons such as "+ New leave request".
//
// The leave form is saved by requests/save_leave.php (new) or requests/update_leave.php (edit).
// The item request form is saved by requests/save_item_request.php (new and edit).
//
// The page must include db.php, functions.php, check_login.php and request_functions.php first.
// To edit a request, the page sets $editRequest to that request before including this file.

$editRequest = $editRequest ?? null;

// Which form is being edited, if any.
$editingLeave = $editRequest && $editRequest['type'] === 'Leave' && can_edit_request($editRequest);
$editingItems = $editRequest && $editRequest['type'] === 'Item' && can_edit_request($editRequest);

// ================= Values for the leave form =================

// A leave form sent back by save_leave.php or update_leave.php because it had errors.
// It is shown once, so it is removed from the session straight away.
$leavePanel = $_SESSION['leave_panel'] ?? null;
unset($_SESSION['leave_panel']);
$leaveErrors = $leavePanel['errors'] ?? [];

// The values to fill the form with: what was typed (if sent back with errors),
// the request being edited, or nothing for a new request.
if ($leavePanel !== null) {
    $leaveForm = $leavePanel['values'];
} elseif ($editingLeave) {
    $leaveForm = $editRequest['form'];
} else {
    $leaveForm = [];
}

// The officers who can act for the applicant: other active staff in the same department.
$stmt = $conn->prepare(
    "SELECT id, full_name FROM users
     WHERE department_id = ? AND id <> ? AND is_active = 1 AND role <> 'Administrator'
     ORDER BY full_name"
);
$stmt->execute([$user['department_id'] ?? 0, $user['id']]);
$colleagues = $stmt->fetchAll();

// ---- Leave balance ----
// Each type of leave has a yearly limit (Casual 25, Vacation 14, Other 14).
// leave_balance() counts the days already used, from the database. save_leave.php and update_leave.php use it too.
// Rejected, returned and cancelled leave does not count, and neither does the request being edited.
$limits = leave_limits();
$thisYear = date('Y');

// Leave uses the balance of the year it starts in. So the form gets three years: last year, this year and next year,
// and forms.js shows the one that matches the chosen start date.
$balances = [];
for ($year = $thisYear - 1; $year <= $thisYear + 1; $year++) {
    $balances[$year] = leave_balance($conn, $user['id'], $year, $editingLeave ? $editRequest['id'] : 0);
}

// Until a start date is chosen, this year's balance is shown.
$used = $balances[$thisYear]['used'];
$remaining = $balances[$thisYear]['left'];

// ================= Values for the item request form =================
// Staff choose items from the Bursar's price list (no quotations). The prices are filled in for them.
$categories = $conn->query('SELECT id, name FROM item_categories ORDER BY name')->fetchAll();
$priceList = $conn->query('SELECT id, category_id, name, unit, unit_price FROM items WHERE is_active = 1 ORDER BY name')->fetchAll();

// An item form sent back by save_item_request.php because it had errors (shown once, like the leave form).
$itemPanel = $_SESSION['item_panel'] ?? null;
unset($_SESSION['item_panel']);
$itemErrors = $itemPanel['errors'] ?? [];

// The values to fill the form with: what was typed, the request being edited, or one empty line.
if ($itemPanel !== null) {
    $itemForm = $itemPanel['values'];
} elseif ($editingItems) {
    $itemForm = $editRequest['form'];
} else {
    $itemForm = ['category' => '', 'justification' => '', 'lines' => []];
}
if (count($itemForm['lines']) === 0) {
    $itemForm['lines'][] = ['item' => '', 'quantity' => 1];
}
?>
<!-- The dark background behind an open panel. -->
<!-- It starts open ("open") when a form was sent back with errors. -->
<div class="panel-backdrop <?= count($leaveErrors) + count($itemErrors) > 0 ? 'open' : '' ?>" id="panel-backdrop"></div>

<!-- ======================= Leave application ======================= -->
<!-- It follows UCSC's paper "Application for Leave" form, in the same order. -->
<aside class="slide-panel slide-panel-wide <?= count($leaveErrors) > 0 ? 'open' : '' ?>" id="leave-panel" role="dialog" aria-modal="true" aria-labelledby="leave-panel-title">
    <div class="panel-header">
        <h2 id="leave-panel-title" data-panel-title><?= $editingLeave ? 'Edit ' . $editRequest['reference'] : 'New leave request' ?></h2>
        <button type="button" class="link-button panel-close" data-close-panel aria-label="Close">&times;</button>
    </div>

    <!-- A new request is saved by save_leave.php; an edited one by update_leave.php.
         enctype="multipart/form-data" is needed so the uploaded file (the supporting document) is sent. -->
    <form method="post" action="/independenceProject/requests/<?= $editingLeave ? 'update_leave.php' : 'save_leave.php' ?>" enctype="multipart/form-data">
        <?php if ($editingLeave): ?>
            <!-- Which request is being edited. -->
            <input type="hidden" name="reference" value="<?= e($editRequest['reference']) ?>">
        <?php endif; ?>

        <?php if (count($leaveErrors) > 0): ?>
            <div class="alert alert-error" role="alert">
                <?php foreach ($leaveErrors as $error): ?>
                    <div><?= e($error) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- 1. Applicant: filled in from the user's account -->
        <h3 class="form-section">Applicant</h3>
        <dl class="detail-list">
            <dt>Name</dt><dd><?= e($user['full_name']) ?></dd>
            <dt>Designation</dt><dd><?= e($user['designation'] ?? $user['job']) ?></dd>
            <dt>Department / Division</dt><dd><?= e($user['department'] ?? '-') ?><?= e($user['section'] ? ' · ' . $user['section'] : '') ?></dd>
        </dl>

        <!-- 2. Leave applied for, with the balance of the year the leave starts in (data-balances is used by forms.js) -->
        <h3 class="form-section">Number of days leave applied for</h3>
        <table class="balance-table" data-balances="<?= e(json_encode($balances)) ?>">
            <thead>
                <tr><th>Your <span data-balance-year><?= $thisYear ?></span> balance</th><th>Allowed</th><th>Used</th><th>Left</th></tr>
            </thead>
            <tbody>
                <?php foreach (['casual' => 'Casual', 'vacation' => 'Vacation', 'other' => 'Other'] as $key => $label): ?>
                    <tr>
                        <td><?= $label ?></td>
                        <td><?= $limits[$key] ?></td>
                        <td data-balance-used="<?= $key ?>"><?= $used[$key] ?></td>
                        <td><strong data-balance-left="<?= $key ?>"><?= $remaining[$key] ?></strong></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <?php
        // The leave type and days to show: what was sent back, the request being edited, or nothing.
        // (A request saved before the drop-down was added may have days in more than one type; the first one is shown.)
        $chosenType = $leaveForm['leave_type'] ?? '';
        $chosenDays = $leaveForm['days'] ?? '';
        if ($chosenType === '') {
            foreach (['casual', 'vacation', 'other'] as $key) {
                if (($leaveForm[$key . '_days'] ?? 0) > 0) {
                    $chosenType = $key;
                    $chosenDays = $leaveForm[$key . '_days'];
                    break;
                }
            }
        }
        ?>
        <!-- One leave type per request. forms.js uses the days left of that type (from the table above)
             as the most days that can be applied for. Half days (0.5) are allowed. -->
        <div class="form-row">
            <div>
                <label for="leave_type">Leave type</label>
                <select id="leave_type" name="leave_type" required data-leave-type>
                    <option value="">Choose a leave type</option>
                    <?php foreach (['casual' => 'Casual', 'vacation' => 'Vacation', 'other' => 'Other'] as $key => $label): ?>
                        <option value="<?= $key ?>" <?= $chosenType === $key ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="days">Number of days</label>
                <input type="number" id="days" name="days" min="0.5" step="0.5" value="<?= $chosenDays ?: '' ?>" placeholder="0"
                       required data-leave-days data-leave-name="">
            </div>
        </div>
        <!-- Filled in by JavaScript: the number of days applied for. -->
        <p class="field-help" id="total-days">Total: 0 days</p>

        <!-- 3. Dates -->
        <h3 class="form-section">Date of commencing leave</h3>
        <div class="form-row">
            <div>
                <label for="start_date">From</label>
                <input type="date" id="start_date" name="start_date" value="<?= e($leaveForm['start_date'] ?? '') ?>" required>
            </div>
            <div>
                <label for="end_date">To</label>
                <input type="date" id="end_date" name="end_date" value="<?= e($leaveForm['end_date'] ?? '') ?>" required>
            </div>
        </div>
        <!-- Filled in by JavaScript when both dates are chosen. -->
        <p class="field-help" id="day-count">Choose the dates to see how many days they cover.</p>

        <label for="resume_date">Date of resuming duties</label>
        <input type="date" id="resume_date" name="resume_date" value="<?= e($leaveForm['resume_date'] ?? '') ?>" required>
        <p class="field-help">Filled in as the day after your leave ends. Change it if you return later.</p>

        <!-- 4. Reason -->
        <label for="reason">Reason for requesting leave</label>
        <textarea id="reason" name="reason" rows="3" maxlength="300" required data-counter="reason-counter"><?= e($leaveForm['reason'] ?? '') ?></textarea>
        <p class="field-help"><span id="reason-counter">0</span> / 300 characters</p>

        <!-- 5. Acting officer: COMMENTED OUT, not used for now.
             To show it again, delete this comment line and the closing line below the </select>.
        <label for="acting_officer">Officer who will act for you</label>
        <select id="acting_officer" name="acting_officer">
            <option value="">No acting officer needed</option>
            <?php foreach ($colleagues as $colleague): ?>
                <option value="<?= $colleague['id'] ?>" <?= ($leaveForm['acting_officer'] ?? '') == $colleague['id'] ? 'selected' : '' ?>><?= e($colleague['full_name']) ?></option>
            <?php endforeach; ?>
        </select>
        -->

        <!-- 6. Supporting document and declaration -->
        <label for="document">Supporting document <span class="optional">(optional, e.g. a medical certificate; PDF, up to 5 MB)</span></label>
        <input type="file" id="document" name="document" accept=".pdf" data-max-mb="5">
        <?php if ($editingLeave && $editRequest['has_document']): ?>
            <p class="field-help">A document is already attached. Choose a file only to replace it.</p>
        <?php endif; ?>

        <!-- This tick box takes the place of the applicant's signature on the paper form. -->
        <label class="checkbox-label">
            <input type="checkbox" name="declaration" required>
            I confirm that the information in this application is correct.
        </label>

        <div class="form-actions">
            <button type="submit" class="button"><?= $editingLeave ? 'Save changes' : 'Submit application' ?></button>
            <button type="button" class="button button-outline" data-close-panel>Cancel</button>
        </div>
    </form>
</aside>

<?php if (can_request_items($user)): ?>
<!-- ======================= Item request ======================= -->
<!-- Shown only to staff without an approver position (Applicants and Coordinators).
     Staff do not get quotations: they choose items from the Bursar's price list, and the prices are filled in. -->
<aside class="slide-panel slide-panel-wide <?= count($itemErrors) > 0 ? 'open' : '' ?>" id="item-panel" role="dialog" aria-modal="true" aria-labelledby="item-panel-title">
    <div class="panel-header">
        <h2 id="item-panel-title" data-panel-title><?= $editingItems ? 'Edit ' . $editRequest['reference'] : 'New item request' ?></h2>
        <button type="button" class="link-button panel-close" data-close-panel aria-label="Close">&times;</button>
    </div>

    <form method="post" action="/independenceProject/requests/save_item_request.php" data-item-form>
        <?php if ($editingItems): ?>
            <!-- Which request is being edited. -->
            <input type="hidden" name="reference" value="<?= e($editRequest['reference']) ?>">
        <?php endif; ?>

        <?php if (count($itemErrors) > 0): ?>
            <div class="alert alert-error" role="alert">
                <?php foreach ($itemErrors as $error): ?>
                    <div><?= e($error) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- 1. The category: only its items can be chosen, and the cost is charged to its budget. -->
        <label for="item-request-category">Category</label>
        <?php
        // The money left in each category's budget, worked out by the same function as the Bursar's budget check.
        // A new request uses this year's budget. An edited one uses the year it was first submitted.
        $submittedAt = $editingItems ? $editRequest['submitted_at'] : date('Y-m-d');
        foreach ($categories as $index => $row) {
            $budget = check_budget($conn, [
                'category_id'  => $row['id'],
                'category'     => $row['name'],
                'submitted_at' => $submittedAt,
                'total_cost'   => 0,
            ]);
            $categories[$index]['remaining'] = $budget['allocated'] === null ? '' : $budget['remaining'];   // '' = no budget set
        }
        ?>
        <select id="item-request-category" name="category" required data-item-category>
            <option value="">Choose a category</option>
            <?php foreach ($categories as $row): ?>
                <!-- data-remaining is used by item_request.js for the budget warning. -->
                <option value="<?= $row['id'] ?>" data-remaining="<?= $row['remaining'] ?>" <?= $itemForm['category'] == $row['id'] ? 'selected' : '' ?>><?= e($row['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <p class="field-help">Choose the category first. The cost is charged to this category's yearly budget.</p>

        <!-- 2. The items: one line per item, like a shopping list. -->
        <h3 class="form-section">Items</h3>
        <div class="table-wrap">
            <table class="item-lines">
                <thead>
                    <tr><th>Item</th><th>Quantity</th><th class="amount">Unit price</th><th class="amount">Amount</th><th></th></tr>
                </thead>
                <tbody data-item-lines>
                    <?php foreach ($itemForm['lines'] as $line): ?>
                        <tr>
                            <td>
                                <select name="item[]" required data-item-select aria-label="Item">
                                    <option value="">Choose an item</option>
                                    <?php foreach ($priceList as $item): ?>
                                        <!-- data-category and data-price are used by item_request.js -->
                                        <option value="<?= $item['id'] ?>" data-category="<?= $item['category_id'] ?>" data-price="<?= $item['unit_price'] ?>"
                                                <?= $line['item'] == $item['id'] ? 'selected' : '' ?>><?= e($item['name']) ?> (<?= e($item['unit']) ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td><input type="number" name="quantity[]" min="1" max="1000" step="1" value="<?= e($line['quantity']) ?>" required data-item-quantity aria-label="Quantity"></td>
                            <td class="amount" data-item-price>-</td>
                            <td class="amount" data-item-amount>-</td>
                            <td><button type="button" class="link-button link-danger" data-remove-item-line aria-label="Remove this item">&times;</button></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <button type="button" class="link-button" data-add-item-line>+ Add another item</button>

        <p class="item-total">Total cost: <strong data-item-total>Rs 0.00</strong></p>
        <p class="field-help">The prices come from the Bursar's item price list, so you do not need a quotation.</p>

        <!-- Budget warning: filled in by item_request.js if the cost is more than the money left.
             It only warns. The request can still be sent, and the Bursar makes the real budget check. -->
        <div role="status" data-budget-warning data-year="<?= date('Y', strtotime($submittedAt)) ?>"></div>

        <!-- 3. Why the items are needed. -->
        <label for="justification">Justification</label>
        <textarea id="justification" name="justification" rows="4" maxlength="500" required data-counter="justification-counter"><?= e($itemForm['justification']) ?></textarea>
        <p class="field-help"><span id="justification-counter">0</span> / 500 characters</p>

        <div class="form-actions">
            <button type="submit" class="button"><?= $editingItems ? 'Save changes' : 'Submit request' ?></button>
            <button type="button" class="button button-outline" data-close-panel>Cancel</button>
        </div>
    </form>
</aside>
<?php endif; ?>

<script src="/independenceProject/assets/js/panels.js"></script>
<script src="/independenceProject/assets/js/forms.js"></script>
<script src="/independenceProject/assets/js/item_request.js"></script>
