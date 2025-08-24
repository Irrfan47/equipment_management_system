<?php
// This file is included from the main application, so session and includes are already handled

// Get database connection

// Handle add equipment action
if (isset($_GET['action']) && $_GET['action'] === 'add') {
    include __DIR__ . '/add_equipment.php';
    return;
}

$database = new Database();
$conn = $database->getConnection();

// Pagination settings
$records_per_page = 15; // Changed from 20 to 15
$page = isset($_GET['p']) ? (int)$_GET['p'] : 1;
$offset = ($page - 1) * $records_per_page;

// Build filter conditions
$where_conditions = [];
$params = [];
$param_count = 0;

if (!empty($_GET['type'])) {
    $where_conditions[] = "type = ?";
    $params[] = $_GET['type'];
    $param_count++;
}

if (!empty($_GET['location'])) {
    $where_conditions[] = "location LIKE ?";
    $params[] = '%' . $_GET['location'] . '%';
    $param_count++;
}

if (!empty($_GET['block'])) {
    $where_conditions[] = "block LIKE ?";
    $params[] = '%' . $_GET['block'] . '%';
    $param_count++;
}

if (!empty($_GET['level'])) {
    $where_conditions[] = "level LIKE ?";
    $params[] = '%' . $_GET['level'] . '%';
    $param_count++;
}

// Build WHERE clause
$where_clause = '';
if (!empty($where_conditions)) {
    $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
}

// Get total count for pagination with filters
$count_query = "SELECT COUNT(*) as total FROM equipment " . $where_clause;
$count_stmt = $conn->prepare($count_query);

if (!empty($params)) {
    for ($i = 0; $i < count($params); $i++) {
        $count_stmt->bindParam($i + 1, $params[$i], PDO::PARAM_STR);
    }
}
$count_stmt->execute();
$total_records = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total_records / $records_per_page);

// Get equipment data with pagination and filters - use proper ordering for VARCHAR IDs
$query = "SELECT * FROM equipment " . $where_clause . " ORDER BY created_at DESC LIMIT $offset, $records_per_page";
$stmt = $conn->prepare($query);

if (!empty($params)) {
    for ($i = 0; $i < count($params); $i++) {
        $stmt->bindParam($i + 1, $params[$i], PDO::PARAM_STR);
    }
}
$stmt->execute();

$equipment_list = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $equipment_list[] = $row;
}
?>

<style>
    .equipment-table-container {
        overflow-x: auto;
        max-width: 100%;
    }
    
    .equipment-table {
        width: 100%;
        font-size: 0.75rem;
        table-layout: fixed;
    }
    
    .equipment-table th,
    .equipment-table td {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        padding: 0.5rem 0.25rem;
    }
    
    .col-id { width: 3%; padding-left: 1rem !important; }
    .col-type { width: 8%; }
    .col-location { width: 8%; }
    .col-block { width: 7%; }
    .col-level { width: 5%; }
    .col-ip { width: 10%; }
    .col-mac { width: 12%; }
    .col-serial { width: 10%; }
    .col-model { width: 8%; }
    .col-uplink { width: 8%; }
    .col-switch { width: 8%; }
    .col-switch-ip { width: 10%; }
    .col-image { width: 5%; }
    .col-actions { width: 8%; }
    
    .actions-column {
        width: 8%;
    }
    
    .compact-button {
        font-size: 0.65rem;
        padding: 0.2rem 0.4rem;
        margin: 0.1rem 0;
        width: 100%;
        text-align: center;
    }
    
    .compact-button i {
        font-size: 0.6rem;
    }
</style>

