<?php

require_once(__DIR__ . '/bootstrap.php');

// Redirect visitors who are not logged in.
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Redirect users who are not admins.
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

use Pechverhelping\BreakdownCall;
use Pechverhelping\Database\Database;
use Pechverhelping\User;
use Pechverhelping\Payment;

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}


// Connect to the database.
$database = new Database();
$conn = $database->connect();

$user = new User($conn);
if (!$user->hasAdminRole((int) $_SESSION['user_id'])) {
    http_response_code(403);
    exit('Je hebt geen toegang tot deze pagina.');
}

$breakdownCall = new BreakdownCall();
$totalCalls = $breakdownCall->countCalls();
$closedCalls = $breakdownCall->countClosedCalls();
$recentClosedCalls = $breakdownCall->getRecentClosedCalls();
$totalCallCosts = $closedCalls * 100;

$totalCustomers = $user->countCustomers();

$payment = new Payment();
$totalMembershipPayments = $payment->getTotalMembershipPayments();
$totalCallPayments = $payment->getTotalCallPayments();
// Calculate the result based on paid income and call costs.
$profitability = $totalMembershipPayments + $totalCallPayments - $totalCallCosts;

?>
<!DOCTYPE html>
<html lang="nl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admindashboard | Pechverhelping</title>

    <link rel="stylesheet" href="css/style.css?v=7">
</head>

<body class="admin-dashboard-page">

    <header class="admin-header">

        <a href="index.php" class="admin-logo">
            Pechverhelping
        </a>

        <nav aria-label="Navigatie admin">
            <ul class="admin-nav">
                <li>
                    <a href="admin-dashboard.php" aria-current="page">
                        Dashboard
                    </a>
                </li>
                <li>Oproepen</li>
                <li><a href="klanten.php">Klanten</a></li>
                <li>Pechverhelpers</li>
                <li>Winstgevendheid</li>
                <li>
                    <form method="post" action="logout.php">
                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

                        <button type="submit" class="admin-logout-button">
                            Uitloggen
                        </button>
                    </form>
                </li>
            </ul>
        </nav>

    </header>

    <main class="admin-main">

        <header class="admin-page-header">
            <p class="admin-page-label">ADMINOMGEVING</p>
            <h1>Dashboard</h1>
            <p>Bekijk de belangrijkste cijfers van het bedrijf.</p>
        </header>

        <section aria-labelledby="admin-overview-title">

            <h2 id="admin-overview-title">Overzicht</h2>

            <article class="admin-profit-card">

                <h3>Winstgevendheid</h3>

                <div class="admin-profit-details">

                    <p>
                        <span>Betaald lidgeld</span>
                        <strong>
                            € <?php echo number_format((float) $totalMembershipPayments, 2, ',', '.'); ?>
                        </strong>
                    </p>

                    <p>
                        <span>Betaalde oproepen</span>
                        <strong>
                            € <?php echo number_format((float) $totalCallPayments, 2, ',', '.'); ?>
                        </strong>
                    </p>

                    <p>
                        <span>Kost afgehandelde oproepen</span>
                        <strong>
                            − € <?php echo number_format((float) $totalCallCosts, 2, ',', '.'); ?>
                        </strong>
                    </p>

                    <p class="admin-profit-total">
                        <span>Resultaat</span>
                        <strong>
                            € <?php echo number_format((float) $profitability, 2, ',', '.'); ?>
                        </strong>
                    </p>

                </div>

                <small>Alle bedragen zijn exclusief btw.</small>

            </article>

            <div class="admin-stats">

                <article class="admin-stat-card">
                    <h3>Aantal oproepen</h3>
                    <p><?php echo htmlspecialchars((string) $totalCalls); ?></p>
                    <small>Totaal aantal oproepen</small>
                </article>

                <article class="admin-stat-card">
                    <h3>Afgehandelde oproepen</h3>
                    <p><?php echo htmlspecialchars((string) $closedCalls); ?></p>
                    <small>Totaal aantal afgehandelde oproepen</small>
                </article>

                <article class="admin-stat-card">
                    <h3>Aantal klanten</h3>
                    <p><?php echo htmlspecialchars((string) $totalCustomers); ?></p>
                    <small>Totaal aantal klanten</small>
                </article>

            </div>

        </section>

        <section class="admin-recent-calls"
            aria-labelledby="recent-calls-title">

            <h2 id="recent-calls-title">Recent afgehandelde oproepen</h2>

            <?php if (empty($recentClosedCalls)): ?>

                <p>Er zijn nog geen afgehandelde oproepen.</p>

            <?php else: ?>

                <?php foreach ($recentClosedCalls as $call): ?>

                    <article class="admin-recent-call">
                        <h3>
                            <?php echo htmlspecialchars($call['first_name']); ?>
                            <?php echo htmlspecialchars($call['last_name']); ?>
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
                            <strong>Afgesloten op:</strong>
                            <?php echo htmlspecialchars($call['closed_at']); ?>
                        </p>
                    </article>

                <?php endforeach; ?>

            <?php endif; ?>

        </section>

    </main>

</body>

</html>