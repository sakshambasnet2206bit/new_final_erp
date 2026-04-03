<?php
session_start();
require_once '../config/database.php';

if (!isLoggedIn() || !hasRole('admin')) {
    redirect('../login.php');
}

$page_title = 'Fees Management';
$message = '';
$error = '';

// Handle Generate Fees
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['generate_fees'])) {
    $department = sanitize($_POST['department']);
    $semester = intval($_POST['semester']);
    $batch_year = intval($_POST['batch_year']);
    $fee_type = sanitize($_POST['fee_type']);
    $amount = floatval($_POST['amount']);
    $due_date = $_POST['due_date'];
    
    // First, let's check if any students exist for these criteria
    $check_sql = "SELECT COUNT(*) as count FROM students WHERE department = ? AND semester = ? AND batch_year = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("sii", $department, $semester, $batch_year);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    $total_students = $check_result->fetch_assoc()['count'];
    
    if ($total_students == 0) {
        // Show available batch years for this department and semester
        $batch_sql = "SELECT DISTINCT batch_year FROM students WHERE department = ? AND semester = ? ORDER BY batch_year DESC";
        $batch_stmt = $conn->prepare($batch_sql);
        $batch_stmt->bind_param("si", $department, $semester);
        $batch_stmt->execute();
        $batch_result = $batch_stmt->get_result();
        
        $available_batches = [];
        while ($row = $batch_result->fetch_assoc()) {
            $available_batches[] = $row['batch_year'];
        }
        
        if (count($available_batches) > 0) {
            $error = "No students found for Department: $department, Semester: $semester, Batch: $batch_year.<br>";
            $error .= "Available batch years for this department and semester: " . implode(', ', $available_batches);
        } else {
            $error = "No students found for Department: $department, Semester: $semester.<br>";
            $error .= "Please add students first or check your department and semester selection.";
        }
    } else {
        // Get students matching criteria
        $sql = "SELECT id, student_id FROM students WHERE department = ? AND semester = ? AND batch_year = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sii", $department, $semester, $batch_year);
        $stmt->execute();
        $students = $stmt->get_result();
        
        $added_count = 0;
        $skipped_count = 0;
        $existing_count = 0;
        
        while ($student = $students->fetch_assoc()) {
            // Check if fee already exists for this student
            $check_sql = "SELECT id, payment_status FROM fees WHERE student_id = ? AND semester = ? AND fee_type = ?";
            $check_stmt = $conn->prepare($check_sql);
            $check_stmt->bind_param("iis", $student['id'], $semester, $fee_type);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            
            if ($check_result && $check_result->num_rows == 0) {
                // No existing fee - insert new
                $insert_sql = "INSERT INTO fees (student_id, semester, fee_type, amount, due_date, payment_status) 
                               VALUES (?, ?, ?, ?, ?, 'pending')";
                $insert_stmt = $conn->prepare($insert_sql);
                $insert_stmt->bind_param("iisds", $student['id'], $semester, $fee_type, $amount, $due_date);
                
                if ($insert_stmt->execute()) {
                    $added_count++;
                } else {
                    $skipped_count++;
                }
            } else {
                // Fee already exists
                $existing_count++;
            }
        }
        
        if ($added_count > 0) {
            $message = "Fees generated for $added_count students!";
            if ($existing_count > 0) {
                $message .= " ($existing_count students already had this fee)";
            }
        } else if ($existing_count > 0) {
            $error = "All $existing_count students already have this fee for Semester $semester. Use 'Add Payment' to update payments.";
        } else {
            $error = "Error generating fees. Please try again.";
        }
    }
}

// Handle Update Payment
if (isset($_POST['update_payment'])) {
    $fee_id = intval($_POST['fee_id']);
    $paid_amount = floatval($_POST['paid_amount']);
    
    if ($paid_amount <= 0) {
        $error = "Payment amount must be greater than 0!";
    } else {
        // Get current fee record
        $fee_sql = "SELECT * FROM fees WHERE id = ?";
        $fee_stmt = $conn->prepare($fee_sql);
        $fee_stmt->bind_param("i", $fee_id);
        $fee_stmt->execute();
        $fee_result = $fee_stmt->get_result();
        $fee = $fee_result->fetch_assoc();
        
        if ($fee) {
            $new_paid = $fee['paid_amount'] + $paid_amount;
            
            if ($new_paid > $fee['amount']) {
                $error = "Payment amount exceeds remaining balance! Maximum: ₹" . number_format($fee['amount'] - $fee['paid_amount'], 2);
            } else {
                $new_status = ($new_paid >= $fee['amount']) ? 'paid' : 'partial';
                
                $update_sql = "UPDATE fees SET paid_amount = ?, payment_status = ? WHERE id = ?";
                $update_stmt = $conn->prepare($update_sql);
                $update_stmt->bind_param("dsi", $new_paid, $new_status, $fee_id);
                
                if ($update_stmt->execute()) {
                    $message = "Payment of ₹" . number_format($paid_amount, 2) . " added successfully!";
                } else {
                    $error = "Error updating payment: " . $conn->error;
                }
            }
        } else {
            $error = "Fee record not found!";
        }
    }
}

