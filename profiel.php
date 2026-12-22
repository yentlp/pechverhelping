<?php

require_once __DIR__ . '/bootstrap.php';

use Pechverhelping\Database\Database;
use Pechverhelping\User;
use Pechverhelping\UserAlreadyExistsException;

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Redirect users who are not customers.
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    header('Location: login.php');
    exit;
}

$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$errors = [];
$successMessage = '';

// Set empty profile values before loading data.
$profile = [
    'first_name' => '',
    'last_name' => '',
    'email' => '',
    'phone' => '',
];

try {
    $database = (new Database())->connect();
    $user = new User($database);
    $profile = $user->getProfile((int) $_SESSION['user_id']);

    if ($profile === null) {
        $errors[] = 'Je profiel kon niet worden geladen.';
        $profile = [
            'first_name' => '',
            'last_name' => '',
            'email' => '',
            'phone' => '',
        ];
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!hash_equals((string) ($_SESSION['csrf_token'] ?? ''), (string) ($_POST['csrf_token'] ?? ''))) { //gebruik de csrf token als de waarde niet 0 is
            $errors[] = 'De formuliercontrole is verlopen. Probeer opnieuw.';
        } else {
            $field = (string) ($_POST['profile_field'] ?? '');
            $value = trim((string) ($_POST[$field] ?? ''));

            if ($field === 'first_name' && $value === '') {
                $errors[] = 'Voornaam is verplicht.';
            } elseif (strlen($value) > 75 && in_array($field, ['first_name', 'last_name'], true)) {
                $errors[] = 'Deze naam mag maximaal 75 tekens bevatten.';
            } elseif ($field === 'last_name' && $value === '') {
                $errors[] = 'Achternaam is verplicht.';
            } elseif ($field === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Voer een geldig e-mailadres in.';
            } elseif ($field === 'email' && strlen($value) > 255) {
                $errors[] = 'E-mailadres mag maximaal 255 tekens bevatten.';
            } elseif ($field === 'phone' && strlen($value) > 30) {
                $errors[] = 'Telefoonnummer mag maximaal 30 tekens bevatten.';
            } elseif (!in_array($field, ['first_name', 'last_name', 'email', 'phone'], true)) {
                $errors[] = 'Dit profielveld kan niet worden aangepast.';
            } else { // bekijkt ofe hetgezelfde is of niet anders foutmelding
                $user->updateProfileField((int) $_SESSION['user_id'], $field, $value);
                $profile[$field] = $value;

                if ($field === 'first_name') {
                    $_SESSION['first_name'] = $value;
                } elseif ($field === 'last_name') {
                    $_SESSION['last_name'] = $value;
                } elseif ($field === 'email') {
                    $_SESSION['email'] = strtolower($value);
                } elseif ($field === 'phone') {
                    $_SESSION['phone'] = $value;
                }

                $labels = [
                    'first_name' => 'Voornaam',
                    'last_name' => 'Achternaam',
                    'email' => 'E-mailadres',
                    'phone' => 'Telefoonnummer',
                ];
                $successMessage = $labels[$field] . ' is opgeslagen.';
            }
        }
    }
} catch (UserAlreadyExistsException $exception) {
    $errors[] = 'Dit e-mailadres wordt al door een ander account gebruikt.';
} catch (\Throwable $exception) {
    $errors[] = 'Je profiel kon niet worden opgeslagen. Probeer het later opnieuw.';
}

