USE smapts;

-- Sample mentors
INSERT INTO mentors (name, email, phone, specialization, capacity) VALUES
('Dr. Asha Rao', 'asha.rao@bit.edu', '9000000001', 'AI, Data Science', 8),
('Prof. Manish Gupta', 'manish.gupta@bit.edu', '9000000002', 'Web, IoT', 10),
('Dr. Neha Singh', 'neha.singh@bit.edu', '9000000003', 'AI, IoT', 6);

-- Sample students (with emergency contacts)
INSERT INTO students (name, roll_no, gender, dob, email, phone, address, blood_group, year_section, project_title, pref_project_domain, seeks_project_guidance, interest_path, emergency_contact_name, emergency_contact_phone, emergency_contact_relation) VALUES
('Ravi Kumar', '1BI21IS001', 'Male', '2003-05-10', 'ravi.kumar@bit.edu', '9010000001', 'Bangalore', 'B+', '3rd Year A', 'AI-based Attendance', 'AI', 1, 'placements', 'Rajesh Kumar', '9811111111', 'Father'),
('Sneha Patil', '1BI21IS002', 'Female', '2003-08-15', 'sneha.patil@bit.edu', '9010000002', 'Bangalore', 'O+', '3rd Year B', 'Web ERP Module', 'Web', 1, 'higher_studies', 'Sunita Patil', '9822222222', 'Mother'),
('Arjun Mehta', '1BI21IS003', 'Male', '2003-02-20', 'arjun.mehta@bit.edu', '9010000003', 'Bangalore', 'A+', '3rd Year A', 'IoT Smart Garden', 'IoT', 0, 'placements', 'Anil Mehta', '9833333333', 'Father');

-- Sample KPIs
INSERT INTO kpi_metrics (student_id, metric_key, metric_value) VALUES
(1,'course_completion',70),(1,'attendance',85),(1,'feedback_frequency',3),(1,'project_milestones',60),(1,'avg_academic_perf',72),
(2,'course_completion',80),(2,'attendance',75),(2,'feedback_frequency',4),(2,'project_milestones',65),(2,'avg_academic_perf',78),
(3,'course_completion',45),(3,'attendance',60),(3,'feedback_frequency',2),(3,'project_milestones',40),(3,'avg_academic_perf',55);

-- Create users (password hash corresponds to Admin@123)
INSERT INTO users (username, password_hash, role) VALUES
('admin', '$2y$10$QK7H2z1G1tKfB7Wl5u2zsuZb1mQ9VZpJQ0UQOQ5kWkOaQYk1kY1aS', 'admin');

-- Link mentor users
INSERT INTO users (username, password_hash, role, mentor_id) VALUES
('mentor1', '$2y$10$QK7H2z1G1tKfB7Wl5u2zsuZb1mQ9VZpJQ0UQOQ5kWkOaQYk1kY1aS', 'mentor', 1),
('mentor2', '$2y$10$QK7H2z1G1tKfB7Wl5u2zsuZb1mQ9VZpJQ0UQOQ5kWkOaQYk1kY1aS', 'mentor', 2);

-- Link student users
INSERT INTO users (username, password_hash, role, student_id) VALUES
('1BI21IS001', '$2y$10$QK7H2z1G1tKfB7Wl5u2zsuZb1mQ9VZpJQ0UQOQ5kWkOaQYk1kY1aS', 'student', 1),
('1BI21IS002', '$2y$10$QK7H2z1G1tKfB7Wl5u2zsuZb1mQ9VZpJQ0UQOQ5kWkOaQYk1kY1aS', 'student', 2),
('1BI21IS003', '$2y$10$QK7H2z1G1tKfB7Wl5u2zsuZb1mQ9VZpJQ0UQOQ5kWkOaQYk1kY1aS', 'student', 3);

-- Default settings
INSERT INTO settings (`key`,`value`) VALUES
('institute_name','BANGALORE INSTITUTE OF TECHNOLOGY'),
('dept_name','DEPARTMENT OF INFORMATION SCIENCE AND ENGINEERING'),
('institute_logo','assets/img/bit-placeholder.svg');
