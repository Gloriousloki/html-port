<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/allocation_engine.php';

// Check if user is logged in
if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Check if student_id is provided
if (!isset($_GET['student_id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Student ID required']);
    exit();
}

$student_id = (int)$_GET['student_id'];
$allocation_engine = new AllocationEngine($db);

try {
    $result = $allocation_engine->getAllocationSuggestions($student_id, 5);
    
    header('Content-Type: application/json');
    echo json_encode($result);
    
} catch(Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
?>