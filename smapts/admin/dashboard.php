<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and is admin
require_role('admin');

$page_title = 'Admin Dashboard';

// Get dashboard statistics
try {
    // Total counts
    $stats_query = "
        SELECT 
            (SELECT COUNT(*) FROM mentors WHERE status = 'active') as total_mentors,
            (SELECT COUNT(*) FROM students WHERE status = 'active') as total_students,
            (SELECT COUNT(*) FROM allocations WHERE status = 'active') as active_allocations,
            (SELECT COUNT(*) FROM meetings WHERE meeting_date >= CURDATE()) as upcoming_meetings,
            (SELECT COUNT(*) FROM notifications WHERE is_read = 0) as unread_notifications
    ";
    $stats_stmt = $db->prepare($stats_query);
    $stats_stmt->execute();
    $stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
    
    // Recent activities
    $recent_query = "
        SELECT 'student' as type, name, created_at, 'registered' as action FROM students 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        UNION ALL
        SELECT 'mentor' as type, name, created_at, 'registered' as action FROM mentors 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        UNION ALL
        SELECT 'allocation' as type, CONCAT(m.name, ' -> ', s.name) as name, a.created_at, 'allocated' as action 
        FROM allocations a 
        JOIN mentors m ON a.mentor_id = m.mentor_id 
        JOIN students s ON a.student_id = s.student_id
        WHERE a.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        ORDER BY created_at DESC LIMIT 10
    ";
    $recent_stmt = $db->prepare($recent_query);
    $recent_stmt->execute();
    $recent_activities = $recent_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // KPI summary
    $kpi_query = "
        SELECT 
            AVG(CASE WHEN metric_type = 'course_completion' THEN metric_value END) as avg_course_completion,
            AVG(CASE WHEN metric_type = 'meeting_attendance' THEN metric_value END) as avg_meeting_attendance,
            AVG(CASE WHEN metric_type = 'academic_performance' THEN metric_value END) as avg_academic_performance,
            COUNT(DISTINCT student_id) as students_with_kpi
        FROM kpi_metrics 
        WHERE measurement_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
    ";
    $kpi_stmt = $db->prepare($kpi_query);
    $kpi_stmt->execute();
    $kpi_summary = $kpi_stmt->fetch(PDO::FETCH_ASSOC);
    
    // Mentor workload
    $workload_query = "
        SELECT m.name, m.max_mentees, COUNT(s.student_id) as current_mentees,
               (m.max_mentees - COUNT(s.student_id)) as available_slots
        FROM mentors m
        LEFT JOIN students s ON m.mentor_id = s.mentor_id AND s.status = 'active'
        WHERE m.status = 'active'
        GROUP BY m.mentor_id, m.name, m.max_mentees
        ORDER BY available_slots ASC
        LIMIT 5
    ";
    $workload_stmt = $db->prepare($workload_query);
    $workload_stmt->execute();
    $mentor_workload = $workload_stmt->fetchAll(PDO::FETCH_ASSOC);
    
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
            <i class="fas fa-tachometer-alt me-2"></i>Admin Dashboard
        </h1>
        <div class="btn-toolbar mb-2 mb-md-0">
            <div class="btn-group me-2">
                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="refreshDashboard()">
                    <i class="fas fa-sync-alt"></i> Refresh
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="exportDashboard()">
                    <i class="fas fa-download"></i> Export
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

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Mentors
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo $stats['total_mentors'] ?? 0; ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-chalkboard-teacher fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Total Students
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo $stats['total_students'] ?? 0; ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-user-graduate fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Active Allocations
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo $stats['active_allocations'] ?? 0; ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-users-cog fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Upcoming Meetings
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo $stats['upcoming_meetings'] ?? 0; ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-calendar-alt fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="row mb-4">
        <!-- KPI Overview Chart -->
        <div class="col-xl-8 col-lg-7">
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                    <h6 class="m-0 font-weight-bold text-primary">KPI Overview</h6>
                </div>
                <div class="card-body">
                    <div class="chart-area">
                        <canvas id="kpiChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Mentor Workload -->
        <div class="col-xl-4 col-lg-5">
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                    <h6 class="m-0 font-weight-bold text-primary">Mentor Workload</h6>
                </div>
                <div class="card-body">
                    <?php if (!empty($mentor_workload)): ?>
                        <?php foreach ($mentor_workload as $mentor): ?>
                            <div class="mb-3">
                                <div class="small mb-1">
                                    <?php echo htmlspecialchars($mentor['name']); ?>
                                    <span class="float-end"><?php echo $mentor['current_mentees']; ?>/<?php echo $mentor['max_mentees']; ?></span>
                                </div>
                                <div class="progress">
                                    <?php 
                                    $percentage = ($mentor['current_mentees'] / $mentor['max_mentees']) * 100;
                                    $color = $percentage >= 90 ? 'danger' : ($percentage >= 70 ? 'warning' : 'success');
                                    ?>
                                    <div class="progress-bar bg-<?php echo $color; ?>" role="progressbar" 
                                         style="width: <?php echo $percentage; ?>%"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-muted text-center">No mentor data available</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activities -->
    <div class="row">
        <div class="col-lg-6 mb-4">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Recent Activities</h6>
                </div>
                <div class="card-body">
                    <?php if (!empty($recent_activities)): ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($recent_activities as $activity): ?>
                                <div class="list-group-item d-flex justify-content-between align-items-center">
                                    <div>
                                        <i class="fas fa-<?php echo $activity['type'] == 'student' ? 'user-graduate' : ($activity['type'] == 'mentor' ? 'chalkboard-teacher' : 'users-cog'); ?> me-2"></i>
                                        <?php echo htmlspecialchars($activity['name']); ?>
                                        <small class="text-muted d-block"><?php echo ucfirst($activity['action']); ?></small>
                                    </div>
                                    <small class="text-muted"><?php echo get_time_ago($activity['created_at']); ?></small>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-muted text-center">No recent activities</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="col-lg-6 mb-4">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Quick Actions</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <a href="add_student.php" class="btn btn-primary btn-block w-100">
                                <i class="fas fa-user-plus me-2"></i>Add Student
                            </a>
                        </div>
                        <div class="col-md-6 mb-3">
                            <a href="add_mentor.php" class="btn btn-success btn-block w-100">
                                <i class="fas fa-chalkboard-teacher me-2"></i>Add Mentor
                            </a>
                        </div>
                        <div class="col-md-6 mb-3">
                            <a href="allocations.php" class="btn btn-info btn-block w-100">
                                <i class="fas fa-users-cog me-2"></i>Allocate Mentors
                            </a>
                        </div>
                        <div class="col-md-6 mb-3">
                            <a href="reports.php" class="btn btn-warning btn-block w-100">
                                <i class="fas fa-file-alt me-2"></i>Generate Reports
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php
$extra_js = ['../assets/js/dashboard.js'];
include '../includes/footer.php';
?>

<script>
// KPI Chart
const ctx = document.getElementById('kpiChart').getContext('2d');
const kpiChart = new Chart(ctx, {
    type: 'bar',
    data: {
        labels: ['Course Completion', 'Meeting Attendance', 'Academic Performance'],
        datasets: [{
            label: 'Average KPI (%)',
            data: [
                <?php echo round($kpi_summary['avg_course_completion'] ?? 0, 2); ?>,
                <?php echo round($kpi_summary['avg_meeting_attendance'] ?? 0, 2); ?>,
                <?php echo round($kpi_summary['avg_academic_performance'] ?? 0, 2); ?>
            ],
            backgroundColor: [
                'rgba(54, 162, 235, 0.8)',
                'rgba(75, 192, 192, 0.8)',
                'rgba(255, 206, 86, 0.8)'
            ],
            borderColor: [
                'rgba(54, 162, 235, 1)',
                'rgba(75, 192, 192, 1)',
                'rgba(255, 206, 86, 1)'
            ],
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true,
                max: 100
            }
        },
        plugins: {
            legend: {
                display: false
            }
        }
    }
});

function refreshDashboard() {
    location.reload();
}

function exportDashboard() {
    window.open('reports.php?export=dashboard', '_blank');
}
</script>