// Shared by the search boxes on the Users page and the audit log.
// When a search is shown and the box is emptied (for example with its × button),
// reload the page without the search so every row appears again.
document.querySelectorAll('input[type="search"][data-active]').forEach(function (searchBox) {
    searchBox.addEventListener('input', function () {
        if (searchBox.value === '') {
            window.location.href = window.location.pathname;
        }
    });
});
