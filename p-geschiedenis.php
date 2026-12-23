<?php

require_once(__DIR__ . "/bootstrap.php");

// Redirect visitors who are not logged in.
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Redirect users who are not mechanics.
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'mechanic') {
    header('Location: login.php');
    exit;
}

use Pechverhelping\BreakdownCall;
use Pechverhelping\Mechanic;

$mechanicId = (int) $_SESSION['user_id'];

// Get the closed and open calls.
$breakdownCall = new BreakdownCall();
$history = $breakdownCall->getHistory($mechanicId);
$openCalls = $breakdownCall->getOpenCalls();

// Get the selected mechanic.
$mechanic = new Mechanic();
$mechanicData = $mechanic->getById($mechanicId);

?>
<!DOCTYPE html>
<html lang="nl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Geschiedenis pechverhelper</title>

    <link rel="stylesheet" href="css/style.css?v=6">
</head>

<body class="mechanic-dashboard-page">

    <header class="mechanic-topbar">

        <a href="p-dashboard.php" class="mechanic-topbar-logo">
            <span class="mechanic-topbar-logo-icon" aria-hidden="true">
                ↔
            </span>

            <span>
                <strong>Pechverhelping</strong>
                <small>VLAANDEREN • 24/7</small>
            </span>
        </a>

        <nav aria-label="Navigatie pechverhelper">
            <ul class="mechanic-topbar-nav">

                <li>
                    <a href="p-dashboard.php">Dashboard</a>
                </li>

                <li>
                    <span>Open oproepen</span>
                </li>

                <li>
                    <a href="p-geschiedenis.php"
                       class="is-active"
                       aria-current="page">
                        Geschiedenis
                    </a>
                </li>

            </ul>
        </nav>

        <span class="mechanic-topbar-role">Pechverhelper</span>

    </header>

    <div class="mechanic-layout">

        <main class="mechanic-content">

            <div class="mechanic-content-inner">

                <header class="mechanic-page-header">

                    <p class="mechanic-page-label">
                        <?php echo htmlspecialchars($mechanicData['first_name']); ?>
                        <?php echo htmlspecialchars($mechanicData['last_name']); ?>
                    </p>

                    <h1>Geschiedenis</h1>

                    <p class="mechanic-page-date">
                        Bekijk je afgewerkte oproepen.
                    </p>

                </header>

                <section aria-labelledby="history-title">

                    <h2 id="history-title">Afgewerkte oproepen</h2>

                    <?php if (empty($history)): ?>

                        <p>Je hebt nog geen afgewerkte oproepen.</p>

                    <?php else: ?>

                        <div class="mechanic-calls">

                            <?php foreach ($history as $call): ?>

                                <article class="mechanic-call">

                                    <span class="mechanic-status mechanic-status-active">
                                        Afgewerkt
                                    </span>

                                    <h3>
                                        <?php echo htmlspecialchars($call['first_name']); ?>
                                        <?php echo htmlspecialchars($call['last_name']); ?>
                                    </h3>

                                    <p>
                                        <strong>Oproep:</strong>
                                        #<?php echo htmlspecialchars($call['id']); ?>
                                    </p>

                                    <p>
                                        <strong>Nummerplaat:</strong>
                                        <?php echo htmlspecialchars($call['license_plate']); ?>
                                    </p>

                                    <p>
                                        <strong>Locatie:</strong>
                                        <?php echo htmlspecialchars($call['location']); ?>
                                    </p>

                                    <p>
                                        <strong>Probleem:</strong>
                                        <?php echo htmlspecialchars($call['problem_description']); ?>
                                    </p>

                                    <p>
                                        <strong>Afgesloten op:</strong>
                                        <?php echo htmlspecialchars($call['closed_at']); ?>
                                    </p>

                                </article>

                            <?php endforeach; ?>

                        </div>

                    <?php endif; ?>

                </section>

            </div>

        </main>

        <aside class="mechanic-open-panel"
               aria-labelledby="open-calls-title">

            <div class="mechanic-open-panel-heading">
                <h2 id="open-calls-title">Open oproepen</h2>
                <p>De oudste oproep staat bovenaan.</p>
                <p id="calls-last-refresh">Nog niet automatisch vernieuwd.</p>
            </div>

            <div class="mechanic-open-list">

               <?php require __DIR__ . '/includes/open-calls.php'; ?>
            </div>

        </aside>

    </div>

    <script src="js/p-dashboard.js"></script>

</body>
</html>