<?php

require_once __DIR__ . '/bootstrap.php';

use Pechverhelping\Database\Database;
use Pechverhelping\User;
use Pechverhelping\UserAlreadyExistsException;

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
$errors = [];
$successMessage = '';

// Process the form after it has been submitted.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Check the form token before processing the request.
    if (
        empty($_SESSION['csrf_token']) ||
        empty($_POST['csrf_token']) ||
        !is_string($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        http_response_code(403);
        exit('De formuliercontrole is verlopen. Vernieuw de pagina en probeer opnieuw.');
    }
    $data = [
        'first_name' => trim($_POST['first_name'] ?? ''),
        'last_name' => trim($_POST['last_name'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'phone' => trim($_POST['phone'] ?? ''),
        'password' => $_POST['password'] ?? '',
        'password_confirm' => $_POST['password_confirm'] ?? '',
    ];

    $errors = $user->validate($data);

    if (empty($errors)) {
        try {
            $user->register($data);
            $successMessage = 'De klant is succesvol toegevoegd.';
            $data = [];
        } catch (UserAlreadyExistsException $exception) {
            $errors[] = 'Er bestaat al een account met dit e-mailadres.';
        } catch (\Throwable $exception) {
            $errors[] = 'De klant kon niet worden toegevoegd. Probeer opnieuw.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="nl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Klant toevoegen | Pechverhelping</title>

    <link rel="stylesheet" href="css/style.css">
</head>

<body class="admin-dashboard-page">

    <?php require __DIR__ . '/includes/admin-header.php'; ?>

    <main class="admin-main">

        <header class="admin-page-header">
            <p class="admin-page-label">ADMINOMGEVING</p>
            <h1>Klant toevoegen</h1>
            <p>Vul de gegevens van de nieuwe klant in.</p>
            <p>
    <a class="admin-customer-link" href="admin-klanten.php">
        ← Terug naar het klantenoverzicht
    </a>
</p>
        </header>
        <?php if (!empty($errors)): ?>
            <div class="admin-message admin-message-error" role="alert">
                <?php foreach ($errors as $error): ?>
                    <p><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($successMessage)): ?>
            <div class="admin-message admin-message-success" role="status">
                <p><?= htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        <?php endif; ?>

<form class="admin-customer-form" method="post" action="admin-klant-toevoegen.php">            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
            <div>
                <label for="first_name">Voornaam</label>
                <input type="text" id="first_name" name="first_name"
    value="<?= htmlspecialchars($data['first_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
    required>
            </div>

            <div>
                <label for="last_name">Achternaam</label>
                <input type="text" id="last_name" name="last_name"
    value="<?= htmlspecialchars($data['last_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
    required>
            </div>

            <div>
                <label for="email">E-mailadres</label>
                <input type="email" id="email" name="email"
    value="<?= htmlspecialchars($data['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
    required>
            </div>

            <div>
                <label for="phone">Telefoonnummer</label>
                <input type="tel" id="phone" name="phone"
    value="<?= htmlspecialchars($data['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
    required>
            </div>

            <div>
                <label for="password">Wachtwoord</label>
                <input type="password" id="password" name="password" minlength="8" required>
            </div>

            <div>
                <label for="password_confirm">Bevestig wachtwoord</label>
                <input type="password" id="password_confirm" name="password_confirm" minlength="8" required>
            </div>

            <button type="submit">Klant toevoegen</button>

            <a href="admin-klanten.php">Annuleren</a>

        </form>

    </main>

</body>

</html>