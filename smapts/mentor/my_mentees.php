<?php
/**
 * My Mentees - View All Assigned Students
 * SMAPTS - Smart Mentorship and Academic Performance Tracking System
 */

require_once '../config/config.php';
require_once '../includes/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

$auth->checkRole(['mentor']);
$page_title = 'My Mentees';

$mentor_id = $_SESSION['role_id'];

// Get all mentees with their latest KPI
$query = "SELECT 
          s.*,
          k.overall_kpi, k.course_completion_percentage, k.meeting_attendance_percentage,
          k.project_milestone_completion, k.average_academic_performance
          FROM students s
          LEFT JOIN (
              SELECT student_id, overall_kpi, course_completion_percentage, meeting_attendance_percentage,
                     project_milestone_completion, average_academic_performance
              FROM kpi_metrics
              WHERE (student_id, metric_date) IN (
                  SELECT student_id, MAX(metric_date)
                  FROM kpi_metrics
                  GROUP BY student_id
              )
          ) k ON s.student_id = k.student_id
          WHERE s.mentor_id = :mentor_id
          ORDER BY s.roll_no";
$stmt = $db->prepare($query);
$stmt->bindParam(':mentor_id', $mentor_id);
$stmt->execute();
$mentees = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="main-content">
    <div class="container">
        <div class="row mb-4">
            <div class="col-12">
                <h2><i class="bi bi-people"></i> My Mentees</h2>
                <p class="text-muted">View and manage all assigned students</p>
            </div>
        </div>
        
        <?php if (count($mentees) > 0): ?>
            <div class="row">
                <?php foreach ($mentees as $mentee): ?>
                    <div class="col-md-6 mb-4">
                        <div class="dashboard-card">
                            <div class="row">
                                <div class="col-md-3 text-center">
                                    <?php if ($mentee['profile_photo'] && file_exists('../assets/uploads/photos/' . $mentee['profile_photo'])): ?>
                                        <img src="../assets/uploads/photos/<?php echo htmlspecialchars($mentee['profile_photo']); ?>" 
                                             class="profile-photo" alt="Profile Photo">
                                    <?php else: ?>
                                        <div class="profile-photo d-flex align-items-center justify-content-center bg-primary text-white">
                                            <span style="font-size: 2rem;">
                                                <?php echo strtoupper(substr($mentee['name'], 0, 1)); ?>
                                            </span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="col-md-9">
                                    <h5><?php echo htmlspecialchars($mentee['name']); ?></h5>
                                    <p class="mb-1"><strong>Roll No:</strong> <?php echo htmlspecialchars($mentee['roll_no']); ?></p>
                                    <p class="mb-1"><strong>Email:</strong> <?php echo htmlspecialchars($mentee['email']); ?></p>
                                    <p class="mb-1"><strong>Phone:</strong> <?php echo htmlspecialchars($mentee['phone']); ?></p>
                                    <p class="mb-2"><strong>Domain:</strong> <?php echo htmlspecialchars($mentee['preferred_domain']); ?></p>
                                    
                                    <div class="mb-2">
                                        <strong>Overall KPI:</strong>
                                        <?php 
                                        $kpi = $mentee['overall_kpi'] ?? 0;
                                        $status = getKPIStatus($kpi);
                                        ?>
                                        <div class="progress mt-1" style="height: 20px;">
                                            <div class="progress-bar bg-<?php echo $status; ?>" role="progressbar" 
                                                 style="width: <?php echo $kpi; ?>%">
                                                <?php echo number_format($kpi, 1); ?>%
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="mt-3">
                                        <a href="view_mentee.php?id=<?php echo $mentee['student_id']; ?>" class="btn btn-sm btn-primary">
                                            <i class="bi bi-eye"></i> View Full Profile
                                        </a>
                                        <a href="meetings.php?student_id=<?php echo $mentee['student_id']; ?>" class="btn btn-sm btn-success">
                                            <i class="bi bi-calendar-plus"></i> Schedule Meeting
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="alert alert-info">
                <i class="bi bi-info-circle"></i> No mentees assigned yet. Please contact the administrator.
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
