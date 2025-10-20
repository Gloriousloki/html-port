<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and is student
require_role('student');

$page_title = 'Student Dashboard';
$student_id = $_SESSION['profile_id'];

// Get student data and statistics
try {
    // Get student info with mentor details
    $student_query = "
        SELECT s.*, m.name as mentor_name, m.email as mentor_email, m.phone as mentor_phone,
               m.specialization as mentor_specialization, m.qualification as mentor_qualification
        FROM students s
        LEFT JOIN mentors m ON s.mentor_id = m.mentor_id
        WHERE s.student_id = :student_id
    ";
    $student_stmt = $db->prepare($student_query);
    $student_stmt->bindParam(':student_id', $student_id);
    $student_stmt->execute();
    $student_info = $student_stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get KPI data
    $kpi_query = "
        SELECT 
            metric_type,
            AVG(metric_value) as avg_value,
            MAX(measurement_date) as last_updated
        FROM kpi_metrics 
        WHERE student_id = :student_id 
        AND measurement_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        GROUP BY metric_type
    ";
    $kpi_stmt = $db->prepare($kpi_query);
    $kpi_stmt->bindParam(':student_id', $student_id);
    $kpi_stmt->execute();
    $kpi_data = $kpi_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Process KPI data into associative array
    $kpis = [
        'course_completion' => 0,
        'meeting_attendance' => 0,
        'feedback_frequency' => 0,
        'project_milestone' => 0,
        'academic_performance' => 0
    ];
    
    foreach ($kpi_data as $kpi) {
        $kpis[$kpi['metric_type']] = round($kpi['avg_value'], 1);
    }
    
    // Calculate overall KPI
    $overall_kpi = array_sum($kpis) / count($kpis);
    
    // Get upcoming meetings
    $meetings_query = "
        SELECT m.*, mt.name as mentor_name
        FROM meetings m
        JOIN mentors mt ON m.mentor_id = mt.mentor_id
        WHERE m.student_id = :student_id 
        AND m.meeting_date >= CURDATE()
        AND m.attendance = 'scheduled'
        ORDER BY m.meeting_date, m.meeting_time
        LIMIT 5
    ";
    $meetings_stmt = $db->prepare($meetings_query);
    $meetings_stmt->bindParam(':student_id', $student_id);
    $meetings_stmt->execute();
    $upcoming_meetings = $meetings_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get recent feedback
    $feedback_query = "
        SELECT m.*, mt.name as mentor_name
        FROM meetings m
        JOIN mentors mt ON m.mentor_id = mt.mentor_id
        WHERE m.student_id = :student_id 
        AND m.feedback IS NOT NULL 
        AND m.feedback != ''
        ORDER BY m.meeting_date DESC
        LIMIT 3
    ";
    $feedback_stmt = $db->prepare($feedback_query);
    $feedback_stmt->bindParam(':student_id', $student_id);
    $feedback_stmt->execute();
    $recent_feedback = $feedback_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get meeting statistics
    $meeting_stats_query = "
        SELECT 
            COUNT(*) as total_meetings,
            COUNT(CASE WHEN attendance = 'present' THEN 1 END) as attended_meetings,
            COUNT(CASE WHEN meeting_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) THEN 1 END) as recent_meetings
        FROM meetings 
        WHERE student_id = :student_id
    ";
    $meeting_stats_stmt = $db->prepare($meeting_stats_query);
    $meeting_stats_stmt->bindParam(':student_id', $student_id);
    $meeting_stats_stmt->execute();
    $meeting_stats = $meeting_stats_stmt->fetch(PDO::FETCH_ASSOC);
    
    $attendance_rate = $meeting_stats['total_meetings'] > 0 ? 
        ($meeting_stats['attended_meetings'] / $meeting_stats['total_meetings']) * 100 : 0;
    
} catch(PDOException $e) {
    $error_message = "Error loading dashboard data: " . $e->getMessage();
}

include '../includes/header.php';
?>

<?php include 'sidebar.php'; ?>

