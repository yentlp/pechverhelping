<?php
namespace Pechverhelping;
use Pechverhelping\Database\Database;
use PDO;

class Mechanic
{
    public function getById($mechanicId)
    {
        // Connect to the database
        $db = new Database();
        $conn = $db->connect();

        // Get the name of the selected user
        $sql = "SELECT first_name, last_name
                FROM users
                WHERE id = :id";

        $stmt = $conn->prepare($sql);
        $stmt->bindValue(':id', $mechanicId);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}