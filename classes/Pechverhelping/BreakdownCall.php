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


        // Get unassigned open calls, starting with the oldest
        $sql = "SELECT
            breakdown_calls.id,
            breakdown_calls.location,
            breakdown_calls.problem_description,
            breakdown_calls.created_at,
            users.first_name,
            users.last_name,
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

        // Get active calls assigned to this mechanic.
        $sql = "SELECT id, location, problem_description, created_at, status
            FROM breakdown_calls
            WHERE mechanic_id = :mechanic_id
            AND status IN ('accepted', 'on_the_way', 'on_site')
            ORDER BY created_at ASC, id ASC";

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

    public function getHistory($mechanicId)
    {
        // Connect to the database.
        $db = new Database();
        $conn = $db->connect();

        // Get closed calls assigned to this mechanic.
        $sql = "SELECT
                breakdown_calls.id,
                breakdown_calls.location,
                breakdown_calls.problem_description,
                breakdown_calls.closed_at,
                breakdown_calls.resolution_notes,
                users.first_name,
                users.last_name,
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

    // Get the five most recently closed calls and their customers.
    $sql = "SELECT
                breakdown_calls.id,
                breakdown_calls.location,
                breakdown_calls.problem_description,
                breakdown_calls.closed_at,
                users.first_name,
                users.last_name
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
