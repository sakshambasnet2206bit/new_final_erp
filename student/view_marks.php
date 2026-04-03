<?php
session_start();
require_once '../config/database.php';

if (!isLoggedIn() || !hasRole('student')) {
    redirect('../login.php');
}

$page_title = 'View Marks';

// Get student details
$student_query = $conn->query("SELECT * FROM students WHERE user_id = {$_SESSION['user_id']}");
$student = $student_query->fetch_assoc();
$student_id = $student['id'];

// Get marks records with course details
$marks_records = [];
$sql = "SELECT m.*, c.course_name, c.course_code, c.credits 
        FROM marks m 
        JOIN courses c ON m.course_id = c.id 
        WHERE m.student_id = ? 
        ORDER BY c.semester DESC, m.exam_date DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $marks_records[] = $row;
}

// Calculate overall statistics
$total_marks = 0;
$total_max_marks = 0;
$course_aggregates = [];

foreach ($marks_records as $record) {
    $total_marks += $record['marks_obtained'];
    $total_max_marks += $record['max_marks'];

    $key = $record['course_code'];
    if (!isset($course_aggregates[$key])) {
        $course_aggregates[$key] = [
            'name' => $record['course_name'],
            'code' => $record['course_code'],
            'total' => 0,
            'max' => 0,
            'exams' => []
        ];
    }
    $course_aggregates[$key]['total'] += $record['marks_obtained'];
    $course_aggregates[$key]['max'] += $record['max_marks'];
    $course_aggregates[$key]['exams'][] = [
        'type' => $record['exam_type'],
        'obtained' => $record['marks_obtained'],
        'max' => $record['max_marks'],
        'percentage' => ($record['marks_obtained'] / $record['max_marks']) * 100
    ];
}

$overall_percentage = $total_max_marks > 0 ? ($total_marks / $total_max_marks) * 100 : 0;

