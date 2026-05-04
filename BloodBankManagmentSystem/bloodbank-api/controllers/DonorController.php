<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../middleware/auth.php';

class DonorController {

    public static function getAllDonors() {
        requireRole('admin');

        try {
            $pdo = Database::getConnection();

            $stmt = $pdo->query("SELECT donor.*, users.username, users.email FROM donor JOIN users ON donor.user_id = users.user_id WHERE donor.last_donation_date IS NOT NULL");
            $donors = $stmt->fetchAll(PDO::FETCH_ASSOC);

            Response::success($donors);
        } catch (PDOException $e) {
            if ($e->getCode() === '45000') {
                Response::error($e->getMessage(), 400);
            } else {
                Response::error('An error occurred while fetching donors.');
            }
        }
    }

    public static function getDonorById($id) {
        requireAuth();

        try {
            $pdo = Database::getConnection();

            $stmt = $pdo->prepare("SELECT donor.*, users.username, users.email FROM donor JOIN users ON donor.user_id = users.user_id WHERE donor.donor_id = :id");
            $stmt->execute([':id' => $id]);

            $donor = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$donor) {
                Response::notFound('Donor not found.');
                return;
            }

            Response::success($donor);
        } catch (PDOException $e) {
            if ($e->getCode() === '45000') {
                Response::error($e->getMessage(), 400);
            } else {
                Response::error('An error occurred while fetching the donor.');
            }
        }
    }

    public static function updateDonor($id) {
        requireAuth();

        $data = json_decode(file_get_contents('php://input'), true);

        if (!isset($data['blood_group'], $data['date_of_birth'])) {
            Response::validationError('Blood group and date of birth are required.');
            return;
        }

        if (!in_array($data['blood_group'], ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'])) {
            Response::validationError('Invalid blood group.');
            return;
        }

        try {
            $pdo = Database::getConnection();

            $stmt = $pdo->prepare("UPDATE donor SET blood_group = :blood_group, date_of_birth = :date_of_birth WHERE donor_id = :id");
            $stmt->execute([
                ':blood_group' => $data['blood_group'],
                ':date_of_birth' => $data['date_of_birth'],
                ':id' => $id
            ]);

            Response::success(['message' => 'Donor updated successfully.']);
        } catch (PDOException $e) {
            if ($e->getCode() === '45000') {
                Response::error($e->getMessage(), 400);
            } else {
                Response::error('An error occurred while updating the donor.');
            }
        }
    }

    public static function getDonationsByDonor($id) {
        requireAuth();

        try {
            $pdo = Database::getConnection();

            $stmt = $pdo->prepare("SELECT * FROM donation_record WHERE donor_id = :id");
            $stmt->execute([':id' => $id]);

            $donations = $stmt->fetchAll(PDO::FETCH_ASSOC);

            Response::success($donations);
        } catch (PDOException $e) {
            if ($e->getCode() === '45000') {
                Response::error($e->getMessage(), 400);
            } else {
                Response::error('An error occurred while fetching donations.');
            }
        }
    }
}