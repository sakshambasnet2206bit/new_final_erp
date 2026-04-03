<?php
session_start();
require_once '../config/database.php';

if (!isLoggedIn() || !hasRole('admin')) {
    redirect('../login.php');
}

$page_title = 'My Profile';
$message = '';
$error = '';

// Get admin user details
$user_query = $conn->query("SELECT * FROM users WHERE id = {$_SESSION['user_id']}");
if (!$user_query) {
    die("Query failed: " . $conn->error);
}
$user = $user_query->fetch_assoc();

// Update profile
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $full_name = isset($_POST['full_name']) ? sanitize($_POST['full_name']) : '';
    $email = isset($_POST['email']) ? sanitize($_POST['email']) : '';
    $phone = isset($_POST['phone']) ? sanitize($_POST['phone']) : '';
    $address = isset($_POST['address']) ? sanitize($_POST['address']) : '';
    
    $sql = "UPDATE users SET full_name = ?, email = ?, phone = ?, address = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssi", $full_name, $email, $phone, $address, $_SESSION['user_id']);
    
    if ($stmt->execute()) {
        $_SESSION['full_name'] = $full_name;
        $message = "Profile updated successfully!";
        
        // Refresh user data
        $user_query = $conn->query("SELECT * FROM users WHERE id = {$_SESSION['user_id']}");
        $user = $user_query->fetch_assoc();
    } else {
        $error = "Error updating profile: " . $conn->error;
    }
}

// Change password
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $current_password = isset($_POST['current_password']) ? $_POST['current_password'] : '';
    $new_password = isset($_POST['new_password']) ? $_POST['new_password'] : '';
    $confirm_password = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';
    
    if (password_verify($current_password, $user['password'])) {
        if ($new_password == $confirm_password) {
            if (strlen($new_password) >= 6) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $sql = "UPDATE users SET password = ? WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("si", $hashed_password, $_SESSION['user_id']);
                if ($stmt->execute()) {
                    $message = "Password changed successfully!";
                } else {
                    $error = "Error changing password!";
                }
            } else {
                $error = "Password must be at least 6 characters long!";
            }
        } else {
            $error = "New passwords do not match!";
        }
    } else {
        $error = "Current password is incorrect!";
    }
}

// Get statistics for dashboard
$total_students = $conn->query("SELECT COUNT(*) as count FROM students")->fetch_assoc()['count'];
$total_teachers = $conn->query("SELECT COUNT(*) as count FROM teachers")->fetch_assoc()['count'];
$total_courses = $conn->query("SELECT COUNT(*) as count FROM courses")->fetch_assoc()['count'];
$total_fees_collected = $conn->query("SELECT SUM(paid_amount) as total FROM fees WHERE payment_status='paid'")->fetch_assoc()['total'];
$total_fees_pending = $conn->query("SELECT SUM(amount - paid_amount) as total FROM fees WHERE payment_status != 'paid'")->fetch_assoc()['total'];