<div class="space-y-6">
    <div class="flex justify-between items-center">
        <h1 class="text-3xl font-bold text-gray-900">Equipment Management</h1>
        <?php if ($user['role'] !== 'user'): ?>
        <a href="?page=equipment&action=add" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-md flex items-center">
            <i class="fas fa-plus mr-2"></i>Add Equipment
        </a>
        <?php endif; ?>
    </div>
    
    <?php if ($user['role'] === 'user'): ?>
    <div class="bg-blue-50 border border-blue-200 rounded-md p-4">
        <div class="flex items-center">
            <i class="fas fa-info-circle text-blue-600 mr-2"></i>
            <span class="text-sm text-blue-800">
                <strong>Note:</strong> As a regular user, you can view equipment details and add remarks. 
                Equipment management (add, edit, delete) is restricted to administrators.
            </span>
        </div>
    </div>
    <?php endif; ?>

    <?php if (isset($_GET['success'])): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
                         <?php
             switch ($_GET['success']) {
                 case '1': echo 'Remark added successfully!'; break;
                 case 'added': echo 'Equipment added successfully!'; break;
                 case 'updated': echo 'Equipment updated successfully!'; break;
                 case 'deleted': echo 'Equipment deleted successfully!'; break;
             }
             ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($error)): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <!-- Equipment List -->
    <div class="bg-white rounded-lg shadow overflow-hidden">
        <!-- Search and Filter Section -->
        <div class="p-6 border-b border-gray-200">
            <form id="filterForm" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                <div>
                    <label for="filterType" class="block text-sm font-medium text-gray-700 mb-2">Type</label>
                    <select id="filterType" name="type" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">All Types</option>
                        <option value="Access Point">Access Point</option>
                        <option value="CCTV">CCTV</option>
                        <option value="Switch">Switch</option>
                        <option value="Phone">IP Phone</option>
                        <option value="Access Door">Access Door</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                
                <div>
                    <label for="filterLocation" class="block text-sm font-medium text-gray-700 mb-2">Location</label>
                    <input type="text" id="filterLocation" name="location" placeholder="Search location..." 
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                
                <div>
                    <label for="filterBlock" class="block text-sm font-medium text-gray-700 mb-2">Block</label>
                    <input type="text" id="filterBlock" name="block" placeholder="Search block..." 
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                
                <div>
                    <label for="filterLevel" class="block text-sm font-medium text-gray-700 mb-2">Level</label>
                    <input type="text" id="filterLevel" name="level" placeholder="Search level..." 
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                
                <div class="md:col-span-4 flex justify-end space-x-3">
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-md flex items-center transition-colors duration-200">
                        <i class="fas fa-search mr-2"></i>Filter
                    </button>
                    <button type="button" onclick="clearFilters()" class="bg-gray-500 hover:bg-gray-600 text-white px-6 py-2 rounded-md flex items-center transition-colors duration-200">
                        <i class="fas fa-times mr-2"></i>Clear
                    </button>
                </div>
            </form>
            
            <!-- Filter Status and Results Summary -->
            <?php if (!empty($_GET['type']) || !empty($_GET['location']) || !empty($_GET['block']) || !empty($_GET['level'])): ?>
                <div class="mt-4 p-3 bg-blue-50 border border-blue-200 rounded-md">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center space-x-2">
                            <i class="fas fa-filter text-blue-600"></i>
                            <span class="text-sm font-medium text-blue-800">Active Filters:</span>
                            <?php if (!empty($_GET['type'])): ?>
                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                    Type: <?php echo htmlspecialchars($_GET['type']); ?>
                                </span>
                            <?php endif; ?>
                            <?php if (!empty($_GET['location'])): ?>
                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                    Location: <?php echo htmlspecialchars($_GET['location']); ?>
                                </span>
                            <?php endif; ?>
                            <?php if (!empty($_GET['block'])): ?>
                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                    Block: <?php echo htmlspecialchars($_GET['block']); ?>
                                </span>
                            <?php endif; ?>
                            <?php if (!empty($_GET['level'])): ?>
                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                    Level: <?php echo htmlspecialchars($_GET['level']); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <span class="text-sm text-blue-600">
                            <?php echo $total_records; ?> result<?php echo $total_records != 1 ? 's' : ''; ?> found
                        </span>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="equipment-table-container">
            <table class="equipment-table min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="col-id px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">#</th>
                        <th class="col-type px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                        <th class="col-location px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Location</th>
                        <th class="col-block px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Block</th>
                        <th class="col-level px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Level</th>
                        <th class="col-ip px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">IP Address</th>
                        <th class="col-mac px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">MAC Address</th>
                        <th class="col-serial px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Serial Number</th>
                        <th class="col-model px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Model</th>
                        <th class="col-uplink px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Uplink Port</th>
                        <th class="col-switch px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Switch</th>
                        <th class="col-switch-ip px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Switch IP</th>
                        <th class="col-image px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Image</th>
                        <th class="col-actions px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider actions-column">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php if (empty($equipment_list)): ?>
                        <tr>
                            <td colspan="12" class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 text-center">No equipment found</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($equipment_list as $index => $equipment): ?>
                            <tr>
                                <td class="col-id px-3 py-2 whitespace-nowrap text-xs text-gray-900"><?php echo $offset + $index + 1; ?></td>
                                <td class="col-type px-3 py-2 whitespace-nowrap">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">
                                        <?php 
                                        // Display custom type name if "Other" is selected, otherwise show the type
                                        if ($equipment['type'] === 'Other' && !empty($equipment['custom_type_name'])) {
                                            echo htmlspecialchars($equipment['custom_type_name']);
                                        } else if ($equipment['type'] === 'Phone') {
                                            echo 'IP Phone';
                                        } else {
                                            echo htmlspecialchars($equipment['type'] ?? '');
                                        }
                                        ?>
                                    </span>
                                </td>
                                <td class="col-location px-3 py-2 whitespace-nowrap text-xs text-gray-900"><?php echo htmlspecialchars($equipment['location'] ?? ''); ?></td>
                                <td class="col-block px-3 py-2 whitespace-nowrap text-xs text-gray-900"><?php echo htmlspecialchars($equipment['block'] ?? ''); ?></td>
                                <td class="col-level px-3 py-2 whitespace-nowrap text-xs text-gray-900"><?php echo htmlspecialchars($equipment['level'] ?? ''); ?></td>
                                <td class="col-ip px-3 py-2 whitespace-nowrap text-xs text-gray-900"><?php echo htmlspecialchars($equipment['ip_address'] ?? ''); ?></td>
                                <td class="col-mac px-3 py-2 whitespace-nowrap text-xs text-gray-900"><?php echo htmlspecialchars($equipment['mac_address'] ?? ''); ?></td>
                                <td class="col-serial px-3 py-2 whitespace-nowrap text-xs text-gray-900"><?php echo htmlspecialchars($equipment['serial_number'] ?? ''); ?></td>
                                <td class="col-model px-3 py-2 whitespace-nowrap text-xs text-gray-900"><?php echo htmlspecialchars($equipment['model'] ?? ''); ?></td>
                                <td class="col-uplink px-3 py-2 whitespace-nowrap text-xs text-gray-900"><?php echo htmlspecialchars($equipment['uplink_port'] ?? ''); ?></td>
                                <td class="col-switch px-3 py-2 whitespace-nowrap text-xs text-gray-900"><?php echo htmlspecialchars($equipment['switch_name'] ?? ''); ?></td>
                                <td class="col-switch-ip px-3 py-2 whitespace-nowrap text-xs text-gray-900"><?php echo htmlspecialchars($equipment['switch_ip'] ?? ''); ?></td>
                                <td class="px-3 py-2 whitespace-nowrap">
                                    <?php if (!empty($equipment['picture_url'])): ?>
                                        <button onclick="openImageModal('<?php echo htmlspecialchars($equipment['picture_url']); ?>', '<?php 
                                                if ($equipment['type'] === 'Other' && !empty($equipment['custom_type_name'])) {
                                                    echo htmlspecialchars($equipment['custom_type_name']);
                                                } else if ($equipment['type'] === 'Phone') {
                                                    echo 'IP Phone';
                                                } else {
                                                    echo htmlspecialchars($equipment['type'] ?? 'Equipment');
                                                }
                                             ?>')" 
                                                class="compact-button bg-blue-600 hover:bg-blue-700 text-white rounded transition-colors duration-200">
                                            <i class="fas fa-image mr-1"></i>Image
                                        </button>
                                    <?php else: ?>
                                        <span class="text-gray-400 text-xs">No Image</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-3 py-2 whitespace-nowrap text-xs font-medium actions-column">
                                    <div class="flex flex-col space-y-1">
                                        <button onclick="openRemarkModal('<?php echo htmlspecialchars($equipment['id']); ?>')" 
                                                class="compact-button text-blue-600 hover:text-blue-900 bg-blue-100 hover:bg-blue-200 rounded">
                                            <i class="fas fa-comment mr-1"></i>Remark
                                        </button>
                                        <?php if ($user['role'] !== 'user'): ?>
                                        <a href="?page=edit_equipment&id=<?php echo htmlspecialchars($equipment['id']); ?>" 
                                           class="compact-button text-yellow-600 hover:text-yellow-900 bg-yellow-100 hover:bg-yellow-200 rounded">
                                            <i class="fas fa-edit mr-1"></i>Edit
                                        </a>
                                        <button onclick="deleteEquipment('<?php echo htmlspecialchars($equipment['id']); ?>')" 
                                                class="compact-button text-red-600 hover:text-red-900 bg-red-100 hover:bg-red-200 rounded">
                                            <i class="fas fa-trash mr-1"></i>Delete
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                    <!-- Debug: Equipment ID: <?php echo htmlspecialchars($equipment['id']); ?> -->
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <div class="bg-white px-4 py-3 flex items-center justify-between border-t border-gray-200 sm:px-6">
                <div class="flex-1 flex justify-between sm:hidden">
                    <?php if ($page > 1): ?>
                        <a href="?page=equipment&p=<?php echo $page - 1; ?><?php echo !empty($_GET['type']) ? '&type=' . urlencode($_GET['type']) : ''; ?><?php echo !empty($_GET['location']) ? '&location=' . urlencode($_GET['location']) : ''; ?><?php echo !empty($_GET['block']) ? '&block=' . urlencode($_GET['block']) : ''; ?><?php echo !empty($_GET['level']) ? '&level=' . urlencode($_GET['level']) : ''; ?>" 
                           class="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                            Previous
                        </a>
                    <?php endif; ?>
                    <?php if ($page < $total_pages): ?>
                        <a href="?page=equipment&p=<?php echo $page + 1; ?><?php echo !empty($_GET['type']) ? '&type=' . urlencode($_GET['type']) : ''; ?><?php echo !empty($_GET['location']) ? '&location=' . urlencode($_GET['location']) : ''; ?><?php echo !empty($_GET['block']) ? '&block=' . urlencode($_GET['block']) : ''; ?><?php echo !empty($_GET['level']) ? '&level=' . urlencode($_GET['level']) : ''; ?>" 
                           class="ml-3 relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                            Next
                        </a>
                    <?php endif; ?>
                </div>
                <div class="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between">
                    <div>
                        <p class="text-sm text-gray-700">
                            Showing <span class="font-medium"><?php echo $offset + 1; ?></span> to 
                            <span class="font-medium"><?php echo min($offset + $records_per_page, $total_records); ?></span> of 
                            <span class="font-medium"><?php echo $total_records; ?></span> results
                        </p>
                    </div>
                    <div>
                        <nav class="relative z-0 inline-flex rounded-md shadow-sm -space-x-px" aria-label="Pagination">
                            <?php if ($page > 1): ?>
                                <a href="?page=equipment&p=<?php echo $page - 1; ?><?php echo !empty($_GET['type']) ? '&type=' . urlencode($_GET['type']) : ''; ?><?php echo !empty($_GET['location']) ? '&location=' . urlencode($_GET['location']) : ''; ?><?php echo !empty($_GET['block']) ? '&block=' . urlencode($_GET['block']) : ''; ?><?php echo !empty($_GET['level']) ? '&level=' . urlencode($_GET['level']) : ''; ?>" 
                                   class="relative inline-flex items-center px-2 py-2 rounded-l-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50">
                                    <span class="sr-only">Previous</span>
                                    <i class="fas fa-chevron-left"></i>
                                </a>
                            <?php endif; ?>
                            
                            <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                <a href="?page=equipment&p=<?php echo $i; ?><?php echo !empty($_GET['type']) ? '&type=' . urlencode($_GET['type']) : ''; ?><?php echo !empty($_GET['location']) ? '&location=' . urlencode($_GET['location']) : ''; ?><?php echo !empty($_GET['block']) ? '&block=' . urlencode($_GET['block']) : ''; ?><?php echo !empty($_GET['level']) ? '&level=' . urlencode($_GET['level']) : ''; ?>" 
                                   class="relative inline-flex items-center px-4 py-2 border text-sm font-medium <?php echo $i == $page ? 'z-10 bg-blue-50 border-blue-500 text-blue-600' : 'bg-white border-gray-300 text-gray-500 hover:bg-gray-50'; ?>">
                                    <?php echo $i; ?>
                                </a>
                            <?php endfor; ?>
                            
                            <?php if ($page < $total_pages): ?>
                                <a href="?page=equipment&p=<?php echo $page + 1; ?><?php echo !empty($_GET['type']) ? '&type=' . urlencode($_GET['type']) : ''; ?><?php echo !empty($_GET['location']) ? '&location=' . urlencode($_GET['location']) : ''; ?><?php echo !empty($_GET['block']) ? '&block=' . urlencode($_GET['block']) : ''; ?><?php echo !empty($_GET['level']) ? '&level=' . urlencode($_GET['level']) : ''; ?>" 
                                   class="relative inline-flex items-center px-2 py-2 rounded-r-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50">
                                    <span class="sr-only">Next</span>
                                    <i class="fas fa-chevron-right"></i>
                                </a>
                            <?php endif; ?>
                        </nav>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Remark Modal -->
