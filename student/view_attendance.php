<?php
session_start();
require_once '../config/database.php';

if (!isLoggedIn() || !hasRole('student')) {
    redirect('../login.php');
}

$page_title = 'View Attendance';

// Get student details
$student_query = $conn->query("SELECT * FROM students WHERE user_id = {$_SESSION['user_id']}");
$student = $student_query->fetch_assoc();
$student_id = $student['id'];

// Get attendance records
$attendance_records = [];
$sql = "SELECT a.*, c.course_name, c.course_code 
        FROM attendance a 
        JOIN courses c ON a.course_id = c.id 
        WHERE a.student_id = ? 
        ORDER BY a.date DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $attendance_records[] = $row;
}

// Calculate statistics
$total_present = 0;
$total_absent = 0;
$total_late = 0;
$course_stats = [];

foreach ($attendance_records as $record) {
    if ($record['status'] == 'present')
        $total_present++;
    if ($record['status'] == 'absent')
        $total_absent++;
    if ($record['status'] == 'late')
        $total_late++;

    if (!isset($course_stats[$record['course_name']])) {
        $course_stats[$record['course_name']] = ['present' => 0, 'absent' => 0, 'late' => 0, 'total' => 0, 'code' => $record['course_code']];
    }
    $course_stats[$record['course_name']][$record['status']]++;
    $course_stats[$record['course_name']]['total']++;
}

