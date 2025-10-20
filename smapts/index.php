<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

// Redirect if already logged in
if (is_logged_in()) {
    $redirect_url = '';
    switch($_SESSION['role']) {
        case 'admin':
            $redirect_url = 'admin/dashboard.php';
            break;
        case 'mentor':
            $redirect_url = 'mentor/dashboard.php';
            break;
        case 'student':
            $redirect_url = 'student/dashboard.php';
            break;
    }
    if ($redirect_url) {
        header("Location: $redirect_url");
        exit();
    }
}

$error_message = '';
$success_message = '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    if (!verify_csrf_token($_POST['csrf_token'])) {
        $error_message = 'Invalid security token';
    } else {
        $username = sanitize_input($_POST['username']);
        $password = $_POST['password'];
        
        if (empty($username) || empty($password)) {
            $error_message = 'Please enter both username and password';
        } else {
            $auth = new Auth($db);
            $result = $auth->login($username, $password);
            
            if ($result['success']) {
                header("Location: " . $result['redirect']);
                exit();
            } else {
                $error_message = $result['message'];
            }
        }
    }
}

// Get system settings
$institute_name = get_system_setting($db, 'institute_name', 'Bangalore Institute of Technology');
$department_name = get_system_setting($db, 'department_name', 'Department of Information Science and Engineering');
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
<body class="login-page">
    <div class="container-fluid">
        <div class="row min-vh-100">
            <!-- Left side - Institution Info -->
            <div class="col-lg-7 d-flex align-items-center justify-content-center bg-primary text-white">
                <div class="text-center p-5">
                    <div class="mb-4">
                        <i class="fas fa-graduation-cap fa-5x mb-3"></i>
                        <h1 class="display-4 fw-bold">SMAPTS</h1>
                        <p class="lead">Smart Mentorship and Academic Performance Tracking System</p>
                    </div>
                    
                    <div class="institution-header">
                        <h2 class="h3 mb-2"><?php echo htmlspecialchars($institute_name); ?></h2>
                        <p class="mb-4"><?php echo htmlspecialchars($department_name); ?></p>
                    </div>
                    
                    <div class="features">
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <i class="fas fa-users fa-2x mb-2"></i>
                                <h5>Mentor Management</h5>
                                <p class="small">Efficient allocation and tracking</p>
                            </div>
                            <div class="col-md-4 mb-3">
                                <i class="fas fa-chart-line fa-2x mb-2"></i>
                                <h5>Performance Analytics</h5>
                                <p class="small">Real-time KPI monitoring</p>
                            </div>
                            <div class="col-md-4 mb-3">
                                <i class="fas fa-bell fa-2x mb-2"></i>
                                <h5>Smart Notifications</h5>
                                <p class="small">Automated reminders & alerts</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Right side - Login Form -->
            <div class="col-lg-5 d-flex align-items-center justify-content-center">
                <div class="login-form-container p-4">
                    <div class="text-center mb-4">
                        <h2 class="h3 text-primary">Welcome Back</h2>
                        <p class="text-muted">Please sign in to your account</p>
                    </div>
                    
                    <?php if ($error_message): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <?php echo htmlspecialchars($error_message); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($success_message): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i>
                            <?php echo htmlspecialchars($success_message); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="" class="needs-validation" novalidate>
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        
                        <div class="mb-3">
                            <label for="username" class="form-label">Username or Email</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-user"></i></span>
                                <input type="text" class="form-control" id="username" name="username" 
                                       value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                                       required>
                                <div class="invalid-feedback">
                                    Please enter your username or email.
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                <input type="password" class="form-control" id="password" name="password" required>
                                <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <div class="invalid-feedback">
                                    Please enter your password.
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="remember">
                            <label class="form-check-label" for="remember">
                                Remember me
                            </label>
                        </div>
                        
                        <button type="submit" name="login" class="btn btn-primary w-100 mb-3">
                            <i class="fas fa-sign-in-alt me-2"></i>Sign In
                        </button>
                    </form>
                    
                    <div class="text-center">
                        <a href="#" class="text-decoration-none" data-bs-toggle="modal" data-bs-target="#forgotPasswordModal">
                            Forgot your password?
                        </a>
                    </div>
                    
                    <hr class="my-4">
                    
                    <div class="demo-accounts">
                        <h6 class="text-center text-muted mb-3">Demo Accounts</h6>
                        <div class="row text-center">
                            <div class="col-4">
                                <small class="text-muted d-block">Admin</small>
                                <code class="small">admin</code>
                            </div>
                            <div class="col-4">
                                <small class="text-muted d-block">Mentor</small>
                                <code class="small">mentor1</code>
                            </div>
                            <div class="col-4">
                                <small class="text-muted d-block">Student</small>
                                <code class="small">student1</code>
                            </div>
                        </div>
                        <p class="text-center small text-muted mt-2">Password: <code>password123</code></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Forgot Password Modal -->
    <div class="modal fade" id="forgotPasswordModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Reset Password</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Please contact your system administrator to reset your password.</p>
                    <p><strong>Admin Email:</strong> admin@bit.edu.in</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Footer -->
    <footer class="fixed-bottom bg-light text-center py-2">
        <small class="text-muted">© 2025 Bangalore Institute of Technology – Smart Mentorship Portal</small>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Form validation
        (function() {
            'use strict';
            window.addEventListener('load', function() {
                var forms = document.getElementsByClassName('needs-validation');
                var validation = Array.prototype.filter.call(forms, function(form) {
                    form.addEventListener('submit', function(event) {
                        if (form.checkValidity() === false) {
                            event.preventDefault();
                            event.stopPropagation();
                        }
                        form.classList.add('was-validated');
                    }, false);
                });
            }, false);
        })();
        
        // Toggle password visibility
        document.getElementById('togglePassword').addEventListener('click', function() {
            const password = document.getElementById('password');
            const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
            password.setAttribute('type', type);
            
            const icon = this.querySelector('i');
            icon.classList.toggle('fa-eye');
            icon.classList.toggle('fa-eye-slash');
        });
    </script>
</body>
</html>