<div id="remarkModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="mt-3">
            <h3 class="text-lg font-medium text-gray-900 mb-4">Equipment Remarks</h3>
            
            <form id="remarkForm" onsubmit="submitRemark(event)">
                <input type="hidden" name="equipment_id" id="remarkEquipmentId">
                <div class="mb-4">
                    <label for="remark_text" class="block text-sm font-medium text-gray-700 mb-2">Add New Remark</label>
                    <textarea name="remark_text" id="remark_text" rows="3" required 
                              class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                </div>
                <button type="submit" name="add_remark" 
                        class="w-full bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    Add Remark
                </button>
            </form>
            
            <hr class="my-4">
            
            <h6 class="text-sm font-medium text-gray-900 mb-2">Existing Remarks</h6>
            <div id="existingRemarks" class="max-h-40 overflow-y-auto">
                <!-- Remarks will be loaded here -->
            </div>
            
            <div class="mt-4 flex justify-end">
                <button onclick="closeRemarkModal()" 
                        class="bg-gray-500 text-white px-4 py-2 rounded-md hover:bg-gray-600 focus:outline-none focus:ring-2 focus:ring-gray-500">
                    Close
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Image Modal -->
<div id="imageModal" class="fixed inset-0 bg-black bg-opacity-75 overflow-y-auto h-full w-full hidden z-50 flex items-center justify-center transition-all duration-300 ease-in-out">
    <div class="relative mx-auto p-6 border-0 shadow-2xl rounded-lg bg-white max-w-4xl max-h-full transform transition-all duration-300 ease-in-out scale-95 opacity-0" id="imageModalContent">
        <div class="flex flex-col">
            <!-- Header -->
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-semibold text-gray-900" id="imageModalTitle">Equipment Image</h3>
                <button onclick="closeImageModal()" 
                        class="text-gray-400 hover:text-gray-600 text-2xl font-bold leading-none focus:outline-none transition-colors duration-200">
                    <span>&times;</span>
                </button>
            </div>
            
            <!-- Image Container -->
            <div class="flex justify-center items-center">
                <img id="modalImage" class="max-w-full max-h-[70vh] object-contain rounded-lg shadow-lg transition-all duration-300" 
                     src="" alt="Equipment Image">
            </div>
            
            <!-- Footer -->
            <div class="mt-6 flex justify-end">
                <button onclick="closeImageModal()" 
                        class="bg-gray-600 hover:bg-gray-700 text-white px-6 py-2 rounded-md transition-colors duration-200 focus:outline-none focus:ring-2 focus:ring-gray-500">
                    Close
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function openRemarkModal(equipmentId) {
    document.getElementById('remarkEquipmentId').value = equipmentId;
    loadExistingRemarks(equipmentId);
    document.getElementById('remarkModal').classList.remove('hidden');
}

