<?php
if (!is_logged_in()) {
    header("Location: ../index.php");
    exit();
}

// Get system settings
$institute_name = get_system_setting($db, 'institute_name', 'Bangalore Institute of Technology');
$department_name = get_system_setting($db, 'department_name', 'Department of Information Science and Engineering');
$logo_file = get_system_setting($db, 'logo_file', '');

// Get notification count
$notification_count = get_unread_notifications_count($db, get_user_id());
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - ' : ''; ?>SMAPTS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <?php if (isset($extra_css)): ?>
        <?php foreach ($extra_css as $css): ?>
            <link href="<?php echo $css; ?>" rel="stylesheet">
        <?php endforeach; ?>
    <?php endif; ?>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <div class="institution-info d-flex align-items-center">
                        <?php if ($logo_file && file_exists("../assets/images/$logo_file")): ?>
                            <img src="../assets/images/<?php echo htmlspecialchars($logo_file); ?>" 
                                 alt="BIT Logo" class="me-3" style="height: 50px;">
                        <?php else: ?>
                            <i class="fas fa-graduation-cap fa-2x text-primary me-3"></i>
                        <?php endif; ?>
                        <div>
                            <h1><?php echo htmlspecialchars($institute_name); ?></h1>
                            <p><?php echo htmlspecialchars($department_name); ?></p>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="user-info justify-content-end">
                        <!-- Mobile menu toggle -->
                        <button class="btn btn-outline-primary d-md-none me-3" type="button" id="sidebarToggle">
                            <i class="fas fa-bars"></i>
                        </button>
                        
                        <!-- Notifications -->
                        <div class="dropdown me-3">
                            <button class="btn btn-outline-primary position-relative" type="button" 
                                    data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fas fa-bell"></i>
                                <?php if ($notification_count > 0): ?>
                                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                        <?php echo $notification_count; ?>
                                    </span>
                                <?php endif; ?>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end" style="width: 300px;">
                                <li><h6 class="dropdown-header">Notifications</h6></li>
                                <div id="notificationsList">
                                    <!-- Notifications will be loaded here -->
                                </div>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-center" href="#" onclick="markAllAsRead()">Mark all as read</a></li>
                            </ul>
                        </div>
                        
                        <!-- User menu -->
                        <div class="dropdown">
                            <button class="btn btn-primary dropdown-toggle" type="button" 
                                    data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fas fa-user me-2"></i><?php echo htmlspecialchars(get_user_name()); ?>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="profile.php">
                                    <i class="fas fa-user-circle me-2"></i>Profile
                                </a></li>
                                <li><a class="dropdown-item" href="settings.php">
                                    <i class="fas fa-cog me-2"></i>Settings
                                </a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="../logout.php">
                                    <i class="fas fa-sign-out-alt me-2"></i>Logout
                                </a></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar will be included by each page -->