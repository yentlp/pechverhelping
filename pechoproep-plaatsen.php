<?php
require_once __DIR__ . '/bootstrap.php';

// Enkel ingelogde klanten, net zoals dashboard.php.
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'customer') {
    header('Location: login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pechoproep plaatsen | Pechverhelping</title>
    <link rel="stylesheet" href="css/style.css?v=12">
</head>

<body class="account-page">
    <?php require __DIR__ . '/includes/customer-header.php'; ?>

    <main class="account-main">
        <div class="container">
            <section class="account-intro" aria-labelledby="breakdown-title">
                <p class="eyebrow">KLANTENZONE</p>
                <h1 id="breakdown-title">Pechoproep plaatsen</h1>
                <p>Loopt er iets mis onderweg? Vul onderstaand formulier in en we sturen zo snel mogelijk een depanneur.</p>
            </section>

            <div class="breakdown-layout">
                <section class="account-card account-form-card" id="breakdown-form-card" aria-labelledby="breakdown-form-title">
                    <h2 id="breakdown-form-title">Jouw pechmelding</h2>
                    <p class="register-required-note">Velden met <span aria-hidden="true">*</span> zijn verplicht.</p>

                    <div class="register-message register-message-error" id="breakdown-error" role="alert" hidden></div>

                    <form id="breakdown-form" novalidate>
                        <div class="register-field">
                            <label for="vehicle">Voertuig <span aria-hidden="true">*</span></label>
                            <select id="vehicle" name="vehicle_id" required>
                                <option value="">Kies een voertuig</option>
                                <option value="1">1-AAA-101 – Volkswagen Golf</option>
                                <option value="2">1-AAA-102 – Toyota Yaris</option>
                            </select>
                        </div>

                        <div class="register-field">
                            <label for="problem-type">Soort pech <span aria-hidden="true">*</span></label>
                            <select id="problem-type" name="problem_type" required>
                                <option value="">Kies het probleem</option>
                                <option value="flat_tire">Lekke band</option>
                                <option value="battery">Lege batterij</option>
                                <option value="no_start">Wagen start niet</option>
                                <option value="no_fuel">Brandstof op</option>
                                <option value="accident">Ongeval</option>
                                <option value="other">Andere</option>
                            </select>
                        </div>

                        <div class="register-field">
                            <label for="location">Locatie <span aria-hidden="true">*</span></label>
                            <input type="text" id="location" name="location" maxlength="255" placeholder="Straat, nummer en gemeente">
                            <small>Staat je wagen op een snelweg? Vermeld de richting en het dichtste kilometerpunt.</small>
                        </div>

                        <div class="register-field">
                            <label for="description">Omschrijving <span aria-hidden="true">*</span></label>
                            <textarea id="description" name="description" rows="4" maxlength="500" placeholder="Wat is er gebeurd?"></textarea>
                        </div>

                        <div class="register-field">
                            <label for="phone">Telefoonnummer <span aria-hidden="true">*</span></label>
                            <input type="tel" id="phone" name="phone" placeholder="bv. 0470 12 34 56">
                            <small>Hier bellen we je terug als de depanneur onderweg is.</small>
                        </div>

                        <div class="register-field">
                            <label class="breakdown-checkbox">
                                <input type="checkbox" id="safe" name="safe">
                                <span>Ik sta op een veilige plek <span aria-hidden="true">*</span></span>
                            </label>
                        </div>

                        <button class="btn btn-orange register-submit" type="submit">Pechoproep versturen</button>
                    </form>

                    <p class="register-demo-note"></p>
                </section>

                <aside class="account-card breakdown-info" aria-labelledby="breakdown-info-title">
                    <h2 id="breakdown-info-title">Wat gebeurt er nu?</h2>
                    <ol class="breakdown-steps">
                        <li>Je verstuurt je pechoproep.</li>
                        <li>We zoeken een depanneur in de buurt.</li>
                        <li>Je krijgt een telefoontje met de aankomsttijd.</li>
                    </ol>
                    <p class="breakdown-danger"><strong>In gevaar?</strong> Bel eerst het noodnummer <strong>112</strong>.</p>
                </aside>

                <section class="account-card breakdown-confirmation" id="breakdown-confirmation" aria-labelledby="confirmation-title" role="status" hidden>
                    <h2 id="confirmation-title">Je pechoproep is verstuurd</h2>
                    <p>Blijf op een veilige plek. Een depanneur is onderweg en we bellen je binnenkort.</p>

                    <dl class="account-list">
                        <div>
                            <dt>Referentie</dt>
                            <dd id="confirm-reference"></dd>
                        </div>
                        <div>
                            <dt>Voertuig</dt>
                            <dd id="confirm-vehicle"></dd>
                        </div>
                        <div>
                            <dt>Soort pech</dt>
                            <dd id="confirm-problem"></dd>
                        </div>
                        <div>
                            <dt>Locatie</dt>
                            <dd id="confirm-location"></dd>
                        </div>
                        <div>
                            <dt>Telefoonnummer</dt>
                            <dd id="confirm-phone"></dd>
                        </div>
                    </dl>

                    <button class="btn btn-orange" type="button" id="new-breakdown">Nieuwe pechoproep plaatsen</button>
                </section>
            </div>
        </div>
    </main>

    <footer class="footer">
        <div class="container">
            <div class="copyright">&copy; 2026 Pechverhelping. Alle rechten voorbehouden.</div>
        </div>
    </footer>

    <script>
        const form = document.getElementById('breakdown-form');
        const formCard = document.getElementById('breakdown-form-card');
        const infoCard = document.querySelector('.breakdown-info');
        const confirmation = document.getElementById('breakdown-confirmation');
        const errorBox = document.getElementById('breakdown-error');

        const vehicleSelect = document.getElementById('vehicle');
        const problemSelect = document.getElementById('problem-type');
        const locationInput = document.getElementById('location');
        const descriptionInput = document.getElementById('description');
        const phoneInput = document.getElementById('phone');
        const safeCheckbox = document.getElementById('safe');

        // Tijdelijk: een verzonnen referentienummer, later komt dit uit de backend
        function makeReference() {
            return '#' + (1000 + Math.floor(Math.random() * 9000));
        }

        function selectedText(select) {
            return select.options[select.selectedIndex].text;
        }

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            errorBox.hidden = true;

            const errors = [];
            if (vehicleSelect.value === '') {
                errors.push('Kies een voertuig.');
            }
            if (problemSelect.value === '') {
                errors.push('Kies de soort pech.');
            }
            if (locationInput.value.trim() === '') {
                errors.push('Vul de locatie in.');
            }
            if (descriptionInput.value.trim().length < 10) {
                errors.push('Omschrijf het probleem in minstens 10 tekens.');
            }
            if (!/^\+?[0-9\s\/.-]{8,15}$/.test(phoneInput.value.trim())) {
                errors.push('Vul een geldig telefoonnummer in.');
            }
            if (!safeCheckbox.checked) {
                errors.push('Bevestig dat je op een veilige plek staat.');
            }

            if (errors.length > 0) {
                errorBox.textContent = errors.join(' ');
                errorBox.hidden = false;
                return;
            }

            // Bevestiging tonen met de ingevulde gegevens (textContent, dus veilig)
            document.getElementById('confirm-reference').textContent = makeReference();
            document.getElementById('confirm-vehicle').textContent = selectedText(vehicleSelect);
            document.getElementById('confirm-problem').textContent = selectedText(problemSelect);
            document.getElementById('confirm-location').textContent = locationInput.value.trim();
            document.getElementById('confirm-phone').textContent = phoneInput.value.trim();

            formCard.hidden = true;
            infoCard.hidden = true;
            confirmation.hidden = false;
            confirmation.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });

        document.getElementById('new-breakdown').addEventListener('click', function () {
            form.reset();
            confirmation.hidden = true;
            formCard.hidden = false;
            infoCard.hidden = false;
        });
    </script>
</body>
</html>