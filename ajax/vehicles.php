<?php

session_start();

require_once __DIR__ . '/../classes/Pechverhelping/Database/Database.php';
require_once __DIR__ . '/../classes/Pechverhelping/Vehicle.php';

use Pechverhelping\Database\Database;
use Pechverhelping\Vehicle;
use Pechverhelping\VehicleAlreadyExistsException;

header('Content-Type: application/json; charset=utf-8');

function respond(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body);
    exit;
}

// Enkel ingelogde klanten. Het user_id komt uit de sessie, nooit uit het formulier.
if (!isset($_SESSION['user_id'])) {
    respond(401, ['errors' => ['Je moet ingelogd zijn.']]);
}

$userId = (int) $_SESSION['user_id'];

try {
    $vehicle = new Vehicle((new Database())->connect());

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        respond(200, ['vehicles' => $vehicle->getByUser($userId)]);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $errors = $vehicle->validate($_POST);
        if ($errors !== []) {
            respond(422, ['errors' => $errors]);
        }

        $vehicle->add($userId, $_POST);
        respond(201, ['vehicles' => $vehicle->getByUser($userId)]);
    }

    respond(405, ['errors' => ['Methode niet toegestaan.']]);
} catch (VehicleAlreadyExistsException $exception) {
    respond(409, ['errors' => ['Deze nummerplaat is al geregistreerd.']]);
} catch (\Throwable $exception) {
    respond(500, ['errors' => ['Er ging iets mis. Probeer het later opnieuw.']]);
}