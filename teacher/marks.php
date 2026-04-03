<?php
session_start();
require_once '../config/database.php';

if (!isLoggedIn() || !hasRole('teacher')) {
    redirect('../login.php');
}

$page_title = 'Enter Marks';
$message = '';
$error = '';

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

// Get teacher's courses
$courses = $conn->query("SELECT * FROM courses WHERE teacher_id = {$teacher['id']} ORDER BY semester, course_code");

$course_id = isset($_GET['course_id']) ? intval($_GET['course_id']) : 0;
$exam_type = isset($_GET['exam_type']) ? $_GET['exam_type'] : 'midterm';

// Get course details
$course = null;
$students = [];
if ($course_id > 0) {
    $course_result = $conn->query("SELECT * FROM courses WHERE id = $course_id");
    if ($course_result && $course_result->num_rows > 0) {
        $course = $course_result->fetch_assoc();
        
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

// Get existing marks
$existing_marks = [];
$max_marks_default = 100;
if ($course_id > 0) {
    $marks_result = $conn->query("SELECT student_id, marks_obtained, max_marks FROM marks WHERE course_id = $course_id AND exam_type = '$exam_type'");
    if ($marks_result) {
        while($row = $marks_result->fetch_assoc()) {
            $existing_marks[$row['student_id']] = $row;
        }
        if (count($existing_marks) > 0) {
            $max_marks_default = reset($existing_marks)['max_marks'];
        }
    }
}

// Save marks
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_marks'])) {
    $course_id = intval($_POST['course_id']);
    $exam_type = $_POST['exam_type'];
    $max_marks = floatval($_POST['max_marks']);
    $marks_data = $_POST['marks'];
    
    $success_count = 0;
    $error_count = 0;
    
    foreach ($marks_data as $student_id => $marks_obtained) {
        if ($marks_obtained !== '' && $marks_obtained !== null) {
            $marks_obtained = floatval($marks_obtained);
            
            if ($marks_obtained > $max_marks) {
                $error_count++;
                continue;
            }
            
            $check = $conn->query("SELECT id FROM marks WHERE student_id = $student_id AND course_id = $course_id AND exam_type = '$exam_type'");
            
            if ($check && $check->num_rows > 0) {
                $sql = "UPDATE marks SET marks_obtained = $marks_obtained, max_marks = $max_marks, entered_by = {$teacher['id']}, exam_date = CURDATE() 
                        WHERE student_id = $student_id AND course_id = $course_id AND exam_type = '$exam_type'";
            } else {
                $sql = "INSERT INTO marks (student_id, course_id, exam_type, marks_obtained, max_marks, entered_by, exam_date) 
                        VALUES ($student_id, $course_id, '$exam_type', $marks_obtained, $max_marks, {$teacher['id']}, CURDATE())";
            }
            
            if ($conn->query($sql)) {
                $success_count++;
            } else {
                $error_count++;
            }
        }
    }
    
    if ($success_count > 0) {
        $message = "Marks saved successfully for $success_count students!";
        if ($error_count > 0) {
            $message .= " ($error_count students had errors)";
        }
        // Refresh existing marks
        $existing_marks = [];
        $marks_result = $conn->query("SELECT student_id, marks_obtained, max_marks FROM marks WHERE course_id = $course_id AND exam_type = '$exam_type'");
        if ($marks_result) {
            while($row = $marks_result->fetch_assoc()) {
                $existing_marks[$row['student_id']] = $row;
            }
        }
    } else {
        $error = "Error saving marks! Please check your input.";
    }
}

function calculateGrade($percentage) {
    if ($percentage >= 90) return ['A+', 'text-green-600'];
    if ($percentage >= 80) return ['A', 'text-green-500'];
    if ($percentage >= 70) return ['B+', 'text-blue-600'];
    if ($percentage >= 60) return ['B', 'text-blue-500'];
    if ($percentage >= 50) return ['C+', 'text-yellow-600'];
    if ($percentage >= 40) return ['C', 'text-yellow-500'];
    if ($percentage >= 33) return ['D', 'text-orange-500'];
    return ['F', 'text-red-600'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Enter Marks - Teacher Panel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        @media (max-width: 640px) {
            .table-container {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
            .marks-table {
                min-width: 600px;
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
                    <div class="mb-4 bg-green-100 border-l-4 border-green-500 text-green-700 p-3 sm:p-4 rounded shadow-sm text-sm"><?php echo $message; ?></div>
                <?php endif; ?>
                <?php if($error): ?>
                    <div class="mb-4 bg-red-100 border-l-4 border-red-500 text-red-700 p-3 sm:p-4 rounded shadow-sm text-sm"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <!-- Course and Exam Selection - Responsive -->
                <div class="bg-white rounded-xl shadow-sm p-4 sm:p-6 mb-6">
                    <h2 class="text-base sm:text-lg font-semibold text-gray-800 mb-4">Select Course & Exam</h2>
                    <form method="GET" class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Select Course</label>
                            <select name="course_id" class="w-full border rounded-lg px-3 py-2 text-sm" onchange="this.form.submit()">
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
                            <label class="block text-sm font-medium text-gray-700 mb-2">Exam Type</label>
                            <select name="exam_type" class="w-full border rounded-lg px-3 py-2 text-sm" onchange="this.form.submit()">
                                <option value="midterm" <?php echo $exam_type == 'midterm' ? 'selected' : ''; ?>>📝 Mid Term Exam</option>
                                <option value="final" <?php echo $exam_type == 'final' ? 'selected' : ''; ?>>📚 Final Exam</option>
                                <option value="quiz" <?php echo $exam_type == 'quiz' ? 'selected' : ''; ?>>❓ Quiz</option>
                                <option value="assignment" <?php echo $exam_type == 'assignment' ? 'selected' : ''; ?>>📄 Assignment</option>
                                <option value="practical" <?php echo $exam_type == 'practical' ? 'selected' : ''; ?>>🔬 Practical</option>
                            </select>
                        </div>
                        <div class="flex items-end">
                            <button type="submit" class="w-full sm:w-auto bg-purple-600 text-white px-4 py-2 rounded-lg hover:bg-purple-700 text-sm">
                                <i class="fas fa-search mr-2"></i>Load Students
                            </button>
                        </div>
                    </form>
                </div>
                
                <?php if($course_id > 0 && count($students) > 0): ?>
                <!-- Marks Entry Form - Responsive -->
                <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                    <div class="p-4 sm:p-6 border-b bg-gradient-to-r from-green-50 to-teal-50">
                        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2">
                            <div>
                                <h2 class="text-base sm:text-lg font-semibold text-gray-800">Enter Marks for <?php echo ucfirst(str_replace('_', ' ', $exam_type)); ?></h2>
                                <p class="text-xs sm:text-sm text-gray-600 mt-1">
                                    Course: <strong><?php echo $course['course_name']; ?></strong> | 
                                    Code: <strong><?php echo $course['course_code']; ?></strong>
                                </p>
                            </div>
                            <div class="text-right">
                                <p class="text-xs sm:text-sm text-gray-500">Total Students: <strong class="text-base sm:text-lg"><?php echo count($students); ?></strong></p>
                            </div>
                        </div>
                    </div>
                    
                    <form method="POST" id="marksForm">
                        <input type="hidden" name="save_marks" value="1">
                        <input type="hidden" name="course_id" value="<?php echo $course_id; ?>">
                        <input type="hidden" name="exam_type" value="<?php echo $exam_type; ?>">
                        
                        <div class="p-4 sm:p-6 bg-gray-50 border-b">
                            <div class="flex flex-col sm:flex-row items-start sm:items-center gap-3 sm:gap-4">
                                <div class="w-full sm:w-auto">
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Maximum Marks</label>
                                    <input type="number" name="max_marks" id="max_marks" step="0.01" required 
                                        value="<?php echo $max_marks_default; ?>"
                                        class="w-full sm:w-40 border rounded-lg px-3 py-2 focus:ring-2 focus:ring-purple-500 text-sm">
                                </div>
                                <div class="action-buttons flex flex-wrap gap-2 mt-2 sm:mt-6">
                                    <button type="button" onclick="setAllMarks(100)" class="text-xs bg-green-100 text-green-700 px-2 py-1 rounded hover:bg-green-200">Set All 100</button>
                                    <button type="button" onclick="setAllMarks(0)" class="text-xs bg-red-100 text-red-700 px-2 py-1 rounded hover:bg-red-200">Set All 0</button>
                                    <button type="button" onclick="clearAllMarks()" class="text-xs bg-gray-100 text-gray-700 px-2 py-1 rounded hover:bg-gray-200">Clear All</button>
                                </div>
                            </div>
                        </div>
                        
                        <div class="table-container overflow-x-auto">
                            <table class="marks-table w-full min-w-[600px]">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Student ID</th>
                                        <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Student Name</th>
                                        <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Marks</th>
                                        <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">%</th>
                                        <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Grade</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    <?php foreach($students as $student): ?>
                                    <?php 
                                    $marks = isset($existing_marks[$student['id']]) ? $existing_marks[$student['id']]['marks_obtained'] : '';
                                    $max = isset($existing_marks[$student['id']]) ? $existing_marks[$student['id']]['max_marks'] : $max_marks_default;
                                    $percentage = ($marks !== '' && $marks !== null && $max > 0) ? ($marks / $max) * 100 : 0;
                                    $grade_info = calculateGrade($percentage);
                                    $grade = $grade_info[0];
                                    $grade_color = $grade_info[1];
                                    ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-3 sm:px-6 py-3 sm:py-4 text-xs sm:text-sm font-mono"><?php echo $student['student_id']; ?>
                                        <td class="px-3 sm:px-6 py-3 sm:py-4 text-xs sm:text-sm font-medium"><?php echo strlen($student['full_name']) > 20 ? substr($student['full_name'], 0, 18) . '...' : $student['full_name']; ?>
                                        <td class="px-3 sm:px-6 py-3 sm:py-4">
                                            <input type="number" name="marks[<?php echo $student['id']; ?>]" 
                                                value="<?php echo $marks; ?>" 
                                                step="0.01" min="0" max="<?php echo $max_marks_default; ?>"
                                                class="marks-input w-24 sm:w-32 px-2 sm:px-3 py-1.5 sm:py-2 border rounded-lg text-center text-sm"
                                                onchange="updateRow(this, <?php echo $student['id']; ?>, <?php echo $max_marks_default; ?>)">
                                        
                                        <td class="px-3 sm:px-6 py-3 sm:py-4">
                                            <span id="percentage_<?php echo $student['id']; ?>" class="text-xs sm:text-sm font-medium">
                                                <?php echo $marks !== '' ? number_format($percentage, 1) . '%' : '-'; ?>
                                            </span>
                                        
                                        <td class="px-3 sm:px-6 py-3 sm:py-4">
                                            <span id="grade_<?php echo $student['id']; ?>" class="px-1.5 sm:px-2 py-0.5 sm:py-1 rounded-full text-[10px] sm:text-xs font-semibold <?php echo $grade_color; ?> bg-gray-100">
                                                <?php echo $marks !== '' ? $grade : '-'; ?>
                                            </span>
                                        
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="p-4 sm:p-6 border-t bg-gray-50 flex flex-col sm:flex-row justify-between items-center gap-3">
                            <div class="text-xs sm:text-sm text-gray-500 text-center sm:text-left">
                                <i class="fas fa-info-circle mr-1"></i> Marks are automatically calculated for percentage and grade
                            </div>
                            <button type="submit" class="w-full sm:w-auto px-4 sm:px-6 py-2 bg-gradient-to-r from-purple-600 to-pink-600 text-white rounded-lg hover:from-purple-700 hover:to-pink-700 transition text-sm">
                                <i class="fas fa-save mr-2"></i> Save All Marks
                            </button>
                        </div>
                    </form>
                </div>
                <?php elseif($course_id > 0 && count($students) == 0): ?>
                <div class="bg-yellow-100 border-l-4 border-yellow-500 text-yellow-700 p-3 sm:p-4 rounded text-sm">
                    <i class="fas fa-exclamation-triangle mr-2"></i> No students found for this course.
                </div>
                <?php elseif($courses->num_rows == 0): ?>
                <div class="bg-blue-100 border-l-4 border-blue-500 text-blue-700 p-3 sm:p-4 rounded text-sm">
                    <i class="fas fa-info-circle mr-2"></i> No courses assigned to you yet. Please contact administrator.
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
        function updateRow(input, studentId, maxMarks) {
            let marks = parseFloat(input.value);
            let max = parseFloat(document.getElementById('max_marks').value);
            
            if (isNaN(marks)) {
                document.getElementById('percentage_' + studentId).innerText = '-';
                document.getElementById('grade_' + studentId).innerText = '-';
                return;
            }
            
            if (marks > max) {
                alert('Marks cannot exceed maximum marks (' + max + ')');
                input.value = max;
                marks = max;
            }
            
            let percentage = (marks / max) * 100;
            document.getElementById('percentage_' + studentId).innerText = percentage.toFixed(1) + '%';
            
            let grade = '';
            let gradeClass = '';
            if (percentage >= 90) { grade = 'A+'; gradeClass = 'text-green-600'; }
            else if (percentage >= 80) { grade = 'A'; gradeClass = 'text-green-500'; }
            else if (percentage >= 70) { grade = 'B+'; gradeClass = 'text-blue-600'; }
            else if (percentage >= 60) { grade = 'B'; gradeClass = 'text-blue-500'; }
            else if (percentage >= 50) { grade = 'C+'; gradeClass = 'text-yellow-600'; }
            else if (percentage >= 40) { grade = 'C'; gradeClass = 'text-yellow-500'; }
            else if (percentage >= 33) { grade = 'D'; gradeClass = 'text-orange-500'; }
            else { grade = 'F'; gradeClass = 'text-red-600'; }
            
            let gradeSpan = document.getElementById('grade_' + studentId);
            gradeSpan.innerText = grade;
            gradeSpan.className = 'px-1.5 sm:px-2 py-0.5 sm:py-1 rounded-full text-[10px] sm:text-xs font-semibold ' + gradeClass + ' bg-gray-100';
        }
        
        document.getElementById('max_marks').addEventListener('change', function() {
            let newMax = parseFloat(this.value);
            let inputs = document.querySelectorAll('.marks-input');
            inputs.forEach(input => {
                input.max = newMax;
                let studentId = input.name.match(/\d+/)[0];
                let currentValue = parseFloat(input.value);
                if (currentValue > newMax) {
                    input.value = newMax;
                }
                updateRow(input, studentId, newMax);
            });
        });
        
        function setAllMarks(value) {
            let inputs = document.querySelectorAll('.marks-input');
            inputs.forEach(input => {
                input.value = value;
                let studentId = input.name.match(/\d+/)[0];
                updateRow(input, studentId, document.getElementById('max_marks').value);
            });
        }
        
        function clearAllMarks() {
            let inputs = document.querySelectorAll('.marks-input');
            inputs.forEach(input => {
                input.value = '';
                let studentId = input.name.match(/\d+/)[0];
                document.getElementById('percentage_' + studentId).innerText = '-';
                document.getElementById('grade_' + studentId).innerText = '-';
            });
        }
    </script>
</body>
</html>