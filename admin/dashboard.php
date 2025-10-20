<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';

requireRole(['admin']);

$user = getCurrentUser();

// Get dashboard statistics
$stats = [
    'total_students' => $db->fetchOne("SELECT COUNT(*) as count FROM students")['count'],
    'total_mentors' => $db->fetchOne("SELECT COUNT(*) as count FROM mentors")['count'],
    'active_allocations' => $db->fetchOne("SELECT COUNT(*) as count FROM allocations WHERE status = 'active'")['count'],
    'pending_meetings' => $db->fetchOne("SELECT COUNT(*) as count FROM meetings WHERE status = 'scheduled' AND meeting_date >= CURDATE()")['count'],
    'unread_notifications' => $db->fetchOne("SELECT COUNT(*) as count FROM notifications WHERE is_read = 0")['count'],
    'recent_activities' => $db->fetchAll("SELECT * FROM notifications ORDER BY created_at DESC LIMIT 5")
];

// Get recent students
$recent_students = $db->fetchAll("
    SELECT s.*, u.name, u.email, m.name as mentor_name 
    FROM students s 
    JOIN users u ON s.user_id = u.id 
    LEFT JOIN allocations a ON s.id = a.student_id AND a.status = 'active'
    LEFT JOIN mentors m2 ON a.mentor_id = m2.id
    LEFT JOIN users m ON m2.user_id = m.id
    ORDER BY s.created_at DESC 
    LIMIT 5
");

// Get KPI summary
$kpi_summary = $db->fetchAll("
    SELECT 
        s.roll_no,
        u.name,
        AVG(CASE WHEN km.metric_name = 'Course Completion' THEN km.metric_value END) as course_completion,
        AVG(CASE WHEN km.metric_name = 'Meeting Attendance' THEN km.metric_value END) as meeting_attendance,
        AVG(CASE WHEN km.metric_name = 'Project Progress' THEN km.metric_value END) as project_progress,
        AVG(CASE WHEN km.metric_name = 'Academic Performance' THEN km.metric_value END) as academic_performance
    FROM students s
    JOIN users u ON s.user_id = u.id
    LEFT JOIN kpi_metrics km ON s.id = km.student_id
    GROUP BY s.id, s.roll_no, u.name
    ORDER BY (course_completion + meeting_attendance + project_progress + academic_performance) / 4 DESC
    LIMIT 10
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - SMAPTS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
                            <a class="nav-link active" href="dashboard.php">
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
                                <?php if ($stats['unread_notifications'] > 0): ?>
                                    <span class="badge bg-danger"><?php echo $stats['unread_notifications']; ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="reports.php">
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
                    <h1 class="h2">Admin Dashboard</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.print()">
                                <i class="fas fa-print"></i> Print
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Statistics Cards -->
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
                            <div class="stat-number text-warning"><?php echo $stats['pending_meetings']; ?></div>
                            <div class="stat-label">Pending Meetings</div>
                        </div>
                    </div>
                </div>

                <!-- Charts Row -->
                <div class="row mb-4">
                    <div class="col-md-8">
                        <div class="chart-container">
                            <h5>Student Performance Overview</h5>
                            <canvas id="performanceChart" width="400" height="200"></canvas>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="chart-container">
                            <h5>Allocation Status</h5>
                            <canvas id="allocationChart" width="300" height="200"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Recent Students and Activities -->
                <div class="row">
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header">
                                <h5><i class="fas fa-user-graduate"></i> Recent Students</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Roll No</th>
                                                <th>Name</th>
                                                <th>Year</th>
                                                <th>Mentor</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recent_students as $student): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($student['roll_no']); ?></td>
                                                <td><?php echo htmlspecialchars($student['name']); ?></td>
                                                <td><?php echo $student['year']; ?></td>
                                                <td><?php echo $student['mentor_name'] ? htmlspecialchars($student['mentor_name']) : 'Not Assigned'; ?></td>
                                                <td>
                                                    <span class="badge bg-<?php echo $student['mentor_name'] ? 'success' : 'warning'; ?>">
                                                        <?php echo $student['mentor_name'] ? 'Assigned' : 'Pending'; ?>
                                                    </span>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header">
                                <h5><i class="fas fa-bell"></i> Recent Activities</h5>
                            </div>
                            <div class="card-body">
                                <?php foreach ($stats['recent_activities'] as $activity): ?>
                                <div class="d-flex mb-3">
                                    <div class="flex-shrink-0">
                                        <i class="fas fa-circle text-<?php echo $activity['type']; ?>"></i>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <h6 class="mb-1"><?php echo htmlspecialchars($activity['title']); ?></h6>
                                        <p class="mb-1 text-muted"><?php echo htmlspecialchars($activity['message']); ?></p>
                                        <small class="text-muted"><?php echo date('M j, Y g:i A', strtotime($activity['created_at'])); ?></small>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- KPI Summary -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5><i class="fas fa-chart-bar"></i> Top Performing Students (KPI Summary)</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Rank</th>
                                                <th>Roll No</th>
                                                <th>Name</th>
                                                <th>Course Completion</th>
                                                <th>Meeting Attendance</th>
                                                <th>Project Progress</th>
                                                <th>Academic Performance</th>
                                                <th>Overall</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php $rank = 1; foreach ($kpi_summary as $kpi): ?>
                                            <tr>
                                                <td><?php echo $rank++; ?></td>
                                                <td><?php echo htmlspecialchars($kpi['roll_no']); ?></td>
                                                <td><?php echo htmlspecialchars($kpi['name']); ?></td>
                                                <td>
                                                    <div class="progress" style="height: 20px;">
                                                        <div class="progress-bar" style="width: <?php echo $kpi['course_completion'] ?? 0; ?>%">
                                                            <?php echo number_format($kpi['course_completion'] ?? 0, 1); ?>%
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="progress" style="height: 20px;">
                                                        <div class="progress-bar" style="width: <?php echo $kpi['meeting_attendance'] ?? 0; ?>%">
                                                            <?php echo number_format($kpi['meeting_attendance'] ?? 0, 1); ?>%
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="progress" style="height: 20px;">
                                                        <div class="progress-bar" style="width: <?php echo $kpi['project_progress'] ?? 0; ?>%">
                                                            <?php echo number_format($kpi['project_progress'] ?? 0, 1); ?>%
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="progress" style="height: 20px;">
                                                        <div class="progress-bar" style="width: <?php echo $kpi['academic_performance'] ?? 0; ?>%">
                                                            <?php echo number_format($kpi['academic_performance'] ?? 0, 1); ?>%
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <?php 
                                                    $overall = (($kpi['course_completion'] ?? 0) + ($kpi['meeting_attendance'] ?? 0) + ($kpi['project_progress'] ?? 0) + ($kpi['academic_performance'] ?? 0)) / 4;
                                                    $status_class = $overall >= 85 ? 'kpi-excellent' : ($overall >= 70 ? 'kpi-good' : 'kpi-poor');
                                                    ?>
                                                    <span class="kpi-status <?php echo $status_class; ?>">
                                                        <?php echo number_format($overall, 1); ?>%
                                                    </span>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Performance Chart
        const performanceCtx = document.getElementById('performanceChart').getContext('2d');
        new Chart(performanceCtx, {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
                datasets: [{
                    label: 'Average Performance',
                    data: [75, 78, 82, 85, 88, 90],
                    borderColor: 'rgb(13, 110, 253)',
                    backgroundColor: 'rgba(13, 110, 253, 0.1)',
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100
                    }
                }
            }
        });

        // Allocation Chart
        const allocationCtx = document.getElementById('allocationChart').getContext('2d');
        new Chart(allocationCtx, {
            type: 'doughnut',
            data: {
                labels: ['Allocated', 'Pending', 'Unassigned'],
                datasets: [{
                    data: [<?php echo $stats['active_allocations']; ?>, 5, <?php echo max(0, $stats['total_students'] - $stats['active_allocations'] - 5); ?>],
                    backgroundColor: [
                        'rgb(25, 135, 84)',
                        'rgb(255, 193, 7)',
                        'rgb(220, 53, 69)'
                    ]
                }]
            },
            options: {
                responsive: true
            }
        });
    </script>
</body>
</html>