?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profiel | Pechverhelping</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body class="account-page">
    <header class="header">
        <div class="container nav">
            <a href="index.php" class="logo" aria-label="Pechverhelping - naar de startpagina">
                <span class="logo-icon" aria-hidden="true">↔</span>
                <span class="logo-text">
                    <strong>Pechverhelping</strong>
                    <span>VLAANDEREN • 24/7</span>
                </span>
            </a>

            <nav aria-label="Klantmenu">
                <ul class="account-nav">
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="profiel.php" aria-current="page">Profiel</a></li>
                    <li><a href="voertuigen.php">Mijn voertuigen</a></li>
                    <li><a href="#">Lidmaatschap</a></li>
                    <li><a href="#">Mijn pechoproepen</a></li>
                    <li>
                        <form method="post" action="logout.php" class="logout-form">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                            <button type="submit" class="account-logout-button">Uitloggen</button>
                        </form>
                    </li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="account-main">
        <div class="container">
            <section class="account-intro" aria-labelledby="profile-title">
                <p class="eyebrow">KLANTENZONE</p>
                <h1 id="profile-title">Mijn profiel</h1>
                <p>Bekijk en wijzig je persoonlijke gegevens.</p>
            </section>

            <section class="account-card account-form-card" aria-labelledby="form-title">
                <h2 id="form-title">Mijn gegevens</h2>

                <?php if ($errors !== []): ?>
                    <div class="register-message register-message-error" role="alert">
                        <?php foreach ($errors as $error): ?>
                            <div><?= $escape($error) ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <?php if ($successMessage !== ''): ?>
                    <div class="register-message register-message-success" role="status">
                        <?= $escape($successMessage) ?>
                    </div>
                <?php endif; ?>

                <div class="profile-details">
                    <div class="profile-detail" data-profile-field="first_name">
                        <div class="profile-detail-view">
                            <div>
                                <span class="profile-detail-label">Voornaam</span>
                                <strong class="profile-detail-value"><?= $escape($profile['first_name']) ?></strong>
                            </div>
                            <button type="button" class="profile-edit-button" aria-label="Voornaam aanpassen" aria-expanded="false">
                                <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M4 20h4l11-11-4-4L4 16v4Zm10-14 4 4 2-2-4-4-2 2Z"/></svg>
                            </button>
                        </div>
                        <form class="profile-edit-form" method="post" action="profiel.php" hidden>
                            <input type="hidden" name="csrf_token" value="<?= $escape($_SESSION['csrf_token']) ?>">
                            <input type="hidden" name="profile_field" value="first_name">
                            <label for="first-name">Voornaam</label>
                            <input type="text" id="first-name" name="first_name" maxlength="75" value="<?= $escape($profile['first_name']) ?>" autocomplete="given-name" required>
                            <button class="btn btn-orange profile-save-button" type="submit">Opslaan in database</button>
                        </form>
                    </div>

                    <div class="profile-detail" data-profile-field="last_name">
                        <div class="profile-detail-view">
                            <div>
                                <span class="profile-detail-label">Achternaam</span>
                                <strong class="profile-detail-value"><?= $escape($profile['last_name']) ?></strong>
                            </div>
                            <button type="button" class="profile-edit-button" aria-label="Achternaam aanpassen" aria-expanded="false">
                                <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M4 20h4l11-11-4-4L4 16v4Zm10-14 4 4 2-2-4-4-2 2Z"/></svg>
                            </button>
                        </div>
                        <form class="profile-edit-form" method="post" action="profiel.php" hidden>
                            <input type="hidden" name="csrf_token" value="<?= $escape($_SESSION['csrf_token']) ?>">
                            <input type="hidden" name="profile_field" value="last_name">
                            <label for="last-name">Achternaam</label>
                            <input type="text" id="last-name" name="last_name" maxlength="75" value="<?= $escape($profile['last_name']) ?>" autocomplete="family-name" required>
                            <button class="btn btn-orange profile-save-button" type="submit">Opslaan in database</button>
                        </form>
                    </div>

                    <div class="profile-detail" data-profile-field="email">
                        <div class="profile-detail-view">
                            <div>
                                <span class="profile-detail-label">E-mailadres</span>
                                <strong class="profile-detail-value"><?= $escape($profile['email']) ?></strong>
                            </div>
                            <button type="button" class="profile-edit-button" aria-label="E-mailadres aanpassen" aria-expanded="false">
                                <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M4 20h4l11-11-4-4L4 16v4Zm10-14 4 4 2-2-4-4-2 2Z"/></svg>
                            </button>
                        </div>
                        <form class="profile-edit-form" method="post" action="profiel.php" hidden>
                            <input type="hidden" name="csrf_token" value="<?= $escape($_SESSION['csrf_token']) ?>">
                            <input type="hidden" name="profile_field" value="email">
                            <label for="email">E-mailadres</label>
                            <input type="email" id="email" name="email" maxlength="255" value="<?= $escape($profile['email']) ?>" autocomplete="email" required>
                            <button class="btn btn-orange profile-save-button" type="submit">Opslaan in database</button>
                        </form>
                    </div>

                    <div class="profile-detail" data-profile-field="phone">
                        <div class="profile-detail-view">
                            <div>
                                <span class="profile-detail-label">Telefoonnummer</span>
                                <strong class="profile-detail-value"><?= $escape($profile['phone']) !== '' ? $escape($profile['phone']) : 'Niet ingevuld' ?></strong>
                            </div>
                            <button type="button" class="profile-edit-button" aria-label="Telefoonnummer aanpassen" aria-expanded="false">
                                <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M4 20h4l11-11-4-4L4 16v4Zm10-14 4 4 2-2-4-4-2 2Z"/></svg>
                            </button>
                        </div>
                        <form class="profile-edit-form" method="post" action="profiel.php" hidden>
                            <input type="hidden" name="csrf_token" value="<?= $escape($_SESSION['csrf_token']) ?>">
                            <input type="hidden" name="profile_field" value="phone">
                            <label for="phone">Telefoonnummer</label>
                            <input type="tel" id="phone" name="phone" maxlength="30" value="<?= $escape($profile['phone']) ?>" autocomplete="tel">
                            <button class="btn btn-orange profile-save-button" type="submit">Opslaan in database</button>
                        </form>
                    </div>
                </div>

            </section>
        </div>
    </main>

    <footer class="footer">
        <div class="container">
            <div class="copyright">&copy; 2026 Pechverhelping. Alle rechten voorbehouden.</div>
        </div>
    </footer>
    <script>
        document.querySelectorAll('.profile-edit-button').forEach(function (button) {
            button.addEventListener('click', function () {
                const detail = button.closest('.profile-detail');
                const view = detail.querySelector('.profile-detail-view');
                const form = detail.querySelector('.profile-edit-form');
                const input = form.querySelector('input:not([type="hidden"])');

                view.hidden = true;
                form.hidden = false;
                button.setAttribute('aria-expanded', 'true');
                input.focus();
                input.select();
            });
        });
    </script>
</body>
</html>