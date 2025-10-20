<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!-- Sidebar -->
<nav class="col-md-3 col-lg-2 d-md-block sidebar collapse">
    <div class="position-sticky pt-3">
        <div class="text-center mb-4">
            <h5 class="text-white">Mentor Panel</h5>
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
                <a class="nav-link <?php echo in_array($current_page, ['mentees.php', 'view_mentee.php']) ? 'active' : ''; ?>" 
                   href="mentees.php">
                    <i class="fas fa-user-graduate"></i>
                    My Mentees
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo in_array($current_page, ['meetings.php', 'add_meeting.php', 'view_meeting.php']) ? 'active' : ''; ?>" 
                   href="meetings.php">
                    <i class="fas fa-calendar-alt"></i>
                    Meetings
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page == 'kpi_tracking.php' ? 'active' : ''; ?>" href="kpi_tracking.php">
                    <i class="fas fa-chart-line"></i>
                    KPI Tracking
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page == 'feedback.php' ? 'active' : ''; ?>" href="feedback.php">
                    <i class="fas fa-comments"></i>
                    Feedback & Notes
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page == 'schedule.php' ? 'active' : ''; ?>" href="schedule.php">
                    <i class="fas fa-clock"></i>
                    Schedule
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page == 'reports.php' ? 'active' : ''; ?>" href="reports.php">
                    <i class="fas fa-file-alt"></i>
                    Reports
                </a>
            </li>
            
            <li class="nav-item mt-3">
                <hr class="text-white-50">
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page == 'profile.php' ? 'active' : ''; ?>" href="profile.php">
                    <i class="fas fa-user-circle"></i>
                    My Profile
                </a>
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