function closeRemarkModal() {
    document.getElementById('remarkModal').classList.add('hidden');
}

function loadExistingRemarks(equipmentId) {
    console.log('Loading remarks for equipment ID:', equipmentId);
    
    // Use the correct path for the AJAX call - from root directory
    fetch('get_remarks.php?equipment_id=' + equipmentId)
        .then(response => {
            console.log('Response status:', response.status);
            if (!response.ok) {
                throw new Error('Network response was not ok: ' + response.status);
            }
            return response.json();
        })
        .then(data => {
            console.log('Remarks data received:', data);
            const remarksContainer = document.getElementById('existingRemarks');
            if (data.length === 0) {
                remarksContainer.innerHTML = '<p class="text-gray-500 text-sm">No remarks found</p>';
                return;
            }
            
            let remarksHtml = '';
            data.forEach(remark => {
                const date = new Date(remark.created_at).toLocaleString();
                remarksHtml += `
                    <div class="border rounded p-3 mb-2">
                        <div class="flex justify-between">
                            <strong class="text-sm">${remark.username}</strong>
                            <small class="text-gray-500">${date}</small>
                        </div>
                        <p class="text-sm mt-1">${remark.remark}</p>
                    </div>
                `;
            });
            remarksContainer.innerHTML = remarksHtml;
        })
        .catch(error => {
            console.error('Error loading remarks:', error);
            document.getElementById('existingRemarks').innerHTML = '<p class="text-red-500 text-sm">Error loading remarks: ' + error.message + '</p>';
        });
}

