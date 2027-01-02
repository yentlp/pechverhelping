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
    <title>Lidmaatschap aanvragen | Pechverhelping</title>
    <link rel="stylesheet" href="css/style.css?v=12">
</head>

<body class="account-page">
    <?php require __DIR__ . '/includes/customer-header.php'; ?>

    <main class="account-main">
        <div class="container">
            <section class="account-intro" aria-labelledby="membership-title">
                <p class="eyebrow">KLANTENZONE</p>
                <h1 id="membership-title">Lidmaatschap aanvragen</h1>
                <p>Kies het voertuig dat je wilt laten dekken en de datum waarop je lidmaatschap start.</p>
            </section>

            <div class="membership-layout">
                <section class="account-card account-form-card" aria-labelledby="request-title">
                    <h2 id="request-title">Jouw aanvraag</h2>
                    <p class="register-required-note">Velden met <span aria-hidden="true">*</span> zijn verplicht.</p>

                    <div class="register-message register-message-error" id="membership-error" role="alert" hidden></div>
                    <div class="register-message register-message-success" id="membership-success" role="status" hidden></div>

                    <form id="membership-form" novalidate>
                        <div class="register-field">
                            <label for="vehicle">Voertuig <span aria-hidden="true">*</span></label>
                            <select id="vehicle" name="vehicle_id" required>
                                <option value="">Kies een voertuig</option>
                                <option value="1">1-AAA-101 – Volkswagen Golf</option>
                                <option value="2">1-AAA-102 – Toyota Yaris</option>
                            </select>
                        </div>

                        <div class="register-field">
                            <label for="start-date">Startdatum <span aria-hidden="true">*</span></label>
                            <input type="date" id="start-date" name="start_date" required>
                            <small>Je lidmaatschap loopt één jaar vanaf deze datum.</small>
                        </div>

                        <div class="register-field membership-terms">
                            <label class="membership-checkbox">
                                <input type="checkbox" id="terms" name="terms" required>
                                <span>Ik ga akkoord met de voorwaarden <span aria-hidden="true">*</span></span>
                            </label>
                        </div>

                        <button class="btn btn-orange register-submit" type="submit">Lidmaatschap aanvragen</button>
                    </form>

                    <p class="register-demo-note">Dit is een voorbeeldformulier. Je aanvraag wordt niet bewaard.</p>
                </section>

                <aside class="account-card membership-price" aria-labelledby="price-title">
                    <h2 id="price-title">Prijsoverzicht</h2>

                    <dl class="account-list">
                        <div>
                            <dt>Basisprijs (incl. btw)</dt>
                            <dd id="base-price">€ 120,00</dd>
                        </div>
                        <div>
                            <dt>Korting</dt>
                            <dd id="discount">0%</dd>
                        </div>
                        <div>
                            <dt>Looptijd</dt>
                            <dd id="period">Kies een startdatum</dd>
                        </div>
                    </dl>

                    <p class="membership-total-label">Totaal per jaar</p>
                    <p class="account-card-value" id="total-price">€ 120,00</p>
                </aside>
            </div>
        </div>
    </main>

    <footer class="footer">
        <div class="container">
            <div class="copyright">&copy; 2026 Pechverhelping. Alle rechten voorbehouden.</div>
        </div>
    </footer>

    <script>
        // Tijdelijke voorbeeldgegevens, later vervangen door echte data uit de backend
        const BASE_PRICE = 120;
        const DISCOUNT_PERCENTAGE = 0;

        const form = document.getElementById('membership-form');
        const startDateInput = document.getElementById('start-date');
        const errorBox = document.getElementById('membership-error');
        const successBox = document.getElementById('membership-success');

        function formatEuro(amount) {
            return '€ ' + amount.toFixed(2).replace('.', ',');
        }

        function formatDate(date) {
            return date.toLocaleDateString('nl-BE');
        }

        function updatePrice() {
            const total = BASE_PRICE * (1 - DISCOUNT_PERCENTAGE / 100);
            document.getElementById('base-price').textContent = formatEuro(BASE_PRICE);
            document.getElementById('discount').textContent = DISCOUNT_PERCENTAGE + '%';
            document.getElementById('total-price').textContent = formatEuro(total);

            if (startDateInput.value) {
                const start = new Date(startDateInput.value);
                const end = new Date(start);
                end.setFullYear(end.getFullYear() + 1);
                end.setDate(end.getDate() - 1);
                document.getElementById('period').textContent = formatDate(start) + ' t.e.m. ' + formatDate(end);
            } else {
                document.getElementById('period').textContent = 'Kies een startdatum';
            }
        }

        // Startdatum mag niet in het verleden liggen
        startDateInput.min = new Date().toISOString().split('T')[0];
        startDateInput.addEventListener('change', updatePrice);

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            errorBox.hidden = true;
            successBox.hidden = true;

            const errors = [];
            if (document.getElementById('vehicle').value === '') {
                errors.push('Kies een voertuig.');
            }
            if (startDateInput.value === '') {
                errors.push('Kies een startdatum.');
            } else if (startDateInput.value < startDateInput.min) {
                errors.push('De startdatum mag niet in het verleden liggen.');
            }
            if (!document.getElementById('terms').checked) {
                errors.push('Ga akkoord met de voorwaarden.');
            }

            if (errors.length > 0) {
                errorBox.textContent = errors.join(' ');
                errorBox.hidden = false;
                return;
            }

            successBox.textContent = 'Je aanvraag is verstuurd.';
            successBox.hidden = false;
            form.reset();
            updatePrice();
        });

        updatePrice();
    </script>
</body>
</html>