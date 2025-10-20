<?php
/**
 * Authentication Handler
 * SMAPTS - Smart Mentorship and Academic Performance Tracking System
 */

require_once '../config/config.php';

class Auth {
    private $conn;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    public function login($username, $password) {
        try {
            $query = "SELECT u.*, 
                      CASE 
                          WHEN u.role = 'mentor' THEN m.mentor_id
                          WHEN u.role = 'student' THEN s.student_id
                          ELSE NULL
                      END as role_id,
                      CASE 
                          WHEN u.role = 'mentor' THEN m.name
                          WHEN u.role = 'student' THEN s.name
                          ELSE 'Administrator'
                      END as full_name
                      FROM users u
                      LEFT JOIN mentors m ON u.user_id = m.user_id
                      LEFT JOIN students s ON u.user_id = s.user_id
                      WHERE u.username = :username AND u.is_active = 1";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':username', $username);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $user = $stmt->fetch();
                
                if (password_verify($password, $user['password'])) {
                    // Update last login
                    $updateQuery = "UPDATE users SET last_login = NOW() WHERE user_id = :user_id";
                    $updateStmt = $this->conn->prepare($updateQuery);
                    $updateStmt->bindParam(':user_id', $user['user_id']);
                    $updateStmt->execute();
                    
                    // Set session variables
                    $_SESSION['user_id'] = $user['user_id'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['role_id'] = $user['role_id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['full_name'] = $user['full_name'];
                    $_SESSION['email'] = $user['email'];
                    
                    return [
                        'success' => true,
                        'role' => $user['role']
                    ];
                } else {
                    return [
                        'success' => false,
                        'message' => 'Invalid password'
                    ];
                }
            } else {
                return [
                    'success' => false,
                    'message' => 'User not found or inactive'
                ];
            }
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Database error: ' . $e->getMessage()
            ];
        }
    }
    
    public function logout() {
        session_unset();
        session_destroy();
        return true;
    }
    
    public function checkSession() {
        if (!isLoggedIn()) {
            redirect('../index.php');
        }
    }
    
    public function checkRole($allowedRoles) {
        $this->checkSession();
        
        if (!in_array($_SESSION['role'], $allowedRoles)) {
            redirect('../index.php');
        }
    }
}
?>
