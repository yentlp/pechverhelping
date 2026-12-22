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
    <title>Dashboard | Pechverhelping</title>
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
                    <li><a href="dashboard.php" aria-current="page">Dashboard</a></li>
                    <li><a href="profiel.php">Profiel</a></li>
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
            <section class="account-intro" aria-labelledby="dashboard-title">
                <p class="eyebrow">KLANTENZONE</p>
                <h1 id="dashboard-title">Welkom, Soraya</h1>
                <p>Hier zie je jouw lidmaatschap, je voertuigen en je laatste pechoproep.</p>
                <a href="#" class="btn btn-orange">Pechoproep plaatsen</a>
            </section>

            <section class="dashboard-grid" aria-label="Overzicht">
                <article class="account-card">
                    <h2>Lidmaatschap</h2>
                    <p class="account-card-value">Actief</p>
                    <p class="account-card-text">Geldig tot 31/12/2026</p>
                    <a href="#" class="account-card-link">Lidmaatschap bekijken</a>
                </article>

                <article class="account-card">
                    <h2>Mijn voertuigen</h2>
                    <p class="account-card-value">2</p>
                    <p class="account-card-text">Geregistreerde voertuigen</p>
                    <a href="voertuigen.php"class="account-card-link">Voertuigen beheren</a>
                </article>

                <article class="account-card">
                    <h2>Laatste pechoproep</h2>
                    <p class="account-card-value">12/11/2026</p>
                    <p class="account-card-text">Status: afgehandeld</p>
                    <a href="#" class="account-card-link">Alle oproepen bekijken</a>
                </article>
            </section>

            <section class="account-card account-profile-summary" aria-labelledby="summary-title">
                <h2 id="summary-title">Mijn gegevens</h2>
                <dl class="account-list">
                    <div>
                        <dt>Naam</dt>
                        <dd>Soraya Ech Chentouf</dd>
                    </div>
                    <div>
                        <dt>E-mailadres</dt>
                        <dd>sorayaechchentouf@gmail.com</dd>
                    </div>
                    <div>
                        <dt>Telefoonnummer</dt>
                        <dd>0489.08.88.45</dd>
                    </div>
                </dl>
                <a href="profiel.php" class="btn btn-outline">Gegevens wijzigen</a>
            </section>
        </div>
    </main>

    <footer class="footer">
        <div class="container">
            <div class="copyright">&copy; 2026 Pechverhelping. Alle rechten voorbehouden.</div>
        </div>
    </footer>
</body>
</html>