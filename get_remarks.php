<?php
session_start();
require_once 'includes/functions.php';
require_once 'config/database.php';

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

// Get database connection
$database = new Database();
$conn = $database->getConnection();

// Check if equipment_id is provided
if (!isset($_GET['equipment_id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Equipment ID is required']);
    exit();
}

$equipment_id = $_GET['equipment_id']; // Keep as string for VARCHAR(36)

// Log the request for debugging
error_log("get_remarks.php called with equipment_id: " . $equipment_id);

// Get remarks for the equipment
$query = "SELECT er.*, up.name as username FROM equipment_remarks er 
          JOIN user_profiles up ON er.user_id = up.id 
          WHERE er.equipment_id = ? 
          ORDER BY er.created_at DESC";

$stmt = $conn->prepare($query);
$stmt->bindParam(1, $equipment_id, PDO::PARAM_STR); // Use STR for VARCHAR(36)
$stmt->execute();

$remarks = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $remarks[] = [
        'id' => $row['id'],
        'remark' => $row['remark'],
        'username' => $row['username'],
        'created_at' => $row['created_at']
    ];
}

// Log the result for debugging
error_log("Found " . count($remarks) . " remarks for equipment_id: " . $equipment_id);

// Return JSON response
header('Content-Type: application/json');
echo json_encode($remarks);
?>
