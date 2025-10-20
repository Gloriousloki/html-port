<?php
/**
 * View Mentee Details with KPI Chart
 * SMAPTS - Smart Mentorship and Academic Performance Tracking System
 */

require_once '../config/config.php';
require_once '../includes/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

$auth->checkRole(['mentor']);
$page_title = 'Mentee Details';

$mentor_id = $_SESSION['role_id'];
$student_id = $_GET['id'] ?? 0;

// Get student details
$query = "SELECT s.* FROM students s WHERE s.student_id = :student_id AND s.mentor_id = :mentor_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':student_id', $student_id);
$stmt->bindParam(':mentor_id', $mentor_id);
$stmt->execute();
$student = $stmt->fetch();

if (!$student) {
    redirect('my_mentees.php');
}

// Get latest KPI
$query = "SELECT * FROM kpi_metrics WHERE student_id = :student_id ORDER BY metric_date DESC LIMIT 1";
$stmt = $db->prepare($query);
$stmt->bindParam(':student_id', $student_id);
$stmt->execute();
$latest_kpi = $stmt->fetch();

// Get KPI history for chart
$query = "SELECT metric_date, overall_kpi, course_completion_percentage, meeting_attendance_percentage,
          project_milestone_completion, average_academic_performance
          FROM kpi_metrics 
          WHERE student_id = :student_id 
          ORDER BY metric_date DESC LIMIT 6";
$stmt = $db->prepare($query);
$stmt->bindParam(':student_id', $student_id);
$stmt->execute();
$kpi_history = array_reverse($stmt->fetchAll());