// Get recent activities
$recent_students = $conn->query("SELECT s.*, u.full_name FROM students s JOIN users u ON s.user_id = u.id ORDER BY s.id DESC LIMIT 5");
$recent_teachers = $conn->query("SELECT t.*, u.full_name FROM teachers t JOIN users u ON t.user_id = u.id ORDER BY t.id DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Admin Profile - College ERP</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100">
    <div class="flex h-screen overflow-hidden">
        <?php include 'sidebar.php'; ?>
        
        <div class="flex-1 overflow-y-auto">
            <?php include 'topbar.php'; ?>
            
            <div class="p-4 sm:p-6">
                <?php if($message): ?>
                    <div class="mb-4 bg-green-100 border-l-4 border-green-500 text-green-700 p-3 sm:p-4 rounded shadow-sm text-sm">
                        <i class="fas fa-check-circle mr-2"></i> <?php echo $message; ?>
                    </div>
                <?php endif; ?>
                <?php if($error): ?>
                    <div class="mb-4 bg-red-100 border-l-4 border-red-500 text-red-700 p-3 sm:p-4 rounded shadow-sm text-sm">
                        <i class="fas fa-exclamation-circle mr-2"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <!-- Profile Information -->
                    <div class="lg:col-span-2">
                        <div class="bg-white rounded-xl shadow-sm p-4 sm:p-6">
                            <div class="flex flex-col sm:flex-row justify-between items-center mb-6">
                                <h2 class="text-base sm:text-lg font-semibold text-gray-800 flex items-center mb-3 sm:mb-0">
                                    <i class="fas fa-user-edit text-indigo-600 mr-2"></i>
                                    Profile Information
                                </h2>
                                <div class="relative">
                                    <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-gradient-to-r from-indigo-600 to-purple-600 flex items-center justify-center">
                                        <span class="text-white text-2xl sm:text-3xl font-bold">
                                            <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            
                            <form method="POST">
                                <input type="hidden" name="update_profile" value="1">
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Username</label>
                                        <input type="text" value="<?php echo htmlspecialchars($user['username']); ?>" disabled 
                                               class="w-full border rounded-lg px-3 py-2 bg-gray-100 text-gray-600 text-sm">
                                        <p class="text-xs text-gray-500 mt-1">Username cannot be changed</p>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Role</label>
                                        <input type="text" value="<?php echo ucfirst($user['role']); ?>" disabled 
                                               class="w-full border rounded-lg px-3 py-2 bg-gray-100 text-gray-600 text-sm">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Full Name *</label>
                                        <input type="text" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required 
                                               class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Email *</label>
                                        <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required 
                                               class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Phone</label>
                                        <input type="text" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>" 
                                               class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Address</label>
                                        <textarea name="address" rows="2" 
                                                  class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm"><?php echo htmlspecialchars($user['address']); ?></textarea>
                                    </div>
                                </div>
                                <div class="mt-6 pt-4 border-t">
                                    <button type="submit" class="w-full sm:w-auto px-6 py-2 bg-gradient-to-r from-indigo-600 to-purple-600 text-white rounded-lg hover:from-indigo-700 hover:to-purple-700 transition transform hover:scale-105 text-sm">
                                        <i class="fas fa-save mr-2"></i> Update Profile
                                    </button>
                                </div>
                            </form>
                        </div>
                        
                        <!-- System Statistics - Responsive -->
                        <div class="bg-white rounded-xl shadow-sm p-4 sm:p-6 mt-6">
                            <h2 class="text-base sm:text-lg font-semibold text-gray-800 mb-4 flex items-center">
                                <i class="fas fa-chart-line text-indigo-600 mr-2"></i>
                                System Statistics
                            </h2>
                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 sm:gap-4">
                                <div class="bg-blue-50 rounded-lg p-2 sm:p-3 text-center">
                                    <p class="text-xl sm:text-2xl font-bold text-blue-600"><?php echo $total_students; ?></p>
                                    <p class="text-xs text-gray-600">Total Students</p>
                                </div>
                                <div class="bg-green-50 rounded-lg p-2 sm:p-3 text-center">
                                    <p class="text-xl sm:text-2xl font-bold text-green-600"><?php echo $total_teachers; ?></p>
                                    <p class="text-xs text-gray-600">Total Teachers</p>
                                </div>
                                <div class="bg-purple-50 rounded-lg p-2 sm:p-3 text-center">
                                    <p class="text-xl sm:text-2xl font-bold text-purple-600"><?php echo $total_courses; ?></p>
                                    <p class="text-xs text-gray-600">Total Courses</p>
                                </div>
                                <div class="bg-yellow-50 rounded-lg p-2 sm:p-3 text-center">
                                    <p class="text-base sm:text-2xl font-bold text-yellow-600">₹<?php echo number_format($total_fees_collected ?: 0, 0); ?></p>
                                    <p class="text-xs text-gray-600">Fees Collected</p>
                                </div>
                                <div class="bg-red-50 rounded-lg p-2 sm:p-3 text-center">
                                    <p class="text-base sm:text-2xl font-bold text-red-600">₹<?php echo number_format($total_fees_pending ?: 0, 0); ?></p>
                                    <p class="text-xs text-gray-600">Fees Pending</p>
                                </div>
                                <div class="bg-indigo-50 rounded-lg p-2 sm:p-3 text-center">
                                    <p class="text-xl sm:text-2xl font-bold text-indigo-600"><?php echo date('Y'); ?></p>
                                    <p class="text-xs text-gray-600">Current Year</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Right Column -->
                    <div>
                        <!-- Change Password -->
                        <div class="bg-white rounded-xl shadow-sm p-4 sm:p-6 mb-6">
                            <h2 class="text-base sm:text-lg font-semibold text-gray-800 mb-4 flex items-center">
                                <i class="fas fa-key text-purple-600 mr-2"></i>
                                Change Password
                            </h2>
                            <form method="POST">
                                <input type="hidden" name="change_password" value="1">
                                <div class="space-y-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Current Password</label>
                                        <input type="password" name="current_password" required 
                                               class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 text-sm">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">New Password</label>
                                        <input type="password" name="new_password" required minlength="6"
                                               class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 text-sm">
                                        <p class="text-xs text-gray-500 mt-1">Minimum 6 characters</p>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Confirm New Password</label>
                                        <input type="password" name="confirm_password" required
                                               class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 text-sm">
                                    </div>
                                    <button type="submit" class="w-full px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition text-sm">
                                        <i class="fas fa-lock mr-2"></i> Change Password
                                    </button>
                                </div>
                            </form>
                        </div>
                        
                        <!-- Account Information -->
                        <div class="bg-white rounded-xl shadow-sm p-4 sm:p-6 mb-6">
                            <h2 class="text-base sm:text-lg font-semibold text-gray-800 mb-4 flex items-center">
                                <i class="fas fa-info-circle text-gray-600 mr-2"></i>
                                Account Information
                            </h2>
                            <div class="space-y-3">
                                <div>
                                    <p class="text-xs text-gray-500">Account Created</p>
                                    <p class="text-xs sm:text-sm font-medium text-gray-800"><?php echo date('F j, Y, g:i a', strtotime($user['created_at'])); ?></p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500">Last Login</p>
                                    <p class="text-xs sm:text-sm font-medium text-gray-800"><?php echo $user['last_login'] ? date('F j, Y, g:i a', strtotime($user['last_login'])) : 'First login'; ?></p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500">Account Status</p>
                                    <p class="text-sm"><span class="px-2 py-1 bg-green-100 text-green-800 rounded-full text-xs">Active</span></p>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Quick Actions -->
                        <div class="bg-gradient-to-r from-indigo-50 to-purple-50 rounded-xl p-4 sm:p-6">
                            <h2 class="text-base sm:text-lg font-semibold text-gray-800 mb-4 flex items-center">
                                <i class="fas fa-bolt text-yellow-600 mr-2"></i>
                                Quick Actions
                            </h2>
                            <div class="space-y-2">
                                <a href="manage_students.php" class="flex items-center p-2 rounded-lg hover:bg-white transition group">
                                    <i class="fas fa-user-graduate text-indigo-600 w-5 sm:w-6"></i>
                                    <span class="ml-2 text-xs sm:text-sm text-gray-700 group-hover:text-indigo-600">Manage Students</span>
                                </a>
                                <a href="manage_teachers.php" class="flex items-center p-2 rounded-lg hover:bg-white transition group">
                                    <i class="fas fa-chalkboard-user text-purple-600 w-5 sm:w-6"></i>
                                    <span class="ml-2 text-xs sm:text-sm text-gray-700 group-hover:text-purple-600">Manage Teachers</span>
                                </a>
                                <a href="manage_courses.php" class="flex items-center p-2 rounded-lg hover:bg-white transition group">
                                    <i class="fas fa-book text-green-600 w-5 sm:w-6"></i>
                                    <span class="ml-2 text-xs sm:text-sm text-gray-700 group-hover:text-green-600">Manage Courses</span>
                                </a>
                                <a href="fees_management.php" class="flex items-center p-2 rounded-lg hover:bg-white transition group">
                                    <i class="fas fa-rupee-sign text-yellow-600 w-5 sm:w-6"></i>
                                    <span class="ml-2 text-xs sm:text-sm text-gray-700 group-hover:text-yellow-600">Fees Management</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Activity Section - Responsive -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mt-6">
                    <!-- Recent Students -->
                    <div class="bg-white rounded-xl shadow-sm p-4 sm:p-6">
                        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2 mb-4">
                            <h2 class="text-base sm:text-lg font-semibold text-gray-800 flex items-center">
                                <i class="fas fa-users text-blue-600 mr-2"></i>
                                Recently Added Students
                            </h2>
                            <a href="manage_students.php" class="text-xs sm:text-sm text-indigo-600 hover:text-indigo-800">View All →</a>
                        </div>
                        <div class="space-y-3">
                            <?php if($recent_students && $recent_students->num_rows > 0): ?>
                                <?php while($student = $recent_students->fetch_assoc()): ?>
                                <div class="flex items-center justify-between p-2 hover:bg-gray-50 rounded-lg">
                                    <div class="flex items-center space-x-3">
                                        <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center">
                                            <i class="fas fa-user-graduate text-blue-600 text-xs sm:text-sm"></i>
                                        </div>
                                        <div>
                                            <p class="text-xs sm:text-sm font-medium text-gray-800"><?php echo strlen($student['full_name']) > 20 ? substr($student['full_name'], 0, 18) . '...' : $student['full_name']; ?></p>
                                            <p class="text-xs text-gray-500"><?php echo $student['student_id']; ?> | <?php echo $student['department']; ?></p>
                                        </div>
                                    </div>
                                    <span class="text-xs text-gray-400">New</span>
                                </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <div class="text-center py-4 text-gray-500">
                                    <p class="text-sm">No students added yet</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Recent Teachers -->
                    <div class="bg-white rounded-xl shadow-sm p-4 sm:p-6">
                        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2 mb-4">
                            <h2 class="text-base sm:text-lg font-semibold text-gray-800 flex items-center">
                                <i class="fas fa-chalkboard-user text-purple-600 mr-2"></i>
                                Recently Added Teachers
                            </h2>
                            <a href="manage_teachers.php" class="text-xs sm:text-sm text-indigo-600 hover:text-indigo-800">View All →</a>
                        </div>
                        <div class="space-y-3">
                            <?php if($recent_teachers && $recent_teachers->num_rows > 0): ?>
                                <?php while($teacher = $recent_teachers->fetch_assoc()): ?>
                                <div class="flex items-center justify-between p-2 hover:bg-gray-50 rounded-lg">
                                    <div class="flex items-center space-x-3">
                                        <div class="w-8 h-8 bg-purple-100 rounded-full flex items-center justify-center">
                                            <i class="fas fa-chalkboard-user text-purple-600 text-xs sm:text-sm"></i>
                                        </div>
                                        <div>
                                            <p class="text-xs sm:text-sm font-medium text-gray-800"><?php echo strlen($teacher['full_name']) > 20 ? substr($teacher['full_name'], 0, 18) . '...' : $teacher['full_name']; ?></p>
                                            <p class="text-xs text-gray-500"><?php echo $teacher['teacher_id']; ?> | <?php echo $teacher['department']; ?></p>
                                        </div>
                                    </div>
                                    <span class="text-xs text-gray-400">New</span>
                                </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <div class="text-center py-4 text-gray-500">
                                    <p class="text-sm">No teachers added yet</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- System Info - Responsive -->
                <div class="bg-white rounded-xl shadow-sm p-4 sm:p-6 mt-6">
                    <h2 class="text-base sm:text-lg font-semibold text-gray-800 mb-4 flex items-center">
                        <i class="fas fa-server text-gray-600 mr-2"></i>
                        System Information
                    </h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4 text-xs sm:text-sm">
                        <div>
                            <span class="text-gray-500">PHP Version:</span>
                            <span class="ml-2 font-mono"><?php echo phpversion(); ?></span>
                        </div>
                        <div>
                            <span class="text-gray-500">MySQL Version:</span>
                            <span class="ml-2 font-mono"><?php echo $conn->server_info; ?></span>
                        </div>
                        <div>
                            <span class="text-gray-500">Server Time:</span>
                            <span class="ml-2 font-mono"><?php echo date('Y-m-d H:i:s'); ?></span>
                        </div>
                        <div>
                            <span class="text-gray-500">Database:</span>
                            <span class="ml-2 font-mono"><?php echo DB_NAME; ?></span>
                        </div>
                        <div>
                            <span class="text-gray-500">System Status:</span>
                            <span class="ml-2 px-2 py-0.5 bg-green-100 text-green-800 rounded-full text-xs">Operational</span>
                        </div>
                        <div>
                            <span class="text-gray-500">Last Backup:</span>
                            <span class="ml-2 text-gray-600">Not performed</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>