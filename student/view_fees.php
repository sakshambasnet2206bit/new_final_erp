<?php
session_start();
require_once '../config/database.php';

if (!isLoggedIn() || !hasRole('student')) {
    redirect('../login.php');
}

$page_title = 'View Fees';

// Get student details
$student_query = $conn->query("SELECT * FROM students WHERE user_id = {$_SESSION['user_id']}");
$student = $student_query->fetch_assoc();
$student_id = $student['id'];

// Get fee records
$fee_records = [];
$sql = "SELECT * FROM fees WHERE student_id = ? ORDER BY semester DESC, due_date ASC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $fee_records[] = $row;
}

// Calculate totals
$total_amount = 0;
$total_paid = 0;
$total_pending = 0;
foreach ($fee_records as $fee) {
    $total_amount += $fee['amount'];
    $total_paid += $fee['paid_amount'];
}
$total_pending = $total_amount - $total_paid;
$payment_percentage = $total_amount > 0 ? ($total_paid / $total_amount) * 100 : 0;

// Check overdue fees
$today = date('Y-m-d');
$overdue_fees = 0;
foreach ($fee_records as $fee) {
    if ($fee['due_date'] < $today && $fee['payment_status'] != 'paid') {
        $overdue_fees += ($fee['amount'] - $fee['paid_amount']);
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>View Fees - Student Panel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/jquery.dataTables.min.css">
    <style>
        @media (max-width: 640px) {
            .stat-card {
                padding: 0.75rem !important;
            }

            .stat-card h3 {
                font-size: 1.25rem !important;
            }

            .table-container {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }

            .fees-table {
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
                <!-- Statistics Cards - Responsive -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-6 mb-6">
                    <div class="stat-card bg-white rounded-xl shadow-sm p-3 sm:p-6 hover:shadow-lg transition">
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="text-gray-500 text-xs sm:text-sm">Total Fees</p>
                                <h3 class="text-base sm:text-3xl font-bold text-gray-800">
                                    ₹<?php echo number_format($total_amount, 0); ?></h3>
                            </div>
                            <i class="fas fa-receipt text-lg sm:text-2xl text-blue-500"></i>
                        </div>
                    </div>

                    <div class="stat-card bg-white rounded-xl shadow-sm p-3 sm:p-6 hover:shadow-lg transition">
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="text-gray-500 text-xs sm:text-sm">Amount Paid</p>
                                <h3 class="text-base sm:text-3xl font-bold text-green-600">
                                    ₹<?php echo number_format($total_paid, 0); ?></h3>
                            </div>
                            <i class="fas fa-check-circle text-lg sm:text-2xl text-green-500"></i>
                        </div>
                    </div>

                    <div class="stat-card bg-white rounded-xl shadow-sm p-3 sm:p-6 hover:shadow-lg transition">
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="text-gray-500 text-xs sm:text-sm">Pending Amount</p>
                                <h3 class="text-base sm:text-3xl font-bold text-red-600">
                                    ₹<?php echo number_format($total_pending, 0); ?></h3>
                            </div>
                            <i class="fas fa-clock text-lg sm:text-2xl text-red-500"></i>
                        </div>
                    </div>

                    <div class="stat-card bg-white rounded-xl shadow-sm p-3 sm:p-6 hover:shadow-lg transition">
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="text-gray-500 text-xs sm:text-sm">Payment Status</p>
                                <h3
                                    class="text-sm sm:text-3xl font-bold <?php echo $total_pending == 0 ? 'text-green-600' : ($overdue_fees > 0 ? 'text-red-600' : 'text-orange-600'); ?>">
                                    <?php echo $total_pending == 0 ? 'Paid' : ($overdue_fees > 0 ? 'Overdue' : 'Pending'); ?>
                                </h3>
                            </div>
                            <i class="fas fa-chart-pie text-lg sm:text-2xl text-purple-500"></i>
                        </div>
                        <div class="mt-2 w-full bg-gray-200 rounded-full h-1.5 sm:h-2">
                            <div class="<?php echo $total_pending == 0 ? 'bg-green-600' : 'bg-orange-600'; ?> h-1.5 sm:h-2 rounded-full"
                                style="width: <?php echo $payment_percentage; ?>%"></div>
                        </div>
                    </div>
                </div>

                <!-- Overdue Alert - Responsive -->
                <?php if ($overdue_fees > 0): ?>
                    <div class="mb-6 bg-red-100 border-l-4 border-red-500 text-red-700 p-3 sm:p-4 rounded shadow-sm">
                        <div class="flex flex-col sm:flex-row sm:items-center">
                            <i class="fas fa-exclamation-triangle text-xl mr-0 sm:mr-3 mb-2 sm:mb-0"></i>
                            <div>
                                <p class="font-semibold text-sm sm:text-base">Overdue Payment Alert!</p>
                                <p class="text-xs sm:text-sm">You have overdue fees of
                                    ₹<?php echo number_format($overdue_fees, 2); ?>. Please pay as soon as possible to avoid
                                    penalties.</p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Fee Records Table - Responsive -->
                <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                    <div class="p-4 sm:p-6 border-b">
                        <h2 class="text-base sm:text-lg font-semibold text-gray-800">Fee Payment History</h2>
                    </div>
                    <div class="p-4 sm:p-6">
                        <div class="table-container overflow-x-auto">
                            <table id="feesTable" class="fees-table display w-full min-w-[700px]">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th
                                            class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                            Sem</th>
                                        <th
                                            class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                            Fee Type</th>
                                        <th
                                            class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                            Amount</th>
                                        <th
                                            class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                            Paid</th>
                                        <th
                                            class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                            Balance</th>
                                        <th
                                            class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                            Due Date</th>
                                        <th
                                            class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                            Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    <?php foreach ($fee_records as $fee):
                                        $balance = $fee['amount'] - $fee['paid_amount'];
                                        $status_colors = [
                                            'paid' => 'bg-green-100 text-green-800',
                                            'pending' => 'bg-yellow-100 text-yellow-800',
                                            'partial' => 'bg-orange-100 text-orange-800',
                                            'overdue' => 'bg-red-100 text-red-800'
                                        ];
                                        $status = $fee['payment_status'];
                                        if ($status != 'paid' && $fee['due_date'] < $today) {
                                            $status = 'overdue';
                                        }
                                        $status_color = $status_colors[$status] ?? 'bg-gray-100 text-gray-800';
                                        ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-3 sm:px-6 py-3 sm:py-4 text-xs sm:text-sm">Sem
                                                <?php echo $fee['semester']; ?>
                                            <td class="px-3 sm:px-6 py-3 sm:py-4 text-xs sm:text-sm">
                                                <?php echo $fee['fee_type']; ?>
                                            <td class="px-3 sm:px-6 py-3 sm:py-4 text-xs sm:text-sm font-medium">
                                                ₹<?php echo number_format($fee['amount'], 2); ?>
                                            <td class="px-3 sm:px-6 py-3 sm:py-4 text-xs sm:text-sm">
                                                ₹<?php echo number_format($fee['paid_amount'], 2); ?>
                                            <td
                                                class="px-3 sm:px-6 py-3 sm:py-4 text-xs sm:text-sm font-medium <?php echo $balance > 0 ? 'text-red-600' : 'text-green-600'; ?>">
                                                ₹<?php echo number_format($balance, 2); ?>
                                                
                                            <td
                                                class="px-3 sm:px-6 py-3 sm:py-4 text-xs sm:text-sm <?php echo ($fee['due_date'] < $today && $status != 'paid') ? 'text-red-600 font-semibold' : 'text-gray-600'; ?>">
                                                <?php echo date('d M Y', strtotime($fee['due_date'])); ?>
                                                <?php if ($fee['due_date'] < $today && $status != 'paid'): ?>
                                                    <span class="ml-1 text-[10px] sm:text-xs">(Overdue)</span>
                                                <?php endif; ?>
                                                
                                            <td class="px-3 sm:px-6 py-3 sm:py-4">
                                                <span
                                                    class="px-1.5 sm:px-2 py-0.5 sm:py-1 text-[10px] sm:text-xs font-semibold rounded-full <?php echo $status_color; ?>">
                                                    <?php echo strtoupper($status); ?>
                                                </span>
                                                
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot class="bg-gray-50">
                                    <tr class="font-semibold">
                                        <td colspan="2" class="px-3 sm:px-6 py-3 text-right text-xs sm:text-sm">Total:
                                        </td>
                                        <td class="px-3 sm:px-6 py-3 text-xs sm:text-sm">
                                            ₹<?php echo number_format($total_amount, 2); ?></td>
                                        <td class="px-3 sm:px-6 py-3 text-xs sm:text-sm">
                                            ₹<?php echo number_format($total_paid, 2); ?></td>
                                        <td class="px-3 sm:px-6 py-3 text-xs sm:text-sm">
                                            ₹<?php echo number_format($total_pending, 2); ?></td>
                                        <td colspan="2"></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Payment Instructions - Responsive -->
                <div class="mt-6 bg-blue-50 rounded-xl p-3 sm:p-4 border border-blue-200">
                    <div class="flex flex-col sm:flex-row items-start">
                        <i class="fas fa-info-circle text-blue-500 text-lg sm:text-xl mr-0 sm:mr-3 mb-2 sm:mb-0"></i>
                        <div>
                            <h3 class="font-semibold text-blue-800 text-sm sm:text-base">Payment Instructions:</h3>
                            <ul class="text-xs sm:text-sm text-blue-700 mt-2 space-y-1">
                                <li>• Fees can be paid at the college accounts office during working hours</li>
                                <li>• Online payment options coming soon</li>
                                <li>• Late payment may incur additional charges</li>
                                <li>• Keep your student ID ready when making payments</li>
                                <li>• Collect receipt after payment for future reference</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        $(document).ready(function () {
            $('#feesTable').DataTable({
                pageLength: 10,
                order: [[0, 'desc']],
                responsive: true,
                language: {
                    search: "_INPUT_",
                    searchPlaceholder: "Search fees...",
                    lengthMenu: "Show _MENU_ entries",
                    info: "Showing _START_ to _END_ of _TOTAL_ entries"
                }
            });
        });
    </script>
</body>

</html>