// Handle Delete Fee
if (isset($_GET['delete_fee'])) {
    $id = intval($_GET['delete_fee']);
    $delete_sql = "DELETE FROM fees WHERE id = ?";
    $delete_stmt = $conn->prepare($delete_sql);
    $delete_stmt->bind_param("i", $id);
    if ($delete_stmt->execute()) {
        $message = "Fee record deleted successfully!";
        header("Location: fees_management.php?deleted=1");
        exit();
    } else {
        $error = "Error deleting fee record!";
    }
}

// Fetch all fees with student details
$fees = [];
$fees_query = "SELECT f.*, s.student_id, s.department, s.semester, s.batch_year, u.full_name 
                FROM fees f 
                JOIN students s ON f.student_id = s.id 
                JOIN users u ON s.user_id = u.id 
                ORDER BY f.id DESC";
$result = $conn->query($fees_query);

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $fees[] = $row;
    }
}

// Get departments for filter
$departments = ['BIT', 'BBA', 'BHM', 'MBA'];

// Get existing fee types for dropdown
$fee_types = ['Tuition Fee', 'Examination Fee', 'Library Fee', 'Hostel Fee', 'Transport Fee', 'Sports Fee', 'Lab Fee', 'Development Fee'];

// Get available batch years for dropdown (from students table)
$batch_years = [];
$batch_result = $conn->query("SELECT DISTINCT batch_year FROM students ORDER BY batch_year DESC");
if ($batch_result) {
    while ($row = $batch_result->fetch_assoc()) {
        $batch_years[] = $row['batch_year'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Fees Management - Admin Panel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        @media (max-width: 640px) {
            .table-container {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
            .fees-table {
                min-width: 800px;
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
                
                <!-- Generate Fees Form -->
                <div class="bg-white rounded-xl shadow-sm p-4 sm:p-6 mb-6">
                    <h2 class="text-base sm:text-lg font-semibold text-gray-800 mb-4 flex items-center">
                        <i class="fas fa-file-invoice-dollar text-indigo-600 mr-2"></i>
                        Generate Fees for Students
                    </h2>
                    <form method="POST" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Department</label>
                            <select name="department" id="department" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                                <option value="">Select Department</option>
                                <?php foreach ($departments as $dept): ?>
                                    <option value="<?php echo $dept; ?>"><?php echo $dept; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Semester</label>
                            <select name="semester" id="semester" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                                <option value="">Select Semester</option>
                                <?php for ($i = 1; $i <= 8; $i++): ?>
                                    <option value="<?php echo $i; ?>">Semester <?php echo $i; ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Batch Year</label>
                            <select name="batch_year" id="batch_year" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                                <option value="">Select Batch Year</option>
                                <?php foreach ($batch_years as $year): ?>
                                    <option value="<?php echo $year; ?>"><?php echo $year; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Fee Type</label>
                            <select name="fee_type" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                                <option value="">Select Fee Type</option>
                                <?php foreach ($fee_types as $type): ?>
                                    <option value="<?php echo $type; ?>"><?php echo $type; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Amount (₹)</label>
                            <input type="number" name="amount" required step="0.01" min="0" placeholder="Enter amount" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Due Date</label>
                            <input type="date" name="due_date" required value="<?php echo date('Y-m-d', strtotime('+30 days')); ?>" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                        </div>
                        <div class="sm:col-span-2 lg:col-span-1">
                            <label class="block text-sm font-medium text-gray-700 mb-2 invisible">Action</label>
                            <button type="submit" name="generate_fees" class="w-full bg-indigo-600 text-white px-4 py-2 rounded-lg hover:bg-indigo-700 transition text-sm">
                                <i class="fas fa-file-invoice-dollar mr-2"></i>Generate Fees
                            </button>
                        </div>
                    </form>
                    
                    <div class="mt-4 p-3 bg-yellow-50 rounded-lg text-xs text-yellow-800">
                        <i class="fas fa-info-circle mr-1"></i> 
                        Note: Fees will only be generated for students who don't already have this fee type for the selected semester.
                    </div>
                </div>
                
                <!-- Fees List -->
                <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                    <div class="p-4 sm:p-6 border-b bg-gray-50">
                        <h2 class="text-base sm:text-lg font-semibold text-gray-800 flex items-center">
                            <i class="fas fa-list text-indigo-600 mr-2"></i>
                            Fee Records
                        </h2>
                    </div>
                    
                    <?php if (count($fees) > 0): ?>
                        <div class="table-container overflow-x-auto">
                            <table class="fees-table w-full min-w-[800px]">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Student ID</th>
                                        <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Student Name</th>
                                        <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Dept</th>
                                        <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Sem</th>
                                        <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Fee Type</th>
                                        <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Amount</th>
                                        <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Paid</th>
                                        <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Balance</th>
                                        <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                        <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Due Date</th>
                                        <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                                    </td>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    <?php foreach ($fees as $fee):
                                        $balance = $fee['amount'] - $fee['paid_amount'];
                                        $today = date('Y-m-d');
                                        $status = $fee['payment_status'];
                                        if ($status != 'paid' && $fee['due_date'] < $today) {
                                            $status = 'overdue';
                                        }
                                        $status_colors = [
                                            'paid' => 'bg-green-100 text-green-800',
                                            'pending' => 'bg-yellow-100 text-yellow-800',
                                            'partial' => 'bg-orange-100 text-orange-800',
                                            'overdue' => 'bg-red-100 text-red-800'
                                        ];
                                        $status_color = $status_colors[$status] ?? 'bg-gray-100 text-gray-800';
                                    ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-3 sm:px-6 py-3 sm:py-4 text-xs sm:text-sm font-mono"><?php echo $fee['student_id']; ?>
                                        <td class="px-3 sm:px-6 py-3 sm:py-4 text-xs sm:text-sm font-medium"><?php echo $fee['full_name']; ?>
                                        <td class="px-3 sm:px-6 py-3 sm:py-4 text-xs sm:text-sm"><?php echo $fee['department']; ?>
                                        <td class="px-3 sm:px-6 py-3 sm:py-4 text-xs sm:text-sm">Sem <?php echo $fee['semester']; ?>
                                        <td class="px-3 sm:px-6 py-3 sm:py-4 text-xs sm:text-sm"><?php echo $fee['fee_type']; ?>
                                        <td class="px-3 sm:px-6 py-3 sm:py-4 text-xs sm:text-sm font-medium">₹<?php echo number_format($fee['amount'], 2); ?>
                                        <td class="px-3 sm:px-6 py-3 sm:py-4 text-xs sm:text-sm">₹<?php echo number_format($fee['paid_amount'], 2); ?>
                                        <td class="px-3 sm:px-6 py-3 sm:py-4 text-xs sm:text-sm font-medium <?php echo $balance > 0 ? 'text-red-600' : 'text-green-600'; ?>">
                                            ₹<?php echo number_format($balance, 2); ?>
                                        
                                        <td class="px-3 sm:px-6 py-3 sm:py-4">
                                            <span class="px-1.5 sm:px-2 py-0.5 sm:py-1 text-[10px] sm:text-xs font-semibold rounded-full <?php echo $status_color; ?>">
                                                <?php echo strtoupper($status); ?>
                                            </span>
                                        
                                        <td class="px-3 sm:px-6 py-3 sm:py-4 text-xs sm:text-sm <?php echo ($fee['due_date'] < $today && $status != 'paid') ? 'text-red-600 font-semibold' : 'text-gray-600'; ?>">
                                            <?php echo date('d M Y', strtotime($fee['due_date'])); ?>
                                            <?php if($fee['due_date'] < $today && $status != 'paid'): ?>
                                                <span class="ml-1 text-[10px]">(Overdue)</span>
                                            <?php endif; ?>
                                        
                                        <td class="px-3 sm:px-6 py-3 sm:py-4 text-xs sm:text-sm space-x-2">
                                            <?php if ($balance > 0): ?>
                                                <button onclick="openPaymentModal(<?php echo $fee['id']; ?>, '<?php echo addslashes($fee['full_name']); ?>', <?php echo $fee['amount']; ?>, <?php echo $fee['paid_amount']; ?>)"
                                                    class="text-green-600 hover:text-green-900" title="Add Payment">
                                                    <i class="fas fa-money-bill-wave text-sm sm:text-base"></i>
                                                </button>
                                            <?php endif; ?>
                                            <a href="?delete_fee=<?php echo $fee['id']; ?>" onclick="return confirm('Delete this fee record?')" class="text-red-600 hover:text-red-900" title="Delete">
                                                <i class="fas fa-trash text-sm sm:text-base"></i>
                                            </a>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot class="bg-gray-50">
                                    <tr class="font-semibold">
                                        <td colspan="5" class="px-3 sm:px-6 py-3 text-right text-xs sm:text-sm">Total:</td>
                                        <td class="px-3 sm:px-6 py-3 text-xs sm:text-sm">₹<?php echo number_format(array_sum(array_column($fees, 'amount')), 2); ?></td>
                                        <td class="px-3 sm:px-6 py-3 text-xs sm:text-sm">₹<?php echo number_format(array_sum(array_column($fees, 'paid_amount')), 2); ?></td>
                                        <td class="px-3 sm:px-6 py-3 text-xs sm:text-sm">₹<?php echo number_format(array_sum(array_map(function($f) { return $f['amount'] - $f['paid_amount']; }, $fees)), 2); ?></td>
                                        <td colspan="3"></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="p-8 sm:p-12 text-center text-gray-500">
                            <i class="fas fa-receipt text-4xl sm:text-5xl mb-3 text-gray-300"></i>
                            <p>No fee records found.</p>
                            <p class="text-xs sm:text-sm mt-1">Generate fees using the form above.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Payment Modal -->
    <div id="paymentModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 p-4">
        <div class="bg-white rounded-xl w-full max-w-sm sm:max-w-md mx-auto">
            <div class="p-4 sm:p-6 border-b bg-gradient-to-r from-green-600 to-teal-600">
                <h2 class="text-lg sm:text-xl font-semibold text-white">Add Payment</h2>
                <button onclick="closePaymentModal()" class="absolute top-3 sm:top-4 right-3 sm:right-4 text-white hover:text-gray-200">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form method="POST" class="p-4 sm:p-6">
                <input type="hidden" name="fee_id" id="payment_fee_id">
                <div class="space-y-3 sm:space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Student</label>
                        <p id="payment_student_name" class="text-gray-800 font-semibold text-sm"></p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Total Amount</label>
                        <p id="payment_total_amount" class="text-gray-800 font-semibold text-sm"></p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Already Paid</label>
                        <p id="payment_paid_amount" class="text-gray-800 font-semibold text-sm"></p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Remaining Amount</label>
                        <p id="payment_remaining" class="text-orange-600 font-bold text-sm"></p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Payment Amount *</label>
                        <input type="number" name="paid_amount" id="payment_amount" required step="0.01" min="0" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                    </div>
                    <button type="submit" name="update_payment" class="w-full bg-green-600 text-white py-2 rounded-lg hover:bg-green-700 transition text-sm">
                        <i class="fas fa-rupee-sign mr-2"></i> Add Payment
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function openPaymentModal(id, name, total, paid) {
            let remaining = total - paid;
            document.getElementById('payment_fee_id').value = id;
            document.getElementById('payment_student_name').innerText = name;
            document.getElementById('payment_total_amount').innerText = '₹' + total.toFixed(2);
            document.getElementById('payment_paid_amount').innerText = '₹' + paid.toFixed(2);
            document.getElementById('payment_remaining').innerText = '₹' + remaining.toFixed(2);
            document.getElementById('payment_amount').max = remaining;
            document.getElementById('payment_amount').placeholder = 'Enter amount up to ₹' + remaining.toFixed(2);
            document.getElementById('paymentModal').classList.remove('hidden');
            document.getElementById('paymentModal').classList.add('flex');
        }
        
        function closePaymentModal() {
            document.getElementById('paymentModal').classList.add('hidden');
            document.getElementById('paymentModal').classList.remove('flex');
        }
        
        // Validate payment amount on input
        const paymentAmount = document.getElementById('payment_amount');
        if (paymentAmount) {
            paymentAmount.addEventListener('input', function () {
                let max = parseFloat(this.max);
                let value = parseFloat(this.value);
                if (value > max) {
                    this.value = max;
                    alert('Payment amount cannot exceed remaining balance!');
                }
            });
        }
    </script>
</body>
</html>