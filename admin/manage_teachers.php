<?php
session_start();
require_once '../config/database.php';

if (!isLoggedIn() || !hasRole('admin')) {
    redirect('../login.php');
}

$page_title = 'Manage Teachers';
$message = '';
$error = '';

// Function to generate teacher ID
function generateTeacherId($conn, $department) {
    $dept_codes = ['BIT' => 'BIT', 'BBA' => 'BBA', 'BHM' => 'BHM', 'MBA' => 'MBA'];
    $code = $dept_codes[$department] ?? 'GEN';
    $year = date('Y');
    
    $sql = "SELECT teacher_id FROM teachers WHERE teacher_id LIKE '{$code}{$year}%' ORDER BY teacher_id DESC LIMIT 1";
    $result = $conn->query($sql);
    
    if ($result && $result->num_rows > 0) {
        $last_id = $result->fetch_assoc()['teacher_id'];
        $last_num = intval(substr($last_id, -4));
        $new_num = str_pad($last_num + 1, 4, '0', STR_PAD_LEFT);
    } else {
        $new_num = '0001';
    }
    return $code . $year . $new_num;
}

// Function to generate username
function generateTeacherUsername($full_name, $department) {
    $name = strtolower(preg_replace('/[^a-zA-Z]/', '', $full_name));
    $name_part = substr($name, 0, 6);
    return $name_part . $department;
}

// Handle Add Teacher
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_teacher'])) {
    $full_name = sanitize($_POST['full_name']);
    $department = sanitize($_POST['department']);
    $designation = sanitize($_POST['designation']);
    $qualification = sanitize($_POST['qualification']);
    $specialization = isset($_POST['specialization']) ? sanitize($_POST['specialization']) : '';
    $email = sanitize($_POST['email']);
    $phone = isset($_POST['phone']) ? sanitize($_POST['phone']) : '';
    $joining_date = $_POST['joining_date'];
    $experience_years = isset($_POST['experience_years']) ? intval($_POST['experience_years']) : 0;
    $address = isset($_POST['address']) ? sanitize($_POST['address']) : '';
    
    $teacher_id = generateTeacherId($conn, $department);
    $username = generateTeacherUsername($full_name, $department);
    
    $counter = 1;
    $original_username = $username;
    while ($conn->query("SELECT id FROM users WHERE username = '$username'")->num_rows > 0) {
        $username = $original_username . $counter;
        $counter++;
    }
    
    $password_raw = strtolower(preg_replace('/[^a-zA-Z]/', '', $full_name)) . '123';
    $password = password_hash($password_raw, PASSWORD_DEFAULT);
    
    $conn->begin_transaction();
    try {
        // Insert into users table
        $sql = "INSERT INTO users (username, password, email, full_name, role, phone, address) 
                VALUES (?, ?, ?, ?, 'teacher', ?, ?)";
        $stmt = $conn->prepare($sql);
        
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $conn->error);
        }
        
        $stmt->bind_param("ssssss", $username, $password, $email, $full_name, $phone, $address);
        
        if (!$stmt->execute()) {
            throw new Exception("Execute failed: " . $stmt->error);
        }
        
        $user_id = $conn->insert_id;
        
        // Insert into teachers table
        $sql = "INSERT INTO teachers (user_id, teacher_id, department, designation, qualification, specialization, 
                joining_date, experience_years) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $conn->error);
        }
        
        $stmt->bind_param("issssssi", $user_id, $teacher_id, $department, $designation, 
                          $qualification, $specialization, $joining_date, $experience_years);
        
        if (!$stmt->execute()) {
            throw new Exception("Execute failed: " . $stmt->error);
        }
        
        $conn->commit();
        $message = "Teacher added successfully!<br>
                    <strong>Teacher ID:</strong> $teacher_id<br>
                    <strong>Username:</strong> $username<br>
                    <strong>Password:</strong> $password_raw";
    } catch (Exception $e) {
        $conn->rollback();
        $error = "Error: " . $e->getMessage();
    }
}

