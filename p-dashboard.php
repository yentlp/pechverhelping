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

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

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

if (isset($_POST['reject_call'])) {
    $message = 'De oproep blijft open voor andere pechverhelpers.';
}

if (isset($_POST['update_call_status'])) {
    $callId = (int) ($_POST['call_id'] ?? 0);
    $status = (string) ($_POST['call_status'] ?? '');
    $updated = $breakdownCall->updateCallStatus($callId, $mechanicId, $status);

    $statusMessages = [
        'on_the_way' => 'De oproep staat nu op onderweg.',
        'on_site' => 'De oproep staat nu op ter plaatse.',
        'closed' => 'De oproep is afgerond.',
    ];

    $message = $updated
        ? ($statusMessages[$status] ?? 'De status is aangepast.')
        : 'De status kon niet worden aangepast.';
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

$days = [
    'Sunday' => 'zondag',
    'Monday' => 'maandag',
    'Tuesday' => 'dinsdag',
    'Wednesday' => 'woensdag',
    'Thursday' => 'donderdag',
    'Friday' => 'vrijdag',
    'Saturday' => 'zaterdag',
];
$months = [
    'January' => 'januari',
    'February' => 'februari',
    'March' => 'maart',
    'April' => 'april',
    'May' => 'mei',
    'June' => 'juni',
    'July' => 'juli',
    'August' => 'augustus',
    'September' => 'september',
    'October' => 'oktober',
    'November' => 'november',
    'December' => 'december',
];
$today = $days[date('l')] . ' ' . date('j') . ' '
    . $months[date('F')] . ' ' . date('Y');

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

                                    <details class="mechanic-call-details">
                                        <summary>Alle gegevens bekijken</summary>
                                        <dl>
                                            <div>
                                                <dt>Klant</dt>
                                                <dd><?php echo htmlspecialchars(trim($call['first_name'] . ' ' . $call['last_name'])); ?></dd>
                                            </div>
                                            <div>
                                                <dt>Nummerplaat</dt>
                                                <dd><?php echo htmlspecialchars($call['license_plate']); ?></dd>
                                            </div>
                                            <div>
                                                <dt>Voertuig</dt>
                                                <dd><?php echo htmlspecialchars(trim($call['brand'] . ' ' . $call['model'])); ?></dd>
                                            </div>
                                            <div>
                                                <dt>Kleur</dt>
                                                <dd><?php echo htmlspecialchars($call['color']); ?></dd>
                                            </div>
                                        </dl>
                                    </details>

                                    <form method="post" action="p-dashboard.php" class="mechanic-status-actions">
                                        <input type="hidden" name="call_id" value="<?php echo (int) $call['id']; ?>">

                                        <?php if ($call['status'] === 'accepted'): ?>
                                            <button type="submit" name="update_call_status" value="1"
                                                onclick="this.form.call_status.value='on_the_way'">
                                                Onderweg
                                            </button>
                                            <input type="hidden" name="call_status" value="on_the_way">
                                        <?php elseif ($call['status'] === 'on_the_way'): ?>
                                            <button type="submit" name="update_call_status" value="1"
                                                onclick="this.form.call_status.value='on_site'">
                                                Ter plaatse
                                            </button>
                                            <input type="hidden" name="call_status" value="on_site">
                                        <?php elseif ($call['status'] === 'on_site'): ?>
                                            <input type="hidden" name="call_status" value="closed">
                                        <?php endif; ?>

                                        <?php if (in_array($call['status'], ['accepted', 'on_the_way', 'on_site'], true)): ?>
                                            <button type="submit" name="update_call_status" value="1"
                                                onclick="this.form.call_status.value='closed'"
                                                class="mechanic-complete-button">
                                                Afgerond
                                            </button>
                                        <?php endif; ?>
                                    </form>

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
                <?php if (empty($openCalls)): ?>

                    <p>Er zijn momenteel geen open oproepen.</p>

                <?php else: ?>

                    <?php foreach ($openCalls as $call): ?>

                        <article class="mechanic-open-card">

                            <span class="mechanic-status mechanic-status-open">Open</span>

                            <h3>Oproep #<?php echo htmlspecialchars($call['id'], ENT_QUOTES, 'UTF-8'); ?></h3>

                            <p><strong>Locatie:</strong><?php echo htmlspecialchars($call['location']); ?></p>

                            <p><strong>Probleem:</strong><?php echo htmlspecialchars($call['problem_description']); ?></p>

                            <p><strong>Binnengekomen:</strong><?php echo htmlspecialchars($call['created_at']); ?></p>

                            <button type="button" class="open-call-details">Bekijk details</button>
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

                                    <button type="button"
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
                                            value="<?php echo htmlspecialchars($call['id']); ?>">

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