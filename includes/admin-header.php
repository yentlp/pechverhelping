<header class="admin-header">

        <a href="admin-dashboard.php" class="admin-logo">Pechverhelping</a>

        <nav aria-label="Navigatie admin">
            <ul class="admin-nav">
                <li>
                    <a href="admin-dashboard.php">Dashboard</a>
                </li>
                <li>Oproepen</li>
                <li><a href="admin-klanten.php">Klanten</a></li>
                <li>Pechverhelpers</li>
                <li>Winstgevendheid</li>
                <li>
                        <form method="post" action="logout.php" class="logout-form">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                            <button type="submit" class="account-logout-button">Uitloggen</button>
                        </form>
                    </li>
            </ul>
        </nav>

    </header>