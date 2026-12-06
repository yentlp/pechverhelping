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
                    <li><a href="#">Lidmaatschap</a></li>
                    <li><a href="#">Mijn pechoproepen</a></li>
                    <li><a href="#">Uitloggen</a></li>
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
                                <th scope="col">Bouwjaar</th>
                                <th scope="col">Brandstof</th>
                            </tr>
                        </thead>
                        <tbody id="vehicle-list">
                            <tr>
                                <td>1-ABC-123</td>
                                <td>Volkswagen</td>
                                <td>Golf</td>
                                <td>2018</td>
                                <td>Benzine</td>
                            </tr>
                            <tr>
                                <td>1-XYZ-789</td>
                                <td>Renault</td>
                                <td>Clio</td>
                                <td>2021</td>
                                <td>Diesel</td>
                            </tr>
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
                        <input type="text" id="plate" name="plate" placeholder="1-ABC-123"
                               pattern="[0-9]-[A-Za-z]{3}-[0-9]{3}"
                               title="Gebruik het formaat 1-ABC-123" required>
                        <small>Formaat: 1-ABC-123</small>
                    </div>

                    <div class="register-field-row">
                        <div class="register-field">
                            <label for="brand">Merk <span aria-hidden="true">*</span></label>
                            <input type="text" id="brand" name="brand" required>
                        </div>
                        <div class="register-field">
                            <label for="model">Model <span aria-hidden="true">*</span></label>
                            <input type="text" id="model" name="model" required>
                        </div>
                    </div>

                    <div class="register-field-row">
                        <div class="register-field">
                            <label for="year">Bouwjaar <span aria-hidden="true">*</span></label>
                            <input type="number" id="year" name="year" min="1950" max="2026" required>
                        </div>
                        <div class="register-field">
                            <label for="fuel">Brandstof <span aria-hidden="true">*</span></label>
                            <select id="fuel" name="fuel" required>
                                <option value="">Kies een brandstof</option>
                                <option>Benzine</option>
                                <option>Diesel</option>
                                <option>Elektrisch</option>
                                <option>Hybride</option>
                            </select>
                        </div>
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

        vehicleForm.addEventListener('submit', function (event) {
            event.preventDefault();
            vehicleError.hidden = true;
            vehicleSuccess.hidden = true;

            const plate = document.getElementById('plate').value.trim().toUpperCase();

            // Controleren of de nummerplaat al in de lijst staat
            const bestaand = Array.from(vehicleList.rows).some(function (row) {
                return row.cells[0].textContent === plate;
            });

            if (bestaand) {
                vehicleError.textContent = 'Deze nummerplaat is al geregistreerd.';
                vehicleError.hidden = false;
                return;
            }

            const row = vehicleList.insertRow();
            [
                plate,
                document.getElementById('brand').value.trim(),
                document.getElementById('model').value.trim(),
                document.getElementById('year').value,
                document.getElementById('fuel').value
            ].forEach(function (waarde) {
                row.insertCell().textContent = waarde;
            });

            vehicleSuccess.textContent = 'Je voertuig is toegevoegd.';
            vehicleSuccess.hidden = false;
            vehicleForm.reset();
        });
    </script>
</body>
</html>