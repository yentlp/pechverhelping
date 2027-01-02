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
    <title>Pechverhelper toevoegen | Pechverhelping</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body class="admin-dashboard-page">
    <?php require __DIR__ . '/includes/admin-header.php'; ?>

    <main class="admin-main">
        <header class="admin-page-header">
            <p class="admin-page-label">ADMINOMGEVING</p>
            <h1>Pechverhelper toevoegen</h1>
            <p>Vul de gegevens van de nieuwe pechverhelper in.</p>
            <p>
                <a class="admin-customer-link" href="admin-pechverhelpers.php">
                    ← Terug naar het overzicht van pechverhelpers
                </a>
            </p>
        </header>

        <div class="admin-message admin-message-error" id="form-errors" role="alert" style="display: none;"></div>
        <div class="admin-message admin-message-success" id="form-success" role="status" style="display: none;"></div>

        <form class="admin-customer-form" id="mechanic-form" novalidate>
            <div>
                <label for="first_name">Voornaam</label>
                <input type="text" id="first_name" name="first_name" required>
            </div>

            <div>
                <label for="last_name">Achternaam</label>
                <input type="text" id="last_name" name="last_name" required>
            </div>

            <div>
                <label for="email">E-mailadres</label>
                <input type="email" id="email" name="email" required>
            </div>

            <div>
                <label for="phone">Telefoonnummer</label>
                <input type="tel" id="phone" name="phone" placeholder="bv. 0470 12 34 56" required>
            </div>

            <div>
                <label for="password">Wachtwoord</label>
                <input type="password" id="password" name="password" minlength="8" required>
            </div>

            <div>
                <label for="password_confirm">Bevestig wachtwoord</label>
                <input type="password" id="password_confirm" name="password_confirm" minlength="8" required>
            </div>

            <button type="submit">Pechverhelper toevoegen</button>

            <a href="admin-pechverhelpers.php">Annuleren</a>
        </form>

    </main>

    <script>
        const form = document.getElementById('mechanic-form');
        const errorBox = document.getElementById('form-errors');
        const successBox = document.getElementById('form-success');

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            errorBox.style.display = 'none';
            successBox.style.display = 'none';

            const firstName = document.getElementById('first_name').value.trim();
            const lastName = document.getElementById('last_name').value.trim();
            const email = document.getElementById('email').value.trim();
            const phone = document.getElementById('phone').value.trim();
            const password = document.getElementById('password').value;
            const passwordConfirm = document.getElementById('password_confirm').value;

            const errors = [];
            if (firstName === '') {
                errors.push('Vul de voornaam in.');
            }
            if (lastName === '') {
                errors.push('Vul de achternaam in.');
            }
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                errors.push('Vul een geldig e-mailadres in.');
            }
            if (!/^\+?[0-9\s\/.-]{8,15}$/.test(phone)) {
                errors.push('Vul een geldig telefoonnummer in.');
            }
            if (password.length < 8) {
                errors.push('Het wachtwoord moet minstens 8 tekens bevatten.');
            }
            if (password !== passwordConfirm) {
                errors.push('De wachtwoorden komen niet overeen.');
            }

            if (errors.length > 0) {
                errorBox.innerHTML = '';
                errors.forEach(function (message) {
                    const paragraph = document.createElement('p');
                    paragraph.textContent = message;
                    errorBox.appendChild(paragraph);
                });
                errorBox.style.display = 'block';
                return;
            }

            // Tijdelijk: enkel een melding tonen, later komt hier de backend
            successBox.innerHTML = '';
            const paragraph = document.createElement('p');
            paragraph.textContent = 'De pechverhelper is succesvol toegevoegd.';
            successBox.appendChild(paragraph);
            successBox.style.display = 'block';
            form.reset();
        });
    </script>
</body>

</html>