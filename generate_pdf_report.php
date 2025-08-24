<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

require_once 'includes/functions.php';
require_once 'config/database.php';

// Get report parameters
$report_type = $_GET['type'] ?? 'all';
$report_title = $_GET['title'] ?? 'Equipment Report';
$timestamp = $_GET['timestamp'] ?? date('Y-m-d H:i:s');
$report_location = $_GET['location'] ?? '';
$report_block = $_GET['block'] ?? '';
$report_level = $_GET['level'] ?? '';

// Get equipment data based on filters
$database = new Database();
$conn = $database->getConnection();

// Build filter conditions
$where_conditions = [];
$params = [];

if ($report_type !== 'all') {
    $where_conditions[] = "e.type = ?";
    $params[] = $report_type;
}

if (!empty($report_location)) {
    $where_conditions[] = "e.location LIKE ?";
    $params[] = '%' . $report_location . '%';
}

if (!empty($report_block)) {
    $where_conditions[] = "e.block LIKE ?";
    $params[] = '%' . $report_block . '%';
}

if (!empty($report_level)) {
    $where_conditions[] = "e.level LIKE ?";
    $params[] = '%' . $report_level . '%';
}

// Build WHERE clause
$where_clause = '';
if (!empty($where_conditions)) {
    $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
}

// Build the query
$query = "SELECT e.*, u.name as created_by_name 
          FROM equipment e 
          LEFT JOIN user_profiles u ON e.created_by = u.id 
          $where_clause
          ORDER BY e.type, e.location";

$stmt = $conn->prepare($query);

// Bind parameters if any
if (!empty($params)) {
    for ($i = 0; $i < count($params); $i++) {
        $stmt->bindParam($i + 1, $params[$i], PDO::PARAM_STR);
    }
}

$stmt->execute();
$equipment_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

// For now, we'll output HTML content that can be printed or saved as PDF
// Set content type to HTML instead of PDF to avoid browser confusion
header('Content-Type: text/html; charset=utf-8');
header('Content-Disposition: inline; filename="' . $report_title . '.html"');

// Start output buffering
ob_start();

