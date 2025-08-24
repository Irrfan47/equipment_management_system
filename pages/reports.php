<?php
$equipment_count = getEquipmentCount();
$user_count = getUserCount();
$equipment_by_type = getEquipmentByType();
$recent_equipment = getRecentEquipment(5);
?>

<div class="space-y-6">
    <div class="flex justify-between items-center">
        <h1 class="text-3xl font-bold text-gray-900">Reports & Analytics</h1>
        <div class="text-sm text-gray-500">
            Generated: <?php echo date('M d, Y H:i'); ?>
        </div>
    </div>

    <!-- Summary Cards -->
    <?php if ($user['role'] === 'admin'): ?>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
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

        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-purple-100 text-purple-600">
                    <i class="fas fa-chart-line text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-600">Equipment Types</p>
                    <p class="text-2xl font-semibold text-gray-900"><?php echo count($equipment_by_type); ?></p>
                </div>
            </div>
        </div>
    </div>
    <?php else: ?>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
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

        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-purple-100 text-purple-600">
                    <i class="fas fa-chart-line text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-600">Equipment Types</p>
                    <p class="text-2xl font-semibold text-gray-900"><?php echo count($equipment_by_type); ?></p>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Equipment Distribution -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Equipment Distribution by Type</h3>
            <div class="space-y-4">
                <?php foreach ($equipment_by_type as $type): ?>
                    <div class="flex items-center justify-between">
                        <div class="flex items-center">
                            <div class="w-4 h-4 rounded-full mr-3 
                                <?php 
                                switch ($type['type']) {
                                    case 'Access Point': echo 'bg-blue-500'; break;
                                    case 'CCTV': echo 'bg-green-500'; break;
                                    case 'Switch': echo 'bg-yellow-500'; break;
                                    case 'Phone': echo 'bg-purple-500'; break;
                                    case 'Access Door': echo 'bg-red-500'; break;
                                    default: echo 'bg-gray-500'; break;
                                }
                                ?>"></div>
                            <span class="text-sm font-medium text-gray-700">
                                <?php 
                                // Display "IP Phone" instead of "Phone" for better clarity
                                echo htmlspecialchars($type['type'] === 'Phone' ? 'IP Phone' : $type['type']); 
                                ?>
                            </span>
                        </div>
                        <div class="flex items-center">
                            <div class="w-32 bg-gray-200 rounded-full h-2 mr-3">
                                <div class="bg-blue-600 h-2 rounded-full" style="width: <?php echo ($type['count'] / max(array_column($equipment_by_type, 'count'))) * 100; ?>%"></div>
                            </div>
                            <span class="text-sm font-semibold text-gray-900"><?php echo $type['count']; ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Recent Equipment Activity</h3>
            <div class="space-y-3">
                <?php foreach ($recent_equipment as $equipment): ?>
                    <div class="flex justify-between items-center p-3 bg-gray-50 rounded">
                        <div>
                            <p class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($equipment['location']); ?></p>
                            <p class="text-xs text-gray-500">
                                <?php 
                                // Display custom type name if "Other" is selected, otherwise show the type
                                if ($equipment['type'] === 'Other' && !empty($equipment['custom_type_name'])) {
                                    echo htmlspecialchars($equipment['custom_type_name']);
                                } else if ($equipment['type'] === 'Phone') {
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

    <!-- Detailed Statistics -->
    <div class="bg-white rounded-lg shadow p-6">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">Detailed Statistics</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-6 gap-6">
            <?php
            $type_counts = [];
            foreach ($equipment_by_type as $type) {
                $type_counts[$type['type']] = $type['count'];
            }
            ?>
            
            <div class="text-center">
                <div class="text-2xl font-bold text-blue-600"><?php echo $type_counts['Access Point'] ?? 0; ?></div>
                <div class="text-sm text-gray-600">Access Points</div>
            </div>
            
            <div class="text-center">
                <div class="text-2xl font-bold text-green-600"><?php echo $type_counts['CCTV'] ?? 0; ?></div>
                <div class="text-sm text-gray-600">CCTV Cameras</div>
            </div>
            
            <div class="text-center">
                <div class="text-2xl font-bold text-yellow-600"><?php echo $type_counts['Switch'] ?? 0; ?></div>
                <div class="text-sm text-gray-600">Network Switches</div>
            </div>
            
            <div class="text-center">
                <div class="text-2xl font-bold text-purple-600"><?php echo $type_counts['Phone'] ?? 0; ?></div>
                <div class="text-sm text-gray-600">IP Phones</div>
            </div>
            
            <div class="text-center">
                <div class="text-2xl font-bold text-red-600"><?php echo $type_counts['Access Door'] ?? 0; ?></div>
                <div class="text-sm text-gray-600">Access Doors</div>
            </div>
            
            <div class="text-center">
                <div class="text-2xl font-bold text-indigo-600"><?php echo $type_counts['Other'] ?? 0; ?></div>
                <div class="text-sm text-gray-600">Other Types</div>
            </div>
        </div>
    </div>

    <!-- Export Options -->
    <div class="bg-white rounded-lg shadow p-6">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">Export Reports</h3>
        
        <div class="flex justify-center">
            <button onclick="openPDFExportModal()" class="flex items-center justify-center p-6 border border-gray-200 rounded-lg hover:bg-gray-50 transition-colors bg-red-50 hover:bg-red-100">
                <div class="p-3 bg-red-100 rounded-lg text-red-600 mr-4">
                    <i class="fas fa-file-pdf text-2xl"></i>
                </div>
                <div class="text-left">
                    <p class="font-medium text-gray-900 text-lg">Export to PDF</p>
                    <p class="text-sm text-gray-500">Generate filtered equipment reports with AIU branding</p>
                </div>
            </button>
        </div>
    </div>
</div>

<!-- PDF Export Modal -->
<div id="pdfExportModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 backdrop-blur-sm overflow-y-auto h-full w-full hidden z-50 transition-all duration-300" onclick="closePDFExportModal()">
    <div class="relative top-20 mx-auto p-4 border w-96 max-w-md shadow-2xl rounded-lg bg-white transform transition-all duration-300" onclick="event.stopPropagation()">
        <div class="mt-2">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-xl font-semibold text-gray-900">Export PDF Report</h3>
                <button onclick="closePDFExportModal()" class="text-gray-400 hover:text-gray-600 transition-colors p-1 rounded-full hover:bg-gray-100">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Equipment Type</label>
                    <select id="pdfReportType" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 transition-all">
                        <option value="all">All Equipment Types</option>
                        <option value="Access Point">Access Points Only</option>
                        <option value="CCTV">CCTV Cameras Only</option>
                        <option value="Switch">Network Switches Only</option>
                        <option value="Phone">IP Phones Only</option>
                        <option value="Access Door">Access Doors Only</option>
                        <option value="Other">Other Types Only</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Location</label>
                    <input type="text" id="pdfReportLocation" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 transition-all" 
                           placeholder="Filter by location (optional)">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Block</label>
                    <input type="text" id="pdfReportBlock" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 transition-all" 
                           placeholder="Filter by block (optional)">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Level</label>
                    <input type="text" id="pdfReportLevel" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 transition-all" 
                           placeholder="Filter by level (optional)">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Report Title</label>
                    <input type="text" id="pdfReportTitle" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 transition-all" 
                           placeholder="Enter custom report title (optional)">
                </div>
                
                <div class="flex justify-end space-x-3 pt-4">
                    <button onclick="clearPDFFilters()" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-md hover:bg-gray-300 transition-colors font-medium">
                        Clear Filters
                    </button>
                    <button onclick="closePDFExportModal()" class="px-6 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400 transition-colors font-medium">
                        Cancel
                    </button>
                    <button onclick="generatePDFReport()" class="px-6 py-2 bg-red-600 text-white rounded-md hover:bg-red-700 transition-colors flex items-center font-medium shadow-sm">
                        <i class="fas fa-file-pdf mr-2"></i>Generate PDF
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function openPDFExportModal() {
    document.getElementById('pdfExportModal').classList.remove('hidden');
    // Set default report title based on current date
    document.getElementById('pdfReportTitle').value = 'Equipment Report - ' + new Date().toLocaleDateString();
    
    // Add keyboard event listener for Escape key
    document.addEventListener('keydown', handleModalKeydown);
    
    // Focus on the first input
    document.getElementById('pdfReportType').focus();
}

function closePDFExportModal() {
    document.getElementById('pdfExportModal').classList.add('hidden');
    // Remove keyboard event listener
    document.removeEventListener('keydown', handleModalKeydown);
}

function handleModalKeydown(event) {
    if (event.key === 'Escape') {
        closePDFExportModal();
    }
}

function generatePDFReport() {
    const reportType = document.getElementById('pdfReportType').value;
    const reportLocation = document.getElementById('pdfReportLocation').value;
    const reportBlock = document.getElementById('pdfReportBlock').value;
    const reportLevel = document.getElementById('pdfReportLevel').value;
    const reportTitle = document.getElementById('pdfReportTitle').value || 'Equipment Report';
    
    // Validate inputs
    if (!reportType) {
        alert('Please select a report type.');
        return;
    }
    
    // Close the modal
    closePDFExportModal();
    
    // Show loading message
    let filterDescription = reportType === 'all' ? 'all equipment types' : reportType;
    if (reportLocation.trim() || reportBlock.trim() || reportLevel.trim()) {
        filterDescription += ' with additional filters';
    }
    const loadingMessage = `Generating PDF report for ${filterDescription}...\n\nPlease wait while the report is being prepared.`;
    alert(loadingMessage);
    
    // Prepare parameters for PDF generation
    const params = new URLSearchParams({
        type: reportType,
        title: reportTitle,
        timestamp: new Date().toISOString()
    });
    
    // Add optional filter parameters if they have values
    if (reportLocation.trim()) {
        params.append('location', reportLocation.trim());
    }
    if (reportBlock.trim()) {
        params.append('block', reportBlock.trim());
    }
    if (reportLevel.trim()) {
        params.append('level', reportLevel.trim());
    }
    
    // Open PDF generation in new tab
    const pdfUrl = 'generate_pdf_report.php?' + params.toString();
    const newWindow = window.open(pdfUrl, '_blank');
    
    if (!newWindow) {
        alert('Popup blocked! Please allow popups for this site and try again.');
    }
}

function clearPDFFilters() {
    document.getElementById('pdfReportType').value = 'all';
    document.getElementById('pdfReportLocation').value = '';
    document.getElementById('pdfReportBlock').value = '';
    document.getElementById('pdfReportLevel').value = '';
    document.getElementById('pdfReportTitle').value = '';
    alert('Filters cleared.');
}
</script>
