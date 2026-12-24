<?php

require_once __DIR__ . '/bootstrap.php';

use Pechverhelping\Database\Database;
use Pechverhelping\User;

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$database = (new Database())->connect();
$user = new User($database);

if (!$user->hasAdminRole((int) $_SESSION['user_id'])) {
    http_response_code(403);
    exit('Je hebt geen toegang tot deze pagina.');
}

$escape = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$customerId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$customers = $user->getCustomers();
$customer = $customerId ? $user->getCustomerDetails((int) $customerId) : null;

?>
<!DOCTYPE html>
<html lang="nl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Klanten | Pechverhelping</title>
    <link rel="stylesheet" href="css/style.css?v=9">
</head>

<body class="admin-dashboard-page">
    <?php require __DIR__ . '/includes/admin-header.php'; ?>

    <main class="admin-main">
        <header class="admin-page-header">
            <p class="admin-page-label">ADMINOMGEVING</p>
            <h1>Klanten</h1>
            <p>Bekijk en beheer klanten, hun voertuigen en lidmaatschappen.</p>
        </header>

        <?php if ($customerId !== false && $customerId !== null): ?>
            <?php if ($customer === null): ?>
                <p class="admin-customer-empty" role="status">Deze klantgegevens zijn niet beschikbaar of de klant is niet toegelaten.</p>
                <p><a class="admin-customer-link" href="admin-klanten.php">Terug naar het klantenoverzicht</a></p>

            <?php else: ?>
                <section aria-labelledby="customer-title">
                    <h2 id="customer-title">
                        <?= $escape($customer['first_name']) ?>
                        <?= $escape($customer['last_name']) ?>
                    </h2>
                    <p>
                        <a class="admin-customer-link" href="admin-klanten.php">
                            Terug naar het klantenoverzicht
                        </a>
                    </p>

                    <p>
                        <a
                            class="admin-customer-link"
                            href="admin-klant-aanpassen.php?id=<?= (int) $customer['id'] ?>">
                            Klant aanpassen
                        </a>
                    </p>

                    <div class="admin-customer-grid">
                        <article class="admin-customer-card">
                            <h3>Klantgegevens</h3>
                            <dl>
                                <div>
                                    <dt>Naam</dt>
                                    <dd><?= $escape(trim($customer['first_name'] . ' ' . $customer['last_name'])) ?></dd>
                                </div>
                                <div>
                                    <dt>E-mailadres</dt>
                                    <dd><?= $escape($customer['email']) ?></dd>
                                </div>
                                <div>
                                    <dt>Telefoonnummer</dt>
                                    <dd><?= $escape($customer['phone'] ?? 'Niet beschikbaar') ?></dd>
                                </div>
                            </dl>
                        </article>

                        <article class="admin-customer-card">
                            <h3>Voertuigen</h3>
                            <?php if ($customer['vehicles'] === []): ?>
                                <p class="admin-customer-empty">Deze klant heeft nog geen voertuigen.</p>
                            <?php else: ?>
                                <?php foreach ($customer['vehicles'] as $vehicle): ?>
                                    <dl>
                                        <div>
                                            <dt>Nummerplaat</dt>
                                            <dd><?= $escape($vehicle['license_plate']) ?></dd>
                                        </div>
                                        <div>
                                            <dt>Merk en model</dt>
                                            <dd><?= $escape(trim(($vehicle['brand'] ?? '') . ' ' . ($vehicle['model'] ?? ''))) ?: 'Niet beschikbaar' ?></dd>
                                        </div>
                                        <div>
                                            <dt>Kleur</dt>
                                            <dd><?= $escape($vehicle['color'] ?? 'Niet beschikbaar') ?></dd>
                                        </div>
                                    </dl>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </article>
                    </div>

                    <article class="admin-customer-card" style="margin-top: 20px;">
                        <h3>Lidmaatschappen</h3>
                        <?php if ($customer['memberships'] === []): ?>
                            <p class="admin-customer-empty">Deze klant heeft nog geen lidmaatschap.</p>
                        <?php else: ?>
                            <?php foreach ($customer['memberships'] as $membership): ?>
                                <dl>
                                    <div>
                                        <dt>Voertuig</dt>
                                        <dd><?= $escape($membership['license_plate']) ?></dd>
                                    </div>
                                    <div>
                                        <dt>Periode</dt>
                                        <dd><?= $escape($membership['start_date']) ?> tot <?= $escape($membership['end_date']) ?></dd>
                                    </div>
                                    <div>
                                        <dt>Basisprijs excl. btw</dt>
                                        <dd>EUR <?= $escape(number_format((float) $membership['base_price_excl_vat'], 2, ',', '.')) ?></dd>
                                    </div>
                                    <div>
                                        <dt>Korting</dt>
                                        <dd><?= $escape(number_format((float) $membership['discount_percentage'], 2, ',', '.')) ?>%</dd>
                                    </div>
                                </dl>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </article>
                </section>
            <?php endif; ?>
        <?php else: ?>
            <section class="admin-customers" aria-labelledby="customers-title">
                <h2 id="customers-title">Klantenoverzicht</h2>
                <a class="admin-customer-link" href="admin-klant-toevoegen.php">Klant toevoegen</a>
                <?php if ($customers === []): ?>
                    <p class="admin-customer-empty" role="status">Er zijn nog geen klanten..</p>
                <?php else: ?>
                    <div class="admin-customer-table-wrapper">
                        <table class="admin-customer-table">
                            <thead>
                                <tr>
                                    <th scope="col">Naam</th>
                                    <th scope="col">E-mailadres</th>
                                    <th scope="col">Telefoonnummer</th>
                                    <th scope="col">Actieve lidmaatschappen</th>
                                    <th scope="col">Details</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php foreach ($customers as $customerRow): ?>
                                    <tr>
                                        <td> <?= $escape(trim($customerRow['first_name'] . ' ' . $customerRow['last_name'])) ?></td>

                                        <td><?= $escape($customerRow['email']) ?></td>

                                        <td> <?= $escape($customerRow['phone'] ?? 'Niet beschikbaar') ?></td>

                                        <td> <?= (int) $customerRow['active_memberships'] ?> </td>

                                        <td>
                                            <a
                                                class="admin-customer-link"
                                                href="admin-klanten.php?id=<?= (int) $customerRow['id'] ?>">
                                                Gegevens bekijken
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </main>
</body>

</html>