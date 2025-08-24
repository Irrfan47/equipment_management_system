<?php
/**
 * DashboardBuilder
 *
 * @author Diginix Technologies www.diginixtech.com
 * Support  - http://www.dashboardbuilder.net
 * @copyright (C) 2018 Dashboardbuilder.net
 * @version 2.1.7
 * @license: license.txt
 */

class dashboardbuilder {
    public $type;
    public $source;
    public $rdbms;
    public $servername;
    public $username;
    public $password;
    public $dbname;
    public $xaxisSQL = array();
    public $xaxisCol = array();
    public $yaxisSQL = array();
    public $yaxisCol = array();
    public $name;
    public $title;
    public $orientation;
    public $xaxistitle;
    public $yaxistitle;
    
    public function result() {
        if ($this->source == "Database") {
            return $this->getDatabaseChart();
        }
        return "Invalid source";
    }
    
    private function getDatabaseChart() {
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
        $colors = array('#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF', '#FF9F40');
        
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
            $data[] = $count;
        }
        
        // Generate unique chart ID
        $chart_id = 'chart_' . uniqid();
        
        // Create HTML output with Chart.js
        $html = '<div class="chart-container" style="position: relative; height:300px; width:100%;">';
        $html .= '<canvas id="' . $chart_id . '"></canvas>';
        $html .= '</div>';
        
        // Add JavaScript for Chart.js
        $html .= '<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>';
        $html .= '<script>';
        $html .= 'document.addEventListener("DOMContentLoaded", function() {';
        $html .= '    var ctx = document.getElementById("' . $chart_id . '").getContext("2d");';
        $html .= '    var myChart = new Chart(ctx, {';
        $html .= '        type: "' . $this->type . '",';
        $html .= '        data: {';
        $html .= '            labels: ' . json_encode($labels) . ',';
        $html .= '            datasets: [{';
        $html .= '                label: "Equipment Count",';
        $html .= '                data: ' . json_encode($data) . ',';
        $html .= '                backgroundColor: ' . json_encode(array_slice($colors, 0, count($data))) . ',';
        $html .= '                borderColor: ' . json_encode(array_slice($colors, 0, count($data))) . ',';
        $html .= '                borderWidth: 2';
        $html .= '            }]';
        $html .= '        },';
        $html .= '        options: {';
        $html .= '            responsive: true,';
        $html .= '            maintainAspectRatio: false,';
        $html .= '            plugins: {';
        $html .= '                title: {';
        $html .= '                    display: true,';
        $html .= '                    text: "' . $this->title . '",';
        $html .= '                    font: { size: 16 }';
        $html .= '                },';
        $html .= '                legend: {';
        $html .= '                    position: "bottom"';
        $html .= '                }';
        $html .= '            },';
        $html .= '            scales: {';
        $html .= '            }';
        $html .= '        }';
        $html .= '    });';
        $html .= '});';
        $html .= '</script>';
        
        return $html;
        } catch (Exception $e) {
            return '<div class="text-red-600 p-4">Error loading chart: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    }
}
?>