// Get recent meetings
$query = "SELECT * FROM meetings WHERE student_id = :student_id AND mentor_id = :mentor_id ORDER BY meeting_date DESC LIMIT 5";
$stmt = $db->prepare($query);
$stmt->bindParam(':student_id', $student_id);
$stmt->bindParam(':mentor_id', $mentor_id);
$stmt->execute();
$meetings = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="main-content">
    <div class="container">
        <div class="row mb-4">
            <div class="col-md-8">
                <h2><i class="bi bi-person-circle"></i> Student Profile (Read-Only)</h2>
            </div>
            <div class="col-md-4 text-end">
                <a href="my_mentees.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> Back to Mentees
                </a>
            </div>
        </div>
        
        <!-- Student Bio-Data -->
        <div class="dashboard-card mb-4">
            <h4><i class="bi bi-person-badge"></i> Student Bio-Data</h4>
            <div class="row mt-3">
                <div class="col-md-3 text-center">
                    <?php if ($student['profile_photo'] && file_exists('../assets/uploads/photos/' . $student['profile_photo'])): ?>
                        <img src="../assets/uploads/photos/<?php echo htmlspecialchars($student['profile_photo']); ?>" 
                             class="profile-photo mb-3" alt="Profile Photo">
                    <?php else: ?>
                        <div class="profile-photo mb-3 mx-auto d-flex align-items-center justify-content-center bg-primary text-white">
                            <span style="font-size: 3rem;">
                                <?php echo strtoupper(substr($student['name'], 0, 1)); ?>
                            </span>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($student['resume_pdf'] && file_exists('../assets/uploads/resumes/' . $student['resume_pdf'])): ?>
                        <a href="../assets/uploads/resumes/<?php echo htmlspecialchars($student['resume_pdf']); ?>" 
                           class="btn btn-sm btn-info" target="_blank">
                            <i class="bi bi-file-pdf"></i> View Resume
                        </a>
                    <?php endif; ?>
                </div>
                <div class="col-md-9">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <strong>Name:</strong> <?php echo htmlspecialchars($student['name']); ?>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Roll No:</strong> <?php echo htmlspecialchars($student['roll_no']); ?>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Email:</strong> <?php echo htmlspecialchars($student['email']); ?>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Phone:</strong> <?php echo htmlspecialchars($student['phone']); ?>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Gender:</strong> <?php echo htmlspecialchars($student['gender']); ?>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>DOB:</strong> <?php echo $student['dob'] ? formatDate($student['dob']) : 'N/A'; ?>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Blood Group:</strong> <?php echo htmlspecialchars($student['blood_group'] ?? 'N/A'); ?>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Year & Section:</strong> <?php echo $student['year']; ?> - <?php echo htmlspecialchars($student['section']); ?>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Preferred Domain:</strong> <?php echo htmlspecialchars($student['preferred_domain']); ?>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Career Interest:</strong> <?php echo htmlspecialchars($student['career_interest']); ?>
                        </div>
                        <div class="col-md-12 mb-3">
                            <strong>Project Title:</strong> <?php echo htmlspecialchars($student['project_title'] ?? 'Not set'); ?>
                        </div>
                        <div class="col-md-12 mb-3">
                            <strong>Address:</strong> <?php echo htmlspecialchars($student['address'] ?? 'Not provided'); ?>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Emergency Contact:</strong> <?php echo htmlspecialchars($student['emergency_contact_name'] ?? 'N/A'); ?>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Emergency Phone:</strong> <?php echo htmlspecialchars($student['emergency_contact_phone'] ?? 'N/A'); ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- KPI Dashboard -->
        <div class="dashboard-card mb-4">
            <h4><i class="bi bi-graph-up"></i> KPI Analytics</h4>
            <?php if ($latest_kpi): ?>
                <div class="row mt-3">
                    <div class="col-md-2">
                        <div class="text-center p-3 border rounded">
                            <div class="chart-container" style="height: 80px;">
                                <canvas id="courseChart"></canvas>
                            </div>
                            <h5 class="mt-2"><?php echo number_format($latest_kpi['course_completion_percentage'], 1); ?>%</h5>
                            <small>Course Completion</small>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="text-center p-3 border rounded">
                            <div class="chart-container" style="height: 80px;">
                                <canvas id="attendanceChart"></canvas>
                            </div>
                            <h5 class="mt-2"><?php echo number_format($latest_kpi['meeting_attendance_percentage'], 1); ?>%</h5>
                            <small>Meeting Attendance</small>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="text-center p-3 border rounded">
                            <div class="chart-container" style="height: 80px;">
                                <canvas id="projectChart"></canvas>
                            </div>
                            <h5 class="mt-2"><?php echo number_format($latest_kpi['project_milestone_completion'], 1); ?>%</h5>
                            <small>Project Completion</small>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="text-center p-3 border rounded">
                            <div class="chart-container" style="height: 80px;">
                                <canvas id="academicChart"></canvas>
                            </div>
                            <h5 class="mt-2"><?php echo number_format($latest_kpi['average_academic_performance'], 1); ?>%</h5>
                            <small>Academic Performance</small>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-center p-3 bg-primary bg-opacity-10 rounded">
                            <div class="chart-container" style="height: 80px;">
                                <canvas id="overallChart"></canvas>
                            </div>
                            <h3 class="mt-2 text-primary"><?php echo number_format($latest_kpi['overall_kpi'], 1); ?>%</h3>
                            <strong>Overall KPI</strong>
                        </div>
                    </div>
                </div>
                
                <!-- KPI Trend Chart -->
                <div class="row mt-4">
                    <div class="col-md-12">
                        <h5>KPI Trend</h5>
                        <div class="chart-container">
                            <canvas id="kpiTrendChart"></canvas>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <p class="text-muted mt-3">No KPI data available for this student.</p>
            <?php endif; ?>
        </div>
        
        <!-- Recent Meetings -->
        <div class="dashboard-card">
            <div class="d-flex justify-content-between align-items-center">
                <h4><i class="bi bi-calendar-event"></i> Recent Meetings</h4>
                <a href="meetings.php?student_id=<?php echo $student_id; ?>" class="btn btn-sm btn-primary">
                    <i class="bi bi-calendar-plus"></i> Schedule New Meeting
                </a>
            </div>
            <?php if (count($meetings) > 0): ?>
                <div class="table-responsive mt-3">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Purpose</th>
                                <th>Status</th>
                                <th>Feedback</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($meetings as $meeting): ?>
                                <tr>
                                    <td><?php echo formatDate($meeting['meeting_date']); ?></td>
                                    <td><?php echo date('h:i A', strtotime($meeting['meeting_time'])); ?></td>
                                    <td><?php echo htmlspecialchars($meeting['purpose']); ?></td>
                                    <td>
                                        <span class="meeting-status <?php echo strtolower($meeting['status']); ?>">
                                            <?php echo $meeting['status']; ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars(substr($meeting['feedback'] ?? 'No feedback', 0, 50)); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-muted mt-3">No meetings scheduled yet.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
// Create KPI gauge charts
<?php if ($latest_kpi): ?>
createKPIGauge('courseChart', <?php echo $latest_kpi['course_completion_percentage']; ?>, 'Course');
createKPIGauge('attendanceChart', <?php echo $latest_kpi['meeting_attendance_percentage']; ?>, 'Attendance');
createKPIGauge('projectChart', <?php echo $latest_kpi['project_milestone_completion']; ?>, 'Project');
createKPIGauge('academicChart', <?php echo $latest_kpi['average_academic_performance']; ?>, 'Academic');
createKPIGauge('overallChart', <?php echo $latest_kpi['overall_kpi']; ?>, 'Overall');

// Create KPI trend line chart
<?php if (count($kpi_history) > 0): ?>
const labels = [<?php echo implode(',', array_map(function($k) { return "'" . date('M d', strtotime($k['metric_date'])) . "'"; }, $kpi_history)); ?>];
const overallData = [<?php echo implode(',', array_map(function($k) { return $k['overall_kpi']; }, $kpi_history)); ?>];

createKPILineChart('kpiTrendChart', labels, overallData);
<?php endif; ?>
<?php endif; ?>
</script>

<?php include '../includes/footer.php'; ?>
