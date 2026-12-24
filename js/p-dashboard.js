// Handle clicks on call detail buttons, including refreshed cards.
document.addEventListener('click', function (event) {
    const openButton = event.target.closest('.open-call-details');

    if (openButton) {
        const card = openButton.closest('.mechanic-open-card');
        const dialog = card.querySelector('.call-dialog');
        dialog.showModal();
    }

    const closeButton = event.target.closest('.close-call-details');

    if (closeButton) {
        const dialog = closeButton.closest('.call-dialog');
        dialog.close();
    }
});

const openCallsList = document.querySelector('.mechanic-open-list');
const callsLastRefresh = document.getElementById('calls-last-refresh');

async function refreshOpenCalls() {
    // Keep an open details dialog visible.
    if (document.querySelector('.call-dialog[open]')) {
        return;
    }

    try {
        const response = await fetch('ajax/open-calls.php', {
            cache: 'no-store'
        });

        if (!response.ok) {
            throw new Error('Open calls could not be loaded.');
        }

        const html = await response.text();

        // Check again in case a dialog was opened during the request.
        if (document.querySelector('.call-dialog[open]')) {
            return;
        }

        openCallsList.innerHTML = html;

        const time = new Date().toLocaleTimeString('nl-BE', {
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit'
        });

        callsLastRefresh.textContent = 'Laatst vernieuwd: ' + time;
    } catch (error) {
        console.error('Open calls could not be refreshed:', error);
    }
}

// Refresh the open calls every five seconds.
setInterval(refreshOpenCalls, 5000);