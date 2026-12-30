// Helpers for the request and approval forms.
// Each part only runs if the page has the fields it needs.

// ---- Leave form ----
const startDate = document.getElementById('start_date');
const endDate = document.getElementById('end_date');
const resumeDate = document.getElementById('resume_date');
const dayCount = document.getElementById('day-count');
const totalDays = document.getElementById('total-days');
const dayBoxes = document.querySelectorAll('[data-leave-days]');
const leaveType = document.querySelector('[data-leave-type]');

// The balance table has the balances of last year, this year and next year in data-balances.
const balanceTable = document.querySelector('[data-balances]');
const balances = balanceTable ? JSON.parse(balanceTable.dataset.balances) : {};

// Leave uses the balance of the year it starts in, for example leave for January 2027 uses the 2027 balance.
// With no start date yet, it is the year the page was opened with.
const firstYear = balanceTable ? balanceTable.querySelector('[data-balance-year]').textContent : '';
function leaveYear() {
    return startDate.value === '' ? firstYear : startDate.value.slice(0, 4);
}

// Show that year's balance in the table.
function showBalance() {
    const balance = balances[leaveYear()];
    if (!balance) {
        return;
    }
    balanceTable.querySelector('[data-balance-year]').textContent = leaveYear();
    balanceTable.querySelectorAll('[data-balance-used]').forEach(function (cell) {
        cell.textContent = balance.used[cell.dataset.balanceUsed];
    });
    balanceTable.querySelectorAll('[data-balance-left]').forEach(function (cell) {
        cell.textContent = balance.left[cell.dataset.balanceLeft];
    });
}

// The days box takes its limit from the chosen leave type: the days of that type left in that year.
function applyLeaveType() {
    if (!leaveType || dayBoxes.length === 0) {
        return;
    }
    const type = leaveType.value;
    const balance = balances[leaveYear()];
    const box = dayBoxes[0];
    if (type !== '' && balance) {
        box.max = balance.left[type];
    } else {
        box.removeAttribute('max');
    }
    box.dataset.leaveName = type;
}

// The number of calendar days from the start date to the end date (both counted), or 0.
function coveredDays() {
    if (startDate.value === '' || endDate.value === '') {
        return 0;
    }
    // One day is 86,400,000 milliseconds. +1 because both the first and last days count.
    return (new Date(endDate.value) - new Date(startDate.value)) / 86400000 + 1;
}

// Adds up the Casual, Vacation and Other boxes.
function leaveTotal() {
    let total = 0;
    dayBoxes.forEach(function (box) {
        total += Number(box.value) || 0;
    });
    return total;
}

function checkLeaveForm() {
    showBalance();
    applyLeaveType();
    const covered = coveredDays();
    const total = leaveTotal();

    // The dates.
    if (startDate.value !== '' && endDate.value !== '' && covered < 1) {
        dayCount.textContent = 'The "To" date must not be before the "From" date.';
        endDate.setCustomValidity('The "To" date must not be before the "From" date.');
    } else {
        dayCount.textContent = covered > 0 ? 'These dates cover ' + covered + ' calendar day(s).' : 'Choose the dates to see how many days they cover.';
        endDate.setCustomValidity('');
    }

    // Each type: not more than the days left in that year (the box's max).
    dayBoxes.forEach(function (box) {
        if (box.max !== '' && Number(box.value) > Number(box.max)) {
            box.setCustomValidity('You have only ' + box.max + ' ' + box.dataset.leaveName + ' leave day(s) left in ' + leaveYear() + '.');
        } else {
            box.setCustomValidity('');
        }
    });

    // All types together: at least some, and not more than the dates cover.
    // (Shown on the first box, unless it already has a message of its own.)
    totalDays.textContent = 'Total: ' + total + ' day(s)';
    if (dayBoxes[0].validationMessage === '') {
        if (total <= 0) {
            dayBoxes[0].setCustomValidity('Enter the number of days for at least one type of leave.');
        } else if (covered > 0 && total > covered) {
            dayBoxes[0].setCustomValidity('The days applied for (' + total + ') are more than the dates cover (' + covered + ').');
        }
    }

    // The resuming date must be after the leave ends.
    if (resumeDate.value !== '' && endDate.value !== '' && resumeDate.value <= endDate.value) {
        resumeDate.setCustomValidity('You resume duties after your leave ends.');
    } else {
        resumeDate.setCustomValidity('');
    }
}