function submitRemark(event) {
    event.preventDefault(); // Prevent default form submission

    const equipmentId = document.getElementById('remarkEquipmentId').value;
    const remarkText = document.getElementById('remark_text').value;

    if (!equipmentId || !remarkText) {
        showNotification('Equipment ID and remark text are required.', 'error');
        return;
    }

    // Show loading state
    const submitButton = event.target.querySelector('button[type="submit"]');
    const originalText = submitButton.innerHTML;
    submitButton.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Adding...';
    submitButton.disabled = true;

    fetch('add_remark.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ equipment_id: equipmentId, remark_text: remarkText })
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Network response was not ok: ' + response.status);
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            showNotification('Remark added successfully!', 'success');
            loadExistingRemarks(equipmentId); // Reload remarks to show the new one
            document.getElementById('remark_text').value = ''; // Clear the textarea
        } else {
            showNotification('Failed to add remark: ' + data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error submitting remark:', error);
        showNotification('Error submitting remark: ' + error.message, 'error');
    })
    .finally(() => {
        // Restore button state
        submitButton.innerHTML = originalText;
        submitButton.disabled = false;
    });
}

function showNotification(message, type = 'info') {
    // Remove existing notification if any
    const existingNotification = document.querySelector('.notification');
    if (existingNotification) {
        existingNotification.remove();
    }

    // Create notification element
    const notification = document.createElement('div');
    notification.className = `notification fixed top-4 right-4 z-50 px-6 py-3 rounded-md shadow-lg transition-all duration-300 transform translate-x-full`;
    
    // Set colors based on type
    switch (type) {
        case 'success':
            notification.className += ' bg-green-500 text-white';
            break;
        case 'error':
            notification.className += ' bg-red-500 text-white';
            break;
        default:
            notification.className += ' bg-blue-500 text-white';
    }
    
    notification.innerHTML = `
        <div class="flex items-center">
            <span class="mr-2">
                ${type === 'success' ? '<i class="fas fa-check-circle"></i>' : 
                  type === 'error' ? '<i class="fas fa-exclamation-circle"></i>' : 
                  '<i class="fas fa-info-circle"></i>'}
            </span>
            ${message}
        </div>
    `;
    
    // Add to page
    document.body.appendChild(notification);
    
    // Animate in
    setTimeout(() => {
        notification.classList.remove('translate-x-full');
    }, 100);
    
    // Auto remove after 3 seconds
    setTimeout(() => {
        notification.classList.add('translate-x-full');
        setTimeout(() => {
            if (notification.parentNode) {
                notification.remove();
            }
        }, 300);
    }, 3000);
}

