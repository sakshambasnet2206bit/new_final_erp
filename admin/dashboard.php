<?php
session_start();
require_once '../config/database.php';

if (!isLoggedIn() || !hasRole('admin')) {
    redirect('../login.php');
}

$page_title = 'Dashboard';

// Get statistics with error handling
$total_students = 0;
$students_result = $conn->query("SELECT COUNT(*) as count FROM students");
if ($students_result) {
    $total_students = $students_result->fetch_assoc()['count'];
}

$total_teachers = 0;
$teachers_result = $conn->query("SELECT COUNT(*) as count FROM teachers");
if ($teachers_result) {
    $total_teachers = $teachers_result->fetch_assoc()['count'];
}

$total_courses = 0;
$courses_result = $conn->query("SELECT COUNT(*) as count FROM courses");
if ($courses_result) {
    $total_courses = $courses_result->fetch_assoc()['count'];
}

// FIXED: Fee collected query - sum of all paid amounts
$total_fees_collected = 0;
$fees_collected_result = $conn->query("SELECT SUM(paid_amount) as total FROM fees");
if ($fees_collected_result) {
    $row = $fees_collected_result->fetch_assoc();
    $total_fees_collected = $row['total'] ?? 0;
}

// FIXED: Fee pending query - sum of all unpaid amounts
$total_fees_pending = 0;
$fees_pending_result = $conn->query("SELECT SUM(amount - paid_amount) as total FROM fees WHERE payment_status != 'paid'");
if ($fees_pending_result) {
    $row = $fees_pending_result->fetch_assoc();
    $total_fees_pending = $row['total'] ?? 0;
}

// Get recent activities
$recent_students = $conn->query("SELECT s.*, u.full_name FROM students s JOIN users u ON s.user_id = u.id ORDER BY s.id DESC LIMIT 5");
$recent_teachers = $conn->query("SELECT t.*, u.full_name FROM teachers t JOIN users u ON t.user_id = u.id ORDER BY t.id DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Admin Dashboard - College ERP</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        @media (max-width: 640px) {
            .stat-card {
                padding: 0.75rem !important;
            }
            .stat-card h3 {
                font-size: 1.25rem !important;
            }
            .stat-card p.text-sm {
                font-size: 0.7rem !important;
            }
        }
    </style>
