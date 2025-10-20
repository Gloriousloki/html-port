-- Smart Mentorship and Academic Performance Tracking System (SMAPTS)
-- Database Schema
-- Bangalore Institute of Technology - Department of ISE

CREATE DATABASE IF NOT EXISTS smapts;
USE smapts;

-- Users table (stores login credentials and roles)
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'mentor', 'student') NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    INDEX idx_username (username),
    INDEX idx_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Mentors table
CREATE TABLE mentors (
    mentor_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNIQUE NOT NULL,
    name VARCHAR(100) NOT NULL,
    employee_id VARCHAR(20) UNIQUE NOT NULL,
    email VARCHAR(100) NOT NULL,
    phone VARCHAR(15),
    specialization VARCHAR(100),
    department VARCHAR(100) DEFAULT 'Information Science and Engineering',
    max_mentees INT DEFAULT 10,
    current_mentees INT DEFAULT 0,
    profile_photo VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_specialization (specialization)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Students table
CREATE TABLE students (
    student_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNIQUE NOT NULL,
    roll_no VARCHAR(20) UNIQUE NOT NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    phone VARCHAR(15),
    gender ENUM('Male', 'Female', 'Other'),
    dob DATE,
    blood_group VARCHAR(5),
    address TEXT,
    year INT,
    section VARCHAR(10),
    mentor_id INT,
    project_title VARCHAR(255),
    profile_photo VARCHAR(255),
    resume_pdf VARCHAR(255),
    emergency_contact_name VARCHAR(100),
    emergency_contact_phone VARCHAR(15),
    emergency_contact_relation VARCHAR(50),
    seeks_project_guidance TINYINT(1) DEFAULT 0,
    career_interest ENUM('Higher Studies', 'Placements', 'Both', 'Undecided') DEFAULT 'Undecided',
    preferred_domain VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (mentor_id) REFERENCES mentors(mentor_id) ON DELETE SET NULL,
    INDEX idx_roll_no (roll_no),
    INDEX idx_mentor_id (mentor_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Allocations table (mentor-student mapping history)
CREATE TABLE allocations (
    allocation_id INT AUTO_INCREMENT PRIMARY KEY,
    mentor_id INT NOT NULL,
    student_id INT NOT NULL,
    allocation_type ENUM('Auto', 'Manual') DEFAULT 'Auto',
    allocated_by INT,
    allocated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    is_active TINYINT(1) DEFAULT 1,
    remarks TEXT,
    FOREIGN KEY (mentor_id) REFERENCES mentors(mentor_id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE,
    FOREIGN KEY (allocated_by) REFERENCES users(user_id) ON DELETE SET NULL,
    INDEX idx_mentor_student (mentor_id, student_id),
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Meetings table
CREATE TABLE meetings (
    meeting_id INT AUTO_INCREMENT PRIMARY KEY,
    mentor_id INT NOT NULL,
    student_id INT NOT NULL,
    meeting_date DATE NOT NULL,
    meeting_time TIME NOT NULL,
    purpose VARCHAR(255),
    status ENUM('Scheduled', 'Completed', 'Cancelled') DEFAULT 'Scheduled',
    attended TINYINT(1) DEFAULT 0,
    feedback TEXT,
    notes TEXT,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (mentor_id) REFERENCES mentors(mentor_id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(user_id) ON DELETE SET NULL,
    INDEX idx_meeting_date (meeting_date),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Notifications table
CREATE TABLE notifications (
    notification_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('Meeting', 'KPI Alert', 'System', 'General') DEFAULT 'General',
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_user_read (user_id, is_read),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- KPI Metrics table
CREATE TABLE kpi_metrics (
    kpi_id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    metric_date DATE NOT NULL,
    course_completion_percentage DECIMAL(5,2) DEFAULT 0.00,
    meeting_attendance_percentage DECIMAL(5,2) DEFAULT 0.00,
    feedback_frequency INT DEFAULT 0,
    project_milestone_completion DECIMAL(5,2) DEFAULT 0.00,
    average_academic_performance DECIMAL(5,2) DEFAULT 0.00,
    overall_kpi DECIMAL(5,2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE,
    INDEX idx_student_date (student_id, metric_date),
    INDEX idx_overall_kpi (overall_kpi)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- System Settings table
CREATE TABLE system_settings (
    setting_id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert default admin user (password: admin123)
INSERT INTO users (username, password, role, email) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'admin@bit.edu.in');

-- Insert sample mentors
INSERT INTO users (username, password, role, email) VALUES 
('mentor1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'mentor', 'mentor1@bit.edu.in'),
('mentor2', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'mentor', 'mentor2@bit.edu.in'),
('mentor3', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'mentor', 'mentor3@bit.edu.in');

INSERT INTO mentors (user_id, name, employee_id, email, phone, specialization, max_mentees) VALUES
(2, 'Dr. Rajesh Kumar', 'EMP001', 'mentor1@bit.edu.in', '9876543210', 'Artificial Intelligence', 10),
(3, 'Dr. Priya Sharma', 'EMP002', 'mentor2@bit.edu.in', '9876543211', 'Web Development', 10),
(4, 'Dr. Amit Patel', 'EMP003', 'mentor3@bit.edu.in', '9876543212', 'Data Science', 10);

-- Insert sample students
INSERT INTO users (username, password, role, email) VALUES 
('1BI21IS001', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'student1@bit.edu.in'),
('1BI21IS002', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'student2@bit.edu.in'),
('1BI21IS003', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'student3@bit.edu.in');

INSERT INTO students (user_id, roll_no, name, email, phone, gender, dob, blood_group, year, section, seeks_project_guidance, career_interest, preferred_domain) VALUES
(5, '1BI21IS001', 'Arjun Verma', 'student1@bit.edu.in', '8765432101', 'Male', '2003-05-15', 'O+', 3, 'A', 1, 'Higher Studies', 'Artificial Intelligence'),
(6, '1BI21IS002', 'Sneha Reddy', 'student2@bit.edu.in', '8765432102', 'Female', '2003-08-22', 'B+', 3, 'A', 1, 'Placements', 'Web Development'),
(7, '1BI21IS003', 'Vikram Singh', 'student3@bit.edu.in', '8765432103', 'Male', '2003-03-10', 'A+', 3, 'B', 1, 'Both', 'Data Science');

-- Insert initial KPI metrics for sample students
INSERT INTO kpi_metrics (student_id, metric_date, course_completion_percentage, meeting_attendance_percentage, feedback_frequency, project_milestone_completion, average_academic_performance, overall_kpi) VALUES
(1, CURDATE(), 85.00, 90.00, 5, 75.00, 82.00, 83.40),
(2, CURDATE(), 78.00, 85.00, 4, 80.00, 88.00, 83.00),
(3, CURDATE(), 92.00, 95.00, 6, 85.00, 90.00, 89.60);

-- Insert system settings
INSERT INTO system_settings (setting_key, setting_value) VALUES
('institute_name', 'Bangalore Institute of Technology'),
('department_name', 'Department of Information Science and Engineering'),
('logo_path', 'assets/images/bit_logo.png'),
('kpi_threshold_red', '50'),
('kpi_threshold_yellow', '75');
