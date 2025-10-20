<?php
require_once '../config/database.php';

class NotificationSystem {
    private $db;
    
    public function __construct() {
        global $db;
        $this->db = $db;
    }
    
    /**
     * Create a new notification
     */
    public function createNotification($user_id, $title, $message, $type = 'info', $related_id = null, $related_type = null) {
        try {
            $this->db->query("
                INSERT INTO notifications (user_id, title, message, type, related_id, related_type) 
                VALUES (?, ?, ?, ?, ?, ?)
            ", [$user_id, $title, $message, $type, $related_id, $related_type]);
            
            return $this->db->lastInsertId();
        } catch (Exception $e) {
            error_log("Error creating notification: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get notifications for a user
     */
    public function getNotifications($user_id, $limit = 10, $unread_only = false) {
        $sql = "
            SELECT * FROM notifications 
            WHERE user_id = ?
        ";
        $params = [$user_id];
        
        if ($unread_only) {
            $sql .= " AND is_read = 0";
        }
        
        $sql .= " ORDER BY created_at DESC";
        
        if ($limit) {
            $sql .= " LIMIT ?";
            $params[] = $limit;
        }
        
        return $this->db->fetchAll($sql, $params);
    }
    
    /**
     * Mark notification as read
     */
    public function markAsRead($notification_id, $user_id) {
        try {
            $this->db->query("
                UPDATE notifications 
                SET is_read = 1 
                WHERE id = ? AND user_id = ?
            ", [$notification_id, $user_id]);
            
            return true;
        } catch (Exception $e) {
            error_log("Error marking notification as read: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Mark all notifications as read for a user
     */
    public function markAllAsRead($user_id) {
        try {
            $this->db->query("
                UPDATE notifications 
                SET is_read = 1 
                WHERE user_id = ? AND is_read = 0
            ", [$user_id]);
            
            return true;
        } catch (Exception $e) {
            error_log("Error marking all notifications as read: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get unread notification count
     */
    public function getUnreadCount($user_id) {
        $result = $this->db->fetchOne("
            SELECT COUNT(*) as count 
            FROM notifications 
            WHERE user_id = ? AND is_read = 0
        ", [$user_id]);
        
        return $result['count'];
    }
    
    /**
     * Delete old notifications (older than specified days)
     */
    public function cleanupOldNotifications($days = 30) {
        try {
            $this->db->query("
                DELETE FROM notifications 
                WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)
            ", [$days]);
            
            return true;
        } catch (Exception $e) {
            error_log("Error cleaning up old notifications: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Create meeting reminder notifications
     */
    public function createMeetingReminders() {
        try {
            // Get meetings scheduled for tomorrow
            $tomorrow_meetings = $this->db->fetchAll("
                SELECT m.*, s.roll_no, u1.name as student_name, u1.id as student_user_id,
                       u2.name as mentor_name, u2.id as mentor_user_id
                FROM meetings m
                JOIN students s ON m.student_id = s.id
                JOIN users u1 ON s.user_id = u1.id
                JOIN mentors m2 ON m.mentor_id = m2.id
                JOIN users u2 ON m2.user_id = u2.id
                WHERE m.status = 'scheduled' 
                AND m.meeting_date = DATE_ADD(CURDATE(), INTERVAL 1 DAY)
            ");
            
            $reminders_created = 0;
            
            foreach ($tomorrow_meetings as $meeting) {
                // Notify student
                $this->createNotification(
                    $meeting['student_user_id'],
                    'Meeting Reminder',
                    "You have a meeting scheduled tomorrow at " . date('g:i A', strtotime($meeting['meeting_time'])) . " with " . $meeting['mentor_name'] . ". Purpose: " . $meeting['purpose'],
                    'info',
                    $meeting['id'],
                    'meeting'
                );
                
                // Notify mentor
                $this->createNotification(
                    $meeting['mentor_user_id'],
                    'Meeting Reminder',
                    "You have a meeting scheduled tomorrow at " . date('g:i A', strtotime($meeting['meeting_time'])) . " with " . $meeting['student_name'] . " (" . $meeting['roll_no'] . "). Purpose: " . $meeting['purpose'],
                    'info',
                    $meeting['id'],
                    'meeting'
                );
                
                $reminders_created += 2;
            }
            
            return $reminders_created;
        } catch (Exception $e) {
            error_log("Error creating meeting reminders: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Create KPI drop alerts
     */
    public function createKPIDropAlerts($threshold = 70) {
        try {
            // Get students with KPI below threshold
            $low_kpi_students = $this->db->fetchAll("
                SELECT 
                    s.id,
                    s.roll_no,
                    u.name as student_name,
                    u.id as student_user_id,
                    m.id as mentor_id,
                    u2.name as mentor_name,
                    u2.id as mentor_user_id,
                    AVG(km.metric_value) as avg_kpi
                FROM students s
                JOIN users u ON s.user_id = u.id
                JOIN allocations a ON s.id = a.student_id AND a.status = 'active'
                JOIN mentors m ON a.mentor_id = m.id
                JOIN users u2 ON m.user_id = u2.id
                LEFT JOIN kpi_metrics km ON s.id = km.student_id
                WHERE u.is_active = 1
                GROUP BY s.id, s.roll_no, u.name, u.id, m.id, u2.name, u2.id
                HAVING avg_kpi < ?
            ", [$threshold]);
            
            $alerts_created = 0;
            
            foreach ($low_kpi_students as $student) {
                // Notify mentor
                $this->createNotification(
                    $student['mentor_user_id'],
                    'KPI Alert',
                    "Student " . $student['student_name'] . " (" . $student['roll_no'] . ") has an average KPI of " . number_format($student['avg_kpi'], 1) . "%, which is below the threshold of " . $threshold . "%.",
                    'warning',
                    $student['id'],
                    'student'
                );
                
                // Notify student
                $this->createNotification(
                    $student['student_user_id'],
                    'Performance Alert',
                    "Your current average KPI is " . number_format($student['avg_kpi'], 1) . "%, which is below the expected threshold. Please focus on improving your performance.",
                    'warning',
                    $student['id'],
                    'kpi'
                );
                
                $alerts_created += 2;
            }
            
            return $alerts_created;
        } catch (Exception $e) {
            error_log("Error creating KPI drop alerts: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Create allocation notifications
     */
    public function createAllocationNotification($student_user_id, $mentor_name) {
        return $this->createNotification(
            $student_user_id,
            'Mentor Assigned',
            "You have been assigned to " . $mentor_name . " as your mentor. You can now schedule meetings and receive guidance.",
            'success',
            null,
            'allocation'
        );
    }
    
    /**
     * Create feedback notifications
     */
    public function createFeedbackNotification($student_user_id, $mentor_name, $feedback_type) {
        return $this->createNotification(
            $student_user_id,
            'New Feedback Received',
            "You have received new " . strtolower($feedback_type) . " feedback from " . $mentor_name . ". Please check your dashboard for details.",
            'info',
            null,
            'feedback'
        );
    }
}

// Create global notification system instance
$notificationSystem = new NotificationSystem();
?>