</head>
<body class="bg-gray-100">
    <div class="flex h-screen overflow-hidden">
        <?php include 'sidebar.php'; ?>
        
        <div class="flex-1 overflow-y-auto">
            <?php include 'topbar.php'; ?>
            
            <div class="p-4 sm:p-6">
                <!-- Welcome Banner -->
                <div class="bg-gradient-to-r from-indigo-600 to-purple-600 rounded-xl sm:rounded-2xl p-4 sm:p-6 mb-6 text-white">
                    <div class="flex justify-between items-center">
                        <div>
                            <h2 class="text-lg sm:text-2xl font-bold mb-1">Welcome back, <?php echo $_SESSION['full_name']; ?>!</h2>
                            <p class="text-indigo-100 text-xs sm:text-sm">Here's what's happening with your college today.</p>
                        </div>
                        <i class="fas fa-chalkboard-user text-4xl sm:text-6xl opacity-20 hidden sm:block"></i>
                    </div>
                </div>
                
                <!-- Statistics Cards -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-6 mb-6">
                    <div class="stat-card bg-white rounded-xl shadow-sm p-3 sm:p-6 hover:shadow-lg transition">
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="text-gray-500 text-xs sm:text-sm">Total Students</p>
                                <h3 class="text-xl sm:text-3xl font-bold text-gray-800"><?php echo $total_students; ?></h3>
                            </div>
                            <div class="bg-blue-100 p-2 sm:p-3 rounded-full">
                                <i class="fas fa-users text-blue-600 text-base sm:text-xl"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card bg-white rounded-xl shadow-sm p-3 sm:p-6 hover:shadow-lg transition">
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="text-gray-500 text-xs sm:text-sm">Total Teachers</p>
                                <h3 class="text-xl sm:text-3xl font-bold text-gray-800"><?php echo $total_teachers; ?></h3>
                            </div>
                            <div class="bg-green-100 p-2 sm:p-3 rounded-full">
                                <i class="fas fa-chalkboard-user text-green-600 text-base sm:text-xl"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card bg-white rounded-xl shadow-sm p-3 sm:p-6 hover:shadow-lg transition">
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="text-gray-500 text-xs sm:text-sm">Total Courses</p>
                                <h3 class="text-xl sm:text-3xl font-bold text-gray-800"><?php echo $total_courses; ?></h3>
                            </div>
                            <div class="bg-purple-100 p-2 sm:p-3 rounded-full">
                                <i class="fas fa-book text-purple-600 text-base sm:text-xl"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card bg-white rounded-xl shadow-sm p-3 sm:p-6 hover:shadow-lg transition">
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="text-gray-500 text-xs sm:text-sm">Fees Collected</p>
                                <h3 class="text-base sm:text-3xl font-bold text-gray-800">
                                    ₹<?php echo number_format($total_fees_collected, 2); ?>
                                </h3>
                            </div>
                            <div class="bg-yellow-100 p-2 sm:p-3 rounded-full">
                                <i class="fas fa-rupee-sign text-yellow-600 text-base sm:text-xl"></i>
                            </div>
                        </div>
                        <div class="mt-2">
                            <p class="text-xs text-gray-500">Pending: ₹<?php echo number_format($total_fees_pending, 2); ?></p>
                        </div>
                    </div>
                </div>
                
                <!-- Quick Actions -->
                <div class="bg-white rounded-xl shadow-sm p-4 sm:p-6 mb-6">
                    <h2 class="text-base sm:text-lg font-semibold text-gray-800 mb-3 sm:mb-4">Quick Actions</h2>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 sm:gap-4">
                        <a href="manage_students.php" class="bg-indigo-50 p-3 sm:p-4 rounded-lg text-center hover:bg-indigo-100 transition">
                            <i class="fas fa-user-plus text-indigo-600 text-xl sm:text-2xl mb-1"></i>
                            <p class="text-xs sm:text-sm font-medium text-gray-700">Add Student</p>
                        </a>
                        <a href="manage_teachers.php" class="bg-purple-50 p-3 sm:p-4 rounded-lg text-center hover:bg-purple-100 transition">
                            <i class="fas fa-chalkboard-user text-purple-600 text-xl sm:text-2xl mb-1"></i>
                            <p class="text-xs sm:text-sm font-medium text-gray-700">Add Teacher</p>
                        </a>
                        <a href="manage_courses.php" class="bg-green-50 p-3 sm:p-4 rounded-lg text-center hover:bg-green-100 transition">
                            <i class="fas fa-book-open text-green-600 text-xl sm:text-2xl mb-1"></i>
                            <p class="text-xs sm:text-sm font-medium text-gray-700">Add Course</p>
                        </a>
                        <a href="fees_management.php" class="bg-yellow-50 p-3 sm:p-4 rounded-lg text-center hover:bg-yellow-100 transition">
                            <i class="fas fa-file-invoice-dollar text-yellow-600 text-xl sm:text-2xl mb-1"></i>
                            <p class="text-xs sm:text-sm font-medium text-gray-700">Generate Fees</p>
                        </a>
                    </div>
                </div>
                
                <!-- Recent Activities -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <div class="bg-white rounded-xl shadow-sm p-4 sm:p-6">
                        <h2 class="text-base sm:text-lg font-semibold text-gray-800 mb-3 sm:mb-4">Recent Students</h2>
                        <div class="space-y-3">
                            <?php if($recent_students && $recent_students->num_rows > 0): ?>
                                <?php while($student = $recent_students->fetch_assoc()): ?>
                                <div class="flex items-center justify-between p-2 sm:p-3 hover:bg-gray-50 rounded-lg">
                                    <div class="flex items-center space-x-2 sm:space-x-3">
                                        <div class="w-8 h-8 sm:w-10 sm:h-10 bg-blue-100 rounded-full flex items-center justify-center">
                                            <i class="fas fa-user-graduate text-blue-600 text-sm sm:text-base"></i>
                                        </div>
                                        <div>
                                            <p class="text-sm sm:text-base font-medium text-gray-800">
                                                <?php echo strlen($student['full_name']) > 20 ? substr($student['full_name'], 0, 18) . '...' : $student['full_name']; ?>
                                            </p>
                                            <p class="text-xs text-gray-500">
                                                <?php echo $student['student_id']; ?> | <?php echo $student['department']; ?>
                                            </p>
                                        </div>
                                    </div>
                                    <span class="text-xs text-gray-400">New</span>
                                </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <div class="text-center py-4 text-gray-500">
                                    <p>No students added yet</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="bg-white rounded-xl shadow-sm p-4 sm:p-6">
                        <h2 class="text-base sm:text-lg font-semibold text-gray-800 mb-3 sm:mb-4">Recent Teachers</h2>
                        <div class="space-y-3">
                            <?php if($recent_teachers && $recent_teachers->num_rows > 0): ?>
                                <?php while($teacher = $recent_teachers->fetch_assoc()): ?>
                                <div class="flex items-center justify-between p-2 sm:p-3 hover:bg-gray-50 rounded-lg">
                                    <div class="flex items-center space-x-2 sm:space-x-3">
                                        <div class="w-8 h-8 sm:w-10 sm:h-10 bg-purple-100 rounded-full flex items-center justify-center">
                                            <i class="fas fa-chalkboard-user text-purple-600 text-sm sm:text-base"></i>
                                        </div>
                                        <div>
                                            <p class="text-sm sm:text-base font-medium text-gray-800">
                                                <?php echo strlen($teacher['full_name']) > 20 ? substr($teacher['full_name'], 0, 18) . '...' : $teacher['full_name']; ?>
                                            </p>
                                            <p class="text-xs text-gray-500">
                                                <?php echo $teacher['teacher_id']; ?> | <?php echo $teacher['department']; ?>
                                            </p>
                                        </div>
                                    </div>
                                    <span class="text-xs text-gray-400">New</span>
                                </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <div class="text-center py-4 text-gray-500">
                                    <p>No teachers added yet</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>