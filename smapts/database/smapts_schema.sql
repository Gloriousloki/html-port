-- Smart Mentorship and Academic Performance Tracking System (SMAPTS)
-- Database Schema for Bangalore Institute of Technology

CREATE DATABASE IF NOT EXISTS smapts;
USE smapts;

-- Users table for authentication
CREATE TABLE users (
    user_id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'mentor', 'student') NOT NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Mentors table
CREATE TABLE mentors (
    mentor_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    employee_id VARCHAR(20) UNIQUE NOT NULL,
    name VARCHAR(100) NOT NULL,
    department VARCHAR(100) DEFAULT 'Information Science and Engineering',
    specialization VARCHAR(100),
    email VARCHAR(100) NOT NULL,
    phone VARCHAR(15),
    max_mentees INT DEFAULT 10,
    current_mentees INT DEFAULT 0,
    experience_years INT,
    qualification VARCHAR(200),
    profile_photo VARCHAR(255),
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- Students table
CREATE TABLE students (
    student_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    roll_no VARCHAR(20) UNIQUE NOT NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    phone VARCHAR(15),
    gender ENUM('Male', 'Female', 'Other'),
    dob DATE,
    blood_group VARCHAR(5),
    address TEXT,
    year_of_study INT,
    section VARCHAR(10),
    mentor_id INT,
    project_title VARCHAR(200),
    profile_photo VARCHAR(255),
    resume_file VARCHAR(255),
    emergency_contact_name VARCHAR(100),
    emergency_contact_phone VARCHAR(15),
    emergency_contact_relation VARCHAR(50),
    career_interest ENUM('Higher Studies', 'Placements', 'Entrepreneurship', 'Research'),
    project_domain VARCHAR(100),
    final_year_project BOOLEAN DEFAULT FALSE,
    status ENUM('active', 'inactive', 'graduated') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (mentor_id) REFERENCES mentors(mentor_id) ON DELETE SET NULL
);

-- Allocations table for mentor-student mapping
CREATE TABLE allocations (
    allocation_id INT PRIMARY KEY AUTO_INCREMENT,
    mentor_id INT NOT NULL,
    student_id INT NOT NULL,
    allocation_date DATE NOT NULL,
    allocation_method ENUM('automatic', 'manual') DEFAULT 'automatic',
    allocated_by INT,
    status ENUM('active', 'inactive', 'completed') DEFAULT 'active',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (mentor_id) REFERENCES mentors(mentor_id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE,
    FOREIGN KEY (allocated_by) REFERENCES users(user_id),
    UNIQUE KEY unique_active_allocation (student_id, status)
);

-- Meetings table
CREATE TABLE meetings (
    meeting_id INT PRIMARY KEY AUTO_INCREMENT,
    mentor_id INT NOT NULL,
    student_id INT NOT NULL,
    meeting_date DATE NOT NULL,
    meeting_time TIME NOT NULL,
    purpose VARCHAR(200),
    agenda TEXT,
    feedback TEXT,
    attendance ENUM('present', 'absent', 'scheduled') DEFAULT 'scheduled',
    meeting_type ENUM('regular', 'project', 'academic', 'career', 'other') DEFAULT 'regular',
    duration_minutes INT,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (mentor_id) REFERENCES mentors(mentor_id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(user_id)
);

-- KPI Metrics table
CREATE TABLE kpi_metrics (
    kpi_id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT NOT NULL,
    metric_type ENUM('course_completion', 'meeting_attendance', 'feedback_frequency', 'project_milestone', 'academic_performance') NOT NULL,
    metric_value DECIMAL(5,2) NOT NULL,
    max_value DECIMAL(5,2) DEFAULT 100.00,
    measurement_date DATE NOT NULL,
    semester VARCHAR(10),
    academic_year VARCHAR(10),
    notes TEXT,
    updated_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE,
    FOREIGN KEY (updated_by) REFERENCES users(user_id)
);

-- Notifications table
CREATE TABLE notifications (
    notification_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('meeting', 'kpi_alert', 'general', 'reminder') NOT NULL,
    priority ENUM('low', 'medium', 'high') DEFAULT 'medium',
    is_read BOOLEAN DEFAULT FALSE,
    related_id INT,
    related_type VARCHAR(50),
    scheduled_for DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    read_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- Allocation Rules table for rule-based engine
CREATE TABLE allocation_rules (
    rule_id INT PRIMARY KEY AUTO_INCREMENT,
    rule_name VARCHAR(100) NOT NULL,
    rule_description TEXT,
    condition_field VARCHAR(50) NOT NULL,
    condition_operator ENUM('equals', 'contains', 'greater_than', 'less_than', 'in_list') NOT NULL,
    condition_value VARCHAR(200) NOT NULL,
    weight INT DEFAULT 1,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- System Settings table
CREATE TABLE system_settings (
    setting_id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    setting_type ENUM('text', 'number', 'boolean', 'file') DEFAULT 'text',
    description TEXT,
    updated_by INT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (updated_by) REFERENCES users(user_id)
);

-- Insert default admin user
INSERT INTO users (username, email, password, role) VALUES 
('admin', 'admin@bit.edu.in', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Insert default allocation rules
INSERT INTO allocation_rules (rule_name, rule_description, condition_field, condition_operator, condition_value, weight) VALUES
('Domain Matching', 'Match student project domain with mentor specialization', 'project_domain', 'equals', 'specialization', 5),
('Capacity Check', 'Ensure mentor has not exceeded maximum mentee capacity', 'current_mentees', 'less_than', 'max_mentees', 10),
('Final Year Priority', 'Prioritize final year students for project guidance', 'final_year_project', 'equals', 'true', 3),
('Career Interest Match', 'Match career interests with mentor expertise', 'career_interest', 'contains', 'mentor_focus', 2);

-- Insert default system settings
INSERT INTO system_settings (setting_key, setting_value, setting_type, description) VALUES
('institute_name', 'Bangalore Institute of Technology', 'text', 'Institute Name'),
('department_name', 'Department of Information Science and Engineering', 'text', 'Department Name'),
('logo_file', '', 'file', 'Institute Logo File Path'),
('max_file_size', '5242880', 'number', 'Maximum file upload size in bytes (5MB)'),
('email_notifications', 'true', 'boolean', 'Enable email notifications'),
('kpi_threshold_red', '50', 'number', 'KPI threshold for red status'),
('kpi_threshold_yellow', '75', 'number', 'KPI threshold for yellow status');

-- Create indexes for better performance
CREATE INDEX idx_students_mentor ON students(mentor_id);
CREATE INDEX idx_students_roll ON students(roll_no);
CREATE INDEX idx_meetings_date ON meetings(meeting_date);
CREATE INDEX idx_notifications_user ON notifications(user_id, is_read);
CREATE INDEX idx_kpi_student ON kpi_metrics(student_id, metric_type);
CREATE INDEX idx_allocations_active ON allocations(status, mentor_id, student_id);

-- Create views for common queries
CREATE VIEW student_kpi_summary AS
SELECT 
    s.student_id,
    s.name,
    s.roll_no,
    m.name AS mentor_name,
    AVG(CASE WHEN k.metric_type = 'course_completion' THEN k.metric_value END) AS course_completion_avg,
    AVG(CASE WHEN k.metric_type = 'meeting_attendance' THEN k.metric_value END) AS meeting_attendance_avg,
    AVG(CASE WHEN k.metric_type = 'academic_performance' THEN k.metric_value END) AS academic_performance_avg,
    COUNT(DISTINCT k.kpi_id) as total_kpi_records
FROM students s
LEFT JOIN mentors m ON s.mentor_id = m.mentor_id
LEFT JOIN kpi_metrics k ON s.student_id = k.student_id
WHERE s.status = 'active'
GROUP BY s.student_id, s.name, s.roll_no, m.name;

CREATE VIEW mentor_workload AS
SELECT 
    m.mentor_id,
    m.name,
    m.specialization,
    m.max_mentees,
    COUNT(s.student_id) as current_mentees,
    (m.max_mentees - COUNT(s.student_id)) as available_slots
FROM mentors m
LEFT JOIN students s ON m.mentor_id = s.mentor_id AND s.status = 'active'
WHERE m.status = 'active'
GROUP BY m.mentor_id, m.name, m.specialization, m.max_mentees;