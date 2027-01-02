<?php $currentPage = basename($_SERVER['SCRIPT_NAME']); ?>
<header class="header">
    <div class="container nav">
        <a href="dashboard.php" class="logo" aria-label="Pechverhelping - naar het klantendashboard">
            <span class="logo-icon" aria-hidden="true">↔</span>
            <span class="logo-text">
                <strong>Pechverhelping</strong>
                <span>VLAANDEREN • 24/7</span>
            </span>
        </a>

        <nav aria-label="Klantmenu">
            <ul class="account-nav">
                <li><a href="dashboard.php"<?= $currentPage === 'dashboard.php' ? ' aria-current="page"' : '' ?>>Dashboard</a></li>
                <li><a href="profiel.php"<?= $currentPage === 'profiel.php' ? ' aria-current="page"' : '' ?>>Profiel</a></li>
                <li><a href="voertuigen.php"<?= $currentPage === 'voertuigen.php' ? ' aria-current="page"' : '' ?>>Mijn voertuigen</a></li>
                <li><a href="lidmaatschap-aanvragen.php"<?= $currentPage === 'lidmaatschap-aanvragen.php' ? ' aria-current="page"' : '' ?>>Lidmaatschap</a></li>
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