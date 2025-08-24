<?php
// Ensure user variable is available (set by index.php)
if (!isset($user) || !$user) {
    echo '<div class="text-center text-red-600 mt-8"><h2 class="text-2xl">Error</h2><p>User information not available.</p></div>';
    return;
}

// Additional role check to prevent direct access for non-admin users
if ($user['role'] !== 'admin') {
    echo '<div class="text-center text-red-600 mt-8"><h2 class="text-2xl">Access Denied</h2><p>You do not have permission to access this page.</p></div>';
    return;
}

if (!canManageUsers($user)) {
    echo '<div class="text-center text-red-600 mt-8"><h2 class="text-2xl">Access Denied</h2><p>You do not have permission to manage users.</p></div>';
    return;
}

$action = $_GET['action'] ?? 'list';
$users_list = getAllUsers();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $name = sanitizeInput($_POST['name']);
                $email = sanitizeInput($_POST['email']);
                $password = $_POST['password'];
                $role = sanitizeInput($_POST['role']);
                
                if (createUser($name, $email, $password, $role)) {
                    header('Location: ?page=users&success=added');
                    exit();
                }
                break;
                
            case 'edit':
                $id = $_POST['id'];
                $name = sanitizeInput($_POST['name']);
                $email = sanitizeInput($_POST['email']);
                $role = sanitizeInput($_POST['role']);
                $password = $_POST['password'] ?? ''; // Get password if provided
                
                if (updateUser($id, $name, $email, $role, $password)) {
                    $success_message = !empty($password) ? 'password_updated' : 'updated';
                    header('Location: ?page=users&success=' . $success_message);
                    exit();
                } else {
                    // Handle update failure
                    $error_message = 'Failed to update user. Please try again.';
                }
                break;
                
            case 'delete':
                $id = $_POST['id'];
                if (deleteUser($id)) {
                    header('Location: ?page=users&success=deleted');
                    exit();
                }
                break;
        }
    }
}

// Get user for editing
$edit_user = null;
if ($action === 'edit' && isset($_GET['id'])) {
    $edit_user = getUserById($_GET['id']);
}
?>

<div class="space-y-6">
    <div class="flex justify-between items-center">
        <h1 class="text-3xl font-bold text-gray-900">User Management</h1>
        <?php if ($action === 'list'): ?>
            <a href="?page=users&action=add" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg">
                <i class="fas fa-user-plus mr-2"></i>Add User
            </a>
        <?php endif; ?>
    </div>

    <!-- Success Messages -->
    <?php if (isset($_GET['success'])): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
            <?php
            switch ($_GET['success']) {
                case 'added': echo 'User added successfully!'; break;
                case 'updated': echo 'User updated successfully!'; break;
                case 'deleted': echo 'User deleted successfully!'; break;
                case 'password_updated': echo 'User updated successfully! Password was also updated.'; break;
            }
            ?>
        </div>
    <?php endif; ?>
    
    <!-- Error Messages -->
    <?php if (isset($error_message)): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
            <?php echo htmlspecialchars($error_message); ?>
        </div>
    <?php endif; ?>

    <?php if ($action === 'list'): ?>
        <!-- Users List -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Role</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Created</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($users_list as $user_item): ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($user_item['name']); ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <?php echo htmlspecialchars($user_item['email']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                        <?php 
                                        switch ($user_item['role']) {
                                            case 'admin': echo 'bg-red-100 text-red-800'; break;
                                            case 'super_admin': echo 'bg-purple-100 text-purple-800'; break;
                                            default: echo 'bg-green-100 text-green-800'; break;
                                        }
                                        ?>">
                                        <?php echo ucfirst(htmlspecialchars($user_item['role'])); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo formatDate($user_item['created_at']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <a href="?page=users&action=edit&id=<?php echo $user_item['id']; ?>" 
                                       class="text-blue-600 hover:text-blue-900 mr-3">Edit</a>
                                    <?php if ($user_item['id'] !== $_SESSION['user_id']): ?>
                                        <form method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this user?')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $user_item['id']; ?>">
                                            <button type="submit" class="text-red-600 hover:text-red-900">Delete</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php elseif ($action === 'add' || $action === 'edit'): ?>
        <!-- Add/Edit Form -->
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-xl font-semibold text-gray-900 mb-6">
                <?php echo $action === 'add' ? 'Add New User' : 'Edit User'; ?>
            </h2>
            
            <form method="POST" class="space-y-6" onsubmit="return confirmPasswordChange()">
                <input type="hidden" name="action" value="<?php echo $action; ?>">
                <?php if ($action === 'edit'): ?>
                    <input type="hidden" name="id" value="<?php echo $edit_user['id']; ?>">
                <?php endif; ?>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Name *</label>
                        <input type="text" name="name" required 
                               value="<?php echo htmlspecialchars($edit_user['name'] ?? ''); ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Email *</label>
                        <input type="email" name="email" required 
                               value="<?php echo htmlspecialchars($edit_user['email'] ?? ''); ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <?php if ($action === 'edit'): ?>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">New Password (Optional)</label>
                            <input type="password" name="password" 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 transition-all duration-200"
                                   placeholder="Leave blank to keep current password"
                                   oninput="togglePasswordChangeIndicator(this)">
                            <p class="text-xs text-gray-500 mt-1">Only fill this field if you want to change the user's password</p>
                            <div id="passwordChangeIndicator" class="hidden mt-2 p-2 bg-yellow-50 border border-yellow-200 rounded text-xs text-yellow-800">
                                <i class="fas fa-exclamation-triangle mr-1"></i> Password will be changed
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($action === 'add'): ?>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Password *</label>
                            <input type="password" name="password" required 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        </div>
                    <?php endif; ?>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Role *</label>
                        <select name="role" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            <option value="">Select Role</option>
                            <option value="user" <?php echo ($edit_user['role'] ?? '') === 'user' ? 'selected' : ''; ?>>User</option>
                            <option value="admin" <?php echo ($edit_user['role'] ?? '') === 'admin' ? 'selected' : ''; ?>>Admin</option>
                            <option value="super_admin" <?php echo ($edit_user['role'] ?? '') === 'super_admin' ? 'selected' : ''; ?>>Super Admin</option>
                        </select>
                    </div>
                </div>
                
                <div class="flex justify-end space-x-4">
                    <a href="?page=users" class="bg-gray-500 hover:bg-gray-600 text-white px-6 py-2 rounded-lg">
                        Cancel
                    </a>
                    <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded-lg">
                        <?php echo $action === 'add' ? 'Add User' : 'Update User'; ?>
                    </button>
                </div>
            </form>
        </div>
    <?php endif; ?>
</div>

<script>
function confirmPasswordChange() {
    const passwordField = document.querySelector('input[name="password"]');
    if (passwordField && passwordField.value.trim() !== '') {
        return confirm('Are you sure you want to change this user\'s password? This action cannot be undone.');
    }
    return true;
}

function togglePasswordChangeIndicator(input) {
    const indicator = document.getElementById('passwordChangeIndicator');
    if (input.value.trim() !== '') {
        indicator.classList.remove('hidden');
    } else {
        indicator.classList.add('hidden');
    }
}
</script>
