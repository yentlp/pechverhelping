<?php

require_once __DIR__ . '/../bootstrap.php';

use Pechverhelping\Database\Database;
use Pechverhelping\User;

header('Content-Type: application/json; charset=utf-8');

// Only logged-in users can access this endpoint.
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Je bent niet ingelogd.']);
    exit;
}

$database = (new Database())->connect();
$user = new User($database);

// Only admins can search for customers.
if (!$user->hasAdminRole((int) $_SESSION['user_id'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Je hebt geen toegang.']);
    exit;
}

// Search for customers using the supplied term.
$search = $_GET['search'] ?? '';

if (!is_string($search)) {
    http_response_code(400);
    echo json_encode(['error' => 'Ongeldige zoekterm.']);
    exit;
}

$customers = $user->getCustomers($search);

echo json_encode($customers);