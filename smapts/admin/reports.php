<?php
/**
 * Reports & Analytics
 * SMAPTS - Smart Mentorship and Academic Performance Tracking System
 */

require_once '../config/config.php';
require_once '../includes/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

$auth->checkRole(['admin']);
$page_title = 'Reports & Analytics';

// Get overall KPI data
$query = "SELECT 
          AVG(course_completion_percentage) as avg_course,
          AVG(meeting_attendance_percentage) as avg_attendance,
          AVG(project_milestone_completion) as avg_project,
          AVG(average_academic_performance) as avg_academic,
          AVG(overall_kpi) as avg_overall
          FROM (
              SELECT student_id, course_completion_percentage, meeting_attendance_percentage,
                     project_milestone_completion, average_academic_performance, overall_kpi
              FROM kpi_metrics
              WHERE (student_id, metric_date) IN (
                  SELECT student_id, MAX(metric_date)
                  FROM kpi_metrics
                  GROUP BY student_id
              )
          ) as latest_kpi";
$stmt = $db->prepare($query);
$stmt->execute();
$avg_kpi = $stmt->fetch();

// Get student performance data
$query = "SELECT s.student_id, s.name, s.roll_no, m.name as mentor_name,
          k.overall_kpi, k.course_completion_percentage, k.meeting_attendance_percentage
          FROM students s
          LEFT JOIN mentors m ON s.mentor_id = m.mentor_id
          LEFT JOIN (
              SELECT student_id, overall_kpi, course_completion_percentage, meeting_attendance_percentage
              FROM kpi_metrics
              WHERE (student_id, metric_date) IN (
                  SELECT student_id, MAX(metric_date)
                  FROM kpi_metrics
                  GROUP BY student_id
              )
          ) k ON s.student_id = k.student_id
          ORDER BY k.overall_kpi DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$student_performance = $stmt->fetchAll();

