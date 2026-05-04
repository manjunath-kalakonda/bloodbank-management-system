<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../config/jwt.php';

class AuthController {

    public static function register() {
        $data = json_decode(file_get_contents('php://input'), true);

        if (!isset($data['username'], $data['email'], $data['password'], $data['role'])) {
            Response::validationError('All fields are required.');
            return;
        }

        $username = $data['username'];
        $email = $data['email'];
        $password = $data['password'];
        $role = $data['role'];

        if (!in_array($role, ['admin', 'donor', 'patient'])) {
            Response::validationError('Invalid role.');
            return;
        }

        if (isset($data['blood_group']) && !in_array($data['blood_group'], ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'])) {
            Response::validationError('Invalid blood group.');
            return;
        }

        try {
            $pdo = Database::getConnection();
            $pdo->beginTransaction();

            $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

            $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, role) VALUES (:username, :email, :password, :role)");
            $stmt->execute([
                ':username' => $username,
                ':email' => $email,
                ':password' => $hashedPassword,
                ':role' => $role
            ]);

            $userId = $pdo->lastInsertId();

            if ($role === 'donor' || $role === 'patient') {
                if (!isset($data['blood_group'], $data['date_of_birth'])) {
                    Response::validationError('Blood group and date of birth are required for registration.');
                    $pdo->rollBack();
                    return;
                }

                $bloodGroup = $data['blood_group'];
                $dateOfBirth = $data['date_of_birth'];

                // Insert into donor table
                $stmtDonor = $pdo->prepare("INSERT INTO donor (user_id, blood_group, date_of_birth) VALUES (:user_id, :blood_group, :date_of_birth)");
                $stmtDonor->execute([
                    ':user_id' => $userId,
                    ':blood_group' => $bloodGroup,
                    ':date_of_birth' => $dateOfBirth
                ]);

                // Also insert into patient table automatically to support unified generic user
                $stmtPatient = $pdo->prepare("INSERT INTO patient (user_id, blood_group, date_of_birth) VALUES (:user_id, :blood_group, :date_of_birth)");
                $stmtPatient->execute([
                    ':user_id' => $userId,
                    ':blood_group' => $bloodGroup,
                    ':date_of_birth' => $dateOfBirth
                ]);
            }

            $pdo->commit();

            $donorId = null;
            $patientId = null;
            if ($role === 'donor' || $role === 'patient') {
                // Fetch the auto-incremented IDs we just inserted by querying user_id
                $stmtD = $pdo->prepare("SELECT donor_id FROM donor WHERE user_id = :uid");
                $stmtD->execute([':uid' => $userId]);
                if ($d = $stmtD->fetch(PDO::FETCH_ASSOC)) $donorId = $d['donor_id'];

                $stmtP = $pdo->prepare("SELECT patient_id FROM patient WHERE user_id = :uid");
                $stmtP->execute([':uid' => $userId]);
                if ($p = $stmtP->fetch(PDO::FETCH_ASSOC)) $patientId = $p['patient_id'];
            }

            $token = JWT::encode(['user_id' => $userId, 'role' => $role, 'email' => $email]);
            Response::success(['token' => $token, 'user' => ['id' => $userId, 'username' => $username, 'email' => $email, 'role' => $role, 'donor_id' => $donorId, 'patient_id' => $patientId]]);
        } catch (PDOException $e) {
            $pdo->rollBack();
            if ($e->getCode() === '45000') {
                Response::error($e->getMessage(), 400);
            } else {
                Response::error('An error occurred while registering the user.');
            }
        }
    }

    public static function login() {
        $data = json_decode(file_get_contents('php://input'), true);

        if (!isset($data['email'], $data['password'])) {
            Response::validationError('Email and password are required.');
            return;
        }

        $email = $data['email'];
        $password = $data['password'];

        try {
            $pdo = Database::getConnection();

            $stmt = $pdo->prepare("SELECT user_id, username, email, password_hash, role FROM users WHERE email = :email");
            $stmt->execute([':email' => $email]);

            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user || !password_verify($password, $user['password_hash'])) {
                Response::unauthorized('Enter correct username and password.');
                return;
            }

            $donorId = null;
            $patientId = null;
            // Fetch mapped roles
            $stmtD = $pdo->prepare("SELECT donor_id FROM donor WHERE user_id = :uid");
            $stmtD->execute([':uid' => $user['user_id']]);
            if ($d = $stmtD->fetch(PDO::FETCH_ASSOC)) $donorId = $d['donor_id'];

            $stmtP = $pdo->prepare("SELECT patient_id FROM patient WHERE user_id = :uid");
            $stmtP->execute([':uid' => $user['user_id']]);
            if ($p = $stmtP->fetch(PDO::FETCH_ASSOC)) $patientId = $p['patient_id'];

            $token = JWT::encode(['user_id' => $user['user_id'], 'role' => $user['role'], 'email' => $user['email']]);
            Response::success(['token' => $token, 'user' => ['id' => $user['user_id'], 'username' => $user['username'], 'email' => $user['email'], 'role' => $user['role'], 'donor_id' => $donorId, 'patient_id' => $patientId]]);
        } catch (PDOException $e) {
            if ($e->getCode() === '45000') {
                Response::error($e->getMessage(), 400);
            } else {
                Response::error('An error occurred while logging in.');
            }
        }
    }
}