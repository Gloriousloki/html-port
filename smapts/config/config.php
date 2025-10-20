<?php
/**
 * Application Configuration
 * SMAPTS - Smart Mentorship and Academic Performance Tracking System
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Define base paths
define('BASE_PATH', dirname(__DIR__));
define('UPLOAD_PATH', BASE_PATH . '/assets/uploads/');
define('PHOTO_PATH', UPLOAD_PATH . 'photos/');
define('RESUME_PATH', UPLOAD_PATH . 'resumes/');

// Application settings
define('INSTITUTE_NAME', 'Bangalore Institute of Technology');
define('DEPARTMENT_NAME', 'Department of Information Science and Engineering');
define('APP_NAME', 'Smart Mentorship and Academic Performance Tracking System');
define('APP_SHORT_NAME', 'SMAPTS');
define('YEAR', '2025');

// File upload settings
define('MAX_PHOTO_SIZE', 2097152); // 2MB
define('MAX_RESUME_SIZE', 5242880); // 5MB
define('ALLOWED_PHOTO_TYPES', ['image/jpeg', 'image/jpg', 'image/png']);
define('ALLOWED_RESUME_TYPES', ['application/pdf']);

// KPI Thresholds
define('KPI_THRESHOLD_RED', 50);
define('KPI_THRESHOLD_YELLOW', 75);

// Pagination
define('RECORDS_PER_PAGE', 10);

// Include database configuration
require_once 'database.php';

// Helper function to check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['role']);
}

// Helper function to check user role
function hasRole($role) {
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

// Helper function to redirect
function redirect($url) {
    header("Location: " . $url);
    exit();
}

// Helper function to sanitize input
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

// Helper function to get KPI status color
function getKPIStatus($percentage) {
    if ($percentage < KPI_THRESHOLD_RED) {
        return 'danger';
    } elseif ($percentage < KPI_THRESHOLD_YELLOW) {
        return 'warning';
    } else {
        return 'success';
    }
}

// Helper function to format date
function formatDate($date) {
    return date('d-M-Y', strtotime($date));
}

// Helper function to format datetime
function formatDateTime($datetime) {
    return date('d-M-Y h:i A', strtotime($datetime));
}
?>
