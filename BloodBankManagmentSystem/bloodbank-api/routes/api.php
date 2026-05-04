<?php
require_once __DIR__ . '/../controllers/AuthController.php';
require_once __DIR__ . '/../controllers/DonorController.php';
require_once __DIR__ . '/../controllers/PatientController.php';
require_once __DIR__ . '/../controllers/DonationController.php';
require_once __DIR__ . '/../controllers/BloodUnitController.php';
require_once __DIR__ . '/../controllers/TransfusionController.php';

require_once __DIR__ . '/../controllers/BloodRequestController.php';
require_once __DIR__ . '/../utils/Response.php';

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$apiPos = strpos($uri, '/api/');
if ($apiPos !== false) {
    $uri = substr($uri, $apiPos + 1); // Get 'api/...'
}
$uri = trim($uri, '/');
$method = $_SERVER['REQUEST_METHOD'];

switch(true) {

    // Auth routes
    case $method === 'POST' && $uri === 'api/auth/register':
        AuthController::register();
        break;
    case $method === 'POST' && $uri === 'api/auth/login':
        AuthController::login();
        break;

    // Donor routes
    case $method === 'GET' && $uri === 'api/donors':
        DonorController::getAllDonors();
        break;
    case $method === 'GET' && preg_match('/^api\/donors\/(\d+)$/', $uri, $m):
        DonorController::getDonorById($m[1]);
        break;
    case $method === 'PUT' && preg_match('/^api\/donors\/(\d+)$/', $uri, $m):
        DonorController::updateDonor($m[1]);
        break;

    // Patient routes
    case $method === 'GET' && $uri === 'api/patients':
        PatientController::getAllPatients();
        break;
    case $method === 'GET' && preg_match('/^api\/patients\/(\d+)$/', $uri, $m):
        PatientController::getPatientById($m[1]);
        break;
    case $method === 'GET' && preg_match('/^api\/patients\/(\d+)\/history$/', $uri, $m):
        PatientController::getPatientHistory($m[1]);
        break;

    // Donation routes
    case $method === 'GET' && $uri === 'api/donations':
        DonationController::getAllDonations();
        break;
    case $method === 'POST' && $uri === 'api/donations':
        DonationController::createDonation();
        break;
    case $method === 'GET' && preg_match('/^api\/donations\/donor\/(\d+)$/', $uri, $m):
        DonationController::getDonationsByDonor($m[1]);
        break;

    // Blood unit routes
    case $method === 'GET' && $uri === 'api/blood-units':
        BloodUnitController::getAllBloodUnits();
        break;
    case $method === 'POST' && $uri === 'api/blood-units':
        BloodUnitController::createBloodUnit();
        break;
    case $method === 'GET' && preg_match('/^api\/blood-units\/compatible\/(\d+)$/', $uri, $m):
        BloodUnitController::getCompatibleBloodUnits($m[1]);
        break;

    // Transfusion routes
    case $method === 'GET' && $uri === 'api/transfusions':
        TransfusionController::getAllTransfusions();
        break;
    case $method === 'POST' && $uri === 'api/transfusions':
        TransfusionController::createTransfusion();
        break;
    case $method === 'GET' && preg_match('/^api\/transfusions\/patient\/(\d+)$/', $uri, $m):
        TransfusionController::getTransfusionsByPatient($m[1]);
        break;


    // Blood request routes
    case $method === 'GET' && $uri === 'api/blood-requests':
        BloodRequestController::getAll();
        break;
    case $method === 'POST' && $uri === 'api/blood-requests':
        BloodRequestController::create();
        break;
    case $method === 'GET' && preg_match('/^api\/blood-requests\/patient\/(\d+)$/', $uri, $m):
        BloodRequestController::getByPatient($m[1]);
        break;
    case $method === 'PUT' && preg_match('/^api\/blood-requests\/(\d+)\/approve$/', $uri, $m):
        BloodRequestController::approve($m[1]);
        break;
    case $method === 'PUT' && preg_match('/^api\/blood-requests\/(\d+)\/reject$/', $uri, $m):
        BloodRequestController::reject($m[1]);
        break;

    // Not found
    default:
        Response::error('Route not found — URI received: ' . $uri, 404);
        break;
}