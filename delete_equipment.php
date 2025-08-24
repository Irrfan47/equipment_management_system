<?php
session_start();
require_once 'includes/functions.php';
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Get database connection
$database = new Database();
$conn = $database->getConnection();

// Check if request method is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['equipment_id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Equipment ID is required']);
    exit();
}

$equipment_id = $input['equipment_id']; // Keep as string for VARCHAR(36)

// Check if equipment exists
$check_query = "SELECT id FROM equipment WHERE id = ?";
$check_stmt = $conn->prepare($check_query);
$check_stmt->bindParam(1, $equipment_id, PDO::PARAM_STR); // Use STR for VARCHAR(36)
$check_stmt->execute();

if ($check_stmt->rowCount() === 0) {
    echo json_encode(['success' => false, 'message' => 'Equipment not found']);
    exit();
}

// Delete equipment remarks first (foreign key constraint)
$delete_remarks_query = "DELETE FROM equipment_remarks WHERE equipment_id = ?";
$delete_remarks_stmt = $conn->prepare($delete_remarks_query);
$delete_remarks_stmt->bindParam(1, $equipment_id, PDO::PARAM_STR); // Use STR for VARCHAR(36)
$delete_remarks_stmt->execute();

// Delete the equipment
$delete_query = "DELETE FROM equipment WHERE id = ?";
$delete_stmt = $conn->prepare($delete_query);
$delete_stmt->bindParam(1, $equipment_id, PDO::PARAM_STR); // Use STR for VARCHAR(36)

if ($delete_stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Equipment deleted successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to delete equipment']);
}
?>
