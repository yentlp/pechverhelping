const searchInput = document.getElementById('customer-search');
const tableBody = document.getElementById('customer-table-body');
const tableWrapper = document.getElementById('customer-table-wrapper');
const searchMessage = document.getElementById('customer-search-message');

let searchTimer;
let latestSearch = 0;

async function searchCustomers() {
    const search = searchInput.value.trim();
    const searchNumber = ++latestSearch;

    try {
        const response = await fetch(
            'ajax/search-customers.php?search=' + encodeURIComponent(search),
            { cache: 'no-store' }
        );

        if (!response.ok) {
            throw new Error('Customers could not be loaded.');
        }

        const customers = await response.json();

        // Ignore an older response if a newer search has started.
        if (searchNumber !== latestSearch) {
            return;
        }

        tableBody.replaceChildren();

        if (customers.length === 0) {
            tableWrapper.hidden = true;
            searchMessage.textContent = search
                ? 'Geen klanten gevonden.'
                : 'Er zijn nog geen klanten.';
            searchMessage.hidden = false;
            return;
        }

        customers.forEach(function (customer) {
            const row = document.createElement('tr');

            const name = document.createElement('td');
            name.textContent = (customer.first_name + ' ' + customer.last_name).trim();

            const email = document.createElement('td');
            email.textContent = customer.email;

            const phone = document.createElement('td');
            phone.textContent = customer.phone ?? 'Niet beschikbaar';

            const memberships = document.createElement('td');
            memberships.textContent = customer.active_memberships;

            const details = document.createElement('td');
            const detailsLink = document.createElement('a');
            detailsLink.className = 'admin-customer-link';
            detailsLink.href = 'admin-klanten.php?id=' + encodeURIComponent(customer.id);
            detailsLink.textContent = 'Gegevens bekijken';
            details.appendChild(detailsLink);

            row.append(name, email, phone, memberships, details);
            tableBody.appendChild(row);
        });

        tableWrapper.hidden = false;
        searchMessage.hidden = true;
    } catch (error) {
        if (searchNumber !== latestSearch) {
            return;
        }

        console.error('Customers could not be loaded:', error);
        searchMessage.textContent = 'De klanten konden niet worden opgehaald. Probeer opnieuw.';
        searchMessage.hidden = false;
    }
}

searchInput.addEventListener('input', function () {
    latestSearch++;
    clearTimeout(searchTimer);
    searchTimer = setTimeout(searchCustomers, 300);
});