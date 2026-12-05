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
        $sql = "SELECT id, location, problem_description, created_at
                FROM breakdown_calls
                WHERE status = :status
                AND mechanic_id IS NULL
                ORDER BY created_at ASC, id ASC";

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
