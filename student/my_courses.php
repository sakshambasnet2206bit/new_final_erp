<?php
session_start();
require_once '../config/database.php';

if (!isLoggedIn() || !hasRole('student')) {
    redirect('../login.php');
}

$page_title = 'My Courses';

// Get student details
$student_query = $conn->query("SELECT * FROM students WHERE user_id = {$_SESSION['user_id']}");
$student = $student_query->fetch_assoc();
$student_id = $student['id'];

// Get enrolled courses
$courses = $conn->query("SELECT c.*, 
                         (SELECT COUNT(*) FROM attendance WHERE course_id = c.id AND student_id = $student_id) as attended_classes,
                         (SELECT COUNT(*) FROM attendance WHERE course_id = c.id AND student_id = $student_id AND status = 'present') as present_classes,
                         (SELECT AVG((marks_obtained / max_marks) * 100) FROM marks WHERE course_id = c.id AND student_id = $student_id) as avg_marks
                         FROM courses c 
                         WHERE c.department = '{$student['department']}' AND c.semester = {$student['semester']}
                         ORDER BY c.course_code");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>My Courses - Student Panel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100">
    <div class="flex h-screen overflow-hidden">
        <?php include 'sidebar.php'; ?>
        
        <div class="flex-1 overflow-y-auto">
            <?php include 'topbar.php'; ?>
            
            <div class="p-4 sm:p-6">
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6">
                    <?php if($courses && $courses->num_rows > 0): ?>
                        <?php while($course = $courses->fetch_assoc()): 
                            $attendance_percentage = $course['attended_classes'] > 0 ? ($course['present_classes'] / $course['attended_classes']) * 100 : 0;
                        ?>
                        <div class="bg-white rounded-xl shadow-sm overflow-hidden hover:shadow-lg transition">
                            <div class="bg-gradient-to-r from-blue-600 to-indigo-600 p-3 sm:p-4">
                                <div class="flex justify-between items-start">
                                    <div>
                                        <h3 class="text-base sm:text-lg font-bold text-white"><?php echo strlen($course['course_name']) > 30 ? substr($course['course_name'], 0, 27) . '...' : $course['course_name']; ?></h3>
                                        <p class="text-blue-100 text-xs sm:text-sm"><?php echo $course['course_code']; ?></p>
                                    </div>
                                    <span class="bg-white text-blue-600 px-1.5 sm:px-2 py-0.5 sm:py-1 rounded-full text-xs font-semibold">
                                        <?php echo $course['credits']; ?> Credits
                                    </span>
                                </div>
                            </div>
                            <div class="p-3 sm:p-4">
                                <div class="grid grid-cols-2 gap-3 sm:gap-4 mb-3 sm:mb-4">
                                    <div class="text-center p-2 bg-blue-50 rounded-lg">
                                        <p class="text-xl sm:text-2xl font-bold text-blue-600"><?php echo $course['attended_classes'] ?? 0; ?></p>
                                        <p class="text-xs text-gray-500">Classes Attended</p>
                                    </div>
                                    <div class="text-center p-2 bg-green-50 rounded-lg">
                                        <p class="text-xl sm:text-2xl font-bold text-green-600"><?php echo number_format($attendance_percentage, 1); ?>%</p>
                                        <p class="text-xs text-gray-500">Attendance</p>
                                    </div>
                                </div>
                                
                                <div class="mb-3 sm:mb-4">
                                    <div class="flex justify-between text-xs sm:text-sm mb-1">
                                        <span class="text-gray-600">Attendance Progress</span>
                                        <span class="font-medium <?php echo $attendance_percentage >= 75 ? 'text-green-600' : 'text-red-600'; ?>">
                                            <?php echo number_format($attendance_percentage, 1); ?>%
                                        </span>
                                    </div>
                                    <div class="w-full bg-gray-200 rounded-full h-1.5 sm:h-2">
                                        <div class="<?php echo $attendance_percentage >= 75 ? 'bg-green-600' : 'bg-red-600'; ?> h-1.5 sm:h-2 rounded-full" style="width: <?php echo $attendance_percentage; ?>%"></div>
                                    </div>
                                    <?php if($attendance_percentage < 75): ?>
                                    <p class="text-xs text-red-500 mt-1">
                                        <i class="fas fa-exclamation-triangle mr-1"></i> 
                                        Need <?php echo ceil((0.75 * ($course['attended_classes'] ?? 1)) - ($course['present_classes'] ?? 0)); ?> more classes
                                    </p>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="border-t pt-3">
                                    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2">
                                        <div>
                                            <p class="text-xs text-gray-500">Average Marks</p>
                                            <p class="text-base sm:text-lg font-semibold text-gray-800">
                                                <?php echo $course['avg_marks'] ? number_format($course['avg_marks'], 1) . '%' : 'Not Available'; ?>
                                            </p>
                                        </div>
                                        <div class="flex space-x-2">
                                            <a href="view_attendance.php?course=<?php echo $course['id']; ?>" class="text-xs bg-blue-100 text-blue-700 px-2 py-1 rounded hover:bg-blue-200">
                                                <i class="fas fa-calendar-check mr-1"></i> Attendance
                                            </a>
                                            <a href="view_marks.php?course=<?php echo $course['id']; ?>" class="text-xs bg-green-100 text-green-700 px-2 py-1 rounded hover:bg-green-200">
                                                <i class="fas fa-chart-line mr-1"></i> Marks
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="col-span-2 bg-white rounded-xl shadow-sm p-8 sm:p-12 text-center">
                            <i class="fas fa-book-open text-5xl sm:text-6xl text-gray-300 mb-3 sm:mb-4"></i>
                            <h3 class="text-lg sm:text-xl font-semibold text-gray-600">No Courses Enrolled</h3>
                            <p class="text-sm text-gray-500 mt-2">You haven't been enrolled in any courses for this semester.</p>
                            <p class="text-xs sm:text-sm text-gray-500 mt-1">Please contact the academic department.</p>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Course Info Card - Responsive -->
                <div class="mt-6 bg-gradient-to-r from-green-50 to-teal-50 rounded-xl p-3 sm:p-4 border border-green-200">
                    <div class="flex flex-col sm:flex-row items-start">
                        <i class="fas fa-graduation-cap text-green-600 text-xl sm:text-2xl mr-0 sm:mr-3 mb-2 sm:mb-0"></i>
                        <div>
                            <h3 class="font-semibold text-green-800 text-sm sm:text-base">Academic Information</h3>
                            <p class="text-xs sm:text-sm text-green-700 mt-1">
                                <strong>Department:</strong> <?php echo $student['department']; ?> | 
                                <strong>Batch:</strong> <?php echo $student['batch_year']; ?> | 
                                <strong>Student ID:</strong> <?php echo $student['student_id']; ?>
                            </p>
                            <p class="text-xs sm:text-sm text-green-700 mt-1">
                                <i class="fas fa-info-circle mr-1"></i> 
                                Minimum 75% attendance is required to appear for final examinations.
                                Please maintain your attendance regularly.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>