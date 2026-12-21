<?php

require_once __DIR__ . '/bootstrap.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profiel | Pechverhelping</title>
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
                    <li><a href="profiel.php" aria-current="page">Profiel</a></li>
                    <li><a href="voertuigen.php">Mijn voertuigen</a></li>
                    <li><a href="#">Lidmaatschap</a></li>
                    <li><a href="#">Mijn pechoproepen</a></li>
                    <li>
                        <form method="post" action="logout.php" class="logout-form">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                            <button type="submit" class="account-logout-button">Uitloggen</button>
                        </form>
                    </li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="account-main">
        <div class="container">
            <section class="account-intro" aria-labelledby="profile-title">
                <p class="eyebrow">KLANTENZONE</p>
                <h1 id="profile-title">Mijn profiel</h1>
                <p>Bekijk en wijzig je persoonlijke gegevens.</p>
            </section>

            <section class="account-card account-form-card" aria-labelledby="form-title">
                <h2 id="form-title">Mijn gegevens</h2>
                <p class="register-required-note">Velden met <span aria-hidden="true">*</span> zijn verplicht.</p>

                <div class="register-message register-message-success" id="profile-success" role="status" hidden></div>

                <form id="profile-form">
                    <div class="register-field-row">
                        <div class="register-field">
                            <label for="first-name">Voornaam <span aria-hidden="true">*</span></label>
                            <input type="text" id="first-name" name="first_name" value="Soraya" autocomplete="given-name" required>
                        </div>
                        <div class="register-field">
                            <label for="last-name">Achternaam <span aria-hidden="true">*</span></label>
                            <input type="text" id="last-name" name="last_name" value="Ech Chentouf" autocomplete="family-name" required>
                        </div>
                    </div>

                    <div class="register-field">
                        <label for="email">E-mailadres <span aria-hidden="true">*</span></label>
                        <input type="email" id="email" name="email" value="sorayaechchentouf@gmail.com" autocomplete="email" required>
                    </div>

                    <div class="register-field">
                        <label for="phone">Telefoonnummer <span aria-hidden="true">*</span></label>
                        <input type="tel" id="phone" name="phone" value="0489.08.88.45" autocomplete="tel" required>
                    </div>

                    <button class="btn btn-orange register-submit" type="submit">Gegevens opslaan</button>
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
        const profileForm = document.getElementById('profile-form');
        const successMessage = document.getElementById('profile-success');

        profileForm.addEventListener('submit', function (event) {
            event.preventDefault();
            successMessage.textContent = 'Je profiel is opgeslagen.';
            successMessage.hidden = false;
        });
    </script>
</body>
</html>