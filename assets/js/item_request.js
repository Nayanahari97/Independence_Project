// The item request form: a shopping list of items from the Bursar's price list.
//   - only the items of the chosen category can be picked
//   - the unit price is filled in from the price list (data-price on each item option)
//   - each line's amount (price x quantity) and the total cost are worked out automatically
//   - "+ Add another item" adds a line, and the x button removes one
//   - a warning is shown if the total cost is more than the money left in the category's budget

const itemForm = document.querySelector('[data-item-form]');

if (itemForm) {
    const categoryBox = itemForm.querySelector('[data-item-category]');
    const lines = itemForm.querySelector('[data-item-lines]');
    const totalText = itemForm.querySelector('[data-item-total]');
    const budgetWarning = itemForm.querySelector('[data-budget-warning]');

    // 45000 becomes "Rs 45,000.00".
    function rupees(amount) {
        return 'Rs ' + amount.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    // Show only the items of the chosen category in every item box.
    function showCategoryItems() {
        const category = categoryBox.value;

        lines.querySelectorAll('[data-item-select]').forEach(function (select) {
            // No category yet: the item boxes cannot be used.
            select.disabled = category === '';

            select.querySelectorAll('option[data-category]').forEach(function (option) {
                const inCategory = option.dataset.category === category;
                option.hidden = !inCategory;
                option.disabled = !inCategory;
            });

            // An item from another category cannot stay chosen.
            if (select.selectedOptions[0] && select.selectedOptions[0].disabled) {
                select.value = '';
            }
        });
    }

    // Work out each line's amount and the total cost.
    function updateTotals() {
        let total = 0;

        lines.querySelectorAll('tr').forEach(function (row) {
            const option = row.querySelector('[data-item-select]').selectedOptions[0];
            const quantity = Number(row.querySelector('[data-item-quantity]').value) || 0;
            const price = option && option.dataset.price ? Number(option.dataset.price) : 0;

            row.querySelector('[data-item-price]').textContent = price ? rupees(price) : '-';
            row.querySelector('[data-item-amount]').textContent = price ? rupees(price * quantity) : '-';
            total += price * quantity;
        });

        totalText.textContent = rupees(total);
        showBudgetWarning(total);
    }

    // Warn if the category's budget cannot pay for this request. The request can still be sent.
    function showBudgetWarning(total) {
        const option = categoryBox.selectedOptions[0];
        let text = '';

        if (option && option.value !== '') {
            const budgetName = option.textContent + ' budget for ' + budgetWarning.dataset.year;
            const remaining = Number(option.dataset.remaining);

            if (option.dataset.remaining === '') {
                text = 'The ' + budgetName + ' has not been set yet.';
            } else if (remaining <= 0) {
                text = 'There is no money left in the ' + budgetName + '.';
            } else if (total > remaining) {
                text = 'Only ' + rupees(remaining) + ' is left in the ' + budgetName + ', and this request costs ' + rupees(total) + '.';
            }
        }

        if (text !== '') {
            text += ' You can still send this request, but the Bursar may return it.';
        }
        budgetWarning.textContent = text;
        budgetWarning.className = text === '' ? '' : 'budget-box';
    }

    // "+ Add another item": copy the first line, emptied.
    itemForm.querySelector('[data-add-item-line]').addEventListener('click', function () {
        const newRow = lines.querySelector('tr').cloneNode(true);
        newRow.querySelector('[data-item-select]').value = '';
        newRow.querySelector('[data-item-quantity]').value = 1;
        newRow.dataset.addedLine = '';   // so it can be removed when the form is reset
        lines.appendChild(newRow);
        showCategoryItems();
        updateTotals();
    });

    // The x button removes a line (but there is always at least one line).
    lines.addEventListener('click', function (event) {
        const removeButton = event.target.closest('[data-remove-item-line]');
        if (removeButton && lines.querySelectorAll('tr').length > 1) {
            removeButton.closest('tr').remove();
            updateTotals();
        }
    });

    // Changing the category, an item or a quantity updates the form.
    categoryBox.addEventListener('change', function () {
        showCategoryItems();
        updateTotals();
    });
    lines.addEventListener('change', updateTotals);
    lines.addEventListener('input', updateTotals);

    // When the panel opens, its form is reset: remove added lines and check again once the values are back.
    itemForm.addEventListener('reset', function () {
        setTimeout(function () {
            lines.querySelectorAll('tr[data-added-line]').forEach(function (row) {
                row.remove();
            });
            showCategoryItems();
            updateTotals();
        });
    });

    showCategoryItems();
    updateTotals();
}
