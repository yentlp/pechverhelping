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

// Create a BreakdownCall object.
$breakdownCall = new BreakdownCall();

$mechanicId = (int) $_SESSION['user_id'];

// Message shown after submitting the form.
$message = '';

// Check whether the accept button was clicked.
if (isset($_POST['accept_call'])) {
    // Check the form token before accepting a call.
    if (
        empty($_SESSION['csrf_token']) ||
        empty($_POST['csrf_token']) ||
        !is_string($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        http_response_code(403);
        exit('De formuliercontrole is verlopen. Vernieuw de pagina en probeer opnieuw.');
    }

    // Check whether a call ID was sent.
    if (!empty($_POST['call_id'])) {
        $callId = $_POST['call_id'];

        // Try to assign the call to the mechanic.
        $accepted = $breakdownCall->acceptCall($callId, $mechanicId);

        if ($accepted) {
            $message = 'De oproep is aangenomen.';
        } else {
            $message = 'De oproep kon niet worden aangenomen. '
                . 'Controleer of je al een actieve oproep hebt '
                . 'of dat de oproep nog beschikbaar is.';
        }
    } else {
        $message = 'Er is geen oproep geselecteerd.';
    }
}

// Get the calls after processing the form.
$openCalls = $breakdownCall->getOpenCalls();
$activeCalls = $breakdownCall->getActiveCalls($mechanicId);

// Get the selected mechanic.
$mechanic = new Mechanic();
$mechanicData = $mechanic->getById($mechanicId);

// Dutch labels for active call statuses.
$statusLabels = [
    'accepted' => 'Aangenomen',
    'on_the_way' => 'Onderweg',
    'on_site' => 'Ter plaatse'
];

// Set the timezone to Brussels.
date_default_timezone_set('Europe/Brussels');

// Format the current date in Dutch.
$dateFormatter = new IntlDateFormatter(
    'nl_BE',
    IntlDateFormatter::FULL,
    IntlDateFormatter::NONE,
    'Europe/Brussels'
);

$today = $dateFormatter->format(time());

?>
<!DOCTYPE html>
<html lang="nl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard pechverhelper | Pechverhelping</title>

    <link rel="stylesheet" href="css/style.css">
</head>

<body class="mechanic-dashboard-page">

    <header class="mechanic-topbar">

        <a href="index.php" class="mechanic-topbar-logo">
            <span class="mechanic-topbar-logo-icon" aria-hidden="true">↔</span>

            <span>
                <strong>Pechverhelping</strong>
                <small>VLAANDEREN • 24/7</small>
            </span>
        </a>

        <nav aria-label="Navigatie pechverhelper">
            <ul class="mechanic-topbar-nav">
                <li>
                    <a href="p-dashboard.php" class="is-active" aria-current="page">
                        Dashboard
                    </a>
                </li>
                <li><span>Mijn oproepen</span></li>
                <li><a href="p-geschiedenis.php">Geschiedenis</a></li>
            </ul>
        </nav>

        <span class="mechanic-topbar-role">Pechverhelper</span>

    </header>

    <div class="mechanic-layout">

        <main class="mechanic-content">

            <div class="mechanic-content-inner">

                <header class="mechanic-page-header">
                    <p class="mechanic-page-label">DASHBOARD</p>

                    <?php if ($mechanicData): ?>
                        <h1>
                            Welkom,
                            <?php echo htmlspecialchars($mechanicData['first_name']); ?>
                        </h1>
                    <?php else: ?>
                        <h1>Welkom, pechverhelper</h1>
                    <?php endif; ?>

                    <p class="mechanic-page-date">
                        <?php echo htmlspecialchars($today); ?>
                    </p>

                    <?php if (!empty($message)): ?>
                        <div class="dashboard-message" role="status">
                            <?php echo htmlspecialchars($message); ?>
                        </div>
                    <?php endif; ?>

                </header>

                <section
                    class="mechanic-section"
                    aria-labelledby="active-calls-title">

                    <div class="mechanic-section-heading">
                        <div>
                            <h2 id="active-calls-title">Mijn actieve oproep</h2>
                            <p>Deze oproepen zijn aan jou toegewezen.</p>
                        </div>
                    </div>

                    <div class="mechanic-calls">

                        <?php if (empty($activeCalls)): ?>

                            <p>Je hebt momenteel geen actieve oproep.</p>

                        <?php else: ?>

                            <?php foreach ($activeCalls as $call): ?>

                                <article class="mechanic-call">

                                    <span class="mechanic-status mechanic-status-active">
                                        <?php echo htmlspecialchars($statusLabels[$call['status']]); ?>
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

                                    <span class="mechanic-coming-soon">
                                        Details bekijken volgt later
                                    </span>

                                </article>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </div>

                </section>

            </div>

        </main>

        <aside
            class="mechanic-open-panel"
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