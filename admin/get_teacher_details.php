<?php
require_once '../config/database.php';

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    $sql = "SELECT t.*, u.full_name, u.email, u.username, u.phone, u.address, u.created_at 
            FROM teachers t 
            JOIN users u ON t.user_id = u.id 
            WHERE t.id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $teacher = $result->fetch_assoc();
    
    if ($teacher):
        $default_password = strtolower(preg_replace('/[^a-zA-Z]/', '', $teacher['full_name'])) . '123';
?>
<div class="space-y-6">
    <!-- Personal Information -->
    <div class="bg-gray-50 rounded-lg p-4">
        <h3 class="text-lg font-semibold text-gray-800 mb-3 flex items-center">
            <i class="fas fa-chalkboard-user text-purple-600 mr-2"></i>
            Personal Information
        </h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="text-xs text-gray-500">Teacher ID</label>
                <p class="text-sm font-mono font-bold text-purple-600"><?php echo $teacher['teacher_id']; ?></p>
            </div>
            <div>
                <label class="text-xs text-gray-500">Full Name</label>
                <p class="text-sm font-medium"><?php echo $teacher['full_name']; ?></p>
            </div>
            <div>
                <label class="text-xs text-gray-500">Email</label>
                <p class="text-sm"><?php echo $teacher['email']; ?></p>
            </div>
            <div>
                <label class="text-xs text-gray-500">Phone</label>
                <p class="text-sm"><?php echo $teacher['phone'] ?: 'Not provided'; ?></p>
            </div>
            <div>
                <label class="text-xs text-gray-500">Address</label>
                <p class="text-sm"><?php echo $teacher['address'] ?: 'Not provided'; ?></p>
            </div>
        </div>
    </div>
    
    <!-- Professional Information -->
    <div class="bg-gray-50 rounded-lg p-4">
        <h3 class="text-lg font-semibold text-gray-800 mb-3 flex items-center">
            <i class="fas fa-briefcase text-blue-600 mr-2"></i>
            Professional Information
        </h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="text-xs text-gray-500">Department</label>
                <p class="text-sm font-medium">
                    <span class="px-2 py-1 rounded-full text-xs font-semibold 
                        <?php 
                        if($teacher['department'] == 'BIT') echo 'bg-blue-100 text-blue-800';
                        elseif($teacher['department'] == 'BBA') echo 'bg-green-100 text-green-800';
                        elseif($teacher['department'] == 'BHM') echo 'bg-purple-100 text-purple-800';
                        elseif($teacher['department'] == 'MBA') echo 'bg-orange-100 text-orange-800';
                        ?>">
                        <?php echo $teacher['department']; ?>
                    </span>
                </p>
            </div>
            <div>
                <label class="text-xs text-gray-500">Designation</label>
                <p class="text-sm"><?php echo $teacher['designation']; ?></p>
            </div>
            <div>
                <label class="text-xs text-gray-500">Qualification</label>
                <p class="text-sm"><?php echo $teacher['qualification']; ?></p>
            </div>
            <div>
                <label class="text-xs text-gray-500">Specialization</label>
                <p class="text-sm"><?php echo $teacher['specialization'] ?: 'Not specified'; ?></p>
            </div>
            <div>
                <label class="text-xs text-gray-500">Experience</label>
                <p class="text-sm"><?php echo $teacher['experience_years'] ?? 0; ?> years</p>
            </div>
            <div>
                <label class="text-xs text-gray-500">Joining Date</label>
                <p class="text-sm"><?php echo date('F j, Y', strtotime($teacher['joining_date'])); ?></p>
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
                <p class="text-sm font-mono font-bold bg-yellow-100 px-3 py-1 rounded inline-block"><?php echo $teacher['username']; ?></p>
            </div>
            <div>
                <label class="text-xs text-yellow-700">Default Password</label>
                <p class="text-sm font-mono font-bold bg-yellow-100 px-3 py-1 rounded inline-block"><?php echo $default_password; ?></p>
                <p class="text-xs text-yellow-600 mt-1">(Teacher can change after first login)</p>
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
                <p class="text-sm"><?php echo date('F j, Y, g:i a', strtotime($teacher['created_at'])); ?></p>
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
    <p class="mt-2">Teacher not found</p>
</div>
<?php
    endif;
}
?>