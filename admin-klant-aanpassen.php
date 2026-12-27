<?php

require_once __DIR__ . '/bootstrap.php';

use Pechverhelping\Database\Database;
use Pechverhelping\User;

// Redirect visitors who are not logged in.
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Connect to the database.
$database = (new Database())->connect();
$user = new User($database);

// Only admins can access this page.
if (!$user->hasAdminRole((int) $_SESSION['user_id'])) {
    // Redirect users to the dashboard for their role.
    if (($_SESSION['role'] ?? '') === 'customer') {
        header('Location: dashboard.php');
        exit;
    }

    if (($_SESSION['role'] ?? '') === 'mechanic') {
        header('Location: p-dashboard.php');
        exit;
    }

    http_response_code(403);
    exit('Je hebt geen toegang tot deze pagina.');
}

// Get the selected customer.
$customerId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$customerId || $customerId < 1) {
    http_response_code(400);
    exit('Ongeldig klantnummer.');
}

$customer = $user->getCustomerDetails($customerId);

if ($customer === null) {
    http_response_code(404);
    exit('Klant niet gevonden.');
}

$errors = [];
$successMessage = '';

// Check the form token when the form is submitted.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (
        empty($_SESSION['csrf_token']) ||
        empty($_POST['csrf_token']) ||
        !is_string($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        http_response_code(403);
        exit('De formuliercontrole is verlopen. Vernieuw de pagina en probeer opnieuw.');
    }
    // Get the submitted customer details.
    $customer['first_name'] = trim((string) ($_POST['first_name'] ?? ''));
    $customer['last_name'] = trim((string) ($_POST['last_name'] ?? ''));
    $customer['email'] = trim((string) ($_POST['email'] ?? ''));
    $customer['phone'] = trim((string) ($_POST['phone'] ?? ''));

    // Validate the customer details.
    if ($customer['first_name'] === '') {
        $errors[] = 'Voornaam is verplicht.';
    } elseif (strlen($customer['first_name']) > 75) {
        $errors[] = 'Voornaam mag maximaal 75 tekens bevatten.';
    }

    if ($customer['last_name'] === '') {
        $errors[] = 'Achternaam is verplicht.';
    } elseif (strlen($customer['last_name']) > 75) {
        $errors[] = 'Achternaam mag maximaal 75 tekens bevatten.';
    }

    if ($customer['email'] === '') {
        $errors[] = 'E-mailadres is verplicht.';
    } elseif (!filter_var($customer['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Voer een geldig e-mailadres in.';
    } elseif (strlen($customer['email']) > 255) {
        $errors[] = 'E-mailadres mag maximaal 255 tekens bevatten.';
    }

    if ($customer['phone'] === '') {
        $errors[] = 'Telefoonnummer is verplicht.';
    } elseif (strlen($customer['phone']) > 30) {
        $errors[] = 'Telefoonnummer mag maximaal 30 tekens bevatten.';
    }

    // Save the details if there are no validation errors.
if (empty($errors)) {
    try {
        $customer['email'] = strtolower($customer['email']);

        if ($user->emailExistsForOtherUser($customer['email'], $customerId)) {
            $errors[] = 'Er bestaat al een account met dit e-mailadres.';
        } else {
            $user->updateCustomer($customerId, $customer);
            $successMessage = 'De klantgegevens zijn opgeslagen.';
        }
    } catch (PDOException $exception) {
        if (($exception->errorInfo[1] ?? null) === 1062) {
            $errors[] = 'Er bestaat al een account met dit e-mailadres.';
        } else {
            error_log('Klantgegevens aanpassen mislukt.');
            $errors[] = 'De klantgegevens konden niet worden opgeslagen. Probeer opnieuw.';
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

    <title>Klant aanpassen | Pechverhelping</title>

    <link rel="stylesheet" href="css/style.css">
</head>

<body class="admin-dashboard-page">

    <?php require __DIR__ . '/includes/admin-header.php'; ?>

    <main class="admin-main">

        <header class="admin-page-header">
            <p class="admin-page-label">ADMINOMGEVING</p>
            <h1>Klant aanpassen</h1>
            <p>Pas de gegevens van de klant aan.</p>
            <p>
    <a class="admin-customer-link" href="admin-klanten.php?id=<?= (int) $customerId ?>">
        ← Terug naar klantgegevens
    </a>
</p>
        </header>

        <?php if (!empty($errors)): ?>
<div class="admin-message admin-message-error" role="alert">        <?php foreach ($errors as $error): ?>
            <p><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if (!empty($successMessage)): ?>
<div class="admin-message admin-message-success" role="status">        <p><?= htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8') ?></p>
    </div>
<?php endif; ?>
        <form
            class="admin-customer-form"
            method="post"
            action="admin-klant-aanpassen.php?id=<?= (int) $customerId ?>">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

            <div>
                <label for="first_name">Voornaam</label>
                <input
                    type="text"
                    id="first_name"
                    name="first_name"
                    value="<?= htmlspecialchars($customer['first_name'], ENT_QUOTES, 'UTF-8') ?>"
                    required>
            </div>

            <div>
                <label for="last_name">Achternaam</label>
                <input
                    type="text"
                    id="last_name"
                    name="last_name"
                    value="<?= htmlspecialchars($customer['last_name'], ENT_QUOTES, 'UTF-8') ?>"
                    required>
            </div>

            <div>
                <label for="email">E-mailadres</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?= htmlspecialchars($customer['email'], ENT_QUOTES, 'UTF-8') ?>"
                    required>
            </div>

            <div>
                <label for="phone">Telefoonnummer</label>
                <input
                    type="tel"
                    id="phone"
                    name="phone"
                    value="<?= htmlspecialchars($customer['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    required>
            </div>

            <button type="submit">Wijzigingen opslaan</button>

            <a href="admin-klanten.php?id=<?= (int) $customerId ?>">
                Annuleren
            </a>

        </form>

    </main>

</body>

</html>