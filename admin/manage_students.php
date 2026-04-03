<?php
session_start();
require_once '../config/database.php';

if (!isLoggedIn() || !hasRole('admin')) {
    redirect('../login.php');
}

$page_title = 'Manage Students';
$message = '';
$error = '';

// Function to generate student ID
function generateStudentId($conn, $department, $batch_year) {
    $dept_codes = [
        'BIT' => 'BIT',
        'BBA' => 'BBA',
        'BHM' => 'BHM',
        'MBA' => 'MBA'
    ];
    
    $code = $dept_codes[$department] ?? 'GEN';
    $year = substr($batch_year, -2);
    
    $sql = "SELECT student_id FROM students WHERE student_id LIKE '{$code}{$year}%' ORDER BY student_id DESC LIMIT 1";
    $result = $conn->query($sql);
    
    if ($result && $result->num_rows > 0) {
        $last_id = $result->fetch_assoc()['student_id'];
        $last_num = intval(substr($last_id, -4));
        $new_num = str_pad($last_num + 1, 4, '0', STR_PAD_LEFT);
    } else {
        $new_num = '0001';
    }
    
    return $code . $year . $new_num;
}

// Function to generate username
function generateUsername($full_name, $department, $batch_year) {
    $name = strtolower(preg_replace('/[^a-zA-Z]/', '', $full_name));
    $name_part = substr($name, 0, 6);
    $dept_code = $department;
    $year = substr($batch_year, -2);
    return $name_part . $dept_code . $year;
}

// Handle Add Student
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_student'])) {
    $full_name = sanitize($_POST['full_name']);
    $department = sanitize($_POST['department']);
    $batch_year = intval($_POST['batch_year']);
    $semester = intval($_POST['semester']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone'] ?? '');
    $parent_phone = sanitize($_POST['parent_phone'] ?? '');
    $father_name = sanitize($_POST['father_name'] ?? '');
    $mother_name = sanitize($_POST['mother_name'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $admission_date = $_POST['admission_date'] ?? date('Y-m-d');
    
    // Auto generate student ID
    $student_id = generateStudentId($conn, $department, $batch_year);
    
    // Auto generate username
    $username = generateUsername($full_name, $department, $batch_year);
    
    // Make username unique if exists
    $counter = 1;
    $original_username = $username;
    $check_query = $conn->query("SELECT id FROM users WHERE username = '$username'");
    while ($check_query && $check_query->num_rows > 0) {
        $username = $original_username . $counter;
        $counter++;
        $check_query = $conn->query("SELECT id FROM users WHERE username = '$username'");
    }
    
    // Auto generate password
    $password_raw = strtolower(preg_replace('/[^a-zA-Z]/', '', $full_name)) . '123';
    $password = password_hash($password_raw, PASSWORD_DEFAULT);
    
    $conn->begin_transaction();
    
    try {
        // Insert into users table
        $sql = "INSERT INTO users (username, password, email, full_name, role, phone, address) 
                VALUES (?, ?, ?, ?, 'student', ?, ?)";
        $stmt = $conn->prepare($sql);
        
        if (!$stmt) {
            throw new Exception("Prepare failed (users): " . $conn->error);
        }
        
        $stmt->bind_param("ssssss", $username, $password, $email, $full_name, $phone, $address);
        
        if (!$stmt->execute()) {
            throw new Exception("Execute failed (users): " . $stmt->error);
        }
        
        $user_id = $conn->insert_id;
        
        // Insert into students table
        $sql = "INSERT INTO students (user_id, student_id, department, semester, batch_year, admission_date, 
                father_name, mother_name, parent_phone, address) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        
        if (!$stmt) {
            throw new Exception("Prepare failed (students): " . $conn->error);
        }
        
        $stmt->bind_param("issiisssss", $user_id, $student_id, $department, $semester, 
                          $batch_year, $admission_date, $father_name, $mother_name, 
                          $parent_phone, $address);
        
        if (!$stmt->execute()) {
            throw new Exception("Execute failed (students): " . $stmt->error);
        }
        
        $conn->commit();
        $message = "Student added successfully!<br>
                    <strong>Student ID:</strong> $student_id<br>
                    <strong>Username:</strong> $username<br>
                    <strong>Password:</strong> $password_raw";
        
        // Redirect to refresh the page
        header("Location: manage_students.php?success=1");
        exit();
        
    } catch (Exception $e) {
        $conn->rollback();
        $error = "Error: " . $e->getMessage();
    }
}

// Handle Reset Password
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['reset_password'])) {
    $id = intval($_POST['id']);
    $new_password_raw = $_POST['new_password'];
    $new_password = password_hash($new_password_raw, PASSWORD_DEFAULT);
    
    $student = $conn->query("SELECT user_id FROM students WHERE id = $id")->fetch_assoc();
    if ($student) {
        $sql = "UPDATE users SET password = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("si", $new_password, $student['user_id']);
            if ($stmt->execute()) {
                $message = "Password reset successfully! New password: $new_password_raw";
            } else {
                $error = "Error resetting password!";
            }
        } else {
            $error = "Database error!";
        }
    }
}