$total_classes = $total_present + $total_absent + $total_late;
$attendance_percentage = $total_classes > 0 ? ($total_present / $total_classes) * 100 : 0;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>View Attendance - Student Panel</title>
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

            .attendance-table {
                min-width: 500px;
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
                                <p class="text-gray-500 text-xs sm:text-sm">Total Classes</p>
                                <h3 class="text-xl sm:text-3xl font-bold text-gray-800"><?php echo $total_classes; ?>
                                </h3>
                            </div>
                            <i class="fas fa-calendar-alt text-lg sm:text-2xl text-blue-500"></i>
                        </div>
                    </div>
                    <div class="stat-card bg-white rounded-xl shadow-sm p-3 sm:p-6 hover:shadow-lg transition">
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="text-gray-500 text-xs sm:text-sm">Present</p>
                                <h3 class="text-xl sm:text-3xl font-bold text-green-600"><?php echo $total_present; ?>
                                </h3>
                            </div>
                            <i class="fas fa-check-circle text-lg sm:text-2xl text-green-500"></i>
                        </div>
                    </div>
                    <div class="stat-card bg-white rounded-xl shadow-sm p-3 sm:p-6 hover:shadow-lg transition">
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="text-gray-500 text-xs sm:text-sm">Absent</p>
                                <h3 class="text-xl sm:text-3xl font-bold text-red-600"><?php echo $total_absent; ?></h3>
                            </div>
                            <i class="fas fa-times-circle text-lg sm:text-2xl text-red-500"></i>
                        </div>
                    </div>
                    <div class="stat-card bg-white rounded-xl shadow-sm p-3 sm:p-6 hover:shadow-lg transition">
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="text-gray-500 text-xs sm:text-sm">Attendance %</p>
                                <h3 class="text-xl sm:text-3xl font-bold text-purple-600">
                                    <?php echo number_format($attendance_percentage, 1); ?>%</h3>
                            </div>
                            <i class="fas fa-chart-line text-lg sm:text-2xl text-purple-500"></i>
                        </div>
                        <div class="mt-2 w-full bg-gray-200 rounded-full h-1.5 sm:h-2">
                            <div class="bg-purple-600 h-1.5 sm:h-2 rounded-full"
                                style="width: <?php echo $attendance_percentage; ?>%"></div>
                        </div>
                    </div>
                </div>

                <!-- Course-wise Statistics - Responsive -->
                <div class="bg-white rounded-xl shadow-sm p-4 sm:p-6 mb-6">
                    <h2 class="text-base sm:text-lg font-semibold text-gray-800 mb-4">Course-wise Attendance</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
                        <?php foreach ($course_stats as $course_name => $stats): ?>
                            <div class="border rounded-lg p-3 sm:p-4">
                                <div class="flex justify-between items-start mb-2">
                                    <div>
                                        <h3 class="text-sm sm:text-base font-medium text-gray-800">
                                            <?php echo strlen($course_name) > 25 ? substr($course_name, 0, 22) . '...' : $course_name; ?>
                                        </h3>
                                        <p class="text-xs text-gray-500"><?php echo $stats['code']; ?></p>
                                    </div>
                                    <span
                                        class="text-xs sm:text-sm font-bold <?php echo ($stats['present'] / $stats['total']) * 100 >= 75 ? 'text-green-600' : 'text-red-600'; ?>">
                                        <?php echo round(($stats['present'] / $stats['total']) * 100, 1); ?>%
                                    </span>
                                </div>
                                <div class="space-y-1 text-xs sm:text-sm">
                                    <div class="flex justify-between">
                                        <span class="text-gray-600">Present:</span>
                                        <span class="font-medium text-green-600"><?php echo $stats['present']; ?></span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="text-gray-600">Absent:</span>
                                        <span class="font-medium text-red-600"><?php echo $stats['absent']; ?></span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="text-gray-600">Late:</span>
                                        <span class="font-medium text-yellow-600"><?php echo $stats['late']; ?></span>
                                    </div>
                                    <div class="mt-2 w-full bg-gray-200 rounded-full h-1 sm:h-1.5">
                                        <div class="bg-green-600 h-1 sm:h-1.5 rounded-full"
                                            style="width: <?php echo ($stats['present'] / $stats['total']) * 100; ?>%">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Detailed Records - Responsive Table -->
                <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                    <div class="p-4 sm:p-6 border-b">
                        <h2 class="text-base sm:text-lg font-semibold text-gray-800">Attendance Records</h2>
                    </div>
                    <div class="p-4 sm:p-6">
                        <div class="table-container overflow-x-auto">
                            <table id="attendanceTable" class="attendance-table display w-full min-w-[500px]">
                                <thead>
                                    <tr class="bg-gray-50">
                                        <th
                                            class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                            Date</th>
                                        <th
                                            class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                            Course Code</th>
                                        <th
                                            class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                            Course Name</th>
                                        <th
                                            class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                            Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    <?php foreach ($attendance_records as $record): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-3 sm:px-6 py-3 sm:py-4 text-xs sm:text-sm">
                                                <?php echo date('d M Y', strtotime($record['date'])); ?></td>
                                            <td class="px-3 sm:px-6 py-3 sm:py-4 text-xs sm:text-sm font-mono">
                                                <?php echo $record['course_code']; ?></td>
                                            <td class="px-3 sm:px-6 py-3 sm:py-4 text-xs sm:text-sm">
                                                <?php echo strlen($record['course_name']) > 30 ? substr($record['course_name'], 0, 27) . '...' : $record['course_name']; ?>
                                            </td>
                                            <td class="px-3 sm:px-6 py-3 sm:py-4">
                                                <?php
                                                $status_colors = [
                                                    'present' => 'bg-green-100 text-green-800',
                                                    'absent' => 'bg-red-100 text-red-800',
                                                    'late' => 'bg-yellow-100 text-yellow-800'
                                                ];
                                                $color = $status_colors[$record['status']];
                                                ?>
                                                <span
                                                    class="px-1.5 sm:px-2 py-0.5 sm:py-1 text-[10px] sm:text-xs font-semibold rounded-full <?php echo $color; ?>">
                                                    <?php echo ucfirst($record['status']); ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Attendance Info Card -->
                <?php if ($attendance_percentage < 75): ?>
                    <div class="mt-6 bg-red-50 border-l-4 border-red-500 rounded-xl p-3 sm:p-4">
                        <div class="flex items-start">
                            <i class="fas fa-exclamation-triangle text-red-500 text-lg sm:text-xl mr-3 mt-0.5"></i>
                            <div>
                                <h3 class="font-semibold text-red-800 text-sm sm:text-base">Low Attendance Warning!</h3>
                                <p class="text-xs sm:text-sm text-red-700 mt-1">
                                    Your attendance is below 75%. Please attend classes regularly to meet the minimum
                                    requirement for examinations.
                                </p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <script>
        $(document).ready(function () {
            $('#attendanceTable').DataTable({
                pageLength: 10,
                order: [[0, 'desc']],
                responsive: true,
                language: {
                    search: "_INPUT_",
                    searchPlaceholder: "Search records...",
                    lengthMenu: "Show _MENU_ entries",
                    info: "Showing _START_ to _END_ of _TOTAL_ entries"
                }
            });
        });
    </script>
</body>

</html>