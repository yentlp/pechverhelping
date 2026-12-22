<?php

require_once __DIR__ . '/bootstrap.php';

use Pechverhelping\Database\Database;
use Pechverhelping\User;
use Pechverhelping\UserAlreadyExistsException;

$errors = [];
$registrationStep = 'start';
$successMessage = '';
$formData = [
    'first_name' => '',
    'last_name' => '',
    'email' => '',
    'phone' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData = [
        'first_name' => trim((string) ($_POST['first_name'] ?? '')),
        'last_name' => trim((string) ($_POST['last_name'] ?? '')),
        'email' => trim((string) ($_POST['email'] ?? '')),
        'phone' => trim((string) ($_POST['phone'] ?? '')),
    ];

    $registrationData = array_merge($formData, [
        'password' => (string) ($_POST['password'] ?? ''),
        'password_confirm' => (string) ($_POST['password_confirm'] ?? ''),
    ]);

    try {
        $registrationStep = 'databaseverbinding';
        $database = (new Database())->connect();

        $registrationStep = 'validatie';
        $user = new User($database);
        $errors = $user->validate($registrationData);

        if ($errors === []) {
            $registrationStep = 'account opslaan';
            $user->register($registrationData);
            $successMessage = 'Je account is succesvol aangemaakt.';
            $formData = [
                'first_name' => '',
                'last_name' => '',
                'email' => '',
                'phone' => '',
            ];
        }
    } catch (UserAlreadyExistsException $exception) {
        $errors[] = 'Er bestaat al een account met dit e-mailadres.';
    } catch (\Throwable $exception) {
    error_log('Registratiefout bij stap: ' . $registrationStep);
    $errors[] = 'De registratie kon niet worden opgeslagen. Probeer het later opnieuw.';
}
}

$escape = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$loggedIn = isset($_SESSION['user_id']);
$fullName = trim((string) ($_SESSION['first_name'] ?? '') . ' ' . (string) ($_SESSION['last_name'] ?? ''));
?>
<!DOCTYPE html>
<html lang="nl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account aanmaken | Pechverhelping</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body class="register-page">
    <header class="header">
        <div class="container nav">
            <a href="index.php" class="logo" aria-label="Pechverhelping - naar de startpagina">
                <span class="logo-icon" aria-hidden="true">↔</span>
                <span class="logo-text">
                    <strong>Pechverhelping</strong>
                    <span>VLAANDEREN • 24/7</span>
                </span>
            </a>
            <?php if ($loggedIn): ?>
                <div class="nav-actions">
                    <span class="nav-user"><?= $escape($fullName) ?></span>
                    <form method="post" action="logout.php" class="logout-form">
                        <input type="hidden" name="csrf_token" value="<?= $escape($_SESSION['csrf_token']) ?>">
                        <button type="submit" class="btn btn-small btn-outline">Uitloggen</button>
                    </form>
                </div>
            <?php else: ?>
                <a href="index.php" class="register-back-link">Terug naar home</a>
            <?php endif; ?>
        </div>
    </header>

    <main class="register-main">
        <div class="container register-layout">
            <section class="register-intro" aria-labelledby="register-title">
                <p class="eyebrow">PECHVERHELPING IN HEEL BELGIË</p>
                <h1 id="register-title">Fijn dat je erbij komt.</h1>
                <p>
                    Maak je account aan en wees voorbereid wanneer je onderweg
                    hulp nodig hebt.
                </p>
                <ul>
                    <li>24/7 hulp bij autopech</li>
                    <li>Volg je hulpaanvraag eenvoudig op</li>
                    <li>Beheer je gegevens op één plek</li>
                </ul>
            </section>

            <section class="register-card" aria-labelledby="form-title">
                <h2 id="form-title">Account aanmaken</h2>
                <p class="register-required-note">Velden met <span aria-hidden="true">*</span> zijn verplicht.</p>

                <?php if ($errors !== []): ?>
                    <div class="register-message register-message-error" id="register-error" role="alert">
                        <?php foreach ($errors as $error): ?>
                            <div><?= $escape($error) ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <?php if ($successMessage !== ''): ?>
                    <div class="register-message register-message-success" id="register-success" role="status">
                        <?= $escape($successMessage) ?>
                    </div>
                <?php endif; ?>

                <form id="register-form" method="post" action="register.php">
                    <div class="register-field-row">
                        <div class="register-field">
                            <label for="first-name">Voornaam <span aria-hidden="true">*</span></label>
                            <input type="text" id="first-name" name="first_name" autocomplete="given-name" maxlength="75" value="<?= $escape($formData['first_name']) ?>" required>
                        </div>
                        <div class="register-field">
                            <label for="last-name">Achternaam <span aria-hidden="true">*</span></label>
                            <input type="text" id="last-name" name="last_name" autocomplete="family-name" maxlength="75" value="<?= $escape($formData['last_name']) ?>" required>
                        </div>
                    </div>

                    <div class="register-field">
                        <label for="email">E-mailadres <span aria-hidden="true">*</span></label>
                        <input type="email" id="email" name="email" autocomplete="email" maxlength="255" value="<?= $escape($formData['email']) ?>" required>
                    </div>

                    <div class="register-field">
                        <label for="phone">Telefoonnummer <span aria-hidden="true">*</span></label>
                        <input type="tel" id="phone" name="phone" autocomplete="tel" maxlength="30" value="<?= $escape($formData['phone']) ?>" required>
                    </div>

                    <div class="register-field">
                        <label for="password">Wachtwoord <span aria-hidden="true">*</span></label>
                        <input type="password" id="password" name="password" autocomplete="new-password" minlength="8" required>
                        <small>Gebruik minstens 8 tekens.</small>
                    </div>

                    <div class="register-field">
                        <label for="password-confirm">Bevestig wachtwoord <span aria-hidden="true">*</span></label>
                        <input type="password" id="password-confirm" name="password_confirm" autocomplete="new-password" minlength="8" required>
                    </div>

                    <button class="btn btn-orange register-submit" type="submit">Account aanmaken</button>
                </form>

                <p class="register-demo-note">Je gegevens worden veilig opgeslagen.</p>
            </section>
        </div>
    </main>

</body>

</html>