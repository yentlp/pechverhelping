<?php

namespace Pechverhelping;

use PDO;
use PDOException;

class Vehicle
{
    private PDO $database;

    public function __construct(PDO $database)
    {
        $this->database = $database;
    }

    public function validate(array $data): array
    {
        $errors = [];

        $licensePlate = strtoupper(trim((string) ($data['license_plate'] ?? '')));
        $brand = trim((string) ($data['brand'] ?? ''));
        $model = trim((string) ($data['model'] ?? ''));
        $color = trim((string) ($data['color'] ?? ''));

        if ($licensePlate === '') {
            $errors[] = 'Nummerplaat is verplicht.';
        } elseif (strlen($licensePlate) > 20) {
            $errors[] = 'Nummerplaat mag maximaal 20 tekens bevatten.';
        } elseif (!preg_match('/^[A-Z0-9][A-Z0-9 -]*$/', $licensePlate)) {
            $errors[] = 'Een nummerplaat mag alleen letters, cijfers, spaties en streepjes bevatten.';
        }
        if (strlen($brand) > 100) {
            $errors[] = 'Merk mag maximaal 100 tekens bevatten.';
        }
        if (strlen($model) > 100) {
            $errors[] = 'Model mag maximaal 100 tekens bevatten.';
        }
        if (strlen($color) > 50) {
            $errors[] = 'Kleur mag maximaal 50 tekens bevatten.';
        }

        return $errors;
    }

    // Het user_id komt altijd uit de sessie, nooit uit het formulier.
    public function add(int $userId, array $data): int
    {
        $statement = $this->database->prepare(
            'INSERT INTO vehicles (user_id, license_plate, brand, model, color)
             VALUES (:user_id, :license_plate, :brand, :model, :color)'
        );

        try {
            $statement->execute([
                'user_id' => $userId,
                'license_plate' => strtoupper(trim((string) ($data['license_plate'] ?? ''))),
                'brand' => trim((string) ($data['brand'] ?? '')) ?: null,
                'model' => trim((string) ($data['model'] ?? '')) ?: null,
                'color' => trim((string) ($data['color'] ?? '')) ?: null,
            ]);
        } catch (PDOException $exception) {
            // 1062 = dubbele waarde (license_plate is uniek)
            if (($exception->errorInfo[1] ?? null) === 1062) {
                throw new VehicleAlreadyExistsException();
            }

            throw $exception;
        }

        return (int) $this->database->lastInsertId();
    }

    // Enkel de voertuigen van deze klant.
    public function getByUser(int $userId): array
    {
        $statement = $this->database->prepare(
            'SELECT id, license_plate, brand, model, color
             FROM vehicles
             WHERE user_id = :user_id
             ORDER BY license_plate'
        );
        $statement->execute(['user_id' => $userId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    // Controle voor later (wijzigen of gebruiken): is dit voertuig van deze klant?
    public function belongsToUser(int $vehicleId, int $userId): bool
    {
        $statement = $this->database->prepare(
            'SELECT id FROM vehicles WHERE id = :id AND user_id = :user_id'
        );
        $statement->execute(['id' => $vehicleId, 'user_id' => $userId]);

        return $statement->fetch() !== false;
    }
}

class VehicleAlreadyExistsException extends \RuntimeException
{
}