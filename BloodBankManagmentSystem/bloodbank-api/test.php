<?php
require_once __DIR__ . '/config/database.php';

$db = Database::getConnection();
$stmt = $db->query("SHOW TABLES");
$tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
echo json_encode([
    'status' => 'connected',
    'tables' => $tables
]);