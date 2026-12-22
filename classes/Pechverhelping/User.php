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

            $insertStatement = $this->database->prepare(
                'INSERT INTO users (name, email, password_hash, phone)
                 VALUES (:name, :email, :password_hash, :phone)'
            );
            $insertStatement->execute([
                'name' => $firstName . ' ' . $lastName,
                'email' => $email,
                'password_hash' => $passwordHash,
                'phone' => $phone,
            ]);

            $userId = (int) $this->database->lastInsertId();

            $roleStatement = $this->database->prepare(
                'SELECT id FROM roles WHERE name = :name'
            );
            $roleStatement->execute(['name' => 'klant']);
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
        // Get the user and their role.
        $sql = "SELECT
                users.id,
                users.first_name,
                users.last_name,
                users.password_hash,
                roles.name AS role
            FROM users
            INNER JOIN user_roles
                ON users.id = user_roles.user_id
            INNER JOIN roles
                ON user_roles.role_id = roles.id
            WHERE users.email = :email";

        $statement = $this->database->prepare($sql);
        $statement->bindValue(':email', strtolower(trim($email)), PDO::PARAM_STR);
        $statement->execute();

        $user = $statement->fetch(PDO::FETCH_ASSOC);

        // Check whether the user exists and the password is correct.
        if ($user === false || !password_verify($password, $user['password_hash'])) {
            return null;
        }

        return [
            'id' => (int) $user['id'],
            'first_name' => $user['first_name'],
            'last_name' => $user['last_name'],
            'role' => $user['role'],
        ];
    }

    public function countCustomers()
    {
        // Count users with the customer role.
        $sql = "SELECT COUNT(DISTINCT users.id) AS total
            FROM users
            INNER JOIN user_roles
                ON users.id = user_roles.user_id
            INNER JOIN roles
                ON user_roles.role_id = roles.id
            WHERE roles.name = :role";

        $stmt = $this->database->prepare($sql);
        $stmt->bindValue(':role', 'customer');
        $stmt->execute();

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result['total'];
    }
}

class UserAlreadyExistsException extends \RuntimeException {}
