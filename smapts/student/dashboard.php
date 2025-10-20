<?php
/**
 * Student Dashboard
 * SMAPTS - Smart Mentorship and Academic Performance Tracking System
 */

require_once '../config/config.php';
require_once '../includes/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

$auth->checkRole(['student']);
$page_title = 'Student Dashboard';

$student_id = $_SESSION['role_id'];

// Get student details with mentor
$query = "SELECT s.*, m.name as mentor_name, m.email as mentor_email, m.phone as mentor_phone, m.specialization
          FROM students s
          LEFT JOIN mentors m ON s.mentor_id = m.mentor_id
          WHERE s.student_id = :student_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':student_id', $student_id);
$stmt->execute();
$student = $stmt->fetch();

// Get latest KPI
$query = "SELECT * FROM kpi_metrics WHERE student_id = :student_id ORDER BY metric_date DESC LIMIT 1";
$stmt = $db->prepare($query);
$stmt->bindParam(':student_id', $student_id);
$stmt->execute();
$latest_kpi = $stmt->fetch();

// Get upcoming meetings
$query = "SELECT m.*, mt.name as mentor_name
          FROM meetings m
          JOIN mentors mt ON m.mentor_id = mt.mentor_id
          WHERE m.student_id = :student_id 
          AND m.meeting_date >= CURDATE()
          AND m.status = 'Scheduled'
          ORDER BY m.meeting_date, m.meeting_time
          LIMIT 5";
