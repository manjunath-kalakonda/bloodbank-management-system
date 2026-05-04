<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../utils/BloodCompatibility.php';

class BloodRequestController {

    public static function create() {
        requireAuth();

        $data = json_decode(file_get_contents('php://input'), true);

        if (!isset($data['patient_id'], $data['component'], $data['quantity'], $data['requested_date'])) {
            Response::validationError('All fields (patient_id, component, quantity, requested_date) are required.');
            return;
        }

        if (!in_array($data['component'], ['RBC', 'Plasma', 'Platelets'])) {
            Response::validationError('Invalid component. Must be RBC, Plasma, or Platelets.');
            return;
        }

        try {
            $pdo = Database::getConnection();

            $stmt = $pdo->prepare("INSERT INTO blood_request (patient_id, component, quantity, requested_date, status) VALUES (:patient_id, :component, :quantity, :requested_date, 'pending')");
            $stmt->execute([
                ':patient_id' => $data['patient_id'],
                ':component' => $data['component'],
                ':quantity' => $data['quantity'],
                ':requested_date' => $data['requested_date']
            ]);

            Response::success(['message' => 'Blood request submitted successfully.']);
        } catch (PDOException $e) {
            Response::error('An error occurred while submitting the blood request.');
        }
    }

    public static function getAll() {
        requireRole('admin');

        try {
            $pdo = Database::getConnection();

            $query = "SELECT br.*, u.username as patient_name 
                      FROM blood_request br 
                      JOIN patient p ON br.patient_id = p.patient_id 
                      JOIN users u ON p.user_id = u.user_id 
                      ORDER BY br.requested_date DESC";
            
            $stmt = $pdo->query($query);
            $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

            Response::success($requests);
        } catch (PDOException $e) {
            Response::error('An error occurred while fetching blood requests.');
        }
    }

    public static function getByPatient($patientId) {
        requireAuth();

        try {
            $pdo = Database::getConnection();

            $stmt = $pdo->prepare("SELECT * FROM blood_request WHERE patient_id = :patient_id ORDER BY requested_date DESC");
            $stmt->execute([':patient_id' => $patientId]);

            $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

            Response::success($requests);
        } catch (PDOException $e) {
            Response::error('An error occurred while fetching your blood requests.');
        }
    }

    public static function approve($id) {
        requireRole('admin');

        $data = json_decode(file_get_contents('php://input'), true);
        $remarks = $data['admin_remarks'] ?? 'Approved by administrative review.';

        try {
            $pdo = Database::getConnection();
            $pdo->beginTransaction();

            // 1. Fetch the blood request details
            $stmt = $pdo->prepare("SELECT br.*, p.blood_group FROM blood_request br JOIN patient p ON br.patient_id = p.patient_id WHERE br.request_id = :id");
            $stmt->execute([':id' => $id]);
            $request = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$request) {
                $pdo->rollBack();
                Response::notFound('Blood request not found.');
                return;
            }

            if ($request['status'] !== 'pending') {
                $pdo->rollBack();
                Response::error('This request has already been ' . $request['status'] . '.', 400);
                return;
            }

            // 2. Get compatible donor blood groups for this patient
            $compatibleGroups = BloodCompatibility::getCompatibleDonors($request['blood_group']);

            if (empty($compatibleGroups)) {
                $pdo->rollBack();
                Response::error('No compatible blood groups found for this patient.', 400);
                return;
            }

            // 3. Fetch available units for the requested component (ordered by expiry — use oldest first)
            $placeholders = implode(',', array_fill(0, count($compatibleGroups), '?'));
            $unitStmt = $pdo->prepare("
                SELECT * FROM blood_unit 
                WHERE blood_group IN ($placeholders) 
                AND component = ? 
                AND status = 'available' 
                AND expiry_date > CURDATE()
                ORDER BY expiry_date ASC
            ");

            $params = $compatibleGroups;
            $params[] = $request['component'];
            $unitStmt->execute($params);
            $availableUnits = $unitStmt->fetchAll(PDO::FETCH_ASSOC);

            // Calculate total available
            $totalAvailable = array_sum(array_column($availableUnits, 'quantity'));
            $requestedQty = (int) $request['quantity'];

            if ($totalAvailable < $requestedQty) {
                $pdo->rollBack();
                Response::error(
                    "Insufficient stock. Requested: {$requestedQty}ml of {$request['component']}, Available: {$totalAvailable}ml. Cannot approve this request.",
                    400
                );
                return;
            }

            // 4. Allocate blood units and create transfusion records
            $remainingQty = $requestedQty;
            $unitsUsed = 0;

            $insertTransfusion = $pdo->prepare("
                INSERT INTO transfusion_record (patient_id, blood_unit_id, transfusion_date, quantity_used, remarks) 
                VALUES (:patient_id, :blood_unit_id, CURDATE(), :quantity_used, :remarks)
            ");
            $markIssued = $pdo->prepare("UPDATE blood_unit SET status = 'issued' WHERE blood_unit_id = :id");

            foreach ($availableUnits as $unit) {
                if ($remainingQty <= 0) break;

                $useQty = min($remainingQty, (int) $unit['quantity']);

                // Create transfusion record
                $insertTransfusion->execute([
                    ':patient_id' => $request['patient_id'],
                    ':blood_unit_id' => $unit['blood_unit_id'],
                    ':quantity_used' => $useQty,
                    ':remarks' => 'Auto-issued from approved request #' . $id
                ]);

                // Mark the blood unit as issued
                $markIssued->execute([':id' => $unit['blood_unit_id']]);

                $remainingQty -= $useQty;
                $unitsUsed++;
            }

            // 5. Approve the request
            $stmt = $pdo->prepare("UPDATE blood_request SET status = 'approved', admin_remarks = :remarks, reviewed_date = CURDATE() WHERE request_id = :id");
            $stmt->execute([
                ':remarks' => $remarks,
                ':id' => $id
            ]);

            $pdo->commit();

            Response::success([
                'message' => "Blood request approved. {$unitsUsed} unit(s) allocated and {$requestedQty}ml issued to patient.",
                'units_used' => $unitsUsed,
                'quantity_issued' => $requestedQty
            ]);
        } catch (PDOException $e) {
            $pdo->rollBack();
            Response::error('An error occurred while approving the request.');
        }
    }

    public static function reject($id) {
        requireRole('admin');

        $data = json_decode(file_get_contents('php://input'), true);
        $remarks = $data['admin_remarks'] ?? 'Rejected after administrative review.';

        try {
            $pdo = Database::getConnection();

            $stmt = $pdo->prepare("UPDATE blood_request SET status = 'rejected', admin_remarks = :remarks, reviewed_date = CURDATE() WHERE request_id = :id");
            $stmt->execute([
                ':remarks' => $remarks,
                ':id' => $id
            ]);

            Response::success(['message' => 'Blood request rejected successfully.']);
        } catch (PDOException $e) {
            Response::error('An error occurred while rejecting the request.');
        }
    }
}
