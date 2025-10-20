<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';

requireRole(['mentor']);

$user = getCurrentUser();

// Get mentor details
$mentor = $db->fetchOne("
    SELECT m.*, u.name, u.email 
    FROM mentors m 
    JOIN users u ON m.user_id = u.id 
    WHERE m.user_id = ?
", [$user['id']]);

// Get assigned mentees
$mentees = $db->fetchAll("
    SELECT s.*, u.name, u.email, u.is_active,
           a.allocated_date, a.status as allocation_status
    FROM students s
    JOIN users u ON s.user_id = u.id
    JOIN allocations a ON s.id = a.student_id
    WHERE a.mentor_id = ? AND a.status = 'active'
    ORDER BY u.name
", [$mentor['id']]);

// Get upcoming meetings
$upcoming_meetings = $db->fetchAll("
    SELECT m.*, s.roll_no, u.name as student_name
    FROM meetings m
    JOIN students s ON m.student_id = s.id
    JOIN users u ON s.user_id = u.id
    WHERE m.mentor_id = ? AND m.status = 'scheduled' AND m.meeting_date >= CURDATE()
    ORDER BY m.meeting_date, m.meeting_time
    LIMIT 5
", [$mentor['id']]);

// Get recent feedback given
$recent_feedback = $db->fetchAll("
    SELECT f.*, s.roll_no, u.name as student_name
    FROM feedback f
    JOIN students s ON f.student_id = s.id
    JOIN users u ON s.user_id = u.id
    WHERE f.mentor_id = ?
    ORDER BY f.created_at DESC
    LIMIT 5
", [$mentor['id']]);

// Get KPI summary for all mentees
$kpi_summary = $db->fetchAll("
    SELECT 
        s.id,
        s.roll_no,
        u.name,
        AVG(CASE WHEN km.metric_name = 'Course Completion' THEN km.metric_value END) as course_completion,
        AVG(CASE WHEN km.metric_name = 'Meeting Attendance' THEN km.metric_value END) as meeting_attendance,
        AVG(CASE WHEN km.metric_name = 'Project Progress' THEN km.metric_value END) as project_progress,
        AVG(CASE WHEN km.metric_name = 'Academic Performance' THEN km.metric_value END) as academic_performance
    FROM students s
    JOIN users u ON s.user_id = u.id
    JOIN allocations a ON s.id = a.student_id
    LEFT JOIN kpi_metrics km ON s.id = km.student_id
    WHERE a.mentor_id = ? AND a.status = 'active'
    GROUP BY s.id, s.roll_no, u.name
    ORDER BY (course_completion + meeting_attendance + project_progress + academic_performance) / 4 DESC
", [$mentor['id']]);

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
    <title>Mentor Dashboard - SMAPTS</title>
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
                            <a class="nav-link" href="mentees.php">
                                <i class="fas fa-user-graduate"></i> My Mentees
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
                            <a class="nav-link" href="analytics.php">
                                <i class="fas fa-chart-line"></i> Analytics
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
                            <a class="nav-link" href="reports.php">
                                <i class="fas fa-file-export"></i> Reports
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-10 ms-sm-auto px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Mentor Dashboard</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#scheduleMeetingModal">
                                <i class="fas fa-plus"></i> Schedule Meeting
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
                                            <strong>Employee ID:</strong> <?php echo htmlspecialchars($mentor['employee_id']); ?> | 
                                            <strong>Department:</strong> <?php echo htmlspecialchars($mentor['department']); ?> | 
                                            <strong>Designation:</strong> <?php echo htmlspecialchars($mentor['designation']); ?>
                                        </p>
                                        <p class="text-muted mb-0">
                                            <strong>Specialization:</strong> <?php echo htmlspecialchars($mentor['specialization']); ?>
                                        </p>
                                    </div>
                                    <div class="col-md-4 text-end">
                                        <div class="stat-card">
                                            <div class="stat-number text-primary"><?php echo count($mentees); ?></div>
                                            <div class="stat-label">Assigned Mentees</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="stat-card">
                            <div class="stat-number text-primary"><?php echo count($mentees); ?></div>
                            <div class="stat-label">Total Mentees</div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="stat-card">
                            <div class="stat-number text-success"><?php echo count($upcoming_meetings); ?></div>
                            <div class="stat-label">Upcoming Meetings</div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="stat-card">
                            <div class="stat-number text-info"><?php echo count($recent_feedback); ?></div>
                            <div class="stat-label">Recent Feedback</div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="stat-card">
                            <div class="stat-number text-warning"><?php echo $mentor['max_mentees'] - count($mentees); ?></div>
                            <div class="stat-label">Available Slots</div>
                        </div>
                    </div>
                </div>

                <!-- Charts Row -->
                <div class="row mb-4">
                    <div class="col-md-8">
                        <div class="chart-container">
                            <h5>Mentee Performance Overview</h5>
                            <canvas id="menteePerformanceChart" width="400" height="200"></canvas>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="chart-container">
                            <h5>Meeting Status</h5>
                            <canvas id="meetingStatusChart" width="300" height="200"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Mentees and Upcoming Meetings -->
                <div class="row">
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header">
                                <h5><i class="fas fa-user-graduate"></i> My Mentees (<?php echo count($mentees); ?>)</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Roll No</th>
                                                <th>Name</th>
                                                <th>Year/Section</th>
                                                <th>Project Domain</th>
                                                <th>Overall KPI</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($mentees as $mentee): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($mentee['roll_no']); ?></td>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <?php if ($mentee['profile_photo']): ?>
                                                            <img src="../uploads/profiles/<?php echo htmlspecialchars($mentee['profile_photo']); ?>" 
                                                                 class="profile-img me-2" alt="Profile">
                                                        <?php else: ?>
                                                            <div class="profile-img me-2 bg-secondary d-flex align-items-center justify-content-center">
                                                                <i class="fas fa-user text-white"></i>
                                                            </div>
                                                        <?php endif; ?>
                                                        <?php echo htmlspecialchars($mentee['name']); ?>
                                                    </div>
                                                </td>
                                                <td><?php echo $mentee['year'] . '/' . $mentee['section']; ?></td>
                                                <td>
                                                    <span class="badge bg-info"><?php echo $mentee['project_domain']; ?></span>
                                                </td>
                                                <td>
                                                    <?php
                                                    // Calculate average KPI for this mentee
                                                    $mentee_kpi = array_filter($kpi_summary, function($kpi) use ($mentee) {
                                                        return $kpi['id'] == $mentee['id'];
                                                    });
                                                    if (!empty($mentee_kpi)) {
                                                        $kpi_data = array_values($mentee_kpi)[0];
                                                        $overall = (($kpi_data['course_completion'] ?? 0) + ($kpi_data['meeting_attendance'] ?? 0) + ($kpi_data['project_progress'] ?? 0) + ($kpi_data['academic_performance'] ?? 0)) / 4;
                                                        $status_class = $overall >= 85 ? 'kpi-excellent' : ($overall >= 70 ? 'kpi-good' : 'kpi-poor');
                                                        echo '<span class="kpi-status ' . $status_class . '">' . number_format($overall, 1) . '%</span>';
                                                    } else {
                                                        echo '<span class="text-muted">No Data</span>';
                                                    }
                                                    ?>
                                                </td>
                                                <td>
                                                    <div class="btn-group" role="group">
                                                        <button type="button" class="btn btn-sm btn-outline-primary" 
                                                                onclick="viewMentee(<?php echo $mentee['id']; ?>)">
                                                            <i class="fas fa-eye"></i>
                                                        </button>
                                                        <button type="button" class="btn btn-sm btn-outline-success" 
                                                                onclick="addFeedback(<?php echo $mentee['id']; ?>)">
                                                            <i class="fas fa-comment"></i>
                                                        </button>
                                                        <button type="button" class="btn btn-sm btn-outline-info" 
                                                                onclick="scheduleMeeting(<?php echo $mentee['id']; ?>)">
                                                            <i class="fas fa-calendar-plus"></i>
                                                        </button>
                                                    </div>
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
                                            <h6 class="mb-1"><?php echo htmlspecialchars($meeting['student_name']); ?></h6>
                                            <p class="mb-1 text-muted"><?php echo htmlspecialchars($meeting['purpose']); ?></p>
                                            <small class="text-muted">
                                                <?php echo date('M j, Y', strtotime($meeting['meeting_date'])); ?> at 
                                                <?php echo date('g:i A', strtotime($meeting['meeting_time'])); ?>
                                            </small>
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
                                <h5><i class="fas fa-comments"></i> Recent Feedback Given</h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($recent_feedback)): ?>
                                    <p class="text-muted text-center">No recent feedback provided.</p>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Student</th>
                                                    <th>Type</th>
                                                    <th>Rating</th>
                                                    <th>Comments</th>
                                                    <th>Date</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($recent_feedback as $feedback): ?>
                                                <tr>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($feedback['student_name']); ?></strong><br>
                                                        <small class="text-muted"><?php echo htmlspecialchars($feedback['roll_no']); ?></small>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-info"><?php echo ucfirst($feedback['feedback_type']); ?></span>
                                                    </td>
                                                    <td>
                                                        <?php if ($feedback['rating']): ?>
                                                            <div class="d-flex">
                                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                                    <i class="fas fa-star <?php echo $i <= $feedback['rating'] ? 'text-warning' : 'text-muted'; ?>"></i>
                                                                <?php endfor; ?>
                                                            </div>
                                                        <?php else: ?>
                                                            <span class="text-muted">No Rating</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <div class="text-truncate" style="max-width: 200px;">
                                                            <?php echo htmlspecialchars($feedback['comments']); ?>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <small class="text-muted">
                                                            <?php echo date('M j, Y g:i A', strtotime($feedback['created_at'])); ?>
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

    <!-- Schedule Meeting Modal -->
    <div class="modal fade" id="scheduleMeetingModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-calendar-plus"></i> Schedule Meeting</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="meetings.php">
                    <input type="hidden" name="action" value="schedule_meeting">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="student_id" class="form-label">Select Student *</label>
                            <select class="form-select" id="student_id" name="student_id" required>
                                <option value="">Choose a student</option>
                                <?php foreach ($mentees as $mentee): ?>
                                <option value="<?php echo $mentee['id']; ?>">
                                    <?php echo htmlspecialchars($mentee['name'] . ' (' . $mentee['roll_no'] . ')'); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="meeting_date" class="form-label">Date *</label>
                                    <input type="date" class="form-control" id="meeting_date" name="meeting_date" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="meeting_time" class="form-label">Time *</label>
                                    <input type="time" class="form-control" id="meeting_time" name="meeting_time" required>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="purpose" class="form-label">Purpose *</label>
                            <input type="text" class="form-control" id="purpose" name="purpose" required>
                        </div>
                        <div class="mb-3">
                            <label for="agenda" class="form-label">Agenda</label>
                            <textarea class="form-control" id="agenda" name="agenda" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Schedule Meeting</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Mentee Performance Chart
        const menteePerformanceCtx = document.getElementById('menteePerformanceChart').getContext('2d');
        new Chart(menteePerformanceCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_column($kpi_summary, 'name')); ?>,
                datasets: [{
                    label: 'Overall Performance',
                    data: <?php echo json_encode(array_map(function($kpi) {
                        return (($kpi['course_completion'] ?? 0) + ($kpi['meeting_attendance'] ?? 0) + ($kpi['project_progress'] ?? 0) + ($kpi['academic_performance'] ?? 0)) / 4;
                    }, $kpi_summary)); ?>,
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

        // Meeting Status Chart
        const meetingStatusCtx = document.getElementById('meetingStatusChart').getContext('2d');
        new Chart(meetingStatusCtx, {
            type: 'doughnut',
            data: {
                labels: ['Scheduled', 'Completed', 'Cancelled'],
                datasets: [{
                    data: [<?php echo count($upcoming_meetings); ?>, 15, 2],
                    backgroundColor: [
                        'rgb(13, 110, 253)',
                        'rgb(25, 135, 84)',
                        'rgb(220, 53, 69)'
                    ]
                }]
            },
            options: {
                responsive: true
            }
        });

        function viewMentee(id) {
            window.location.href = 'mentee_details.php?id=' + id;
        }

        function addFeedback(id) {
            window.location.href = 'feedback.php?student_id=' + id;
        }

        function scheduleMeeting(id) {
            document.getElementById('student_id').value = id;
            new bootstrap.Modal(document.getElementById('scheduleMeetingModal')).show();
        }
    </script>
</body>
</html>