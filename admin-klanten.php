<?php

require_once __DIR__ . '/bootstrap.php';

use Pechverhelping\Database\Database;
use Pechverhelping\User;

// Redirect visitors who are not logged in.
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Connect to the database.
$database = (new Database())->connect();
$user = new User($database);

// Only admins can access this page.
if (!$user->hasAdminRole((int) $_SESSION['user_id'])) {
    // Redirect users to the dashboard for their role.
    if (($_SESSION['role'] ?? '') === 'customer') {
        header('Location: dashboard.php');
        exit;
    }

    if (($_SESSION['role'] ?? '') === 'mechanic') {
        header('Location: p-dashboard.php');
        exit;
    }

    http_response_code(403);
    exit('Je hebt geen toegang tot deze pagina.');
}

// Prepare the customer overview and selected customer.
$escape = static fn($value): string => htmlspecialchars(
    (string) $value,
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);

$customerId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$customers = $user->getCustomers();
$customer = $customerId
    ? $user->getCustomerDetails((int) $customerId)
    : null;

$deleteError = '';

// Process a request to delete a customer.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_customer'])) {
    // Check the form token.
    if (
        empty($_SESSION['csrf_token']) ||
        empty($_POST['csrf_token']) ||
        !is_string($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        http_response_code(403);
        exit('De formuliercontrole is verlopen. Vernieuw de pagina en probeer opnieuw.');
    }

    // Only an existing customer can be deleted.
    if ($customer === null) {
        http_response_code(404);
        exit('Klant niet gevonden.');
    }

    try {
        $result = $user->deleteCustomer((int) $customerId);

        if ($result === 'deleted') {
            $_SESSION['customer_message'] = 'De klant en de gekoppelde gegevens zijn verwijderd.';
            header('Location: admin-klanten.php');
            exit;
        } elseif ($result === 'active_membership') {
            $deleteError = 'Deze klant kan niet worden verwijderd omdat er een actief lidmaatschap is.';
        } elseif ($result === 'other_role') {
            $deleteError = 'Dit account heeft ook een beheerders- of pechverhelpersrol en kan hier niet worden verwijderd.';
        } else {
            $deleteError = 'De klant is niet gevonden.';
        }
    } catch (\Throwable $exception) {
        error_log('Klant verwijderen mislukt.');
        $deleteError = 'De klant kon niet worden verwijderd. Probeer opnieuw.';
    }
}

