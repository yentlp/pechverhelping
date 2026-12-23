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

        $columns = $conn->query('SHOW COLUMNS FROM users')->fetchAll(PDO::FETCH_COLUMN);
        if (in_array('first_name', $columns, true) && in_array('last_name', $columns, true)) {
            $sql = 'SELECT first_name, last_name FROM users WHERE id = :id';
        } else {
            $sql = 'SELECT name AS first_name, "" AS last_name FROM users WHERE id = :id';
        }

        $stmt = $conn->prepare($sql);
        $stmt->bindValue(':id', $mechanicId);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}