<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!-- Sidebar -->
<nav class="col-md-3 col-lg-2 d-md-block sidebar collapse">
    <div class="position-sticky pt-3">
        <div class="text-center mb-4">
            <h5 class="text-white">Admin Panel</h5>
            <small class="text-white-50">Welcome, <?php echo htmlspecialchars(get_user_name()); ?></small>
        </div>
        
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>" href="dashboard.php">
                    <i class="fas fa-tachometer-alt"></i>
                    Dashboard
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo in_array($current_page, ['mentors.php', 'add_mentor.php', 'edit_mentor.php']) ? 'active' : ''; ?>" 
                   href="mentors.php">
                    <i class="fas fa-chalkboard-teacher"></i>
                    Mentors
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo in_array($current_page, ['students.php', 'add_student.php', 'edit_student.php']) ? 'active' : ''; ?>" 
                   href="students.php">
                    <i class="fas fa-user-graduate"></i>
                    Students
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page == 'allocations.php' ? 'active' : ''; ?>" href="allocations.php">
                    <i class="fas fa-users-cog"></i>
                    Mentor Allocation
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page == 'kpi_analytics.php' ? 'active' : ''; ?>" href="kpi_analytics.php">
                    <i class="fas fa-chart-line"></i>
                    KPI Analytics
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page == 'meetings.php' ? 'active' : ''; ?>" href="meetings.php">
                    <i class="fas fa-calendar-alt"></i>
                    Meetings
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page == 'reports.php' ? 'active' : ''; ?>" href="reports.php">
                    <i class="fas fa-file-alt"></i>
                    Reports
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page == 'notifications.php' ? 'active' : ''; ?>" href="notifications.php">
                    <i class="fas fa-bell"></i>
                    Notifications
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page == 'settings.php' ? 'active' : ''; ?>" href="settings.php">
                    <i class="fas fa-cog"></i>
                    System Settings
                </a>
            </li>
            
            <li class="nav-item mt-3">
                <hr class="text-white-50">
            </li>
            
            <li class="nav-item">
                <a class="nav-link" href="../logout.php">
                    <i class="fas fa-sign-out-alt"></i>
                    Logout
                </a>
            </li>
        </ul>
    </div>
</nav>