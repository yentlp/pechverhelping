<?php

namespace Pechverhelping;

use Pechverhelping\Database\Database;
use PDO;

class BreakdownCall{
    public function getOpenCalls(){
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
}