function openImageModal(imagePath, title) {
    document.getElementById('imageModalTitle').textContent = title;
    document.getElementById('imageModal').classList.remove('hidden');
    
    // Prevent body scroll when modal is open
    document.body.style.overflow = 'hidden';
    
    // Add event listeners for better UX
    document.addEventListener('keydown', handleImageModalKeydown);
    document.getElementById('imageModal').addEventListener('click', handleImageModalClick);
    
    // Show loading state
    const modalImage = document.getElementById('modalImage');
    modalImage.style.opacity = '0.5';
    modalImage.style.filter = 'blur(2px)';
    
    // Load image with error handling
    const img = new Image();
    img.onload = function() {
        modalImage.src = imagePath;
        modalImage.style.opacity = '1';
        modalImage.style.filter = 'none';
        
        // Animate the modal in
        const imageModalContent = document.getElementById('imageModalContent');
        imageModalContent.classList.remove('scale-95', 'opacity-0');
        imageModalContent.classList.add('scale-100', 'opacity-100');
    };
    img.onerror = function() {
        modalImage.src = 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAwIiBoZWlnaHQ9IjIwMCIgdmlld0JveD0iMCAwIDIwMCAyMDAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CjxyZWN0IHdpZHRoPSIyMDAiIGhlaWdodD0iMjAwIiBmaWxsPSIjRjNGNEY2Ii8+CjxwYXRoIGQ9Ik0xMDAgMTEwQzExMC41NTIgMTEwIDExOSAxMDEuNTUyIDExOSA5MUMxMTkgODAuNDQ4IDExMC41NTIgNzIgMTAwIDcyQzg5LjQ0OCA3MiA4MSA4MC40NDggODEgOTFDODEgMTAxLjU1MiA4OS40NDggMTEwIDEwMCAxMTBaIiBmaWxsPSIjOUI5QkEwIi8+CjxwYXRoIGQ9Ik0xMDAgMTI4QzExMC41NTIgMTI4IDExOSAxMTkuNTUyIDExOSAxMDlDMTE5IDk4LjQ0OCAxMTAuNTUyIDkwIDEwMCA5MEM4OS40NDggOTAgODEgOTguNDQ4IDgxIDEwOUM4MSAxMTkuNTUyIDg5LjQ0OCAxMjggMTAwIDEyOFoiIGZpbGw9IiM5QjlBQTAiLz4KPHN2Zz4K';
        modalImage.style.opacity = '1';
        modalImage.style.filter = 'none';
        document.getElementById('imageModalTitle').textContent = 'Image Not Found';
        
        // Animate the modal in
        const imageModalContent = document.getElementById('imageModalContent');
        imageModalContent.classList.remove('scale-95', 'opacity-0');
        imageModalContent.classList.add('scale-100', 'opacity-100');
    };
    img.src = imagePath;
}

