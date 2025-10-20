<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';

requireRole(['student']);

$user = getCurrentUser();

// Get student details
$student = $db->fetchOne("
    SELECT s.*, u.name, u.email 
    FROM students s 
    JOIN users u ON s.user_id = u.id 
    WHERE s.user_id = ?
", [$user['id']]);

// Get mentor information
$mentor_info = $db->fetchOne("
    SELECT m.*, u.name, u.email, u.phone
    FROM mentors m
    JOIN users u ON m.user_id = u.id
    JOIN allocations a ON m.id = a.mentor_id
    WHERE a.student_id = ? AND a.status = 'active'
", [$student['id']]);

// Get upcoming meetings
$upcoming_meetings = $db->fetchAll("
    SELECT m.*, u.name as mentor_name
    FROM meetings m
    JOIN mentors m2 ON m.mentor_id = m2.id
    JOIN users u ON m2.user_id = u.id
    WHERE m.student_id = ? AND m.status = 'scheduled' AND m.meeting_date >= CURDATE()
    ORDER BY m.meeting_date, m.meeting_time
    LIMIT 5
", [$student['id']]);

// Get recent feedback
$recent_feedback = $db->fetchAll("
    SELECT f.*, u.name as mentor_name
    FROM feedback f
    JOIN mentors m ON f.mentor_id = m.id
    JOIN users u ON m.user_id = u.id
    WHERE f.student_id = ? AND f.is_private = 0
    ORDER BY f.created_at DESC
    LIMIT 5
", [$student['id']]);

// Get KPI metrics
$kpi_metrics = $db->fetchAll("
    SELECT metric_name, metric_value, max_value, measurement_date, notes
    FROM kpi_metrics 
    WHERE student_id = ? 
    ORDER BY measurement_date DESC, metric_name
", [$student['id']]);

// Calculate overall KPI
$overall_kpi = 0;
if (!empty($kpi_metrics)) {
    $course_completion = array_filter($kpi_metrics, function($kpi) { return $kpi['metric_name'] === 'Course Completion'; });
    $meeting_attendance = array_filter($kpi_metrics, function($kpi) { return $kpi['metric_name'] === 'Meeting Attendance'; });
    $project_progress = array_filter($kpi_metrics, function($kpi) { return $kpi['metric_name'] === 'Project Progress'; });
    $academic_performance = array_filter($kpi_metrics, function($kpi) { return $kpi['metric_name'] === 'Academic Performance'; });
    
    $values = [
        !empty($course_completion) ? array_values($course_completion)[0]['metric_value'] : 0,
        !empty($meeting_attendance) ? array_values($meeting_attendance)[0]['metric_value'] : 0,
        !empty($project_progress) ? array_values($project_progress)[0]['metric_value'] : 0,
        !empty($academic_performance) ? array_values($academic_performance)[0]['metric_value'] : 0
    ];
    
    $overall_kpi = array_sum($values) / count($values);
}

// Get notification count
$notification_count = $db->fetchOne("
    SELECT COUNT(*) as count 
    FROM notifications 
    WHERE user_id = ? AND is_read = 0
", [$user['id']])['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - SMAPTS</title>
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
                            <a class="nav-link" href="profile.php">
                                <i class="fas fa-user"></i> My Profile
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="mentor.php">
                                <i class="fas fa-chalkboard-teacher"></i> My Mentor
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="meetings.php">
                                <i class="fas fa-calendar-alt"></i> Meetings
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="feedback.php">
                                <i class="fas fa-comments"></i> Feedback
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="kpi.php">
                                <i class="fas fa-chart-line"></i> KPI Progress
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="notifications.php">
                                <i class="fas fa-bell"></i> Notifications
                                <?php if ($notification_count > 0): ?>
                                    <span class="badge bg-danger"><?php echo $notification_count; ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="documents.php">
                                <i class="fas fa-file-upload"></i> Documents
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-10 ms-sm-auto px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Student Dashboard</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-sm btn-primary" onclick="window.print()">
                                <i class="fas fa-print"></i> Print
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Welcome Card -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card dashboard-card">
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col-md-8">
                                        <h4>Welcome back, <?php echo htmlspecialchars($user['name']); ?>!</h4>
                                        <p class="text-muted mb-0">
                                            <strong>Roll No:</strong> <?php echo htmlspecialchars($student['roll_no']); ?> | 
                                            <strong>Year/Section:</strong> <?php echo $student['year'] . '/' . $student['section']; ?> | 
                                            <strong>Project Domain:</strong> <?php echo $student['project_domain']; ?>
                                        </p>
                                        <?php if ($mentor_info): ?>
                                        <p class="text-muted mb-0">
                                            <strong>Mentor:</strong> <?php echo htmlspecialchars($mentor_info['name']); ?> | 
                                            <strong>Employee ID:</strong> <?php echo htmlspecialchars($mentor_info['employee_id']); ?>
                                        </p>
                                        <?php else: ?>
                                        <p class="text-warning mb-0">
                                            <i class="fas fa-exclamation-triangle"></i> No mentor assigned yet
                                        </p>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-md-4 text-end">
                                        <div class="stat-card">
                                            <div class="stat-number text-primary"><?php echo number_format($overall_kpi, 1); ?>%</div>
                                            <div class="stat-label">Overall KPI</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- KPI Overview Cards -->
                <div class="row mb-4">
                    <?php
                    $kpi_data = [
                        'Course Completion' => 0,
                        'Meeting Attendance' => 0,
                        'Project Progress' => 0,
                        'Academic Performance' => 0
                    ];
                    
                    foreach ($kpi_metrics as $metric) {
                        if (isset($kpi_data[$metric['metric_name']])) {
                            $kpi_data[$metric['metric_name']] = $metric['metric_value'];
                        }
                    }
                    
                    $kpi_colors = ['primary', 'success', 'info', 'warning'];
                    $kpi_icons = ['graduation-cap', 'calendar-check', 'project-diagram', 'trophy'];
                    $kpi_index = 0;
                    ?>
                    <?php foreach ($kpi_data as $name => $value): ?>
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="stat-card">
                            <div class="d-flex align-items-center">
                                <div class="flex-shrink-0">
                                    <i class="fas fa-<?php echo $kpi_icons[$kpi_index]; ?> text-<?php echo $kpi_colors[$kpi_index]; ?> fa-2x"></i>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <div class="stat-number text-<?php echo $kpi_colors[$kpi_index]; ?>"><?php echo number_format($value, 1); ?>%</div>
                                    <div class="stat-label"><?php echo $name; ?></div>
                                </div>
                            </div>
                            <div class="progress mt-2" style="height: 8px;">
                                <div class="progress-bar bg-<?php echo $kpi_colors[$kpi_index]; ?>" 
                                     style="width: <?php echo $value; ?>%"></div>
                            </div>
                        </div>
                    </div>
                    <?php $kpi_index++; endforeach; ?>
                </div>

                <!-- Charts Row -->
                <div class="row mb-4">
                    <div class="col-md-8">
                        <div class="chart-container">
                            <h5>KPI Progress Over Time</h5>
                            <canvas id="kpiProgressChart" width="400" height="200"></canvas>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="chart-container">
                            <h5>Current Performance</h5>
                            <canvas id="currentPerformanceChart" width="300" height="200"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Mentor Info and Upcoming Meetings -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5><i class="fas fa-chalkboard-teacher"></i> My Mentor</h5>
                            </div>
                            <div class="card-body">
                                <?php if ($mentor_info): ?>
                                <div class="d-flex align-items-center mb-3">
                                    <div class="profile-img-lg me-3">
                                        <i class="fas fa-user fa-2x text-muted"></i>
                                    </div>
                                    <div>
                                        <h6 class="mb-1"><?php echo htmlspecialchars($mentor_info['name']); ?></h6>
                                        <p class="text-muted mb-1"><?php echo htmlspecialchars($mentor_info['designation']); ?></p>
                                        <small class="text-muted"><?php echo htmlspecialchars($mentor_info['employee_id']); ?></small>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-6">
                                        <strong>Department:</strong><br>
                                        <span class="text-muted"><?php echo htmlspecialchars($mentor_info['department']); ?></span>
                                    </div>
                                    <div class="col-6">
                                        <strong>Specialization:</strong><br>
                                        <span class="text-muted"><?php echo htmlspecialchars($mentor_info['specialization']); ?></span>
                                    </div>
                                </div>
                                <div class="mt-3">
                                    <strong>Contact:</strong><br>
                                    <span class="text-muted">
                                        <i class="fas fa-envelope"></i> <?php echo htmlspecialchars($mentor_info['email']); ?><br>
                                        <?php if ($mentor_info['phone']): ?>
                                        <i class="fas fa-phone"></i> <?php echo htmlspecialchars($mentor_info['phone']); ?>
                                        <?php endif; ?>
                                    </span>
                                </div>
                                <?php else: ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-user-slash fa-3x text-muted mb-3"></i>
                                    <h6 class="text-muted">No Mentor Assigned</h6>
                                    <p class="text-muted">Please contact the administration for mentor allocation.</p>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5><i class="fas fa-calendar-alt"></i> Upcoming Meetings</h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($upcoming_meetings)): ?>
                                    <p class="text-muted text-center">No upcoming meetings scheduled.</p>
                                <?php else: ?>
                                    <?php foreach ($upcoming_meetings as $meeting): ?>
                                    <div class="d-flex mb-3">
                                        <div class="flex-shrink-0">
                                            <i class="fas fa-calendar text-primary"></i>
                                        </div>
                                        <div class="flex-grow-1 ms-3">
                                            <h6 class="mb-1"><?php echo htmlspecialchars($meeting['purpose']); ?></h6>
                                            <p class="mb-1 text-muted">With: <?php echo htmlspecialchars($meeting['mentor_name']); ?></p>
                                            <small class="text-muted">
                                                <?php echo date('M j, Y', strtotime($meeting['meeting_date'])); ?> at 
                                                <?php echo date('g:i A', strtotime($meeting['meeting_time'])); ?>
                                            </small>
                                            <?php if ($meeting['agenda']): ?>
                                            <br><small class="text-info">Agenda: <?php echo htmlspecialchars($meeting['agenda']); ?></small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Feedback -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5><i class="fas fa-comments"></i> Recent Feedback from Mentor</h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($recent_feedback)): ?>
                                    <p class="text-muted text-center">No recent feedback received.</p>
                                <?php else: ?>
                                    <?php foreach ($recent_feedback as $feedback): ?>
                                    <div class="d-flex mb-3">
                                        <div class="flex-shrink-0">
                                            <i class="fas fa-comment text-info"></i>
                                        </div>
                                        <div class="flex-grow-1 ms-3">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <h6 class="mb-1"><?php echo ucfirst($feedback['feedback_type']); ?> Feedback</h6>
                                                <small class="text-muted">
                                                    <?php echo date('M j, Y g:i A', strtotime($feedback['created_at'])); ?>
                                                </small>
                                            </div>
                                            <p class="mb-1 text-muted">From: <?php echo htmlspecialchars($feedback['mentor_name']); ?></p>
                                            <?php if ($feedback['rating']): ?>
                                            <div class="mb-2">
                                                <div class="d-flex">
                                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                                        <i class="fas fa-star <?php echo $i <= $feedback['rating'] ? 'text-warning' : 'text-muted'; ?>"></i>
                                                    <?php endfor; ?>
                                                </div>
                                            </div>
                                            <?php endif; ?>
                                            <p class="mb-0"><?php echo htmlspecialchars($feedback['comments']); ?></p>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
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
        // KPI Progress Chart
        const kpiProgressCtx = document.getElementById('kpiProgressChart').getContext('2d');
        new Chart(kpiProgressCtx, {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
                datasets: [
                    {
                        label: 'Course Completion',
                        data: [70, 75, 80, 82, 85, <?php echo $kpi_data['Course Completion']; ?>],
                        borderColor: 'rgb(13, 110, 253)',
                        backgroundColor: 'rgba(13, 110, 253, 0.1)',
                        tension: 0.4
                    },
                    {
                        label: 'Meeting Attendance',
                        data: [85, 88, 90, 92, 90, <?php echo $kpi_data['Meeting Attendance']; ?>],
                        borderColor: 'rgb(25, 135, 84)',
                        backgroundColor: 'rgba(25, 135, 84, 0.1)',
                        tension: 0.4
                    },
                    {
                        label: 'Project Progress',
                        data: [60, 65, 70, 75, 78, <?php echo $kpi_data['Project Progress']; ?>],
                        borderColor: 'rgb(13, 202, 240)',
                        backgroundColor: 'rgba(13, 202, 240, 0.1)',
                        tension: 0.4
                    },
                    {
                        label: 'Academic Performance',
                        data: [80, 82, 85, 87, 88, <?php echo $kpi_data['Academic Performance']; ?>],
                        borderColor: 'rgb(255, 193, 7)',
                        backgroundColor: 'rgba(255, 193, 7, 0.1)',
                        tension: 0.4
                    }
                ]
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

        // Current Performance Chart
        const currentPerformanceCtx = document.getElementById('currentPerformanceChart').getContext('2d');
        new Chart(currentPerformanceCtx, {
            type: 'doughnut',
            data: {
                labels: ['Course Completion', 'Meeting Attendance', 'Project Progress', 'Academic Performance'],
                datasets: [{
                    data: [
                        <?php echo $kpi_data['Course Completion']; ?>,
                        <?php echo $kpi_data['Meeting Attendance']; ?>,
                        <?php echo $kpi_data['Project Progress']; ?>,
                        <?php echo $kpi_data['Academic Performance']; ?>
                    ],
                    backgroundColor: [
                        'rgb(13, 110, 253)',
                        'rgb(25, 135, 84)',
                        'rgb(13, 202, 240)',
                        'rgb(255, 193, 7)'
                    ]
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
    </script>
</body>
</html>