<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id']) && basename($_SERVER['PHP_SELF']) !== 'login.php') {
    header('Location: login.php');
    exit();
}

// Get current page
$page = $_GET['page'] ?? 'dashboard';

// Get user info if logged in
$user = null;
if (isset($_SESSION['user_id'])) {
    $user = getUserById($_SESSION['user_id']);
    
    // If user not found in database, clear session and redirect to login
    if (!$user) {
        session_destroy();
        header('Location: login.php');
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AIU EQUIPMENT MANAGEMENT SYSTEM - <?php echo ucfirst($page); ?></title>
    <link rel="icon" type="image/jpeg" href="image/logo.jpg">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://unpkg.com/feather-icons"></script>
</head>
<body class="bg-gray-100">
    <?php if (isset($_SESSION['user_id'])): ?>
        <!-- Navigation -->
        <nav class="bg-blue-800 text-white shadow-lg">
            <div class="max-w-7xl mx-auto px-4">
                <div class="flex justify-between items-center py-4">
                    <div class="flex items-center space-x-4">
                        <img src="image/logo.jpg" alt="Company Logo" class="w-10 h-10 object-contain rounded">
                        <h1 class="text-xl font-bold">AIU EQUIPMENT MANAGEMENT SYSTEM</h1>
                    </div>
                    <div class="flex items-center space-x-4">
                        <span class="text-sm">Welcome, <?php echo htmlspecialchars($user['name'] ?? 'User'); ?></span>
                        <span class="text-xs bg-blue-600 px-2 py-1 rounded"><?php echo ucfirst($user['role'] ?? 'user'); ?></span>
                        <a href="logout.php" class="text-sm hover:text-blue-200">Logout</a>
                    </div>
                </div>
            </div>
        </nav>

        <!-- Sidebar and Main Content -->
        <div class="flex">
            <!-- Sidebar -->
            <div class="w-64 bg-white shadow-lg min-h-screen">
                <div class="p-4">
                    <!-- Sidebar Header with Logo -->
                    <div class="flex items-center space-x-3 mb-6 pb-4 border-b border-gray-200">
                        <img src="image/logo.jpg" alt="Company Logo" class="w-8 h-8 object-contain rounded">
                        <h2 class="text-lg font-semibold text-gray-800">Menu</h2>
                    </div>
                    
                    <nav class="space-y-2">
                        <a href="?page=dashboard" class="block px-4 py-2 rounded hover:bg-blue-50 <?php echo $page === 'dashboard' ? 'bg-blue-100 text-blue-800' : 'text-gray-700'; ?>">
                            <i class="fas fa-tachometer-alt mr-2"></i> Dashboard
                        </a>
                        <a href="?page=equipment" class="block px-4 py-2 rounded hover:bg-blue-50 <?php echo $page === 'equipment' ? 'bg-blue-100 text-blue-800' : 'text-gray-700'; ?>">
                            <i class="fas fa-server mr-2"></i> Equipment
                        </a>
                        <?php if ($user['role'] === 'admin'): ?>
                        <a href="?page=users" class="block px-4 py-2 rounded hover:bg-blue-50 <?php echo $page === 'users' ? 'bg-blue-100 text-blue-800' : 'text-gray-700'; ?>">
                            <i class="fas fa-users mr-2"></i> Users
                        </a>
                        <?php endif; ?>
                        <a href="?page=reports" class="block px-4 py-2 rounded hover:bg-blue-50 <?php echo $page === 'reports' ? 'bg-blue-100 text-blue-800' : 'text-gray-700'; ?>">
                            <i class="fas fa-chart-bar mr-2"></i> Reports
                        </a>
                    </nav>
                </div>
            </div>

            <!-- Main Content -->
            <div class="flex-1 p-6">
                <?php
                // Check role-based access for specific pages
                if ($page === 'users' && $user['role'] !== 'admin') {
                    echo '<div class="text-center text-gray-500 mt-8"><h2 class="text-2xl">Access Denied</h2><p class="mt-2">You do not have permission to access this page.</p></div>';
                } else {
                    $page_file = "pages/{$page}.php";
                    if (file_exists($page_file)) {
                        include $page_file;
                    } else {
                        echo '<div class="text-center text-gray-500 mt-8"><h2 class="text-2xl">Page not found</h2></div>';
                    }
                }
                ?>
            </div>
        </div>
    <?php else: ?>
        <!-- Login form will be handled by login.php -->
        <div class="min-h-screen bg-gradient-to-br from-blue-900 via-blue-800 to-slate-900 flex items-center justify-center">
            <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md p-8">
                <div class="text-center mb-8">
                    <div class="flex justify-center mb-4">
                        <img src="image/logo.jpg" alt="Company Logo" class="w-32 h-32 object-contain rounded-lg">
                    </div>
                    <h1 class="text-2xl font-bold text-gray-900">WIFI/CCTV System</h1>
                    <p class="text-gray-600 mt-2">Sign in to access the system</p>
                </div>
                
                <form action="login.php" method="POST" class="space-y-6">
                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700 mb-2">Email Address</label>
                        <input type="email" id="email" name="email" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    </div>
                    
                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-700 mb-2">Password</label>
                        <input type="password" id="password" name="password" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    </div>
                    
                    <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-medium py-3 px-4 rounded-lg transition-colors">
                        Sign In
                    </button>
                </form>
                
                <div class="mt-8 text-center text-sm text-gray-500">
                    Network Infrastructure Management System
                </div>
            </div>
        </div>
    <?php endif; ?>

    <script>
        feather.replace();
    </script>
</body>
</html>