// Handle Edit Teacher
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_teacher'])) {
    $id = intval($_POST['id']);
    $full_name = sanitize($_POST['full_name']);
    $email = sanitize($_POST['email']);
    $phone = isset($_POST['phone']) ? sanitize($_POST['phone']) : '';
    $address = isset($_POST['address']) ? sanitize($_POST['address']) : '';
    $department = sanitize($_POST['department']);
    $designation = sanitize($_POST['designation']);
    $qualification = sanitize($_POST['qualification']);
    $specialization = isset($_POST['specialization']) ? sanitize($_POST['specialization']) : '';
    $joining_date = $_POST['joining_date'];
    $experience_years = isset($_POST['experience_years']) ? intval($_POST['experience_years']) : 0;
    
    $conn->begin_transaction();
    try {
        // Get user_id from teacher
        $teacher_result = $conn->query("SELECT user_id FROM teachers WHERE id = $id");
        if (!$teacher_result || $teacher_result->num_rows == 0) {
            throw new Exception("Teacher not found");
        }
        $teacher_data = $teacher_result->fetch_assoc();
        $user_id = $teacher_data['user_id'];
        
        // Update users table
        $sql = "UPDATE users SET full_name = ?, email = ?, phone = ?, address = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $conn->error);
        }
        
        $stmt->bind_param("ssssi", $full_name, $email, $phone, $address, $user_id);
        
        if (!$stmt->execute()) {
            throw new Exception("Execute failed: " . $stmt->error);
        }
        
        // Update teachers table
        $sql = "UPDATE teachers SET department = ?, designation = ?, qualification = ?, 
                specialization = ?, joining_date = ?, experience_years = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $conn->error);
        }
        
        $stmt->bind_param("sssssii", $department, $designation, $qualification, 
                          $specialization, $joining_date, $experience_years, $id);
        
        if (!$stmt->execute()) {
            throw new Exception("Execute failed: " . $stmt->error);
        }
        
        $conn->commit();
        $message = "Teacher updated successfully!";
    } catch (Exception $e) {
        $conn->rollback();
        $error = "Error updating teacher: " . $e->getMessage();
    }
}

// Handle Reset Password
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['reset_password'])) {
    $id = intval($_POST['id']);
    $new_password_raw = $_POST['new_password'];
    $new_password = password_hash($new_password_raw, PASSWORD_DEFAULT);
    
    $teacher = $conn->query("SELECT user_id FROM teachers WHERE id = $id")->fetch_assoc();
    if ($teacher) {
        $sql = "UPDATE users SET password = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        
        if ($stmt) {
            $stmt->bind_param("si", $new_password, $teacher['user_id']);
            if ($stmt->execute()) {
                $message = "Password reset successfully! New password: $new_password_raw";
            } else {
                $error = "Error resetting password!";
            }
        } else {
            $error = "Database error!";
        }
    } else {
        $error = "Teacher not found!";
    }
}

// Handle Delete Teacher
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->begin_transaction();
    try {
        $teacher = $conn->query("SELECT user_id FROM teachers WHERE id = $id")->fetch_assoc();
        if ($teacher) {
            $conn->query("DELETE FROM teachers WHERE id = $id");
            $conn->query("DELETE FROM users WHERE id = {$teacher['user_id']}");
            $conn->commit();
            $message = "Teacher deleted successfully!";
        } else {
            throw new Exception("Teacher not found");
        }
    } catch (Exception $e) {
        $conn->rollback();
        $error = "Error deleting teacher!";
    }
}

