<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../middleware/auth.php';

class DonationController {

    public static function getAllDonations() {
        requireRole('admin');

        try {
            $pdo = Database::getConnection();

            $stmt = $pdo->query("SELECT * FROM donation_record");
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

    public static function createDonation(): void {
        requireAuth();

        $data = json_decode(file_get_contents('php://input'), true);

        if (!isset($data['donor_id'], $data['donation_date'], $data['quantity'])) {
            Response::validationError(['message' => 'donor_id, donation_date and quantity are required']);
            return;
        }

        if ($data['quantity'] < 200 || $data['quantity'] > 500) {
            Response::error('Quantity must be between 200ml and 500ml', 400);
            return;
        }

        try {
            $pdo = Database::getConnection();
            $pdo->beginTransaction();

            // Insert donation record
            $stmt = $pdo->prepare("
                INSERT INTO donation_record (donor_id, donation_date, quantity, remarks)
                VALUES (:donor_id, :donation_date, :quantity, :remarks)
            ");
            $stmt->execute([
                ':donor_id'      => $data['donor_id'],
                ':donation_date' => $data['donation_date'],
                ':quantity'      => $data['quantity'],
                ':remarks'       => $data['remarks'] ?? ''
            ]);

            $donationId  = $pdo->lastInsertId();
            $totalQty    = $data['quantity'];
            $collectDate = $data['donation_date'];

            // Update donor's last_donation_date
            $stmtUpdate = $pdo->prepare("UPDATE donor SET last_donation_date = :donation_date WHERE donor_id = :donor_id");
            $stmtUpdate->execute([
                ':donation_date' => $collectDate,
                ':donor_id' => $data['donor_id']
            ]);

            // Fetch donor blood group
            $stmt = $pdo->prepare("SELECT blood_group FROM donor WHERE donor_id = :donor_id");
            $stmt->execute([':donor_id' => $data['donor_id']]);
            $donor = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$donor) {
                $pdo->rollBack();
                Response::error('Donor not found', 404);
                return;
            }

            $bloodGroup = $donor['blood_group'];

            // Calculate component quantities
            $components = [
                [
                    'component' => 'RBC',
                    'quantity'  => round($totalQty * 0.55),
                    'expiry'    => date('Y-m-d', strtotime($collectDate . ' +42 days'))
                ],
                [
                    'component' => 'Plasma',
                    'quantity'  => round($totalQty * 0.33),
                    'expiry'    => date('Y-m-d', strtotime($collectDate . ' +365 days'))
                ],
                [
                    'component' => 'Platelets',
                    'quantity'  => round($totalQty * 0.12),
                    'expiry'    => date('Y-m-d', strtotime($collectDate . ' +5 days'))
                ],
            ];

            // Insert one blood_unit row per component
            $stmt = $pdo->prepare("
                INSERT INTO blood_unit 
                    (donation_id, quantity, blood_group, component, status, collection_date, expiry_date)
                VALUES 
                    (:donation_id, :quantity, :blood_group, :component, 'available', :collection_date, :expiry_date)
            ");

            foreach ($components as $comp) {
                $stmt->execute([
                    ':donation_id'     => $donationId,
                    ':quantity'        => $comp['quantity'],
                    ':blood_group'     => $bloodGroup,
                    ':component'       => $comp['component'],
                    ':collection_date' => $collectDate,
                    ':expiry_date'     => $comp['expiry']
                ]);
            }

            $pdo->commit();

            Response::success([
                'donation_id'        => $donationId,
                'components_created' => count($components),
                'components'         => $components
            ], 'Donation recorded and blood components separated successfully', 201);

        } catch (PDOException $e) {
            $pdo->rollBack();
            if ($e->getCode() === '45000') {
                Response::error($e->getMessage(), 400);
            } else {
                Response::error($e->getMessage(), 500);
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