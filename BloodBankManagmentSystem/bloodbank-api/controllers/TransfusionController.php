<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../utils/BloodCompatibility.php';

class TransfusionController {

    public static function getAllTransfusions() {
        requireRole('admin');

        try {
            $pdo = Database::getConnection();

            $stmt = $pdo->query("SELECT * FROM transfusion_record");
            $transfusions = $stmt->fetchAll(PDO::FETCH_ASSOC);

            Response::success($transfusions);
        } catch (PDOException $e) {
            if ($e->getCode() === '45000') {
                Response::error($e->getMessage(), 400);
            } else {
                Response::error('An error occurred while fetching transfusions.');
            }
        }
    }

    public static function createTransfusion() {
        requireAuth();

        $data = json_decode(file_get_contents('php://input'), true);

        if (!isset($data['patient_id'], $data['blood_unit_id'], $data['transfusion_date'], $data['quantity_used'], $data['remarks'])) {
            Response::validationError('All fields are required.');
            return;
        }

        try {
            $pdo = Database::getConnection();
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("SELECT blood_group FROM patient WHERE patient_id = :id");
            $stmt->execute([':id' => $data['patient_id']]);
            $patient = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$patient) {
                $pdo->rollBack();
                Response::notFound('Patient not found.');
                return;
            }

            $stmt = $pdo->prepare("SELECT blood_group, quantity, status FROM blood_unit WHERE blood_unit_id = :id");
            $stmt->execute([':id' => $data['blood_unit_id']]);
            $bloodUnit = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$bloodUnit) {
                $pdo->rollBack();
                Response::notFound('Blood unit not found.');
                return;
            }

            // Prevent re-use of already issued/expired units
            if ($bloodUnit['status'] !== 'available') {
                $pdo->rollBack();
                Response::error('This blood unit has already been ' . $bloodUnit['status'] . ' and cannot be used again.', 400);
                return;
            }

            if (!BloodCompatibility::isCompatible($patient['blood_group'], $bloodUnit['blood_group'])) {
                $pdo->rollBack();
                Response::error('Incompatible blood group.', 400);
                return;
            }

            if ($data['quantity_used'] > $bloodUnit['quantity']) {
                $pdo->rollBack();
                Response::validationError('Quantity used exceeds available quantity.');
                return;
            }

            // Insert the transfusion record
            $stmt = $pdo->prepare("INSERT INTO transfusion_record (patient_id, blood_unit_id, transfusion_date, quantity_used, remarks) VALUES (:patient_id, :blood_unit_id, :transfusion_date, :quantity_used, :remarks)");
            $stmt->execute([
                ':patient_id' => $data['patient_id'],
                ':blood_unit_id' => $data['blood_unit_id'],
                ':transfusion_date' => $data['transfusion_date'],
                ':quantity_used' => $data['quantity_used'],
                ':remarks' => $data['remarks']
            ]);

            // Mark the blood unit as 'issued' so it can never be used again
            $stmt = $pdo->prepare("UPDATE blood_unit SET status = 'issued' WHERE blood_unit_id = :id");
            $stmt->execute([':id' => $data['blood_unit_id']]);

            $pdo->commit();

            Response::success(['message' => 'Transfusion recorded and blood unit marked as issued.']);
        } catch (PDOException $e) {
            $pdo->rollBack();
            if ($e->getCode() === '45000') {
                Response::error($e->getMessage(), 400);
            } else {
                Response::error('An error occurred while creating the transfusion record.');
            }
        }
    }

    public static function getTransfusionsByPatient($id) {
        requireAuth();

        try {
            $pdo = Database::getConnection();

            $stmt = $pdo->prepare("SELECT * FROM transfusion_record WHERE patient_id = :id");
            $stmt->execute([':id' => $id]);

            $transfusions = $stmt->fetchAll(PDO::FETCH_ASSOC);

            Response::success($transfusions);
        } catch (PDOException $e) {
            if ($e->getCode() === '45000') {
                Response::error($e->getMessage(), 400);
            } else {
                Response::error('An error occurred while fetching transfusions.');
            }
        }
    }
}