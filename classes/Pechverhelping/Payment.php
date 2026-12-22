<?php

namespace Pechverhelping;

use Pechverhelping\Database\Database;
use PDO;

class Payment
{
    public function getTotalMembershipPayments()
    {
        // Connect to the database.
        $db = new Database();
        $conn = $db->connect();

        // Add up paid membership payments.
        $sql = "SELECT SUM(amount_incl_vat) AS total
                FROM payments
                WHERE membership_id IS NOT NULL
                AND status = :status";

        $stmt = $conn->prepare($sql);
        $stmt->bindValue(':status', 'paid');
        $stmt->execute();

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        // Return zero when there are no paid membership payments.
        if (empty($result['total'])) {
            return 0;
        }

        return $result['total'];
    }

    public function getTotalCallPayments()
{
    // Connect to the database.
    $db = new Database();
    $conn = $db->connect();

    // Add up paid breakdown call payments.
    $sql = "SELECT SUM(amount_incl_vat) AS total
            FROM payments
            WHERE breakdown_call_id IS NOT NULL
            AND status = :status";

    $stmt = $conn->prepare($sql);
    $stmt->bindValue(':status', 'paid');
    $stmt->execute();

    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    // Return zero when there are no paid call payments.
    if (empty($result['total'])) {
        return 0;
    }

    return $result['total'];
}
}