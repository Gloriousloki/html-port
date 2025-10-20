<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';

requireRole(['admin']);

$user = getCurrentUser();

// Get analytics data
$kpi_summary = $db->fetchAll("
    SELECT 
        s.id,
        s.roll_no,
        u.name,
        s.year,
        s.section,
        s.project_domain,
        AVG(CASE WHEN km.metric_name = 'Course Completion' THEN km.metric_value END) as course_completion,
        AVG(CASE WHEN km.metric_name = 'Meeting Attendance' THEN km.metric_value END) as meeting_attendance,
        AVG(CASE WHEN km.metric_name = 'Project Progress' THEN km.metric_value END) as project_progress,
        AVG(CASE WHEN km.metric_name = 'Academic Performance' THEN km.metric_value END) as academic_performance
    FROM students s
    JOIN users u ON s.user_id = u.id
    LEFT JOIN kpi_metrics km ON s.id = km.student_id
    WHERE u.is_active = 1
    GROUP BY s.id, s.roll_no, u.name, s.year, s.section, s.project_domain
    ORDER BY (course_completion + meeting_attendance + project_progress + academic_performance) / 4 DESC
");

// Calculate overall statistics
$total_students = count($kpi_summary);
$excellent_performers = 0;
$good_performers = 0;
$poor_performers = 0;

foreach ($kpi_summary as $student) {
    $overall = (($student['course_completion'] ?? 0) + ($student['meeting_attendance'] ?? 0) + 
                ($student['project_progress'] ?? 0) + ($student['academic_performance'] ?? 0)) / 4;
    
    if ($overall >= 85) {
        $excellent_performers++;
    } elseif ($overall >= 70) {
        $good_performers++;
    } else {
        $poor_performers++;
    }
}

// Get domain-wise performance
$domain_performance = [];
foreach ($kpi_summary as $student) {
    $domain = $student['project_domain'];
    if (!isset($domain_performance[$domain])) {
        $domain_performance[$domain] = ['count' => 0, 'total' => 0];
    }
    
    $overall = (($student['course_completion'] ?? 0) + ($student['meeting_attendance'] ?? 0) + 
                ($student['project_progress'] ?? 0) + ($student['academic_performance'] ?? 0)) / 4;
    
    $domain_performance[$domain]['count']++;
    $domain_performance[$domain]['total'] += $overall;
}

foreach ($domain_performance as $domain => $data) {
    $domain_performance[$domain]['average'] = $data['total'] / $data['count'];
}

// Get year-wise performance
$year_performance = [];
foreach ($kpi_summary as $student) {
    $year = $student['year'];
    if (!isset($year_performance[$year])) {
        $year_performance[$year] = ['count' => 0, 'total' => 0];
    }
    
    $overall = (($student['course_completion'] ?? 0) + ($student['meeting_attendance'] ?? 0) + 
                ($student['project_progress'] ?? 0) + ($student['academic_performance'] ?? 0)) / 4;
    
    $year_performance[$year]['count']++;
    $year_performance[$year]['total'] += $overall;
}

foreach ($year_performance as $year => $data) {
    $year_performance[$year]['average'] = $data['total'] / $data['count'];
}

// Get mentor performance
$mentor_performance = $db->fetchAll("
    SELECT 
        m.id,
        u.name as mentor_name,
        m.employee_id,
        COUNT(a.id) as total_mentees,
        AVG(CASE WHEN km.metric_name = 'Course Completion' THEN km.metric_value END) as avg_course_completion,
        AVG(CASE WHEN km.metric_name = 'Meeting Attendance' THEN km.metric_value END) as avg_meeting_attendance,
        AVG(CASE WHEN km.metric_name = 'Project Progress' THEN km.metric_value END) as avg_project_progress,
        AVG(CASE WHEN km.metric_name = 'Academic Performance' THEN km.metric_value END) as avg_academic_performance
    FROM mentors m
    JOIN users u ON m.user_id = u.id
    LEFT JOIN allocations a ON m.id = a.mentor_id AND a.status = 'active'
    LEFT JOIN students s ON a.student_id = s.id
    LEFT JOIN kpi_metrics km ON s.id = km.student_id
    WHERE u.is_active = 1
    GROUP BY m.id, u.name, m.employee_id
    ORDER BY (avg_course_completion + avg_meeting_attendance + avg_project_progress + avg_academic_performance) / 4 DESC
");

// Get monthly trends (last 6 months)
$monthly_trends = $db->fetchAll("
    SELECT 
        DATE_FORMAT(km.measurement_date, '%Y-%m') as month,
        km.metric_name,
        AVG(km.metric_value) as average_value
    FROM kpi_metrics km
    WHERE km.measurement_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY month, km.metric_name
    ORDER BY month, km.metric_name
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics Dashboard - SMAPTS</title>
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
                            <a class="nav-link active" href="analytics.php">
                                <i class="fas fa-chart-line"></i> Analytics
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="notifications.php">
                                <i class="fas fa-bell"></i> Notifications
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
                    <h1 class="h2">Analytics Dashboard</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-sm btn-primary" onclick="exportAnalytics()">
                                <i class="fas fa-download"></i> Export Data
                            </button>
                            <button type="button" class="btn btn-sm btn-secondary" onclick="window.print()">
                                <i class="fas fa-print"></i> Print
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Performance Overview Cards -->
                <div class="row mb-4">
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="stat-card">
                            <div class="stat-number text-success"><?php echo $excellent_performers; ?></div>
                            <div class="stat-label">Excellent Performers (≥85%)</div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="stat-card">
                            <div class="stat-number text-warning"><?php echo $good_performers; ?></div>
                            <div class="stat-label">Good Performers (70-84%)</div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="stat-card">
                            <div class="stat-number text-danger"><?php echo $poor_performers; ?></div>
                            <div class="stat-label">Poor Performers (<70%)</div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="stat-card">
                            <div class="stat-number text-primary"><?php echo $total_students; ?></div>
                            <div class="stat-label">Total Students</div>
                        </div>
                    </div>
                </div>

                <!-- Charts Row 1 -->
                <div class="row mb-4">
                    <div class="col-md-8">
                        <div class="chart-container">
                            <h5>Performance Distribution</h5>
                            <canvas id="performanceDistributionChart" width="400" height="200"></canvas>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="chart-container">
                            <h5>Domain-wise Performance</h5>
                            <canvas id="domainPerformanceChart" width="300" height="200"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Charts Row 2 -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="chart-container">
                            <h5>Year-wise Average Performance</h5>
                            <canvas id="yearPerformanceChart" width="400" height="200"></canvas>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="chart-container">
                            <h5>KPI Trends (Last 6 Months)</h5>
                            <canvas id="kpiTrendsChart" width="400" height="200"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Top Performers Table -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5><i class="fas fa-trophy"></i> Top Performing Students</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Rank</th>
                                                <th>Student</th>
                                                <th>Year/Section</th>
                                                <th>Domain</th>
                                                <th>Course Completion</th>
                                                <th>Meeting Attendance</th>
                                                <th>Project Progress</th>
                                                <th>Academic Performance</th>
                                                <th>Overall</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php $rank = 1; foreach (array_slice($kpi_summary, 0, 10) as $student): ?>
                                            <tr>
                                                <td>
                                                    <?php if ($rank <= 3): ?>
                                                        <i class="fas fa-medal text-<?php echo $rank == 1 ? 'warning' : ($rank == 2 ? 'secondary' : 'warning'); ?>"></i>
                                                    <?php endif; ?>
                                                    <?php echo $rank++; ?>
                                                </td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($student['name']); ?></strong><br>
                                                    <small class="text-muted"><?php echo htmlspecialchars($student['roll_no']); ?></small>
                                                </td>
                                                <td><?php echo $student['year'] . '/' . $student['section']; ?></td>
                                                <td>
                                                    <span class="badge bg-info"><?php echo $student['project_domain']; ?></span>
                                                </td>
                                                <td>
                                                    <div class="progress" style="height: 20px;">
                                                        <div class="progress-bar" style="width: <?php echo $student['course_completion'] ?? 0; ?>%">
                                                            <?php echo number_format($student['course_completion'] ?? 0, 1); ?>%
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="progress" style="height: 20px;">
                                                        <div class="progress-bar" style="width: <?php echo $student['meeting_attendance'] ?? 0; ?>%">
                                                            <?php echo number_format($student['meeting_attendance'] ?? 0, 1); ?>%
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="progress" style="height: 20px;">
                                                        <div class="progress-bar" style="width: <?php echo $student['project_progress'] ?? 0; ?>%">
                                                            <?php echo number_format($student['project_progress'] ?? 0, 1); ?>%
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="progress" style="height: 20px;">
                                                        <div class="progress-bar" style="width: <?php echo $student['academic_performance'] ?? 0; ?>%">
                                                            <?php echo number_format($student['academic_performance'] ?? 0, 1); ?>%
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <?php 
                                                    $overall = (($student['course_completion'] ?? 0) + ($student['meeting_attendance'] ?? 0) + ($student['project_progress'] ?? 0) + ($student['academic_performance'] ?? 0)) / 4;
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

                <!-- Mentor Performance -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5><i class="fas fa-chalkboard-teacher"></i> Mentor Performance Summary</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Mentor</th>
                                                <th>Employee ID</th>
                                                <th>Total Mentees</th>
                                                <th>Avg Course Completion</th>
                                                <th>Avg Meeting Attendance</th>
                                                <th>Avg Project Progress</th>
                                                <th>Avg Academic Performance</th>
                                                <th>Overall Rating</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($mentor_performance as $mentor): ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($mentor['mentor_name']); ?></strong>
                                                </td>
                                                <td><?php echo htmlspecialchars($mentor['employee_id']); ?></td>
                                                <td>
                                                    <span class="badge bg-primary"><?php echo $mentor['total_mentees']; ?></span>
                                                </td>
                                                <td><?php echo number_format($mentor['avg_course_completion'] ?? 0, 1); ?>%</td>
                                                <td><?php echo number_format($mentor['avg_meeting_attendance'] ?? 0, 1); ?>%</td>
                                                <td><?php echo number_format($mentor['avg_project_progress'] ?? 0, 1); ?>%</td>
                                                <td><?php echo number_format($mentor['avg_academic_performance'] ?? 0, 1); ?>%</td>
                                                <td>
                                                    <?php 
                                                    $overall = (($mentor['avg_course_completion'] ?? 0) + ($mentor['avg_meeting_attendance'] ?? 0) + ($mentor['avg_project_progress'] ?? 0) + ($mentor['avg_academic_performance'] ?? 0)) / 4;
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
        // Performance Distribution Chart
        const performanceDistributionCtx = document.getElementById('performanceDistributionChart').getContext('2d');
        new Chart(performanceDistributionCtx, {
            type: 'doughnut',
            data: {
                labels: ['Excellent (≥85%)', 'Good (70-84%)', 'Poor (<70%)'],
                datasets: [{
                    data: [<?php echo $excellent_performers; ?>, <?php echo $good_performers; ?>, <?php echo $poor_performers; ?>],
                    backgroundColor: [
                        'rgb(25, 135, 84)',
                        'rgb(255, 193, 7)',
                        'rgb(220, 53, 69)'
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

        // Domain Performance Chart
        const domainPerformanceCtx = document.getElementById('domainPerformanceChart').getContext('2d');
        new Chart(domainPerformanceCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_keys($domain_performance)); ?>,
                datasets: [{
                    label: 'Average Performance',
                    data: <?php echo json_encode(array_column($domain_performance, 'average')); ?>,
                    backgroundColor: 'rgba(13, 110, 253, 0.8)',
                    borderColor: 'rgb(13, 110, 253)',
                    borderWidth: 1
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

        // Year Performance Chart
        const yearPerformanceCtx = document.getElementById('yearPerformanceChart').getContext('2d');
        new Chart(yearPerformanceCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode(array_keys($year_performance)); ?>,
                datasets: [{
                    label: 'Average Performance',
                    data: <?php echo json_encode(array_column($year_performance, 'average')); ?>,
                    borderColor: 'rgb(13, 110, 253)',
                    backgroundColor: 'rgba(13, 110, 253, 0.1)',
                    tension: 0.4,
                    fill: true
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

        // KPI Trends Chart
        const kpiTrendsCtx = document.getElementById('kpiTrendsChart').getContext('2d');
        
        // Process monthly trends data
        const monthlyData = <?php echo json_encode($monthly_trends); ?>;
        const months = [...new Set(monthlyData.map(item => item.month))];
        const metrics = [...new Set(monthlyData.map(item => item.metric_name))];
        
        const datasets = metrics.map((metric, index) => {
            const colors = ['rgb(13, 110, 253)', 'rgb(25, 135, 84)', 'rgb(13, 202, 240)', 'rgb(255, 193, 7)'];
            return {
                label: metric,
                data: months.map(month => {
                    const item = monthlyData.find(d => d.month === month && d.metric_name === metric);
                    return item ? item.average_value : 0;
                }),
                borderColor: colors[index % colors.length],
                backgroundColor: colors[index % colors.length] + '20',
                tension: 0.4
            };
        });

        new Chart(kpiTrendsCtx, {
            type: 'line',
            data: {
                labels: months,
                datasets: datasets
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

        function exportAnalytics() {
            // Implementation for exporting analytics data
            alert('Export functionality will be implemented here');
        }
    </script>
</body>
</html>