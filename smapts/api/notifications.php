<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in
if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$user_id = get_user_id();

// Handle different request methods
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        handleGetNotifications($db, $user_id);
        break;
    case 'POST':
        handlePostNotifications($db, $user_id);
        break;
    default:
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
        break;
}

function handleGetNotifications($db, $user_id) {
    try {
        // Check if only count is requested
        if (isset($_GET['count_only']) && $_GET['count_only'] == '1') {
            $count = get_unread_notifications_count($db, $user_id);
            echo json_encode(['success' => true, 'count' => (int)$count]);
            return;
        }
        
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
        $offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
        $unread_only = isset($_GET['unread_only']) && $_GET['unread_only'] == '1';
        
        $where_clause = "WHERE user_id = :user_id";
        if ($unread_only) {
            $where_clause .= " AND is_read = 0";
        }
        
        $query = "
            SELECT notification_id, title, message, type, priority, is_read, 
                   related_id, related_type, created_at, read_at
            FROM notifications 
            $where_clause
            ORDER BY created_at DESC 
            LIMIT :limit OFFSET :offset
        ";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Add time_ago field
        foreach ($notifications as &$notification) {
            $notification['time_ago'] = get_time_ago($notification['created_at']);
        }
        
        echo json_encode([
            'success' => true,
            'notifications' => $notifications,
            'count' => count($notifications)
        ]);
        
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

function handlePostNotifications($db, $user_id) {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input || !isset($input['action'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid request data']);
            return;
        }
        
        switch ($input['action']) {
            case 'mark_read':
                markNotificationAsRead($db, $user_id, $input);
                break;
            case 'mark_all_read':
                markAllNotificationsAsRead($db, $user_id);
                break;
            case 'delete':
                deleteNotification($db, $user_id, $input);
                break;
            default:
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Invalid action']);
                break;
        }
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
    }
}

function markNotificationAsRead($db, $user_id, $input) {
    if (!isset($input['notification_id'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Notification ID required']);
        return;
    }
    
    $notification_id = (int)$input['notification_id'];
    
    $query = "UPDATE notifications SET is_read = 1, read_at = NOW() 
              WHERE notification_id = :notification_id AND user_id = :user_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':notification_id', $notification_id);
    $stmt->bindParam(':user_id', $user_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Notification marked as read']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update notification']);
    }
}

function markAllNotificationsAsRead($db, $user_id) {
    $query = "UPDATE notifications SET is_read = 1, read_at = NOW() 
              WHERE user_id = :user_id AND is_read = 0";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    
    if ($stmt->execute()) {
        $affected_rows = $stmt->rowCount();
        echo json_encode([
            'success' => true, 
            'message' => "Marked $affected_rows notifications as read",
            'affected_rows' => $affected_rows
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update notifications']);
    }
}

function deleteNotification($db, $user_id, $input) {
    if (!isset($input['notification_id'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Notification ID required']);
        return;
    }
    
    $notification_id = (int)$input['notification_id'];
    
    $query = "DELETE FROM notifications 
              WHERE notification_id = :notification_id AND user_id = :user_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':notification_id', $notification_id);
    $stmt->bindParam(':user_id', $user_id);
    
    if ($stmt->execute()) {
        if ($stmt->rowCount() > 0) {
            echo json_encode(['success' => true, 'message' => 'Notification deleted']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Notification not found']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to delete notification']);
    }
}
?>