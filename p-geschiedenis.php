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
            </div>

            <div class="mechanic-open-list">

                <?php if (empty($openCalls)): ?>

                    <p>Er zijn momenteel geen open oproepen.</p>

                <?php else: ?>

                    <?php foreach ($openCalls as $call): ?>

                        <article class="mechanic-open-card">

                            <span class="mechanic-status mechanic-status-open">
                                Open
                            </span>

                            <h3>
                                Oproep #<?php echo htmlspecialchars($call['id']); ?>
                            </h3>

                            <p>
                                <strong>Locatie:</strong>
                                <?php echo htmlspecialchars($call['location']); ?>
                            </p>

                            <p>
                                <strong>Probleem:</strong>
                                <?php echo htmlspecialchars($call['problem_description']); ?>
                            </p>

                            <p>
                                <strong>Binnengekomen:</strong>
                                <?php echo htmlspecialchars($call['created_at']); ?>
                            </p>

                            <button type="button" class="open-call-details">
                                Bekijk details
                            </button>

                            <dialog class="call-dialog"
                                aria-labelledby="call-title-<?php echo htmlspecialchars($call['id']); ?>">

                                <div class="call-dialog-header">

                                    <div>

                                        <h2 id="call-title-<?php echo htmlspecialchars($call['id']); ?>">
                                            <?php echo htmlspecialchars($call['first_name']); ?>
                                            <?php echo htmlspecialchars($call['last_name']); ?>
                                        </h2>

                                        <p class="call-dialog-reference">
                                            Oproep #<?php echo htmlspecialchars($call['id']); ?>
                                        </p>

                                    </div>

                                    <button
                                        type="button"
                                        class="close-call-details"
                                        aria-label="Sluiten">
                                        &times;
                                    </button>

                                </div>

                                <h3>Oproep</h3>

                                <p>
                                    <strong>Locatie:</strong>
                                    <?php echo htmlspecialchars($call['location']); ?>
                                </p>

                                <p>
                                    <strong>Probleem:</strong>
                                    <?php echo htmlspecialchars($call['problem_description']); ?>
                                </p>

                                <p>
                                    <strong>Binnengekomen:</strong>
                                    <?php echo htmlspecialchars($call['created_at']); ?>
                                </p>

                                <h3>Voertuig</h3>

                                <p>
                                    <strong>Nummerplaat:</strong>
                                    <?php echo htmlspecialchars($call['license_plate']); ?>
                                </p>

                                <p>
                                    <strong>Merk:</strong>
                                    <?php echo htmlspecialchars($call['brand']); ?>
                                </p>

                                <p>
                                    <strong>Model:</strong>
                                    <?php echo htmlspecialchars($call['model']); ?>
                                </p>

                                <p>
                                    <strong>Kleur:</strong>
                                    <?php echo htmlspecialchars($call['color']); ?>
                                </p>

                                <div class="call-dialog-actions">

                                    <form method="post" action="p-dashboard.php">

                                        <input
                                            type="hidden"
                                            name="call_id"
                                            value="<?php echo htmlspecialchars($call['id']); ?>"
                                        >

                                        <button type="submit" name="accept_call">
                                            Oproep aannemen
                                        </button>

                                    </form>

                                    <button type="button" disabled>
                                        Oproep weigeren
                                    </button>

                                </div>

                            </dialog>

                        </article>

                    <?php endforeach; ?>

                <?php endif; ?>

            </div>

        </aside>

    </div>

    <script src="js/p-dashboard.js"></script>

</body>
</html>