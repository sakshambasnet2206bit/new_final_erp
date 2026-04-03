<?php
session_start();
require_once '../config/database.php';

if (!isLoggedIn() || !hasRole('teacher')) {
    redirect('../login.php');
}

$page_title = 'Take Attendance';
$message = '';
$error = '';

// Get teacher details
$teacher_query = $conn->query("SELECT * FROM teachers WHERE user_id = {$_SESSION['user_id']}");
if (!$teacher_query) {
    die("Query failed: " . $conn->error);
}
$teacher = $teacher_query->fetch_assoc();

if (!$teacher) {
    // Create default teacher record if not exists
    $insert_sql = "INSERT INTO teachers (user_id, teacher_id, department, designation, qualification, joining_date) 
                   VALUES ({$_SESSION['user_id']}, 'TCH" . date('Y') . "001', 'BIT', 'Professor', 'Ph.D', CURDATE())";
    $conn->query($insert_sql);
    $teacher_query = $conn->query("SELECT * FROM teachers WHERE user_id = {$_SESSION['user_id']}");
    $teacher = $teacher_query->fetch_assoc();
}

// Get teacher's courses
$courses = $conn->query("SELECT * FROM courses WHERE teacher_id = {$teacher['id']} ORDER BY semester, course_code");

$course_id = isset($_GET['course_id']) ? intval($_GET['course_id']) : 0;
$date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

// Get course details
$course = null;
$students = [];
if ($course_id > 0) {
    $course_result = $conn->query("SELECT * FROM courses WHERE id = $course_id");
    if ($course_result && $course_result->num_rows > 0) {
        $course = $course_result->fetch_assoc();
        
        // Get students enrolled in this course (by department and semester)
        $sql = "SELECT s.*, u.full_name FROM students s 
                JOIN users u ON s.user_id = u.id 
                WHERE s.department = '{$course['department']}' AND s.semester = {$course['semester']}
                ORDER BY s.student_id";
        $result = $conn->query($sql);
        if ($result) {
            while($row = $result->fetch_assoc()) {
                $students[] = $row;
            }
        }
    }
}

// Get existing attendance
$existing_attendance = [];
if ($course_id > 0) {
    $attendance_result = $conn->query("SELECT student_id, status FROM attendance WHERE course_id = $course_id AND date = '$date'");
    if ($attendance_result) {
        while($row = $attendance_result->fetch_assoc()) {
            $existing_attendance[$row['student_id']] = $row['status'];
        }
    }
}

