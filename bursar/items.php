<?php
// UI ONLY: the Bursar's item price list. Staff choose from these items when they make an item request,
// so they do not get quotations themselves. The Bursar adds items, updates their prices, and
// deactivates items that can no longer be requested. The forms check what is typed but do not save yet.
// It shows sample items until items are saved in the database.
session_start();
require '../includes/db.php';
require '../includes/functions.php';
require '../includes/check_login.php';
require '../includes/sample_items.php';
require '../includes/sample_budgets.php';   // for format_rupees()

// Only the Bursar manages the item price list.
if ($user['position'] !== 'Bursar') {
    http_response_code(403);
    exit('You do not have permission to view this page.');
}

$pageTitle = 'Item price list';

$items = sample_items();

// The category to show: ?category=... in the address, or all of them.
$filterCategory = $_GET['category'] ?? '';

// The categories come from the database.
$categories = $conn->query('SELECT name FROM item_categories ORDER BY name')->fetchAll();

// Count the items for the cards.
$itemCount = 0;
$inactiveCount = 0;
foreach ($items as $categoryItems) {
    foreach ($categoryItems as $item) {
        $itemCount++;
        if (!$item['active']) {
            $inactiveCount++;
        }
    }
}

require '../includes/header.php';
?>
<div class="page-heading">
    <h1>Item price list</h1>
    <button type="button" class="button" data-open-panel="item-price-panel" data-title="Add item">+ Add item</button>
</div>

<section class="cards">
    <div class="stat stat-blue"><span>Items in the list</span><strong><?= $itemCount ?></strong></div>
    <div class="stat stat-green"><span>Can be requested</span><strong><?= $itemCount - $inactiveCount ?></strong></div>
    <div class="stat stat-red"><span>Deactivated</span><strong><?= $inactiveCount ?></strong></div>
</section>

<form method="get" class="filter-bar card">
    <div>
        <label for="category">Category</label>
        <select id="category" name="category">
            <option value="">All categories</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?= $category['name'] ?>" <?= $filterCategory === $category['name'] ? 'selected' : '' ?>><?= $category['name'] ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="filter-actions">
        <button type="submit" class="button">Filter</button>
        <a class="button button-outline" href="/independenceProject/bursar/items.php">Clear</a>
    </div>
</form>

<!-- One table for each category. -->
<?php foreach ($items as $categoryName => $categoryItems): ?>
    <?php if ($filterCategory !== '' && $filterCategory !== $categoryName) continue; ?>
    <section class="section-block">
        <h2 class="section-title"><?= $categoryName ?></h2>
        <div class="card table-wrap">
            <table>
                <thead>
                    <tr><th>Item</th><th>Unit</th><th class="amount">Current price</th><th>Price updated</th><th>Status</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($categoryItems as $item): ?>
                        <tr class="<?= $item['active'] ? '' : 'row-inactive' ?>">
                            <td><?= $item['name'] ?></td>
                            <td><?= $item['unit'] ?></td>
                            <td class="amount"><?= format_rupees($item['price']) ?></td>
                            <td class="nowrap"><?= $item['updated'] ?></td>
                            <td>
                                <?php if ($item['active']): ?>
                                    <span class="tag tag-green">Can be requested</span>
                                <?php else: ?>
                                    <span class="tag tag-red">Deactivated</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="table-actions">
                                    <button type="button" class="link-button" data-open-panel="item-price-panel" data-title="Edit item"
                                            data-fill-item-category="<?= $categoryName ?>"
                                            data-fill-item-name="<?= $item['name'] ?>"
                                            data-fill-item-unit="<?= $item['unit'] ?>"
                                            data-fill-item-price="<?= $item['price'] ?>">Edit</button>
                                    <!-- Deactivating keeps the item for old requests, but it can no longer be chosen. -->
                                    <form data-ui-only data-confirm="<?= $item['active'] ? 'Deactivate' : 'Reactivate' ?> <?= $item['name'] ?>?">
                                        <button type="submit" class="link-button"><?= $item['active'] ? 'Deactivate' : 'Reactivate' ?></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endforeach; ?>

<!-- ================= Add / edit item panel (UI ONLY: it does not save yet) ================= -->
<div class="panel-backdrop" id="panel-backdrop"></div>

<aside class="slide-panel" id="item-price-panel" role="dialog" aria-modal="true" aria-labelledby="item-price-panel-title">
    <div class="panel-header">
        <h2 id="item-price-panel-title" data-panel-title>Add item</h2>
        <button type="button" class="link-button panel-close" data-close-panel aria-label="Close">&times;</button>
    </div>

    <form data-ui-only>
        <label for="item-category">Category</label>
        <select id="item-category" name="category" required>
            <option value="">Choose a category</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?= $category['name'] ?>"><?= $category['name'] ?></option>
            <?php endforeach; ?>
        </select>

        <label for="item-name">Item name</label>
        <input type="text" id="item-name" name="name" maxlength="100" placeholder="e.g. Office chair" required>

        <label for="item-unit">Unit</label>
        <input type="text" id="item-unit" name="unit" maxlength="20" placeholder="e.g. each, ream, box, pack" required>

        <label for="item-price">Current price of one unit (Rs)</label>
        <input type="number" id="item-price" name="price" min="1" step="0.01" required>
        <p class="field-help">New item requests use this price. Requests already made keep the price they were made with.</p>

        <div class="form-actions">
            <button type="submit" class="button">Save</button>
            <button type="button" class="button button-outline" data-close-panel>Cancel</button>
        </div>
    </form>
</aside>

<script src="/independenceProject/assets/js/panels.js"></script>
<script src="/independenceProject/assets/js/forms.js"></script>
<?php require '../includes/footer.php'; ?>
