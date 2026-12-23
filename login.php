<?php

session_start();

require_once __DIR__ . '/classes/Pechverhelping/Database/Database.php';
require_once __DIR__ . '/classes/Pechverhelping/User.php';

use Pechverhelping\Database\Database;
use Pechverhelping\User;

$redirectForRoles = static function (array $roles): string {
    if (in_array('admin', $roles, true) || in_array('beheerder', $roles, true)) {
        return 'admin-dashboard.php';
    }
    if (in_array('mechanic', $roles, true) || in_array('monteur', $roles, true)) {
        return 'p-dashboard.php';
    }
    if (in_array('customer', $roles, true) || in_array('klant', $roles, true)) {
        return 'dashboard.php';
    }
    return 'index.php';
};

if (isset($_SESSION['user_id'])) {
    header('Location: ' . $redirectForRoles($_SESSION['roles'] ?? []));
    exit;
}

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailInput = $_POST['email'] ?? '';
    $passwordInput = $_POST['password'] ?? '';
    $email = is_string($emailInput) ? trim($emailInput) : '';
    $password = is_string($passwordInput) ? $passwordInput : '';

    if ($email === '') {
        $errors[] = 'Vul je e-mailadres in.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Vul een geldig e-mailadres in.';
    } elseif (strlen($email) > 255) {
        $errors[] = 'Je e-mailadres mag maximaal 255 tekens bevatten.';
    }

    if ($password === '') {
        $errors[] = 'Vul je wachtwoord in.';
    } elseif (strlen($password) < 8) {
        $errors[] = 'Je wachtwoord moet minstens 8 tekens bevatten.';
    }

    if ($errors === []) {
        try {
            $database = (new Database())->connect();
            $user = (new User($database))->authenticate($email, $password);

            if ($user === null) {
                $errors[] = 'Het e-mailadres of wachtwoord is onjuist.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['first_name'] = $user['first_name'];
                $_SESSION['last_name'] = $user['last_name'];
                $_SESSION['roles'] = $user['roles'];

                header('Location: ' . $redirectForRoles($user['roles']));
                exit;
            }
        } catch (\Throwable $exception) {
            $errors[] = 'Inloggen is momenteel niet mogelijk. Probeer het later opnieuw.';
        }
    }
}

$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inloggen | Pechverhelping</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body class="login-page">
    <header class="header">
        <div class="container nav">
            <a href="index.php" class="logo" aria-label="Pechverhelping - naar de startpagina">
                <span class="logo-icon" aria-hidden="true">↔</span>
                <span class="logo-text">
                    <strong>Pechverhelping</strong>
                    <span>VLAANDEREN • 24/7</span>
                </span>
            </a>
            <a href="index.php" class="login-back-link">Terug naar home</a>
        </div>
    </header>

    <main class="login-main">
        <div class="container login-layout">
            <section class="login-intro" aria-labelledby="login-title">
                <p class="eyebrow">24/7 HULP BIJ AUTOPECH</p>
                <h1 id="login-title">Welkom terug.</h1>
                <p>Log in om je pechmeldingen en accountgegevens te bekijken.</p>
            </section>

            <section class="login-card" aria-labelledby="form-title">
                <h2 id="form-title">Inloggen</h2>
                <p class="login-required-note">Velden met <span aria-hidden="true">*</span> zijn verplicht.</p>

                <?php if ($errors !== []): ?>
                    <div class="login-message login-message-error" id="login-error" role="alert">
                        <?php foreach ($errors as $error): ?>
                            <div><?= $escape($error) ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form id="login-form" method="post" action="login.php" novalidate>
                    <div class="login-field">
                        <label for="email">E-mailadres <span aria-hidden="true">*</span></label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            autocomplete="email"
                            maxlength="255"
                            value="<?= $escape($email) ?>"
                            aria-describedby="<?= $errors !== [] ? 'login-error' : '' ?>"
                            required
                        >
                    </div>

                    <div class="login-field">
                        <label for="password">Wachtwoord <span aria-hidden="true">*</span></label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            autocomplete="current-password"
                            required
                        >
                    </div>

                    <button class="btn btn-orange login-submit" type="submit">Inloggen</button>
                </form>

                <p class="login-register-link">
                    Nog geen account? <a href="register.php">Maak er hier één aan</a>
                </p>
            </section>
        </div>
    </main>
</body>
</html>
