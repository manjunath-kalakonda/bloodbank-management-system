<?php
require_once __DIR__ . '/../config/database.php';

class Donation {

    public static function create(array $data) {
        try {
            $pdo = Database::getConnection();

            $stmt = $pdo->prepare("INSERT INTO donation_record (donor_id, donation_date, quantity, remarks) VALUES (:donor_id, :donation_date, :quantity, :remarks)");
            $stmt->execute([
                ':donor_id' => $data['donor_id'],
                ':donation_date' => $data['donation_date'],
                ':quantity' => $data['quantity'],
                ':remarks' => $data['remarks']
            ]);

            return $pdo->lastInsertId();
        } catch (PDOException $e) {
            return null;
        }
    }

    public static function findByDonorId($donorId) {
        try {
            $pdo = Database::getConnection();

            $stmt = $pdo->prepare("SELECT * FROM donation_record WHERE donor_id = :donor_id");
            $stmt->execute([':donor_id' => $donorId]);

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    public static function findAll() {
        try {
            $pdo = Database::getConnection();

            $stmt = $pdo->query("SELECT * FROM donation_record");

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }
}