// Get mentor performance
$query = "SELECT m.mentor_id, m.name, m.employee_id, m.current_mentees,
          AVG(k.overall_kpi) as avg_mentee_kpi
          FROM mentors m
          LEFT JOIN students s ON m.mentor_id = s.mentor_id
          LEFT JOIN (
              SELECT student_id, overall_kpi
              FROM kpi_metrics
              WHERE (student_id, metric_date) IN (
                  SELECT student_id, MAX(metric_date)
                  FROM kpi_metrics
                  GROUP BY student_id
              )
          ) k ON s.student_id = k.student_id
          GROUP BY m.mentor_id
          ORDER BY avg_mentee_kpi DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$mentor_performance = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="main-content">
    <div class="container">
        <div class="row mb-4">
            <div class="col-md-6">
                <h2><i class="bi bi-file-earmark-bar-graph"></i> Reports & Analytics</h2>
            </div>
            <div class="col-md-6 text-end">
                <button class="btn btn-success" onclick="exportToCSV()">
                    <i class="bi bi-file-earmark-spreadsheet"></i> Export to CSV
                </button>
                <button class="btn btn-danger" onclick="window.print()">
                    <i class="bi bi-file-pdf"></i> Export to PDF
                </button>
            </div>
        </div>
        
        <!-- Overall KPI Metrics -->
        <div class="dashboard-card mb-4">
            <h4><i class="bi bi-bar-chart"></i> Overall KPI Metrics</h4>
            <div class="row mt-3">
                <div class="col-md-2">
                    <div class="text-center p-3 border rounded">
                        <h3 class="text-primary"><?php echo number_format($avg_kpi['avg_course'] ?? 0, 1); ?>%</h3>
                        <p class="mb-0 small">Course Completion</p>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="text-center p-3 border rounded">
                        <h3 class="text-success"><?php echo number_format($avg_kpi['avg_attendance'] ?? 0, 1); ?>%</h3>
                        <p class="mb-0 small">Meeting Attendance</p>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="text-center p-3 border rounded">
                        <h3 class="text-info"><?php echo number_format($avg_kpi['avg_project'] ?? 0, 1); ?>%</h3>
                        <p class="mb-0 small">Project Completion</p>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="text-center p-3 border rounded">
                        <h3 class="text-warning"><?php echo number_format($avg_kpi['avg_academic'] ?? 0, 1); ?>%</h3>
                        <p class="mb-0 small">Academic Performance</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="text-center p-3 bg-primary bg-opacity-10 rounded">
                        <h2 class="text-primary"><?php echo number_format($avg_kpi['avg_overall'] ?? 0, 1); ?>%</h2>
                        <p class="mb-0"><strong>Overall Average KPI</strong></p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Student Performance Table -->
        <div class="dashboard-card mb-4">
            <h4><i class="bi bi-people"></i> Student Performance Report</h4>
            <div class="table-responsive mt-3">
                <table class="table table-hover" id="studentPerformanceTable">
                    <thead class="table-primary">
                        <tr>
                            <th>Roll No</th>
                            <th>Student Name</th>
                            <th>Mentor</th>
                            <th>Course %</th>
                            <th>Attendance %</th>
                            <th>Overall KPI</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($student_performance as $student): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($student['roll_no']); ?></td>
                                <td><?php echo htmlspecialchars($student['name']); ?></td>
                                <td><?php echo htmlspecialchars($student['mentor_name'] ?? 'Not Assigned'); ?></td>
                                <td><?php echo number_format($student['course_completion_percentage'] ?? 0, 1); ?>%</td>
                                <td><?php echo number_format($student['meeting_attendance_percentage'] ?? 0, 1); ?>%</td>
                                <td><strong><?php echo number_format($student['overall_kpi'] ?? 0, 1); ?>%</strong></td>
                                <td>
                                    <?php
                                    $kpi = $student['overall_kpi'] ?? 0;
                                    $status = getKPIStatus($kpi);
                                    $label = $kpi >= 75 ? 'Excellent' : ($kpi >= 50 ? 'Average' : 'Needs Attention');
                                    ?>
                                    <span class="kpi-badge <?php echo $status; ?>"><?php echo $label; ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Mentor Performance Table -->
        <div class="dashboard-card">
            <h4><i class="bi bi-person-badge"></i> Mentor Performance Report</h4>
            <div class="table-responsive mt-3">
                <table class="table table-hover" id="mentorPerformanceTable">
                    <thead class="table-primary">
                        <tr>
                            <th>Employee ID</th>
                            <th>Mentor Name</th>
                            <th>Current Mentees</th>
                            <th>Avg Mentee KPI</th>
                            <th>Performance</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($mentor_performance as $mentor): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($mentor['employee_id']); ?></td>
                                <td><?php echo htmlspecialchars($mentor['name']); ?></td>
                                <td><?php echo $mentor['current_mentees']; ?></td>
                                <td><strong><?php echo number_format($mentor['avg_mentee_kpi'] ?? 0, 1); ?>%</strong></td>
                                <td>
                                    <?php
                                    $kpi = $mentor['avg_mentee_kpi'] ?? 0;
                                    $status = getKPIStatus($kpi);
                                    ?>
                                    <div class="progress" style="height: 25px;">
                                        <div class="progress-bar bg-<?php echo $status; ?>" role="progressbar" 
                                             style="width: <?php echo $kpi; ?>%" 
                                             aria-valuenow="<?php echo $kpi; ?>" aria-valuemin="0" aria-valuemax="100">
                                            <?php echo number_format($kpi, 1); ?>%
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function exportToCSV() {
    // Get student performance table
    let csv = 'Student Performance Report\n';
    csv += 'Roll No,Student Name,Mentor,Course %,Attendance %,Overall KPI,Status\n';
    
    const table = document.getElementById('studentPerformanceTable');
    const rows = table.querySelectorAll('tbody tr');
    
    rows.forEach(row => {
        const cols = row.querySelectorAll('td');
        let rowData = [];
        cols.forEach((col, index) => {
            if (index < 7) {
                rowData.push(col.innerText.trim());
            }
        });
        csv += rowData.join(',') + '\n';
    });
    
    // Download CSV
    const blob = new Blob([csv], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'student_performance_report.csv';
    a.click();
    window.URL.revokeObjectURL(url);
}
</script>

<?php include '../includes/footer.php'; ?>
