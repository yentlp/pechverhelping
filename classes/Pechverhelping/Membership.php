<?php

namespace Pechverhelping;

use PDO;

class Membership
{
    private PDO $database;

    public function __construct(PDO $database)
    {
        $this->database = $database;
    }

    public function vehicleBelongsToCustomer($vehicleId, $customerId): bool
    {
        // Check whether the vehicle belongs to the customer.
        $sql = "SELECT id
                FROM vehicles
                WHERE id = :vehicle_id
                AND user_id = :customer_id";

        $statement = $this->database->prepare($sql);
        $statement->bindValue(':vehicle_id', $vehicleId, PDO::PARAM_INT);
        $statement->bindValue(':customer_id', $customerId, PDO::PARAM_INT);
        $statement->execute();

        $vehicle = $statement->fetch(PDO::FETCH_ASSOC);

        if ($vehicle) {
            return true;
        }

        return false;
    }

    public function hasDiscount($vehicleId, $customerId): bool
    {
        // Look for another vehicle with a paid, active membership.
        $sql = "SELECT memberships.id
            FROM memberships
            INNER JOIN vehicles
                ON memberships.vehicle_id = vehicles.id
            INNER JOIN payments
                ON payments.membership_id = memberships.id
            WHERE vehicles.user_id = :customer_id
            AND vehicles.id != :vehicle_id
            AND payments.status = :status
            AND memberships.start_date <= CURDATE()
            AND memberships.end_date > CURDATE()
            LIMIT 1";

        $statement = $this->database->prepare($sql);
        $statement->bindValue(':customer_id', $customerId, PDO::PARAM_INT);
        $statement->bindValue(':vehicle_id', $vehicleId, PDO::PARAM_INT);
        $statement->bindValue(':status', 'paid');
        $statement->execute();

        $membership = $statement->fetch(PDO::FETCH_ASSOC);

        if ($membership) {
            return true;
        }

        return false;
    }

    public function calculatePrice($vehicleId, $customerId): float
    {
        // Set the standard membership price.
        $price = 200.00;

        // Apply a 15% discount when the customer is eligible.
        if ($this->hasDiscount($vehicleId, $customerId)) {
            $price = $price * 0.85;
        }

        return $price;
    }

    public function hasActiveMembership($vehicleId): bool
    {
        // Look for a paid, active membership for this vehicle.
        $sql = "SELECT memberships.id
            FROM memberships
            INNER JOIN payments
                ON payments.membership_id = memberships.id
            WHERE memberships.vehicle_id = :vehicle_id
            AND payments.status = :status
            AND memberships.start_date <= CURDATE()
            AND memberships.end_date > CURDATE()
            LIMIT 1";

        $statement = $this->database->prepare($sql);
        $statement->bindValue(':vehicle_id', $vehicleId, PDO::PARAM_INT);
        $statement->bindValue(':status', 'paid');
        $statement->execute();

        $membership = $statement->fetch(PDO::FETCH_ASSOC);

        if ($membership) {
            return true;
        }

        return false;
    }

    public function payMembership($vehicleId, $customerId, $confirmedPriceInCents): bool
    {
        // Save the membership and payment together.
        $this->database->beginTransaction();

        try {
            // Lock the customer while checking and saving the membership.
            $sql = "SELECT id
                FROM users
                WHERE id = :customer_id
                FOR UPDATE";

            $statement = $this->database->prepare($sql);
            $statement->bindValue(':customer_id', $customerId, PDO::PARAM_INT);
            $statement->execute();

            if (!$statement->fetch(PDO::FETCH_ASSOC)) {
                $this->database->rollBack();
                return false;
            }

            // Check the vehicle and its current membership.
            if (!$this->vehicleBelongsToCustomer($vehicleId, $customerId)) {
                $this->database->rollBack();
                return false;
            }

            if ($this->hasActiveMembership($vehicleId)) {
                $this->database->rollBack();
                return false;
            }

            // Calculate the discount and price again on the server.
            $discount = 0.00;
            $amount = 200.00;

            if ($this->hasDiscount($vehicleId, $customerId)) {
                $discount = 15.00;
                $amount = 170.00;
            }

            // Stop if the current price differs from the confirmed price.
            $currentPriceInCents = (int) round($amount * 100);

            if ($currentPriceInCents !== $confirmedPriceInCents) {
                $this->database->rollBack();
                return false;
            }

            // Create the membership for one year.
            $sql = "INSERT INTO memberships (
                    vehicle_id,
                    start_date,
                    end_date,
                    base_price_excl_vat,
                    discount_percentage
                )
                VALUES (
                    :vehicle_id,
                    CURDATE(),
                    DATE_ADD(CURDATE(), INTERVAL 1 YEAR),
                    200.00,
                    :discount
                )";

            $statement = $this->database->prepare($sql);
            $statement->bindValue(':vehicle_id', $vehicleId, PDO::PARAM_INT);
            $statement->bindValue(':discount', $discount);
            $statement->execute();

            $membershipId = (int) $this->database->lastInsertId();

            // Register the simulated payment as paid.
            $sql = "INSERT INTO payments (
                    membership_id,
                    amount_excl_vat,
                    status,
                    paid_at
                )
                VALUES (
                    :membership_id,
                    :amount,
                    'paid',
                    NOW()
                )";

            $statement = $this->database->prepare($sql);
            $statement->bindValue(':membership_id', $membershipId, PDO::PARAM_INT);
            $statement->bindValue(':amount', $amount);
            $statement->execute();

            $this->database->commit();
            return true;
        } catch (\Throwable $exception) {
            $this->database->rollBack();
            throw $exception;
        }
    }

    public function getCustomerVehicle($vehicleId, $customerId): ?array
    {
        // Get the vehicle only if it belongs to the customer.
        $sql = "SELECT license_plate, brand, model
            FROM vehicles
            WHERE id = :vehicle_id
            AND user_id = :customer_id";

        $statement = $this->database->prepare($sql);
        $statement->bindValue(':vehicle_id', $vehicleId, PDO::PARAM_INT);
        $statement->bindValue(':customer_id', $customerId, PDO::PARAM_INT);
        $statement->execute();

        $vehicle = $statement->fetch(PDO::FETCH_ASSOC);

        if ($vehicle === false) {
            return null;
        }

        return $vehicle;
    }
}
