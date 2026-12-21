<?php

require_once __DIR__ . '/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit;
}

$submittedToken = $_POST['csrf_token'] ?? '';
$sessionToken = $_SESSION['csrf_token'] ?? '';

if (!is_string($submittedToken)  // bevat het tekst?
    || !is_string($sessionToken)
    || $submittedToken === '' // kijken of tokens niet leeg zijn.
    || $sessionToken === ''
    || !hash_equals($sessionToken, $submittedToken) 
    // Voorkomt CSRF-aanvallen door de tokens te vergelijken.
    // hash_equals() beschermt de vergelijking tegen timingaanvallen.
) {
    header('Location: login.php');
    exit;
}

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

session_destroy();

header('Location: login.php');
exit;
