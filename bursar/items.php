<?php
// The Bursar's item price list. Staff choose from these items when they make an item request,
// so they do not get quotations themselves. The Bursar adds items and updates their prices (save_item.php),
// and deactivates items that can no longer be requested (set_item_status.php).
session_start();
require '../includes/db.php';
require '../includes/functions.php';
require '../includes/check_login.php';
require '../includes/request_functions.php';   // for format_rupees()

// Only the Bursar manages the item price list.
if ($user['position'] !== 'Bursar') {
    http_response_code(403);
    exit('You do not have permission to view this page.');
}

$pageTitle = 'Item price list';

// The category to show: ?category=2 in the address, or all of them.
$filterCategory = $_GET['category'] ?? '';

$categories = $conn->query('SELECT id, name FROM item_categories ORDER BY name')->fetchAll();

// All the items, grouped by category: $items[category id] is the list of that category's items.
$items = [];
$itemCount = 0;
$inactiveCount = 0;
foreach ($conn->query('SELECT * FROM items ORDER BY name') as $item) {
    $items[$item['category_id']][] = $item;
    $itemCount++;
    if (!$item['is_active']) {
        $inactiveCount++;
    }
}

require '../includes/header.php';
?>
<div class="page-heading">
    <h1>Item price list</h1>
    <button type="button" class="button" data-open-panel="item-price-panel" data-title="Add item"
            data-fill-item-id="">+ Add item</button>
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
                <option value="<?= $category['id'] ?>" <?= $filterCategory == $category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="filter-actions">
        <button type="submit" class="button">Filter</button>
        <a class="button button-outline" href="/independenceProject/bursar/items.php">Clear</a>
    </div>
</form>

<!-- One table for each category. -->
<?php foreach ($categories as $category): ?>
    <?php if ($filterCategory !== '' && $filterCategory != $category['id']) continue; ?>
    <section class="section-block">
        <h2 class="section-title"><?= e($category['name']) ?></h2>
        <div class="card table-wrap">
            <table>
                <thead>
                    <tr><th>Item</th><th>Unit</th><th class="amount">Current price</th><th>Price updated</th><th>Status</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php if (!isset($items[$category['id']])): ?>
                        <tr><td colspan="6" class="empty">No items in this category yet.</td></tr>
                    <?php endif; ?>

                    <?php foreach ($items[$category['id']] ?? [] as $item): ?>
                        <tr class="<?= $item['is_active'] ? '' : 'row-inactive' ?>">
                            <td><?= e($item['name']) ?></td>
                            <td><?= e($item['unit']) ?></td>
                            <td class="amount"><?= format_rupees($item['unit_price']) ?></td>
                            <td class="nowrap"><?= date('d M Y', strtotime($item['updated_at'])) ?></td>
                            <td>
                                <?php if ($item['is_active']): ?>
                                    <span class="tag tag-green">Can be requested</span>
                                <?php else: ?>
                                    <span class="tag tag-red">Deactivated</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="table-actions">
                                    <button type="button" class="link-button" data-open-panel="item-price-panel" data-title="Edit item"
                                            data-fill-item-id="<?= $item['id'] ?>"
                                            data-fill-item-category="<?= $item['category_id'] ?>"
                                            data-fill-item-name="<?= e($item['name']) ?>"
                                            data-fill-item-unit="<?= e($item['unit']) ?>"
                                            data-fill-item-price="<?= $item['unit_price'] ?>">Edit</button>
                                    <!-- Deactivating keeps the item for old requests, but it can no longer be chosen. -->
                                    <form method="post" action="/independenceProject/bursar/set_item_status.php"
                                          data-confirm="<?= $item['is_active'] ? 'Deactivate' : 'Reactivate' ?> <?= e($item['name']) ?>?">
                                        <input type="hidden" name="id" value="<?= $item['id'] ?>">
                                        <input type="hidden" name="active" value="<?= $item['is_active'] ? '0' : '1' ?>">
                                        <button type="submit" class="link-button"><?= $item['is_active'] ? 'Deactivate' : 'Reactivate' ?></button>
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

<!-- ================= Add / edit item panel ================= -->
<div class="panel-backdrop" id="panel-backdrop"></div>

<aside class="slide-panel" id="item-price-panel" role="dialog" aria-modal="true" aria-labelledby="item-price-panel-title">
    <div class="panel-header">
        <h2 id="item-price-panel-title" data-panel-title>Add item</h2>
        <button type="button" class="link-button panel-close" data-close-panel aria-label="Close">&times;</button>
    </div>

    <form method="post" action="/independenceProject/bursar/save_item.php">
        <!-- Empty for a new item; the Edit button fills in the item's id. -->
        <input type="hidden" id="item-id" name="id" value="">

        <label for="item-category">Category</label>
        <select id="item-category" name="category" required>
            <option value="">Choose a category</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?= $category['id'] ?>"><?= e($category['name']) ?></option>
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
