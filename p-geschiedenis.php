<?php

require_once __DIR__ . '/bootstrap.php';

use Pechverhelping\BreakdownCall;
use Pechverhelping\Mechanic;

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if (
    !isset($_SESSION['role']) ||
    !in_array($_SESSION['role'], ['mechanic', 'customer'], true)
) {
    header('Location: login.php');
    exit;
}

$userId = (int) $_SESSION['user_id'];
$role = $_SESSION['role'];
$breakdownCall = new BreakdownCall();
$showCurrentOnly = $role === 'customer'
    && ($_GET['view'] ?? '') === 'current';
$escape = static fn ($value): string => //static funtion 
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

if ($role === 'mechanic') {
    $history = $breakdownCall->getHistory($userId);
    $openCalls = $breakdownCall->getOpenCalls();
    $mechanic = new Mechanic();
    $mechanicData = $mechanic->getById($userId);
    $pageTitle = 'Geschiedenis pechverhelper';
} else {
    $customerCalls = $breakdownCall->getCustomerCalls($userId);
    $customerHistory = $breakdownCall->getCustomerHistory($userId);
    $historyLastYearCount = $breakdownCall->countCustomerHistoryLastYear($userId);
    $pageTitle = $showCurrentOnly ? 'Mijn huidige oproepen' : 'Mijn pechoproepen';
}
?>
<!DOCTYPE html>
<html lang="nl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $escape($pageTitle) ?> | Pechverhelping</title>
    <link rel="stylesheet" href="css/style.css?v=8">
</head>

<body class="<?= $role === 'customer'
    ? ('account-page' . ($showCurrentOnly ? ' current-calls-page' : ''))
    : 'mechanic-dashboard-page' ?>">

<?php if ($role === 'customer'): ?>
    <?php require __DIR__ . '/includes/customer-header.php'; ?>

    <main class="account-main">
        <div class="container">
            <header class="account-intro">
                <p class="eyebrow">KLANTENZONE</p>
                <h1><?= $showCurrentOnly ? 'Mijn huidige oproepen' : 'Mijn pechoproepen' ?></h1>
                <p><?= $showCurrentOnly
                    ? 'Bekijk alleen je huidige pechoproepen.'
                    : 'Bekijk je huidige oproepen en je oproepgeschiedenis.' ?></p>
                <a href="dashboard.php" class="btn btn-outline">Terug naar dashboard</a>
            </header>

            <section class="account-call-section" aria-labelledby="open-customer-calls-title">
                <h2 id="open-customer-calls-title">Huidige oproepen</h2>

                <?php if (empty($customerCalls)): ?>
                    <p class="account-empty-message">Je hebt momenteel geen actieve pechoproepen.</p>
                <?php else: ?>
                    <div class="account-call-grid">
                        <?php foreach ($customerCalls as $call): ?>
                            <article class="account-call-card">
                                <span class="account-call-status">
                                    <?= $escape($statusLabels[$call['status']] ?? $call['status']) ?>
                                </span>
                                <h3>Oproep #<?= (int) $call['id'] ?></h3>
                                <dl class="account-call-list">
                                    <div>
                                        <dt>Locatie</dt>
                                        <dd><?= $escape($call['location']) ?></dd>
                                    </div>
                                    <div>
                                        <dt>Probleem</dt>
                                        <dd><?= $escape($call['problem_description']) ?></dd>
                                    </div>
                                    <div>
                                        <dt>Aangemaakt</dt>
                                        <dd><?= $escape($formatDate($call['created_at'])) ?></dd>
                                    </div>
                                </dl>
                                <a class="account-card-link"
                                   href="p-oproep-user.php?id=<?= (int) $call['id'] ?>">
                                    Details bekijken
                                </a>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <?php if (!$showCurrentOnly): ?>
            <section class="account-call-section" aria-labelledby="customer-history-title">
                <div class="account-history-heading">
                    <h2 id="customer-history-title">Oproepgeschiedenis</h2>
                    <p>
                        <?= (int) $historyLastYearCount ?>
                        <?= $historyLastYearCount === 1 ? 'oproep' : 'oproepen' ?>
                        in het voorbije jaar
                    </p>
                </div>

                <?php if (empty($customerHistory)): ?>
                    <p class="account-empty-message">Je hebt nog geen afgehandelde pechoproepen.</p>
                <?php else: ?>
                    <div class="account-call-grid">
                        <?php foreach ($customerHistory as $call): ?>
                            <article class="account-call-card">
                                <span class="account-call-status account-call-status-closed">Afgehandeld</span>
                                <h3>Oproep #<?= (int) $call['id'] ?></h3>
                                <dl class="account-call-list">
                                    <div>
                                        <dt>Locatie</dt>
                                        <dd><?= $escape($call['location']) ?></dd>
                                    </div>
                                    <div>
                                        <dt>Afgesloten</dt>
                                        <dd><?= $escape($formatDate($call['closed_at'])) ?></dd>
                                    </div>
                                </dl>
                                <a class="account-card-link"
                                   href="p-oproep-user.php?id=<?= (int) $call['id'] ?>">
                                    Details bekijken
                                </a>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
            <?php endif; ?>
        </div>
    </main>

    <footer class="footer">
        <div class="container">
            <div class="copyright">&copy; 2026 Pechverhelping. Alle rechten voorbehouden.</div>
        </div>
    </footer>
<?php else: ?>
    <?php require __DIR__ . '/includes/mechanic-header.php'; ?>

    <div class="mechanic-layout">
        <main class="mechanic-content">
            <div class="mechanic-content-inner">
                <header class="mechanic-page-header">
                    <p class="mechanic-page-label">
                        <?= $escape($mechanicData['first_name'] ?? '') ?>
                        <?= $escape($mechanicData['last_name'] ?? '') ?>
                    </p>
                    <h1>Geschiedenis</h1>
                    <p class="mechanic-page-date">Bekijk je afgewerkte oproepen.</p>
                </header>

                <section aria-labelledby="history-title">
                    <h2 id="history-title">Afgewerkte oproepen</h2>

                    <?php if (empty($history)): ?>
                        <p>Je hebt nog geen afgewerkte oproepen.</p>
                    <?php else: ?>
                        <div class="mechanic-calls">
                            <?php foreach ($history as $call): ?>
                                <article class="mechanic-call">
                                    <span class="mechanic-status mechanic-status-active">Afgewerkt</span>
                                    <h3>
                                        <?= $escape($call['first_name']) ?>
                                        <?= $escape($call['last_name']) ?>
                                    </h3>
                                    <p><strong>Oproep:</strong> #<?= (int) $call['id'] ?></p>
                                    <p><strong>Nummerplaat:</strong> <?= $escape($call['license_plate']) ?></p>
                                    <p><strong>Locatie:</strong> <?= $escape($call['location']) ?></p>
                                    <p><strong>Probleem:</strong> <?= $escape($call['problem_description']) ?></p>
                                    <p><strong>Afgesloten op:</strong> <?= $escape($call['closed_at']) ?></p>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>
            </div>
        </main>

        <aside class="mechanic-open-panel" aria-labelledby="open-calls-title">
            <div class="mechanic-open-panel-heading">
                <h2 id="open-calls-title">Open oproepen</h2>
                <p>De oudste oproep staat bovenaan.</p>
            </div>
            <div class="mechanic-open-list">
                <?php require __DIR__ . '/includes/open-calls.php'; ?>
            </div>
        </aside>
    </div>
<?php endif; ?>

</body>
</html>