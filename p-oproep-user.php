<?php

require_once __DIR__ . '/bootstrap.php';

use Pechverhelping\BreakdownCall;

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    header('Location: login.php');
    exit;
}

$callId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);

if ($callId === false || $callId === null) {
    http_response_code(404);
    exit('Oproep niet gevonden.');
}

$call = (new BreakdownCall())->getCustomerCall((int) $callId, (int) $_SESSION['user_id']);

if ($call === null) {
    http_response_code(404);
    exit('Oproep niet gevonden.');
}

$escape = static fn ($value): string =>
    htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

$formatDate = static function (?string $date): string {
    if ($date === null || $date === '') {
        return 'Nog niet beschikbaar';
    }

    $timestamp = strtotime($date);
    return $timestamp === false
        ? (string) $date
        : date('d-m-Y H:i', $timestamp);
};

$statusLabels = [
    'open' => 'Open',
    'accepted' => 'Aangenomen',
    'on_the_way' => 'Onderweg',
    'on_site' => 'Ter plaatse',
    'closed' => 'Afgehandeld',
];
$statusLabel = $statusLabels[$call['status']] ?? $call['status'];
?>
<!DOCTYPE html>
<html lang="nl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Oproep #<?= (int) $call['id'] ?> | Pechverhelping</title>
    <link rel="stylesheet" href="css/style.css?v=7">
</head>

<body class="account-page">
    <?php require __DIR__ . '/includes/customer-header.php'; ?>

    <main class="account-main">
        <div class="container">
            <header class="account-intro">
                <p class="eyebrow">PECHOPROEP</p>
                <h1>Oproep #<?= (int) $call['id'] ?></h1>
                <p>Details van je pechoproep.</p>
                <a href="p-geschiedenis.php" class="btn btn-outline">Terug naar mijn oproepen</a>
            </header>

            <article class="account-card account-call-detail" aria-labelledby="call-detail-title">
                <div class="account-call-detail-heading">
                    <h2 id="call-detail-title">Oproepinformatie</h2>
                    <span class="account-call-status"><?= $escape($statusLabel) ?></span>
                </div>

                <dl class="account-list account-detail-list">
                    <div>
                        <dt>Aangemaakt op</dt>
                        <dd><?= $escape($formatDate($call['created_at'])) ?></dd>
                    </div>
                    <div>
                        <dt>Locatie</dt>
                        <dd><?= $escape($call['location']) ?></dd>
                    </div>
                    <div>
                        <dt>Probleem</dt>
                        <dd><?= $escape($call['problem_description']) ?></dd>
                    </div>
                    <div>
                        <dt>Status</dt>
                        <dd><?= $escape($statusLabel) ?></dd>
                    </div>
                    <?php if ($call['status'] === 'closed'): ?>
                        <div>
                            <dt>Afgesloten op</dt>
                            <dd><?= $escape($formatDate($call['closed_at'])) ?></dd>
                        </div>
                        <div>
                            <dt>Oplossing</dt>
                            <dd><?= $call['resolution_notes'] !== null && $call['resolution_notes'] !== ''
                                ? $escape($call['resolution_notes'])
                                : 'Geen oplossingsnotities beschikbaar.' ?></dd>
                        </div>
                    <?php endif; ?>
                </dl>

                <h2 class="account-detail-subtitle">Voertuig</h2>
                <dl class="account-list account-detail-list">
                    <div>
                        <dt>Nummerplaat</dt>
                        <dd><?= $escape($call['license_plate']) ?></dd>
                    </div>
                    <div>
                        <dt>Voertuig</dt>
                        <dd><?= $escape(trim($call['brand'] . ' ' . $call['model'])) ?></dd>
                    </div>
                    <div>
                        <dt>Kleur</dt>
                        <dd><?= $escape($call['color']) ?></dd>
                    </div>
                </dl>
            </article>
        </div>
    </main>

    <footer class="footer">
        <div class="container">
            <div class="copyright">&copy; 2026 Pechverhelping. Alle rechten voorbehouden.</div>
        </div>
    </footer>
</body>
</html>