function calculateGrade($percentage)
{
    if ($percentage >= 90)
        return ['A+', 'text-green-600'];
    if ($percentage >= 80)
        return ['A', 'text-green-500'];
    if ($percentage >= 70)
        return ['B+', 'text-blue-600'];
    if ($percentage >= 60)
        return ['B', 'text-blue-500'];
    if ($percentage >= 50)
        return ['C+', 'text-yellow-600'];
    if ($percentage >= 40)
        return ['C', 'text-yellow-500'];
    if ($percentage >= 33)
        return ['D', 'text-orange-500'];
    return ['F', 'text-red-600'];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>View Marks - Student Panel</title>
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

            .marks-table {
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
                <!-- Overall Statistics - Responsive -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-6 mb-6">
                    <div class="stat-card bg-white rounded-xl shadow-sm p-3 sm:p-6 hover:shadow-lg transition">
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="text-gray-500 text-xs sm:text-sm">Total Marks</p>
                                <h3 class="text-base sm:text-3xl font-bold text-gray-800">
                                    <?php echo number_format($total_marks, 0); ?>
                                </h3>
                            </div>
                            <i class="fas fa-star text-lg sm:text-2xl text-yellow-500"></i>
                        </div>
                        <p class="text-xs text-gray-500 mt-1 sm:mt-2">Out of
                            <?php echo number_format($total_max_marks, 0); ?></p>
                    </div>

                    <div class="stat-card bg-white rounded-xl shadow-sm p-3 sm:p-6 hover:shadow-lg transition">
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="text-gray-500 text-xs sm:text-sm">Overall %</p>
                                <h3 class="text-base sm:text-3xl font-bold text-green-600">
                                    <?php echo number_format($overall_percentage, 1); ?>%
                                </h3>
                            </div>
                            <i class="fas fa-chart-line text-lg sm:text-2xl text-green-500"></i>
                        </div>
                        <div class="mt-1 sm:mt-2 w-full bg-gray-200 rounded-full h-1.5 sm:h-2">
                            <div class="bg-green-600 h-1.5 sm:h-2 rounded-full"
                                style="width: <?php echo $overall_percentage; ?>%"></div>
                        </div>
                    </div>

                    <div class="stat-card bg-white rounded-xl shadow-sm p-3 sm:p-6 hover:shadow-lg transition">
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="text-gray-500 text-xs sm:text-sm">Courses</p>
                                <h3 class="text-base sm:text-3xl font-bold text-purple-600">
                                    <?php echo count($course_aggregates); ?>
                                </h3>
                            </div>
                            <i class="fas fa-book-open text-lg sm:text-2xl text-purple-500"></i>
                        </div>
                        <p class="text-xs text-gray-500 mt-1 sm:mt-2">With marks recorded</p>
                    </div>
                </div>

                <!-- Course-wise Performance - Responsive -->
                <div class="bg-white rounded-xl shadow-sm p-4 sm:p-6 mb-6">
                    <h2 class="text-base sm:text-lg font-semibold text-gray-800 mb-4">Course-wise Performance</h2>
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-3 sm:gap-6">
                        <?php foreach ($course_aggregates as $course): ?>
                            <?php $percentage = $course['max'] > 0 ? ($course['total'] / $course['max']) * 100 : 0; ?>
                            <?php $grade_info = calculateGrade($percentage); ?>
                            <div class="border rounded-lg p-3 sm:p-4 hover:shadow-md transition">
                                <div class="flex justify-between items-start mb-2 sm:mb-3">
                                    <div>
                                        <h3 class="text-sm sm:text-base font-semibold text-gray-800">
                                            <?php echo strlen($course['name']) > 30 ? substr($course['name'], 0, 27) . '...' : $course['name']; ?>
                                        </h3>
                                        <p class="text-[10px] sm:text-xs text-gray-500">
                                            <?php echo $course['code']; ?>
                                        </p>
                                    </div>
                                    <div class="text-right">
                                        <p class="text-base sm:text-lg font-bold <?php echo $grade_info[1]; ?>">
                                            <?php echo $grade_info[0]; ?>
                                        </p>
                                        <p class="text-[10px] sm:text-xs text-gray-500">Grade</p>
                                    </div>
                                </div>
                                <div class="flex justify-between text-xs sm:text-sm mb-1 sm:mb-2">
                                    <span class="text-gray-600">Total Marks:</span>
                                    <span class="font-medium">
                                        <?php echo number_format($course['total'], 1); ?> /
                                        <?php echo number_format($course['max'], 1); ?>
                                    </span>
                                </div>
                                <div class="mb-2 sm:mb-3">
                                    <div class="w-full bg-gray-200 rounded-full h-1.5 sm:h-2">
                                        <div class="bg-indigo-600 h-1.5 sm:h-2 rounded-full"
                                            style="width: <?php echo $percentage; ?>%"></div>
                                    </div>
                                    <p class="text-[10px] sm:text-xs text-gray-500 mt-1">
                                        <?php echo number_format($percentage, 1); ?>% overall
                                    </p>
                                </div>
                                <div class="grid grid-cols-2 gap-1 sm:gap-2 mt-2 sm:mt-3 pt-2 sm:pt-3 border-t">
                                    <?php foreach ($course['exams'] as $exam): ?>
                                        <div class="bg-gray-50 rounded p-1.5 sm:p-2">
                                            <p class="text-[10px] sm:text-xs text-gray-500">
                                                <?php echo ucfirst($exam['type']); ?>
                                            </p>
                                            <p class="text-xs sm:text-sm font-semibold">
                                                <?php echo number_format($exam['obtained'], 1); ?> / <?php echo $exam['max']; ?>
                                            </p>
                                            <p
                                                class="text-[10px] sm:text-xs <?php echo $exam['percentage'] >= 40 ? 'text-green-600' : 'text-red-600'; ?>">
                                                <?php echo number_format($exam['percentage'], 1); ?>%
                                            </p>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Detailed Marks Table - Responsive -->
                <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                    <div class="p-4 sm:p-6 border-b">
                        <h2 class="text-base sm:text-lg font-semibold text-gray-800">Detailed Marks Records</h2>
                    </div>
                    <div class="p-4 sm:p-6">
                        <div class="table-container overflow-x-auto">
                            <table id="marksTable" class="marks-table display w-full min-w-[700px]">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th
                                            class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                            Code</th>
                                        <th
                                            class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                            Course Name</th>
                                        <th
                                            class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                            Exam</th>
                                        <th
                                            class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                            Marks</th>
                                        <th
                                            class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                            Max</th>
                                        <th
                                            class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                            %</th>
                                        <th
                                            class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                            Grade</th>
                                        <th
                                            class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                            Date</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    <?php foreach ($marks_records as $record):
                                        $percentage = ($record['marks_obtained'] / $record['max_marks']) * 100;
                                        $grade_info = calculateGrade($percentage);
                                        ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-3 sm:px-6 py-3 sm:py-4 text-xs sm:text-sm font-mono">
                                                <?php echo $record['course_code']; ?>21
                                            <td class="px-3 sm:px-6 py-3 sm:py-4 text-xs sm:text-sm">
                                                <?php echo strlen($record['course_name']) > 25 ? substr($record['course_name'], 0, 22) . '...' : $record['course_name']; ?>
                                                21
                                            <td class="px-3 sm:px-6 py-3 sm:py-4 text-xs sm:text-sm">
                                                <?php echo ucfirst($record['exam_type']); ?>21
                                            <td class="px-3 sm:px-6 py-3 sm:py-4 text-xs sm:text-sm font-medium">
                                                <?php echo number_format($record['marks_obtained'], 1); ?>21
                                            <td class="px-3 sm:px-6 py-3 sm:py-4 text-xs sm:text-sm">
                                                <?php echo number_format($record['max_marks'], 1); ?>21
                                            <td class="px-3 sm:px-6 py-3 sm:py-4 text-xs sm:text-sm font-medium">
                                                <?php echo number_format($percentage, 1); ?>%21
                                            <td class="px-3 sm:px-6 py-3 sm:py-4">
                                                <span
                                                    class="px-1.5 sm:px-2 py-0.5 sm:py-1 text-[10px] sm:text-xs font-semibold rounded-full <?php echo $grade_info[1]; ?> bg-gray-100">
                                                    <?php echo $grade_info[0]; ?>
                                                </span>
                                                21
                                            <td class="px-3 sm:px-6 py-3 sm:py-4 text-xs sm:text-sm">
                                                <?php echo date('d M Y', strtotime($record['exam_date'])); ?>21
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        $(document).ready(function () {
            $('#marksTable').DataTable({
                pageLength: 10,
                order: [[0, 'asc']],
                responsive: true,
                language: {
                    search: "_INPUT_",
                    searchPlaceholder: "Search marks...",
                    lengthMenu: "Show _MENU_ entries",
                    info: "Showing _START_ to _END_ of _TOTAL_ entries"
                }
            });
        });
    </script>
</body>
</html>