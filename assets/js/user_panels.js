// Users page (admin): opens and closes the slide-in panels, fills the user form
// for registering or editing, and asks before deactivating a user.
// This only helps the user; the server checks every value again.

const backdrop = document.getElementById('panel-backdrop');
const userPanel = document.getElementById('user-panel');
const resetPanel = document.getElementById('reset-panel');
const panels = [userPanel, resetPanel];

const userForm = document.getElementById('user-form');
const role = document.getElementById('role');
const position = document.getElementById('position_id');
const department = document.getElementById('department_id');
const section = document.getElementById('section_id');

function setPanelOpen(panel, open) {
    panel.classList.toggle('open', open);
    panel.inert = !open;
}

function openPanel(panel) {
    panels.forEach(function (other) {
        setPanelOpen(other, other === panel);
    });
    backdrop.classList.add('open');

    const firstField = panel.querySelector('input:not([type="hidden"]):not([disabled])');
    if (firstField) {
        firstField.focus();
    }
}

function closePanels() {
    panels.forEach(function (panel) {
        setPanelOpen(panel, false);
    });
    backdrop.classList.remove('open');
}

// Switches the user form between registering a new user and editing one.
function setUserMode(mode) {
    const editing = mode === 'edit';

    document.getElementById('user-panel-title').textContent = editing ? 'Edit user' : 'User registration form';
    document.getElementById('user-submit').textContent = editing ? 'Save changes' : 'Register user';
    userForm.action = editing ? userForm.dataset.editUrl : userForm.dataset.createUrl;

    // Passwords are only set when registering. Disabled fields are not sent or required.
    const passwordFields = document.getElementById('password-fields');
    passwordFields.hidden = editing;
    passwordFields.querySelectorAll('input').forEach(function (input) {
        input.disabled = editing;
        input.value = '';
    });
}

// Puts values into the user form. Missing values leave the field empty.
function fillUserForm(values) {
    ['id', 'full_name', 'designation', 'email', 'role', 'position_id', 'department_id', 'section_id'].forEach(function (field) {
        const input = field === 'id' ? document.getElementById('user-id') : document.getElementById(field);
        input.value = values[field] === null || values[field] === undefined ? '' : values[field];
    });
    updateFields();
    userForm.querySelectorAll('.alert').forEach(function (alert) {
        alert.remove();
    });
}

// Shows only the fields the chosen role needs.
function updateFields() {
    const isApprover = role.value === 'Approver';
    const isHod = isApprover && position.selectedOptions[0].dataset.name === 'HOD';
    const hasSection = role.value === 'Applicant' || role.value === 'Coordinator';

    document.getElementById('position-group').hidden = !isApprover;
    document.getElementById('department-group').hidden = !(isHod || hasSection);
    document.getElementById('section-group').hidden = !hasSection;

    // Only the sections of the chosen department can be selected.
    for (const option of section.options) {
        option.hidden = option.value !== '' && option.dataset.department !== department.value;
    }
    if (section.selectedOptions[0].hidden) {
        section.value = '';
    }
}

[role, position, department].forEach(function (field) {
    field.addEventListener('change', updateFields);
});

// Register user button.
document.getElementById('open-register').addEventListener('click', function () {
    setUserMode('create');
    fillUserForm({});
    openPanel(userPanel);
});

// Edit buttons: each carries that user's current details.
document.querySelectorAll('[data-edit-user]').forEach(function (button) {
    button.addEventListener('click', function () {
        setUserMode('edit');
        fillUserForm(JSON.parse(button.dataset.editUser));
        openPanel(userPanel);
    });
});

// Reset password buttons.
document.querySelectorAll('[data-reset-user]').forEach(function (button) {
    button.addEventListener('click', function () {
        document.getElementById('reset-id').value = button.dataset.resetUser;
        document.getElementById('reset-name').textContent = button.dataset.name;
        resetPanel.querySelectorAll('input[type="password"]').forEach(function (input) {
            input.value = '';
        });
        resetPanel.querySelectorAll('.alert').forEach(function (alert) {
            alert.remove();
        });
        openPanel(resetPanel);
    });
});

// Deactivate and Reactivate ask first.
document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
        if (!window.confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });
});

// Closing: the × and Cancel buttons, the dark area outside, and the Esc key.
document.querySelectorAll('[data-close-panel]').forEach(function (button) {
    button.addEventListener('click', closePanels);
});
backdrop.addEventListener('click', closePanels);
document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
        closePanels();
    }
});

// A panel starts open when the server sent its form back with errors.
setUserMode(userPanel.dataset.mode);
updateFields();
if (userPanel.hasAttribute('data-open')) {
    openPanel(userPanel);
} else if (resetPanel.hasAttribute('data-open')) {
    openPanel(resetPanel);
} else {
    closePanels();
}
