<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit();
}

$page_title = 'Teacher Dashboard';

// Get teacher details
$teacher_query = $conn->query("SELECT * FROM teachers WHERE user_id = {$_SESSION['user_id']}");
if (!$teacher_query) {
    die("Query failed: " . $conn->error);
}

$teacher = $teacher_query->fetch_assoc();

// If teacher not found, show error message
if (!$teacher) {
    echo '<div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-4">
            <p class="font-bold">Error: Teacher profile not found!</p>
            <p>Please contact the administrator to set up your teacher profile.</p>
            <a href="../logout.php" class="mt-2 inline-block bg-red-600 text-white px-4 py-2 rounded">Logout</a>
          </div>';
    exit();
}

// Get teacher's courses
$courses_query = $conn->query("SELECT * FROM courses WHERE teacher_id = {$teacher['id']} ORDER BY semester, course_code");
if (!$courses_query) {
    $courses_query = $conn->query("SELECT * FROM courses WHERE teacher_id = 0");
}
$courses = $courses_query;

// Get today's attendance count
$today = date('Y-m-d');
$today_attendance = 0;
$attendance_query = $conn->query("SELECT COUNT(*) as count FROM attendance WHERE marked_by = {$teacher['id']} AND date = '$today'");
if ($attendance_query) {
    $today_attendance = $attendance_query->fetch_assoc()['count'];
}

// Get total students taught (from students table by department and semester)
$total_students = 0;
if ($courses && $courses->num_rows > 0) {
    $courses->data_seek(0);
    while ($course = $courses->fetch_assoc()) {
        $students_count_query = $conn->query("SELECT COUNT(*) as count FROM students WHERE department = '{$course['department']}' AND semester = {$course['semester']}");
        if ($students_count_query) {
            $total_students += $students_count_query->fetch_assoc()['count'];
        }
    }
    $courses->data_seek(0);
}

