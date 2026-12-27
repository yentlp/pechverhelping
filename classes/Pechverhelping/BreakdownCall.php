<?php

namespace Pechverhelping;

use Pechverhelping\Database\Database;
use PDO;

class BreakdownCall
{
    public function getOpenCalls()
    {
        // Connect to the database
        $db = new Database();
        $conn = $db->connect();

        $columns = $conn->query('SHOW COLUMNS FROM users')->fetchAll(PDO::FETCH_COLUMN);
        $customerName = in_array('first_name', $columns, true)
            && in_array('last_name', $columns, true)
            ? 'users.first_name, users.last_name'
            : 'users.name AS first_name, "" AS last_name';

        // Get unassigned open calls, starting with the oldest
        $sql = "SELECT
            breakdown_calls.id,
            breakdown_calls.location,
            breakdown_calls.problem_description,
            breakdown_calls.created_at,
            " . $customerName . ",
            vehicles.license_plate,
            vehicles.brand,
            vehicles.model,
            vehicles.color
        FROM breakdown_calls
        INNER JOIN memberships
            ON breakdown_calls.membership_id = memberships.id
        INNER JOIN vehicles
            ON memberships.vehicle_id = vehicles.id
        INNER JOIN users
            ON vehicles.user_id = users.id
        WHERE breakdown_calls.status = :status
        AND breakdown_calls.mechanic_id IS NULL
        ORDER BY breakdown_calls.created_at ASC, breakdown_calls.id ASC";

        $stmt = $conn->prepare($sql);
        $stmt->bindValue(':status', 'open');
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getActiveCalls($mechanicId)
    {
        // Connect to the database.
        $db = new Database();
        $conn = $db->connect();

        $columns = $conn->query('SHOW COLUMNS FROM users')->fetchAll(PDO::FETCH_COLUMN);
        $customerName = in_array('first_name', $columns, true)
            && in_array('last_name', $columns, true)
            ? 'users.first_name, users.last_name'
            : 'users.name AS first_name, "" AS last_name';

        $sql = "SELECT
                breakdown_calls.id,
                breakdown_calls.location,
                breakdown_calls.problem_description,
                breakdown_calls.created_at,
                breakdown_calls.status,
                " . $customerName . ",
                vehicles.license_plate,
                vehicles.brand,
                vehicles.model,
                vehicles.color
            FROM breakdown_calls
            INNER JOIN memberships
                ON breakdown_calls.membership_id = memberships.id
            INNER JOIN vehicles
                ON memberships.vehicle_id = vehicles.id
            INNER JOIN users
                ON vehicles.user_id = users.id
            WHERE breakdown_calls.mechanic_id = :mechanic_id
            AND breakdown_calls.status IN ('accepted', 'on_the_way', 'on_site')
            ORDER BY breakdown_calls.created_at ASC, breakdown_calls.id ASC";

        $stmt = $conn->prepare($sql);
        $stmt->bindValue(':mechanic_id', $mechanicId);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    public function acceptCall($callId, $mechanicId)
    {
        // Connect to the database.
        $db = new Database();
        $conn = $db->connect();

        // Look for a call that is already active for this mechanic.
        $sql = "SELECT id
            FROM breakdown_calls
            WHERE mechanic_id = :mechanic_id
            AND status IN ('accepted', 'on_the_way', 'on_site')";

        $stmt = $conn->prepare($sql);
        $stmt->bindValue(':mechanic_id', $mechanicId);
        $stmt->execute();

        $activeCall = $stmt->fetch(PDO::FETCH_ASSOC);

        // Stop if the mechanic already has an active call.
        if ($activeCall) {
            return false;
        }

        // Assign the selected call only if it is still open and unassigned.
        $sql = "UPDATE breakdown_calls
            SET mechanic_id = :mechanic_id,
                status = 'accepted'
            WHERE id = :call_id
            AND status = 'open'
            AND mechanic_id IS NULL";

        // Fill in the mechanic ID and call ID, then execute the update.
        $stmt = $conn->prepare($sql);
        $stmt->bindValue(':mechanic_id', $mechanicId);
        $stmt->bindValue(':call_id', $callId);
        $stmt->execute();

        // If one row was updated, the call was accepted.
        if ($stmt->rowCount() > 0) {
            return true;
        }

        // No row was updated, so the call was not accepted.
        return false;
    }

    public function updateCallStatus($callId, $mechanicId, $status)
    {
        $allowedStatuses = ['on_the_way', 'on_site', 'closed'];
        if (!in_array($status, $allowedStatuses, true)) {
            return false;
        }

        $db = new Database();
        $conn = $db->connect();

        if ($status === 'closed') {
            $sql = "UPDATE breakdown_calls
                SET status = 'closed',
                    closed_at = NOW()
                WHERE id = :call_id
                AND mechanic_id = :mechanic_id
                AND status IN ('accepted', 'on_the_way', 'on_site')";
        } else {
            $sql = "UPDATE breakdown_calls
                SET status = :status
                WHERE id = :call_id
                AND mechanic_id = :mechanic_id
                AND status IN ('accepted', 'on_the_way', 'on_site')";
        }

        $stmt = $conn->prepare($sql);
        $stmt->bindValue(':call_id', $callId, PDO::PARAM_INT);
        $stmt->bindValue(':mechanic_id', $mechanicId, PDO::PARAM_INT);
        if ($status !== 'closed') {
            $stmt->bindValue(':status', $status, PDO::PARAM_STR);
        }
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    public function getHistory($mechanicId)
    {
        // Connect to the database.
        $db = new Database();
        $conn = $db->connect();

        $columns = $conn->query('SHOW COLUMNS FROM users')->fetchAll(PDO::FETCH_COLUMN);
        $customerName = in_array('first_name', $columns, true)
            && in_array('last_name', $columns, true)
            ? 'users.first_name, users.last_name'
            : 'users.name AS first_name, "" AS last_name';

        // Get closed calls assigned to this mechanic.
        $sql = "SELECT
                breakdown_calls.id,
                breakdown_calls.location,
                breakdown_calls.problem_description,
                breakdown_calls.closed_at,
                breakdown_calls.resolution_notes,
                " . $customerName . ",
                vehicles.license_plate,
                vehicles.brand,
                vehicles.model
            FROM breakdown_calls
            INNER JOIN memberships
                ON breakdown_calls.membership_id = memberships.id
            INNER JOIN vehicles
                ON memberships.vehicle_id = vehicles.id
            INNER JOIN users
                ON vehicles.user_id = users.id
            WHERE breakdown_calls.mechanic_id = :mechanic_id
            AND breakdown_calls.status = :status
            ORDER BY breakdown_calls.closed_at DESC, breakdown_calls.id DESC";

        $stmt = $conn->prepare($sql);
        $stmt->bindValue(':mechanic_id', $mechanicId);
        $stmt->bindValue(':status', 'closed');
        $stmt->execute();

        // Return all closed calls for this mechanic.
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getCustomerCalls($customerId)
    {
        $db = new Database();
        $conn = $db->connect();

        $sql = "SELECT
                breakdown_calls.id,
                breakdown_calls.location,
                breakdown_calls.problem_description,
                breakdown_calls.created_at,
                breakdown_calls.status,
                breakdown_calls.closed_at,
                vehicles.license_plate,
                vehicles.brand,
                vehicles.model,
                vehicles.color
            FROM breakdown_calls
            INNER JOIN memberships
                ON breakdown_calls.membership_id = memberships.id
            INNER JOIN vehicles
                ON memberships.vehicle_id = vehicles.id
            WHERE vehicles.user_id = :customer_id
            AND breakdown_calls.status <> 'closed'
            ORDER BY breakdown_calls.created_at DESC, breakdown_calls.id DESC";

        $stmt = $conn->prepare($sql);
        $stmt->bindValue(':customer_id', $customerId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getCustomerHistory($customerId)
    {
        $db = new Database();
        $conn = $db->connect();

        $sql = "SELECT
                breakdown_calls.id,
                breakdown_calls.location,
                breakdown_calls.problem_description,
                breakdown_calls.created_at,
                breakdown_calls.status,
                breakdown_calls.closed_at,
                breakdown_calls.resolution_notes,
                vehicles.license_plate,
                vehicles.brand,
                vehicles.model,
                vehicles.color
            FROM breakdown_calls
            INNER JOIN memberships
                ON breakdown_calls.membership_id = memberships.id
            INNER JOIN vehicles
                ON memberships.vehicle_id = vehicles.id
            WHERE vehicles.user_id = :customer_id
            AND breakdown_calls.status = 'closed'
            ORDER BY breakdown_calls.closed_at DESC, breakdown_calls.id DESC";

        $stmt = $conn->prepare($sql);
        $stmt->bindValue(':customer_id', $customerId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countCustomerHistoryLastYear($customerId)
    {
        $db = new Database();
        $conn = $db->connect();

        $sql = "SELECT COUNT(*) AS total
            FROM breakdown_calls
            INNER JOIN memberships
                ON breakdown_calls.membership_id = memberships.id
            INNER JOIN vehicles
                ON memberships.vehicle_id = vehicles.id
            WHERE vehicles.user_id = :customer_id
            AND breakdown_calls.status = 'closed'
            AND breakdown_calls.closed_at >= DATE_SUB(CURDATE(), INTERVAL 1 YEAR)";

        $stmt = $conn->prepare($sql);
        $stmt->bindValue(':customer_id', $customerId, PDO::PARAM_INT);
        $stmt->execute();

        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int) ($result['total'] ?? 0);
    }

    public function getCustomerCall($callId, $customerId)
    {
        $db = new Database();
        $conn = $db->connect();

        $sql = "SELECT
                breakdown_calls.id,
                breakdown_calls.location,
                breakdown_calls.problem_description,
                breakdown_calls.created_at,
                breakdown_calls.status,
                breakdown_calls.closed_at,
                breakdown_calls.resolution_notes,
                breakdown_calls.mechanic_id,
                vehicles.license_plate,
                vehicles.brand,
                vehicles.model,
                vehicles.color
            FROM breakdown_calls
            INNER JOIN memberships
                ON breakdown_calls.membership_id = memberships.id
            INNER JOIN vehicles
                ON memberships.vehicle_id = vehicles.id
            WHERE breakdown_calls.id = :call_id
            AND vehicles.user_id = :customer_id
            LIMIT 1";

        $stmt = $conn->prepare($sql);
        $stmt->bindValue(':call_id', $callId, PDO::PARAM_INT);
        $stmt->bindValue(':customer_id', $customerId, PDO::PARAM_INT);
        $stmt->execute();

        $call = $stmt->fetch(PDO::FETCH_ASSOC);
        return $call !== false ? $call : null;
    }

    public function countCalls()
{
    // Connect to the database.
    $db = new Database();
    $conn = $db->connect();

    // Count all breakdown calls.
    $sql = "SELECT COUNT(*) AS total FROM breakdown_calls";

    $stmt = $conn->prepare($sql);
    $stmt->execute();

    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    return $result['total'];
}

public function countClosedCalls()
{
    // Connect to the database.
    $db = new Database();
    $conn = $db->connect();

    // Count calls with the status closed.
    $sql = "SELECT COUNT(*) AS total
            FROM breakdown_calls
            WHERE status = :status";

    $stmt = $conn->prepare($sql);
    $stmt->bindValue(':status', 'closed');
    $stmt->execute();

    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    return $result['total'];
}
public function getRecentClosedCalls()
{
    // Connect to the database.
    $db = new Database();
    $conn = $db->connect();

    $columns = $conn->query('SHOW COLUMNS FROM users')->fetchAll(PDO::FETCH_COLUMN);
    $customerName = in_array('first_name', $columns, true)
        && in_array('last_name', $columns, true)
        ? 'users.first_name, users.last_name'
        : 'users.name AS first_name, "" AS last_name';

    // Get the five most recently closed calls and their customers.
    $sql = "SELECT
                breakdown_calls.id,
                breakdown_calls.location,
                breakdown_calls.problem_description,
                breakdown_calls.closed_at,
                " . $customerName . "
            FROM breakdown_calls
            INNER JOIN memberships
                ON breakdown_calls.membership_id = memberships.id
            INNER JOIN vehicles
                ON memberships.vehicle_id = vehicles.id
            INNER JOIN users
                ON vehicles.user_id = users.id
            WHERE breakdown_calls.status = :status
            ORDER BY breakdown_calls.closed_at DESC, breakdown_calls.id DESC
            LIMIT 5";

    $stmt = $conn->prepare($sql);
    $stmt->bindValue(':status', 'closed');
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
}
