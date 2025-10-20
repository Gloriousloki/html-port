<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and is mentor
require_role('mentor');

$page_title = 'Mentor Dashboard';
$mentor_id = $_SESSION['profile_id'];

// Get mentor statistics and data
try {
    // Get mentor info
    $mentor_query = "SELECT * FROM mentors WHERE mentor_id = :mentor_id";
    $mentor_stmt = $db->prepare($mentor_query);
    $mentor_stmt->bindParam(':mentor_id', $mentor_id);
    $mentor_stmt->execute();
    $mentor_info = $mentor_stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get mentee statistics
    $stats_query = "
        SELECT 
            COUNT(*) as total_mentees,
            COUNT(CASE WHEN s.year_of_study = 4 THEN 1 END) as final_year_mentees,
            COUNT(CASE WHEN s.final_year_project = 1 THEN 1 END) as project_mentees
        FROM students s 
        WHERE s.mentor_id = :mentor_id AND s.status = 'active'
    ";
    $stats_stmt = $db->prepare($stats_query);
    $stats_stmt->bindParam(':mentor_id', $mentor_id);
    $stats_stmt->execute();
    $stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get upcoming meetings
    $meetings_query = "
        SELECT m.*, s.name as student_name, s.roll_no
        FROM meetings m
        JOIN students s ON m.student_id = s.student_id
        WHERE m.mentor_id = :mentor_id 
        AND m.meeting_date >= CURDATE()
        AND m.attendance = 'scheduled'
        ORDER BY m.meeting_date, m.meeting_time
        LIMIT 5
    ";
    $meetings_stmt = $db->prepare($meetings_query);
    $meetings_stmt->bindParam(':mentor_id', $mentor_id);
    $meetings_stmt->execute();
    $upcoming_meetings = $meetings_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get recent activities
    $activities_query = "
        SELECT 'meeting' as type, m.meeting_date as date, s.name as student_name, 
               CONCAT('Meeting with ', s.name) as activity
        FROM meetings m
        JOIN students s ON m.student_id = s.student_id
        WHERE m.mentor_id = :mentor_id 
        AND m.meeting_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
        AND m.attendance = 'present'
        ORDER BY m.meeting_date DESC
        LIMIT 10
    ";
    $activities_stmt = $db->prepare($activities_query);
    $activities_stmt->bindParam(':mentor_id', $mentor_id);
    $activities_stmt->execute();
    $recent_activities = $activities_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get mentees with KPI summary
    $mentees_query = "
        SELECT s.*, 
               AVG(CASE WHEN k.metric_type = 'course_completion' THEN k.metric_value END) as course_completion_avg,
               AVG(CASE WHEN k.metric_type = 'meeting_attendance' THEN k.metric_value END) as meeting_attendance_avg,
               AVG(CASE WHEN k.metric_type = 'academic_performance' THEN k.metric_value END) as academic_performance_avg
        FROM students s
        LEFT JOIN kpi_metrics k ON s.student_id = k.student_id 
            AND k.measurement_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        WHERE s.mentor_id = :mentor_id AND s.status = 'active'
        GROUP BY s.student_id
        ORDER BY s.year_of_study DESC, s.name
    ";
    $mentees_stmt = $db->prepare($mentees_query);
    $mentees_stmt->bindParam(':mentor_id', $mentor_id);
    $mentees_stmt->execute();
    $mentees = $mentees_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get notification count for this mentor
    $notification_count = get_unread_notifications_count($db, get_user_id());
    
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
            <i class="fas fa-tachometer-alt me-2"></i>Mentor Dashboard
        </h1>
        <div class="btn-toolbar mb-2 mb-md-0">
            <div class="btn-group me-2">
                <a href="add_meeting.php" class="btn btn-sm btn-primary">
                    <i class="fas fa-plus"></i> Schedule Meeting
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
                            <h4>Welcome back, <?php echo htmlspecialchars($mentor_info['name']); ?>!</h4>
                            <p class="mb-0">
                                <i class="fas fa-id-badge me-2"></i>Employee ID: <?php echo htmlspecialchars($mentor_info['employee_id']); ?>
                                <?php if ($mentor_info['specialization']): ?>
                                    <span class="ms-3"><i class="fas fa-graduation-cap me-2"></i><?php echo htmlspecialchars($mentor_info['specialization']); ?></span>
                                <?php endif; ?>
                            </p>
                        </div>
                        <div class="col-md-4 text-end">
                            <?php if ($mentor_info['profile_photo'] && file_exists("../assets/uploads/photos/" . $mentor_info['profile_photo'])): ?>
                                <img src="../assets/uploads/photos/<?php echo htmlspecialchars($mentor_info['profile_photo']); ?>" 
                                     class="profile-photo" alt="Profile">
                            <?php else: ?>
                                <div class="bg-white text-primary rounded-circle d-inline-flex align-items-center justify-content-center" 
                                     style="width: 80px; height: 80px; font-size: 32px;">
                                    <?php echo strtoupper(substr($mentor_info['name'], 0, 1)); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Mentees
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo $stats['total_mentees']; ?> / <?php echo $mentor_info['max_mentees']; ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-user-graduate fa-2x text-gray-300"></i>
                        </div>
                    </div>
                    <div class="progress mt-2">
                        <?php $percentage = ($stats['total_mentees'] / $mentor_info['max_mentees']) * 100; ?>
                        <div class="progress-bar bg-primary" style="width: <?php echo $percentage; ?>%"></div>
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
                                Final Year Students
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo $stats['final_year_mentees']; ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-graduation-cap fa-2x text-gray-300"></i>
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
                                Project Students
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo $stats['project_mentees']; ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-project-diagram fa-2x text-gray-300"></i>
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
                                <?php echo count($upcoming_meetings); ?>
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

    <div class="row">
        <!-- Mentees Overview -->
        <div class="col-lg-8 mb-4">
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                    <h6 class="m-0 font-weight-bold text-primary">My Mentees</h6>
                    <a href="mentees.php" class="btn btn-sm btn-primary">View All</a>
                </div>
                <div class="card-body">
                    <?php if (!empty($mentees)): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Student</th>
                                        <th>Year</th>
                                        <th>KPI Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($mentees as $mentee): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <?php if ($mentee['profile_photo'] && file_exists("../assets/uploads/photos/" . $mentee['profile_photo'])): ?>
                                                        <img src="../assets/uploads/photos/<?php echo htmlspecialchars($mentee['profile_photo']); ?>" 
                                                             class="profile-photo-sm me-2" alt="Profile">
                                                    <?php else: ?>
                                                        <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2" 
                                                             style="width: 32px; height: 32px; font-size: 14px;">
                                                            <?php echo strtoupper(substr($mentee['name'], 0, 1)); ?>
                                                        </div>
                                                    <?php endif; ?>
                                                    <div>
                                                        <strong><?php echo htmlspecialchars($mentee['name']); ?></strong>
                                                        <br><small class="text-muted"><?php echo htmlspecialchars($mentee['roll_no']); ?></small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-info">Year <?php echo $mentee['year_of_study']; ?></span>
                                                <?php if ($mentee['final_year_project']): ?>
                                                    <br><span class="badge bg-warning mt-1">Final Project</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php 
                                                $avg_kpi = ($mentee['course_completion_avg'] + $mentee['meeting_attendance_avg'] + $mentee['academic_performance_avg']) / 3;
                                                $kpi_status = calculate_kpi_status($avg_kpi);
                                                ?>
                                                <div class="d-flex align-items-center">
                                                    <span class="badge bg-<?php echo $kpi_status['status']; ?> me-2">
                                                        <?php echo round($avg_kpi, 1); ?>%
                                                    </span>
                                                    <small class="text-muted"><?php echo $kpi_status['text']; ?></small>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="view_mentee.php?id=<?php echo $mentee['student_id']; ?>" 
                                                       class="btn btn-outline-info" title="View Profile">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <a href="add_meeting.php?student_id=<?php echo $mentee['student_id']; ?>" 
                                                       class="btn btn-outline-primary" title="Schedule Meeting">
                                                        <i class="fas fa-calendar-plus"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-user-graduate fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No mentees assigned yet</h5>
                            <p class="text-muted">Students will be assigned to you by the admin.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Upcoming Meetings & Activities -->
        <div class="col-lg-4 mb-4">
            <!-- Upcoming Meetings -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Upcoming Meetings</h6>
                </div>
                <div class="card-body">
                    <?php if (!empty($upcoming_meetings)): ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($upcoming_meetings as $meeting): ?>
                                <div class="list-group-item d-flex justify-content-between align-items-start">
                                    <div class="ms-2 me-auto">
                                        <div class="fw-bold"><?php echo htmlspecialchars($meeting['student_name']); ?></div>
                                        <small class="text-muted">
                                            <i class="fas fa-calendar me-1"></i><?php echo format_date($meeting['meeting_date']); ?>
                                            <i class="fas fa-clock ms-2 me-1"></i><?php echo date('H:i', strtotime($meeting['meeting_time'])); ?>
                                        </small>
                                        <?php if ($meeting['purpose']): ?>
                                            <br><small class="text-muted"><?php echo htmlspecialchars($meeting['purpose']); ?></small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="text-center mt-3">
                            <a href="meetings.php" class="btn btn-sm btn-outline-primary">View All Meetings</a>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-3">
                            <i class="fas fa-calendar-alt fa-2x text-muted mb-2"></i>
                            <p class="text-muted">No upcoming meetings</p>
                            <a href="add_meeting.php" class="btn btn-sm btn-primary">Schedule Meeting</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Recent Activities -->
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
                                        <i class="fas fa-calendar-check me-2 text-success"></i>
                                        <?php echo htmlspecialchars($activity['activity']); ?>
                                        <small class="text-muted d-block"><?php echo get_time_ago($activity['date']); ?></small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-3">
                            <i class="fas fa-history fa-2x text-muted mb-2"></i>
                            <p class="text-muted">No recent activities</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include '../includes/footer.php'; ?>

<script>
function refreshDashboard() {
    location.reload();
}
</script>