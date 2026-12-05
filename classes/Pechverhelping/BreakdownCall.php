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
}