// Get pending evaluations (same as total students)
$pending_evaluations = $total_students;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Teacher Dashboard - College ERP</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        @media (max-width: 640px) {
            .stat-card {
                padding: 0.75rem !important;
            }
            .stat-card h3 {
                font-size: 1.25rem !important;
            }
            .course-card {
                padding: 0.75rem !important;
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
                <div class="bg-gradient-to-r from-purple-600 to-pink-600 rounded-xl sm:rounded-2xl p-4 sm:p-6 mb-6 text-white">
                    <div class="flex justify-between items-center">
                        <div>
                            <h2 class="text-lg sm:text-2xl font-bold mb-1">Welcome back, <?php echo $_SESSION['full_name']; ?>!</h2>
                            <p class="text-purple-100 text-xs sm:text-sm">
                                Department: <?php echo $teacher['department'] ?? 'Not Assigned'; ?> | 
                                <?php echo $teacher['designation'] ?? 'Teacher'; ?>
                            </p>
                        </div>
                        <i class="fas fa-chalkboard-user text-4xl sm:text-6xl opacity-20 hidden sm:block"></i>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-6 mb-6">
                    <div class="stat-card bg-white rounded-xl shadow-sm p-3 sm:p-6 hover:shadow-lg transition">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-500 text-xs sm:text-sm">My Courses</p>
                                <h3 class="text-xl sm:text-3xl font-bold text-gray-800"><?php echo $courses->num_rows; ?></h3>
                            </div>
                            <div class="bg-blue-100 p-2 sm:p-3 rounded-full">
                                <i class="fas fa-book-open text-blue-600 text-base sm:text-xl"></i>
                            </div>
                        </div>
                    </div>

                    <div class="stat-card bg-white rounded-xl shadow-sm p-3 sm:p-6 hover:shadow-lg transition">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-500 text-xs sm:text-sm">Total Students</p>
                                <h3 class="text-xl sm:text-3xl font-bold text-gray-800"><?php echo $total_students; ?></h3>
                            </div>
                            <div class="bg-green-100 p-2 sm:p-3 rounded-full">
                                <i class="fas fa-users text-green-600 text-base sm:text-xl"></i>
                            </div>
                        </div>
                    </div>

                    <div class="stat-card bg-white rounded-xl shadow-sm p-3 sm:p-6 hover:shadow-lg transition">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-500 text-xs sm:text-sm">Today's Attendance</p>
                                <h3 class="text-xl sm:text-3xl font-bold text-gray-800"><?php echo $today_attendance; ?></h3>
                            </div>
                            <div class="bg-yellow-100 p-2 sm:p-3 rounded-full">
                                <i class="fas fa-calendar-check text-yellow-600 text-base sm:text-xl"></i>
                            </div>
                        </div>
                    </div>

                    <div class="stat-card bg-white rounded-xl shadow-sm p-3 sm:p-6 hover:shadow-lg transition">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-500 text-xs sm:text-sm">Students to Evaluate</p>
                                <h3 class="text-xl sm:text-3xl font-bold text-gray-800"><?php echo $pending_evaluations; ?></h3>
                            </div>
                            <div class="bg-red-100 p-2 sm:p-3 rounded-full">
                                <i class="fas fa-tasks text-red-600 text-base sm:text-xl"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- My Courses Section -->
                <div class="bg-white rounded-xl shadow-sm p-4 sm:p-6 mb-6">
                    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2 mb-4">
                        <h2 class="text-base sm:text-lg font-semibold text-gray-800">My Courses</h2>
                        <a href="my_courses.php" class="text-purple-600 hover:text-purple-800 text-xs sm:text-sm">View All →</a>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
                        <?php if ($courses && $courses->num_rows > 0): ?>
                            <?php $courses->data_seek(0);
                            while ($course = $courses->fetch_assoc()): ?>
                                <div class="course-card border rounded-lg p-3 sm:p-4 hover:shadow-md transition">
                                    <div class="flex justify-between items-start mb-2">
                                        <div>
                                            <h3 class="text-sm sm:text-base font-semibold text-gray-800">
                                                <?php echo strlen($course['course_name']) > 25 ? substr($course['course_name'], 0, 22) . '...' : $course['course_name']; ?>
                                            </h3>
                                            <p class="text-xs text-gray-500"><?php echo $course['course_code']; ?></p>
                                        </div>
                                        <span class="px-1.5 sm:px-2 py-0.5 sm:py-1 bg-purple-100 text-purple-800 text-[10px] sm:text-xs rounded-full">
                                            Sem <?php echo $course['semester']; ?>
                                        </span>
                                    </div>
                                    <p class="text-xs sm:text-sm text-gray-600 mb-3">Credits: <?php echo $course['credits']; ?></p>
                                    <div class="flex space-x-2">
                                        <a href="attendance.php?course_id=<?php echo $course['id']; ?>"
                                            class="text-[10px] sm:text-xs bg-blue-100 text-blue-700 px-1.5 sm:px-2 py-1 rounded hover:bg-blue-200">
                                            <i class="fas fa-calendar-check mr-1"></i> Attendance
                                        </a>
                                        <a href="marks.php?course_id=<?php echo $course['id']; ?>"
                                            class="text-[10px] sm:text-xs bg-green-100 text-green-700 px-1.5 sm:px-2 py-1 rounded hover:bg-green-200">
                                            <i class="fas fa-chart-line mr-1"></i> Marks
                                        </a>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="col-span-3 text-center py-6 sm:py-8 text-gray-500">
                                <i class="fas fa-book-open text-3xl sm:text-4xl mb-2"></i>
                                <p class="text-sm">No courses assigned yet. Please contact admin.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Quick Actions & Schedule -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <div class="bg-white rounded-xl shadow-sm p-4 sm:p-6">
                        <h2 class="text-base sm:text-lg font-semibold text-gray-800 mb-4">Quick Actions</h2>
                        <div class="grid grid-cols-2 gap-2 sm:gap-3">
                            <a href="attendance.php" class="bg-blue-50 p-3 sm:p-4 rounded-lg text-center hover:bg-blue-100 transition">
                                <i class="fas fa-calendar-check text-xl sm:text-2xl text-blue-600 mb-1 sm:mb-2"></i>
                                <p class="text-xs sm:text-sm font-medium text-gray-700">Take Attendance</p>
                            </a>
                            <a href="marks.php" class="bg-green-50 p-3 sm:p-4 rounded-lg text-center hover:bg-green-100 transition">
                                <i class="fas fa-chart-line text-xl sm:text-2xl text-green-600 mb-1 sm:mb-2"></i>
                                <p class="text-xs sm:text-sm font-medium text-gray-700">Enter Marks</p>
                            </a>
                            <a href="my_courses.php" class="bg-purple-50 p-3 sm:p-4 rounded-lg text-center hover:bg-purple-100 transition">
                                <i class="fas fa-book-open text-xl sm:text-2xl text-purple-600 mb-1 sm:mb-2"></i>
                                <p class="text-xs sm:text-sm font-medium text-gray-700">View Courses</p>
                            </a>
                            <a href="profile.php" class="bg-yellow-50 p-3 sm:p-4 rounded-lg text-center hover:bg-yellow-100 transition">
                                <i class="fas fa-user-edit text-xl sm:text-2xl text-yellow-600 mb-1 sm:mb-2"></i>
                                <p class="text-xs sm:text-sm font-medium text-gray-700">Update Profile</p>
                            </a>
                        </div>
                    </div>

                    <div class="bg-white rounded-xl shadow-sm p-4 sm:p-6">
                        <h2 class="text-base sm:text-lg font-semibold text-gray-800 mb-4">Today's Schedule</h2>
                        <div class="space-y-2 sm:space-y-3">
                            <?php
                            $today_name = strtolower(date('l'));
                            $schedule_query = $conn->query("SELECT t.*, c.course_name, c.course_code 
                                                          FROM timetable t 
                                                          JOIN courses c ON t.course_id = c.id 
                                                          WHERE t.teacher_id = {$teacher['id']} AND t.day_of_week = '$today_name' 
                                                          ORDER BY t.start_time");
                            if ($schedule_query && $schedule_query->num_rows > 0):
                                while ($class = $schedule_query->fetch_assoc()):
                            ?>
                                <div class="flex items-center justify-between p-2 sm:p-3 bg-gray-50 rounded-lg">
                                    <div class="flex items-center space-x-2 sm:space-x-3">
                                        <div class="w-14 sm:w-16 text-center">
                                            <p class="text-xs sm:text-sm font-bold text-gray-800">
                                                <?php echo date('h:i A', strtotime($class['start_time'])); ?>
                                            </p>
                                            <p class="text-[10px] sm:text-xs text-gray-500">
                                                <?php echo date('h:i A', strtotime($class['end_time'])); ?>
                                            </p>
                                        </div>
                                        <div>
                                            <p class="text-xs sm:text-sm font-medium text-gray-800">
                                                <?php echo strlen($class['course_name']) > 20 ? substr($class['course_name'], 0, 17) . '...' : $class['course_name']; ?>
                                            </p>
                                            <p class="text-[10px] sm:text-xs text-gray-500">
                                                <?php echo $class['course_code']; ?> | Room <?php echo $class['room_no']; ?>
                                            </p>
                                        </div>
                                    </div>
                                    <span class="px-1.5 sm:px-2 py-0.5 text-[10px] sm:text-xs bg-green-100 text-green-700 rounded-full">Today</span>
                                </div>
                            <?php 
                                endwhile;
                            else:
                            ?>
                                <div class="text-center py-4 sm:py-6 text-gray-500">
                                    <i class="fas fa-clock text-2xl sm:text-3xl mb-2"></i>
                                    <p class="text-xs sm:text-sm">No classes scheduled for today.</p>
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