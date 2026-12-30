// The bell in the top bar: opens and closes the list of notifications.
// Only runs if the page has a bell (the Administrator has none).
const bellButton = document.getElementById('bell-button');
const bellMenu = document.getElementById('bell-menu');

if (bellButton && bellMenu) {
    function closeBellMenu() {
        bellMenu.hidden = true;
        bellButton.setAttribute('aria-expanded', 'false');
    }

    // Click the bell: open the list, or close it if it is already open.
    bellButton.addEventListener('click', function () {
        bellMenu.hidden = !bellMenu.hidden;
        bellButton.setAttribute('aria-expanded', String(!bellMenu.hidden));
    });

    // Click anywhere outside the bell: close the list.
    document.addEventListener('click', function (event) {
        if (!bellMenu.hidden && !bellMenu.contains(event.target) && !bellButton.contains(event.target)) {
            closeBellMenu();
        }
    });

    // Press Esc: close the list.
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeBellMenu();
        }
    });
}
