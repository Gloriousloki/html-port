<?php
/**
 * Authentication Class for SMAPTS
 * Bangalore Institute of Technology
 */

class Auth {
    private $db;
    
    public function __construct($database) {
        $this->db = $database;
    }
    
    public function login($username, $password) {
        try {
            $query = "SELECT u.*, 
                      CASE 
                        WHEN u.role = 'mentor' THEN m.name
                        WHEN u.role = 'student' THEN s.name
                        ELSE 'Administrator'
                      END as display_name,
                      CASE 
                        WHEN u.role = 'mentor' THEN m.mentor_id
                        WHEN u.role = 'student' THEN s.student_id
                        ELSE NULL
                      END as profile_id
                      FROM users u
                      LEFT JOIN mentors m ON u.user_id = m.user_id AND u.role = 'mentor'
                      LEFT JOIN students s ON u.user_id = s.user_id AND u.role = 'student'
                      WHERE (u.username = :username OR u.email = :username) 
                      AND u.status = 'active'";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':username', $username);
            $stmt->execute();
            
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user && password_verify($password, $user['password'])) {
                // Start session and set session variables
                session_start();
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['user_name'] = $user['display_name'];
                $_SESSION['profile_id'] = $user['profile_id'];
                $_SESSION['login_time'] = time();
                
                // Update last login
                $this->updateLastLogin($user['user_id']);
                
                return [
                    'success' => true,
                    'user' => $user,
                    'redirect' => $this->getRedirectUrl($user['role'])
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Invalid username or password'
                ];
            }
        } catch(PDOException $e) {
            return [
                'success' => false,
                'message' => 'Database error occurred'
            ];
        }
    }
    
    public function logout() {
        session_start();
        session_unset();
        session_destroy();
        return true;
    }
    
    public function register($userData) {
        try {
            $this->db->beginTransaction();
            
            // Check if username or email already exists
            $checkQuery = "SELECT user_id FROM users WHERE username = :username OR email = :email";
            $checkStmt = $this->db->prepare($checkQuery);
            $checkStmt->bindParam(':username', $userData['username']);
            $checkStmt->bindParam(':email', $userData['email']);
            $checkStmt->execute();
            
            if ($checkStmt->rowCount() > 0) {
                $this->db->rollBack();
                return [
                    'success' => false,
                    'message' => 'Username or email already exists'
                ];
            }
            
            // Hash password
            $hashedPassword = password_hash($userData['password'], PASSWORD_DEFAULT);
            
            // Insert user
            $userQuery = "INSERT INTO users (username, email, password, role) VALUES (:username, :email, :password, :role)";
            $userStmt = $this->db->prepare($userQuery);
            $userStmt->bindParam(':username', $userData['username']);
            $userStmt->bindParam(':email', $userData['email']);
            $userStmt->bindParam(':password', $hashedPassword);
            $userStmt->bindParam(':role', $userData['role']);
            $userStmt->execute();
            
            $userId = $this->db->lastInsertId();
            
            // Insert role-specific data
            if ($userData['role'] === 'mentor') {
                $mentorQuery = "INSERT INTO mentors (user_id, employee_id, name, email, specialization, max_mentees) 
                               VALUES (:user_id, :employee_id, :name, :email, :specialization, :max_mentees)";
                $mentorStmt = $this->db->prepare($mentorQuery);
                $mentorStmt->bindParam(':user_id', $userId);
                $mentorStmt->bindParam(':employee_id', $userData['employee_id']);
                $mentorStmt->bindParam(':name', $userData['name']);
                $mentorStmt->bindParam(':email', $userData['email']);
                $mentorStmt->bindParam(':specialization', $userData['specialization']);
                $mentorStmt->bindParam(':max_mentees', $userData['max_mentees']);
                $mentorStmt->execute();
            } elseif ($userData['role'] === 'student') {
                $studentQuery = "INSERT INTO students (user_id, roll_no, name, email, year_of_study, section) 
                                VALUES (:user_id, :roll_no, :name, :email, :year_of_study, :section)";
                $studentStmt = $this->db->prepare($studentQuery);
                $studentStmt->bindParam(':user_id', $userId);
                $studentStmt->bindParam(':roll_no', $userData['roll_no']);
                $studentStmt->bindParam(':name', $userData['name']);
                $studentStmt->bindParam(':email', $userData['email']);
                $studentStmt->bindParam(':year_of_study', $userData['year_of_study']);
                $studentStmt->bindParam(':section', $userData['section']);
                $studentStmt->execute();
            }
            
            $this->db->commit();
            
            return [
                'success' => true,
                'message' => 'Registration successful',
                'user_id' => $userId
            ];
            
        } catch(PDOException $e) {
            $this->db->rollBack();
            return [
                'success' => false,
                'message' => 'Registration failed: ' . $e->getMessage()
            ];
        }
    }
    
    public function changePassword($userId, $currentPassword, $newPassword) {
        try {
            // Verify current password
            $query = "SELECT password FROM users WHERE user_id = :user_id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':user_id', $userId);
            $stmt->execute();
            
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user || !password_verify($currentPassword, $user['password'])) {
                return [
                    'success' => false,
                    'message' => 'Current password is incorrect'
                ];
            }
            
            // Update password
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            $updateQuery = "UPDATE users SET password = :password WHERE user_id = :user_id";
            $updateStmt = $this->db->prepare($updateQuery);
            $updateStmt->bindParam(':password', $hashedPassword);
            $updateStmt->bindParam(':user_id', $userId);
            $updateStmt->execute();
            
            return [
                'success' => true,
                'message' => 'Password changed successfully'
            ];
            
        } catch(PDOException $e) {
            return [
                'success' => false,
                'message' => 'Failed to change password'
            ];
        }
    }
    
    private function updateLastLogin($userId) {
        try {
            $query = "UPDATE users SET updated_at = CURRENT_TIMESTAMP WHERE user_id = :user_id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':user_id', $userId);
            $stmt->execute();
        } catch(PDOException $e) {
            // Log error but don't fail login
        }
    }
    
    private function getRedirectUrl($role) {
        switch($role) {
            case 'admin':
                return 'admin/dashboard.php';
            case 'mentor':
                return 'mentor/dashboard.php';
            case 'student':
                return 'student/dashboard.php';
            default:
                return 'index.php';
        }
    }
    
    public function isSessionValid() {
        if (!isset($_SESSION['user_id']) || !isset($_SESSION['login_time'])) {
            return false;
        }
        
        // Check if session has expired (24 hours)
        if (time() - $_SESSION['login_time'] > 86400) {
            return false;
        }
        
        return true;
    }
    
    public function getUserProfile($userId) {
        try {
            $query = "SELECT u.*, 
                      CASE 
                        WHEN u.role = 'mentor' THEN m.name
                        WHEN u.role = 'student' THEN s.name
                        ELSE 'Administrator'
                      END as display_name,
                      CASE 
                        WHEN u.role = 'mentor' THEN m.mentor_id
                        WHEN u.role = 'student' THEN s.student_id
                        ELSE NULL
                      END as profile_id
                      FROM users u
                      LEFT JOIN mentors m ON u.user_id = m.user_id AND u.role = 'mentor'
                      LEFT JOIN students s ON u.user_id = s.user_id AND u.role = 'student'
                      WHERE u.user_id = :user_id";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':user_id', $userId);
            $stmt->execute();
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
            
        } catch(PDOException $e) {
            return false;
        }
    }
}
?>