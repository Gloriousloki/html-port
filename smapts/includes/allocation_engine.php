<?php
/**
 * Rule-Based Mentor Allocation Engine
 * SMAPTS - Smart Mentorship and Academic Performance Tracking System
 */

class AllocationEngine {
    private $conn;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    /**
     * Auto-allocate students to mentors based on rules
     */
    public function autoAllocate($admin_user_id) {
        $allocated = 0;
        $errors = [];
        
        try {
            // Get unallocated students
            $query = "SELECT * FROM students WHERE mentor_id IS NULL AND seeks_project_guidance = 1 ORDER BY student_id";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $students = $stmt->fetchAll();
            
            foreach ($students as $student) {
                $mentor_id = $this->findBestMentor($student);
                
                if ($mentor_id) {
                    // Allocate student to mentor
                    if ($this->allocateStudent($student['student_id'], $mentor_id, 'Auto', $admin_user_id)) {
                        $allocated++;
                    } else {
                        $errors[] = "Failed to allocate student: " . $student['name'];
                    }
                } else {
                    $errors[] = "No suitable mentor found for: " . $student['name'];
                }
            }
            
            return [
                'success' => true,
                'allocated' => $allocated,
                'errors' => $errors
            ];
            
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Database error: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Find best mentor for a student based on rules
     */
    private function findBestMentor($student) {
        // Rule 1: Match by specialization/domain
        $query = "SELECT mentor_id, current_mentees, max_mentees 
                  FROM mentors 
                  WHERE specialization = :domain 
                  AND current_mentees < max_mentees
                  ORDER BY current_mentees ASC
                  LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':domain', $student['preferred_domain']);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $mentor = $stmt->fetch();
            return $mentor['mentor_id'];
        }
        
        // Rule 2: If no exact match, find mentor with similar domain
        $similar_domains = $this->getSimilarDomains($student['preferred_domain']);
        
        if (!empty($similar_domains)) {
            $placeholders = str_repeat('?,', count($similar_domains) - 1) . '?';
            $query = "SELECT mentor_id, current_mentees, max_mentees 
                      FROM mentors 
                      WHERE specialization IN ($placeholders)
                      AND current_mentees < max_mentees
                      ORDER BY current_mentees ASC
                      LIMIT 1";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute($similar_domains);
            
            if ($stmt->rowCount() > 0) {
                $mentor = $stmt->fetch();
                return $mentor['mentor_id'];
            }
        }
        
        // Rule 3: If still no match, assign to mentor with least mentees
        $query = "SELECT mentor_id 
                  FROM mentors 
                  WHERE current_mentees < max_mentees
                  ORDER BY current_mentees ASC
                  LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $mentor = $stmt->fetch();
            return $mentor['mentor_id'];
        }
        