// The day after a date, both as YYYY-MM-DD text. For example 2026-12-03 gives 2026-12-04.
function dayAfter(dateText) {
    const day = new Date(dateText + 'T00:00:00Z');
    day.setUTCDate(day.getUTCDate() + 1);
    return day.toISOString().slice(0, 10);
}

// The "To" date before the latest change (used to tell whether the resuming date was the automatic one).
let previousEnd = endDate ? endDate.value : '';

// When the "To" date changes, set the resuming date to the next day if:
//   - it is empty, or
//   - it was the automatic date (the day after the old "To" date), or
//   - it is no longer after the new "To" date.
// A later resuming date the user chose themselves (for example after a weekend) is kept.
function suggestResumeDate() {
    if (endDate.value === '') {
        return;
    }
    const wasAutomatic = previousEnd !== '' && resumeDate.value === dayAfter(previousEnd);
    if (resumeDate.value === '' || wasAutomatic || resumeDate.value <= endDate.value) {
        resumeDate.value = dayAfter(endDate.value);
    }
    previousEnd = endDate.value;
}

if (startDate && endDate && resumeDate) {
    // When a slide-in panel opens, its form is reset: check it again once the values are back.
    startDate.form.addEventListener('reset', function () {
        setTimeout(function () {
            previousEnd = endDate.value;
            checkLeaveForm();
            document.querySelectorAll('[data-counter]').forEach(function (box) {
                box.dispatchEvent(new Event('input'));
            });
        });
    });

    startDate.addEventListener('change', checkLeaveForm);
    if (leaveType) {
        leaveType.addEventListener('change', checkLeaveForm);
    }
    endDate.addEventListener('change', function () {
        suggestResumeDate();
        checkLeaveForm();
    });
    resumeDate.addEventListener('change', checkLeaveForm);
    dayBoxes.forEach(function (box) {
        box.addEventListener('input', checkLeaveForm);
    });
    checkLeaveForm();
}

// ---- Character counters under text boxes (data-counter="id of the number") ----
document.querySelectorAll('[data-counter]').forEach(function (box) {
    const counter = document.getElementById(box.dataset.counter);
    function updateCounter() {
        counter.textContent = box.value.length;
    }
    box.addEventListener('input', updateCounter);
    updateCounter();
});

// ---- File size limit (data-max-mb="5") ----
document.querySelectorAll('input[type="file"][data-max-mb]').forEach(function (input) {
    input.addEventListener('change', function () {
        const file = input.files[0];
        const maxBytes = input.dataset.maxMb * 1024 * 1024;
        if (file && file.size > maxBytes) {
            input.setCustomValidity('The file must be ' + input.dataset.maxMb + ' MB or smaller.');
        } else {
            input.setCustomValidity('');
        }
        input.reportValidity();
    });
});

// ---- Forms with data-confirm (for example "Cancel request"): ask "Are you sure?" first ----
document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
        if (!window.confirm(form.dataset.confirm)) {
            event.preventDefault();   // "Cancel" was clicked in the question: do not send the form
        }
    });
});

// ---- The approver's decision form: Return and Reject need a comment (data-needs-comment on the button) ----
document.querySelectorAll('form[data-decision-form]').forEach(function (form) {
    const comment = form.querySelector('textarea[name="comment"]');
    form.addEventListener('submit', function (event) {
        // event.submitter is the button that was clicked.
        if (event.submitter && event.submitter.hasAttribute('data-needs-comment') && comment.value.trim() === '') {
            event.preventDefault();   // do not send the form
            comment.setCustomValidity('Please give a reason.');
            comment.reportValidity();
            comment.setCustomValidity('');
        }
    });
});