// Generate HTML content for PDF
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($report_title); ?></title>
    <link rel="icon" type="image/jpeg" href="image/logo.jpg">
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            color: #333;
            background-color: white;
        }
        .header {
            text-align: center;
            border-bottom: 3px solid #2563eb;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        .logo {
            width: 200px;
            height: 200px;
            margin: 0 auto 20px;
            display: block;
        }
        .system-name {
            font-size: 24px;
            font-weight: bold;
            color: #2563eb;
            margin-bottom: 10px;
        }
        .report-title {
            font-size: 20px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .report-subtitle {
            font-size: 14px;
            color: #666;
            margin-bottom: 5px;
        }
        .report-info {
            font-size: 12px;
            color: #888;
        }
        .filters-applied {
            margin: 15px 0;
            padding: 10px;
            background-color: #f8fafc;
            border-left: 4px solid #2563eb;
            border-radius: 4px;
        }
        .filter-item {
            display: inline-block;
            margin: 2px 8px 2px 0;
            padding: 4px 8px;
            background-color: #e0e7ff;
            color: #3730a3;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 500;
        }
        .summary-section {
            margin-bottom: 30px;
            padding: 15px;
            background-color: #f8fafc;
            border-radius: 8px;
        }
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }
        .summary-item {
            text-align: center;
            padding: 10px;
            background-color: white;
            border-radius: 6px;
            border: 1px solid #e2e8f0;
        }
        .summary-number {
            font-size: 24px;
            font-weight: bold;
            color: #2563eb;
        }
        .summary-label {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }
        .equipment-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            font-size: 10px;
        }
        .equipment-table th {
            background-color: #2563eb;
            color: white;
            padding: 10px 8px;
            text-align: left;
            border: 2px solid #1d4ed8;
            font-weight: 900 !important;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-family: Arial, Helvetica, sans-serif;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.1);
        }
        .equipment-table td {
            padding: 6px 8px;
            border: 1px solid #e2e8f0;
            vertical-align: top;
        }
        .equipment-table tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .type-badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .type-access-point { background-color: #dbeafe; color: #1e40af; }
        .type-cctv { background-color: #dcfce7; color: #166534; }
        .type-switch { background-color: #fef3c7; color: #92400e; }
        .type-phone { background-color: #f3e8ff; color: #7c3aed; }
        .type-access-door { background-color: #fee2e2; color: #dc2626; }
        .footer {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e2e8f0;
            text-align: center;
            font-size: 10px;
            color: #666;
        }
        .page-break {
            page-break-before: always;
        }
        .print-actions {
            position: fixed;
            top: 20px;
            right: 20px;
            background: white;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            z-index: 1000;
        }
        .print-actions button {
            display: block;
            width: 100%;
            margin-bottom: 10px;
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            transition: background-color 0.2s;
        }
        .print-actions .print-btn {
            background-color: #2563eb;
            color: white;
        }
        .print-actions .print-btn:hover {
            background-color: #1d4ed8;
        }
        .print-actions .download-btn {
            background-color: #10b981;
            color: white;
        }
        .print-actions .download-btn:hover {
            background-color: #059669;
        }
        .print-actions .close-btn {
            background-color: #6b7280;
            color: white;
        }
        .print-actions .close-btn:hover {
            background-color: #4b5563;
        }
        @media print {
            .print-actions {
                display: none;
            }
            body {
                padding: 0;
            }
            .equipment-table th {
                font-weight: 900 !important;
                background-color: #2563eb !important;
                color: white !important;
                -webkit-print-color-adjust: exact;
                color-adjust: exact;
            }
            .equipment-table td {
                border: 1px solid #e2e8f0 !important;
            }
        }
    </style>
</head>
<body>
    <!-- Print Actions -->
    <div class="print-actions">
        <button class="print-btn" onclick="window.print()">
            <i class="fas fa-print"></i> Print Report
        </button>
        <button class="close-btn" onclick="window.close()">
            <i class="fas fa-times"></i> Close
        </button>
    </div>

    <!-- Header Section -->
    <div class="header">
        <img src="image/logo.jpg" alt="AIU Logo" class="logo">
        <div class="system-name">AIU EQUIPMENT MANAGEMENT SYSTEM</div>
        <div class="report-title"><?php echo htmlspecialchars($report_title); ?></div>
        <div class="report-subtitle">Equipment Inventory Report</div>
        <div class="report-info">Generated on: <?php echo date('M d, Y H:i:s', strtotime($timestamp)); ?></div>
        
        <?php if (!empty($where_conditions)): ?>
        <div class="filters-applied">
            <strong>Filters Applied:</strong>
            <?php if ($report_type !== 'all'): ?>
                <span class="filter-item">Type: <?php echo htmlspecialchars($report_type === 'Phone' ? 'IP Phone' : $report_type); ?></span>
            <?php endif; ?>
            <?php if (!empty($report_location)): ?>
                <span class="filter-item">Location: <?php echo htmlspecialchars($report_location); ?></span>
            <?php endif; ?>
            <?php if (!empty($report_block)): ?>
                <span class="filter-item">Block: <?php echo htmlspecialchars($report_block); ?></span>
            <?php endif; ?>
            <?php if (!empty($report_level)): ?>
                <span class="filter-item">Level: <?php echo htmlspecialchars($report_level); ?></span>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Summary Section -->
    <div class="summary-section">
        <h3>Report Summary</h3>
        <div class="summary-grid">
            <div class="summary-item">
                <strong>Total Equipment:</strong> <?php echo count($equipment_list); ?>
            </div>
            <div class="summary-item">
                <strong>Report Type:</strong> <?php echo $report_type === 'all' ? 'All Equipment' : htmlspecialchars($report_type === 'Phone' ? 'IP Phone' : $report_type); ?>
            </div>
            <div class="summary-item">
                <strong>Generated:</strong> <?php echo date('M d, Y H:i:s', strtotime($timestamp)); ?>
            </div>
        </div>
    </div>

    <!-- Equipment Table -->
    <h3 style="margin: 30px 0 15px 0; color: #2563eb;">Equipment Details</h3>
    <table class="equipment-table">
        <thead>
            <tr>
                <th class="equipment-table-header">#</th>
                <th class="equipment-table-header">Type</th>
                <th class="equipment-table-header">Location</th>
                <th class="equipment-table-header">Block</th>
                <th class="equipment-table-header">Level</th>
                <th class="equipment-table-header">IP Address</th>
                <th class="equipment-table-header">MAC Address</th>
                <th class="equipment-table-header">Serial Number</th>
                <th class="equipment-table-header">Model</th>
                <th class="equipment-table-header">Uplink Port</th>
                <th class="equipment-table-header">Switch Name</th>
                <th class="equipment-table-header">Switch IP</th>
                <th class="equipment-table-header">Created By</th>
                <th class="equipment-table-header">Created Date</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($equipment_list as $index => $equipment): ?>
                <tr>
                    <td><?php echo $index + 1; ?></td>
                    <td>
                        <span class="type-badge type-<?php echo strtolower(str_replace(' ', '-', $equipment['type'])); ?>">
                            <?php 
                            // Display custom type name if "Other" is selected, otherwise show the type
                            if ($equipment['type'] === 'Other' && !empty($equipment['custom_type_name'])) {
                                echo htmlspecialchars($equipment['custom_type_name']);
                            } else if ($equipment['type'] === 'Phone') {
                                echo 'IP Phone';
                            } else {
                                echo htmlspecialchars($equipment['type']);
                            }
                            ?>
                        </span>
                    </td>
                    <td><?php echo htmlspecialchars($equipment['location'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($equipment['block'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($equipment['level'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($equipment['ip_address'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($equipment['mac_address'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($equipment['serial_number'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($equipment['model'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($equipment['uplink_port'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($equipment['switch_name'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($equipment['switch_ip'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($equipment['created_by_name'] ?? 'Unknown'); ?></td>
                    <td><?php echo date('M d, Y', strtotime($equipment['created_at'])); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- Footer -->
    <div class="footer">
        <p>This report was generated by the AIU Equipment Management System</p>
        <p>For technical support or questions, please contact the system administrator</p>
        <p>© <?php echo date('Y'); ?> AIU - All rights reserved</p>
    </div>

    <script>
        function printReport() {
            window.print();
        }
        
        // Close the window
        function closeWindow() {
            window.close();
        }
        
        // Auto-focus on the page when it loads
        window.onload = function() {
            // Add Font Awesome icons if not already loaded
            if (!document.querySelector('link[href*="font-awesome"]')) {
                const link = document.createElement('link');
                link.rel = 'stylesheet';
                link.href = 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css';
                document.head.appendChild(link);
            }
        };
    </script>
</body>
</html>
<?php
$html_content = ob_get_clean();

// Output the HTML content
echo $html_content;

// Note: To generate actual PDF files, you would need to install and use a PDF library
// Example with DOMPDF:
// require_once 'vendor/autoload.php';
// use Dompdf\Dompdf;
// $dompdf = new Dompdf();
// $dompdf->loadHtml($html_content);
// $dompdf->setPaper('A4', 'portrait');
// $dompdf->render();
// $dompdf->stream($report_title . '.pdf');
?>
