<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../middleware/auth.php';

class PatientController {

    public static function getAllPatients() {
        requireRole('admin');

        try {
            $pdo = Database::getConnection();

            $stmt = $pdo->query("SELECT patient.*, users.username, users.email FROM patient JOIN users ON patient.user_id = users.user_id");
            $patients = $stmt->fetchAll(PDO::FETCH_ASSOC);

            Response::success($patients);
        } catch (PDOException $e) {
            if ($e->getCode() === '45000') {
                Response::error($e->getMessage(), 400);
            } else {
                Response::error('An error occurred while fetching patients.');
            }
        }
    }

    public static function getPatientById($id) {
        requireAuth();

        try {
            $pdo = Database::getConnection();

            $stmt = $pdo->prepare("SELECT patient.*, users.username, users.email FROM patient JOIN users ON patient.user_id = users.user_id WHERE patient.patient_id = :id");
            $stmt->execute([':id' => $id]);

            $patient = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$patient) {
                Response::notFound('Patient not found.');
                return;
            }

            Response::success($patient);
        } catch (PDOException $e) {
            if ($e->getCode() === '45000') {
                Response::error($e->getMessage(), 400);
            } else {
                Response::error('An error occurred while fetching the patient.');
            }
        }
    }

    public static function getPatientHistory($id) {
        requireAuth();

        try {
            $pdo = Database::getConnection();

            $stmt = $pdo->prepare("SELECT transfusion_record.*, blood_unit.blood_group, blood_unit.component FROM transfusion_record JOIN blood_unit ON transfusion_record.blood_unit_id = blood_unit.blood_unit_id WHERE transfusion_record.patient_id = :id");
            $stmt->execute([':id' => $id]);

            $history = $stmt->fetchAll(PDO::FETCH_ASSOC);

            Response::success($history);
        } catch (PDOException $e) {
            if ($e->getCode() === '45000') {
                Response::error($e->getMessage(), 400);
            } else {
                Response::error('An error occurred while fetching the patient history.');
            }
        }
    }
}