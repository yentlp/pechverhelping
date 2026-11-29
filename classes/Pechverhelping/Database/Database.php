<?php

namespace Pechverhelping\Database;

// Gebruik de ingebouwde PDO-class van PHP.
use PDO; 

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
            $config['password']
        );
    }
}