<?php

require_once __DIR__ . '/bootstrap.php';

// Redirect visitors who are not logged in.
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Redirect users who are not customers.
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    header('Location: login.php');
    exit;
}

?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mijn voertuigen | Pechverhelping</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body class="account-page">
    <header class="header">
        <div class="container nav">
            <a href="index.php" class="logo" aria-label="Pechverhelping - naar de startpagina">
                <span class="logo-icon" aria-hidden="true">↔</span>
                <span class="logo-text">
                    <strong>Pechverhelping</strong>
                    <span>VLAANDEREN • 24/7</span>
                </span>
            </a>

            <nav aria-label="Klantmenu">
                <ul class="account-nav">
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="profiel.php">Profiel</a></li>
                    <li><a href="voertuigen.php" aria-current="page">Mijn voertuigen</a></li>
                    <li><a href="#">Mijn pechoproepen</a></li>
                    <li><a href="logout.php">Uitloggen</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="account-main">
        <div class="container">
            <section class="account-intro" aria-labelledby="vehicles-title">
                <p class="eyebrow">KLANTENZONE</p>
                <h1 id="vehicles-title">Mijn voertuigen</h1>
                <p>Bekijk je geregistreerde voertuigen en voeg een nieuw voertuig toe.</p>
            </section>

            <section class="account-card" aria-labelledby="overview-title">
                <h2 id="overview-title">Geregistreerde voertuigen</h2>

                <div class="account-table-wrapper">
                    <table class="account-table">
                        <thead>
                            <tr>
                                <th scope="col">Nummerplaat</th>
                                <th scope="col">Merk</th>
                                <th scope="col">Model</th>
                                <th scope="col">Kleur</th>
                                <th scope="col">Lidmaatschap</th> <!-- Betaald of Lidmaatschap kopen -->
                                <th scope="col">Geldig tot</th>
                            </tr>
                        </thead>
                        <tbody id="vehicle-list">
                            <tr><td colspan="6">Voertuigen laden...</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="account-card account-form-card vehicle-form-card" aria-labelledby="add-title">
                <h2 id="add-title">Voertuig toevoegen</h2>
                <p class="register-required-note">Velden met <span aria-hidden="true">*</span> zijn verplicht.</p>

                <div class="register-message register-message-error" id="vehicle-error" role="alert" hidden></div>
                <div class="register-message register-message-success" id="vehicle-success" role="status" hidden></div>

                <form id="vehicle-form">
                    <div class="register-field">
                    <label for="plate">Nummerplaat <span aria-hidden="true">*</span></label>
                    <input type="text" id="plate" name="license_plate" placeholder="1-ABC-123"
                            maxlength="20" required>
                     <small>Bijvoorbeeld 1-ABC-123 of een gepersonaliseerde nummerplaat</small>
                </div>

                    <div class="register-field-row">
                        <div class="register-field">
                            <label for="brand">Merk</label>
                            <input type="text" id="brand" name="brand" maxlength="100">
                        </div>
                        <div class="register-field">
                            <label for="model">Model</label>
                            <input type="text" id="model" name="model" maxlength="100">
                        </div>
                    </div>

                    <div class="register-field">
                        <label for="color">Kleur</label>
                        <input type="text" id="color" name="color" maxlength="50">
                    </div>

                    <button class="btn btn-orange register-submit" type="submit">Voertuig toevoegen</button>
                </form>
            </section>
        </div>
    </main>

    <footer class="footer">
        <div class="container">
            <div class="copyright">&copy; 2026 Pechverhelping. Alle rechten voorbehouden.</div>
        </div>
    </footer>

    <script>
        const vehicleForm = document.getElementById('vehicle-form');
        const vehicleList = document.getElementById('vehicle-list');
        const vehicleError = document.getElementById('vehicle-error');
        const vehicleSuccess = document.getElementById('vehicle-success');

        function showVehicles(vehicles) {
            vehicleList.innerHTML = '';

            if (vehicles.length === 0) {
                const row = vehicleList.insertRow();
                const cell = row.insertCell();
                cell.colSpan = 4;
                cell.textContent = 'Je hebt nog geen voertuigen geregistreerd.';
                return;
            }

            vehicles.forEach(function (vehicle) {
                const row = vehicleList.insertRow();
                [vehicle.license_plate, vehicle.brand, vehicle.model, vehicle.color].forEach(function (value) {
                    // textContent voorkomt dat tekst als HTML wordt uitgevoerd
                    row.insertCell().textContent = value || '-';
                });
            });
        }

        function showError(messages) {
            vehicleError.textContent = messages.join(' ');
            vehicleError.hidden = false;
        }

        async function loadVehicles() {
            try {
                const response = await fetch('ajax/vehicles.php');
                const data = await response.json();

                if (!response.ok) {
                    vehicleList.innerHTML = '';
                    showError(data.errors || ['Voertuigen laden is mislukt.']);
                    return;
                }

                showVehicles(data.vehicles);
            } catch (error) {
                showError(['Voertuigen laden is mislukt.']);
            }
        }

        vehicleForm.addEventListener('submit', async function (event) {
            event.preventDefault();
            vehicleError.hidden = true;
            vehicleSuccess.hidden = true;

            try {
                const response = await fetch('ajax/vehicles.php', {
                    method: 'POST',
                    body: new FormData(vehicleForm)
                });
                const data = await response.json();

                if (!response.ok) {
                    showError(data.errors || ['Toevoegen is mislukt.']);
                    return;
                }

                showVehicles(data.vehicles);
                vehicleSuccess.textContent = 'Je voertuig is toegevoegd.';
                vehicleSuccess.hidden = false;
                vehicleForm.reset();
            } catch (error) {
                showError(['Toevoegen is mislukt. Probeer het later opnieuw.']);
            }
        });

        loadVehicles();
    </script>
</body>
</html>