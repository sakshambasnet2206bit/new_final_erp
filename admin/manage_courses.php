<?php
session_start();
require_once '../config/database.php';

if (!isLoggedIn() || !hasRole('admin')) {
    redirect('../login.php');
}

$page_title = 'Manage Courses';
$message = '';
$error = '';

// Function to generate course code
function generateCourseCode($conn, $department, $semester) {
    $dept_codes = [
        'BIT' => 'BIT',
        'BBA' => 'BBA',
        'BHM' => 'BHM',
        'MBA' => 'MBA'
    ];
    
    $code = $dept_codes[$department];
    $sem = str_pad($semester, 2, '0', STR_PAD_LEFT);
    
    // Get last sequence number for this department and semester
    $sql = "SELECT course_code FROM courses WHERE course_code LIKE '{$code}{$sem}%' ORDER BY course_code DESC LIMIT 1";
    $result = $conn->query($sql);
    
    if ($result && $result->num_rows > 0) {
        $last_code = $result->fetch_assoc()['course_code'];
        $last_seq = intval(substr($last_code, -2));
        $new_seq = str_pad($last_seq + 1, 2, '0', STR_PAD_LEFT);
    } else {
        $new_seq = '01';
    }
    
    return $code . $sem . $new_seq;
}

// Handle Add Course
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_course'])) {
    $course_name = sanitize($_POST['course_name']);
    $department = sanitize($_POST['department']);
    $semester = intval($_POST['semester']);
    $credits = intval($_POST['credits']);
    $teacher_id = !empty($_POST['teacher_id']) ? intval($_POST['teacher_id']) : NULL;
    
    $course_code = generateCourseCode($conn, $department, $semester);
    
    $sql = "INSERT INTO courses (course_code, course_name, department, semester, credits, teacher_id) VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssiii", $course_code, $course_name, $department, $semester, $credits, $teacher_id);
    
    if ($stmt->execute()) {
        $message = "Course added successfully! Course Code: $course_code";
    } else {
        $error = "Error adding course: " . $conn->error;
    }
}

// Handle Edit Course
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_course'])) {
    $id = intval($_POST['id']);
    $course_name = sanitize($_POST['course_name']);
    $department = sanitize($_POST['department']);
    $semester = intval($_POST['semester']);
    $credits = intval($_POST['credits']);
    $teacher_id = !empty($_POST['teacher_id']) ? intval($_POST['teacher_id']) : NULL;
    
    $sql = "UPDATE courses SET course_name = ?, department = ?, semester = ?, credits = ?, teacher_id = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssiiii", $course_name, $department, $semester, $credits, $teacher_id, $id);
    
    if ($stmt->execute()) {
        $message = "Course updated successfully!";
    } else {
        $error = "Error updating course: " . $conn->error;
    }
}

// Handle Delete Course
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    if ($conn->query("DELETE FROM courses WHERE id = $id")) {
        $message = "Course deleted successfully!";
    } else {
        $error = "Error deleting course!";
    }
}

// Get all teachers for dropdown
$teachers = [];
$teachers_result = $conn->query("SELECT t.id, u.full_name, t.department FROM teachers t JOIN users u ON t.user_id = u.id ORDER BY u.full_name");
if ($teachers_result) {
    while($row = $teachers_result->fetch_assoc()) {
        $teachers[] = $row;
    }
}

// Fetch all courses with teacher names
$courses = [];
$courses_query = "SELECT c.*, u.full_name as teacher_name FROM courses c 
                  LEFT JOIN teachers t ON c.teacher_id = t.id 
                  LEFT JOIN users u ON t.user_id = u.id 
                  ORDER BY c.department, c.semester, c.course_code";