// Handle Delete Student
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->begin_transaction();
    try {
        $student = $conn->query("SELECT user_id FROM students WHERE id = $id")->fetch_assoc();
        if ($student) {
            $conn->query("DELETE FROM students WHERE id = $id");
            $conn->query("DELETE FROM users WHERE id = {$student['user_id']}");
            $conn->commit();
            $message = "Student deleted successfully!";
            header("Location: manage_students.php?deleted=1");
            exit();
        } else {
            throw new Exception("Student not found");
        }
    } catch (Exception $e) {
        $conn->rollback();
        $error = "Error deleting student!";
    }
}

// Fetch all students - FIXED QUERY with error checking
$students = [];
$sql = "SELECT s.*, u.full_name, u.email, u.username, u.phone 
        FROM students s 
        JOIN users u ON s.user_id = u.id 
        ORDER BY s.id DESC";
$result = $conn->query($sql);

if (!$result) {
    $error = "Query failed: " . $conn->error;
} else {
    while ($row = $result->fetch_assoc()) {
        $students[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Manage Students - Admin Panel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        @media (max-width: 640px) {
            .table-container {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
            .students-table {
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
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>
                <?php if($error): ?>
                    <div class="mb-4 bg-red-100 border-l-4 border-red-500 text-red-700 p-3 sm:p-4 rounded text-sm">
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <!-- Header with button -->
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 mb-6">
                    <h1 class="text-xl sm:text-2xl font-semibold text-gray-800">Manage Students</h1>
                    <button onclick="openAddModal()" class="bg-indigo-600 text-white px-4 py-2 rounded-lg hover:bg-indigo-700 transition text-sm sm:text-base w-full sm:w-auto">
                        <i class="fas fa-plus mr-2"></i>Add New Student
                    </button>
                </div>
                
                <!-- Students Table -->
                <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                    <div class="table-container overflow-x-auto">
                        <table class="students-table w-full min-w-[700px]">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Student ID</th>
                                    <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Full Name</th>
                                    <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Department</th>
                                    <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Semester</th>
                                    <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Batch</th>
                                    <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Phone</th>
                                    <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                                 </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php if(count($students) > 0): ?>
                                    <?php foreach($students as $student): ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-3 sm:px-6 py-3 sm:py-4 text-xs sm:text-sm font-mono font-bold text-indigo-600">
                                            <?php echo htmlspecialchars($student['student_id']); ?>
                                        </td>
                                        <td class="px-3 sm:px-6 py-3 sm:py-4 text-xs sm:text-sm font-medium">
                                            <?php echo htmlspecialchars($student['full_name']); ?>
                                        </td>
                                        <td class="px-3 sm:px-6 py-3 sm:py-4 text-xs sm:text-sm">
                                            <span class="px-2 py-1 rounded-full text-xs font-semibold 
                                                <?php 
                                                if($student['department'] == 'BIT') echo 'bg-blue-100 text-blue-800';
                                                elseif($student['department'] == 'BBA') echo 'bg-green-100 text-green-800';
                                                elseif($student['department'] == 'BHM') echo 'bg-purple-100 text-purple-800';
                                                elseif($student['department'] == 'MBA') echo 'bg-orange-100 text-orange-800';
                                                ?>">
                                                <?php echo htmlspecialchars($student['department']); ?>
                                            </span>
                                        </td>
                                        <td class="px-3 sm:px-6 py-3 sm:py-4 text-xs sm:text-sm">
                                            Sem <?php echo $student['semester']; ?>
                                        </td>
                                        <td class="px-3 sm:px-6 py-3 sm:py-4 text-xs sm:text-sm">
                                            <?php echo $student['batch_year']; ?>
                                        </td>
                                        <td class="px-3 sm:px-6 py-3 sm:py-4 text-xs sm:text-sm">
                                            <?php echo htmlspecialchars($student['phone']); ?>
                                        </td>
                                        <td class="px-3 sm:px-6 py-3 sm:py-4 text-xs sm:text-sm space-x-2">
                                            <button onclick="viewStudent(<?php echo $student['id']; ?>)" class="text-blue-600 hover:text-blue-900" title="View Details">
                                                <i class="fas fa-eye text-sm sm:text-base"></i>
                                            </button>
                                            <button onclick="resetPassword(<?php echo $student['id']; ?>, '<?php echo addslashes($student['full_name']); ?>')" class="text-green-600 hover:text-green-900" title="Reset Password">
                                                <i class="fas fa-key text-sm sm:text-base"></i>
                                            </button>
                                            <a href="?delete=<?php echo $student['id']; ?>" onclick="return confirm('Delete this student?')" class="text-red-600 hover:text-red-900" title="Delete">
                                                <i class="fas fa-trash text-sm sm:text-base"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="px-6 py-8 text-center text-gray-500">
                                            <i class="fas fa-users text-4xl mb-2"></i>
                                            <p>No students found. Click "Add New Student" to create one.</p>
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
    
    <!-- Add Student Modal -->
    <div id="addModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 p-4">
        <div class="bg-white rounded-xl w-full max-w-lg sm:max-w-4xl mx-auto max-h-[90vh] overflow-y-auto">
            <div class="p-4 sm:p-6 border-b bg-gradient-to-r from-indigo-600 to-purple-600 sticky top-0">
                <h2 class="text-lg sm:text-xl font-semibold text-white">Add New Student</h2>
                <button onclick="closeAddModal()" class="absolute top-3 sm:top-4 right-3 sm:right-4 text-white hover:text-gray-200">
                    <i class="fas fa-times text-lg sm:text-xl"></i>
                </button>
            </div>
            <form method="POST">
                <div class="p-4 sm:p-6">
                    <div class="bg-blue-50 p-3 sm:p-4 rounded-lg mb-6">
                        <p class="text-xs sm:text-sm text-blue-800"><i class="fas fa-info-circle mr-2"></i>Auto-generated fields:</p>
                        <p class="text-xs text-blue-600 mt-1">• Student ID: BIT20250001, BBA20250001 etc.</p>
                        <p class="text-xs text-blue-600">• Username: johnBIT25 (name + department + year)</p>
                        <p class="text-xs text-blue-600">• Password: john123 (student name + 123)</p>
                    </div>
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                        <div>
                            <label class="block text-sm font-medium mb-2">Full Name *</label>
                            <input type="text" name="full_name" required class="w-full border rounded-lg px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-2">Email *</label>
                            <input type="email" name="email" required class="w-full border rounded-lg px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-2">Phone</label>
                            <input type="text" name="phone" class="w-full border rounded-lg px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-2">Parent Phone</label>
                            <input type="text" name="parent_phone" class="w-full border rounded-lg px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-2">Department *</label>
                            <select name="department" required class="w-full border rounded-lg px-3 py-2 text-sm">
                                <option value="BIT">BIT - Bachelor of Information Technology</option>
                                <option value="BBA">BBA - Bachelor of Business Administration</option>
                                <option value="BHM">BHM - Bachelor of Hotel Management</option>
                                <option value="MBA">MBA - Master of Business Administration</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-2">Semester *</label>
                            <select name="semester" required class="w-full border rounded-lg px-3 py-2 text-sm">
                                <?php for($i=1; $i<=8; $i++): ?>
                                <option value="<?php echo $i; ?>">Semester <?php echo $i; ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-2">Batch Year *</label>
                            <input type="number" name="batch_year" required min="2020" max="2030" class="w-full border rounded-lg px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-2">Admission Date</label>
                            <input type="date" name="admission_date" class="w-full border rounded-lg px-3 py-2 text-sm" value="<?php echo date('Y-m-d'); ?>">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-2">Father's Name</label>
                            <input type="text" name="father_name" class="w-full border rounded-lg px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-2">Mother's Name</label>
                            <input type="text" name="mother_name" class="w-full border rounded-lg px-3 py-2 text-sm">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-sm font-medium mb-2">Address</label>
                            <textarea name="address" rows="2" class="w-full border rounded-lg px-3 py-2 text-sm"></textarea>
                        </div>
                    </div>
                </div>
                <div class="flex justify-end space-x-3 p-4 sm:p-6 border-t bg-gray-50">
                    <button type="button" onclick="closeAddModal()" class="px-3 sm:px-4 py-2 border rounded-lg hover:bg-gray-50 text-sm">Cancel</button>
                    <button type="submit" name="add_student" class="px-3 sm:px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition text-sm">Add Student</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- View Student Modal -->
    <div id="viewModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 p-4">
        <div class="bg-white rounded-xl w-full max-w-lg sm:max-w-3xl mx-auto max-h-[90vh] overflow-y-auto">
            <div class="p-4 sm:p-6 border-b bg-gradient-to-r from-blue-600 to-indigo-600 sticky top-0">
                <h2 class="text-lg sm:text-xl font-semibold text-white">Student Details</h2>
                <button onclick="closeViewModal()" class="absolute top-3 sm:top-4 right-3 sm:right-4 text-white hover:text-gray-200">
                    <i class="fas fa-times text-lg sm:text-xl"></i>
                </button>
            </div>
            <div class="p-4 sm:p-6" id="viewContent">
                <div class="text-center py-8">
                    <i class="fas fa-spinner fa-spin text-3xl text-indigo-600"></i>
                    <p class="mt-2 text-gray-500">Loading...</p>
                </div>
            </div>
            <div class="flex justify-end p-4 sm:p-6 border-t bg-gray-50">
                <button onclick="closeViewModal()" class="px-3 sm:px-4 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600 text-sm">Close</button>
            </div>
        </div>
    </div>
    
    <!-- Reset Password Modal -->
    <div id="resetModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 p-4">
        <div class="bg-white rounded-xl w-full max-w-sm sm:max-w-md mx-auto">
            <div class="p-4 sm:p-6 border-b bg-gradient-to-r from-green-600 to-teal-600">
                <h2 class="text-lg sm:text-xl font-semibold text-white">Reset Password</h2>
                <button onclick="closeResetModal()" class="absolute top-3 sm:top-4 right-3 sm:right-4 text-white hover:text-gray-200">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form method="POST" class="p-4 sm:p-6">
                <input type="hidden" name="id" id="resetStudentId">
                <div class="space-y-3 sm:space-y-4">
                    <div>
                        <label class="block text-sm font-medium mb-2">Student Name</label>
                        <p id="resetStudentName" class="text-gray-800 font-semibold text-sm"></p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-2">New Password</label>
                        <input type="text" name="new_password" id="newPassword" required class="w-full border rounded-lg px-3 py-2 text-sm">
                        <p class="text-xs text-gray-500 mt-1">Default format: studentname123</p>
                    </div>
                    <button type="submit" name="reset_password" class="w-full bg-green-600 text-white py-2 rounded-lg hover:bg-green-700 text-sm">Reset Password</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function openAddModal() {
            document.getElementById('addModal').classList.remove('hidden');
            document.getElementById('addModal').classList.add('flex');
        }
        
        function closeAddModal() {
            document.getElementById('addModal').classList.add('hidden');
            document.getElementById('addModal').classList.remove('flex');
        }
        
        function viewStudent(id) {
            document.getElementById('viewModal').classList.remove('hidden');
            document.getElementById('viewModal').classList.add('flex');
            document.getElementById('viewContent').innerHTML = '<div class="text-center py-8"><i class="fas fa-spinner fa-spin text-3xl text-indigo-600"></i><p class="mt-2 text-gray-500">Loading...</p></div>';
            
            $.ajax({
                url: 'get_student_details.php',
                type: 'GET',
                data: { id: id, view: 1 },
                dataType: 'html',
                success: function(response) {
                    document.getElementById('viewContent').innerHTML = response;
                },
                error: function() {
                    document.getElementById('viewContent').innerHTML = '<div class="text-center py-8 text-red-500"><i class="fas fa-exclamation-circle text-3xl"></i><p class="mt-2">Error loading student details</p></div>';
                }
            });
        }
        
        function closeViewModal() {
            document.getElementById('viewModal').classList.add('hidden');
            document.getElementById('viewModal').classList.remove('flex');
        }
        
        function resetPassword(id, name) {
            document.getElementById('resetStudentId').value = id;
            document.getElementById('resetStudentName').innerText = name;
            document.getElementById('newPassword').value = name.toLowerCase().replace(/[^a-z]/g, '') + '123';
            document.getElementById('resetModal').classList.remove('hidden');
            document.getElementById('resetModal').classList.add('flex');
        }
        
        function closeResetModal() {
            document.getElementById('resetModal').classList.add('hidden');
            document.getElementById('resetModal').classList.remove('flex');
        }
    </script>
</body>
</html>