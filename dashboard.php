<?php

require_once __DIR__ . '/bootstrap.php';

use Pechverhelping\Database\Database;
use Pechverhelping\User;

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

$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$profile = [
    'first_name' => '',
    'last_name' => '',
    'email' => '',
    'phone' => '',
];
$dashboard = [
    'vehicle_count' => 0,
    'membership_end_date' => null,
    'latest_call_date' => null,
    'latest_call_status' => null,
];
$loadError = false;

try {
    $database = (new Database())->connect();
    $user = new User($database);
    $loadedProfile = $user->getProfile((int) $_SESSION['user_id']);

    if ($loadedProfile !== null) {
        $profile = $loadedProfile;
    } else {
        $loadError = true;
    }

    $dashboard = $user->getDashboardSummary((int) $_SESSION['user_id']);
} catch (\Throwable $exception) {
    $loadError = true;
}

$fullName = trim($profile['first_name'] . ' ' . $profile['last_name']);

$formatDate = static function (?string $date): string {
    if ($date === null || $date === '') {
        return 'Nog beschikbaar';
    }

    $dateTime = DateTimeImmutable::createFromFormat('Y-m-d', substr($date, 0, 10));
    if ($dateTime === false) {
        return $date;
    }

    return $dateTime->format('d/m/Y');
};

$statusLabels = [
    'open' => 'open',
    'accepted' => 'aangenomen',
    'on_the_way' => 'onderweg',
    'on_site' => 'ter plaatse',
    'closed' => 'afgehandeld',
];
$latestCallStatus = $dashboard['latest_call_status'] === null
    ? 'Nog geen oproep'
    : 'Status: ' . ($statusLabels[$dashboard['latest_call_status']] ?? $dashboard['latest_call_status']);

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
    <?php require __DIR__ . '/includes/customer-header.php'; ?>

    <main class="account-main">
        <div class="container">
            <section class="account-intro" aria-labelledby="dashboard-title">
                <p class="eyebrow">KLANTENZONE</p>
                <h1 id="dashboard-title">Welkom<?= $fullName !== '' ? ', ' . $escape($fullName) : '' ?></h1>
                <p>Hier zie je jouw lidmaatschap, je voertuigen en je laatste pechoproep.</p>
                <div class="account-intro-actions">
                    <a href="#" class="btn btn-orange">Pechoproep plaatsen</a>
                    <a href="p-geschiedenis.php?view=current" class="btn btn-outline">Mijn huidige oproep bekijken</a>
                </div>
            </section>

            <?php if ($loadError): ?>
                <div class="register-message register-message-error" role="alert">
                    Sommige gegevens konden niet worden geladen. Probeer het later opnieuw.
                </div>
            <?php endif; ?>

            <section class="dashboard-grid" aria-label="Overzicht">
                <article class="account-card">
                    <h2>Lidmaatschap</h2>
                    <p class="account-card-value"><?= $dashboard['membership_end_date'] === null ? 'Niet actief' : 'Actief' ?></p>
                    <p class="account-card-text"><?= $dashboard['membership_end_date'] === null ? 'Er is geen betaald actief lidmaatschap' : 'Geldig tot ' . $escape($formatDate($dashboard['membership_end_date'])) ?></p>
                    <a href="#" class="account-card-link">Lidmaatschap bekijken</a>
                </article>

                <article class="account-card">
                    <h2>Mijn voertuigen</h2>
                    <p class="account-card-value"><?= $escape((string) $dashboard['vehicle_count']) ?></p>
                    <p class="account-card-text">Geregistreerde voertuigen</p>
                    <a href="voertuigen.php"class="account-card-link">Voertuigen beheren</a>
                </article>

                <article class="account-card">
                    <h2>Laatste pechoproep</h2>
                    <p class="account-card-value"><?= $escape($formatDate($dashboard['latest_call_date'])) ?></p>
                    <p class="account-card-text"><?= $escape($latestCallStatus) ?></p>
                    <a href="p-geschiedenis.php" class="account-card-link">Alle oproepen bekijken</a>
                </article>
            </section>

            <section class="account-card account-profile-summary" aria-labelledby="summary-title">
                <h2 id="summary-title">Mijn gegevens</h2>
                <dl class="account-list">
                    <div>
                        <dt>Naam</dt>
                        <dd><?= $fullName !== '' ? $escape($fullName) : 'Niet beschikbaar' ?></dd>
                    </div>
                    <div>
                        <dt>E-mailadres</dt>
                        <dd><?= $profile['email'] !== '' ? $escape($profile['email']) : 'Niet beschikbaar' ?></dd>
                    </div>
                    <div>
                        <dt>Telefoonnummer</dt>
                        <dd><?= $profile['phone'] !== '' ? $escape($profile['phone']) : 'Niet ingevuld' ?></dd>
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