<?php
session_start();
require_once '../config/database.php';

if (!isLoggedIn() || !hasRole('student')) {
    redirect('../login.php');
}

$page_title = 'My Profile';
$message = '';
$error = '';

// Get student details
$student_query = $conn->query("SELECT * FROM students WHERE user_id = {$_SESSION['user_id']}");
$student = $student_query->fetch_assoc();

if (!$student) {
    $insert_sql = "INSERT INTO students (user_id, student_id, department, semester, batch_year, admission_date) 
                   VALUES ({$_SESSION['user_id']}, 'STU" . date('Y') . "001', 'BIT', 1, " . date('Y') . ", CURDATE())";
    $conn->query($insert_sql);
    $student_query = $conn->query("SELECT * FROM students WHERE user_id = {$_SESSION['user_id']}");
    $student = $student_query->fetch_assoc();
}

// Get user details
$user_query = $conn->query("SELECT * FROM users WHERE id = {$_SESSION['user_id']}");
$user = $user_query->fetch_assoc();

// Update profile
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $full_name = sanitize($_POST['full_name']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $address = sanitize($_POST['address']);
    $father_name = sanitize($_POST['father_name']);
    $mother_name = sanitize($_POST['mother_name']);
    $parent_phone = sanitize($_POST['parent_phone']);
    
    $conn->begin_transaction();
    try {
        $sql = "UPDATE users SET full_name = ?, email = ?, phone = ?, address = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssi", $full_name, $email, $phone, $address, $_SESSION['user_id']);
        $stmt->execute();
        
        $sql = "UPDATE students SET father_name = ?, mother_name = ?, parent_phone = ? WHERE user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssi", $father_name, $mother_name, $parent_phone, $_SESSION['user_id']);
        $stmt->execute();
        
        $conn->commit();
        $_SESSION['full_name'] = $full_name;
        $message = "Profile updated successfully!";
        
        $student_query = $conn->query("SELECT * FROM students WHERE user_id = {$_SESSION['user_id']}");
        $student = $student_query->fetch_assoc();
        $user_query = $conn->query("SELECT * FROM users WHERE id = {$_SESSION['user_id']}");
        $user = $user_query->fetch_assoc();
    } catch (Exception $e) {
        $conn->rollback();
        $error = "Error updating profile!";
    }
}

// Change password
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (password_verify($current_password, $user['password'])) {
        if ($new_password == $confirm_password) {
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
            $error = "New passwords do not match!";
        }
    } else {
        $error = "Current password is incorrect!";
    }
}

