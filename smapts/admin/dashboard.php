<?php
/**
 * Admin Dashboard
 * SMAPTS - Smart Mentorship and Academic Performance Tracking System
 */

require_once '../config/config.php';
require_once '../includes/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Check authentication and role
$auth->checkRole(['admin']);

$page_title = 'Admin Dashboard';

// Get statistics
$stats = [];

// Total mentors
$query = "SELECT COUNT(*) as total FROM mentors";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['total_mentors'] = $stmt->fetch()['total'];

// Total students
$query = "SELECT COUNT(*) as total FROM students";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['total_students'] = $stmt->fetch()['total'];

// Active allocations
$query = "SELECT COUNT(*) as total FROM allocations WHERE is_active = 1";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['active_allocations'] = $stmt->fetch()['total'];

// Unallocated students
$query = "SELECT COUNT(*) as total FROM students WHERE mentor_id IS NULL";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['unallocated_students'] = $stmt->fetch()['total'];

// Get recent allocations
$query = "SELECT a.*, s.name as student_name, s.roll_no, m.name as mentor_name
          FROM allocations a
          JOIN students s ON a.student_id = s.student_id
          JOIN mentors m ON a.mentor_id = m.mentor_id
          WHERE a.is_active = 1
          ORDER BY a.allocated_at DESC
          LIMIT 5";
$stmt = $db->prepare($query);
$stmt->execute();
$recent_allocations = $stmt->fetchAll();

// Get KPI summary
$query = "SELECT 
          COUNT(*) as total,
          SUM(CASE WHEN overall_kpi >= 75 THEN 1 ELSE 0 END) as high_performers,
          SUM(CASE WHEN overall_kpi >= 50 AND overall_kpi < 75 THEN 1 ELSE 0 END) as medium_performers,
          SUM(CASE WHEN overall_kpi < 50 THEN 1 ELSE 0 END) as low_performers
          FROM (
              SELECT student_id, overall_kpi
              FROM kpi_metrics
              WHERE (student_id, metric_date) IN (
                  SELECT student_id, MAX(metric_date)
                  FROM kpi_metrics
                  GROUP BY student_id
              )
          ) as latest_kpi";
$stmt = $db->prepare($query);
$stmt->execute();
$kpi_summary = $stmt->fetch();

include '../includes/header.php';
?>

<div class="main-content">
    <div class="container">
        <div class="row mb-4">
            <div class="col-12">
                <h2><i class="bi bi-speedometer2"></i> Admin Dashboard</h2>
                <p class="text-muted">Overview of mentorship program</p>
            </div>
        </div>
        
        <!-- Statistics Cards -->
        <div class="row">
            <div class="col-md-3 mb-3">
                <div class="stat-card">
                    <h3><?php echo $stats['total_mentors']; ?></h3>
                    <p><i class="bi bi-people"></i> Total Mentors</p>
                </div>
            </div>
            
            <div class="col-md-3 mb-3">
                <div class="stat-card success">
                    <h3><?php echo $stats['total_students']; ?></h3>
                    <p><i class="bi bi-person-badge"></i> Total Students</p>
                </div>
            </div>
            
            <div class="col-md-3 mb-3">
                <div class="stat-card warning">
                    <h3><?php echo $stats['active_allocations']; ?></h3>
                    <p><i class="bi bi-diagram-3"></i> Active Allocations</p>
                </div>
            </div>
            
            <div class="col-md-3 mb-3">
                <div class="stat-card danger">
                    <h3><?php echo $stats['unallocated_students']; ?></h3>
                    <p><i class="bi bi-exclamation-triangle"></i> Unallocated</p>
                </div>
            </div>
        </div>
        
        <!-- KPI Performance Summary -->
        <div class="row mt-4">
            <div class="col-md-12">
                <div class="dashboard-card">
                    <h4><i class="bi bi-graph-up"></i> KPI Performance Summary</h4>
                    <div class="row mt-3">
                        <div class="col-md-4 text-center">
                            <div class="p-3 bg-success bg-opacity-10 rounded">
                                <h2 class="text-success"><?php echo $kpi_summary['high_performers'] ?? 0; ?></h2>
                                <p class="mb-0">High Performers (≥75%)</p>
                            </div>
                        </div>
                        <div class="col-md-4 text-center">
                            <div class="p-3 bg-warning bg-opacity-10 rounded">
                                <h2 class="text-warning"><?php echo $kpi_summary['medium_performers'] ?? 0; ?></h2>
                                <p class="mb-0">Medium Performers (50-74%)</p>
                            </div>
                        </div>
                        <div class="col-md-4 text-center">
                            <div class="p-3 bg-danger bg-opacity-10 rounded">
                                <h2 class="text-danger"><?php echo $kpi_summary['low_performers'] ?? 0; ?></h2>
                                <p class="mb-0">Needs Attention (<50%)</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Recent Allocations -->
        <div class="row mt-4">
            <div class="col-md-12">
                <div class="dashboard-card">
                    <h4><i class="bi bi-clock-history"></i> Recent Allocations</h4>
                    <?php if (count($recent_allocations) > 0): ?>
                        <div class="table-responsive mt-3">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Student</th>
                                        <th>Roll No</th>
                                        <th>Mentor</th>
                                        <th>Type</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_allocations as $allocation): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($allocation['student_name']); ?></td>
                                            <td><?php echo htmlspecialchars($allocation['roll_no']); ?></td>
                                            <td><?php echo htmlspecialchars($allocation['mentor_name']); ?></td>
                                            <td>
                                                <span class="badge bg-<?php echo $allocation['allocation_type'] == 'Auto' ? 'primary' : 'secondary'; ?>">
                                                    <?php echo $allocation['allocation_type']; ?>
                                                </span>
                                            </td>
                                            <td><?php echo formatDateTime($allocation['allocated_at']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-muted mt-3">No allocations found</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="row mt-4">
            <div class="col-md-12">
                <div class="dashboard-card">
                    <h4><i class="bi bi-lightning"></i> Quick Actions</h4>
                    <div class="row mt-3">
                        <div class="col-md-3 mb-2">
                            <a href="manage_mentors.php?action=add" class="btn btn-primary w-100">
                                <i class="bi bi-person-plus"></i> Add Mentor
                            </a>
                        </div>
                        <div class="col-md-3 mb-2">
                            <a href="manage_students.php?action=add" class="btn btn-success w-100">
                                <i class="bi bi-person-plus-fill"></i> Add Student
                            </a>
                        </div>
                        <div class="col-md-3 mb-2">
                            <a href="allocations.php?action=auto" class="btn btn-warning w-100">
                                <i class="bi bi-diagram-3-fill"></i> Auto Allocate
                            </a>
                        </div>
                        <div class="col-md-3 mb-2">
                            <a href="reports.php" class="btn btn-info w-100">
                                <i class="bi bi-file-earmark-bar-graph"></i> View Reports
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
