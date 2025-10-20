<?php
/**
 * Mentor Dashboard
 * SMAPTS - Smart Mentorship and Academic Performance Tracking System
 */

require_once '../config/config.php';
require_once '../includes/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

$auth->checkRole(['mentor']);
$page_title = 'Mentor Dashboard';

$mentor_id = $_SESSION['role_id'];

// Get mentor details
$query = "SELECT * FROM mentors WHERE mentor_id = :mentor_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':mentor_id', $mentor_id);
$stmt->execute();
$mentor = $stmt->fetch();

// Get statistics
$query = "SELECT COUNT(*) as total FROM students WHERE mentor_id = :mentor_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':mentor_id', $mentor_id);
$stmt->execute();
$total_mentees = $stmt->fetch()['total'];

// Get upcoming meetings
$query = "SELECT m.*, s.name as student_name, s.roll_no
          FROM meetings m
          JOIN students s ON m.student_id = s.student_id
          WHERE m.mentor_id = :mentor_id 
          AND m.meeting_date >= CURDATE()
          AND m.status = 'Scheduled'
          ORDER BY m.meeting_date, m.meeting_time
          LIMIT 5";
$stmt = $db->prepare($query);
$stmt->bindParam(':mentor_id', $mentor_id);
$stmt->execute();
$upcoming_meetings = $stmt->fetchAll();

// Get mentee KPI summary
$query = "SELECT 
          s.student_id, s.name, s.roll_no,
          k.overall_kpi
          FROM students s
          LEFT JOIN (
              SELECT student_id, overall_kpi
              FROM kpi_metrics
              WHERE (student_id, metric_date) IN (
                  SELECT student_id, MAX(metric_date)
                  FROM kpi_metrics
                  GROUP BY student_id
              )
          ) k ON s.student_id = k.student_id
          WHERE s.mentor_id = :mentor_id
          ORDER BY k.overall_kpi ASC";
$stmt = $db->prepare($query);
$stmt->bindParam(':mentor_id', $mentor_id);
$stmt->execute();
$mentees = $stmt->fetchAll();

// Get unread notifications
$query = "SELECT COUNT(*) as total FROM notifications WHERE user_id = :user_id AND is_read = 0";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $_SESSION['user_id']);
$stmt->execute();
$unread_notifications = $stmt->fetch()['total'];

include '../includes/header.php';
?>

<div class="main-content">
    <div class="container">
        <div class="row mb-4">
            <div class="col-12">
                <h2><i class="bi bi-speedometer2"></i> Welcome, <?php echo htmlspecialchars($mentor['name']); ?>!</h2>
                <p class="text-muted">Mentor Dashboard</p>
            </div>
        </div>
        
        <!-- Statistics Cards -->
        <div class="row">
            <div class="col-md-4 mb-3">
                <div class="stat-card">
                    <h3><?php echo $total_mentees; ?></h3>
                    <p><i class="bi bi-people"></i> Total Mentees</p>
                </div>
            </div>
            
            <div class="col-md-4 mb-3">
                <div class="stat-card success">
                    <h3><?php echo count($upcoming_meetings); ?></h3>
                    <p><i class="bi bi-calendar-event"></i> Upcoming Meetings</p>
                </div>
            </div>
            
            <div class="col-md-4 mb-3">
                <div class="stat-card warning">
                    <h3><?php echo $unread_notifications; ?></h3>
                    <p><i class="bi bi-bell"></i> Notifications</p>
                </div>
            </div>
        </div>
        
        <!-- My Mentees -->
        <div class="row mt-4">
            <div class="col-md-12">
                <div class="dashboard-card">
                    <h4><i class="bi bi-people"></i> My Mentees - KPI Overview</h4>
                    <?php if (count($mentees) > 0): ?>
                        <div class="table-responsive mt-3">
                            <table class="table table-hover">
                                <thead class="table-primary">
                                    <tr>
                                        <th>Roll No</th>
                                        <th>Student Name</th>
                                        <th>Overall KPI</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($mentees as $mentee): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($mentee['roll_no']); ?></td>
                                            <td><?php echo htmlspecialchars($mentee['name']); ?></td>
                                            <td>
                                                <div class="progress" style="height: 25px;">
                                                    <?php 
                                                    $kpi = $mentee['overall_kpi'] ?? 0;
                                                    $status = getKPIStatus($kpi);
                                                    ?>
                                                    <div class="progress-bar bg-<?php echo $status; ?>" role="progressbar" 
                                                         style="width: <?php echo $kpi; ?>%" 
                                                         aria-valuenow="<?php echo $kpi; ?>" aria-valuemin="0" aria-valuemax="100">
                                                        <?php echo number_format($kpi, 1); ?>%
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="kpi-badge <?php echo $status; ?>">
                                                    <?php echo $kpi >= 75 ? 'Excellent' : ($kpi >= 50 ? 'Average' : 'Needs Attention'); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <a href="view_mentee.php?id=<?php echo $mentee['student_id']; ?>" class="btn btn-sm btn-info">
                                                    <i class="bi bi-eye"></i> View Details
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-muted mt-3">No mentees assigned yet.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Upcoming Meetings -->
        <div class="row mt-4">
            <div class="col-md-12">
                <div class="dashboard-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <h4><i class="bi bi-calendar-event"></i> Upcoming Meetings</h4>
                        <a href="meetings.php" class="btn btn-sm btn-primary">
                            <i class="bi bi-plus-circle"></i> Schedule Meeting
                        </a>
                    </div>
                    <?php if (count($upcoming_meetings) > 0): ?>
                        <div class="table-responsive mt-3">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Time</th>
                                        <th>Student</th>
                                        <th>Purpose</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($upcoming_meetings as $meeting): ?>
                                        <tr>
                                            <td><?php echo formatDate($meeting['meeting_date']); ?></td>
                                            <td><?php echo date('h:i A', strtotime($meeting['meeting_time'])); ?></td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($meeting['student_name']); ?></strong><br>
                                                <small class="text-muted"><?php echo htmlspecialchars($meeting['roll_no']); ?></small>
                                            </td>
                                            <td><?php echo htmlspecialchars($meeting['purpose']); ?></td>
                                            <td><span class="meeting-status scheduled">Scheduled</span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-muted mt-3">No upcoming meetings scheduled.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
