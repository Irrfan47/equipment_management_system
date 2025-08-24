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

// Check if request method is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['equipment_id']) || !isset($input['remark_text'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Equipment ID and remark text are required']);
    exit();
}

$equipment_id = $input['equipment_id'];
$remark_text = $input['remark_text'];
$user_id = $_SESSION['user_id'];

// Validate input
if (empty($equipment_id) || empty($remark_text)) {
    echo json_encode(['success' => false, 'message' => 'Equipment ID and remark text cannot be empty']);
    exit();
}

try {
    // Get database connection
    $database = new Database();
    $conn = $database->getConnection();
    
    // First verify that the equipment exists
    $check_query = "SELECT id FROM equipment WHERE id = ?";
    $check_stmt = $conn->prepare($check_query);
    $check_stmt->bindParam(1, $equipment_id, PDO::PARAM_STR);
    $check_stmt->execute();
    
    if ($check_stmt->rowCount() === 0) {
        echo json_encode(['success' => false, 'message' => 'Equipment not found. Cannot add remark.']);
        exit();
    }
    
    // Generate unique ID for remark
    $remark_id = uniqid('remark_', true);
    
    // Insert the remark
    $remark_query = "INSERT INTO equipment_remarks (id, equipment_id, user_id, remark, created_at) VALUES (?, ?, ?, ?, NOW())";
    $stmt = $conn->prepare($remark_query);
    $stmt->bindParam(1, $remark_id, PDO::PARAM_STR);
    $stmt->bindParam(2, $equipment_id, PDO::PARAM_STR);
    $stmt->bindParam(3, $user_id, PDO::PARAM_STR);
    $stmt->bindParam(4, $remark_text, PDO::PARAM_STR);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Remark added successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to add remark: ' . implode(", ", $stmt->errorInfo())]);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
