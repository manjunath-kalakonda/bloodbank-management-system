<?php
require_once __DIR__ . '/../config/database.php';

class Donor {

    public static function findByUserId($userId) {
        try {
            $pdo = Database::getConnection();

            $stmt = $pdo->prepare("SELECT * FROM donor WHERE user_id = :user_id");
            $stmt->execute([':user_id' => $userId]);

            return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (PDOException $e) {
            return null;
        }
    }

    public static function create(array $data) {
        try {
            $pdo = Database::getConnection();

            $stmt = $pdo->prepare("INSERT INTO donor (user_id, blood_group, date_of_birth) VALUES (:user_id, :blood_group, :date_of_birth)");
            $stmt->execute([
                ':user_id' => $data['user_id'],
                ':blood_group' => $data['blood_group'],
                ':date_of_birth' => $data['date_of_birth']
            ]);

            return $pdo->lastInsertId();
        } catch (PDOException $e) {
            return null;
        }
    }

    public static function findAll() {
        try {
            $pdo = Database::getConnection();

            $stmt = $pdo->query("SELECT * FROM donor");

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    public static function update($id, array $data) {
        try {
            $pdo = Database::getConnection();

            $stmt = $pdo->prepare("UPDATE donor SET blood_group = :blood_group, date_of_birth = :date_of_birth WHERE id = :id");
            $stmt->execute([
                ':blood_group' => $data['blood_group'],
                ':date_of_birth' => $data['date_of_birth'],
                ':id' => $id
            ]);

            return true;
        } catch (PDOException $e) {
            return false;
        }
    }
}