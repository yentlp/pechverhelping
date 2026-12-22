<?php

require_once __DIR__ . '/bootstrap.php';

use Pechverhelping\Database\Database;
use Pechverhelping\Membership;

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

$customerId = (int) $_SESSION['user_id'];
$error = '';
$success = '';
$price = 0;
$vehicle = null;
$quoteId = '';

// Get and validate the vehicle ID from the URL.
$vehicleId = filter_input(INPUT_GET, 'vehicle_id', FILTER_VALIDATE_INT);

if ($vehicleId === false || $vehicleId === null || $vehicleId <= 0) {
    $error = 'Er is geen geldig voertuig geselecteerd.';
} else {
    $database = (new Database())->connect();
    $membership = new Membership($database);

    // Get the selected vehicle for display.
    $vehicle = $membership->getCustomerVehicle($vehicleId, $customerId);

    // Check that the selected vehicle belongs to the customer.
    if (!$membership->vehicleBelongsToCustomer($vehicleId, $customerId)) {
        $error = 'Dit voertuig is niet beschikbaar.';
    } elseif (
        isset($_SESSION['paid_vehicle_id']) &&
        $_SESSION['paid_vehicle_id'] === $vehicleId
    ) {
        // Show the confirmation once after redirecting.
        $success = 'Je betaling is bevestigd. Je lidmaatschap is actief.';
        unset($_SESSION['paid_vehicle_id']);
    } elseif ($membership->hasActiveMembership($vehicleId)) {
        $error = 'Voor dit voertuig is er al een actief lidmaatschap.';
    } else {
        $price = $membership->calculatePrice($vehicleId, $customerId);

        // Store the displayed price for this form.
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $quoteId = bin2hex(random_bytes(16));

            $_SESSION['membership_quotes'][$quoteId] = [
                'vehicle_id' => $vehicleId,
                'customer_id' => $customerId,
                'price_in_cents' => (int) round($price * 100),
            ];
        }

        if (isset($_POST['confirm_payment'])) {
            // Check the form token before processing the payment.
            if (
                empty($_SESSION['csrf_token']) ||
                empty($_POST['csrf_token']) ||
                !is_string($_POST['csrf_token']) ||
                !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
            ) {
                http_response_code(403);
                exit('De formuliercontrole is verlopen. Vernieuw de pagina en probeer opnieuw.');
            }

            // Check which price the customer was shown.
            $quoteId = '';

            if (isset($_POST['quote_id']) && is_string($_POST['quote_id'])) {
                $quoteId = $_POST['quote_id'];
            }

            if (
                !isset($_SESSION['membership_quotes'][$quoteId]) ||
                $_SESSION['membership_quotes'][$quoteId]['vehicle_id'] !== $vehicleId ||
                $_SESSION['membership_quotes'][$quoteId]['customer_id'] !== $customerId
            ) {
                $error = 'Het prijsoverzicht is verlopen. Open de pagina opnieuw.';
            } else {
                $confirmedPriceInCents = $_SESSION['membership_quotes'][$quoteId]['price_in_cents'];

                // A confirmation can only be used once.
                unset($_SESSION['membership_quotes'][$quoteId]);

                try {
                    $paid = $membership->payMembership(
                        $vehicleId,
                        $customerId,
                        $confirmedPriceInCents
                    );

                    if ($paid) {
                        $_SESSION['paid_vehicle_id'] = $vehicleId;

                        // Refresh the page without submitting the form again.
                        header('Location: lidmaatschap.php?vehicle_id=' . $vehicleId);
                        exit;
                    }

                    $error = 'De betaling kon niet worden verwerkt. Mogelijk is de prijs gewijzigd of bestaat er al een actief lidmaatschap. Open de pagina opnieuw en controleer het overzicht.';
                } catch (\Throwable $exception) {
                    $error = 'De betaling kon niet worden opgeslagen. Probeer het later opnieuw.';
                }
            }
        }
    }
}

?>
<!DOCTYPE html>
<html lang="nl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Lidmaatschap betalen | Pechverhelping</title>

    <link rel="stylesheet" href="css/style.css?v=2">
</head>

<body class="account-page">

    <header class="header">
        <div class="container nav">

            <a href="index.php" class="logo"
                aria-label="Pechverhelping - naar de startpagina">

                <span class="logo-icon" aria-hidden="true">↔</span>

                <span class="logo-text">
                    <strong>Pechverhelping</strong>
                    <span>VLAANDEREN • 24/7</span>
                </span>
            </a>

            <nav aria-label="Klantmenu">
                <ul class="account-nav">
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="profiel.php">Profiel</a></li>
                    <li><a href="voertuigen.php">Mijn voertuigen</a></li>
                </ul>
            </nav>

        </div>
    </header>

    <main class="account-main">
        <div class="container payment-container">

            <a href="voertuigen.php" class="payment-back">
                ← Terug naar mijn voertuigen
            </a>

            <header class="payment-header">
                <p class="payment-label">KLANTENZONE</p>
                <h1>Lidmaatschap betalen</h1>
                <p>Controleer je gegevens en bevestig je betaling.</p>
            </header>

            <section class="payment-card">

                <?php if ($error !== ''): ?>

                    <h2>Lidmaatschap</h2>

                    <p class="payment-message">
                        <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
                    </p>

                <?php elseif ($success !== ''): ?>

                    <h2>Betaling bevestigd</h2>

                    <p class="payment-message">
                        <?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?>
                    </p>

                <?php elseif ($vehicle !== null && $quoteId !== ''): ?>

                    <div class="payment-card-heading">
                        <div>
                            <p class="payment-card-label">JOUW LIDMAATSCHAP</p>
                            <h2>Overzicht</h2>
                        </div>

                        <span class="payment-duration">1 jaar geldig</span>
                    </div>

                    <div class="payment-vehicle">
                        <span class="payment-vehicle-label">VOERTUIG</span>

                        <strong>
                            <?php echo htmlspecialchars($vehicle['brand'], ENT_QUOTES, 'UTF-8'); ?>
                            <?php echo htmlspecialchars($vehicle['model'], ENT_QUOTES, 'UTF-8'); ?>
                        </strong>

                        <span class="payment-license-plate">
                            <?php echo htmlspecialchars($vehicle['license_plate'], ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                    </div>

                    <div class="payment-summary">

                        <p>
                            <span>Prijs exclusief btw</span>
                            <strong>
                                € <?php echo number_format($price, 2, ',', '.'); ?>
                            </strong>
                        </p>

                        <p>
                            <span>Btw</span>
                            <strong>21%</strong>
                        </p>

                        <p class="payment-total">
                            <span>Totaal inclusief btw</span>
                            <strong>
                                € <?php echo number_format($price * 1.21, 2, ',', '.'); ?>
                            </strong>
                        </p>

                    </div>

                    <form method="post">
                        <input
                            type="hidden"
                            name="quote_id"
                            value="<?php echo htmlspecialchars($quoteId, ENT_QUOTES, 'UTF-8'); ?>">
                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

                        <button
                            type="submit"
                            name="confirm_payment"
                            class="btn btn-orange payment-button">
                            Betaling bevestigen
                        </button>
                    </form>

                    <p class="payment-note">
                        Dit is een gesimuleerde betaling.
                    </p>

                <?php endif; ?>

            </section>

        </div>
    </main>

</body>

</html>