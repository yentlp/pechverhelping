<?php
// Register a function that automatically loads project classes.
spl_autoload_register(function ($className) {
    // Only load classes that belong to the Pechverhelping namespace.
    $projectPrefix = 'Pechverhelping\\';

    // Stop if the class name does not start with the project namespace.
    if (strpos($className, $projectPrefix) !== 0) {
        return;
    }

    // Convert the namespace to a folder path.
    $classPath = str_replace('\\', '/', $className);

    // Build the full path to the class file.
    $filePath = __DIR__ . '/classes/' . $classPath . '.php';

    // Load the class file if it exists.
    if (file_exists($filePath)) {
        require_once $filePath;
    }
});


session_start();
// Genereer een CSRF-token om ongewenste acties namens de ingelogde gebruiker te voorkomen.
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}