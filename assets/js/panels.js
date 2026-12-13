// Simple slide-in panels: the leave and item request forms for staff, and the
// department and section forms for the Administrator.
// (The Administrator's user panels on the dashboard use user_panels.js instead.)
//
// In the HTML:
//   data-open-panel="panel-id"     on a button: opens that panel
//   data-title="..."               on that button: the heading to show in the panel
//   data-fill-<input-id>="value"   on that button: puts a value into an input or select in the panel
//   data-close-panel               on a button: closes the open panel
//
// Forms marked data-ui-only (not connected yet) are handled by forms.js, which must be loaded too.

const backdrop = document.getElementById('panel-backdrop');
const panels = document.querySelectorAll('.slide-panel');

function closePanels() {
    panels.forEach(function (panel) {
        panel.classList.remove('open');
    });
    backdrop.classList.remove('open');
}

document.querySelectorAll('[data-open-panel]').forEach(function (button) {
    button.addEventListener('click', function () {
        const panel = document.getElementById(button.dataset.openPanel);

        // Start with the form's original values (empty, or the request being edited).
        panel.querySelector('form').reset();

        // Set the heading, for example "Add section" or "Edit section".
        panel.querySelector('[data-panel-title]').textContent = button.dataset.title;

        // Fill in values carried by the button, for example data-fill-section-name="Media Laboratory".
        for (const attribute of button.attributes) {
            if (attribute.name.startsWith('data-fill-')) {
                const inputId = attribute.name.replace('data-fill-', '');
                document.getElementById(inputId).value = attribute.value;
            }
        }

        closePanels();
        panel.classList.add('open');
        backdrop.classList.add('open');
        panel.querySelector('input, select').focus();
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
