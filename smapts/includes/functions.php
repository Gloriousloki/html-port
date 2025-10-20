<?php
/**
 * Common Functions for SMAPTS
 * Bangalore Institute of Technology
 */

// Security functions
function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function generate_csrf_token() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Authentication functions
function is_logged_in() {
    return isset($_SESSION['user_id']) && isset($_SESSION['role']);
}

function require_login() {
    if (!is_logged_in()) {
        header("Location: ../index.php");
        exit();
    }
}

function require_role($required_role) {
    require_login();
    if ($_SESSION['role'] !== $required_role) {
        header("Location: ../unauthorized.php");
        exit();
    }
}

function get_user_role() {
    return isset($_SESSION['role']) ? $_SESSION['role'] : null;
}

function get_user_id() {
    return isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
}

function get_user_name() {
    return isset($_SESSION['user_name']) ? $_SESSION['user_name'] : null;
}

// File upload functions
function upload_file($file, $upload_dir, $allowed_types = [], $max_size = 5242880) {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'File upload error'];
    }
    
    if ($file['size'] > $max_size) {
        return ['success' => false, 'message' => 'File size too large'];
    }
    
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if (!empty($allowed_types) && !in_array($file_extension, $allowed_types)) {
        return ['success' => false, 'message' => 'File type not allowed'];
    }
    
    $filename = uniqid() . '.' . $file_extension;
    $filepath = $upload_dir . '/' . $filename;
    
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return ['success' => true, 'filename' => $filename, 'filepath' => $filepath];
    } else {
        return ['success' => false, 'message' => 'Failed to move uploaded file'];
    }
}

// KPI calculation functions
function calculate_kpi_status($value, $red_threshold = 50, $yellow_threshold = 75) {
    if ($value >= $yellow_threshold) {
        return ['status' => 'success', 'color' => 'green', 'text' => 'Good'];
    } elseif ($value >= $red_threshold) {
        return ['status' => 'warning', 'color' => 'yellow', 'text' => 'Average'];
    } else {
        return ['status' => 'danger', 'color' => 'red', 'text' => 'Needs Attention'];
    }
}

function get_kpi_color_class($value, $red_threshold = 50, $yellow_threshold = 75) {
    $status = calculate_kpi_status($value, $red_threshold, $yellow_threshold);
    return 'text-' . $status['status'];
}

// Date and time functions
function format_date($date, $format = 'd-m-Y') {
    return date($format, strtotime($date));
}

function format_datetime($datetime, $format = 'd-m-Y H:i') {
    return date($format, strtotime($datetime));
}

function get_time_ago($datetime) {
    $time = time() - strtotime($datetime);
    
    if ($time < 60) return 'just now';
    if ($time < 3600) return floor($time/60) . ' minutes ago';
    if ($time < 86400) return floor($time/3600) . ' hours ago';
    if ($time < 2592000) return floor($time/86400) . ' days ago';
    if ($time < 31104000) return floor($time/2592000) . ' months ago';
    return floor($time/31104000) . ' years ago';
}

// Notification functions
function create_notification($db, $user_id, $title, $message, $type = 'general', $priority = 'medium', $related_id = null, $related_type = null) {
    try {
        $query = "INSERT INTO notifications (user_id, title, message, type, priority, related_id, related_type) 
                  VALUES (:user_id, :title, :message, :type, :priority, :related_id, :related_type)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':title', $title);
        $stmt->bindParam(':message', $message);
        $stmt->bindParam(':type', $type);
        $stmt->bindParam(':priority', $priority);
        $stmt->bindParam(':related_id', $related_id);
        $stmt->bindParam(':related_type', $related_type);
        
        return $stmt->execute();
    } catch(PDOException $e) {
        return false;
    }
}

function get_unread_notifications_count($db, $user_id) {
    try {
        $query = "SELECT COUNT(*) as count FROM notifications WHERE user_id = :user_id AND is_read = 0";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['count'];
    } catch(PDOException $e) {
        return 0;
    }
}

// Export functions
function export_to_csv($data, $filename, $headers = []) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    
    if (!empty($headers)) {
        fputcsv($output, $headers);
    }
    
    foreach ($data as $row) {
        fputcsv($output, $row);
    }
    
    fclose($output);
}

// Validation functions
function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function validate_phone($phone) {
    return preg_match('/^[0-9]{10}$/', $phone);
}

function validate_roll_no($roll_no) {
    return preg_match('/^[0-9]{2}[A-Z]{2}[0-9]{3}$/', $roll_no);
}

// System settings functions
function get_system_setting($db, $key, $default = '') {
    try {
        $query = "SELECT setting_value FROM system_settings WHERE setting_key = :key";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':key', $key);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ? $result['setting_value'] : $default;
    } catch(PDOException $e) {
        return $default;
    }
}

function update_system_setting($db, $key, $value, $user_id) {
    try {
        $query = "INSERT INTO system_settings (setting_key, setting_value, updated_by) 
                  VALUES (:key, :value, :user_id)
                  ON DUPLICATE KEY UPDATE 
                  setting_value = :value2, updated_by = :user_id2, updated_at = CURRENT_TIMESTAMP";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':key', $key);
        $stmt->bindParam(':value', $value);
        $stmt->bindParam(':value2', $value);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':user_id2', $user_id);
        return $stmt->execute();
    } catch(PDOException $e) {
        return false;
    }
}

// Debug function
function debug_log($message, $data = null) {
    if (defined('DEBUG') && DEBUG) {
        error_log("SMAPTS DEBUG: " . $message . ($data ? " - " . print_r($data, true) : ""));
    }
}

// Password hashing
function hash_password($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

function verify_password($password, $hash) {
    return password_verify($password, $hash);
}
?>