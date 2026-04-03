<?php
session_start();
require_once '../config/database.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: ../login.php");
    exit();
}

$page_title = 'Student Dashboard';

// Get student details
$student_query = $conn->query("SELECT * FROM students WHERE user_id = {$_SESSION['user_id']}");
if (!$student_query) {
    die("Query failed: " . $conn->error);
}
$student = $student_query->fetch_assoc();

if (!$student) {
    // Create default student record if not exists
    $user = $conn->query("SELECT * FROM users WHERE id = {$_SESSION['user_id']}")->fetch_assoc();
    $insert_sql = "INSERT INTO students (user_id, student_id, department, semester, batch_year, admission_date) 
                   VALUES ({$_SESSION['user_id']}, 'STU" . date('Y') . "001', 'BIT', 1, " . date('Y') . ", CURDATE())";
    $conn->query($insert_sql);
    $student_query = $conn->query("SELECT * FROM students WHERE user_id = {$_SESSION['user_id']}");
    $student = $student_query->fetch_assoc();
}

// Get attendance summary
$attendance_query = $conn->query("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present,
    SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent,
    SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late
FROM attendance WHERE student_id = {$student['id']}");
$attendance = $attendance_query->fetch_assoc();
$total_classes = $attendance['total'] ?? 0;
$present = $attendance['present'] ?? 0;
$attendance_percentage = $total_classes > 0 ? ($present / $total_classes) * 100 : 0;

// Get marks summary
$marks_query = $conn->query("SELECT AVG((marks_obtained / max_marks) * 100) as avg_percentage FROM marks WHERE student_id = {$student['id']}");
$marks_avg = $marks_query->fetch_assoc()['avg_percentage'] ?? 0;

// Get fee status
$fee_query = $conn->query("SELECT SUM(amount) as total, SUM(paid_amount) as paid, 
                           SUM(amount - paid_amount) as pending,
                           CASE WHEN SUM(amount - paid_amount) = 0 THEN 'paid' ELSE 'pending' END as status
                           FROM fees WHERE student_id = {$student['id']}");
$fee = $fee_query->fetch_assoc();

// Get enrolled courses
$courses = $conn->query("SELECT c.* FROM courses c 
                         WHERE c.department = '{$student['department']}' AND c.semester = {$student['semester']}
                         ORDER BY c.course_code");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Student Dashboard - College ERP</title>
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
        }
    </style>
</head>
<body class="bg-gray-100">
    <div class="flex h-screen overflow-hidden">
        <?php include 'sidebar.php'; ?>
        
        <div class="flex-1 overflow-y-auto">
            <?php include 'topbar.php'; ?>
            
            <div class="p-4 sm:p-6">
                <!-- Welcome Banner - Responsive -->
                <div class="bg-gradient-to-r from-green-600 to-teal-600 rounded-xl sm:rounded-2xl p-4 sm:p-6 mb-6 text-white">
                    <div class="flex justify-between items-center">
                        <div>
                            <h2 class="text-lg sm:text-2xl font-bold mb-1">Welcome, <?php echo $_SESSION['full_name']; ?>!</h2>
                            <p class="text-green-100 text-xs sm:text-sm">Student ID: <?php echo $student['student_id']; ?> | <?php echo $student['department']; ?> - Semester <?php echo $student['semester']; ?></p>
                            <p class="text-green-100 text-xs sm:text-sm mt-1">Batch: <?php echo $student['batch_year']; ?></p>
                        </div>
                        <i class="fas fa-user-graduate text-4xl sm:text-6xl opacity-20 hidden sm:block"></i>
                    </div>
                </div>

                <!-- Statistics Cards - Responsive -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-6 mb-6">
                    <div class="stat-card bg-white rounded-xl shadow-sm p-3 sm:p-6 hover:shadow-lg transition">
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="text-gray-500 text-xs sm:text-sm">Attendance</p>
                                <h3 class="text-xl sm:text-3xl font-bold text-gray-800"><?php echo number_format($attendance_percentage, 1); ?>%</h3>
                            </div>
                            <div class="bg-blue-100 p-2 sm:p-3 rounded-full">
                                <i class="fas fa-calendar-check text-blue-600 text-base sm:text-xl"></i>
                            </div>
                        </div>
                        <div class="mt-2 sm:mt-3 w-full bg-gray-200 rounded-full h-1.5 sm:h-2">
                            <div class="bg-blue-600 h-1.5 sm:h-2 rounded-full" style="width: <?php echo $attendance_percentage; ?>%"></div>
                        </div>
                        <p class="text-xs text-gray-500 mt-1 sm:mt-2">Present: <?php echo $present; ?> / <?php echo $total_classes; ?> days</p>
                    </div>

                    <div class="stat-card bg-white rounded-xl shadow-sm p-3 sm:p-6 hover:shadow-lg transition">
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="text-gray-500 text-xs sm:text-sm">Average Marks</p>
                                <h3 class="text-xl sm:text-3xl font-bold text-gray-800"><?php echo number_format($marks_avg, 1); ?>%</h3>
                            </div>
                            <div class="bg-green-100 p-2 sm:p-3 rounded-full">
                                <i class="fas fa-chart-line text-green-600 text-base sm:text-xl"></i>
                            </div>
                        </div>
                        <p class="text-xs text-gray-500 mt-2">Overall academic performance</p>
                    </div>

                    <div class="stat-card bg-white rounded-xl shadow-sm p-3 sm:p-6 hover:shadow-lg transition">
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="text-gray-500 text-xs sm:text-sm">Fee Status</p>
                                <h3 class="text-lg sm:text-3xl font-bold <?php echo ($fee['status'] ?? 'pending') == 'paid' ? 'text-green-600' : 'text-red-600'; ?>">
                                    <?php echo ucfirst($fee['status'] ?? 'Pending'); ?>
                                </h3>
                            </div>
                            <div class="bg-yellow-100 p-2 sm:p-3 rounded-full">
                                <i class="fas fa-wallet text-yellow-600 text-base sm:text-xl"></i>
                            </div>
                        </div>
                        <?php if ($fee): ?>
                            <p class="text-xs text-gray-500 mt-2">Paid: ₹<?php echo number_format($fee['paid'] ?? 0, 2); ?> / ₹<?php echo number_format($fee['total'] ?? 0, 2); ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="stat-card bg-white rounded-xl shadow-sm p-3 sm:p-6 hover:shadow-lg transition">
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="text-gray-500 text-xs sm:text-sm">Courses</p>
                                <h3 class="text-xl sm:text-3xl font-bold text-gray-800"><?php echo $courses->num_rows; ?></h3>
                            </div>
                            <div class="bg-purple-100 p-2 sm:p-3 rounded-full">
                                <i class="fas fa-book-open text-purple-600 text-base sm:text-xl"></i>
                            </div>
                        </div>
                        <p class="text-xs text-gray-500 mt-2">Enrolled this semester</p>
                    </div>
                </div>

                <!-- Quick Links - Responsive -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 sm:gap-4 mb-6">
                    <a href="view_attendance.php" class="bg-white rounded-xl shadow-sm p-3 sm:p-4 text-center hover:shadow-lg transition group">
                        <i class="fas fa-calendar-check text-xl sm:text-2xl text-blue-500 mb-1 sm:mb-2 group-hover:scale-110 transition"></i>
                        <p class="text-xs sm:text-sm font-medium text-gray-700">View Attendance</p>
                        <p class="text-xs text-gray-500 hidden sm:block">Check your records</p>
                    </a>

                    <a href="view_marks.php" class="bg-white rounded-xl shadow-sm p-3 sm:p-4 text-center hover:shadow-lg transition group">
                        <i class="fas fa-chart-line text-xl sm:text-2xl text-green-500 mb-1 sm:mb-2 group-hover:scale-110 transition"></i>
                        <p class="text-xs sm:text-sm font-medium text-gray-700">View Marks</p>
                        <p class="text-xs text-gray-500 hidden sm:block">Check exam results</p>
                    </a>

                    <a href="view_fees.php" class="bg-white rounded-xl shadow-sm p-3 sm:p-4 text-center hover:shadow-lg transition group">
                        <i class="fas fa-rupee-sign text-xl sm:text-2xl text-yellow-500 mb-1 sm:mb-2 group-hover:scale-110 transition"></i>
                        <p class="text-xs sm:text-sm font-medium text-gray-700">View Fees</p>
                        <p class="text-xs text-gray-500 hidden sm:block">Payment status</p>
                    </a>

                    <a href="my_courses.php" class="bg-white rounded-xl shadow-sm p-3 sm:p-4 text-center hover:shadow-lg transition group">
                        <i class="fas fa-book-open text-xl sm:text-2xl text-purple-500 mb-1 sm:mb-2 group-hover:scale-110 transition"></i>
                        <p class="text-xs sm:text-sm font-medium text-gray-700">My Courses</p>
                        <p class="text-xs text-gray-500 hidden sm:block">Enrolled courses</p>
                    </a>
                </div>

                <!-- Current Semester Courses - Responsive -->
                <div class="bg-white rounded-xl shadow-sm p-4 sm:p-6">
                    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2 mb-4">
                        <h2 class="text-base sm:text-lg font-semibold text-gray-800">Current Semester Courses</h2>
                        <a href="my_courses.php" class="text-xs sm:text-sm text-green-600 hover:text-green-800">View All →</a>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
                        <?php if ($courses && $courses->num_rows > 0): ?>
                            <?php while ($course = $courses->fetch_assoc()): ?>
                                <div class="border rounded-lg p-3 sm:p-4 hover:shadow-md transition">
                                    <div class="flex justify-between items-start mb-2">
                                        <div>
                                            <h3 class="text-sm sm:text-base font-semibold text-gray-800"><?php echo strlen($course['course_name']) > 25 ? substr($course['course_name'], 0, 22) . '...' : $course['course_name']; ?></h3>
                                            <p class="text-xs text-gray-500"><?php echo $course['course_code']; ?></p>
                                        </div>
                                        <span class="px-1.5 sm:px-2 py-0.5 sm:py-1 bg-green-100 text-green-800 text-xs rounded-full"><?php echo $course['credits']; ?> Credits</span>
                                    </div>
                                    <div class="mt-2 sm:mt-3 flex justify-between text-xs sm:text-sm text-gray-600">
                                        <span><i class="fas fa-clock mr-1"></i> Theory: <?php echo $course['theory_hours'] ?? 3; ?> hrs</span>
                                        <span><i class="fas fa-flask mr-1"></i> Practical: <?php echo $course['practical_hours'] ?? 2; ?> hrs</span>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="col-span-3 text-center py-6 sm:py-8 text-gray-500">
                                <i class="fas fa-book-open text-3xl sm:text-4xl mb-2"></i>
                                <p class="text-sm">No courses enrolled for this semester.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>