<!-- Main content -->
<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">
            <i class="fas fa-tachometer-alt me-2"></i>Student Dashboard
        </h1>
        <div class="btn-toolbar mb-2 mb-md-0">
            <div class="btn-group me-2">
                <a href="profile.php" class="btn btn-sm btn-primary">
                    <i class="fas fa-edit"></i> Update Profile
                </a>
                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="refreshDashboard()">
                    <i class="fas fa-sync-alt"></i> Refresh
                </button>
            </div>
        </div>
    </div>

    <?php if (isset($error_message)): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-triangle me-2"></i>
            <?php echo htmlspecialchars($error_message); ?>
        </div>
    <?php endif; ?>

    <!-- Welcome Section -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h4>Welcome back, <?php echo htmlspecialchars($student_info['name']); ?>!</h4>
                            <p class="mb-0">
                                <i class="fas fa-id-card me-2"></i>Roll No: <?php echo htmlspecialchars($student_info['roll_no']); ?>
                                <span class="ms-3"><i class="fas fa-graduation-cap me-2"></i>Year <?php echo $student_info['year_of_study']; ?></span>
                                <?php if ($student_info['section']): ?>
                                    <span class="ms-3"><i class="fas fa-users me-2"></i>Section <?php echo htmlspecialchars($student_info['section']); ?></span>
                                <?php endif; ?>
                            </p>
                        </div>
                        <div class="col-md-4 text-end">
                            <?php if ($student_info['profile_photo'] && file_exists("../assets/uploads/photos/" . $student_info['profile_photo'])): ?>
                                <img src="../assets/uploads/photos/<?php echo htmlspecialchars($student_info['profile_photo']); ?>" 
                                     class="profile-photo" alt="Profile">
                            <?php else: ?>
                                <div class="bg-white text-primary rounded-circle d-inline-flex align-items-center justify-content-center" 
                                     style="width: 80px; height: 80px; font-size: 32px;">
                                    <?php echo strtoupper(substr($student_info['name'], 0, 1)); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="row mb-4">
        <div class="col-xl-2 col-md-4 col-sm-6 mb-3">
            <div class="card text-center kpi-card <?php echo get_kpi_color_class($overall_kpi); ?>">
                <div class="card-body">
                    <div class="kpi-value"><?php echo round($overall_kpi, 1); ?>%</div>
                    <div class="kpi-label">Overall KPI</div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-2 col-md-4 col-sm-6 mb-3">
            <div class="card text-center kpi-card <?php echo get_kpi_color_class($kpis['course_completion']); ?>">
                <div class="card-body">
                    <div class="kpi-value"><?php echo $kpis['course_completion']; ?>%</div>
                    <div class="kpi-label">Course Progress</div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-2 col-md-4 col-sm-6 mb-3">
            <div class="card text-center kpi-card <?php echo get_kpi_color_class($attendance_rate); ?>">
                <div class="card-body">
                    <div class="kpi-value"><?php echo round($attendance_rate, 1); ?>%</div>
                    <div class="kpi-label">Meeting Attendance</div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-2 col-md-4 col-sm-6 mb-3">
            <div class="card text-center kpi-card <?php echo get_kpi_color_class($kpis['academic_performance']); ?>">
                <div class="card-body">
                    <div class="kpi-value"><?php echo $kpis['academic_performance']; ?>%</div>
                    <div class="kpi-label">Academic Score</div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-2 col-md-4 col-sm-6 mb-3">
            <div class="card text-center kpi-card <?php echo get_kpi_color_class($kpis['project_milestone']); ?>">
                <div class="card-body">
                    <div class="kpi-value"><?php echo $kpis['project_milestone']; ?>%</div>
                    <div class="kpi-label">Project Progress</div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-2 col-md-4 col-sm-6 mb-3">
            <div class="card text-center">
                <div class="card-body">
                    <div class="kpi-value text-info"><?php echo $meeting_stats['total_meetings']; ?></div>
                    <div class="kpi-label">Total Meetings</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Mentor Information -->
        <div class="col-lg-4 mb-4">
            <div class="card shadow">
                <div class="card-header">
                    <h6 class="m-0 font-weight-bold text-primary">My Mentor</h6>
                </div>
                <div class="card-body">
                    <?php if ($student_info['mentor_name']): ?>
                        <div class="text-center mb-3">
                            <div class="bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-2" 
                                 style="width: 60px; height: 60px; font-size: 24px;">
                                <?php echo strtoupper(substr($student_info['mentor_name'], 0, 1)); ?>
                            </div>
                            <h5><?php echo htmlspecialchars($student_info['mentor_name']); ?></h5>
                            <?php if ($student_info['mentor_specialization']): ?>
                                <p class="text-muted"><?php echo htmlspecialchars($student_info['mentor_specialization']); ?></p>
                            <?php endif; ?>
                        </div>
                        
                        <div class="contact-info">
                            <?php if ($student_info['mentor_email']): ?>
                                <p class="mb-2">
                                    <i class="fas fa-envelope text-primary me-2"></i>
                                    <a href="mailto:<?php echo htmlspecialchars($student_info['mentor_email']); ?>">
                                        <?php echo htmlspecialchars($student_info['mentor_email']); ?>
                                    </a>
                                </p>
                            <?php endif; ?>
                            
                            <?php if ($student_info['mentor_phone']): ?>
                                <p class="mb-2">
                                    <i class="fas fa-phone text-primary me-2"></i>
                                    <a href="tel:<?php echo htmlspecialchars($student_info['mentor_phone']); ?>">
                                        <?php echo htmlspecialchars($student_info['mentor_phone']); ?>
                                    </a>
                                </p>
                            <?php endif; ?>
                            
                            <?php if ($student_info['mentor_qualification']): ?>
                                <p class="mb-2">
                                    <i class="fas fa-graduation-cap text-primary me-2"></i>
                                    <?php echo htmlspecialchars($student_info['mentor_qualification']); ?>
                                </p>
                            <?php endif; ?>
                        </div>
                        
                        <div class="text-center mt-3">
                            <a href="mentor.php" class="btn btn-primary btn-sm">View Details</a>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-user-times fa-3x text-muted mb-3"></i>
                            <h6 class="text-muted">No Mentor Assigned</h6>
                            <p class="text-muted small">You will be assigned a mentor soon by the admin.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- KPI Progress Chart -->
        <div class="col-lg-8 mb-4">
            <div class="card shadow">
                <div class="card-header">
                    <h6 class="m-0 font-weight-bold text-primary">Performance Overview</h6>
                </div>
                <div class="card-body">
                    <div class="chart-container">
                        <canvas id="kpiChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Upcoming Meetings -->
        <div class="col-lg-6 mb-4">
            <div class="card shadow">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">Upcoming Meetings</h6>
                    <a href="meetings.php" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="card-body">
                    <?php if (!empty($upcoming_meetings)): ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($upcoming_meetings as $meeting): ?>
                                <div class="list-group-item d-flex justify-content-between align-items-start">
                                    <div class="ms-2 me-auto">
                                        <div class="fw-bold">Meeting with <?php echo htmlspecialchars($meeting['mentor_name']); ?></div>
                                        <small class="text-muted">
                                            <i class="fas fa-calendar me-1"></i><?php echo format_date($meeting['meeting_date']); ?>
                                            <i class="fas fa-clock ms-2 me-1"></i><?php echo date('H:i', strtotime($meeting['meeting_time'])); ?>
                                        </small>
                                        <?php if ($meeting['purpose']): ?>
                                            <br><small class="text-muted"><?php echo htmlspecialchars($meeting['purpose']); ?></small>
                                        <?php endif; ?>
                                    </div>
                                    <span class="badge bg-primary rounded-pill">
                                        <?php echo ucfirst($meeting['meeting_type']); ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-calendar-alt fa-3x text-muted mb-3"></i>
                            <h6 class="text-muted">No Upcoming Meetings</h6>
                            <p class="text-muted small">Your mentor will schedule meetings with you.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Recent Feedback -->
        <div class="col-lg-6 mb-4">
            <div class="card shadow">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">Recent Feedback</h6>
                    <a href="feedback.php" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="card-body">
                    <?php if (!empty($recent_feedback)): ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($recent_feedback as $feedback): ?>
                                <div class="list-group-item">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h6 class="mb-1"><?php echo htmlspecialchars($feedback['mentor_name']); ?></h6>
                                        <small><?php echo get_time_ago($feedback['meeting_date']); ?></small>
                                    </div>
                                    <p class="mb-1"><?php echo htmlspecialchars(substr($feedback['feedback'], 0, 100)); ?>...</p>
                                    <small class="text-muted"><?php echo format_date($feedback['meeting_date']); ?></small>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-comments fa-3x text-muted mb-3"></i>
                            <h6 class="text-muted">No Feedback Yet</h6>
                            <p class="text-muted small">Feedback from your mentor will appear here.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card shadow">
                <div class="card-header">
                    <h6 class="m-0 font-weight-bold text-primary">Quick Actions</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3 col-sm-6 mb-3">
                            <a href="profile.php" class="btn btn-outline-primary w-100">
                                <i class="fas fa-user-edit d-block mb-2" style="font-size: 24px;"></i>
                                Update Profile
                            </a>
                        </div>
                        <div class="col-md-3 col-sm-6 mb-3">
                            <a href="kpi.php" class="btn btn-outline-success w-100">
                                <i class="fas fa-chart-line d-block mb-2" style="font-size: 24px;"></i>
                                View Progress
                            </a>
                        </div>
                        <div class="col-md-3 col-sm-6 mb-3">
                            <a href="meetings.php" class="btn btn-outline-info w-100">
                                <i class="fas fa-calendar-alt d-block mb-2" style="font-size: 24px;"></i>
                                View Meetings
                            </a>
                        </div>
                        <div class="col-md-3 col-sm-6 mb-3">
                            <a href="feedback.php" class="btn btn-outline-warning w-100">
                                <i class="fas fa-comments d-block mb-2" style="font-size: 24px;"></i>
                                View Feedback
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include '../includes/footer.php'; ?>

<script>
// KPI Chart
const ctx = document.getElementById('kpiChart').getContext('2d');
const kpiChart = new Chart(ctx, {
    type: 'radar',
    data: {
        labels: ['Course Completion', 'Meeting Attendance', 'Academic Performance', 'Project Progress', 'Feedback Frequency'],
        datasets: [{
            label: 'My Performance',
            data: [
                <?php echo $kpis['course_completion']; ?>,
                <?php echo round($attendance_rate, 1); ?>,
                <?php echo $kpis['academic_performance']; ?>,
                <?php echo $kpis['project_milestone']; ?>,
                <?php echo $kpis['feedback_frequency']; ?>
            ],
            backgroundColor: 'rgba(54, 162, 235, 0.2)',
            borderColor: 'rgba(54, 162, 235, 1)',
            pointBackgroundColor: 'rgba(54, 162, 235, 1)',
            pointBorderColor: '#fff',
            pointHoverBackgroundColor: '#fff',
            pointHoverBorderColor: 'rgba(54, 162, 235, 1)'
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
        },
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});

function refreshDashboard() {
    location.reload();
}
</script>