// Default password for display
$default_password = strtolower(preg_replace('/[^a-zA-Z]/', '', $user['full_name'])) . '123';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Student Profile - College ERP</title>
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
                    <div class="mb-4 bg-green-100 border-l-4 border-green-500 text-green-700 p-3 sm:p-4 rounded text-sm">
                        <i class="fas fa-check-circle mr-2"></i> <?php echo $message; ?>
                    </div>
                <?php endif; ?>
                <?php if($error): ?>
                    <div class="mb-4 bg-red-100 border-l-4 border-red-500 text-red-700 p-3 sm:p-4 rounded text-sm">
                        <i class="fas fa-exclamation-circle mr-2"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <!-- Profile Information -->
                    <div class="lg:col-span-2">
                        <div class="bg-white rounded-xl shadow-sm p-4 sm:p-6">
                            <h2 class="text-base sm:text-lg font-semibold text-gray-800 mb-4">Profile Information</h2>
                            <form method="POST">
                                <input type="hidden" name="update_profile" value="1">
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Student ID</label>
                                        <input type="text" value="<?php echo $student['student_id']; ?>" disabled class="w-full border rounded-lg px-3 py-2 bg-gray-50 text-sm">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Username</label>
                                        <input type="text" value="<?php echo $user['username']; ?>" disabled class="w-full border rounded-lg px-3 py-2 bg-gray-50 text-sm">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Full Name *</label>
                                        <input type="text" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-green-500">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Email *</label>
                                        <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-green-500">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Phone</label>
                                        <input type="text" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-green-500">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Parent Phone</label>
                                        <input type="text" name="parent_phone" value="<?php echo htmlspecialchars($student['parent_phone']); ?>" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-green-500">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Department</label>
                                        <input type="text" value="<?php echo $student['department']; ?>" disabled class="w-full border rounded-lg px-3 py-2 bg-gray-50 text-sm">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Semester</label>
                                        <input type="text" value="Semester <?php echo $student['semester']; ?>" disabled class="w-full border rounded-lg px-3 py-2 bg-gray-50 text-sm">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Batch Year</label>
                                        <input type="text" value="<?php echo $student['batch_year']; ?>" disabled class="w-full border rounded-lg px-3 py-2 bg-gray-50 text-sm">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Admission Date</label>
                                        <input type="text" value="<?php echo date('d M Y', strtotime($student['admission_date'])); ?>" disabled class="w-full border rounded-lg px-3 py-2 bg-gray-50 text-sm">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Father's Name</label>
                                        <input type="text" name="father_name" value="<?php echo htmlspecialchars($student['father_name']); ?>" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-green-500">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Mother's Name</label>
                                        <input type="text" name="mother_name" value="<?php echo htmlspecialchars($student['mother_name']); ?>" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-green-500">
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Address</label>
                                        <textarea name="address" rows="2" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-green-500"><?php echo htmlspecialchars($user['address']); ?></textarea>
                                    </div>
                                </div>
                                <div class="mt-6 pt-4 border-t">
                                    <button type="submit" class="w-full sm:w-auto px-6 py-2 bg-gradient-to-r from-green-600 to-teal-600 text-white rounded-lg hover:from-green-700 hover:to-teal-700 transition text-sm">
                                        <i class="fas fa-save mr-2"></i> Update Profile
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                    
                    <!-- Right Column -->
                    <div>
                        <!-- Change Password -->
                        <div class="bg-white rounded-xl shadow-sm p-4 sm:p-6 mb-6">
                            <h2 class="text-base sm:text-lg font-semibold text-gray-800 mb-4">Change Password</h2>
                            <form method="POST">
                                <input type="hidden" name="change_password" value="1">
                                <div class="space-y-3 sm:space-y-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Current Password</label>
                                        <input type="password" name="current_password" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-green-500">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">New Password</label>
                                        <input type="password" name="new_password" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-green-500">
                                        <p class="text-xs text-gray-500 mt-1">Minimum 6 characters</p>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Confirm New Password</label>
                                        <input type="password" name="confirm_password" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-green-500">
                                    </div>
                                    <button type="submit" class="w-full px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition text-sm">
                                        <i class="fas fa-lock mr-2"></i> Change Password
                                    </button>
                                </div>
                            </form>
                        </div>
                        
                        <!-- Login Credentials -->
                        <div class="bg-yellow-50 border border-yellow-200 rounded-xl p-4 sm:p-6 mb-6">
                            <h2 class="text-base sm:text-lg font-semibold text-yellow-800 mb-4">Login Credentials</h2>
                            <div class="space-y-3">
                                <div>
                                    <p class="text-xs text-yellow-700">Username</p>
                                    <p class="text-sm font-mono font-bold bg-yellow-100 px-2 sm:px-3 py-1 rounded inline-block break-all"><?php echo $user['username']; ?></p>
                                </div>
                                <div>
                                    <p class="text-xs text-yellow-700">Default Password</p>
                                    <p class="text-sm font-mono font-bold bg-yellow-100 px-2 sm:px-3 py-1 rounded inline-block break-all"><?php echo $default_password; ?></p>
                                    <p class="text-xs text-yellow-600 mt-1">(You can change after first login)</p>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Account Information -->
                        <div class="bg-white rounded-xl shadow-sm p-4 sm:p-6">
                            <h2 class="text-base sm:text-lg font-semibold text-gray-800 mb-4">Account Information</h2>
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
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>