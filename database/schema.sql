-- SMAPTS Database Schema
-- Smart Mentorship and Academic Performance Tracking System

CREATE DATABASE IF NOT EXISTS smapts_db;
USE smapts_db;

-- Users table for authentication
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(255) NOT NULL,
    role ENUM('admin', 'mentor', 'student') NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Mentors table
CREATE TABLE mentors (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    employee_id VARCHAR(50) UNIQUE NOT NULL,
    department VARCHAR(100) NOT NULL,
    designation VARCHAR(100) NOT NULL,
    specialization TEXT,
    max_mentees INT DEFAULT 10,
    phone VARCHAR(20),
    office_location VARCHAR(100),
    bio TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Students table
CREATE TABLE students (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    roll_no VARCHAR(20) UNIQUE NOT NULL,
    year INT NOT NULL,
    section VARCHAR(10) NOT NULL,
    gender ENUM('Male', 'Female', 'Other') NOT NULL,
    date_of_birth DATE NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    blood_group VARCHAR(5),
    emergency_contact_name VARCHAR(255),
    emergency_contact_phone VARCHAR(20),
    profile_photo VARCHAR(255),
    resume_path VARCHAR(255),
    project_title VARCHAR(255),
    project_domain ENUM('AI', 'Web Development', 'IoT', 'Data Science', 'Mobile Development', 'Cybersecurity', 'Cloud Computing', 'Other') DEFAULT 'Other',
    seeking_guidance BOOLEAN DEFAULT FALSE,
    higher_studies BOOLEAN DEFAULT FALSE,
    placement_focused BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Mentor-Student Allocations
CREATE TABLE allocations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    mentor_id INT NOT NULL,
    student_id INT NOT NULL,
    allocated_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('active', 'inactive', 'completed') DEFAULT 'active',
    allocation_reason TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (mentor_id) REFERENCES mentors(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    UNIQUE KEY unique_allocation (mentor_id, student_id)
);

-- Meetings table
CREATE TABLE meetings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    mentor_id INT NOT NULL,
    student_id INT NOT NULL,
    meeting_date DATE NOT NULL,
    meeting_time TIME NOT NULL,
    purpose VARCHAR(255) NOT NULL,
    agenda TEXT,
    notes TEXT,
    status ENUM('scheduled', 'completed', 'cancelled', 'rescheduled') DEFAULT 'scheduled',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (mentor_id) REFERENCES mentors(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
);

-- KPI Metrics table
CREATE TABLE kpi_metrics (
    id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT NOT NULL,
    metric_name VARCHAR(100) NOT NULL,
    metric_value DECIMAL(5,2) NOT NULL,
    max_value DECIMAL(5,2) DEFAULT 100.00,
    measurement_date DATE NOT NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
);

-- Notifications table
CREATE TABLE notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('info', 'warning', 'success', 'danger') DEFAULT 'info',
    is_read BOOLEAN DEFAULT FALSE,
    related_id INT,
    related_type VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Feedback table
CREATE TABLE feedback (
    id INT PRIMARY KEY AUTO_INCREMENT,
    mentor_id INT NOT NULL,
    student_id INT NOT NULL,
    meeting_id INT,
    feedback_type ENUM('general', 'academic', 'project', 'career') NOT NULL,
    rating INT CHECK (rating >= 1 AND rating <= 5),
    comments TEXT NOT NULL,
    is_private BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (mentor_id) REFERENCES mentors(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (meeting_id) REFERENCES meetings(id) ON DELETE SET NULL
);

-- System Settings table
CREATE TABLE system_settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    description TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insert default admin user
INSERT INTO users (email, password, name, role) VALUES 
('admin@smapts.bit.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'admin');

-- Insert sample mentor
INSERT INTO users (email, password, name, role) VALUES 
('mentor1@smapts.bit.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Dr. Rajesh Kumar', 'mentor');

INSERT INTO mentors (user_id, employee_id, department, designation, specialization, max_mentees, phone, office_location, bio) VALUES 
(2, 'EMP001', 'Information Science and Engineering', 'Professor', 'Artificial Intelligence, Machine Learning, Data Science', 15, '9876543210', 'Block A, Room 205', 'Experienced professor with 15+ years in AI and ML research.');

-- Insert sample student
INSERT INTO users (email, password, name, role) VALUES 
('student1@smapts.bit.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Priya Sharma', 'student');

INSERT INTO students (user_id, roll_no, year, section, gender, date_of_birth, phone, address, blood_group, emergency_contact_name, emergency_contact_phone, project_title, project_domain, seeking_guidance, higher_studies, placement_focused) VALUES 
(3, 'BIT2024001', 4, 'A', 'Female', '2002-05-15', '9876543211', '123, MG Road, Bangalore', 'O+', 'Mr. Sharma', '9876543212', 'AI-Powered Healthcare System', 'AI', TRUE, TRUE, FALSE);

-- Create allocation
INSERT INTO allocations (mentor_id, student_id, allocation_reason) VALUES 
(1, 1, 'Automatic allocation based on AI specialization match');

-- Insert sample KPI data
INSERT INTO kpi_metrics (student_id, metric_name, metric_value, max_value, measurement_date, notes) VALUES 
(1, 'Course Completion', 85.5, 100.0, '2024-01-15', 'Good progress in core subjects'),
(1, 'Meeting Attendance', 90.0, 100.0, '2024-01-15', 'Regular attendance in mentor meetings'),
(1, 'Project Progress', 75.0, 100.0, '2024-01-15', 'AI project on track'),
(1, 'Academic Performance', 88.0, 100.0, '2024-01-15', 'Consistent good grades');

-- Insert sample meeting
INSERT INTO meetings (mentor_id, student_id, meeting_date, meeting_time, purpose, agenda, status) VALUES 
(1, 1, '2024-01-20', '14:00:00', 'Project Review', 'Review AI project progress and discuss next steps', 'scheduled');

-- Insert sample notification
INSERT INTO notifications (user_id, title, message, type, related_id, related_type) VALUES 
(3, 'Meeting Scheduled', 'Your mentor has scheduled a meeting for January 20, 2024 at 2:00 PM', 'info', 1, 'meeting');

-- Insert system settings
INSERT INTO system_settings (setting_key, setting_value, description) VALUES 
('institute_name', 'Bangalore Institute of Technology', 'Name of the institute'),
('department_name', 'Department of Information Science and Engineering', 'Department name'),
('kpi_threshold_excellent', '85', 'KPI threshold for excellent performance'),
('kpi_threshold_good', '70', 'KPI threshold for good performance'),
('max_mentees_per_mentor', '15', 'Maximum number of mentees per mentor'),
('notification_retention_days', '30', 'Number of days to retain notifications');

-- Create indexes for better performance
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_users_role ON users(role);
CREATE INDEX idx_students_roll_no ON students(roll_no);
CREATE INDEX idx_mentors_employee_id ON mentors(employee_id);
CREATE INDEX idx_allocations_mentor_student ON allocations(mentor_id, student_id);
CREATE INDEX idx_meetings_date ON meetings(meeting_date);
CREATE INDEX idx_kpi_student_date ON kpi_metrics(student_id, measurement_date);
CREATE INDEX idx_notifications_user_read ON notifications(user_id, is_read);
CREATE INDEX idx_feedback_student ON feedback(student_id);