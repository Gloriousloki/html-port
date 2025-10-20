-- SMAPTS MySQL Schema

CREATE DATABASE IF NOT EXISTS smapts_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE smapts_db;

-- Users table: stores credentials and role
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(255) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','mentor','student') NOT NULL,
  name VARCHAR(120) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Mentors table
CREATE TABLE IF NOT EXISTS mentors (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  specialization VARCHAR(100) NOT NULL,
  max_mentees INT NOT NULL DEFAULT 10,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Students table
CREATE TABLE IF NOT EXISTS students (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  roll_no VARCHAR(50) NOT NULL UNIQUE,
  gender ENUM('Male','Female','Other') DEFAULT 'Other',
  dob DATE NULL,
  phone VARCHAR(20) NULL,
  address VARCHAR(255) NULL,
  blood_group VARCHAR(5) NULL,
  year_section VARCHAR(20) NULL,
  mentor_id INT NULL,
  project_title VARCHAR(255) NULL,
  profile_photo VARCHAR(255) NULL,
  resume_path VARCHAR(255) NULL,
  emergency_contact_name VARCHAR(120) NULL,
  emergency_contact_phone VARCHAR(20) NULL,
  seeking_project_guidance TINYINT(1) DEFAULT 0,
  interest VARCHAR(50) NULL, -- HigherStudies/Placements
  preferred_domain VARCHAR(100) NULL, -- AI, Web, IoT, Data Science
  avg_academic_percent DECIMAL(5,2) DEFAULT 0,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (mentor_id) REFERENCES mentors(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Allocations table (history)
CREATE TABLE IF NOT EXISTS allocations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  mentor_id INT NOT NULL,
  allocated_by INT NULL, -- admin user_id
  reason VARCHAR(255) NULL, -- rule match commentary
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
  FOREIGN KEY (mentor_id) REFERENCES mentors(id) ON DELETE CASCADE,
  FOREIGN KEY (allocated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Meetings table
CREATE TABLE IF NOT EXISTS meetings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  mentor_id INT NOT NULL,
  meeting_date DATETIME NOT NULL,
  purpose VARCHAR(255) NOT NULL,
  notes TEXT NULL,
  attended TINYINT(1) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
  FOREIGN KEY (mentor_id) REFERENCES mentors(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Notifications table
CREATE TABLE IF NOT EXISTS notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  message VARCHAR(255) NOT NULL,
  type VARCHAR(50) NOT NULL, -- meeting/kpi
  is_read TINYINT(1) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- KPI metrics table (per student, per metric)
CREATE TABLE IF NOT EXISTS kpi_metrics (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  metric ENUM('course_completion','meeting_attendance','feedback_frequency','project_milestones','avg_academic') NOT NULL,
  value DECIMAL(5,2) NOT NULL,
  recorded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Sample data
INSERT INTO users (email, password_hash, role, name) VALUES
('admin@bit.edu', '$2y$10$Cwu3wq2J2D6g9Qt1LUMf7eQZW5rZ1eFq2Cpx4rB6W5sli7sGzFSaW', 'admin', 'Admin User'), -- password: Admin@123
('mentor.ai@bit.edu', '$2y$10$Cwu3wq2J2D6g9Qt1LUMf7eQZW5rZ1eFq2Cpx4rB6W5sli7sGzFSaW', 'mentor', 'Dr. AI Mentor'),
('mentor.web@bit.edu', '$2y$10$Cwu3wq2J2D6g9Qt1LUMf7eQZW5rZ1eFq2Cpx4rB6W5sli7sGzFSaW', 'mentor', 'Prof. Web Mentor'),
('s1@bit.edu', '$2y$10$Cwu3wq2J2D6g9Qt1LUMf7eQZW5rZ1eFq2Cpx4rB6W5sli7sGzFSaW', 'student', 'Student One'),
('s2@bit.edu', '$2y$10$Cwu3wq2J2D6g9Qt1LUMf7eQZW5rZ1eFq2Cpx4rB6W5sli7sGzFSaW', 'student', 'Student Two'),
('s3@bit.edu', '$2y$10$Cwu3wq2J2D6g9Qt1LUMf7eQZW5rZ1eFq2Cpx4rB6W5sli7sGzFSaW', 'student', 'Student Three');

-- Create mentors
INSERT INTO mentors (user_id, specialization, max_mentees) VALUES
((SELECT id FROM users WHERE email='mentor.ai@bit.edu'), 'AI', 10),
((SELECT id FROM users WHERE email='mentor.web@bit.edu'), 'Web', 10);

-- Create students
INSERT INTO students (user_id, roll_no, gender, dob, phone, address, blood_group, year_section, project_title, seeking_project_guidance, interest, preferred_domain, avg_academic_percent)
VALUES
((SELECT id FROM users WHERE email='s1@bit.edu'), '1BI21IS001', 'Male', '2004-02-02', '9000000001', 'Bangalore', 'B+', '3A', 'AI-based Attendance', 1, 'Placements', 'AI', 74.50),
((SELECT id FROM users WHERE email='s2@bit.edu'), '1BI21IS002', 'Female', '2004-03-03', '9000000002', 'Bangalore', 'O+', '3A', 'Web Portal', 1, 'HigherStudies', 'Web', 81.20),
((SELECT id FROM users WHERE email='s3@bit.edu'), '1BI21IS003', 'Other', '2004-04-04', '9000000003', 'Bangalore', 'A-', '3B', 'IoT Monitor', 0, 'Placements', 'IoT', 68.10);

-- Initial KPI metrics
INSERT INTO kpi_metrics (student_id, metric, value) VALUES
((SELECT s.id FROM students s JOIN users u ON u.id=s.user_id WHERE u.email='s1@bit.edu'), 'course_completion', 60.00),
((SELECT s.id FROM students s JOIN users u ON u.id=s.user_id WHERE u.email='s1@bit.edu'), 'meeting_attendance', 80.00),
((SELECT s.id FROM students s JOIN users u ON u.id=s.user_id WHERE u.email='s1@bit.edu'), 'feedback_frequency', 50.00),
((SELECT s.id FROM students s JOIN users u ON u.id=s.user_id WHERE u.email='s1@bit.edu'), 'project_milestones', 40.00),
((SELECT s.id FROM students s JOIN users u ON u.id=s.user_id WHERE u.email='s1@bit.edu'), 'avg_academic', 74.50);