        return null;
    }
    
    /**
     * Get similar domains for fallback matching
     */
    private function getSimilarDomains($domain) {
        $domain_groups = [
            'AI_ML' => ['Artificial Intelligence', 'Machine Learning', 'Data Science'],
            'Development' => ['Web Development', 'Mobile Development'],
            'Infrastructure' => ['Cloud Computing', 'Cyber Security', 'IoT']
        ];
        
        foreach ($domain_groups as $group) {
            if (in_array($domain, $group)) {
                return array_diff($group, [$domain]);
            }
        }
        
        return [];
    }
    
    /**
     * Allocate a student to a mentor
     */
    public function allocateStudent($student_id, $mentor_id, $type = 'Manual', $allocated_by = null) {
        try {
            $this->conn->beginTransaction();
            
            // Update student's mentor
            $query = "UPDATE students SET mentor_id = :mentor_id WHERE student_id = :student_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':mentor_id', $mentor_id);
            $stmt->bindParam(':student_id', $student_id);
            $stmt->execute();
            
            // Increment mentor's current mentees count
            $query = "UPDATE mentors SET current_mentees = current_mentees + 1 WHERE mentor_id = :mentor_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':mentor_id', $mentor_id);
            $stmt->execute();
            
            // Create allocation record
            $query = "INSERT INTO allocations (mentor_id, student_id, allocation_type, allocated_by) 
                      VALUES (:mentor_id, :student_id, :type, :allocated_by)";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':mentor_id', $mentor_id);
            $stmt->bindParam(':student_id', $student_id);
            $stmt->bindParam(':type', $type);
            $stmt->bindParam(':allocated_by', $allocated_by);
            $stmt->execute();
            
            // Create notification for mentor
            $query = "SELECT user_id FROM mentors WHERE mentor_id = :mentor_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':mentor_id', $mentor_id);
            $stmt->execute();
            $mentor_user = $stmt->fetch();
            
            $query = "SELECT name FROM students WHERE student_id = :student_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':student_id', $student_id);
            $stmt->execute();
            $student = $stmt->fetch();
            
            $notification_title = "New Mentee Assigned";
            $notification_message = "Student " . $student['name'] . " has been assigned to you as a mentee.";
            $notification_type = "System";
            
            $query = "INSERT INTO notifications (user_id, title, message, type) VALUES (:user_id, :title, :message, :type)";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':user_id', $mentor_user['user_id']);
            $stmt->bindParam(':title', $notification_title);
            $stmt->bindParam(':message', $notification_message);
            $stmt->bindParam(':type', $notification_type);
            $stmt->execute();
            
            // Create notification for student
            $query = "SELECT user_id FROM students WHERE student_id = :student_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':student_id', $student_id);
            $stmt->execute();
            $student_user = $stmt->fetch();
            
            $query = "SELECT name FROM mentors WHERE mentor_id = :mentor_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':mentor_id', $mentor_id);
            $stmt->execute();
            $mentor = $stmt->fetch();
            
            $notification_title = "Mentor Assigned";
            $notification_message = $mentor['name'] . " has been assigned as your mentor.";
            
            $query = "INSERT INTO notifications (user_id, title, message, type) VALUES (:user_id, :title, :message, :type)";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':user_id', $student_user['user_id']);
            $stmt->bindParam(':title', $notification_title);
            $stmt->bindParam(':message', $notification_message);
            $stmt->bindParam(':type', $notification_type);
            $stmt->execute();
            
            $this->conn->commit();
            return true;
            
        } catch (PDOException $e) {
            $this->conn->rollBack();
            return false;
        }
    }
    
    /**
     * Deallocate a student from a mentor
     */
    public function deallocateStudent($student_id) {
        try {
            $this->conn->beginTransaction();
            
            // Get current mentor
            $query = "SELECT mentor_id FROM students WHERE student_id = :student_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':student_id', $student_id);
            $stmt->execute();
            $student = $stmt->fetch();
            
            if ($student && $student['mentor_id']) {
                $mentor_id = $student['mentor_id'];
                
                // Update student
                $query = "UPDATE students SET mentor_id = NULL WHERE student_id = :student_id";
                $stmt = $this->conn->prepare($query);
                $stmt->bindParam(':student_id', $student_id);
                $stmt->execute();
                
                // Decrement mentor's count
                $query = "UPDATE mentors SET current_mentees = current_mentees - 1 WHERE mentor_id = :mentor_id";
                $stmt = $this->conn->prepare($query);
                $stmt->bindParam(':mentor_id', $mentor_id);
                $stmt->execute();
                
                // Deactivate allocation
                $query = "UPDATE allocations SET is_active = 0 WHERE student_id = :student_id AND mentor_id = :mentor_id AND is_active = 1";
                $stmt = $this->conn->prepare($query);
                $stmt->bindParam(':student_id', $student_id);
                $stmt->bindParam(':mentor_id', $mentor_id);
                $stmt->execute();
            }
            
            $this->conn->commit();
            return true;
            
        } catch (PDOException $e) {
            $this->conn->rollBack();
            return false;
        }
    }
}
?>
