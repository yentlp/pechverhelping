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

            $columns = $this->getUserColumns();

            if (isset($columns['name'])) {
                $insertStatement = $this->database->prepare(
                    'INSERT INTO users (name, email, password_hash, phone)
                     VALUES (:name, :email, :password_hash, :phone)'
                );
                $insertStatement->execute([
                    'name' => trim($firstName . ' ' . $lastName),
                    'email' => $email,
                    'password_hash' => $passwordHash,
                    'phone' => $phone,
                ]);
            } else {
                $insertStatement = $this->database->prepare(
                    'INSERT INTO users (first_name, last_name, email, password_hash, phone)
                     VALUES (:first_name, :last_name, :email, :password_hash, :phone)'
                );
                $insertStatement->execute([
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'email' => $email,
                    'password_hash' => $passwordHash,
                    'phone' => $phone,
                ]);
            }

            $userId = (int) $this->database->lastInsertId();

            $roleStatement = $this->database->prepare(
                'SELECT id FROM roles
                 WHERE name IN (:customer, :klant)
                 LIMIT 1'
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
        $columns = $this->getUserColumns();
        $nameSelect = isset($columns['name'])
            ? 'users.name AS full_name'
            : 'users.first_name, users.last_name';

        $sql = "SELECT
                users.id,
                " . $nameSelect . ",
                users.email,
                users.phone,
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

        $roleNames = [
            'klant' => 'customer',
            'monteur' => 'mechanic',
            'beheerder' => 'admin',
        ];
        $role = $roleNames[$user['role']] ?? $user['role'];

        if (isset($columns['name'])) {
            $nameParts = preg_split('/\s+/', trim((string) $user['full_name'])) ?: []; // preg_split = splitst een string op in meerdere delen op basis van een regex-patroon.
            $firstName = $nameParts[0] ?? '';
            array_shift($nameParts);
            $lastName = implode(' ', $nameParts);
        } else {
            $firstName = (string) $user['first_name'];
            $lastName = (string) $user['last_name'];
        }

        return [
            'id' => (int) $user['id'],
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $user['email'],
            'phone' => $user['phone'],
            'role' => $role,
        ];
    }

    public function getProfile(int $userId): ?array
    {
        $columns = $this->getUserColumns();
        $selectName = isset($columns['name'])
            ? 'name'
            : 'first_name, last_name';
        $statement = $this->database->prepare(
            'SELECT id, ' . $selectName . ', email, phone
             FROM users
             WHERE id = :id
             LIMIT 1'
        );
        $statement->execute(['id' => $userId]);
        $user = $statement->fetch();

        if ($user === false) {
            return null;
        }

        if (isset($columns['name'])) {
            $nameParts = preg_split('/\s+/', trim((string) $user['name'])) ?: [];
            $firstName = $nameParts[0] ?? '';
            array_shift($nameParts);
            $lastName = implode(' ', $nameParts);
        } else {
            $firstName = (string) $user['first_name'];
            $lastName = (string) $user['last_name'];
        }

        return [
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => (string) $user['email'],
            'phone' => (string) ($user['phone'] ?? ''),
        ];
    }

    public function getExpiringMemberships(int $userId): array
{
    // Get paid, active memberships that expire within one month.
    $sql = "SELECT
                memberships.id,
                memberships.end_date,
                vehicles.license_plate
            FROM memberships
            INNER JOIN vehicles
                ON memberships.vehicle_id = vehicles.id
            WHERE vehicles.user_id = :user_id
              AND memberships.start_date <= CURDATE()
              AND memberships.end_date >= CURDATE()
              AND memberships.end_date <= DATE_ADD(CURDATE(), INTERVAL 1 MONTH)
              AND EXISTS (
                  SELECT 1
                  FROM payments
                  WHERE payments.membership_id = memberships.id
                    AND payments.status = :status
              )
            ORDER BY memberships.end_date ASC, memberships.id ASC";

    $stmt = $this->database->prepare($sql);
    $stmt->execute([
        'user_id' => $userId,
        'status' => 'paid',
    ]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

    public function getDashboardSummary(int $userId): array
    {
        $vehicleStatement = $this->database->prepare(
            'SELECT COUNT(*) AS total
             FROM vehicles
             WHERE user_id = :user_id'
        );
        $vehicleStatement->execute(['user_id' => $userId]);
        $vehicleRow = $vehicleStatement->fetch();
        $vehicleCount = (int) ($vehicleRow['total'] ?? 0);

        $membershipStatement = $this->database->prepare(
            'SELECT memberships.end_date
             FROM memberships
             INNER JOIN vehicles
                 ON memberships.vehicle_id = vehicles.id
             INNER JOIN payments
                 ON payments.membership_id = memberships.id
             WHERE vehicles.user_id = :user_id
               AND payments.status = :paid
               AND memberships.start_date <= CURDATE()
               AND memberships.end_date >= CURDATE()
             ORDER BY memberships.end_date DESC
             LIMIT 1'
        );
        $membershipStatement->execute([
            'user_id' => $userId,
            'paid' => 'paid',
        ]);
        $membership = $membershipStatement->fetch();

        $callStatement = $this->database->prepare(
            'SELECT breakdown_calls.created_at, breakdown_calls.status
             FROM breakdown_calls
             INNER JOIN memberships
                 ON breakdown_calls.membership_id = memberships.id
             INNER JOIN vehicles
                 ON memberships.vehicle_id = vehicles.id
             WHERE vehicles.user_id = :user_id
             ORDER BY breakdown_calls.created_at DESC, breakdown_calls.id DESC
             LIMIT 1'
        );
        $callStatement->execute(['user_id' => $userId]);
        $latestCall = $callStatement->fetch();

        return [
            'vehicle_count' => $vehicleCount,
            'membership_end_date' => $membership !== false ? (string) $membership['end_date'] : null,
            'latest_call_date' => $latestCall !== false ? (string) $latestCall['created_at'] : null,
            'latest_call_status' => $latestCall !== false ? (string) $latestCall['status'] : null,
        ];
    }

    public function updateProfileField(int $userId, string $field, string $value): void
    {
        $columns = $this->getUserColumns();
        $allowedFields = ['first_name', 'last_name', 'email', 'phone'];

        if (!in_array($field, $allowedFields, true)) {
            throw new \InvalidArgumentException('Ongeldig profielveld.');
        }

        if ($field === 'email') {
            $value = strtolower(trim($value));
            $checkStatement = $this->database->prepare(
                'SELECT id FROM users WHERE email = :email AND id <> :id LIMIT 1'
            );
            $checkStatement->execute(['email' => $value, 'id' => $userId]);

            if ($checkStatement->fetch() !== false) {
                throw new UserAlreadyExistsException();
            }
        }

        if (($field === 'first_name' || $field === 'last_name') && isset($columns['name'])) {
            $profile = $this->getProfile($userId);
            if ($profile === null) {
                throw new \RuntimeException('Gebruiker niet gevonden.');
            }

            $profile[$field] = $value;
            $statement = $this->database->prepare(
                'UPDATE users SET name = :name WHERE id = :id'
            );
            $statement->execute([
                'name' => trim($profile['first_name'] . ' ' . $profile['last_name']),
                'id' => $userId,
            ]);
            return;
        }

        $statement = $this->database->prepare(
            'UPDATE users SET ' . $field . ' = :value WHERE id = :id'
        );
        $statement->execute(['value' => $value, 'id' => $userId]);
    }

    private function getUserColumns(): array
    {
        $columns = [];
        foreach ($this->database->query('SHOW COLUMNS FROM users') as $column) {
            $columns[(string) $column['Field']] = true;
        }
        return $columns;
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
    public function hasActiveMembership(int $customerId): bool
{
    // Check whether the customer has a paid and current membership.
    $sql = "SELECT m.id
            FROM memberships m
            INNER JOIN vehicles v ON v.id = m.vehicle_id
            INNER JOIN payments p ON p.membership_id = m.id
            WHERE v.user_id = :customer_id
              AND m.start_date <= CURDATE()
              AND m.end_date >= CURDATE()
              AND p.status = :status
            LIMIT 1";

    $stmt = $this->database->prepare($sql);
    $stmt->execute([
        'customer_id' => $customerId,
        'status' => 'paid',
    ]);

    return $stmt->fetch() !== false;
}

public function deleteCustomer(int $customerId): string
{
    $this->database->beginTransaction();

    try {
        // Lock the user while the deletion is being processed.
        $stmt = $this->database->prepare(
            'SELECT id FROM users WHERE id = :id FOR UPDATE'
        );
        $stmt->execute(['id' => $customerId]);

        if ($stmt->fetch() === false) {
            $this->database->rollBack();
            return 'not_found';
        }

        // Check the roles again before deleting the account.
        $stmt = $this->database->prepare(
            'SELECT roles.name
             FROM user_roles
             INNER JOIN roles ON roles.id = user_roles.role_id
             WHERE user_roles.user_id = :id
             FOR UPDATE'
        );
        $stmt->execute(['id' => $customerId]);
        $roles = $stmt->fetchAll(PDO::FETCH_COLUMN);

        $isCustomer = in_array('customer', $roles, true)
            || in_array('klant', $roles, true);

        if (!$isCustomer) {
            $this->database->rollBack();
            return 'not_found';
        }

        if (
            in_array('admin', $roles, true) ||
            in_array('beheerder', $roles, true) ||
            in_array('mechanic', $roles, true) ||
            in_array('monteur', $roles, true)
        ) {
            $this->database->rollBack();
            return 'other_role';
        }

        // Lock the customer's vehicles and memberships.
        $stmt = $this->database->prepare(
            'SELECT id FROM vehicles WHERE user_id = :id FOR UPDATE'
        );
        $stmt->execute(['id' => $customerId]);
        $stmt->fetchAll();

        $stmt = $this->database->prepare(
            'SELECT memberships.id
             FROM memberships
             INNER JOIN vehicles ON vehicles.id = memberships.vehicle_id
             WHERE vehicles.user_id = :id
             FOR UPDATE'
        );
        $stmt->execute(['id' => $customerId]);
        $stmt->fetchAll();

        // Check again for a paid and current membership.
        $stmt = $this->database->prepare(
            'SELECT memberships.id
             FROM memberships
             INNER JOIN vehicles ON vehicles.id = memberships.vehicle_id
             INNER JOIN payments ON payments.membership_id = memberships.id
             WHERE vehicles.user_id = :id
               AND memberships.start_date <= CURDATE()
               AND memberships.end_date >= CURDATE()
               AND payments.status = :status
             LIMIT 1
             FOR UPDATE'
        );
        $stmt->execute([
            'id' => $customerId,
            'status' => 'paid',
        ]);

        if ($stmt->fetch() !== false) {
            $this->database->rollBack();
            return 'active_membership';
        }

        // Delete costs linked to the customer's calls.
        $stmt = $this->database->prepare(
            'DELETE company_costs FROM company_costs
             INNER JOIN breakdown_calls ON breakdown_calls.id = company_costs.breakdown_call_id
             INNER JOIN memberships ON memberships.id = breakdown_calls.membership_id
             INNER JOIN vehicles ON vehicles.id = memberships.vehicle_id
             WHERE vehicles.user_id = :id'
        );
        $stmt->execute(['id' => $customerId]);

        // Delete payments linked to calls.
        $stmt = $this->database->prepare(
            'DELETE payments FROM payments
             INNER JOIN breakdown_calls ON breakdown_calls.id = payments.breakdown_call_id
             INNER JOIN memberships ON memberships.id = breakdown_calls.membership_id
             INNER JOIN vehicles ON vehicles.id = memberships.vehicle_id
             WHERE vehicles.user_id = :id'
        );
        $stmt->execute(['id' => $customerId]);

        // Delete payments linked to memberships.
        $stmt = $this->database->prepare(
            'DELETE payments FROM payments
             INNER JOIN memberships ON memberships.id = payments.membership_id
             INNER JOIN vehicles ON vehicles.id = memberships.vehicle_id
             WHERE vehicles.user_id = :id'
        );
        $stmt->execute(['id' => $customerId]);

        // Delete calls and memberships.
        $stmt = $this->database->prepare(
            'DELETE breakdown_calls FROM breakdown_calls
             INNER JOIN memberships ON memberships.id = breakdown_calls.membership_id
             INNER JOIN vehicles ON vehicles.id = memberships.vehicle_id
             WHERE vehicles.user_id = :id'
        );
        $stmt->execute(['id' => $customerId]);

        $stmt = $this->database->prepare(
            'DELETE memberships FROM memberships
             INNER JOIN vehicles ON vehicles.id = memberships.vehicle_id
             WHERE vehicles.user_id = :id'
        );
        $stmt->execute(['id' => $customerId]);

        // Delete the vehicles, roles and customer account.
        $stmt = $this->database->prepare(
            'DELETE FROM vehicles WHERE user_id = :id'
        );
        $stmt->execute(['id' => $customerId]);

        $stmt = $this->database->prepare(
            'DELETE FROM user_roles WHERE user_id = :id'
        );
        $stmt->execute(['id' => $customerId]);

        $stmt = $this->database->prepare(
            'DELETE FROM users WHERE id = :id'
        );
        $stmt->execute(['id' => $customerId]);

        $this->database->commit();
        return 'deleted';
    } catch (\Throwable $exception) {
        $this->database->rollBack();
        throw $exception;
    }
}


public function getCustomers(string $search = ''): array
{
    $columns = $this->getUserColumns();

    if (isset($columns['first_name'], $columns['last_name'])) {
        $select = 'u.id, u.first_name, u.last_name, u.email, u.phone';
        $orderBy = 'u.first_name, u.last_name';
        $searchName = "CONCAT(u.first_name, ' ', u.last_name)";
    } else {
        $select = "u.id, u.name AS first_name, '' AS last_name, u.email, u.phone";
        $orderBy = 'u.name';
        $searchName = 'u.name';
    }

    $statement = $this->database->prepare(
        'SELECT DISTINCT ' . $select . ',
            (
                SELECT COUNT(DISTINCT m.id)
                FROM memberships m
                INNER JOIN vehicles v ON v.id = m.vehicle_id
                INNER JOIN payments p ON p.membership_id = m.id
                WHERE v.user_id = u.id
                  AND m.start_date <= CURDATE()
                  AND m.end_date >= CURDATE()
                  AND p.status = :paid
            ) AS active_memberships
         FROM users u
         INNER JOIN user_roles ur ON ur.user_id = u.id
         INNER JOIN roles r ON r.id = ur.role_id
         WHERE r.name IN (:customer, :klant)
           AND (' . $searchName . ' LIKE :search_name OR u.email LIKE :search_email)
         ORDER BY ' . $orderBy
    );

    $searchTerm = '%' . trim($search) . '%';

    $statement->execute([
        'customer' => 'customer',
        'klant' => 'klant',
        'paid' => 'paid',
        'search_name' => $searchTerm,
        'search_email' => $searchTerm,
    ]);

    return $statement->fetchAll();
}

    public function getCustomerDetails(int $customerId): ?array
    {
        $columns = $this->getUserColumns();

        if (isset($columns['first_name'], $columns['last_name'])) {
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
            'SELECT id, license_plate, brand, model, color
             FROM vehicles
             WHERE user_id = :user_id
             ORDER BY id'
        );

        $vehiclesStatement->execute(['user_id' => $customerId]);
        $customer['vehicles'] = $vehiclesStatement->fetchAll();

        $membershipsStatement = $this->database->prepare(
    'SELECT m.id, m.vehicle_id, v.license_plate, m.start_date, m.end_date,
            m.base_price_excl_vat, m.discount_percentage,
            p.status AS payment_status,
            CURDATE() AS today_date
     FROM memberships m
     INNER JOIN vehicles v ON v.id = m.vehicle_id
     LEFT JOIN payments p ON p.membership_id = m.id
     WHERE v.user_id = :user_id
     ORDER BY m.end_date DESC, m.id DESC'
);

        $membershipsStatement->execute(['user_id' => $customerId]);
        $customer['memberships'] = $membershipsStatement->fetchAll();

        return $customer;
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

    public function hasAdminRole(int $userId): bool
    {
        $roles = $this->getRoles($userId);

        return in_array('admin', $roles, true)
            || in_array('beheerder', $roles, true);
    }

    public function emailExistsForOtherUser(string $email, int $userId): bool
{
    // Check whether another user already has this email address.
    $sql = "SELECT id
            FROM users
            WHERE email = :email
            AND id != :id";

    $stmt = $this->database->prepare($sql);
    $stmt->execute([
        'email' => strtolower(trim($email)),
        'id' => $userId,
    ]);

    return $stmt->fetch() !== false;
}

    public function updateCustomer(int $customerId, array $data): void
{
    // Update the customer's personal details.
    $sql = "UPDATE users
            SET first_name = :first_name,
                last_name = :last_name,
                email = :email,
                phone = :phone
            WHERE id = :id";

    $stmt = $this->database->prepare($sql);
    $stmt->execute([
        'first_name' => $data['first_name'],
        'last_name' => $data['last_name'],
        'email' => $data['email'],
        'phone' => $data['phone'],
        'id' => $customerId,
    ]);
}
}

class UserAlreadyExistsException extends \RuntimeException {}
