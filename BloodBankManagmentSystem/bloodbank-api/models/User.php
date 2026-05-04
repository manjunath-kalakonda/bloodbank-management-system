<?php
require_once __DIR__ . '/../config/database.php';

class User {

    public static function findByEmail($email) {
        try {
            $pdo = Database::getConnection();

            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email");
            $stmt->execute([':email' => $email]);

            return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (PDOException $e) {
            return null;
        }
    }

    public static function create(array $data) {
        try {
            $pdo = Database::getConnection();

            $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role) VALUES (:username, :email, :password, :role)");
            $stmt->execute([
                ':username' => $data['username'],
                ':email' => $data['email'],
                ':password' => $data['password'],
                ':role' => $data['role']
            ]);

            return $pdo->lastInsertId();
        } catch (PDOException $e) {
            return null;
        }
    }

    public static function findById($id) {
        try {
            $pdo = Database::getConnection();

            $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
            $stmt->execute([':id' => $id]);

            return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (PDOException $e) {
            return null;
        }
    }
}