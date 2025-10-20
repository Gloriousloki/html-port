<?php
session_start();
require_once 'config/database.php';
require_once 'includes/auth.php';

// Redirect if already logged in
if (isLoggedIn()) {
    $user = getCurrentUser();
    switch ($user['role']) {
        case 'admin':
            header('Location: admin/dashboard.php');
            break;
        case 'mentor':
            header('Location: mentor/dashboard.php');
            break;
        case 'student':
            header('Location: student/dashboard.php');
            break;
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SMAPTS - Smart Mentorship and Academic Performance Tracking System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Header -->
    <header class="bg-primary text-white py-3">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-2">
                    <img src="assets/images/bit-logo.png" alt="BIT Logo" class="img-fluid" style="max-height: 60px;">
                </div>
                <div class="col-md-8 text-center">
                    <h4 class="mb-0">BANGALORE INSTITUTE OF TECHNOLOGY</h4>
                    <p class="mb-0">DEPARTMENT OF INFORMATION SCIENCE AND ENGINEERING</p>
                    <h5 class="mb-0 mt-2">🎓 Smart Mentorship and Academic Performance Tracking System</h5>
                </div>
                <div class="col-md-2"></div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card shadow-lg">
                    <div class="card-header bg-primary text-white text-center">
                        <h3><i class="fas fa-graduation-cap"></i> Welcome to SMAPTS</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="login-section">
                                    <h5 class="text-center mb-4">Login to Your Account</h5>
                                    <?php if (isset($_SESSION['error'])): ?>
                                        <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
                                    <?php endif; ?>
                                    <?php if (isset($_SESSION['success'])): ?>
                                        <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
                                    <?php endif; ?>
                                    
                                    <form action="includes/login.php" method="POST">
                                        <div class="mb-3">
                                            <label for="email" class="form-label">Email Address</label>
                                            <input type="email" class="form-control" id="email" name="email" required>
                                        </div>
                                        <div class="mb-3">
                                            <label for="password" class="form-label">Password</label>
                                            <input type="password" class="form-control" id="password" name="password" required>
                                        </div>
                                        <div class="mb-3">
                                            <label for="role" class="form-label">Login As</label>
                                            <select class="form-select" id="role" name="role" required>
                                                <option value="">Select Role</option>
                                                <option value="admin">Administrator</option>
                                                <option value="mentor">Faculty Mentor</option>
                                                <option value="student">Student</option>
                                            </select>
                                        </div>
                                        <button type="submit" class="btn btn-primary w-100">
                                            <i class="fas fa-sign-in-alt"></i> Login
                                        </button>
                                    </form>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="info-section">
                                    <h5 class="text-center mb-4">System Features</h5>
                                    <div class="feature-list">
                                        <div class="feature-item mb-3">
                                            <i class="fas fa-users text-primary"></i>
                                            <span>Multi-role Access Control</span>
                                        </div>
                                        <div class="feature-item mb-3">
                                            <i class="fas fa-chart-line text-success"></i>
                                            <span>KPI Analytics Dashboard</span>
                                        </div>
                                        <div class="feature-item mb-3">
                                            <i class="fas fa-user-graduate text-info"></i>
                                            <span>Student Bio-data Management</span>
                                        </div>
                                        <div class="feature-item mb-3">
                                            <i class="fas fa-cogs text-warning"></i>
                                            <span>Rule-based Mentor Allocation</span>
                                        </div>
                                        <div class="feature-item mb-3">
                                            <i class="fas fa-bell text-danger"></i>
                                            <span>Notifications & Reminders</span>
                                        </div>
                                        <div class="feature-item mb-3">
                                            <i class="fas fa-mobile-alt text-secondary"></i>
                                            <span>Mobile-friendly Interface</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-white text-center py-3 mt-5">
        <p class="mb-0">© 2025 Bangalore Institute of Technology – Smart Mentorship Portal</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>