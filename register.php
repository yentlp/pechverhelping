<?php
require_once(__DIR__ . "/bootstrap.php");

?><!DOCTYPE html>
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
            <a href="index.php" class="register-back-link">Terug naar home</a>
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

                <div class="register-message register-message-error" id="register-error" role="alert" hidden></div>
                <div class="register-message register-message-success" id="register-success" role="status" hidden></div>

                <form id="register-form">
                    <div class="register-field-row">
                        <div class="register-field">
                            <label for="first-name">Voornaam <span aria-hidden="true">*</span></label>
                            <input type="text" id="first-name" name="first_name" autocomplete="given-name" required>
                        </div>
                        <div class="register-field">
                            <label for="last-name">Achternaam <span aria-hidden="true">*</span></label>
                            <input type="text" id="last-name" name="last_name" autocomplete="family-name" required>
                        </div>
                    </div>

                    <div class="register-field">
                        <label for="email">E-mailadres <span aria-hidden="true">*</span></label>
                        <input type="email" id="email" name="email" autocomplete="email" required>
                    </div>

                    <div class="register-field">
                        <label for="phone">Telefoonnummer <span aria-hidden="true">*</span></label>
                        <input type="tel" id="phone" name="phone" autocomplete="tel" required>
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

                <p class="register-demo-note">Dit is een voorbeeldformulier. Je gegevens worden niet bewaard.</p>
            </section>
        </div>
    </main>

    <script>
        const registerForm = document.getElementById('register-form');
        const passwordInput = document.getElementById('password');
        const passwordConfirmInput = document.getElementById('password-confirm');
        const errorMessage = document.getElementById('register-error');
        const successMessage = document.getElementById('register-success');

        registerForm.addEventListener('submit', function (event) {
            event.preventDefault();
            errorMessage.hidden = true;
            successMessage.hidden = true;

            if (passwordInput.value !== passwordConfirmInput.value) {
                errorMessage.textContent = 'De wachtwoorden komen niet overeen.';
                errorMessage.hidden = false;
                passwordConfirmInput.focus();
                return;
            }

            successMessage.textContent = 'Bedankt! Je registratie is succesvol (voorbeeldmelding).';
            successMessage.hidden = false;
            registerForm.reset();
        });
    </script>
</body>
</html>
