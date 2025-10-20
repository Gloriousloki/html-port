<?php
/**
 * SMAPTS Setup Script
 * Run this script to set up the database and initial configuration
 */

// Check if setup is already completed
if (file_exists('config/setup_complete.flag')) {
    die('Setup has already been completed. Delete config/setup_complete.flag to run setup again.');
}

// Check PHP version
if (version_compare(PHP_VERSION, '7.4.0', '<')) {
    die('PHP 7.4 or higher is required. Current version: ' . PHP_VERSION);
}

// Check required extensions
$required_extensions = ['pdo', 'pdo_mysql', 'gd', 'fileinfo', 'openssl'];
$missing_extensions = [];

foreach ($required_extensions as $ext) {
    if (!extension_loaded($ext)) {
        $missing_extensions[] = $ext;
    }
}

if (!empty($missing_extensions)) {
    die('Missing required PHP extensions: ' . implode(', ', $missing_extensions));
}

$setup_complete = false;
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db_host = $_POST['db_host'] ?? 'localhost';
    $db_name = $_POST['db_name'] ?? 'smapts_db';
    $db_user = $_POST['db_user'] ?? '';
    $db_pass = $_POST['db_pass'] ?? '';
    $admin_email = $_POST['admin_email'] ?? 'admin@smapts.bit.edu';
    $admin_password = $_POST['admin_password'] ?? '';
    $institute_name = $_POST['institute_name'] ?? 'Bangalore Institute of Technology';
    $department_name = $_POST['department_name'] ?? 'Department of Information Science and Engineering';
    
    try {
        // Test database connection
        $pdo = new PDO("mysql:host=$db_host", $db_user, $db_pass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Create database if it doesn't exist
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db_name`");
        $pdo->exec("USE `$db_name`");
        
        // Read and execute schema
        $schema = file_get_contents('database/schema.sql');
        $statements = explode(';', $schema);
        
        foreach ($statements as $statement) {
            $statement = trim($statement);
            if (!empty($statement)) {
                $pdo->exec($statement);
            }
        }
        
        // Update admin user
        $hashed_password = password_hash($admin_password, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE users SET email = ?, password = ? WHERE role = 'admin'")
            ->execute([$admin_email, $hashed_password]);
        
        // Update system settings
        $pdo->prepare("UPDATE system_settings SET setting_value = ? WHERE setting_key = 'institute_name'")
            ->execute([$institute_name]);
        $pdo->prepare("UPDATE system_settings SET setting_value = ? WHERE setting_key = 'department_name'")
            ->execute([$department_name]);
        
        // Create database configuration file
        $config_content = "<?php
// Database configuration
define('DB_HOST', '$db_host');
define('DB_USER', '$db_user');
define('DB_PASS', '$db_pass');
define('DB_NAME', '$db_name');

class Database {
    private \$connection;
    
    public function __construct() {
        \$this->connect();
    }
    
    private function connect() {
        try {
            \$this->connection = new PDO(
                \"mysql:host=\" . DB_HOST . \";dbname=\" . DB_NAME . \";charset=utf8mb4\",
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
        } catch (PDOException \$e) {
            die(\"Database connection failed: \" . \$e->getMessage());
        }
    }
    
    public function getConnection() {
        return \$this->connection;
    }
    
    public function query(\$sql, \$params = []) {
        try {
            \$stmt = \$this->connection->prepare(\$sql);
            \$stmt->execute(\$params);
            return \$stmt;
        } catch (PDOException \$e) {
            error_log(\"Database query error: \" . \$e->getMessage());
            throw \$e;
        }
    }
    
    public function fetchAll(\$sql, \$params = []) {
        \$stmt = \$this->query(\$sql, \$params);
        return \$stmt->fetchAll();
    }
    
    public function fetchOne(\$sql, \$params = []) {
        \$stmt = \$this->query(\$sql, \$params);
        return \$stmt->fetch();
    }
    
    public function lastInsertId() {
        return \$this->connection->lastInsertId();
    }
}

// Create global database instance
\$db = new Database();
?>";
        
        file_put_contents('config/database.php', $config_content);
        
        // Create upload directories
        $upload_dirs = ['uploads', 'uploads/profiles', 'uploads/resumes', 'uploads/documents', 'uploads/temp'];
        foreach ($upload_dirs as $dir) {
            if (!file_exists($dir)) {
                mkdir($dir, 0755, true);
            }
        }
        
        // Create .htaccess for uploads directory
        $htaccess_content = "Options -Indexes
<Files \"*\">
    Order Deny,Allow
    Deny from all
</Files>";
        file_put_contents('uploads/.htaccess', $htaccess_content);
        
        // Mark setup as complete
        file_put_contents('config/setup_complete.flag', date('Y-m-d H:i:s'));
        
        $setup_complete = true;
        
    } catch (Exception $e) {
        $error_message = 'Setup failed: ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SMAPTS Setup</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; }
        .setup-container { max-width: 800px; margin: 50px auto; }
        .step { margin-bottom: 30px; }
        .step-number { 
            background: #0d6efd; 
            color: white; 
            border-radius: 50%; 
            width: 30px; 
            height: 30px; 
            display: inline-flex; 
            align-items: center; 
            justify-content: center; 
            margin-right: 10px; 
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="setup-container">
            <div class="card">
                <div class="card-header bg-primary text-white text-center">
                    <h2><i class="fas fa-graduation-cap"></i> SMAPTS Setup</h2>
                    <p class="mb-0">Smart Mentorship and Academic Performance Tracking System</p>
                </div>
                <div class="card-body">
                    <?php if ($setup_complete): ?>
                        <div class="alert alert-success text-center">
                            <h4><i class="fas fa-check-circle"></i> Setup Completed Successfully!</h4>
                            <p>Your SMAPTS system has been configured and is ready to use.</p>
                            <div class="mt-4">
                                <a href="index.php" class="btn btn-primary btn-lg">
                                    <i class="fas fa-sign-in-alt"></i> Go to Login Page
                                </a>
                            </div>
                            <div class="mt-3">
                                <h6>Default Login Credentials:</h6>
                                <p><strong>Email:</strong> <?php echo htmlspecialchars($admin_email); ?><br>
                                <strong>Password:</strong> <?php echo htmlspecialchars($admin_password); ?><br>
                                <strong>Role:</strong> Administrator</p>
                            </div>
                        </div>
                    <?php else: ?>
                        <?php if ($error_message): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error_message); ?>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST">
                            <div class="step">
                                <h5><span class="step-number">1</span>Database Configuration</h5>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="db_host" class="form-label">Database Host</label>
                                            <input type="text" class="form-control" id="db_host" name="db_host" 
                                                   value="localhost" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="db_name" class="form-label">Database Name</label>
                                            <input type="text" class="form-control" id="db_name" name="db_name" 
                                                   value="smapts_db" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="db_user" class="form-label">Database Username</label>
                                            <input type="text" class="form-control" id="db_user" name="db_user" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="db_pass" class="form-label">Database Password</label>
                                            <input type="password" class="form-control" id="db_pass" name="db_pass">
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="step">
                                <h5><span class="step-number">2</span>Administrator Account</h5>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="admin_email" class="form-label">Admin Email</label>
                                            <input type="email" class="form-control" id="admin_email" name="admin_email" 
                                                   value="admin@smapts.bit.edu" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="admin_password" class="form-label">Admin Password</label>
                                            <input type="password" class="form-control" id="admin_password" name="admin_password" 
                                                   minlength="6" required>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="step">
                                <h5><span class="step-number">3</span>Institution Information</h5>
                                <div class="mb-3">
                                    <label for="institute_name" class="form-label">Institute Name</label>
                                    <input type="text" class="form-control" id="institute_name" name="institute_name" 
                                           value="Bangalore Institute of Technology" required>
                                </div>
                                <div class="mb-3">
                                    <label for="department_name" class="form-label">Department Name</label>
                                    <input type="text" class="form-control" id="department_name" name="department_name" 
                                           value="Department of Information Science and Engineering" required>
                                </div>
                            </div>
                            
                            <div class="text-center">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-cog"></i> Complete Setup
                                </button>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if (!$setup_complete): ?>
            <div class="card mt-4">
                <div class="card-header">
                    <h5><i class="fas fa-info-circle"></i> System Requirements</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6>PHP Requirements:</h6>
                            <ul class="list-unstyled">
                                <li><i class="fas fa-<?php echo version_compare(PHP_VERSION, '7.4.0', '>=') ? 'check text-success' : 'times text-danger'; ?>"></i> PHP 7.4+ (Current: <?php echo PHP_VERSION; ?>)</li>
                                <li><i class="fas fa-<?php echo extension_loaded('pdo') ? 'check text-success' : 'times text-danger'; ?>"></i> PDO Extension</li>
                                <li><i class="fas fa-<?php echo extension_loaded('pdo_mysql') ? 'check text-success' : 'times text-danger'; ?>"></i> PDO MySQL Extension</li>
                                <li><i class="fas fa-<?php echo extension_loaded('gd') ? 'check text-success' : 'times text-danger'; ?>"></i> GD Extension</li>
                                <li><i class="fas fa-<?php echo extension_loaded('fileinfo') ? 'check text-success' : 'times text-danger'; ?>"></i> Fileinfo Extension</li>
                                <li><i class="fas fa-<?php echo extension_loaded('openssl') ? 'check text-success' : 'times text-danger'; ?>"></i> OpenSSL Extension</li>
                            </ul>
                        </div>
                        <div class="col-md-6">
                            <h6>Directory Permissions:</h6>
                            <ul class="list-unstyled">
                                <li><i class="fas fa-<?php echo is_writable('.') ? 'check text-success' : 'times text-danger'; ?>"></i> Project Directory Writable</li>
                                <li><i class="fas fa-<?php echo is_writable('config') ? 'check text-success' : 'times text-danger'; ?>"></i> Config Directory Writable</li>
                                <li><i class="fas fa-<?php echo is_writable('uploads') || mkdir('uploads', 0755, true) ? 'check text-success' : 'times text-danger'; ?>"></i> Uploads Directory</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>