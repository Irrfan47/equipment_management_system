<?php
/**
 * Test file to demonstrate equipment type categorization
 * This shows how the system automatically groups equipment types
 */

require_once 'config/database.php';

echo "<h2>Equipment Type Categorization Test</h2>";

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    // Get all equipment types from database
    $stmt = $conn->prepare("SELECT type, custom_type_name, COUNT(*) as count FROM equipment GROUP BY type, custom_type_name");
    $stmt->execute();
    $equipment_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Raw Database Data:</h3>";
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>Type</th><th>Custom Type Name</th><th>Count</th></tr>";
    foreach ($equipment_data as $item) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($item['type']) . "</td>";
        echo "<td>" . htmlspecialchars($item['custom_type_name'] ?? 'N/A') . "</td>";
        echo "<td>" . $item['count'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Apply the new categorization logic
    echo "<h3>After Categorization:</h3>";
    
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
    
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>Display Name</th><th>Total Count</th><th>Category</th></tr>";
    foreach ($grouped_data as $type_name => $count) {
        $category = ($type_name === 'Other') ? 'Non-Standard Types' : 'Standard Type';
        echo "<tr>";
        echo "<td>" . htmlspecialchars($type_name) . "</td>";
        echo "<td>" . $count . "</td>";
        echo "<td>" . $category . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<h3>Summary:</h3>";
    echo "<ul>";
    echo "<li><strong>Standard Types:</strong> " . implode(', ', $standard_types) . "</li>";
    echo "<li><strong>Phone Type:</strong> Automatically displayed as 'IP Phone'</li>";
    echo "<li><strong>Other Types:</strong> All non-standard types are grouped under 'Other'</li>";
    echo "<li><strong>Total Categories:</strong> " . count($grouped_data) . "</li>";
    echo "</ul>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; }
table { border-collapse: collapse; width: 100%; }
th, td { padding: 8px; text-align: left; border: 1px solid #ddd; }
th { background-color: #f2f2f2; }
h2, h3 { color: #333; }
</style>