?>
<!DOCTYPE html>
<html lang="nl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Klanten | Pechverhelping</title>
    <link rel="stylesheet" href="css/style.css?v=11">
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
                <section class="admin-customer-detail" aria-labelledby="customer-title">
                    <h2 id="customer-title">
                        <?= $escape($customer['first_name']) ?>
                        <?= $escape($customer['last_name']) ?>
                    </h2>
                    <p>
                        <a class="admin-customer-link" href="admin-klanten.php">
                            Terug naar het klantenoverzicht
                        </a>
                    </p>

                    <div class="admin-customer-actions">
                        <a
                            class="admin-customer-edit-button"
                            href="admin-klant-aanpassen.php?id=<?= (int) $customer['id'] ?>">
                            Klant aanpassen
                        </a>

                        <form
                            method="post"
                            action="admin-klanten.php?id=<?= (int) $customer['id'] ?>"
                            onsubmit="return confirm('Wil je deze klant en alle gekoppelde gegevens definitief verwijderen?')">

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= $escape($_SESSION['csrf_token']) ?>">

                            <button class="admin-customer-delete-button" type="submit" name="delete_customer">
                                Klant verwijderen
                            </button>
                        </form>
                    </div>

                    <?php if ($deleteError !== ''): ?>
                        <p class="admin-message admin-message-error" role="alert">
                            <?= $escape($deleteError) ?>
                        </p>
                    <?php endif; ?>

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

                    </div>

                    <section class="admin-customer-vehicles" aria-labelledby="vehicles-title">
                        <h3 id="vehicles-title">Voertuigen en lidmaatschappen</h3>

                        <?php if ($customer['vehicles'] === []): ?>
                            <p>Deze klant heeft nog geen voertuigen.</p>
                        <?php else: ?>
                            <?php foreach ($customer['vehicles'] as $vehicle): ?>
                                <article class="admin-vehicle-card">
                                    <h4><?= $escape($vehicle['license_plate']) ?></h4>

                                    <p>
                                        <strong>Voertuig:</strong>
                                        <?= $escape(trim(($vehicle['brand'] ?? '') . ' ' . ($vehicle['model'] ?? ''))) ?: 'Niet beschikbaar' ?>
                                    </p>

                                    <p>
                                        <strong>Kleur:</strong>
                                        <?= $escape($vehicle['color'] ?? 'Niet beschikbaar') ?>
                                    </p>

                                    <h5>Lidmaatschappen</h5>

                                    <?php $hasMembership = false; ?>

                                    <?php foreach ($customer['memberships'] as $membership): ?>
                                        <?php if ((int) $membership['vehicle_id'] === (int) $vehicle['id']): ?>
                                            <?php
                                            $hasMembership = true;

                                            if ($membership['end_date'] < $membership['today_date']) {
                                                $status = 'Vervallen';
                                            } elseif ($membership['payment_status'] !== 'paid') {
                                                $status = 'Niet betaald';
                                            } elseif ($membership['start_date'] > $membership['today_date']) {
                                                $status = 'Start later';
                                            } else {
                                                $status = 'Actief';
                                            }
                                            ?>

                                            <div class="admin-membership">
                                                <p>
                                                    <strong>Status:</strong>
                                                    <?= $escape($status) ?>
                                                </p>

                                                <p>
                                                    <strong>Periode:</strong>
                                                    <?= $escape($membership['start_date']) ?>
                                                    tot
                                                    <?= $escape($membership['end_date']) ?>
                                                </p>
                                            </div>
                                        <?php endif; ?>
                                    <?php endforeach; ?>

                                    <?php if (!$hasMembership): ?>
                                        <p>Geen lidmaatschap.</p>
                                    <?php endif; ?>
                                </article>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </section>
                </section>
            <?php endif; ?>
        <?php else: ?>
            <section class="admin-customers" aria-labelledby="customers-title">
                <h2 id="customers-title">Klantenoverzicht</h2>

                <div class="admin-customer-search">
                    <input
                        type="search"
                        id="customer-search"
                        aria-label="Klanten zoeken"
                        placeholder="Zoek op naam of e-mailadres">
                </div>

                <?php if (!empty($_SESSION['customer_message'])): ?>
                    <p class="admin-message admin-message-success" role="status">
                        <?= $escape($_SESSION['customer_message']) ?>
                    </p>
                    <?php unset($_SESSION['customer_message']); ?>
                <?php endif; ?>

                <div class="admin-customer-add">
                    <a class="admin-customer-edit-button" href="admin-klant-toevoegen.php">
                        Klant toevoegen
                    </a>
                </div>

                <p
                    id="customer-search-message"
                    class="admin-customer-empty"
                    role="status"
                    <?= $customers !== [] ? 'hidden' : '' ?>>
                    Er zijn nog geen klanten.
                </p>

                <div class="admin-customer-table-wrapper" id="customer-table-wrapper"
                    <?= $customers === [] ? 'hidden' : '' ?>>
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

                        <tbody id="customer-table-body">
                            <?php foreach ($customers as $customerRow): ?>
                                <tr>
                                    <td><?= $escape(trim($customerRow['first_name'] . ' ' . $customerRow['last_name'])) ?></td>

                                    <td><?= $escape($customerRow['email']) ?></td>

                                    <td><?= $escape($customerRow['phone'] ?? 'Niet beschikbaar') ?></td>

                                    <td><?= (int) $customerRow['active_memberships'] ?></td>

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
            </section>
        <?php endif; ?>
    </main>


    <?php if ($customerId === false || $customerId === null): ?>
    <script src="js/admin-klanten.js"></script>
<?php endif; ?>
</body>

</html>