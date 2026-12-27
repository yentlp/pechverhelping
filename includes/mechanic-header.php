<header class="mechanic-topbar">

    <a href="p-dashboard.php" class="mechanic-topbar-logo">
        <span class="mechanic-topbar-logo-icon" aria-hidden="true">↔</span>

        <span>
            <strong>Pechverhelping</strong>
            <small>VLAANDEREN • 24/7</small>
        </span>
    </a>

    <nav aria-label="Navigatie pechverhelper">
        <ul class="mechanic-topbar-nav">
            <li>
                <a href="p-dashboard.php" class="is-active" aria-current="page">
                    Dashboard
                </a>
            </li>
            <li><a href="p-geschiedenis.php">Geschiedenis</a></li>
            <li>
                <form method="post" action="logout.php" class="logout-form">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                    <button type="submit" class="account-logout-button">Uitloggen</button>
                </form>
            </li>
        </ul>
    </nav>

    <span class="mechanic-topbar-role">Pechverhelper</span>

</header>