$stmt = $db->prepare($query);
$stmt->bindParam(':student_id', $student_id);
$stmt->execute();
$upcoming_meetings = $stmt->fetchAll();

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
                <h2><i class="bi bi-speedometer2"></i> Welcome, <?php echo htmlspecialchars($student['name']); ?>!</h2>
                <p class="text-muted">Student Dashboard</p>
            </div>
        </div>
        
        <div class="row">
            <!-- Student Info Card -->
            <div class="col-md-4 mb-4">
                <div class="dashboard-card">
                    <h5><i class="bi bi-person-circle"></i> My Profile</h5>
                    <div class="text-center mb-3">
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
                    </div>
                    <p class="mb-2"><strong>Roll No:</strong> <?php echo htmlspecialchars($student['roll_no']); ?></p>
                    <p class="mb-2"><strong>Email:</strong> <?php echo htmlspecialchars($student['email']); ?></p>
                    <p class="mb-2"><strong>Year:</strong> <?php echo $student['year']; ?></p>
                    <p class="mb-3"><strong>Section:</strong> <?php echo htmlspecialchars($student['section']); ?></p>
                    <a href="profile.php" class="btn btn-primary w-100">
                        <i class="bi bi-pencil"></i> Edit Profile
                    </a>
                </div>
            </div>
            
            <!-- Mentor Info Card -->
            <div class="col-md-4 mb-4">
                <div class="dashboard-card">
                    <h5><i class="bi bi-person-badge"></i> My Mentor</h5>
                    <?php if ($student['mentor_name']): ?>
                        <div class="mt-3">
                            <div class="text-center mb-3">
                                <div class="profile-photo mx-auto d-flex align-items-center justify-content-center bg-success text-white">
                                    <span style="font-size: 3rem;">
                                        <?php echo strtoupper(substr($student['mentor_name'], 0, 1)); ?>
                                    </span>
                                </div>
                            </div>
                            <p class="mb-2"><strong>Name:</strong> <?php echo htmlspecialchars($student['mentor_name']); ?></p>
                            <p class="mb-2"><strong>Email:</strong> <?php echo htmlspecialchars($student['mentor_email']); ?></p>
                            <p class="mb-2"><strong>Phone:</strong> <?php echo htmlspecialchars($student['mentor_phone']); ?></p>
                            <p class="mb-2"><strong>Specialization:</strong> <?php echo htmlspecialchars($student['specialization']); ?></p>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-warning mt-3">
                            <i class="bi bi-exclamation-triangle"></i> No mentor assigned yet
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Quick Stats -->
            <div class="col-md-4 mb-4">
                <div class="stat-card mb-3">
                    <h3><?php echo number_format($latest_kpi['overall_kpi'] ?? 0, 1); ?>%</h3>
                    <p><i class="bi bi-graph-up"></i> Overall KPI</p>
                </div>
                <div class="stat-card success mb-3" style="padding: 15px;">
                    <h4><?php echo count($upcoming_meetings); ?></h4>
                    <p class="mb-0"><i class="bi bi-calendar-event"></i> Upcoming Meetings</p>
                </div>
                <div class="stat-card warning" style="padding: 15px;">
                    <h4><?php echo $unread_notifications; ?></h4>
                    <p class="mb-0"><i class="bi bi-bell"></i> Unread Notifications</p>
                </div>
            </div>
        </div>
        
        <!-- KPI Overview -->
        <?php if ($latest_kpi): ?>
            <div class="row mt-4">
                <div class="col-md-12">
                    <div class="dashboard-card">
                        <h4><i class="bi bi-graph-up"></i> My KPI Overview</h4>
                        <div class="row mt-3">
                            <div class="col-md-3">
                                <div class="text-center p-3 border rounded">
                                    <h5><?php echo number_format($latest_kpi['course_completion_percentage'], 1); ?>%</h5>
                                    <p class="mb-0">Course Completion</p>
                                    <div class="progress mt-2">
                                        <div class="progress-bar bg-<?php echo getKPIStatus($latest_kpi['course_completion_percentage']); ?>" 
                                             style="width: <?php echo $latest_kpi['course_completion_percentage']; ?>%"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="text-center p-3 border rounded">
                                    <h5><?php echo number_format($latest_kpi['meeting_attendance_percentage'], 1); ?>%</h5>
                                    <p class="mb-0">Meeting Attendance</p>
                                    <div class="progress mt-2">
                                        <div class="progress-bar bg-<?php echo getKPIStatus($latest_kpi['meeting_attendance_percentage']); ?>" 
                                             style="width: <?php echo $latest_kpi['meeting_attendance_percentage']; ?>%"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="text-center p-3 border rounded">
                                    <h5><?php echo number_format($latest_kpi['project_milestone_completion'], 1); ?>%</h5>
                                    <p class="mb-0">Project Completion</p>
                                    <div class="progress mt-2">
                                        <div class="progress-bar bg-<?php echo getKPIStatus($latest_kpi['project_milestone_completion']); ?>" 
                                             style="width: <?php echo $latest_kpi['project_milestone_completion']; ?>%"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="text-center p-3 border rounded">
                                    <h5><?php echo number_format($latest_kpi['average_academic_performance'], 1); ?>%</h5>
                                    <p class="mb-0">Academic Performance</p>
                                    <div class="progress mt-2">
                                        <div class="progress-bar bg-<?php echo getKPIStatus($latest_kpi['average_academic_performance']); ?>" 
                                             style="width: <?php echo $latest_kpi['average_academic_performance']; ?>%"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="mt-3 text-center">
                            <a href="kpi.php" class="btn btn-primary">
                                <i class="bi bi-bar-chart"></i> View Detailed KPI Analytics
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Upcoming Meetings -->
        <div class="row mt-4">
            <div class="col-md-12">
                <div class="dashboard-card">
                    <h4><i class="bi bi-calendar-event"></i> Upcoming Meetings</h4>
                    <?php if (count($upcoming_meetings) > 0): ?>
                        <div class="table-responsive mt-3">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Time</th>
                                        <th>Mentor</th>
                                        <th>Purpose</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($upcoming_meetings as $meeting): ?>
                                        <tr>
                                            <td><?php echo formatDate($meeting['meeting_date']); ?></td>
                                            <td><?php echo date('h:i A', strtotime($meeting['meeting_time'])); ?></td>
                                            <td><?php echo htmlspecialchars($meeting['mentor_name']); ?></td>
                                            <td><?php echo htmlspecialchars($meeting['purpose']); ?></td>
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
