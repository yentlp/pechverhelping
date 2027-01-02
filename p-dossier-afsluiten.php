<?php
require_once __DIR__ . '/bootstrap.php';

// Enkel ingelogde pechverhelpers, net zoals p-dashboard.php.
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'mechanic') {
    header('Location: login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dossier afsluiten | Pechverhelping</title>
    <link rel="stylesheet" href="css/style.css?v=12">
</head>

<body class="account-page">
    <?php require __DIR__ . '/includes/mechanic-header.php'; ?>

    <main class="account-main">
        <div class="container">
            <section class="account-intro" aria-labelledby="closing-title">
                <p class="eyebrow">PECHVERHELPER</p>
                <h1 id="closing-title">Dossier afsluiten</h1>
                <p>Geef aan hoe de pechoproep is opgelost en voeg indien nodig een notitie toe.</p>
                <p><a href="p-dashboard.php">&larr; Terug naar dashboard</a></p>
            </section>

            <div class="closing-layout">
                <section class="account-card" aria-labelledby="call-title">
                    <h2 id="call-title">Pechoproep</h2>

                    <dl class="account-list">
                        <div>
                            <dt>Referentie</dt>
                            <dd>#1042</dd>
                        </div>
                        <div>
                            <dt>Voertuig</dt>
                            <dd>1-AAA-101 – Volkswagen Golf</dd>
                        </div>
                        <div>
                            <dt>Locatie</dt>
                            <dd>Cremerdijk 8, Mechelen</dd>
                        </div>
                        <div>
                            <dt>Probleem</dt>
                            <dd>Lekke band</dd>
                        </div>
                        <div>
                            <dt>Status</dt>
                            <dd id="current-status">Ter plaatse</dd>
                        </div>
                    </dl>
                </section>

                <div class="closing-side">
                    <section class="account-card account-form-card" id="closing-form-card" aria-labelledby="closing-form-title">
                        <h2 id="closing-form-title">Oplossing en notities</h2>
                        <p class="register-required-note">Velden met <span aria-hidden="true">*</span> zijn verplicht.</p>

                        <div class="register-message register-message-error" id="closing-error" role="alert" hidden></div>

                        <form id="closing-form" novalidate>
                            <div class="register-field">
                                <label for="resolution">Oplossing <span aria-hidden="true">*</span></label>
                                <select id="resolution" name="resolution_option_id" required>
                                    <option value="">Kies een oplossing</option>
                                    <option value="3">Hersteld ter plaatse</option>
                                    <option value="4">Weggesleept</option>
                                </select>
                            </div>

                            <p class="closing-note" id="towing-note" hidden>
                                Bij slepen kunnen extra kosten van toepassing zijn. Die moet de klant nog bevestigen.
                            </p>

                            <div class="register-field">
                                <label for="notes">Notities <span aria-hidden="true" id="notes-star" hidden>*</span></label>
                                <textarea id="notes" name="resolution_notes" rows="4" maxlength="500" placeholder="Wat heb je gedaan?"></textarea>
                                <small id="notes-help">Optioneel. Bij weggesleept vermeld je naar welke garage de wagen is gebracht.</small>
                            </div>

                            <div class="register-field">
                                <label class="closing-checkbox">
                                    <input type="checkbox" id="confirm" name="confirm">
                                    <span>Ik bevestig dat dit dossier afgesloten mag worden <span aria-hidden="true">*</span></span>
                                </label>
                            </div>

                            <button class="btn btn-orange register-submit" type="submit">Dossier afsluiten</button>
                        </form>

                        <p class="register-demo-note"></p>
                    </section>

                    <section class="account-card closing-confirmation" id="closing-confirmation" aria-labelledby="confirmation-title" role="status" hidden>
                        <h2 id="confirmation-title">Dossier afgesloten</h2>
                        <p>Bedankt! De klant wordt op de hoogte gebracht.</p>

                        <dl class="account-list">
                            <div>
                                <dt>Oplossing</dt>
                                <dd id="confirm-resolution"></dd>
                            </div>
                            <div>
                                <dt>Notities</dt>
                                <dd id="confirm-notes"></dd>
                            </div>
                            <div>
                                <dt>Afgesloten op</dt>
                                <dd id="confirm-date"></dd>
                            </div>
                        </dl>

                        <a class="btn btn-orange" href="p-dashboard.php">Terug naar dashboard</a>
                    </section>
                </div>
            </div>
        </div>
    </main>

    <footer class="footer">
        <div class="container">
            <div class="copyright">&copy; 2026 Pechverhelping. Alle rechten voorbehouden.</div>
        </div>
    </footer>

    <script>
        const form = document.getElementById('closing-form');
        const formCard = document.getElementById('closing-form-card');
        const confirmation = document.getElementById('closing-confirmation');
        const errorBox = document.getElementById('closing-error');

        const resolutionSelect = document.getElementById('resolution');
        const notesInput = document.getElementById('notes');
        const notesStar = document.getElementById('notes-star');
        const towingNote = document.getElementById('towing-note');
        const confirmCheckbox = document.getElementById('confirm');

        // Bij "Weggesleept" (id 4) is een notitie verplicht en tonen we een hint over extra kosten
        function isTowed() {
            return resolutionSelect.value === '4';
        }

        resolutionSelect.addEventListener('change', function () {
            towingNote.hidden = !isTowed();
            notesStar.hidden = !isTowed();
        });

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            errorBox.hidden = true;

            const errors = [];
            if (resolutionSelect.value === '') {
                errors.push('Kies een oplossing.');
            }
            if (isTowed() && notesInput.value.trim() === '') {
                errors.push('Vermeld in de notities naar welke garage de wagen is gesleept.');
            }
            if (!confirmCheckbox.checked) {
                errors.push('Bevestig dat het dossier afgesloten mag worden.');
            }

            if (errors.length > 0) {
                errorBox.textContent = errors.join(' ');
                errorBox.hidden = false;
                return;
            }

            // Tijdelijk: enkel de weergave bijwerken, later komt hier de backend
            const notes = notesInput.value.trim();
            document.getElementById('confirm-resolution').textContent =
                resolutionSelect.options[resolutionSelect.selectedIndex].text;
            document.getElementById('confirm-notes').textContent = notes !== '' ? notes : 'Geen notities';
            document.getElementById('confirm-date').textContent = new Date().toLocaleString('nl-BE');
            document.getElementById('current-status').textContent = 'Afgesloten';

            formCard.hidden = true;
            confirmation.hidden = false;
            confirmation.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    </script>
</body>
</html>