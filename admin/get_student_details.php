<?php
require_once '../config/database.php';

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    $sql = "SELECT s.*, u.full_name, u.email, u.username, u.phone, u.address, u.created_at 
            FROM students s 
            JOIN users u ON s.user_id = u.id 
            WHERE s.id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $student = $result->fetch_assoc();
    
    if ($student):
        // Generate the default password (for display only)
        $default_password = strtolower(preg_replace('/[^a-zA-Z]/', '', $student['full_name'])) . '123';
?>
<div class="space-y-6">
    <!-- Personal Information -->
    <div class="bg-gray-50 rounded-lg p-4">
        <h3 class="text-lg font-semibold text-gray-800 mb-3 flex items-center">
            <i class="fas fa-user-graduate text-indigo-600 mr-2"></i>
            Personal Information
        </h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="text-xs text-gray-500">Student ID</label>
                <p class="text-sm font-mono font-bold text-indigo-600"><?php echo $student['student_id']; ?></p>
            </div>
            <div>
                <label class="text-xs text-gray-500">Full Name</label>
                <p class="text-sm font-medium"><?php echo $student['full_name']; ?></p>
            </div>
            <div>
                <label class="text-xs text-gray-500">Email</label>
                <p class="text-sm"><?php echo $student['email']; ?></p>
            </div>
            <div>
                <label class="text-xs text-gray-500">Phone</label>
                <p class="text-sm"><?php echo $student['phone'] ?: 'Not provided'; ?></p>
            </div>
            <div>
                <label class="text-xs text-gray-500">Parent Phone</label>
                <p class="text-sm"><?php echo $student['parent_phone'] ?: 'Not provided'; ?></p>
            </div>
            <div>
                <label class="text-xs text-gray-500">Address</label>
                <p class="text-sm"><?php echo $student['address'] ?: 'Not provided'; ?></p>
            </div>
        </div>
    </div>
    
    <!-- Academic Information -->
    <div class="bg-gray-50 rounded-lg p-4">
        <h3 class="text-lg font-semibold text-gray-800 mb-3 flex items-center">
            <i class="fas fa-graduation-cap text-green-600 mr-2"></i>
            Academic Information
        </h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="text-xs text-gray-500">Department</label>
                <p class="text-sm font-medium">
                    <span class="px-2 py-1 rounded-full text-xs font-semibold 
                        <?php 
                        if($student['department'] == 'BIT') echo 'bg-blue-100 text-blue-800';
                        elseif($student['department'] == 'BBA') echo 'bg-green-100 text-green-800';
                        elseif($student['department'] == 'BHM') echo 'bg-purple-100 text-purple-800';
                        elseif($student['department'] == 'MBA') echo 'bg-orange-100 text-orange-800';
                        ?>">
                        <?php echo $student['department']; ?>
                    </span>
                </p>
            </div>
            <div>
                <label class="text-xs text-gray-500">Semester</label>
                <p class="text-sm">Semester <?php echo $student['semester']; ?></p>
            </div>
            <div>
                <label class="text-xs text-gray-500">Batch Year</label>
                <p class="text-sm"><?php echo $student['batch_year']; ?></p>
            </div>
            <div>
                <label class="text-xs text-gray-500">Admission Date</label>
                <p class="text-sm"><?php echo date('F j, Y', strtotime($student['admission_date'])); ?></p>
            </div>
            <div>
                <label class="text-xs text-gray-500">Father's Name</label>
                <p class="text-sm"><?php echo $student['father_name'] ?: 'Not provided'; ?></p>
            </div>
            <div>
                <label class="text-xs text-gray-500">Mother's Name</label>
                <p class="text-sm"><?php echo $student['mother_name'] ?: 'Not provided'; ?></p>
            </div>
        </div>
    </div>
    
    <!-- Login Credentials -->
    <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
        <h3 class="text-lg font-semibold text-yellow-800 mb-3 flex items-center">
            <i class="fas fa-key text-yellow-600 mr-2"></i>
            Login Credentials
        </h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="text-xs text-yellow-700">Username</label>
                <p class="text-sm font-mono font-bold bg-yellow-100 px-3 py-1 rounded inline-block"><?php echo $student['username']; ?></p>
            </div>
            <div>
                <label class="text-xs text-yellow-700">Default Password</label>
                <p class="text-sm font-mono font-bold bg-yellow-100 px-3 py-1 rounded inline-block"><?php echo $default_password; ?></p>
                <p class="text-xs text-yellow-600 mt-1">(Student can change after first login)</p>
            </div>
        </div>
    </div>
    
    <!-- Account Information -->
    <div class="bg-gray-50 rounded-lg p-4">
        <h3 class="text-lg font-semibold text-gray-800 mb-3 flex items-center">
            <i class="fas fa-info-circle text-gray-600 mr-2"></i>
            Account Information
        </h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="text-xs text-gray-500">Account Created</label>
                <p class="text-sm"><?php echo date('F j, Y, g:i a', strtotime($student['created_at'])); ?></p>
            </div>
            <div>
                <label class="text-xs text-gray-500">Status</label>
                <p class="text-sm"><span class="px-2 py-1 bg-green-100 text-green-800 rounded-full text-xs">Active</span></p>
            </div>
        </div>
    </div>
</div>
<?php
    else:
?>
<div class="text-center py-8 text-red-500">
    <i class="fas fa-exclamation-circle text-3xl"></i>
    <p class="mt-2">Student not found</p>
</div>
<?php
    endif;
}
?>