function closeImageModal() {
    document.getElementById('imageModal').classList.add('hidden');
    
    // Restore body scroll
    document.body.style.overflow = 'auto';
    
    // Remove event listeners
    document.removeEventListener('keydown', handleImageModalKeydown);
    document.getElementById('imageModal').removeEventListener('click', handleImageModalClick);

    // Animate the modal out
    const imageModalContent = document.getElementById('imageModalContent');
    imageModalContent.classList.remove('scale-100', 'opacity-100');
    imageModalContent.classList.add('scale-95', 'opacity-0');
}

function handleImageModalKeydown(event) {
    if (event.key === 'Escape') {
        closeImageModal();
    }
}

function handleImageModalClick(event) {
    // Close modal if clicking on the backdrop (not on the modal content)
    if (event.target.id === 'imageModal') {
        closeImageModal();
    }
}

function deleteEquipment(equipmentId) {
    if (confirm('Are you sure you want to delete this equipment? This action cannot be undone.')) {
        fetch('delete_equipment.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ equipment_id: equipmentId })
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error deleting equipment: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error deleting equipment');
        });
    }
}

// Filter functionality
function clearFilters() {
    document.getElementById('filterType').value = '';
    document.getElementById('filterLocation').value = '';
    document.getElementById('filterBlock').value = '';
    document.getElementById('filterLevel').value = '';
    
    // Redirect to first page without filters
    window.location.href = '?page=equipment';
}

// Handle filter form submission
document.addEventListener('DOMContentLoaded', function() {
    const filterForm = document.getElementById('filterForm');
    if (filterForm) {
        filterForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(filterForm);
            const params = new URLSearchParams();
            
            // Add non-empty filter values
            for (let [key, value] of formData.entries()) {
                if (value.trim() !== '') {
                    params.append(key, value.trim());
                }
            }
            
            // Add page parameter
            params.append('page', 'equipment');
            
            // Redirect with filters
            window.location.href = '?' + params.toString();
        });
    }
    
    // Set current filter values from URL parameters
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('type')) {
        document.getElementById('filterType').value = urlParams.get('type');
    }
    if (urlParams.get('location')) {
        document.getElementById('filterLocation').value = urlParams.get('location');
    }
    if (urlParams.get('block')) {
        document.getElementById('filterBlock').value = urlParams.get('block');
    }
    if (urlParams.get('level')) {
        document.getElementById('filterLevel').value = urlParams.get('level');
    }
});
</script>
