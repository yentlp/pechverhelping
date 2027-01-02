<?php
require_once __DIR__ . '/bootstrap.php';

// Enkel ingelogde admins, net zoals admin-dashboard.php.
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="nl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pechverhelpers | Pechverhelping</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body class="admin-dashboard-page">
    <?php require __DIR__ . '/includes/admin-header.php'; ?>

    <main class="admin-main">
        <header class="admin-page-header">
            <p class="admin-page-label">ADMINOMGEVING</p>
            <h1>Pechverhelpers</h1>
            <p>Bekijk de pechverhelpers van je bedrijf en voeg nieuwe toe.</p>
        </header>

        <section class="admin-customers" aria-labelledby="mechanics-title">
            <h2 id="mechanics-title">Overzicht pechverhelpers</h2>

            <div class="admin-customer-search">
                <input
                    type="search"
                    id="mechanic-search"
                    aria-label="Pechverhelpers zoeken"
                    placeholder="Zoek op naam of e-mailadres">
            </div>

            <div class="admin-customer-add">
                <a class="admin-customer-edit-button" href="admin-pechverhelper-toevoegen.php">
                    Pechverhelper toevoegen
                </a>
            </div>

            <p id="mechanic-empty" class="admin-customer-empty" role="status" hidden>
                Geen pechverhelpers gevonden.
            </p>

            <div class="admin-customer-table-wrapper" id="mechanic-table-wrapper">
                <table class="admin-customer-table">
                    <thead>
                        <tr>
                            <th scope="col">Naam</th>
                            <th scope="col">E-mailadres</th>
                            <th scope="col">Telefoonnummer</th>
                        </tr>
                    </thead>

                    <tbody id="mechanic-table-body">
                        <!-- Tijdelijke voorbeeldgegevens, later vervangen door echte data uit de backend -->
                        <tr>
                            <td>Test Pechverhelper</td>
                            <td>mechanic@example.test</td>
                            <td>0470 00 00 02</td>
                        </tr>
                        <tr>
                            <td>Jonas Willems</td>
                            <td>jonas.willems@example.test</td>
                            <td>0471 23 45 67</td>
                        </tr>
                        <tr>
                            <td>Sara Claes</td>
                            <td>sara.claes@example.test</td>
                            <td>0472 98 76 54</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <script>
        // Zoekfunctie op de voorbeeldgegevens: filter de rijen op naam of e-mailadres
        const searchInput = document.getElementById('mechanic-search');
        const rows = document.querySelectorAll('#mechanic-table-body tr');
        const emptyMessage = document.getElementById('mechanic-empty');
        const tableWrapper = document.getElementById('mechanic-table-wrapper');

        searchInput.addEventListener('input', function () {
            const query = searchInput.value.trim().toLowerCase();
            let visibleRows = 0;

            rows.forEach(function (row) {
                const name = row.cells[0].textContent.toLowerCase();
                const email = row.cells[1].textContent.toLowerCase();
                const matches = name.includes(query) || email.includes(query);

                row.hidden = !matches;
                if (matches) {
                    visibleRows++;
                }
            });

            emptyMessage.hidden = visibleRows > 0;
            tableWrapper.hidden = visibleRows === 0;
        });
    </script>
</body>

</html>