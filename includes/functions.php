<?php
require_once 'config/database.php';

// User functions
function getUserById($id) {
    $database = new Database();
    $conn = $database->getConnection();
    
    $stmt = $conn->prepare("SELECT * FROM user_profiles WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function authenticateUser($email, $password) {
    $database = new Database();
    $conn = $database->getConnection();
    
    $stmt = $conn->prepare("SELECT * FROM user_profiles WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user && password_verify($password, $user['password_hash'])) {
        return $user;
    }
    return false;
}

function getAllUsers() {
    $database = new Database();
    $conn = $database->getConnection();
    
    $stmt = $conn->prepare("SELECT * FROM user_profiles ORDER BY created_at DESC");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function createUser($name, $email, $password, $role) {
    $database = new Database();
    $conn = $database->getConnection();
    
    $password_hash = password_hash($password, PASSWORD_DEFAULT);
    $id = uniqid();
    
    $stmt = $conn->prepare("INSERT INTO user_profiles (id, name, email, password_hash, role) VALUES (?, ?, ?, ?, ?)");
    return $stmt->execute([$id, $name, $email, $password_hash, $role]);
}

function updateUser($id, $name, $email, $role, $password = '') {
    $database = new Database();
    $conn = $database->getConnection();
    
    try {
        if (!empty($password)) {
            // Hash the new password and update all fields including password_hash
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE user_profiles SET name = ?, email = ?, role = ?, password_hash = ? WHERE id = ?");
            $result = $stmt->execute([$name, $email, $role, $hashed_password, $id]);
            
            if (!$result) {
                error_log("Failed to update user with password: " . implode(", ", $stmt->errorInfo()));
            }
            return $result;
        } else {
            // Update only name, email, and role (keep existing password)
            $stmt = $conn->prepare("UPDATE user_profiles SET name = ?, email = ?, role = ? WHERE id = ?");
            $result = $stmt->execute([$name, $email, $role, $id]);
            
            if (!$result) {
                error_log("Failed to update user without password: " . implode(", ", $stmt->errorInfo()));
            }
            return $result;
        }
    } catch (PDOException $e) {
        error_log("Database error in updateUser: " . $e->getMessage());
        return false;
    }
}

function deleteUser($id) {
    $database = new Database();
    $conn = $database->getConnection();
    
    $stmt = $conn->prepare("DELETE FROM user_profiles WHERE id = ?");
    return $stmt->execute([$id]);
}

// Equipment functions
function getAllEquipment() {
    $database = new Database();
    $conn = $database->getConnection();
    
    $stmt = $conn->prepare("
        SELECT e.*, u.name as created_by_name 
        FROM equipment e 
        LEFT JOIN user_profiles u ON e.created_by = u.id 
        ORDER BY e.created_at DESC
    ");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getEquipmentById($id) {
    $database = new Database();
    $conn = $database->getConnection();
    
    $stmt = $conn->prepare("
        SELECT e.*, u.name as created_by_name 
        FROM equipment e 
        LEFT JOIN user_profiles u ON e.created_by = u.id 
        WHERE e.id = ?
    ");
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function createEquipment($data) {
    $database = new Database();
    $conn = $database->getConnection();
    
    $id = uniqid();
    $stmt = $conn->prepare("
        INSERT INTO equipment (id, location, type, block, level, ip_address, mac_address, 
        serial_number, model, uplink_port, switch_name, switch_ip, picture_url, created_by) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    return $stmt->execute([
        $id, $data['location'], $data['type'], $data['block'], $data['level'],
        $data['ip_address'], $data['mac_address'], $data['serial_number'], $data['model'],
        $data['uplink_port'], $data['switch_name'], $data['switch_ip'], $data['picture_url'],
        $data['created_by']
    ]);
}

function updateEquipment($id, $data) {
    $database = new Database();
    $conn = $database->getConnection();
    
    $stmt = $conn->prepare("
        UPDATE equipment SET location = ?, type = ?, block = ?, level = ?, ip_address = ?, 
        mac_address = ?, serial_number = ?, model = ?, uplink_port = ?, switch_name = ?, 
        switch_ip = ?, picture_url = ? WHERE id = ?
    ");
    
    return $stmt->execute([
        $data['location'], $data['type'], $data['block'], $data['level'],
        $data['ip_address'], $data['mac_address'], $data['serial_number'], $data['model'],
        $data['uplink_port'], $data['switch_name'], $data['switch_ip'], $data['picture_url'], $id
    ]);
}

function deleteEquipment($id) {
    $database = new Database();
    $conn = $database->getConnection();
    
    $stmt = $conn->prepare("DELETE FROM equipment WHERE id = ?");
    return $stmt->execute([$id]);
}

function searchEquipment($search_term) {
    $database = new Database();
    $conn = $database->getConnection();
    
    $search_term = "%{$search_term}%";
    $stmt = $conn->prepare("
        SELECT e.*, u.name as created_by_name 
        FROM equipment e 
        LEFT JOIN user_profiles u ON e.created_by = u.id 
        WHERE e.location LIKE ? OR e.type LIKE ? OR e.block LIKE ? OR e.level LIKE ? 
        OR e.ip_address LIKE ? OR e.mac_address LIKE ? OR e.serial_number LIKE ? OR e.model LIKE ?
        ORDER BY e.created_at DESC
    ");
    $stmt->execute([$search_term, $search_term, $search_term, $search_term, 
                   $search_term, $search_term, $search_term, $search_term]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Remarks functions
function getRemarksByEquipment($equipment_id) {
    $database = new Database();
    $conn = $database->getConnection();
    
    $stmt = $conn->prepare("
        SELECT r.*, u.name as created_by_name 
        FROM remarks r 
        LEFT JOIN user_profiles u ON r.created_by = u.id 
        WHERE r.equipment_id = ? 
        ORDER BY r.created_at DESC
    ");
    $stmt->execute([$equipment_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function createRemark($equipment_id, $content, $created_by) {
    $database = new Database();
    $conn = $database->getConnection();
    
    $id = uniqid();
    $stmt = $conn->prepare("INSERT INTO remarks (id, equipment_id, content, created_by) VALUES (?, ?, ?, ?)");
    return $stmt->execute([$id, $equipment_id, $content, $created_by]);
}

function deleteRemark($id) {
    $database = new Database();
    $conn = $database->getConnection();
    
    $stmt = $conn->prepare("DELETE FROM remarks WHERE id = ?");
    return $stmt->execute([$id]);
}

// Dashboard functions
function getEquipmentCount() {
    $database = new Database();
    $conn = $database->getConnection();
    
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM equipment");
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['count'];
}

function getUserCount() {
    $database = new Database();
    $conn = $database->getConnection();
    
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM user_profiles");
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['count'];
}

function getEquipmentByType() {
    $database = new Database();
    $conn = $database->getConnection();
    
    $stmt = $conn->prepare("SELECT type, custom_type_name, COUNT(*) as count FROM equipment GROUP BY type, custom_type_name");
    $stmt->execute();
    $equipment_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Define standard equipment types
    $standard_types = array('Access Point', 'CCTV', 'Switch', 'Phone', 'Access Door');
    
    // Group equipment by type
    $grouped_data = array();
    foreach ($equipment_data as $item) {
        $type = $item['type'];
        $count = $item['count'];
        
        // Check if it's a standard type
        if (in_array($type, $standard_types)) {
            if ($type === 'Phone') {
                $display_name = 'IP Phone';
            } else {
                $display_name = $type;
            }
            
            if (!isset($grouped_data[$display_name])) {
                $grouped_data[$display_name] = 0;
            }
            $grouped_data[$display_name] += $count;
        } else {
            // Non-standard types go to "Other"
            if (!isset($grouped_data['Other'])) {
                $grouped_data['Other'] = 0;
            }
            $grouped_data['Other'] += $count;
        }
    }
    
    // Convert grouped data to the expected format
    $result = array();
    foreach ($grouped_data as $type_name => $count) {
        $result[] = array(
            'type' => $type_name,
            'count' => $count
        );
    }
    
    return $result;
}

function getRecentEquipment($limit = 5) {
    $database = new Database();
    $conn = $database->getConnection();
    
    // Use LIMIT directly in the query string to avoid binding issues
    $limit = (int)$limit; // Ensure it's an integer
    $stmt = $conn->prepare("
        SELECT e.*, u.name as created_by_name 
        FROM equipment e 
        LEFT JOIN user_profiles u ON e.created_by = u.id 
        ORDER BY e.created_at DESC 
        LIMIT $limit
    ");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Utility functions
function formatDate($date) {
    return date('M d, Y H:i', strtotime($date));
}

function isAdmin($user) {
    return $user && ($user['role'] === 'admin' || $user['role'] === 'super_admin');
}

function canEdit($user) {
    return isAdmin($user);
}

function canManageUsers($user) {
    return $user && $user['role'] === 'admin';
}

function sanitizeInput($input) {
    return htmlspecialchars(strip_tags(trim($input)));
}

function generateId() {
    return uniqid();
}
?>
