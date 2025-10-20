<?php
/**
 * Student KPI Analytics
 * SMAPTS - Smart Mentorship and Academic Performance Tracking System
 */

require_once '../config/config.php';
require_once '../includes/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

$auth->checkRole(['student']);
$page_title = 'My KPI Analytics';

$student_id = $_SESSION['role_id'];

// Get latest KPI
$query = "SELECT * FROM kpi_metrics WHERE student_id = :student_id ORDER BY metric_date DESC LIMIT 1";
$stmt = $db->prepare($query);
$stmt->bindParam(':student_id', $student_id);
$stmt->execute();
$latest_kpi = $stmt->fetch();

// Get KPI history for trend chart
$query = "SELECT * FROM kpi_metrics WHERE student_id = :student_id ORDER BY metric_date DESC LIMIT 10";
$stmt = $db->prepare($query);
$stmt->bindParam(':student_id', $student_id);
$stmt->execute();
$kpi_history = array_reverse($stmt->fetchAll());

// Get recent feedback from mentor
$query = "SELECT m.meeting_date, m.feedback, mt.name as mentor_name
          FROM meetings m
          JOIN mentors mt ON m.mentor_id = mt.mentor_id
          WHERE m.student_id = :student_id AND m.feedback IS NOT NULL AND m.feedback != ''
          ORDER BY m.meeting_date DESC LIMIT 5";
$stmt = $db->prepare($query);
$stmt->bindParam(':student_id', $student_id);
$stmt->execute();
$feedback_history = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="main-content">
    <div class="container">
        <div class="row mb-4">
            <div class="col-12">
                <h2><i class="bi bi-graph-up"></i> My KPI Analytics</h2>
                <p class="text-muted">Track your academic and performance progress</p>
            </div>
        </div>
        
        <?php if ($latest_kpi): ?>
            <!-- Current KPI Metrics -->
            <div class="dashboard-card mb-4">
                <h4><i class="bi bi-speedometer2"></i> Current KPI Metrics</h4>
                <div class="row mt-3">
                    <div class="col-md-2">
                        <div class="text-center p-3 border rounded">
                            <div class="chart-container" style="height: 100px;">
                                <canvas id="courseGauge"></canvas>
                            </div>
                            <h5 class="mt-2 text-<?php echo getKPIStatus($latest_kpi['course_completion_percentage']); ?>">
                                <?php echo number_format($latest_kpi['course_completion_percentage'], 1); ?>%
                            </h5>
                            <small>Course Completion</small>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="text-center p-3 border rounded">
                            <div class="chart-container" style="height: 100px;">
                                <canvas id="attendanceGauge"></canvas>
                            </div>
                            <h5 class="mt-2 text-<?php echo getKPIStatus($latest_kpi['meeting_attendance_percentage']); ?>">
                                <?php echo number_format($latest_kpi['meeting_attendance_percentage'], 1); ?>%
                            </h5>
                            <small>Meeting Attendance</small>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="text-center p-3 border rounded">
                            <div class="chart-container" style="height: 100px;">
                                <canvas id="feedbackGauge"></canvas>
                            </div>
                            <h5 class="mt-2 text-info">
                                <?php echo $latest_kpi['feedback_frequency']; ?>
                            </h5>
                            <small>Feedback Received</small>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="text-center p-3 border rounded">
                            <div class="chart-container" style="height: 100px;">
                                <canvas id="projectGauge"></canvas>
                            </div>
                            <h5 class="mt-2 text-<?php echo getKPIStatus($latest_kpi['project_milestone_completion']); ?>">
                                <?php echo number_format($latest_kpi['project_milestone_completion'], 1); ?>%
                            </h5>
                            <small>Project Milestones</small>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="text-center p-3 border rounded">
                            <div class="chart-container" style="height: 100px;">
                                <canvas id="academicGauge"></canvas>
                            </div>
                            <h5 class="mt-2 text-<?php echo getKPIStatus($latest_kpi['average_academic_performance']); ?>">
                                <?php echo number_format($latest_kpi['average_academic_performance'], 1); ?>%
                            </h5>
                            <small>Academic Score</small>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="text-center p-3 bg-primary bg-opacity-10 rounded">
                            <div class="chart-container" style="height: 100px;">
                                <canvas id="overallGauge"></canvas>
                            </div>
                            <h3 class="mt-2 text-primary">
                                <?php echo number_format($latest_kpi['overall_kpi'], 1); ?>%
                            </h3>
                            <strong>Overall KPI</strong>
                        </div>
                    </div>
                </div>
                
                <div class="row mt-4">
                    <div class="col-md-12">
                        <div class="alert alert-<?php echo getKPIStatus($latest_kpi['overall_kpi']); ?> text-center">
                            <?php
                            $kpi = $latest_kpi['overall_kpi'];
                            if ($kpi >= 75) {
                                echo '<i class="bi bi-trophy"></i> <strong>Excellent Performance!</strong> Keep up the great work!';
                            } elseif ($kpi >= 50) {
                                echo '<i class="bi bi-info-circle"></i> <strong>Average Performance.</strong> You can improve with consistent effort.';
                            } else {
                                echo '<i class="bi bi-exclamation-triangle"></i> <strong>Needs Attention.</strong> Please consult with your mentor for guidance.';
                            }
                            ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- KPI Trend Chart -->
            <?php if (count($kpi_history) > 0): ?>
                <div class="dashboard-card mb-4">
                    <h4><i class="bi bi-graph-up-arrow"></i> KPI Trend (Last 10 Updates)</h4>
                    <div class="chart-container">
                        <canvas id="kpiTrendChart"></canvas>
                    </div>
                </div>
                
                <!-- Detailed Metrics Comparison -->
                <div class="dashboard-card mb-4">
                    <h4><i class="bi bi-bar-chart"></i> Detailed Metrics Comparison</h4>
                    <div class="chart-container">
                        <canvas id="metricsComparisonChart"></canvas>
                    </div>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="alert alert-info">
                <i class="bi bi-info-circle"></i> No KPI data available yet. KPI metrics will be updated by your mentor.
            </div>
        <?php endif; ?>
        
        <!-- Mentor Feedback -->
        <div class="dashboard-card">
            <h4><i class="bi bi-chat-left-quote"></i> Recent Mentor Feedback</h4>
            <?php if (count($feedback_history) > 0): ?>
                <div class="mt-3">
                    <?php foreach ($feedback_history as $feedback): ?>
                        <div class="border-start border-primary border-4 ps-3 mb-3">
                            <p class="mb-1"><strong><?php echo formatDate($feedback['meeting_date']); ?></strong> - <?php echo htmlspecialchars($feedback['mentor_name']); ?></p>
                            <p class="mb-0"><?php echo htmlspecialchars($feedback['feedback']); ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="text-muted mt-3">No feedback received yet.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
