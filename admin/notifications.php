<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/notifications.php';

requireRole(['admin']);

$user = getCurrentUser();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'mark_read':
                $notification_id = (int)$_POST['notification_id'];
                $notificationSystem->markAsRead($notification_id, $user['id']);
                $_SESSION['success'] = 'Notification marked as read.';
                break;
                
            case 'mark_all_read':
                $notificationSystem->markAllAsRead($user['id']);
                $_SESSION['success'] = 'All notifications marked as read.';
                break;
                
            case 'create_meeting_reminders':
                $reminders_created = $notificationSystem->createMeetingReminders();
                $_SESSION['success'] = "Created {$reminders_created} meeting reminder notifications.";
                break;
                
            case 'create_kpi_alerts':
                $threshold = (int)$_POST['kpi_threshold'];
                $alerts_created = $notificationSystem->createKPIDropAlerts($threshold);
                $_SESSION['success'] = "Created {$alerts_created} KPI drop alert notifications.";
                break;
                
            case 'cleanup_old':
                $days = (int)$_POST['cleanup_days'];
                $notificationSystem->cleanupOldNotifications($days);
                $_SESSION['success'] = "Cleaned up notifications older than {$days} days.";
                break;
        }
    }
}

// Get all notifications
$notifications = $notificationSystem->getNotifications($user['id'], 50);

// Get notification statistics
$stats = [
    'total' => count($notifications),
    'unread' => $notificationSystem->getUnreadCount($user['id']),
    'read' => count($notifications) - $notificationSystem->getUnreadCount($user['id']),
    'info' => count(array_filter($notifications, function($n) { return $n['type'] === 'info'; })),
    'success' => count(array_filter($notifications, function($n) { return $n['type'] === 'success'; })),
    'warning' => count(array_filter($notifications, function($n) { return $n['type'] === 'warning'; })),
    'danger' => count(array_filter($notifications, function($n) { return $n['type'] === 'danger'; }))
];

