<?php

namespace Pechverhelping\Database;

use PDO;
use RuntimeException;

class Database
{
    public function connect()
    {
        // Controleer of de applicatie op Railway draait.
        if (getenv('RAILWAY_ENVIRONMENT') !== false) {

            // Gebruik de databasegegevens van Railway.
            $requiredVariables = [
                'MYSQLHOST',
                'MYSQLPORT',
                'MYSQLDATABASE',
                'MYSQLUSER',
                'MYSQLPASSWORD'
            ];

            $config = [];

            foreach ($requiredVariables as $variable) {
                $value = getenv($variable);

                if ($value === false || $value === '') {
                    throw new RuntimeException(
                        'Ontbrekende databaseconfiguratie: ' . $variable
                    );
                }

                $config[$variable] = $value;
            }

            $host = $config['MYSQLHOST'];
            $port = $config['MYSQLPORT'];
            $database = $config['MYSQLDATABASE'];
            $username = $config['MYSQLUSER'];
            $password = $config['MYSQLPASSWORD'];

        } else {

            // Gebruik lokaal de bestaande XAMPP-configuratie.
            $config = require __DIR__ . '/../../../config/database.php';

            $host = $config['host'];
            $port = $config['port'];
            $database = $config['database'];
            $username = $config['username'];
            $password = $config['password'];
        }

        // Maak de PDO-verbinding.
        $dsn = 'mysql:host=' . $host
            . ';port=' . $port
            . ';dbname=' . $database
            . ';charset=utf8mb4';

        return new PDO(
            $dsn,
            $username,
            $password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
    }
}