$result = $conn->query($courses_query);
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $courses[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Manage Courses - Admin Panel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        @media (max-width: 640px) {
            .table-container {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
            .courses-table {
                min-width: 700px;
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
                    <div class="mb-4 bg-green-100 border-l-4 border-green-500 text-green-700 p-3 sm:p-4 rounded text-sm">
                        <i class="fas fa-check-circle mr-2"></i> <?php echo $message; ?>
                    </div>
                <?php endif; ?>
                <?php if($error): ?>
                    <div class="mb-4 bg-red-100 border-l-4 border-red-500 text-red-700 p-3 sm:p-4 rounded text-sm">
                        <i class="fas fa-exclamation-circle mr-2"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <!-- Header with button - Responsive -->
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 mb-6">
                    <h1 class="text-xl sm:text-2xl font-semibold text-gray-800">Manage Courses</h1>
                    <button onclick="openAddModal()" class="bg-indigo-600 text-white px-4 py-2 rounded-lg hover:bg-indigo-700 transition text-sm sm:text-base w-full sm:w-auto">
                        <i class="fas fa-plus mr-2"></i>Add New Course
                    </button>
                </div>
                
                <!-- Courses Table - Responsive -->
                <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                    <div class="table-container overflow-x-auto">
                        <table class="courses-table w-full min-w-[700px]">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Course Code</th>
                                    <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Course Name</th>
                                    <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Dept</th>
                                    <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Sem</th>
                                    <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Credits</th>
                                    <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Teacher</th>
                                    <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php if(count($courses) > 0): ?>
                                    <?php foreach($courses as $course): ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-3 sm:px-6 py-3 sm:py-4 text-xs sm:text-sm font-mono font-bold text-indigo-600"><?php echo $course['course_code']; ?></td>
                                        <td class="px-3 sm:px-6 py-3 sm:py-4 text-xs sm:text-sm font-medium"><?php echo strlen($course['course_name']) > 25 ? substr($course['course_name'], 0, 22) . '...' : $course['course_name']; ?></td>
                                        <td class="px-3 sm:px-6 py-3 sm:py-4">
                                            <span class="px-1.5 sm:px-2 py-0.5 sm:py-1 rounded-full text-xs font-semibold 
                                                <?php 
                                                if($course['department'] == 'BIT') echo 'bg-blue-100 text-blue-800';
                                                elseif($course['department'] == 'BBA') echo 'bg-green-100 text-green-800';
                                                elseif($course['department'] == 'BHM') echo 'bg-purple-100 text-purple-800';
                                                elseif($course['department'] == 'MBA') echo 'bg-orange-100 text-orange-800';
                                                ?>">
                                                <?php echo $course['department']; ?>
                                            </span>
                                        </td>
                                        <td class="px-3 sm:px-6 py-3 sm:py-4 text-xs sm:text-sm">Sem <?php echo $course['semester']; ?></td>
                                        <td class="px-3 sm:px-6 py-3 sm:py-4 text-xs sm:text-sm"><?php echo $course['credits']; ?></td>
                                        <td class="px-3 sm:px-6 py-3 sm:py-4">
                                            <?php if($course['teacher_name']): ?>
                                                <span class="px-1.5 sm:px-2 py-0.5 sm:py-1 bg-green-100 text-green-800 rounded-full text-xs">
                                                    <i class="fas fa-user-check mr-1"></i> <?php echo strlen($course['teacher_name']) > 15 ? substr($course['teacher_name'], 0, 12) . '...' : $course['teacher_name']; ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="px-1.5 sm:px-2 py-0.5 sm:py-1 bg-red-100 text-red-800 rounded-full text-xs">
                                                    <i class="fas fa-exclamation-triangle mr-1"></i> Not Assigned
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-3 sm:px-6 py-3 sm:py-4 text-xs sm:text-sm space-x-2">
                                            <button onclick="editCourse(<?php echo $course['id']; ?>)" class="text-yellow-600 hover:text-yellow-900">
                                                <i class="fas fa-edit text-sm sm:text-base"></i>
                                            </button>
                                            <a href="?delete=<?php echo $course['id']; ?>" onclick="return confirm('Delete this course?')" class="text-red-600 hover:text-red-900">
                                                <i class="fas fa-trash text-sm sm:text-base"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="px-6 py-8 sm:py-12 text-center text-gray-500">
                                            <i class="fas fa-book-open text-3xl sm:text-4xl mb-2"></i>
                                            <p>No courses found. Click "Add New Course" to create one.</p>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Add/Edit Course Modal - Responsive -->
    <div id="courseModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 p-4">
        <div class="bg-white rounded-xl w-full max-w-lg sm:max-w-2xl mx-auto max-h-[90vh] overflow-y-auto">
            <div class="p-4 sm:p-6 border-b bg-gradient-to-r from-indigo-600 to-purple-600 sticky top-0">
                <h2 class="text-lg sm:text-xl font-semibold text-white" id="modalTitle">Add New Course</h2>
                <button onclick="closeModal()" class="absolute top-3 sm:top-4 right-3 sm:right-4 text-white hover:text-gray-200">
                    <i class="fas fa-times text-lg sm:text-xl"></i>
                </button>
            </div>
            <form method="POST" id="courseForm">
                <input type="hidden" name="id" id="courseId">
                <div class="p-4 sm:p-6">
                    <div class="space-y-3 sm:space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Course Name *</label>
                            <input type="text" name="course_name" id="course_name" required 
                                   class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-indigo-500 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Department *</label>
                            <select name="department" id="department" required 
                                    class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-indigo-500 text-sm">
                                <option value="BIT">BIT - Bachelor of Information Technology</option>
                                <option value="BBA">BBA - Bachelor of Business Administration</option>
                                <option value="BHM">BHM - Bachelor of Hotel Management</option>
                                <option value="MBA">MBA - Master of Business Administration</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Semester *</label>
                            <select name="semester" id="semester" required 
                                    class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-indigo-500 text-sm">
                                <?php for($i=1; $i<=8; $i++): ?>
                                <option value="<?php echo $i; ?>">Semester <?php echo $i; ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Credits *</label>
                            <select name="credits" id="credits" required 
                                    class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-indigo-500 text-sm">
                                <option value="1">1 Credit</option>
                                <option value="2">2 Credits</option>
                                <option value="3">3 Credits</option>
                                <option value="4">4 Credits</option>
                                <option value="5">5 Credits</option>
                                <option value="6">6 Credits</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Assign Teacher</label>
                            <select name="teacher_id" id="teacher_id" 
                                    class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-indigo-500 text-sm">
                                <option value="">-- Select Teacher (Optional) --</option>
                                <?php foreach($teachers as $teacher): ?>
                                <option value="<?php echo $teacher['id']; ?>">
                                    <?php echo $teacher['full_name']; ?> (<?php echo $teacher['department']; ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <p class="text-xs text-gray-500 mt-1">Assigning a teacher allows them to take attendance and enter marks</p>
                        </div>
                        
                        <div class="bg-blue-50 p-3 sm:p-4 rounded-lg mt-3">
                            <p class="text-xs sm:text-sm text-blue-800"><i class="fas fa-info-circle mr-2"></i>Course Code Format:</p>
                            <p class="text-xs text-blue-600 mt-1">• BIT: BIT0101, BIT0102 (BIT + Semester + Sequence)</p>
                            <p class="text-xs text-blue-600">• BBA: BBA0101, BBA0102</p>
                            <p class="text-xs text-blue-600">• BHM: BHM0101, BHM0102</p>
                            <p class="text-xs text-blue-600">• MBA: MBA0101, MBA0102</p>
                        </div>
                    </div>
                </div>
                <div class="flex justify-end space-x-3 p-4 sm:p-6 border-t bg-gray-50">
                    <button type="button" onclick="closeModal()" class="px-3 sm:px-4 py-2 border rounded-lg hover:bg-gray-50 text-sm">Cancel</button>
                    <button type="submit" name="add_course" id="submitBtn" class="px-3 sm:px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 text-sm">Save Course</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function openAddModal() {
            document.getElementById('modalTitle').innerText = 'Add New Course';
            document.getElementById('courseForm').reset();
            document.getElementById('courseId').value = '';
            document.getElementById('submitBtn').name = 'add_course';
            document.getElementById('courseModal').classList.remove('hidden');
            document.getElementById('courseModal').classList.add('flex');
        }
        
        function editCourse(id) {
            $.ajax({
                url: 'get_course_details.php',
                type: 'GET',
                data: { id: id },
                dataType: 'json',
                success: function(data) {
                    document.getElementById('modalTitle').innerText = 'Edit Course';
                    document.getElementById('courseId').value = data.id;
                    document.getElementById('course_name').value = data.course_name;
                    document.getElementById('department').value = data.department;
                    document.getElementById('semester').value = data.semester;
                    document.getElementById('credits').value = data.credits;
                    document.getElementById('teacher_id').value = data.teacher_id || '';
                    document.getElementById('submitBtn').name = 'edit_course';
                    document.getElementById('courseModal').classList.remove('hidden');
                    document.getElementById('courseModal').classList.add('flex');
                },
                error: function() {
                    alert('Error loading course details');
                }
            });
        }
        
        function closeModal() {
            document.getElementById('courseModal').classList.add('hidden');
            document.getElementById('courseModal').classList.remove('flex');
        }
    </script>
</body>
</html>