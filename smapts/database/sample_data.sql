-- Sample Data for SMAPTS
-- Bangalore Institute of Technology

USE smapts;

-- Insert sample mentors with users
INSERT INTO users (username, email, password, role) VALUES 
('mentor1', 'mentor1@bit.edu.in', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'mentor'),
('mentor2', 'mentor2@bit.edu.in', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'mentor'),
('mentor3', 'mentor3@bit.edu.in', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'mentor'),
('mentor4', 'mentor4@bit.edu.in', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'mentor'),
('mentor5', 'mentor5@bit.edu.in', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'mentor');

INSERT INTO mentors (user_id, employee_id, name, email, phone, specialization, max_mentees, experience_years, qualification) VALUES 
(2, 'EMP001', 'Dr. Rajesh Kumar', 'mentor1@bit.edu.in', '9876543210', 'Artificial Intelligence', 8, 12, 'PhD in Computer Science'),
(3, 'EMP002', 'Prof. Priya Sharma', 'mentor2@bit.edu.in', '9876543211', 'Web Development', 10, 8, 'M.Tech in Software Engineering'),
(4, 'EMP003', 'Dr. Suresh Nair', 'mentor3@bit.edu.in', '9876543212', 'Data Science', 6, 15, 'PhD in Data Analytics'),
(5, 'EMP004', 'Prof. Anitha Rao', 'mentor4@bit.edu.in', '9876543213', 'IoT and Embedded Systems', 8, 10, 'M.Tech in Electronics'),
(6, 'EMP005', 'Dr. Vikram Singh', 'mentor5@bit.edu.in', '9876543214', 'Machine Learning', 7, 9, 'PhD in Machine Learning');