// Save attendance
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_attendance'])) {
    $course_id = intval($_POST['course_id']);
    $date = $_POST['date'];
    $attendance_data = $_POST['attendance'];
    
    $success_count = 0;
    foreach ($attendance_data as $student_id => $status) {
        $check = $conn->query("SELECT id FROM attendance WHERE student_id = $student_id AND course_id = $course_id AND date = '$date'");
        
        if ($check && $check->num_rows > 0) {
            $sql = "UPDATE attendance SET status = '$status', marked_by = {$teacher['id']} WHERE student_id = $student_id AND course_id = $course_id AND date = '$date'";
        } else {
            $sql = "INSERT INTO attendance (student_id, course_id, date, status, marked_by) VALUES ($student_id, $course_id, '$date', '$status', {$teacher['id']})";
        }
        
        if ($conn->query($sql)) {
            $success_count++;
        }
    }
    
    if ($success_count > 0) {
        $message = "Attendance saved successfully for $success_count students!";
        // Refresh existing attendance
        $existing_attendance = [];
        $attendance_result = $conn->query("SELECT student_id, status FROM attendance WHERE course_id = $course_id AND date = '$date'");
        if ($attendance_result) {
            while($row = $attendance_result->fetch_assoc()) {
                $existing_attendance[$row['student_id']] = $row['status'];
            }
        }
    } else {
        $error = "Error saving attendance!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Take Attendance - Teacher Panel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        @media (max-width: 640px) {
            .table-container {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
            .attendance-table {
                min-width: 500px;
            }
            .action-buttons {
                flex-wrap: wrap;
                gap: 0.5rem;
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
                
                <!-- Course Selection - Responsive -->
                <div class="bg-white rounded-xl shadow-sm p-4 sm:p-6 mb-6">
                    <h2 class="text-base sm:text-lg font-semibold text-gray-800 mb-4 flex items-center">
                        <i class="fas fa-calendar-alt text-purple-600 mr-2"></i>
                        Select Course & Date
                    </h2>
                    <form method="GET" class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Select Course</label>
                            <select name="course_id" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-purple-500 text-sm" onchange="this.form.submit()">
                                <option value="">-- Select Course --</option>
                                <?php if($courses && $courses->num_rows > 0): ?>
                                    <?php while($c = $courses->fetch_assoc()): ?>
                                    <option value="<?php echo $c['id']; ?>" <?php echo $course_id == $c['id'] ? 'selected' : ''; ?>>
                                        <?php echo $c['course_code'] . ' - ' . (strlen($c['course_name']) > 25 ? substr($c['course_name'], 0, 22) . '...' : $c['course_name']) . ' (Sem ' . $c['semester'] . ')'; ?>
                                    </option>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <option value="" disabled>No courses assigned</option>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Date</label>
                            <input type="date" name="date" value="<?php echo $date; ?>" 
                                   class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-purple-500 text-sm" 
                                   onchange="this.form.submit()">
                        </div>
                        <div class="flex items-end">
                            <button type="submit" class="w-full sm:w-auto bg-purple-600 text-white px-4 py-2 rounded-lg hover:bg-purple-700 transition text-sm">
                                <i class="fas fa-search mr-2"></i>Load Students
                            </button>
                        </div>
                    </form>
                </div>
                
                <?php if($course_id > 0 && count($students) > 0): ?>
                <!-- Attendance Form - Responsive -->
                <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                    <div class="p-4 sm:p-6 border-b bg-gradient-to-r from-purple-50 to-pink-50">
                        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2">
                            <div>
                                <h2 class="text-base sm:text-lg font-semibold text-gray-800">Mark Attendance</h2>
                                <p class="text-xs sm:text-sm text-gray-600 mt-1">
                                    Course: <strong><?php echo $course['course_name']; ?></strong> | 
                                    Code: <strong><?php echo $course['course_code']; ?></strong> | 
                                    Date: <strong><?php echo date('F d, Y', strtotime($date)); ?></strong>
                                </p>
                            </div>
                            <div class="text-right">
                                <p class="text-xs sm:text-sm text-gray-500">Total Students: <strong class="text-base sm:text-lg"><?php echo count($students); ?></strong></p>
                            </div>
                        </div>
                    </div>
                    
                    <form method="POST">
                        <input type="hidden" name="save_attendance" value="1">
                        <input type="hidden" name="course_id" value="<?php echo $course_id; ?>">
                        <input type="hidden" name="date" value="<?php echo $date; ?>">
                        
                        <div class="table-container overflow-x-auto">
                            <table class="attendance-table w-full min-w-[500px]">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Student ID</th>
                                        <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Student Name</th>
                                        <th class="px-3 sm:px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Present</th>
                                        <th class="px-3 sm:px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Absent</th>
                                        <th class="px-3 sm:px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Late</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    <?php foreach($students as $student): ?>
                                    <?php $current_status = isset($existing_attendance[$student['id']]) ? $existing_attendance[$student['id']] : 'absent'; ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-3 sm:px-6 py-3 sm:py-4 text-xs sm:text-sm font-mono"><?php echo $student['student_id']; ?>
                                        <td class="px-3 sm:px-6 py-3 sm:py-4 text-xs sm:text-sm font-medium"><?php echo strlen($student['full_name']) > 20 ? substr($student['full_name'], 0, 18) . '...' : $student['full_name']; ?>
                                        <td class="px-3 sm:px-6 py-3 sm:py-4 text-center">
                                            <input type="radio" name="attendance[<?php echo $student['id']; ?>]" value="present" 
                                                   <?php echo $current_status == 'present' ? 'checked' : ''; ?> 
                                                   class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-green-600 focus:ring-green-500">
                                        
                                        <td class="px-3 sm:px-6 py-3 sm:py-4 text-center">
                                            <input type="radio" name="attendance[<?php echo $student['id']; ?>]" value="absent" 
                                                   <?php echo $current_status == 'absent' ? 'checked' : ''; ?> 
                                                   class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-red-600 focus:ring-red-500">
                                        
                                        <td class="px-3 sm:px-6 py-3 sm:py-4 text-center">
                                            <input type="radio" name="attendance[<?php echo $student['id']; ?>]" value="late" 
                                                   <?php echo $current_status == 'late' ? 'checked' : ''; ?> 
                                                   class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-yellow-600 focus:ring-yellow-500">
                                        
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="p-4 sm:p-6 border-t bg-gray-50 flex flex-col sm:flex-row justify-between items-center gap-3">
                            <div class="action-buttons flex flex-wrap justify-center gap-2 sm:gap-4">
                                <button type="button" onclick="markAll('present')" class="px-2 sm:px-3 py-1 text-xs sm:text-sm bg-green-100 text-green-700 rounded hover:bg-green-200 transition">
                                    <i class="fas fa-check-circle mr-1"></i> All Present
                                </button>
                                <button type="button" onclick="markAll('absent')" class="px-2 sm:px-3 py-1 text-xs sm:text-sm bg-red-100 text-red-700 rounded hover:bg-red-200 transition">
                                    <i class="fas fa-times-circle mr-1"></i> All Absent
                                </button>
                                <button type="button" onclick="markAll('late')" class="px-2 sm:px-3 py-1 text-xs sm:text-sm bg-yellow-100 text-yellow-700 rounded hover:bg-yellow-200 transition">
                                    <i class="fas fa-clock mr-1"></i> All Late
                                </button>
                            </div>
                            <button type="submit" class="w-full sm:w-auto px-4 sm:px-6 py-2 bg-gradient-to-r from-purple-600 to-pink-600 text-white rounded-lg hover:from-purple-700 hover:to-pink-700 transition text-sm">
                                <i class="fas fa-save mr-2"></i> Save Attendance
                            </button>
                        </div>
                    </form>
                </div>
                <?php elseif($course_id > 0 && count($students) == 0): ?>
                <div class="bg-yellow-100 border-l-4 border-yellow-500 text-yellow-700 p-3 sm:p-4 rounded shadow-sm">
                    <div class="flex flex-col sm:flex-row sm:items-center">
                        <i class="fas fa-exclamation-triangle text-xl mr-0 sm:mr-3 mb-2 sm:mb-0"></i>
                        <div>
                            <p class="font-semibold text-sm sm:text-base">No students found!</p>
                            <p class="text-xs sm:text-sm">No students are enrolled in this course yet.</p>
                        </div>
                    </div>
                </div>
                <?php elseif($courses->num_rows == 0): ?>
                <div class="bg-blue-100 border-l-4 border-blue-500 text-blue-700 p-3 sm:p-4 rounded shadow-sm">
                    <div class="flex flex-col sm:flex-row sm:items-center">
                        <i class="fas fa-info-circle text-xl mr-0 sm:mr-3 mb-2 sm:mb-0"></i>
                        <div>
                            <p class="font-semibold text-sm sm:text-base">No courses assigned!</p>
                            <p class="text-xs sm:text-sm">You haven't been assigned any courses yet. Please contact the administrator.</p>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Instructions - Responsive -->
                <div class="mt-6 bg-gray-50 rounded-xl p-3 sm:p-4 border border-gray-200">
                    <div class="flex flex-col sm:flex-row items-start">
                        <i class="fas fa-lightbulb text-yellow-500 text-lg sm:text-xl mr-0 sm:mr-3 mb-2 sm:mb-0"></i>
                        <div>
                            <h3 class="font-semibold text-gray-800 text-sm sm:text-base">Instructions:</h3>
                            <ul class="text-xs sm:text-sm text-gray-600 mt-2 space-y-1">
                                <li>• Select a course and date to mark attendance</li>
                                <li>• Use "All Present/Absent/Late" buttons for bulk marking</li>
                                <li>• Individual attendance can be marked by selecting radio buttons</li>
                                <li>• Click "Save Attendance" to save all entries</li>
                                <li>• You can edit attendance anytime by selecting a different date</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function markAll(status) {
            let radios = document.querySelectorAll('input[type="radio"]');
            radios.forEach(radio => {
                if (radio.value === status) {
                    radio.checked = true;
                }
            });
        }
    </script>
</body>
</html>