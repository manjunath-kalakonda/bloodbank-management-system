<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../utils/BloodCompatibility.php';

class BloodUnitController {

    public static function getAllBloodUnits() {
        requireAuth();

        $filters = [
            'blood_group' => $_GET['blood_group'] ?? null,
            'component' => $_GET['component'] ?? null,
            'status' => $_GET['status'] ?? null
        ];

        try {
            $pdo = Database::getConnection();

            $query = "SELECT * FROM blood_unit WHERE 1=1";
            $params = [];

            if ($filters['blood_group']) {
                $query .= " AND blood_unit.blood_group = :blood_group";
                $params[':blood_group'] = $filters['blood_group'];
            }

            if ($filters['component']) {
                $query .= " AND blood_unit.component = :component";
                $params[':component'] = $filters['component'];
            }

            if ($filters['status']) {
                $query .= " AND blood_unit.status = :status";
                $params[':status'] = $filters['status'];
            }

            $stmt = $pdo->prepare($query);
            $stmt->execute($params);

            $bloodUnits = $stmt->fetchAll(PDO::FETCH_ASSOC);

            Response::success($bloodUnits);
        } catch (PDOException $e) {
            if ($e->getCode() === '45000') {
                Response::error($e->getMessage(), 400);
            } else {
                Response::error('An error occurred while fetching blood units.');
            }
        }
    }

    public static function getCompatibleBloodUnits($patientId) {
        requireAuth();

        try {
            $pdo = Database::getConnection();

            $stmt = $pdo->prepare("SELECT blood_group FROM patient WHERE patient_id = :id");
            $stmt->execute([':id' => $patientId]);

            $patient = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$patient) {
                Response::notFound('Patient not found.');
                return;
            }

            $compatibleGroups = BloodCompatibility::getCompatibleDonors($patient['blood_group']);
            $component = $_GET['component'] ?? null;

            $query = "SELECT * FROM blood_unit WHERE blood_group IN (" . implode(',', array_fill(0, count($compatibleGroups), '?')) . ") AND status = 'available' AND expiry_date > NOW()";
            $params = $compatibleGroups;

            if ($component) {
                $query .= " AND component = ?";
                $params[] = $component;
            }

            $query .= " ORDER BY expiry_date ASC";

            $stmt = $pdo->prepare($query);
            $stmt->execute($params);

            $bloodUnits = $stmt->fetchAll(PDO::FETCH_ASSOC);

            Response::success($bloodUnits);
        } catch (PDOException $e) {
            if ($e->getCode() === '45000') {
                Response::error($e->getMessage(), 400);
            } else {
                Response::error('An error occurred while fetching compatible blood units.');
            }
        }
    }

    public static function createBloodUnit() {
        requireRole('admin');

        $data = json_decode(file_get_contents('php://input'), true);

        if (!isset($data['donation_id'], $data['quantity'], $data['blood_group'], $data['component'], $data['status'], $data['collection_date'])) {
            Response::validationError('All fields are required.');
            return;
        }

        if (!in_array($data['blood_group'], ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'])) {
            Response::validationError('Invalid blood group.');
            return;
        }

        $expiryDate = $data['component'] === 'Platelets' ? date('Y-m-d', strtotime($data['collection_date'] . ' + 5 days')) : date('Y-m-d', strtotime($data['collection_date'] . ' + 35 days'));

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
                ':expiry_date' => $expiryDate
            ]);

            Response::success(['message' => 'Blood unit created successfully.']);
        } catch (PDOException $e) {
            if ($e->getCode() === '45000') {
                Response::error($e->getMessage(), 400);
            } else {
                Response::error('An error occurred while creating the blood unit.');
            }
        }
    }
}