-- Insert sample students with users
INSERT INTO users (username, email, password, role) VALUES 
('student1', 'student1@bit.edu.in', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student'),
('student2', 'student2@bit.edu.in', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student'),
('student3', 'student3@bit.edu.in', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student'),
('student4', 'student4@bit.edu.in', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student'),
('student5', 'student5@bit.edu.in', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student'),
('student6', 'student6@bit.edu.in', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student'),
('student7', 'student7@bit.edu.in', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student'),
('student8', 'student8@bit.edu.in', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student'),
('student9', 'student9@bit.edu.in', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student'),
('student10', 'student10@bit.edu.in', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student');

INSERT INTO students (user_id, roll_no, name, email, phone, gender, dob, blood_group, address, year_of_study, section, project_domain, career_interest, final_year_project, emergency_contact_name, emergency_contact_phone, emergency_contact_relation) VALUES 
(7, '20IS001', 'Aarav Patel', 'student1@bit.edu.in', '8765432109', 'Male', '2002-05-15', 'O+', '123 MG Road, Bangalore', 4, 'A', 'Artificial Intelligence', 'Higher Studies', TRUE, 'Ramesh Patel', '9876543215', 'Father'),
(8, '20IS002', 'Diya Sharma', 'student2@bit.edu.in', '8765432108', 'Female', '2002-08-22', 'A+', '456 Brigade Road, Bangalore', 4, 'A', 'Web Development', 'Placements', TRUE, 'Sunita Sharma', '9876543216', 'Mother'),
(9, '21IS003', 'Arjun Kumar', 'student3@bit.edu.in', '8765432107', 'Male', '2003-03-10', 'B+', '789 Commercial Street, Bangalore', 3, 'B', 'Data Science', 'Higher Studies', FALSE, 'Vijay Kumar', '9876543217', 'Father'),
(10, '21IS004', 'Kavya Nair', 'student4@bit.edu.in', '8765432106', 'Female', '2003-07-18', 'AB+', '321 Koramangala, Bangalore', 3, 'B', 'IoT', 'Placements', FALSE, 'Lakshmi Nair', '9876543218', 'Mother'),
(11, '22IS005', 'Rohit Singh', 'student5@bit.edu.in', '8765432105', 'Male', '2004-01-25', 'O-', '654 Indiranagar, Bangalore', 2, 'C', 'Machine Learning', 'Research', FALSE, 'Rajesh Singh', '9876543219', 'Father'),
(12, '22IS006', 'Ananya Reddy', 'student6@bit.edu.in', '8765432104', 'Female', '2004-09-12', 'A-', '987 Whitefield, Bangalore', 2, 'C', 'Web Development', 'Entrepreneurship', FALSE, 'Madhavi Reddy', '9876543220', 'Mother'),
(13, '23IS007', 'Karan Gupta', 'student7@bit.edu.in', '8765432103', 'Male', '2005-04-08', 'B-', '147 Jayanagar, Bangalore', 1, 'D', 'Artificial Intelligence', 'Placements', FALSE, 'Suresh Gupta', '9876543221', 'Father'),
(14, '23IS008', 'Meera Joshi', 'student8@bit.edu.in', '8765432102', 'Female', '2005-11-30', 'AB-', '258 Malleshwaram, Bangalore', 1, 'D', 'Data Science', 'Higher Studies', FALSE, 'Priya Joshi', '9876543222', 'Mother'),
(15, '20IS009', 'Vikash Yadav', 'student9@bit.edu.in', '8765432101', 'Male', '2002-12-05', 'O+', '369 HSR Layout, Bangalore', 4, 'A', 'IoT', 'Placements', TRUE, 'Ramesh Yadav', '9876543223', 'Father'),
(16, '21IS010', 'Sneha Agarwal', 'student10@bit.edu.in', '8765432100', 'Female', '2003-06-14', 'A+', '741 Electronic City, Bangalore', 3, 'B', 'Machine Learning', 'Research', FALSE, 'Sunita Agarwal', '9876543224', 'Mother');

-- Create allocations (mentor-student assignments)
INSERT INTO allocations (mentor_id, student_id, allocation_date, allocation_method, allocated_by, status) VALUES 
(1, 1, '2024-01-15', 'automatic', 1, 'active'),
(1, 7, '2024-01-15', 'automatic', 1, 'active'),
(2, 2, '2024-01-16', 'automatic', 1, 'active'),
(2, 6, '2024-01-16', 'automatic', 1, 'active'),
(3, 3, '2024-01-17', 'automatic', 1, 'active'),
(3, 8, '2024-01-17', 'automatic', 1, 'active'),
(4, 4, '2024-01-18', 'automatic', 1, 'active'),
(4, 9, '2024-01-18', 'automatic', 1, 'active'),
(5, 5, '2024-01-19', 'automatic', 1, 'active'),
(5, 10, '2024-01-19', 'automatic', 1, 'active');

-- Update students with mentor assignments
UPDATE students SET mentor_id = 1 WHERE student_id IN (1, 7);
UPDATE students SET mentor_id = 2 WHERE student_id IN (2, 6);
UPDATE students SET mentor_id = 3 WHERE student_id IN (3, 8);
UPDATE students SET mentor_id = 4 WHERE student_id IN (4, 9);
UPDATE students SET mentor_id = 5 WHERE student_id IN (5, 10);

-- Update mentor current mentees count
UPDATE mentors SET current_mentees = 2 WHERE mentor_id IN (1, 2, 3, 4, 5);

-- Insert sample meetings
INSERT INTO meetings (mentor_id, student_id, meeting_date, meeting_time, purpose, agenda, feedback, attendance, meeting_type, duration_minutes, created_by) VALUES 
(1, 1, '2024-01-20', '10:00:00', 'Project Discussion', 'Discuss AI project requirements and timeline', 'Good understanding of project scope. Needs to work on literature review.', 'present', 'project', 60, 2),
(1, 1, '2024-02-05', '10:00:00', 'Progress Review', 'Review project progress and address issues', 'Excellent progress on implementation. Suggested improvements in documentation.', 'present', 'project', 45, 2),
(2, 2, '2024-01-22', '14:00:00', 'Career Guidance', 'Discuss placement preparation and interview skills', 'Student is well prepared. Suggested additional practice on coding problems.', 'present', 'career', 30, 3),
(3, 3, '2024-01-25', '11:00:00', 'Academic Review', 'Review semester performance and study plan', 'Good academic performance. Encouraged to participate in research activities.', 'present', 'academic', 40, 4),
(4, 4, '2024-01-28', '15:00:00', 'Project Planning', 'Plan IoT project and select components', 'Clear understanding of IoT concepts. Provided component list and project timeline.', 'present', 'project', 50, 5),
(5, 5, '2024-02-01', '09:00:00', 'Research Discussion', 'Discuss research opportunities in ML', 'Showed interest in research. Suggested relevant papers and conferences.', 'present', 'research', 55, 6);

-- Insert future meetings
INSERT INTO meetings (mentor_id, student_id, meeting_date, meeting_time, purpose, meeting_type, created_by) VALUES 
(1, 1, CURDATE() + INTERVAL 3 DAY, '10:00:00', 'Final Project Review', 'project', 2),
(1, 7, CURDATE() + INTERVAL 5 DAY, '11:00:00', 'Career Guidance Session', 'career', 2),
(2, 2, CURDATE() + INTERVAL 2 DAY, '14:00:00', 'Placement Preparation', 'career', 3),
(3, 3, CURDATE() + INTERVAL 4 DAY, '11:00:00', 'Research Project Discussion', 'research', 4),
(4, 4, CURDATE() + INTERVAL 6 DAY, '15:00:00', 'IoT Project Demo', 'project', 5);

-- Insert sample KPI metrics
INSERT INTO kpi_metrics (student_id, metric_type, metric_value, measurement_date, semester, academic_year, updated_by) VALUES 
-- Student 1 (Aarav Patel) - Excellent performer
(1, 'course_completion', 95.0, CURDATE() - INTERVAL 5 DAY, 'VIII', '2024-25', 2),
(1, 'meeting_attendance', 100.0, CURDATE() - INTERVAL 5 DAY, 'VIII', '2024-25', 2),
(1, 'academic_performance', 88.5, CURDATE() - INTERVAL 5 DAY, 'VIII', '2024-25', 2),
(1, 'project_milestone', 90.0, CURDATE() - INTERVAL 5 DAY, 'VIII', '2024-25', 2),
(1, 'feedback_frequency', 85.0, CURDATE() - INTERVAL 5 DAY, 'VIII', '2024-25', 2),

-- Student 2 (Diya Sharma) - Good performer
(2, 'course_completion', 88.0, CURDATE() - INTERVAL 4 DAY, 'VIII', '2024-25', 3),
(2, 'meeting_attendance', 90.0, CURDATE() - INTERVAL 4 DAY, 'VIII', '2024-25', 3),
(2, 'academic_performance', 82.0, CURDATE() - INTERVAL 4 DAY, 'VIII', '2024-25', 3),
(2, 'project_milestone', 85.0, CURDATE() - INTERVAL 4 DAY, 'VIII', '2024-25', 3),
(2, 'feedback_frequency', 80.0, CURDATE() - INTERVAL 4 DAY, 'VIII', '2024-25', 3),

-- Student 3 (Arjun Kumar) - Average performer
(3, 'course_completion', 75.0, CURDATE() - INTERVAL 3 DAY, 'VI', '2024-25', 4),
(3, 'meeting_attendance', 80.0, CURDATE() - INTERVAL 3 DAY, 'VI', '2024-25', 4),
(3, 'academic_performance', 70.0, CURDATE() - INTERVAL 3 DAY, 'VI', '2024-25', 4),
(3, 'project_milestone', 65.0, CURDATE() - INTERVAL 3 DAY, 'VI', '2024-25', 4),
(3, 'feedback_frequency', 75.0, CURDATE() - INTERVAL 3 DAY, 'VI', '2024-25', 4),

-- Student 4 (Kavya Nair) - Good performer
(4, 'course_completion', 85.0, CURDATE() - INTERVAL 2 DAY, 'VI', '2024-25', 5),
(4, 'meeting_attendance', 95.0, CURDATE() - INTERVAL 2 DAY, 'VI', '2024-25', 5),
(4, 'academic_performance', 78.0, CURDATE() - INTERVAL 2 DAY, 'VI', '2024-25', 5),
(4, 'project_milestone', 80.0, CURDATE() - INTERVAL 2 DAY, 'VI', '2024-25', 5),
(4, 'feedback_frequency', 85.0, CURDATE() - INTERVAL 2 DAY, 'VI', '2024-25', 5),

-- Student 5 (Rohit Singh) - Needs attention
(5, 'course_completion', 60.0, CURDATE() - INTERVAL 1 DAY, 'IV', '2024-25', 6),
(5, 'meeting_attendance', 70.0, CURDATE() - INTERVAL 1 DAY, 'IV', '2024-25', 6),
(5, 'academic_performance', 55.0, CURDATE() - INTERVAL 1 DAY, 'IV', '2024-25', 6),
(5, 'project_milestone', 45.0, CURDATE() - INTERVAL 1 DAY, 'IV', '2024-25', 6),
(5, 'feedback_frequency', 50.0, CURDATE() - INTERVAL 1 DAY, 'IV', '2024-25', 6);

-- Insert sample notifications
INSERT INTO notifications (user_id, title, message, type, priority, related_id, related_type) VALUES 
(1, 'System Welcome', 'Welcome to SMAPTS! Your admin account is ready.', 'general', 'medium', NULL, NULL),
(2, 'New Mentee Assigned', 'Student Aarav Patel (20IS001) has been assigned to you as a mentee.', 'general', 'medium', 1, 'student'),
(2, 'New Mentee Assigned', 'Student Karan Gupta (23IS007) has been assigned to you as a mentee.', 'general', 'medium', 7, 'student'),
(3, 'New Mentee Assigned', 'Student Diya Sharma (20IS002) has been assigned to you as a mentee.', 'general', 'medium', 2, 'student'),
(7, 'Mentor Assigned', 'You have been assigned to mentor Dr. Rajesh Kumar. Please check your dashboard for more details.', 'general', 'medium', 1, 'mentor'),
(8, 'Mentor Assigned', 'You have been assigned to mentor Prof. Priya Sharma. Please check your dashboard for more details.', 'general', 'medium', 2, 'mentor'),
(7, 'Upcoming Meeting', 'You have a meeting scheduled with your mentor on ' . date('Y-m-d', strtotime('+3 days')) . ' at 10:00 AM.', 'meeting', 'high', NULL, NULL),
(8, 'Upcoming Meeting', 'You have a meeting scheduled with your mentor on ' . date('Y-m-d', strtotime('+2 days')) . ' at 2:00 PM.', 'meeting', 'high', NULL, NULL);

-- Insert project titles for final year students
UPDATE students SET project_title = 'AI-Based Medical Diagnosis System' WHERE student_id = 1;
UPDATE students SET project_title = 'E-Commerce Web Application with React' WHERE student_id = 2;
UPDATE students SET project_title = 'Smart Home Automation using IoT' WHERE student_id = 9;

-- Update system settings with sample data
UPDATE system_settings SET setting_value = 'Bangalore Institute of Technology' WHERE setting_key = 'institute_name';
UPDATE system_settings SET setting_value = 'Department of Information Science and Engineering' WHERE setting_key = 'department_name';
UPDATE system_settings SET setting_value = 'true' WHERE setting_key = 'email_notifications';

-- Add some historical KPI data for trend analysis
INSERT INTO kpi_metrics (student_id, metric_type, metric_value, measurement_date, semester, academic_year, updated_by) VALUES 
-- Previous month data for Student 1
(1, 'course_completion', 92.0, CURDATE() - INTERVAL 30 DAY, 'VIII', '2024-25', 2),
(1, 'meeting_attendance', 95.0, CURDATE() - INTERVAL 30 DAY, 'VIII', '2024-25', 2),
(1, 'academic_performance', 85.0, CURDATE() - INTERVAL 30 DAY, 'VIII', '2024-25', 2),

-- Previous month data for Student 2
(2, 'course_completion', 85.0, CURDATE() - INTERVAL 30 DAY, 'VIII', '2024-25', 3),
(2, 'meeting_attendance', 85.0, CURDATE() - INTERVAL 30 DAY, 'VIII', '2024-25', 3),
(2, 'academic_performance', 80.0, CURDATE() - INTERVAL 30 DAY, 'VIII', '2024-25', 3),

-- Previous month data for Student 3
(3, 'course_completion', 70.0, CURDATE() - INTERVAL 30 DAY, 'VI', '2024-25', 4),
(3, 'meeting_attendance', 75.0, CURDATE() - INTERVAL 30 DAY, 'VI', '2024-25', 4),
(3, 'academic_performance', 68.0, CURDATE() - INTERVAL 30 DAY, 'VI', '2024-25', 4);

-- Create some sample feedback entries in meetings
UPDATE meetings SET 
    feedback = 'Excellent progress on the AI project. The student has shown great understanding of machine learning concepts and has implemented the core algorithms successfully. Recommended to focus on optimization and testing in the next phase.',
    attendance = 'present'
WHERE meeting_id = 1;

UPDATE meetings SET 
    feedback = 'Good preparation for placements. The student has improved coding skills significantly. Suggested to practice more system design questions and work on communication skills for technical interviews.',
    attendance = 'present'
WHERE meeting_id = 3;

UPDATE meetings SET 
    feedback = 'Student is performing well academically but needs to be more proactive in research activities. Encouraged to read recent papers in data science and consider participating in conferences.',
    attendance = 'present'
WHERE meeting_id = 4;