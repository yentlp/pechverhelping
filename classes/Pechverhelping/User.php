<?php

namespace Pechverhelping;

use PDO;
use PDOException;

class User
{
    private PDO $database;

    public function __construct(PDO $database)
    {
        $this->database = $database;
    }

    public function validate(array $data): array
    {
        $errors = [];

        $firstName = trim((string) ($data['first_name'] ?? ''));
        $lastName = trim((string) ($data['last_name'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $phone = trim((string) ($data['phone'] ?? ''));
        $password = (string) ($data['password'] ?? '');
        $passwordConfirm = (string) ($data['password_confirm'] ?? '');

        if ($firstName === '') {
            $errors[] = 'Voornaam is verplicht.';
        } elseif (strlen($firstName) > 75) {
            $errors[] = 'Voornaam mag maximaal 75 tekens bevatten.';
        }
        if ($lastName === '') {
            $errors[] = 'Achternaam is verplicht.';
        } elseif (strlen($lastName) > 75) {
            $errors[] = 'Achternaam mag maximaal 75 tekens bevatten.';
        }
        if ($email === '') {
            $errors[] = 'E-mailadres is verplicht.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Voer een geldig e-mailadres in.';
        } elseif (strlen($email) > 255) {
            $errors[] = 'E-mailadres mag maximaal 255 tekens bevatten.';
        }
        if ($phone === '') {
            $errors[] = 'Telefoonnummer is verplicht.';
        } elseif (strlen($phone) > 30) {
            $errors[] = 'Telefoonnummer mag maximaal 30 tekens bevatten.';
        }
        if ($password === '') {
            $errors[] = 'Wachtwoord is verplicht.';
        } elseif (strlen($password) < 8) {
            $errors[] = 'Het wachtwoord moet minstens 8 tekens bevatten.';
        }
        if ($password !== $passwordConfirm) {
            $errors[] = 'De wachtwoorden komen niet overeen.';
        }

        return $errors;
    }

    public function register(array $data): int
    {
        $firstName = trim((string) ($data['first_name'] ?? ''));
        $lastName = trim((string) ($data['last_name'] ?? ''));
        $email = strtolower(trim((string) ($data['email'] ?? '')));
        $phone = trim((string) ($data['phone'] ?? ''));
        $passwordHash = password_hash((string) ($data['password'] ?? ''), PASSWORD_BCRYPT);

        if (!is_string($passwordHash)) {
            throw new \RuntimeException('Het wachtwoord kon niet worden versleuteld.');
        }

        $this->database->beginTransaction();

        try {
            $checkStatement = $this->database->prepare(
                'SELECT id FROM users WHERE email = :email'
            );
            $checkStatement->execute(['email' => $email]);

            if ($checkStatement->fetch() !== false) {
                throw new UserAlreadyExistsException();
            }

            $columnStatement = $this->database->query("SHOW COLUMNS FROM users");
            $columns = $columnStatement->fetchAll(PDO::FETCH_COLUMN);

            if (in_array('first_name', $columns, true) && in_array('last_name', $columns, true)) {
                $insertStatement = $this->database->prepare(
                    'INSERT INTO users (first_name, last_name, email, password_hash, phone)
                     VALUES (:first_name, :last_name, :email, :password_hash, :phone)'
                );
                $insertValues = [
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'email' => $email,
                    'password_hash' => $passwordHash,
                    'phone' => $phone,
                ];
            } else {
                $insertStatement = $this->database->prepare(
                    'INSERT INTO users (name, email, password_hash, phone)
                     VALUES (:name, :email, :password_hash, :phone)'
                );
                $insertValues = [
                    'name' => $firstName . ' ' . $lastName,
                    'email' => $email,
                    'password_hash' => $passwordHash,
                    'phone' => $phone,
                ];
            }
            $insertStatement->execute($insertValues);

            $userId = (int) $this->database->lastInsertId();

            $roleStatement = $this->database->prepare(
                'SELECT id FROM roles WHERE name IN (:customer, :klant) LIMIT 1'
            );
            $roleStatement->execute([
                'customer' => 'customer',
                'klant' => 'klant',
            ]);
            $role = $roleStatement->fetch();

            if ($role !== false) {
                $roleInsert = $this->database->prepare(
                    'INSERT INTO user_roles (user_id, role_id)
                     VALUES (:user_id, :role_id)'
                );
                $roleInsert->execute([
                    'user_id' => $userId,
                    'role_id' => (int) $role['id'],
                ]);
            }

            $this->database->commit();
            return $userId;
        } catch (UserAlreadyExistsException $exception) {
            $this->database->rollBack();
            throw $exception;
        } catch (PDOException $exception) {
            $this->database->rollBack();

            if ($exception->getCode() === '23000') {
                throw new UserAlreadyExistsException();
            }

            throw $exception;
        } catch (\Throwable $exception) {
            $this->database->rollBack();
            throw $exception;
        }
    }

    public function authenticate(string $email, string $password): ?array
    {
        $columnStatement = $this->database->query("SHOW COLUMNS FROM users");
        $columns = $columnStatement->fetchAll(PDO::FETCH_COLUMN);

        if (in_array('first_name', $columns, true) && in_array('last_name', $columns, true)) {
            $statement = $this->database->prepare(
                'SELECT id, first_name, last_name, password_hash
                 FROM users
                 WHERE email = :email
                 LIMIT 1'
            );
        } else {
            $statement = $this->database->prepare(
                'SELECT id, name, password_hash
                 FROM users
                 WHERE email = :email
                 LIMIT 1'
            );
        }

        $statement->bindValue(':email', strtolower(trim($email)), PDO::PARAM_STR);
        $statement->execute();
        $user = $statement->fetch();

        if ($user === false || !password_verify($password, (string) $user['password_hash'])) {
            return null;
        }

        if (isset($user['first_name'])) {
            $firstName = (string) $user['first_name'];
            $lastName = (string) $user['last_name'];
        } else {
            $nameParts = preg_split('/\s+/', trim((string) $user['name'])) ?: [];
            $firstName = $nameParts[0] ?? '';
            array_shift($nameParts);
            $lastName = implode(' ', $nameParts);
        }

        $roles = $this->getRoles((int) $user['id']);

        return [
            'id' => (int) $user['id'],
            'first_name' => $firstName,
            'last_name' => $lastName,
            'roles' => $roles,
        ];
    }

    public function getRoles(int $userId): array
    {
        $statement = $this->database->prepare(
            'SELECT r.name
             FROM roles r
             INNER JOIN user_roles ur ON ur.role_id = r.id
             WHERE ur.user_id = :user_id'
        );
        $statement->execute(['user_id' => $userId]);
        return $statement->fetchAll(PDO::FETCH_COLUMN);
    }

    public function countCustomers(): int
    {
        $statement = $this->database->prepare(
            'SELECT COUNT(DISTINCT u.id)
             FROM users u
             INNER JOIN user_roles ur ON ur.user_id = u.id
             INNER JOIN roles r ON r.id = ur.role_id
             WHERE r.name IN (:customer, :klant)'
        );
        $statement->execute(['customer' => 'customer', 'klant' => 'klant']);
        return (int) $statement->fetchColumn();
    }

    public function getCustomers(): array
    {
        $columnStatement = $this->database->query("SHOW COLUMNS FROM users");
        $columns = $columnStatement->fetchAll(PDO::FETCH_COLUMN);

        if (in_array('first_name', $columns, true) && in_array('last_name', $columns, true)) {
            $select = 'u.id, u.first_name, u.last_name, u.email, u.phone';
        } else {
            $select = "u.id, u.name AS first_name, '' AS last_name, u.email, u.phone";
        }

        $statement = $this->database->prepare(
            'SELECT DISTINCT ' . $select . '
             FROM users u
             INNER JOIN user_roles ur ON ur.user_id = u.id
             INNER JOIN roles r ON r.id = ur.role_id
             WHERE r.name IN (:customer, :klant)
             ORDER BY ' . (in_array('first_name', $columns, true) ? 'u.first_name, u.last_name' : 'u.name')
        );
        $statement->execute(['customer' => 'customer', 'klant' => 'klant']);
        return $statement->fetchAll();
    }

    public function getCustomerDetails(int $customerId): ?array
    {
        $columnStatement = $this->database->query("SHOW COLUMNS FROM users");
        $columns = $columnStatement->fetchAll(PDO::FETCH_COLUMN);

        if (in_array('first_name', $columns, true) && in_array('last_name', $columns, true)) {
            $select = 'u.id, u.first_name, u.last_name, u.email, u.phone';
        } else {
            $select = "u.id, u.name AS first_name, '' AS last_name, u.email, u.phone";
        }

        $statement = $this->database->prepare(
            'SELECT ' . $select . '
             FROM users u
             INNER JOIN user_roles ur ON ur.user_id = u.id
             INNER JOIN roles r ON r.id = ur.role_id
             WHERE u.id = :id
               AND r.name IN (:customer, :klant)
             LIMIT 1'
        );
        $statement->execute([
            'id' => $customerId,
            'customer' => 'customer',
            'klant' => 'klant',
        ]);
        $customer = $statement->fetch();

        if ($customer === false) {
            return null;
        }

        $vehiclesStatement = $this->database->prepare(
            'SELECT v.id, v.license_plate, v.brand, v.model, v.color
             FROM vehicles v
             WHERE v.user_id = :user_id
             ORDER BY v.id'
        );
        $vehiclesStatement->execute(['user_id' => $customerId]);
        $customer['vehicles'] = $vehiclesStatement->fetchAll();

        $membershipsStatement = $this->database->prepare(
            'SELECT m.id, m.vehicle_id, v.license_plate, m.start_date, m.end_date,
                    m.base_price_incl_vat, m.discount_percentage
             FROM memberships m
             INNER JOIN vehicles v ON v.id = m.vehicle_id
             WHERE v.user_id = :user_id
             ORDER BY m.end_date DESC, m.id DESC'
        );
        $membershipsStatement->execute(['user_id' => $customerId]);
        $customer['memberships'] = $membershipsStatement->fetchAll();

        return $customer;
    }

    public function hasAdminRole(int $userId): bool
    {
        $roles = $this->getRoles($userId);
        return in_array('admin', $roles, true)
            || in_array('beheerder', $roles, true);
    }
}

class UserAlreadyExistsException extends \RuntimeException
{
}
