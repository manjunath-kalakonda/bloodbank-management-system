<?php
require_once __DIR__ . '/../config/database.php';

class BloodUnit {

    public static function create(array $data) {
        try {
            $pdo = Database::getConnection();

            $stmt = $pdo->prepare("INSERT INTO blood_unit (donation_id, quantity, blood_group, component, status, collection_date, expiry_date) VALUES (:donation_id, :quantity, :blood_group, :component, :status, :collection_date, :expiry_date)");
            $stmt->execute([
                ':donation_id' => $data['donation_id'],
                ':quantity' => $data['quantity'],
                ':blood_group' => $data['blood_group'],
                ':component' => $data['component'],
                ':status' => $data['status'],
                ':collection_date' => $data['collection_date'],
                ':expiry_date' => $data['expiry_date']
            ]);

            return $pdo->lastInsertId();
        } catch (PDOException $e) {
            return null;
        }
    }

    public static function findAll($filters = []) {
        try {
            $pdo = Database::getConnection();

            $query = "SELECT * FROM blood_unit WHERE 1=1";
            $params = [];

            if (!empty($filters['blood_group'])) {
                $query .= " AND blood_unit.blood_group = :blood_group";
                $params[':blood_group'] = $filters['blood_group'];
            }

            if (!empty($filters['component'])) {
                $query .= " AND blood_unit.component = :component";
                $params[':component'] = $filters['component'];
            }

            if (!empty($filters['status'])) {
                $query .= " AND blood_unit.status = :status";
                $params[':status'] = $filters['status'];
            }

            $stmt = $pdo->prepare($query);
            $stmt->execute($params);

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    public static function findCompatible($bloodGroups) {
        try {
            $pdo = Database::getConnection();

            $placeholders = implode(',', array_fill(0, count($bloodGroups), '?'));
            $query = "SELECT * FROM blood_unit WHERE blood_group IN ($placeholders) AND status = 'available' AND expiry_date > NOW() ORDER BY expiry_date ASC";

            $stmt = $pdo->prepare($query);
            $stmt->execute($bloodGroups);

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }
}