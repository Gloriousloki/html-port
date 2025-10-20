<?php
/**
 * Rule-Based Mentor Allocation Engine for SMAPTS
 * Bangalore Institute of Technology
 */

class AllocationEngine {
    private $db;
    
    public function __construct($database) {
        $this->db = $database;
    }
    
    /**
     * Automatically allocate mentors to unallocated students
     */
    public function autoAllocateStudents($force_reallocation = false) {
        try {
            $results = [
                'success' => true,
                'allocated' => 0,
                'failed' => 0,
                'details' => []
            ];
            
            // Get unallocated students or all students if force reallocation
            $student_condition = $force_reallocation ? "" : "AND s.mentor_id IS NULL";
            
            $students_query = "
                SELECT s.* FROM students s 
                WHERE s.status = 'active' $student_condition
                ORDER BY s.year_of_study DESC, s.final_year_project DESC, s.created_at ASC
            ";
            
            $students_stmt = $this->db->prepare($students_query);
            $students_stmt->execute();
            $students = $students_stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($students as $student) {
                $allocation_result = $this->allocateMentorToStudent($student['student_id'], $force_reallocation);
                
                if ($allocation_result['success']) {
                    $results['allocated']++;
                    $results['details'][] = [
                        'student_id' => $student['student_id'],
                        'student_name' => $student['name'],
                        'mentor_id' => $allocation_result['mentor_id'],
                        'mentor_name' => $allocation_result['mentor_name'],
                        'score' => $allocation_result['score']
                    ];
                } else {
                    $results['failed']++;
                    $results['details'][] = [
                        'student_id' => $student['student_id'],
                        'student_name' => $student['name'],
                        'error' => $allocation_result['message']
                    ];
                }
            }
            
            return $results;
            
        } catch(PDOException $e) {
            return [
                'success' => false,
                'message' => 'Database error: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Allocate best matching mentor to a specific student
     */
    public function allocateMentorToStudent($student_id, $force_reallocation = false) {
        try {
            // Get student details
            $student_query = "SELECT * FROM students WHERE student_id = :student_id";
            $student_stmt = $this->db->prepare($student_query);
            $student_stmt->bindParam(':student_id', $student_id);
            $student_stmt->execute();
            $student = $student_stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$student) {
                return ['success' => false, 'message' => 'Student not found'];
            }
            
            // Check if student already has a mentor
            if ($student['mentor_id'] && !$force_reallocation) {
                return ['success' => false, 'message' => 'Student already has a mentor'];
            }
            
            // Get available mentors with their current workload
            $mentors_query = "
                SELECT m.*, 
                       COUNT(s.student_id) as current_mentees,
                       (m.max_mentees - COUNT(s.student_id)) as available_slots
                FROM mentors m
                LEFT JOIN students s ON m.mentor_id = s.mentor_id AND s.status = 'active'
                WHERE m.status = 'active'
                GROUP BY m.mentor_id
                HAVING available_slots > 0
                ORDER BY available_slots DESC
            ";
            
            $mentors_stmt = $this->db->prepare($mentors_query);
            $mentors_stmt->execute();
            $mentors = $mentors_stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (empty($mentors)) {
                return ['success' => false, 'message' => 'No available mentors'];
            }
            
            // Calculate scores for each mentor
            $scored_mentors = [];
            foreach ($mentors as $mentor) {
                $score = $this->calculateMatchScore($student, $mentor);
                $scored_mentors[] = array_merge($mentor, ['match_score' => $score]);
            }
            
            // Sort by score (highest first)
            usort($scored_mentors, function($a, $b) {
                return $b['match_score'] <=> $a['match_score'];
            });
            
            $best_mentor = $scored_mentors[0];
            
            // Perform allocation
            $allocation_result = $this->performAllocation($student_id, $best_mentor['mentor_id'], 'automatic');
            
            if ($allocation_result['success']) {
                return [
                    'success' => true,
                    'mentor_id' => $best_mentor['mentor_id'],
                    'mentor_name' => $best_mentor['name'],
                    'score' => $best_mentor['match_score']
                ];
            } else {
                return $allocation_result;
            }
            
        } catch(PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    /**
     * Calculate match score between student and mentor
     */
    private function calculateMatchScore($student, $mentor) {
        $score = 0;
        
        // Get active allocation rules
        $rules_query = "SELECT * FROM allocation_rules WHERE is_active = 1 ORDER BY weight DESC";
        $rules_stmt = $this->db->prepare($rules_query);
        $rules_stmt->execute();
        $rules = $rules_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($rules as $rule) {
            $rule_score = $this->evaluateRule($rule, $student, $mentor);
            $score += $rule_score * $rule['weight'];
        }
        
        // Additional scoring factors
        
        // 1. Domain matching (high priority)
        if ($student['project_domain'] && $mentor['specialization']) {
            if (stripos($mentor['specialization'], $student['project_domain']) !== false ||
                stripos($student['project_domain'], $mentor['specialization']) !== false) {
                $score += 50; // High score for domain match
            }
        }
        
        // 2. Final year project priority
        if ($student['final_year_project']) {
            $score += 30; // Priority for final year students
        }
        
        // 3. Career interest alignment
        if ($student['career_interest'] == 'Higher Studies' && 
            stripos($mentor['qualification'], 'PhD') !== false) {
            $score += 25;
        }
        
        if ($student['career_interest'] == 'Placements' && 
            $mentor['experience_years'] >= 5) {
            $score += 25;
        }
        
        // 4. Workload balancing (prefer mentors with fewer current mentees)
        $workload_factor = ($mentor['max_mentees'] - $mentor['current_mentees']) / $mentor['max_mentees'];
        $score += $workload_factor * 20;
        
        // 5. Experience factor
        if ($mentor['experience_years']) {
            $experience_score = min($mentor['experience_years'] * 2, 20); // Max 20 points
            $score += $experience_score;
        }
        
        return round($score, 2);
    }
    
    /**
     * Evaluate individual allocation rule
     */
    private function evaluateRule($rule, $student, $mentor) {
        $student_value = $this->getFieldValue($student, $rule['condition_field']);
        $mentor_value = $this->getFieldValue($mentor, $rule['condition_field']);
        $condition_value = $rule['condition_value'];
        
        switch ($rule['condition_operator']) {
            case 'equals':
                return ($student_value == $condition_value || $mentor_value == $condition_value) ? 10 : 0;
                
            case 'contains':
                if ($rule['condition_field'] == 'project_domain' && $rule['condition_value'] == 'specialization') {
                    return (stripos($mentor['specialization'], $student['project_domain']) !== false) ? 15 : 0;
                }
                return (stripos($student_value, $condition_value) !== false || 
                        stripos($mentor_value, $condition_value) !== false) ? 10 : 0;
                
            case 'greater_than':
                return ($student_value > $condition_value || $mentor_value > $condition_value) ? 10 : 0;
                
            case 'less_than':
                if ($rule['condition_field'] == 'current_mentees' && $rule['condition_value'] == 'max_mentees') {
                    return ($mentor['current_mentees'] < $mentor['max_mentees']) ? 20 : 0;
                }
                return ($student_value < $condition_value || $mentor_value < $condition_value) ? 10 : 0;
                
            case 'in_list':
                $list = explode(',', $condition_value);
                return (in_array($student_value, $list) || in_array($mentor_value, $list)) ? 10 : 0;
                
            default:
                return 0;
        }
    }
    
    /**
     * Get field value from student or mentor array
     */
    private function getFieldValue($data, $field) {
        return isset($data[$field]) ? $data[$field] : '';
    }
    
    /**
     * Perform the actual allocation in database
     */
    public function performAllocation($student_id, $mentor_id, $method = 'manual', $allocated_by = null) {
        try {
            $this->db->beginTransaction();
            
            // Remove existing allocation if any
            $remove_query = "UPDATE allocations SET status = 'inactive' WHERE student_id = :student_id AND status = 'active'";
            $remove_stmt = $this->db->prepare($remove_query);
            $remove_stmt->bindParam(':student_id', $student_id);
            $remove_stmt->execute();
            
            // Create new allocation
            $allocation_query = "
                INSERT INTO allocations (mentor_id, student_id, allocation_date, allocation_method, allocated_by, status) 
                VALUES (:mentor_id, :student_id, CURDATE(), :method, :allocated_by, 'active')
            ";
            $allocation_stmt = $this->db->prepare($allocation_query);
            $allocation_stmt->bindParam(':mentor_id', $mentor_id);
            $allocation_stmt->bindParam(':student_id', $student_id);
            $allocation_stmt->bindParam(':method', $method);
            $allocation_stmt->bindParam(':allocated_by', $allocated_by);
            $allocation_stmt->execute();
            
            // Update student's mentor_id
            $update_student_query = "UPDATE students SET mentor_id = :mentor_id WHERE student_id = :student_id";
            $update_student_stmt = $this->db->prepare($update_student_query);
            $update_student_stmt->bindParam(':mentor_id', $mentor_id);
            $update_student_stmt->bindParam(':student_id', $student_id);
            $update_student_stmt->execute();
            
            // Update mentor's current mentees count
            $update_mentor_query = "
                UPDATE mentors SET current_mentees = (
                    SELECT COUNT(*) FROM students WHERE mentor_id = :mentor_id AND status = 'active'
                ) WHERE mentor_id = :mentor_id2
            ";
            $update_mentor_stmt = $this->db->prepare($update_mentor_query);
            $update_mentor_stmt->bindParam(':mentor_id', $mentor_id);
            $update_mentor_stmt->bindParam(':mentor_id2', $mentor_id);
            $update_mentor_stmt->execute();
            
            $this->db->commit();
            
            // Create notifications
            $this->createAllocationNotifications($student_id, $mentor_id);
            
            return ['success' => true, 'message' => 'Allocation successful'];
            
        } catch(PDOException $e) {
            $this->db->rollBack();
            return ['success' => false, 'message' => 'Allocation failed: ' . $e->getMessage()];
        }
    }
    
    /**
     * Remove allocation
     */
    public function removeAllocation($student_id) {
        try {
            $this->db->beginTransaction();
            
            // Get current mentor
            $get_mentor_query = "SELECT mentor_id FROM students WHERE student_id = :student_id";
            $get_mentor_stmt = $this->db->prepare($get_mentor_query);
            $get_mentor_stmt->bindParam(':student_id', $student_id);
            $get_mentor_stmt->execute();
            $mentor_id = $get_mentor_stmt->fetch(PDO::FETCH_ASSOC)['mentor_id'];
            
            // Update allocation status
            $update_allocation_query = "UPDATE allocations SET status = 'inactive' WHERE student_id = :student_id AND status = 'active'";
            $update_allocation_stmt = $this->db->prepare($update_allocation_query);
            $update_allocation_stmt->bindParam(':student_id', $student_id);
            $update_allocation_stmt->execute();
            
            // Update student
            $update_student_query = "UPDATE students SET mentor_id = NULL WHERE student_id = :student_id";
            $update_student_stmt = $this->db->prepare($update_student_query);
            $update_student_stmt->bindParam(':student_id', $student_id);
            $update_student_stmt->execute();
            
            // Update mentor's count if mentor exists
            if ($mentor_id) {
                $update_mentor_query = "
                    UPDATE mentors SET current_mentees = (
                        SELECT COUNT(*) FROM students WHERE mentor_id = :mentor_id AND status = 'active'
                    ) WHERE mentor_id = :mentor_id2
                ";
                $update_mentor_stmt = $this->db->prepare($update_mentor_query);
                $update_mentor_stmt->bindParam(':mentor_id', $mentor_id);
                $update_mentor_stmt->bindParam(':mentor_id2', $mentor_id);
                $update_mentor_stmt->execute();
            }
            
            $this->db->commit();
            return ['success' => true, 'message' => 'Allocation removed successfully'];
            
        } catch(PDOException $e) {
            $this->db->rollBack();
            return ['success' => false, 'message' => 'Failed to remove allocation: ' . $e->getMessage()];
        }
    }
    
    /**
     * Get allocation suggestions for a student
     */
    public function getAllocationSuggestions($student_id, $limit = 5) {
        try {
            $student_query = "SELECT * FROM students WHERE student_id = :student_id";
            $student_stmt = $this->db->prepare($student_query);
            $student_stmt->bindParam(':student_id', $student_id);
            $student_stmt->execute();
            $student = $student_stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$student) {
                return ['success' => false, 'message' => 'Student not found'];
            }
            
            // Get available mentors
            $mentors_query = "
                SELECT m.*, 
                       COUNT(s.student_id) as current_mentees,
                       (m.max_mentees - COUNT(s.student_id)) as available_slots
                FROM mentors m
                LEFT JOIN students s ON m.mentor_id = s.mentor_id AND s.status = 'active'
                WHERE m.status = 'active'
                GROUP BY m.mentor_id
                HAVING available_slots > 0
            ";
            
            $mentors_stmt = $this->db->prepare($mentors_query);
            $mentors_stmt->execute();
            $mentors = $mentors_stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $suggestions = [];
            foreach ($mentors as $mentor) {
                $score = $this->calculateMatchScore($student, $mentor);
                $suggestions[] = array_merge($mentor, [
                    'match_score' => $score,
                    'match_reasons' => $this->getMatchReasons($student, $mentor)
                ]);
            }
            
            // Sort by score
            usort($suggestions, function($a, $b) {
                return $b['match_score'] <=> $a['match_score'];
            });
            
            return [
                'success' => true,
                'suggestions' => array_slice($suggestions, 0, $limit)
            ];
            
        } catch(PDOException $e) {
            return ['success' => false, 'message' => 'Error getting suggestions: ' . $e->getMessage()];
        }
    }
    
    /**
     * Get reasons for mentor-student match
     */
    private function getMatchReasons($student, $mentor) {
        $reasons = [];
        
        if ($student['project_domain'] && $mentor['specialization'] &&
            stripos($mentor['specialization'], $student['project_domain']) !== false) {
            $reasons[] = "Specialization matches project domain";
        }
        
        if ($student['final_year_project']) {
            $reasons[] = "Suitable for final year project guidance";
        }
        
        if ($student['career_interest'] == 'Higher Studies' && 
            stripos($mentor['qualification'], 'PhD') !== false) {
            $reasons[] = "Mentor has PhD qualification for higher studies guidance";
        }
        
        if ($mentor['experience_years'] >= 5) {
            $reasons[] = "Experienced mentor with " . $mentor['experience_years'] . " years experience";
        }
        
        if ($mentor['available_slots'] > 3) {
            $reasons[] = "Mentor has good availability";
        }
        
        return $reasons;
    }
    
    /**
     * Create notifications for new allocation
     */
    private function createAllocationNotifications($student_id, $mentor_id) {
        try {
            // Get student and mentor details
            $student_query = "SELECT s.*, u.user_id FROM students s JOIN users u ON s.user_id = u.user_id WHERE s.student_id = :student_id";
            $student_stmt = $this->db->prepare($student_query);
            $student_stmt->bindParam(':student_id', $student_id);
            $student_stmt->execute();
            $student = $student_stmt->fetch(PDO::FETCH_ASSOC);
            
            $mentor_query = "SELECT m.*, u.user_id FROM mentors m JOIN users u ON m.user_id = u.user_id WHERE m.mentor_id = :mentor_id";
            $mentor_stmt = $this->db->prepare($mentor_query);
            $mentor_stmt->bindParam(':mentor_id', $mentor_id);
            $mentor_stmt->execute();
            $mentor = $mentor_stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($student && $mentor) {
                // Notify student
                create_notification(
                    $this->db,
                    $student['user_id'],
                    'Mentor Assigned',
                    "You have been assigned to mentor " . $mentor['name'] . ". Please check your dashboard for more details.",
                    'general',
                    'medium',
                    $mentor_id,
                    'mentor'
                );
                
                // Notify mentor
                create_notification(
                    $this->db,
                    $mentor['user_id'],
                    'New Mentee Assigned',
                    "Student " . $student['name'] . " (" . $student['roll_no'] . ") has been assigned to you as a mentee.",
                    'general',
                    'medium',
                    $student_id,
                    'student'
                );
            }
            
        } catch(PDOException $e) {
            // Log error but don't fail the allocation
            error_log("Failed to create allocation notifications: " . $e->getMessage());
        }
    }
}
?>