<?php
// Ensure user variable is available (set by index.php)
if (!isset($user) || !$user) {
    echo '<div class="text-center text-red-600 mt-8"><h2 class="text-2xl">Error</h2><p>User information not available.</p></div>';
    return;
}

$equipment_count = getEquipmentCount();
$user_count = getUserCount();
$equipment_by_type = getEquipmentByType();
$recent_equipment = getRecentEquipment(5);
?>

<div class="space-y-6">
    <div class="flex justify-between items-center">
        <h1 class="text-3xl font-bold text-gray-900">Dashboard</h1>
        <div class="text-sm text-gray-500">
            Last updated: <?php echo date('M d, Y H:i'); ?>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-blue-100 text-blue-600">
                    <i class="fas fa-server text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-600">Total Equipment</p>
                    <p class="text-2xl font-semibold text-gray-900"><?php echo $equipment_count; ?></p>
                </div>
            </div>
        </div>

        <?php if ($user['role'] === 'admin'): ?>
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-green-100 text-green-600">
                    <i class="fas fa-users text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-600">Total Users</p>
                    <p class="text-2xl font-semibold text-gray-900"><?php echo $user_count; ?></p>
                </div>
            </div>
        </div>
        <?php else: ?>
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-red-100 text-red-600">
                    <i class="fas fa-door-open text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-600">Access Doors</p>
                    <p class="text-2xl font-semibold text-gray-900">
                        <?php 
                        $access_door_count = 0;
                        foreach ($equipment_by_type as $type) {
                            if ($type['type'] === 'Access Door') {
                                $access_door_count = $type['count'];
                                break;
                            }
                        }
                        echo $access_door_count;
                        ?>
                    </p>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-yellow-100 text-yellow-600">
                    <i class="fas fa-wifi text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-600">Access Points</p>
                    <p class="text-2xl font-semibold text-gray-900">
                        <?php 
                        $ap_count = 0;
                        foreach ($equipment_by_type as $type) {
                            if ($type['type'] === 'Access Point') {
                                $ap_count = $type['count'];
                                break;
                            }
                        }
                        echo $ap_count;
                        ?>
                    </p>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-purple-100 text-purple-600">
                    <i class="fas fa-video text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-600">CCTV Cameras</p>
                    <p class="text-2xl font-semibold text-gray-900">
                        <?php 
                        $cctv_count = 0;
                        foreach ($equipment_by_type as $type) {
                            if ($type['type'] === 'CCTV') {
                                $cctv_count = $type['count'];
                                break;
                            }
                        }
                        echo $cctv_count;
                        ?>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Equipment by Type Chart -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Equipment by Type</h3>

            <div id="chartContainer">
                <?php
                // Include the dashboard builder
                include("inc/dashboard_dist.php");
                
                // Configure chart #1 for equipment by type
                $data = new dashboardbuilder(); 
                $data->type = "pie";
                $data->source = "Database"; 
                $data->rdbms = "mysql";
                $data->servername = "";
                $data->username = "";
                $data->password = "";
                $data->dbname = "";
                $data->xaxisSQL[0] = "SELECT type, COUNT(*) as count FROM equipment GROUP BY type";
                $data->xaxisCol[0] = "type";
                $data->yaxisSQL[0] = "SELECT type, COUNT(*) as count FROM equipment GROUP BY type";
                $data->yaxisCol[0] = "count";
                $data->name = "equipmentchart";
                $data->title = "Equipment Distribution by Type";
                $data->orientation = "";
                $data->xaxistitle = "Equipment Type";
                $data->yaxistitle = "Count";
                $result[0] = $data->result();
                
                echo $result[0];
                ?>
            </div>
        </div>

        <!-- Recent Equipment -->
        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Recent Equipment</h3>
            <div class="space-y-3">
                <?php foreach ($recent_equipment as $equipment): ?>
                    <div class="flex justify-between items-center p-3 bg-gray-50 rounded">
                        <div>
                            <p class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($equipment['location']); ?></p>
                            <p class="text-xs text-gray-500">
                                <?php 
                                // Display equipment type (already processed by backend)
                                if ($equipment['type'] === 'Phone') {
                                    echo 'IP Phone';
                                } else {
                                    echo htmlspecialchars($equipment['type']);
                                }
                                ?> • Added by <?php echo htmlspecialchars($equipment['created_by_name'] ?? 'Unknown'); ?>
                            </p>
                        </div>
                        <span class="text-xs text-gray-400"><?php echo formatDate($equipment['created_at']); ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="bg-white rounded-lg shadow p-6">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">Quick Actions</h3>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <?php if ($user['role'] !== 'user'): ?>
            <a href="?page=equipment&action=add" class="flex items-center p-4 border border-gray-200 rounded-lg hover:bg-gray-50 transition-colors">
                <div class="p-2 bg-blue-100 rounded-lg text-blue-600 mr-3">
                    <i class="fas fa-plus"></i>
                </div>
                <div>
                    <p class="font-medium text-gray-900">Add Equipment</p>
                    <p class="text-sm text-gray-500">Register new network equipment</p>
                </div>
            </a>
            <?php endif; ?>

            <?php if ($user['role'] === 'admin'): ?>
            <a href="?page=users&action=add" class="flex items-center p-4 border border-gray-200 rounded-lg hover:bg-gray-50 transition-colors">
                <div class="p-2 bg-green-100 rounded-lg text-green-600 mr-3">
                    <i class="fas fa-user-plus"></i>
                </div>
                <div>
                    <p class="font-medium text-gray-900">Add User</p>
                    <p class="text-sm text-gray-500">Create new user account</p>
                </div>
            </a>
            <?php endif; ?>

            <a href="?page=reports" class="flex items-center p-4 border border-gray-200 rounded-lg hover:bg-gray-50 transition-colors">
                <div class="p-2 bg-purple-100 rounded-lg text-purple-600 mr-3">
                    <i class="fas fa-chart-bar"></i>
                </div>
                <div>
                    <p class="font-medium text-gray-900">View Reports</p>
                    <p class="text-sm text-gray-500">System analytics and reports</p>
                </div>
            </a>
        </div>
    </div>
</div>


