// Messages shown after an action (for example "Kamal Perera has been deactivated.").
// The × button closes them, and success messages also close by themselves after
// a few seconds. Error messages stay until closed, so they are not missed.

const SUCCESS_MESSAGE_SECONDS = 5;

function closeAlert(alert) {
    alert.classList.add('alert-hiding');
    setTimeout(function () {
        alert.remove();
    }, 300);
}

document.querySelectorAll('[data-dismissible]').forEach(function (alert) {
    alert.querySelector('.alert-close').addEventListener('click', function () {
        closeAlert(alert);
    });

    if (alert.classList.contains('alert-success')) {
        setTimeout(function () {
            closeAlert(alert);
        }, SUCCESS_MESSAGE_SECONDS * 1000);
    }
});