<?php if ($latest_kpi): ?>
// Create gauge charts
createKPIGauge('courseGauge', <?php echo $latest_kpi['course_completion_percentage']; ?>, 'Course');
createKPIGauge('attendanceGauge', <?php echo $latest_kpi['meeting_attendance_percentage']; ?>, 'Attendance');
createKPIGauge('projectGauge', <?php echo $latest_kpi['project_milestone_completion']; ?>, 'Project');
createKPIGauge('academicGauge', <?php echo $latest_kpi['average_academic_performance']; ?>, 'Academic');
createKPIGauge('overallGauge', <?php echo $latest_kpi['overall_kpi']; ?>, 'Overall');

// Feedback gauge (different style)
const feedbackCtx = document.getElementById('feedbackGauge').getContext('2d');
new Chart(feedbackCtx, {
    type: 'bar',
    data: {
        labels: ['Feedback'],
        datasets: [{
            data: [<?php echo $latest_kpi['feedback_frequency']; ?>],
            backgroundColor: '#17a2b8',
            borderWidth: 0
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            tooltip: { enabled: false }
        },
        scales: {
            y: { display: false },
            x: { display: false }
        }
    }
});

<?php if (count($kpi_history) > 0): ?>
// KPI Trend Chart
const trendLabels = [<?php echo implode(',', array_map(function($k) { return "'" . date('M d', strtotime($k['metric_date'])) . "'"; }, $kpi_history)); ?>];
const overallData = [<?php echo implode(',', array_map(function($k) { return $k['overall_kpi']; }, $kpi_history)); ?>];

createKPILineChart('kpiTrendChart', trendLabels, overallData);

// Detailed Metrics Comparison Chart
const comparisonCtx = document.getElementById('metricsComparisonChart').getContext('2d');
new Chart(comparisonCtx, {
    type: 'radar',
    data: {
        labels: ['Course Completion', 'Meeting Attendance', 'Project Milestones', 'Academic Performance', 'Overall KPI'],
        datasets: [{
            label: 'Current Performance',
            data: [
                <?php echo $latest_kpi['course_completion_percentage']; ?>,
                <?php echo $latest_kpi['meeting_attendance_percentage']; ?>,
                <?php echo $latest_kpi['project_milestone_completion']; ?>,
                <?php echo $latest_kpi['average_academic_performance']; ?>,
                <?php echo $latest_kpi['overall_kpi']; ?>
            ],
            backgroundColor: 'rgba(33, 150, 243, 0.2)',
            borderColor: '#2196f3',
            borderWidth: 2
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            r: {
                beginAtZero: true,
                max: 100,
                ticks: {
                    stepSize: 20
                }
            }
        }
    }
});
<?php endif; ?>
<?php endif; ?>
</script>

<?php include '../includes/footer.php'; ?>
