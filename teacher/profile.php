<?php
session_start();
require_once '../config/database.php';

if (!isLoggedIn() || !hasRole('teacher')) {
    redirect('../login.php');
}

$page_title = 'My Profile';
$message = '';
$error = '';

// Get teacher details with error handling
$teacher_query = $conn->query("SELECT * FROM teachers WHERE user_id = {$_SESSION['user_id']}");
if (!$teacher_query) {
    die("Query failed: " . $conn->error);
}
$teacher = $teacher_query->fetch_assoc();

// If teacher not found, create default record
if (!$teacher) {
    $insert_sql = "INSERT INTO teachers (user_id, teacher_id, department, designation, qualification, specialization, joining_date) 
                   VALUES ({$_SESSION['user_id']}, 'TCH" . date('Y') . "001', 'BIT', 'Professor', 'Ph.D', '', CURDATE())";
    $conn->query($insert_sql);
    $teacher_query = $conn->query("SELECT * FROM teachers WHERE user_id = {$_SESSION['user_id']}");
    $teacher = $teacher_query->fetch_assoc();
}

// Get user details
$user_query = $conn->query("SELECT * FROM users WHERE id = {$_SESSION['user_id']}");
$user = $user_query->fetch_assoc();

// Update profile
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $full_name = isset($_POST['full_name']) ? sanitize($_POST['full_name']) : '';
    $email = isset($_POST['email']) ? sanitize($_POST['email']) : '';
    $phone = isset($_POST['phone']) ? sanitize($_POST['phone']) : '';
    $address = isset($_POST['address']) ? sanitize($_POST['address']) : '';
    $qualification = isset($_POST['qualification']) ? sanitize($_POST['qualification']) : '';
    $specialization = isset($_POST['specialization']) ? sanitize($_POST['specialization']) : '';
    
    $conn->begin_transaction();
    try {
        // Update users table
        $sql = "UPDATE users SET full_name = ?, email = ?, phone = ?, address = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssi", $full_name, $email, $phone, $address, $_SESSION['user_id']);
        $stmt->execute();
        
        // Update teachers table - check if specialization column exists
        $check_column = $conn->query("SHOW COLUMNS FROM teachers LIKE 'specialization'");
        if ($check_column && $check_column->num_rows > 0) {
            $sql = "UPDATE teachers SET qualification = ?, specialization = ? WHERE user_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssi", $qualification, $specialization, $_SESSION['user_id']);
        } else {
            $sql = "UPDATE teachers SET qualification = ? WHERE user_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("si", $qualification, $_SESSION['user_id']);
        }
        $stmt->execute();
        
        $conn->commit();
        $_SESSION['full_name'] = $full_name;
        $message = "Profile updated successfully!";
        
        // Refresh data
        $teacher_query = $conn->query("SELECT * FROM teachers WHERE user_id = {$_SESSION['user_id']}");
        $teacher = $teacher_query->fetch_assoc();
        $user_query = $conn->query("SELECT * FROM users WHERE id = {$_SESSION['user_id']}");
        $user = $user_query->fetch_assoc();
    } catch (Exception $e) {
        $conn->rollback();
        $error = "Error updating profile: " . $e->getMessage();
    }
}

// Change password
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $current_password = isset($_POST['current_password']) ? $_POST['current_password'] : '';
    $new_password = isset($_POST['new_password']) ? $_POST['new_password'] : '';
    $confirm_password = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';
    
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

