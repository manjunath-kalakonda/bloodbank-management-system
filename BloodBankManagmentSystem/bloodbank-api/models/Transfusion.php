<?php
require_once __DIR__ . '/../config/database.php';

class Transfusion {

    public static function create(array $data) {
        try {
            $pdo = Database::getConnection();

            $stmt = $pdo->prepare("INSERT INTO transfusion_record (patient_id, blood_unit_id, transfusion_date, quantity_used, remarks) VALUES (:patient_id, :blood_unit_id, :transfusion_date, :quantity_used, :remarks)");
            $stmt->execute([
                ':patient_id' => $data['patient_id'],
                ':blood_unit_id' => $data['blood_unit_id'],
                ':transfusion_date' => $data['transfusion_date'],
                ':quantity_used' => $data['quantity_used'],
                ':remarks' => $data['remarks']
            ]);

            return $pdo->lastInsertId();
        } catch (PDOException $e) {
            return null;
        }
    }

    public static function findByPatientId($patientId) {
        try {
            $pdo = Database::getConnection();

            $stmt = $pdo->prepare("SELECT * FROM transfusion_record WHERE patient_id = :patient_id");
            $stmt->execute([':patient_id' => $patientId]);

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    public static function findAll() {
        try {
            $pdo = Database::getConnection();

            $stmt = $pdo->query("SELECT * FROM transfusion_record");

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }
}