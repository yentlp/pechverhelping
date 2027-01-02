<?php
require_once __DIR__ . '/bootstrap.php';

// Enkel ingelogde pechverhelpers, net zoals p-dashboard.php.
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'mechanic') {
    header('Location: login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Status aanpassen | Pechverhelping</title>
    <link rel="stylesheet" href="css/style.css?v=12">
</head>

<body class="account-page">
    <?php require __DIR__ . '/includes/mechanic-header.php'; ?>

    <main class="account-main">
        <div class="container">
            <section class="account-intro" aria-labelledby="status-title">
                <p class="eyebrow">PECHVERHELPER</p>
                <h1 id="status-title">Status aanpassen</h1>
                <p>Laat de klant weten hoe ver je staat met deze pechoproep.</p>
                <p><a href="p-dashboard.php">&larr; Terug naar dashboard</a></p>
            </section>

            <div class="status-layout">
                <section class="account-card" aria-labelledby="call-title">
                    <h2 id="call-title">Pechoproep</h2>

                    <dl class="account-list">
                        <div>
                            <dt>Referentie</dt>
                            <dd>#1042</dd>
                        </div>
                        <div>
                            <dt>Voertuig</dt>
                            <dd>1-AAA-101 – Volkswagen Golf</dd>
                        </div>
                        <div>
                            <dt>Soort pech</dt>
                            <dd>Lekke band</dd>
                        </div>
                        <div>
                            <dt>Locatie</dt>
                            <dd>Cremerdijk 8, Mechelen</dd>
                        </div>
                        <div>
                            <dt>Telefoonnummer klant</dt>
                            <dd>0470 12 35 67</dd>
                        </div>
                        <div>
                            <dt>Huidige status</dt>
                            <dd><span class="status-badge" id="current-status">Open</span></dd>
                        </div>
                        <div>
                            <dt>Verwachte aankomst</dt>
                            <dd id="current-arrival">Nog niet ingevuld</dd>
                        </div>
                    </dl>
                </section>

                <section class="account-card account-form-card" aria-labelledby="status-form-title">
                    <h2 id="status-form-title">Status wijzigen</h2>
                    <p class="register-required-note">Velden met <span aria-hidden="true">*</span> zijn verplicht.</p>

                    <div class="register-message register-message-error" id="status-error" role="alert" hidden></div>
                    <div class="register-message register-message-success" id="status-success" role="status" hidden></div>

                    <form id="status-form" novalidate>
                        <div class="register-field">
                            <label for="status">Nieuwe status <span aria-hidden="true">*</span></label>
                            <select id="status" name="status" required>
                                <option value="">Kies een status</option>
                                <option value="open">Open</option>
                                <option value="on_the_way">Onderweg</option>
                                <option value="arrived">Ter plaatse</option>
                                <option value="closed">Afgerond</option>
                            </select>
                        </div>

                        <div class="register-field" id="arrival-field" hidden>
                            <label for="arrival-time">Verwachte aankomsttijd <span aria-hidden="true">*</span></label>
                            <input type="time" id="arrival-time" name="arrival_time">
                            <small>Enkel nodig als je onderweg bent. De klant krijgt deze tijd te zien.</small>
                        </div>

                        <button class="btn btn-orange register-submit" type="submit">Opslaan</button>
                    </form>

                    <p class="register-demo-note"></p>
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
        const form = document.getElementById('status-form');
        const statusSelect = document.getElementById('status');
        const arrivalField = document.getElementById('arrival-field');
        const arrivalInput = document.getElementById('arrival-time');
        const errorBox = document.getElementById('status-error');
        const successBox = document.getElementById('status-success');

        // De aankomsttijd is enkel nodig als de status "onderweg" is
        statusSelect.addEventListener('change', function () {
            const onTheWay = statusSelect.value === 'on_the_way';
            arrivalField.hidden = !onTheWay;
            if (!onTheWay) {
                arrivalInput.value = '';
            }
        });

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            errorBox.hidden = true;
            successBox.hidden = true;

            const errors = [];
            if (statusSelect.value === '') {
                errors.push('Kies een status.');
            }
            if (statusSelect.value === 'on_the_way' && arrivalInput.value === '') {
                errors.push('Vul de verwachte aankomsttijd in.');
            }

            if (errors.length > 0) {
                errorBox.textContent = errors.join(' ');
                errorBox.hidden = false;
                return;
            }

            // Tijdelijk: enkel de weergave bijwerken, later komt hier de backend
            const statusText = statusSelect.options[statusSelect.selectedIndex].text;
            document.getElementById('current-status').textContent = statusText;
            document.getElementById('current-arrival').textContent =
                arrivalInput.value !== '' ? arrivalInput.value : 'Nog niet ingevuld';

            successBox.textContent = 'De status is aangepast naar "' + statusText + '".';
            successBox.hidden = false;
        });
    </script>
</body>
</html>