<?php
require_once 'config/database.php';

// Set content type to JSON
header('Content-Type: application/json');

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    // Get equipment by type data and categorize non-standard types as "Other"
    $stmt = $conn->prepare("SELECT type, custom_type_name, COUNT(*) as count FROM equipment GROUP BY type, custom_type_name");
    $stmt->execute();
    $equipment_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Prepare chart data with proper categorization
    $labels = array();
    $data = array();
    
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
    
    // Convert grouped data to arrays for chart
    foreach ($grouped_data as $type_name => $count) {
        $labels[] = $type_name;
        $data[] = (int)$count;
    }
    
    // Return JSON response
    echo json_encode([
        'success' => true,
        'labels' => $labels,
        'data' => $data,
        'title' => 'Equipment Distribution by Type'
    ]);
    
} catch (Exception $e) {
    // Return error response
    echo json_encode([
        'success' => false,
        'error' => 'Failed to load chart data: ' . $e->getMessage()
    ]);
}
?>