// Get system-wide notification statistics
$system_stats = $db->fetchOne("
    SELECT 
        COUNT(*) as total_notifications,
        COUNT(CASE WHEN is_read = 0 THEN 1 END) as unread_notifications,
        COUNT(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 END) as recent_notifications
    FROM notifications
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - SMAPTS</title>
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
                            <a class="nav-link active" href="notifications.php">
                                <i class="fas fa-bell"></i> Notifications
                                <?php if ($stats['unread'] > 0): ?>
                                    <span class="badge bg-danger"><?php echo $stats['unread']; ?></span>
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
                    <h1 class="h2">Notifications</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#createRemindersModal">
                                <i class="fas fa-bell"></i> Create Reminders
                            </button>
                            <button type="button" class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#createKPIModal">
                                <i class="fas fa-exclamation-triangle"></i> KPI Alerts
                            </button>
                            <button type="button" class="btn btn-sm btn-secondary" data-bs-toggle="modal" data-bs-target="#cleanupModal">
                                <i class="fas fa-trash"></i> Cleanup
                            </button>
                        </div>
                    </div>
                </div>

                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="stat-card">
                            <div class="stat-number text-primary"><?php echo $stats['total']; ?></div>
                            <div class="stat-label">Total Notifications</div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="stat-card">
                            <div class="stat-number text-warning"><?php echo $stats['unread']; ?></div>
                            <div class="stat-label">Unread</div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="stat-card">
                            <div class="stat-number text-success"><?php echo $stats['read']; ?></div>
                            <div class="stat-label">Read</div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="stat-card">
                            <div class="stat-number text-info"><?php echo $system_stats['recent_notifications']; ?></div>
                            <div class="stat-label">This Week</div>
                        </div>
                    </div>
                </div>

                <!-- Notification Type Filter -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body">
                                <div class="btn-group" role="group">
                                    <button type="button" class="btn btn-outline-primary active" onclick="filterNotifications('all')">
                                        All (<?php echo $stats['total']; ?>)
                                    </button>
                                    <button type="button" class="btn btn-outline-info" onclick="filterNotifications('info')">
                                        Info (<?php echo $stats['info']; ?>)
                                    </button>
                                    <button type="button" class="btn btn-outline-success" onclick="filterNotifications('success')">
                                        Success (<?php echo $stats['success']; ?>)
                                    </button>
                                    <button type="button" class="btn btn-outline-warning" onclick="filterNotifications('warning')">
                                        Warning (<?php echo $stats['warning']; ?>)
                                    </button>
                                    <button type="button" class="btn btn-outline-danger" onclick="filterNotifications('danger')">
                                        Danger (<?php echo $stats['danger']; ?>)
                                    </button>
                                </div>
                                <div class="float-end">
                                    <?php if ($stats['unread'] > 0): ?>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="action" value="mark_all_read">
                                        <button type="submit" class="btn btn-sm btn-success">
                                            <i class="fas fa-check-double"></i> Mark All as Read
                                        </button>
                                    </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Notifications List -->
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-bell"></i> Notifications</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($notifications)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-bell-slash fa-3x text-muted mb-3"></i>
                                <h6 class="text-muted">No notifications found</h6>
                                <p class="text-muted">You're all caught up!</p>
                            </div>
                        <?php else: ?>
                            <div class="list-group">
                                <?php foreach ($notifications as $notification): ?>
                                <div class="list-group-item list-group-item-action notification-item <?php echo $notification['is_read'] ? '' : 'unread'; ?>" 
                                     data-type="<?php echo $notification['type']; ?>">
                                    <div class="d-flex w-100 justify-content-between">
                                        <div class="d-flex">
                                            <div class="flex-shrink-0 me-3">
                                                <i class="fas fa-<?php 
                                                    echo $notification['type'] === 'success' ? 'check-circle' : 
                                                        ($notification['type'] === 'warning' ? 'exclamation-triangle' : 
                                                        ($notification['type'] === 'danger' ? 'times-circle' : 'info-circle')); 
                                                ?> text-<?php echo $notification['type']; ?> fa-lg"></i>
                                            </div>
                                            <div class="flex-grow-1">
                                                <h6 class="mb-1 <?php echo $notification['is_read'] ? '' : 'fw-bold'; ?>">
                                                    <?php echo htmlspecialchars($notification['title']); ?>
                                                    <?php if (!$notification['is_read']): ?>
                                                        <span class="badge bg-primary">New</span>
                                                    <?php endif; ?>
                                                </h6>
                                                <p class="mb-1"><?php echo htmlspecialchars($notification['message']); ?></p>
                                                <small class="text-muted">
                                                    <i class="fas fa-clock"></i> <?php echo date('M j, Y g:i A', strtotime($notification['created_at'])); ?>
                                                    <?php if ($notification['related_type']): ?>
                                                        | <i class="fas fa-link"></i> <?php echo ucfirst($notification['related_type']); ?>
                                                    <?php endif; ?>
                                                </small>
                                            </div>
                                        </div>
                                        <div class="flex-shrink-0">
                                            <?php if (!$notification['is_read']): ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="action" value="mark_read">
                                                <input type="hidden" name="notification_id" value="<?php echo $notification['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-check"></i> Mark Read
                                                </button>
                                            </form>
                                            <?php else: ?>
                                            <span class="text-muted">
                                                <i class="fas fa-check text-success"></i> Read
                                            </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Create Meeting Reminders Modal -->
    <div class="modal fade" id="createRemindersModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-bell"></i> Create Meeting Reminders</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>This will create reminder notifications for all meetings scheduled for tomorrow.</p>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> 
                        Both students and mentors will receive notifications about their upcoming meetings.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="action" value="create_meeting_reminders">
                        <button type="submit" class="btn btn-primary">Create Reminders</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Create KPI Alerts Modal -->
    <div class="modal fade" id="createKPIModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-exclamation-triangle"></i> Create KPI Drop Alerts</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <input type="hidden" name="action" value="create_kpi_alerts">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="kpi_threshold" class="form-label">KPI Threshold (%)</label>
                            <input type="number" class="form-control" id="kpi_threshold" name="kpi_threshold" 
                                   value="70" min="0" max="100" required>
                            <div class="form-text">Students with average KPI below this threshold will receive alerts.</div>
                        </div>
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle"></i> 
                            This will create alerts for both students and their mentors about low performance.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-warning">Create KPI Alerts</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Cleanup Modal -->
    <div class="modal fade" id="cleanupModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-trash"></i> Cleanup Old Notifications</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <input type="hidden" name="action" value="cleanup_old">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="cleanup_days" class="form-label">Delete notifications older than (days)</label>
                            <input type="number" class="form-control" id="cleanup_days" name="cleanup_days" 
                                   value="30" min="1" max="365" required>
                            <div class="form-text">This action cannot be undone.</div>
                        </div>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle"></i> 
                            This will permanently delete old notifications. Make sure you have backups if needed.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">Cleanup Notifications</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function filterNotifications(type) {
            const items = document.querySelectorAll('.notification-item');
            const buttons = document.querySelectorAll('.btn-group .btn');
            
            // Update button states
            buttons.forEach(btn => btn.classList.remove('active'));
            event.target.classList.add('active');
            
            // Filter items
            items.forEach(item => {
                if (type === 'all' || item.dataset.type === type) {
                    item.style.display = 'block';
                } else {
                    item.style.display = 'none';
                }
            });
        }

        // Auto-refresh every 30 seconds
        setInterval(() => {
            location.reload();
        }, 30000);
    </script>
</body>
</html>