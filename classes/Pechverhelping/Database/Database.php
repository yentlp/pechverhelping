<?php

namespace Pechverhelping\Database;

// Gebruik de ingebouwde PDO-class van PHP.
use PDO; 
use PDOException;

class Database
{
    public function connect()
    {
        // Haal de persoonlijke database-instellingen op.
        $config = require __DIR__ . '/../../../config/database.php';

        // Vertel PDO waar de database te vinden is.
        $dsn = 'mysql:host=' . $config['host']
            . ';port=' . $config['port']
            . ';dbname=' . $config['database']
            . ';charset=utf8mb4';

        // Maak de verbinding en geef die terug.
        return new PDO(
            $dsn,
            $config['username'],
            $config['password'],
            [
                PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
    }
}