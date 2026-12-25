<?php

require_once __DIR__ . '/bootstrap.php';

$escape = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$loggedIn = isset($_SESSION['user_id']);
$fullName = trim((string) ($_SESSION['first_name'] ?? '') . ' ' . (string) ($_SESSION['last_name'] ?? ''));

?>
<!DOCTYPE html>
<html lang="nl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pechverhelping</title>

    <link rel="stylesheet" href="css/style.css">
</head>

<body>

    <header class="header">
        <div class="container nav">

            <a href="#" class="logo">
                <div class="logo-icon">↔</div>

                <div class="logo-text">
                    <strong>Pechverhelping</strong>
                    <span>VLAANDEREN • 24/7</span>
                </div>
            </a>

            <nav>
                <ul class="nav-links">
                    <li><a href="#">Home</a></li>
                    <?php if ($loggedIn): ?>
                        <?php if ($_SESSION['role'] === 'admin'): ?>
                            <li><a href="admin-dashboard.php">Dashboard</a></li>
                        <?php elseif ($_SESSION['role'] === 'mechanic'): ?>
                            <li><a href="p-dashboard.php">Dashboard</a></li>
                        <?php elseif ($_SESSION['role'] === 'customer'): ?>
                            <li><a href="dashboard.php">Dashboard</a></li>
                        <?php endif; ?>
                    <?php endif; ?>
                </ul>
            </nav>

            <div class="nav-actions">
                <?php if ($loggedIn): ?>
                    <span class="nav-user"><?= $escape($fullName) ?></span>
                    <form method="post" action="logout.php" class="logout-form">
                        <input type="hidden" name="csrf_token" value="<?= $escape($_SESSION['csrf_token']) ?>">
                        <button type="submit" class="btn btn-small btn-outline">Uitloggen</button>
                    </form>
                <?php else: ?>
                    <a href="login.php" class="btn btn-small btn-outline">Inloggen</a>
                    <a href="register.php" class="btn btn-small btn-orange">Account aanmaken</a>
                <?php endif; ?>
            </div>

        </div>
    </header>


    <main>

        <section class="hero">

            <div class="container hero-content">

                <p class="eyebrow">24/7 PECHVERHELPING IN HEEL BELGIË</p>

                <h1>
                    Autopech? Een<br>
                    takeldienst is één klik<br>
                    verwijderd.
                </h1>

                <p class="hero-description">
                    Pechverhelping verbindt bestuurders met autopech rechtstreeks
                    met beschikbare takeldiensten in de buurt. Jij meldt de pech,
                    wij sturen de dichtstbijzijnde hulp — realtime, met
                    statusupdates en live locatie.
                </p>

                <div class="hero-buttons">
                    <a href="#" class="btn btn-orange">
                        Ik heb een takeldienst nodig
                    </a>

                    <a href="#" class="btn btn-light">
                        Bekijk abonnementen
                    </a>
                </div>

                <div class="hero-features">
                    <span>● Automatische GPS-locatie</span>
                    <span>● Realtime opvolgen</span>
                    <span>● Live opvolging op de kaart</span>
                </div>

            </div>

        </section>

        <section class="how-it-works section">

            <div class="container">

                <p class="eyebrow orange-text">HOE WERKT HET?</p>

                <h2>Van pechmelding tot takeling in drie stappen</h2>

                <p class="section-description">
                    Of je nu met pech staat, een bestuurder bent of het volledige
                    netwerk beheert — iedereen krijgt een dashboard op maat.
                </p>


                <div class="steps">

                    <article class="step-card">

                        <div class="step-icon">▲</div>

                        <span>Stap 01</span>

                        <h3>Jij meldt de pech</h3>

                        <p>
                            Duid op de kaart je locatie aan, geef bestemming voor
                            je locatie, kies je voertuig en omschrijf het probleem.
                        </p>

                    </article>


                    <article class="step-card">

                        <div class="step-icon">↔</div>

                        <span>Stap 02</span>

                        <h3>Een takeldienst accepteert</h3>

                        <p>
                            Beschikbare takeldiensten in jouw werkgebied ontvangen
                            de oproep realtime. De eerste die accepteert, krijgt de
                            opdracht.
                        </p>

                    </article>


                    <article class="step-card">

                        <div class="step-icon">▣</div>

                        <span>Stap 03</span>

                        <h3>Volgen tot afronding</h3>

                        <p>
                            Je volgt de aankomst op de kaart, ziet de status en
                            kan de takeldienst rechtstreeks bereiken.
                        </p>

                    </article>

                </div>

            </div>

        </section>

        <section class="pricing section">

            <div class="container">

                <p class="eyebrow orange-text">ABONNEMENTEN</p>

                <h2>Kies de formule die bij jou past</h2>

                <p class="section-description">
                    Elke formule dekt een aantal takeldiensten per jaar.
                    Zo weet je op voorhand waar je aan toe bent — geen verrassingen
                    aan de kant van de weg.
                </p>


                <div class="pricing-grid">

                    <!-- BASIC -->

                    <article class="price-card">

                        <h3>Basic</h3>

                        <div class="price">
                            <strong>9.99 €</strong>
                            <span>/ jaar</span>
                        </div>

                        <p class="orange-text">
                            2 takeldiensten inbegrepen
                        </p>

                        <p class="price-description">
                            Toegang tot 24/7 takeldiensten om betrouwbaar
                            geholpen te worden.
                        </p>

                        <ul>
                            <li>✓ 2 takeldiensten per maand</li>
                            <li>✓ Takeling tot 30 km gedekt</li>
                            <li>✓ 24/7 beschikbaar</li>
                            <li>✓ Eén voertuig registreren</li>
                        </ul>

                        <a href="register.php" class="btn btn-orange price-button">
                            Account aanmaken
                        </a>

                    </article>


                    <!-- COMFORT -->

                    <article class="price-card popular">

                        <div class="popular-label">MEEST GEKOZEN</div>

                        <h3>Comfort</h3>

                        <div class="price">
                            <strong>19.99 €</strong>
                            <span>/ jaar</span>
                        </div>

                        <p class="orange-text">
                            4 takeldiensten inbegrepen
                        </p>

                        <p class="price-description">
                            Takeling tot 60 km, betrouwbare service en extra
                            voordelen voor bestuurders.
                        </p>

                        <ul>
                            <li>✓ 4 takeldiensten per maand</li>
                            <li>✓ Takeling tot 60 km gedekt</li>
                            <li>✓ Batterijhulp en bandenservice</li>
                            <li>✓ Tot 3 voertuigen registreren</li>
                            <li>✓ Voorrang bij piekmomenten</li>
                        </ul>

                        <a href="register.php" class="btn btn-orange price-button">
                            Account aanmaken
                        </a>

                    </article>


                    <!-- PREMIUM -->

                    <article class="price-card">

                        <h3>Premium</h3>

                        <div class="price">
                            <strong>34.99 €</strong>
                            <span>/ jaar</span>
                        </div>

                        <p class="orange-text">
                            8 takeldiensten inbegrepen
                        </p>

                        <p class="price-description">
                            Onbeperkte afstand, pechhulp naar de garage en
                            maximale ondersteuning.
                        </p>

                        <ul>
                            <li>✓ 8 takeldiensten per maand</li>
                            <li>✓ Onbeperkte takelafstand</li>
                            <li>✓ Pechverhelping in heel Europa</li>
                            <li>✓ Onbeperkt voertuigen registreren</li>
                            <li>✓ Prioritaire interventie binnen 30 minuten</li>
                        </ul>

                        <a href="register.php" class="btn btn-orange price-button">
                            Account aanmaken
                        </a>

                    </article>

                </div>

                <p class="pricing-note">
                    Prijzen zijn per jaar en worden via een beveiligde betaling
                    afgerekend. Je kan op elk moment opzeggen.
                </p>

            </div>

        </section>


        <!-- ================= CTA ================= -->
        <?php if (!$loggedIn): ?>
            <section class="cta">

                <div class="container">

                    <p class="eyebrow">KLAAR OM DE STARTEN?</p>

                    <h2>Maak vandaag nog je account aan</h2>

                    <p>
                        Bestuurders melden pech met één klik. Takeldiensten ontvangen
                        oproepen in hun werkgebied. Beheerders houden het volledige
                        netwerk in handen.
                    </p>

                    <div class="cta-buttons">

                        <a href="register.php" class="btn btn-orange">
                            Account aanmaken
                        </a>

                        <a href="login.php" class="btn btn-dark-outline">
                            Ik heb al een account
                        </a>

                    </div>

                </div>

            </section>
        <?php endif; ?>

    </main>


    <!-- ================= FOOTER ================= -->

    <footer class="footer">

        <div class="container footer-grid">

            <div>
                <strong>Pechverhelping</strong>

                <p>
                    Het platform dat bestuurders met autopech rechtstreeks
                    verbindt met beschikbare takeldiensten. 24/7 in heel België.
                </p>
            </div>


            <div class="footer-links">
                <a href="#">Home</a>
                <a href="login.php">Inloggen</a>
                <a href="register.php">Account aanmaken</a>
            </div>


            <div class="footer-contact">
                <p>☎ Noodnummer: 0800 00 000</p>
                <p>✉ hulp@pechverhelping.be</p>
            </div>

        </div>

        <div class="container copyright">
            © 2026 Pechverhelping. Alle rechten voorbehouden.
        </div>

    </footer>

</body>

</html>