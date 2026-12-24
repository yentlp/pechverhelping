<?php

require_once __DIR__ . '/../bootstrap.php';

use Pechverhelping\BreakdownCall;

// Only logged-in mechanics can load open calls.
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'mechanic'
) {
    http_response_code(403);
    exit('Geen toegang.');
}

// Get the current open calls.
$breakdownCall = new BreakdownCall();
$openCalls = $breakdownCall->getOpenCalls();

// Return the same HTML as the dashboard.
require __DIR__ . '/../includes/open-calls.php';