// Fetch all teachers
$teachers = $conn->query("SELECT t.*, u.full_name, u.email, u.username, u.phone, u.address 
                          FROM teachers t JOIN users u ON t.user_id = u.id ORDER BY t.id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Manage Teachers - Admin Panel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        @media (max-width: 640px) {
            .table-container {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
            .teachers-table {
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
                    <h1 class="text-xl sm:text-2xl font-semibold text-gray-800">Manage Teachers</h1>
                    <button onclick="openAddModal()" class="bg-indigo-600 text-white px-4 py-2 rounded-lg hover:bg-indigo-700 transition text-sm sm:text-base w-full sm:w-auto">
                        <i class="fas fa-plus mr-2"></i>Add New Teacher
                    </button>
                </div>
                
                <!-- Teachers Table -->
                <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                    <div class="table-container overflow-x-auto">
                        <table class="teachers-table w-full min-w-[700px]">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Teacher ID</th>
                                    <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Full Name</th>
                                    <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Department</th>
                                    <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Designation</th>
                                    <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Qualification</th>
                                    <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Experience</th>
                                    <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php if($teachers && $teachers->num_rows > 0): ?>
                                    <?php while($teacher = $teachers->fetch_assoc()): ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-3 sm:px-6 py-3 sm:py-4 text-xs sm:text-sm font-mono font-bold text-purple-600">
                                            <?php echo htmlspecialchars($teacher['teacher_id']); ?>
                                        </td>
                                        <td class="px-3 sm:px-6 py-3 sm:py-4 text-xs sm:text-sm font-medium">
                                            <?php echo htmlspecialchars($teacher['full_name']); ?>
                                        </td>
                                        <td class="px-3 sm:px-6 py-3 sm:py-4 text-xs sm:text-sm">
                                            <?php echo htmlspecialchars($teacher['department']); ?>
                                        </td>
                                        <td class="px-3 sm:px-6 py-3 sm:py-4 text-xs sm:text-sm">
                                            <?php echo htmlspecialchars($teacher['designation']); ?>
                                        </td>
                                        <td class="px-3 sm:px-6 py-3 sm:py-4 text-xs sm:text-sm">
                                            <?php echo htmlspecialchars($teacher['qualification']); ?>
                                        </td>
                                        <td class="px-3 sm:px-6 py-3 sm:py-4 text-xs sm:text-sm">
                                            <?php echo $teacher['experience_years'] ?? 0; ?> yrs
                                        </td>
                                        <td class="px-3 sm:px-6 py-3 sm:py-4 text-xs sm:text-sm space-x-2">
                                            <button onclick="viewTeacher(<?php echo $teacher['id']; ?>)" class="text-blue-600 hover:text-blue-900" title="View Details">
                                                <i class="fas fa-eye text-sm sm:text-base"></i>
                                            </button>
                                            <button onclick="resetPassword(<?php echo $teacher['id']; ?>, '<?php echo addslashes($teacher['full_name']); ?>')" class="text-green-600 hover:text-green-900" title="Reset Password">
                                                <i class="fas fa-key text-sm sm:text-base"></i>
                                            </button>
                                            <a href="?delete=<?php echo $teacher['id']; ?>" onclick="return confirm('Delete this teacher?')" class="text-red-600 hover:text-red-900" title="Delete">
                                                <i class="fas fa-trash text-sm sm:text-base"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="px-6 py-8 text-center text-gray-500">
                                            <i class="fas fa-chalkboard-user text-4xl mb-2"></i>
                                            <p>No teachers found. Click "Add New Teacher" to create one.</p>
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
    
    <!-- Add Teacher Modal -->
    <div id="addModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 p-4">
        <div class="bg-white rounded-xl w-full max-w-lg sm:max-w-4xl mx-auto max-h-[90vh] overflow-y-auto">
            <div class="p-4 sm:p-6 border-b bg-gradient-to-r from-indigo-600 to-purple-600 sticky top-0">
                <h2 class="text-lg sm:text-xl font-semibold text-white">Add New Teacher</h2>
                <button onclick="closeAddModal()" class="absolute top-3 sm:top-4 right-3 sm:right-4 text-white hover:text-gray-200">
                    <i class="fas fa-times text-lg sm:text-xl"></i>
                </button>
            </div>
            <form method="POST">
                <div class="p-4 sm:p-6">
                    <div class="bg-blue-50 p-3 sm:p-4 rounded-lg mb-6">
                        <p class="text-xs sm:text-sm text-blue-800"><i class="fas fa-info-circle mr-2"></i>Auto-generated fields:</p>
                        <p class="text-xs text-blue-600 mt-1">• Teacher ID: BIT20250001, BBA20250001 etc.</p>
                        <p class="text-xs text-blue-600">• Username: johnBIT (name + department)</p>
                        <p class="text-xs text-blue-600">• Password: john123 (teacher name + 123)</p>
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
                            <label class="block text-sm font-medium mb-2">Department *</label>
                            <select name="department" required class="w-full border rounded-lg px-3 py-2 text-sm">
                                <option value="BIT">BIT</option>
                                <option value="BBA">BBA</option>
                                <option value="BHM">BHM</option>
                                <option value="MBA">MBA</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-2">Designation *</label>
                            <select name="designation" required class="w-full border rounded-lg px-3 py-2 text-sm">
                                <option value="Professor">Professor</option>
                                <option value="Associate Professor">Associate Professor</option>
                                <option value="Assistant Professor">Assistant Professor</option>
                                <option value="Lecturer">Lecturer</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-2">Qualification *</label>
                            <select name="qualification" required class="w-full border rounded-lg px-3 py-2 text-sm">
                                <option value="Ph.D">Ph.D</option>
                                <option value="Masters">Masters</option>
                                <option value="Bachelors">Bachelors</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-2">Specialization</label>
                            <input type="text" name="specialization" class="w-full border rounded-lg px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-2">Experience (Years)</label>
                            <input type="number" name="experience_years" min="0" max="50" value="0" class="w-full border rounded-lg px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-2">Joining Date *</label>
                            <input type="date" name="joining_date" required class="w-full border rounded-lg px-3 py-2 text-sm">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-sm font-medium mb-2">Address</label>
                            <textarea name="address" rows="2" class="w-full border rounded-lg px-3 py-2 text-sm"></textarea>
                        </div>
                    </div>
                </div>
                <div class="flex justify-end space-x-3 p-4 sm:p-6 border-t bg-gray-50">
                    <button type="button" onclick="closeAddModal()" class="px-3 sm:px-4 py-2 border rounded-lg hover:bg-gray-50 text-sm">Cancel</button>
                    <button type="submit" name="add_teacher" class="px-3 sm:px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition text-sm">Add Teacher</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- View Teacher Modal -->
    <div id="viewModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 p-4">
        <div class="bg-white rounded-xl w-full max-w-lg sm:max-w-3xl mx-auto max-h-[90vh] overflow-y-auto">
            <div class="p-4 sm:p-6 border-b bg-gradient-to-r from-purple-600 to-pink-600 sticky top-0">
                <h2 class="text-lg sm:text-xl font-semibold text-white">Teacher Details</h2>
                <button onclick="closeViewModal()" class="absolute top-3 sm:top-4 right-3 sm:right-4 text-white hover:text-gray-200">
                    <i class="fas fa-times text-lg sm:text-xl"></i>
                </button>
            </div>
            <div class="p-4 sm:p-6" id="viewContent">
                <div class="text-center py-8">
                    <i class="fas fa-spinner fa-spin text-3xl text-purple-600"></i>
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
                <input type="hidden" name="id" id="resetTeacherId">
                <div class="space-y-3 sm:space-y-4">
                    <div>
                        <label class="block text-sm font-medium mb-2">Teacher Name</label>
                        <p id="resetTeacherName" class="text-gray-800 font-semibold text-sm"></p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-2">New Password</label>
                        <input type="text" name="new_password" id="newPassword" required class="w-full border rounded-lg px-3 py-2 text-sm">
                        <p class="text-xs text-gray-500 mt-1">Default format: teachername123</p>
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
        
        function viewTeacher(id) {
            document.getElementById('viewModal').classList.remove('hidden');
            document.getElementById('viewModal').classList.add('flex');
            document.getElementById('viewContent').innerHTML = '<div class="text-center py-8"><i class="fas fa-spinner fa-spin text-3xl text-purple-600"></i><p class="mt-2 text-gray-500">Loading...</p></div>';
            
            $.ajax({
                url: 'get_teacher_details.php',
                type: 'GET',
                data: { id: id, view: 1 },
                dataType: 'html',
                success: function(response) {
                    document.getElementById('viewContent').innerHTML = response;
                },
                error: function() {
                    document.getElementById('viewContent').innerHTML = '<div class="text-center py-8 text-red-500"><i class="fas fa-exclamation-circle text-3xl"></i><p class="mt-2">Error loading teacher details</p></div>';
                }
            });
        }
        
        function closeViewModal() {
            document.getElementById('viewModal').classList.add('hidden');
            document.getElementById('viewModal').classList.remove('flex');
        }
        
        function resetPassword(id, name) {
            document.getElementById('resetTeacherId').value = id;
            document.getElementById('resetTeacherName').innerText = name;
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