<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';

requireRole(['admin']);

$user = getCurrentUser();

// Get report statistics
$stats = [
    'total_students' => $db->fetchOne("SELECT COUNT(*) as count FROM students")['count'],
    'total_mentors' => $db->fetchOne("SELECT COUNT(*) as count FROM mentors")['count'],
    'active_allocations' => $db->fetchOne("SELECT COUNT(*) as count FROM allocations WHERE status = 'active'")['count'],
    'total_meetings' => $db->fetchOne("SELECT COUNT(*) as count FROM meetings")['count'],
    'completed_meetings' => $db->fetchOne("SELECT COUNT(*) as count FROM meetings WHERE status = 'completed'")['count'],
    'total_notifications' => $db->fetchOne("SELECT COUNT(*) as count FROM notifications")['count'],
    'unread_notifications' => $db->fetchOne("SELECT COUNT(*) as count FROM notifications WHERE is_read = 0")['count']
];

// Get recent activities for dashboard
$recent_activities = $db->fetchAll("
    SELECT 
        'student' as type,
        s.roll_no as identifier,
        u.name,
        'Student registered' as action,
        s.created_at
    FROM students s
    JOIN users u ON s.user_id = u.id
    UNION ALL
    SELECT 
        'mentor' as type,
        m.employee_id as identifier,
        u.name,
        'Mentor registered' as action,
        m.created_at
    FROM mentors m
    JOIN users u ON m.user_id = u.id
    UNION ALL
    SELECT 
        'allocation' as type,
        CONCAT(s.roll_no, ' -> ', m.employee_id) as identifier,
        CONCAT(u1.name, ' -> ', u2.name) as name,
        'Mentor allocated' as action,
        a.allocated_date as created_at
    FROM allocations a
    JOIN students s ON a.student_id = s.id
    JOIN users u1 ON s.user_id = u1.id
    JOIN mentors m2 ON a.mentor_id = m2.id
    JOIN users u2 ON m2.user_id = u2.id
    ORDER BY created_at DESC
    LIMIT 10
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports & Export - SMAPTS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Header -->
    <header class="bg-primary text-white py-3">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-md-2">
                    <img src="../assets/images/bit-logo.png" alt="BIT Logo" class="img-fluid" style="max-height: 60px;">
                </div>
                <div class="col-md-8 text-center">
                    <h4 class="mb-0">BANGALORE INSTITUTE OF TECHNOLOGY</h4>
                    <p class="mb-0">DEPARTMENT OF INFORMATION SCIENCE AND ENGINEERING</p>
                    <h5 class="mb-0 mt-2">🎓 Smart Mentorship and Academic Performance Tracking System</h5>
                </div>
                <div class="col-md-2 text-end">
                    <div class="dropdown">
                        <button class="btn btn-outline-light dropdown-toggle" type="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user"></i> <?php echo htmlspecialchars($user['name']); ?>
                        </button>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user-edit"></i> Profile</a></li>
                            <li><a class="dropdown-item" href="settings.php"><i class="fas fa-cog"></i> Settings</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="../includes/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-2 d-md-block sidebar">
                <div class="position-sticky pt-3">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="dashboard.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="students.php">
                                <i class="fas fa-user-graduate"></i> Students
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="mentors.php">
                                <i class="fas fa-chalkboard-teacher"></i> Mentors
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="allocations.php">
                                <i class="fas fa-link"></i> Allocations
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="meetings.php">
                                <i class="fas fa-calendar-alt"></i> Meetings
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="analytics.php">
                                <i class="fas fa-chart-line"></i> Analytics
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="notifications.php">
                                <i class="fas fa-bell"></i> Notifications
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="reports.php">
                                <i class="fas fa-file-export"></i> Reports
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="settings.php">
                                <i class="fas fa-cog"></i> Settings
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-10 ms-sm-auto px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Reports & Export</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-sm btn-primary" onclick="exportAll()">
                                <i class="fas fa-download"></i> Export All Data
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Statistics Overview -->
                <div class="row mb-4">
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="stat-card">
                            <div class="stat-number text-primary"><?php echo $stats['total_students']; ?></div>
                            <div class="stat-label">Total Students</div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="stat-card">
                            <div class="stat-number text-success"><?php echo $stats['total_mentors']; ?></div>
                            <div class="stat-label">Total Mentors</div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="stat-card">
                            <div class="stat-number text-info"><?php echo $stats['active_allocations']; ?></div>
                            <div class="stat-label">Active Allocations</div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="stat-card">
                            <div class="stat-number text-warning"><?php echo $stats['total_meetings']; ?></div>
                            <div class="stat-label">Total Meetings</div>
                        </div>
                    </div>
                </div>

                <!-- Export Options -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5><i class="fas fa-file-export"></i> Export Data</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <h6>Student Data</h6>
                                        <p class="text-muted">Export all student information including personal details, academic info, and mentor assignments.</p>
                                        <div class="btn-group" role="group">
                                            <a href="export.php?type=students&format=csv" class="btn btn-outline-success">
                                                <i class="fas fa-file-csv"></i> CSV
                                            </a>
                                            <a href="export.php?type=students&format=pdf" class="btn btn-outline-danger">
                                                <i class="fas fa-file-pdf"></i> PDF
                                            </a>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <h6>Mentor Data</h6>
                                        <p class="text-muted">Export all mentor information including specialization, capacity, and current mentees.</p>
                                        <div class="btn-group" role="group">
                                            <a href="export.php?type=mentors&format=csv" class="btn btn-outline-success">
                                                <i class="fas fa-file-csv"></i> CSV
                                            </a>
                                            <a href="export.php?type=mentors&format=pdf" class="btn btn-outline-danger">
                                                <i class="fas fa-file-pdf"></i> PDF
                                            </a>
                                        </div>
                                    </div>
                                </div>
                                
                                <hr>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <h6>Allocation Data</h6>
                                        <p class="text-muted">Export mentor-student allocation information with assignment details and status.</p>
                                        <div class="btn-group" role="group">
                                            <a href="export.php?type=allocations&format=csv" class="btn btn-outline-success">
                                                <i class="fas fa-file-csv"></i> CSV
                                            </a>
                                            <a href="export.php?type=allocations&format=pdf" class="btn btn-outline-danger">
                                                <i class="fas fa-file-pdf"></i> PDF
                                            </a>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <h6>Meeting Data</h6>
                                        <p class="text-muted">Export all meeting records including schedules, notes, and attendance.</p>
                                        <div class="btn-group" role="group">
                                            <a href="export.php?type=meetings&format=csv" class="btn btn-outline-success">
                                                <i class="fas fa-file-csv"></i> CSV
                                            </a>
                                            <a href="export.php?type=meetings&format=pdf" class="btn btn-outline-danger">
                                                <i class="fas fa-file-pdf"></i> PDF
                                            </a>
                                        </div>
                                    </div>
                                </div>
                                
                                <hr>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <h6>KPI Performance Data</h6>
                                        <p class="text-muted">Export student performance metrics and KPI analytics data.</p>
                                        <div class="btn-group" role="group">
                                            <a href="export.php?type=kpi&format=csv" class="btn btn-outline-success">
                                                <i class="fas fa-file-csv"></i> CSV
                                            </a>
                                            <a href="export.php?type=kpi&format=pdf" class="btn btn-outline-danger">
                                                <i class="fas fa-file-pdf"></i> PDF
                                            </a>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <h6>Notifications Data</h6>
                                        <p class="text-muted">Export system notifications and communication logs.</p>
                                        <div class="btn-group" role="group">
                                            <a href="export.php?type=notifications&format=csv" class="btn btn-outline-success">
                                                <i class="fas fa-file-csv"></i> CSV
                                            </a>
                                            <a href="export.php?type=notifications&format=pdf" class="btn btn-outline-danger">
                                                <i class="fas fa-file-pdf"></i> PDF
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Reports -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5><i class="fas fa-chart-bar"></i> Quick Reports</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="card h-100">
                                            <div class="card-body text-center">
                                                <i class="fas fa-user-graduate fa-3x text-primary mb-3"></i>
                                                <h6>Student Summary</h6>
                                                <p class="text-muted">Overview of all students with their current status and mentor assignments.</p>
                                                <button class="btn btn-primary" onclick="generateStudentSummary()">
                                                    <i class="fas fa-eye"></i> View Report
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="card h-100">
                                            <div class="card-body text-center">
                                                <i class="fas fa-chalkboard-teacher fa-3x text-success mb-3"></i>
                                                <h6>Mentor Performance</h6>
                                                <p class="text-muted">Analysis of mentor effectiveness and mentee performance under their guidance.</p>
                                                <button class="btn btn-success" onclick="generateMentorPerformance()">
                                                    <i class="fas fa-chart-line"></i> View Report
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="card h-100">
                                            <div class="card-body text-center">
                                                <i class="fas fa-calendar-check fa-3x text-info mb-3"></i>
                                                <h6>Meeting Analytics</h6>
                                                <p class="text-muted">Meeting frequency, attendance patterns, and effectiveness analysis.</p>
                                                <button class="btn btn-info" onclick="generateMeetingAnalytics()">
                                                    <i class="fas fa-calendar-alt"></i> View Report
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Activities -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5><i class="fas fa-history"></i> Recent System Activities</h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($recent_activities)): ?>
                                    <p class="text-muted text-center">No recent activities found.</p>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Type</th>
                                                    <th>Identifier</th>
                                                    <th>Name</th>
                                                    <th>Action</th>
                                                    <th>Date</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($recent_activities as $activity): ?>
                                                <tr>
                                                    <td>
                                                        <span class="badge bg-<?php 
                                                            echo $activity['type'] === 'student' ? 'primary' : 
                                                                ($activity['type'] === 'mentor' ? 'success' : 'info'); 
                                                        ?>">
                                                            <?php echo ucfirst($activity['type']); ?>
                                                        </span>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($activity['identifier']); ?></td>
                                                    <td><?php echo htmlspecialchars($activity['name']); ?></td>
                                                    <td><?php echo htmlspecialchars($activity['action']); ?></td>
                                                    <td>
                                                        <small class="text-muted">
                                                            <?php echo date('M j, Y g:i A', strtotime($activity['created_at'])); ?>
                                                        </small>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function exportAll() {
            if (confirm('This will download all data in CSV format. Continue?')) {
                // Create a form to submit multiple export requests
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = 'export.php';
                
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'export_all';
                input.value = '1';
                form.appendChild(input);
                
                document.body.appendChild(form);
                form.submit();
            }
        }

        function generateStudentSummary() {
            // Open student summary in new window
            window.open('analytics.php#students', '_blank');
        }

        function generateMentorPerformance() {
            // Open mentor performance in new window
            window.open('analytics.php#mentors', '_blank');
        }

        function generateMeetingAnalytics() {
            // Open meeting analytics in new window
            window.open('analytics.php#meetings', '_blank');
        }

        // Auto-refresh page every 5 minutes
        setInterval(() => {
            location.reload();
        }, 300000);
    </script>
</body>
</html>