// Get teacher ID safely
$teacher_id = isset($teacher['teacher_id']) ? $teacher['teacher_id'] : 'N/A';
$joining_date = isset($teacher['joining_date']) ? $teacher['joining_date'] : date('Y-m-d');
$department = isset($teacher['department']) ? $teacher['department'] : 'Not Assigned';
$designation = isset($teacher['designation']) ? $teacher['designation'] : 'Not Assigned';
$qualification = isset($teacher['qualification']) ? $teacher['qualification'] : '';
$specialization = isset($teacher['specialization']) ? $teacher['specialization'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Teacher Profile - College ERP</title>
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
                            <h2 class="text-base sm:text-lg font-semibold text-gray-800 mb-4 flex items-center">
                                <i class="fas fa-user-edit text-purple-600 mr-2"></i>
                                Profile Information
                            </h2>
                            <form method="POST">
                                <input type="hidden" name="update_profile" value="1">
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Username</label>
                                        <input type="text" value="<?php echo htmlspecialchars($user['username']); ?>" disabled 
                                               class="w-full border rounded-lg px-3 py-2 bg-gray-100 text-gray-600 text-sm">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Full Name *</label>
                                        <input type="text" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required 
                                               class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 text-sm">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Email *</label>
                                        <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required 
                                               class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 text-sm">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Phone</label>
                                        <input type="text" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>" 
                                               class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 text-sm">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Department</label>
                                        <input type="text" value="<?php echo htmlspecialchars($department); ?>" disabled 
                                               class="w-full border rounded-lg px-3 py-2 bg-gray-100 text-gray-600 text-sm">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Designation</label>
                                        <input type="text" value="<?php echo htmlspecialchars($designation); ?>" disabled 
                                               class="w-full border rounded-lg px-3 py-2 bg-gray-100 text-gray-600 text-sm">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Qualification</label>
                                        <select name="qualification" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-purple-500 text-sm">
                                            <option value="Ph.D" <?php echo $qualification == 'Ph.D' ? 'selected' : ''; ?>>Ph.D</option>
                                            <option value="Masters" <?php echo $qualification == 'Masters' ? 'selected' : ''; ?>>Masters</option>
                                            <option value="Bachelors" <?php echo $qualification == 'Bachelors' ? 'selected' : ''; ?>>Bachelors</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Specialization</label>
                                        <input type="text" name="specialization" value="<?php echo htmlspecialchars($specialization); ?>" 
                                               placeholder="e.g., Artificial Intelligence"
                                               class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 text-sm">
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Address</label>
                                        <textarea name="address" rows="2" 
                                                  class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 text-sm"><?php echo htmlspecialchars($user['address']); ?></textarea>
                                    </div>
                                </div>
                                <div class="mt-6 pt-4 border-t">
                                    <button type="submit" class="w-full sm:w-auto px-6 py-2 bg-gradient-to-r from-purple-600 to-pink-600 text-white rounded-lg hover:from-purple-700 hover:to-pink-700 transition transform hover:scale-105 text-sm">
                                        <i class="fas fa-save mr-2"></i> Update Profile
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                    
                    <!-- Change Password & Account Info -->
                    <div>
                        <div class="bg-white rounded-xl shadow-sm p-4 sm:p-6 mb-6">
                            <h2 class="text-base sm:text-lg font-semibold text-gray-800 mb-4 flex items-center">
                                <i class="fas fa-key text-purple-600 mr-2"></i>
                                Change Password
                            </h2>
                            <form method="POST">
                                <input type="hidden" name="change_password" value="1">
                                <div class="space-y-3 sm:space-y-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Current Password</label>
                                        <input type="password" name="current_password" required 
                                               class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 text-sm">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">New Password</label>
                                        <input type="password" name="new_password" required 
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
                        
                        <div class="bg-white rounded-xl shadow-sm p-4 sm:p-6">
                            <h2 class="text-base sm:text-lg font-semibold text-gray-800 mb-4 flex items-center">
                                <i class="fas fa-info-circle text-purple-600 mr-2"></i>
                                Account Information
                            </h2>
                            <div class="space-y-3">
                                <div>
                                    <p class="text-xs text-gray-500">Teacher ID</p>
                                    <p class="text-xs sm:text-sm font-mono font-semibold text-gray-800 break-all"><?php echo htmlspecialchars($teacher_id); ?></p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500">Joined Date</p>
                                    <p class="text-xs sm:text-sm font-medium text-gray-800"><?php echo date('F j, Y', strtotime($joining_date)); ?></p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500">Role</p>
                                    <p class="text-xs sm:text-sm font-medium text-gray-800">Teacher</p>
                                </div>
                                <div class="pt-3 border-t">
                                    <p class="text-xs text-gray-500">Last Login</p>
                                    <p class="text-xs sm:text-sm font-medium text-gray-800"><?php echo $user['last_login'] ? date('F j, Y, g:i a', strtotime($user['last_login'])) : 'First login'; ?></p>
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