// Find every button that opens call details.
const openButtons = document.querySelectorAll('.open-call-details');

openButtons.forEach(function (button) {
    // Find the dialog belonging to the same call card.
    const card = button.closest('.mechanic-open-card');
    const dialog = card.querySelector('.call-dialog');
    const closeButton = dialog.querySelector('.close-call-details');

    button.addEventListener('click', function () {
        dialog.showModal();
    });

    closeButton.addEventListener('click', function () {
        dialog.close();
    });
});