<?php
session_start();
require_once '../config/database.php';

if (!isLoggedIn() || !hasRole('teacher')) {
    redirect('../login.php');
}

$page_title = 'My Courses';

// Get teacher details
$teacher_query = $conn->query("SELECT * FROM teachers WHERE user_id = {$_SESSION['user_id']}");
$teacher = $teacher_query->fetch_assoc();

if (!$teacher) {
    $insert_sql = "INSERT INTO teachers (user_id, teacher_id, department, designation, qualification, joining_date) 
                   VALUES ({$_SESSION['user_id']}, 'TCH" . date('Y') . "001', 'BIT', 'Professor', 'Ph.D', CURDATE())";
    $conn->query($insert_sql);
    $teacher_query = $conn->query("SELECT * FROM teachers WHERE user_id = {$_SESSION['user_id']}");
    $teacher = $teacher_query->fetch_assoc();
}

// Get teacher's courses with statistics
$courses = $conn->query("SELECT c.*, 
                         (SELECT COUNT(*) FROM students WHERE department = c.department AND semester = c.semester) as total_students,
                         (SELECT COUNT(*) FROM attendance WHERE course_id = c.id) as attendance_count,
                         (SELECT COUNT(*) FROM marks WHERE course_id = c.id) as marks_count
                         FROM courses c 
                         WHERE c.teacher_id = {$teacher['id']} 
                         ORDER BY c.semester, c.course_code");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>My Courses - Teacher Panel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        @media (max-width: 640px) {
            .course-card {
                padding: 0.75rem !important;
            }
            .stats-box {
                padding: 0.5rem !important;
            }
            .stats-box p {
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
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6">
                    <?php if($courses && $courses->num_rows > 0): ?>
                        <?php while($course = $courses->fetch_assoc()): ?>
                        <div class="course-card bg-white rounded-xl shadow-sm overflow-hidden hover:shadow-lg transition">
                            <div class="bg-gradient-to-r from-purple-600 to-pink-600 p-3 sm:p-4">
                                <div class="flex justify-between items-start">
                                    <div>
                                        <h3 class="text-base sm:text-lg font-bold text-white"><?php echo strlen($course['course_name']) > 30 ? substr($course['course_name'], 0, 27) . '...' : $course['course_name']; ?></h3>
                                        <p class="text-purple-100 text-xs sm:text-sm"><?php echo $course['course_code']; ?></p>
                                    </div>
                                    <span class="bg-white text-purple-600 px-1.5 sm:px-2 py-0.5 sm:py-1 rounded-full text-[10px] sm:text-xs font-semibold">
                                        Sem <?php echo $course['semester']; ?>
                                    </span>
                                </div>
                            </div>
                            <div class="p-3 sm:p-4">
                                <div class="grid grid-cols-3 gap-2 sm:gap-3 mb-3 sm:mb-4">
                                    <div class="stats-box text-center p-1.5 sm:p-2 bg-blue-50 rounded-lg">
                                        <p class="text-xl sm:text-2xl font-bold text-blue-600"><?php echo $course['credits']; ?></p>
                                        <p class="text-[10px] sm:text-xs text-gray-500">Credits</p>
                                    </div>
                                    <div class="stats-box text-center p-1.5 sm:p-2 bg-green-50 rounded-lg">
                                        <p class="text-xl sm:text-2xl font-bold text-green-600"><?php echo $course['total_students']; ?></p>
                                        <p class="text-[10px] sm:text-xs text-gray-500">Students</p>
                                    </div>
                                    <div class="stats-box text-center p-1.5 sm:p-2 bg-yellow-50 rounded-lg">
                                        <p class="text-xl sm:text-2xl font-bold text-yellow-600"><?php echo $course['attendance_count']; ?></p>
                                        <p class="text-[10px] sm:text-xs text-gray-500">Records</p>
                                    </div>
                                </div>
                                
                                <div class="flex flex-col sm:flex-row gap-2">
                                    <a href="attendance.php?course_id=<?php echo $course['id']; ?>" 
                                       class="flex-1 bg-blue-500 text-white text-center py-2 rounded-lg hover:bg-blue-600 transition text-xs sm:text-sm">
                                        <i class="fas fa-calendar-check mr-1"></i> Attendance
                                    </a>
                                    <a href="marks.php?course_id=<?php echo $course['id']; ?>" 
                                       class="flex-1 bg-green-500 text-white text-center py-2 rounded-lg hover:bg-green-600 transition text-xs sm:text-sm">
                                        <i class="fas fa-chart-line mr-1"></i> Marks
                                    </a>
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="col-span-2 bg-white rounded-xl shadow-sm p-8 sm:p-12 text-center">
                            <i class="fas fa-book-open text-5xl sm:text-6xl text-gray-300 mb-3 sm:mb-4"></i>
                            <h3 class="text-lg sm:text-xl font-semibold text-gray-600">No Courses Assigned</h3>
                            <p class="text-sm text-gray-500 mt-2">You haven't been assigned any courses yet.</p>
                            <p class="text-xs sm:text-sm text-gray-500 mt-1">Please contact the administrator.</p>
                            <a href="../logout.php" class="inline-block mt-4 px-3 sm:px-4 py-1.5 sm:py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition text-xs sm:text-sm">
                                Back to Login
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Quick Info Card - Responsive -->
                <div class="mt-6 bg-gradient-to-r from-blue-50 to-purple-50 rounded-xl p-3 sm:p-4 border border-blue-200">
                    <div class="flex flex-col sm:flex-row items-start">
                        <i class="fas fa-info-circle text-blue-500 text-lg sm:text-xl mr-0 sm:mr-3 mb-2 sm:mb-0"></i>
                        <div>
                            <h3 class="font-semibold text-blue-800 text-sm sm:text-base">Quick Tips:</h3>
                            <ul class="text-xs sm:text-sm text-blue-700 mt-1 space-y-1">
                                <li>• Click on "Attendance" to mark student attendance for this course</li>
                                <li>• Click on "Marks" to enter student exam marks</li>
                                <li>• Statistics show credits, enrolled students, and attendance records</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>