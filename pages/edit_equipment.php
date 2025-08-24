<?php
// Check if this file is being included or accessed directly
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

// Check if user has permission to edit equipment (not 'user' role)
if (isset($_SESSION['user_id'])) {
    require_once __DIR__ . '/../includes/functions.php';
    $user = getUserById($_SESSION['user_id']);
    if ($user && $user['role'] === 'user') {
        echo '<div class="text-center text-red-600 mt-8"><h2 class="text-2xl">Access Denied</h2><p>You do not have permission to edit equipment.</p></div>';
        exit();
    }
}

require_once __DIR__ . '/../includes/functions.php';

// Get database connection
$database = new Database();
$conn = $database->getConnection();

$equipment_id = isset($_GET['id']) ? $_GET['id'] : ''; // Keep as string for VARCHAR(36)

if (empty($equipment_id)) {
    header('Location: ../index.php?page=equipment');
    exit();
}

// Get equipment data
$query = "SELECT * FROM equipment WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bindParam(1, $equipment_id, PDO::PARAM_STR); // Use STR for VARCHAR(36)
$stmt->execute();

if ($stmt->rowCount() === 0) {
    header('Location: ../index.php?page=equipment');
    exit();
}

$equipment = $stmt->fetch(PDO::FETCH_ASSOC);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = $_POST['type'] ?? '';
    $custom_type_name = $_POST['custom_type_name'] ?? '';
    $location = $_POST['location'] ?? '';
    $block = $_POST['block'] ?? '';
    $level = $_POST['level'] ?? '';
    $ip_address = $_POST['ip_address'] ?? '';
    $mac_address = $_POST['mac_address'] ?? '';
    $serial_number = $_POST['serial_number'] ?? '';
    $model = $_POST['model'] ?? '';
    $uplink_port = $_POST['uplink_port'] ?? '';
    $switch = $_POST['switch'] ?? '';
    $switch_ip = $_POST['switch_ip'] ?? '';
    
    // Validate custom type name if "Other" is selected
    if ($type === 'Other' && empty($custom_type_name)) {
        $error = "Custom Type Name is required when selecting 'Other'";
    }
    
    // Handle image upload
    $image = $equipment['picture_url']; // Keep existing image by default
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/equipment/'; // Correct path from root directory
        
        // Debug information
        error_log("Edit upload attempt - Directory: " . $upload_dir);
        error_log("Edit upload attempt - File: " . $_FILES['image']['name']);
        error_log("Edit upload attempt - Temp file: " . $_FILES['image']['tmp_name']);
        
        if (!is_dir($upload_dir)) {
            if (mkdir($upload_dir, 0755, true)) {
                error_log("Created upload directory: " . $upload_dir);
            } else {
                error_log("Failed to create upload directory: " . $upload_dir);
                $error = "Failed to create upload directory";
            }
        }
        
        if (!isset($error)) {
            $file_extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
            
            if (in_array($file_extension, $allowed_extensions)) {
                $new_filename = 'equipment_' . $equipment_id . '_' . time() . '.' . $file_extension;
                $upload_path = $upload_dir . $new_filename;
                
                error_log("Attempting to move file to: " . $upload_path);
                
                if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                    // Delete old image if exists
                    if (!empty($equipment['picture_url']) && file_exists($equipment['picture_url'])) {
                        unlink($equipment['picture_url']);
                        error_log("Deleted old image: " . $equipment['picture_url']);
                    }
                    $image = 'uploads/equipment/' . $new_filename;
                    error_log("Successfully uploaded file to: " . $image);
                } else {
                    // Log upload error for debugging
                    error_log("Failed to move uploaded file from " . $_FILES['image']['tmp_name'] . " to " . $upload_path);
                    error_log("Upload error info: " . print_r($_FILES['image'], true));
                    $error = "Failed to upload image file";
                }
            } else {
                $error = "Invalid file type. Only JPG, JPEG, PNG, and GIF are allowed.";
            }
        }
    } else if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        // Handle other upload errors
        $upload_errors = [
            UPLOAD_ERR_INI_SIZE => 'File too large (exceeds php.ini limit)',
            UPLOAD_ERR_FORM_SIZE => 'File too large (exceeds form limit)',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
            UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the file upload'
        ];
        $error = "Upload error: " . ($upload_errors[$_FILES['image']['error']] ?? 'Unknown error');
    }
    
    // Update equipment
    $update_query = "UPDATE equipment SET 
                     type = ?, custom_type_name = ?, location = ?, block = ?, level = ?, 
                     ip_address = ?, mac_address = ?, serial_number = ?, model = ?, 
                     uplink_port = ?, switch_name = ?, switch_ip = ?, picture_url = ? 
                     WHERE id = ?";
    
    $update_stmt = $conn->prepare($update_query);
    $update_stmt->bindParam(1, $type, PDO::PARAM_STR);
    $update_stmt->bindParam(2, $custom_type_name, PDO::PARAM_STR);
    $update_stmt->bindParam(3, $location, PDO::PARAM_STR);
    $update_stmt->bindParam(4, $block, PDO::PARAM_STR);
    $update_stmt->bindParam(5, $level, PDO::PARAM_STR);
    $update_stmt->bindParam(6, $ip_address, PDO::PARAM_STR);
    $update_stmt->bindParam(7, $mac_address, PDO::PARAM_STR);
    $update_stmt->bindParam(8, $serial_number, PDO::PARAM_STR);
    $update_stmt->bindParam(9, $model, PDO::PARAM_STR);
    $update_stmt->bindParam(10, $uplink_port, PDO::PARAM_STR);
    $update_stmt->bindParam(11, $switch, PDO::PARAM_STR);
    $update_stmt->bindParam(12, $switch_ip, PDO::PARAM_STR);
    $update_stmt->bindParam(13, $image, PDO::PARAM_STR);
    $update_stmt->bindParam(14, $equipment_id, PDO::PARAM_STR); // Use STR for VARCHAR(36)
    
    if ($update_stmt->execute()) {
        // Use JavaScript redirect since this file is included
        echo "<script>
            alert('Equipment updated successfully!');
            window.location.href = '?page=equipment&success=updated';
        </script>";
        exit();
    } else {
        $error = "Failed to update equipment";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Equipment - WiFi CCTV Advanced</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="card">
                    <div class="card-header">
                        <div class="d-flex justify-content-between align-items-center">
                            <h4 class="mb-0"><i class="fas fa-edit"></i> Edit Equipment</h4>
                            <a href="?page=equipment" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Back to Equipment
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                        <?php endif; ?>
                        
                        <form method="POST" enctype="multipart/form-data">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="type" class="form-label">Type *</label>
                                    <select class="form-select" id="type" name="type" required onchange="toggleCustomType()">
                                        <option value="">Select Type</option>
                                        <option value="Access Point" <?php echo ($equipment['type'] ?? '') === 'Access Point' ? 'selected' : ''; ?>>Access Point</option>
                                        <option value="CCTV" <?php echo ($equipment['type'] ?? '') === 'CCTV' ? 'selected' : ''; ?>>CCTV</option>
                                        <option value="Switch" <?php echo ($equipment['type'] ?? '') === 'Switch' ? 'selected' : ''; ?>>Switch</option>
                                        <option value="Phone" <?php echo ($equipment['type'] ?? '') === 'Phone' ? 'selected' : ''; ?>>IP Phone</option>
                                        <option value="Access Door" <?php echo ($equipment['type'] ?? '') === 'Access Door' ? 'selected' : ''; ?>>Access Door</option>
                                        <option value="Other" <?php echo ($equipment['type'] ?? '') === 'Other' ? 'selected' : ''; ?>>Other</option>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3" id="customTypeDiv" style="display: <?php echo ($equipment['type'] ?? '') === 'Other' ? 'block' : 'none'; ?>;">
                                    <label for="custom_type_name" class="form-label">Custom Type Name *</label>
                                    <input type="text" class="form-control" id="custom_type_name" name="custom_type_name" 
                                           value="<?php echo htmlspecialchars($equipment['custom_type_name'] ?? ''); ?>" 
                                           placeholder="Enter custom equipment type">
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="location" class="form-label">Location *</label>
                                    <input type="text" class="form-control" id="location" name="location" 
                                           value="<?php echo htmlspecialchars($equipment['location'] ?? ''); ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="block" class="form-label">Block</label>
                                    <input type="text" class="form-control" id="block" name="block" 
                                           value="<?php echo htmlspecialchars($equipment['block'] ?? ''); ?>">
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="level" class="form-label">Level</label>
                                    <input type="text" class="form-control" id="level" name="level" 
                                           value="<?php echo htmlspecialchars($equipment['level'] ?? ''); ?>">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="ip_address" class="form-label">IP Address</label>
                                    <input type="text" class="form-control" id="ip_address" name="ip_address" 
                                           value="<?php echo htmlspecialchars($equipment['ip_address'] ?? ''); ?>">
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="mac_address" class="form-label">MAC Address</label>
                                    <input type="text" class="form-control" id="mac_address" name="mac_address" 
                                           value="<?php echo htmlspecialchars($equipment['mac_address'] ?? ''); ?>">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="serial_number" class="form-label">Serial Number</label>
                                    <input type="text" class="form-control" id="serial_number" name="serial_number" 
                                           value="<?php echo htmlspecialchars($equipment['serial_number'] ?? ''); ?>">
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="model" class="form-label">Model</label>
                                    <input type="text" class="form-control" id="model" name="model" 
                                           value="<?php echo htmlspecialchars($equipment['model'] ?? ''); ?>">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="uplink_port" class="form-label">Uplink Port</label>
                                    <input type="text" class="form-control" id="uplink_port" name="uplink_port" 
                                           value="<?php echo htmlspecialchars($equipment['uplink_port'] ?? ''); ?>">
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="switch_name" class="form-label">Switch</label>
                                    <input type="text" class="form-control" id="switch_name" name="switch_name" 
                                           value="<?php echo htmlspecialchars($equipment['switch_name'] ?? ''); ?>">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="switch_ip" class="form-label">Switch IP</label>
                                    <input type="text" class="form-control" id="switch_ip" name="switch_ip" 
                                           value="<?php echo htmlspecialchars($equipment['switch_ip'] ?? ''); ?>">
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="image" class="form-label">Equipment Image</label>
                                <?php if (!empty($equipment['picture_url'])): ?>
                                    <div class="mb-2">
                                        <img src="<?php echo htmlspecialchars($equipment['picture_url']); ?>" 
                                             alt="Current Image" style="max-width: 200px; max-height: 150px; object-fit: cover;">
                                        <br><small class="text-muted">Current image: <?php echo htmlspecialchars($equipment['picture_url']); ?></small>
                                    </div>
                                <?php endif; ?>
                                <input type="file" class="form-control" id="image" name="image" accept="image/*">
                                <small class="text-muted">Leave empty to keep current image. Supported formats: JPG, JPEG, PNG, GIF</small>
                            </div>

                            <div class="d-flex justify-content-end gap-2">
                                <a href="?page=equipment" class="btn btn-secondary">Cancel</a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Update Equipment
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleCustomType() {
            const typeSelect = document.getElementById('type');
            const customTypeDiv = document.getElementById('customTypeDiv');
            const customTypeInput = document.getElementById('custom_type_name');
            
            if (typeSelect.value === 'Other') {
                customTypeDiv.style.display = 'block';
                customTypeInput.required = true;
            } else {
                customTypeDiv.style.display = 'none';
                customTypeInput.required = false;
                customTypeInput.value = '';
            }
        }
        
        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            toggleCustomType();
        });
    </script>
</body>
</html>
