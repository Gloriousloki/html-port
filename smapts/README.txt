================================================================================
  SMART MENTORSHIP AND ACADEMIC PERFORMANCE TRACKING SYSTEM (SMAPTS)
  Bangalore Institute of Technology
  Department of Information Science and Engineering
================================================================================

PROJECT OVERVIEW
================================================================================
SMAPTS is a comprehensive web-based mentorship management and academic 
performance tracking system designed to facilitate effective mentor-mentee 
relationships and monitor student progress through KPI analytics.

FEATURES
================================================================================
✓ Role-based access control (Admin, Mentor, Student)
✓ Rule-based automatic mentor allocation engine
✓ Comprehensive KPI analytics with Chart.js visualizations
✓ Student bio-data management with photo and resume uploads
✓ Meeting scheduling and tracking
✓ Real-time notifications and reminders
✓ Performance reports with CSV/PDF export
✓ Mobile-responsive design using Bootstrap 5

TECH STACK
================================================================================
Frontend:  HTML5, CSS3, Bootstrap 5, JavaScript
Backend:   PHP 7.4+ (Object-Oriented)
Database:  MySQL 5.7+
Charts:    Chart.js 4.4.0
Icons:     Bootstrap Icons

INSTALLATION INSTRUCTIONS
================================================================================

STEP 1: PREREQUISITES
---------------------
- XAMPP/WAMP/LAMP (Apache + PHP 7.4+ + MySQL 5.7+)
- Web browser (Chrome, Firefox, Edge, Safari)
- Text editor (optional for modifications)

STEP 2: DATABASE SETUP
---------------------
1. Start Apache and MySQL from XAMPP/WAMP Control Panel
2. Open phpMyAdmin (http://localhost/phpmyadmin)
3. Create a new database named 'smapts'
4. Import the database schema:
   - Click on 'smapts' database
   - Go to 'Import' tab
   - Click 'Choose File' and select 'database.sql'
   - Click 'Go' to execute the import

STEP 3: FILE DEPLOYMENT
---------------------
1. Copy the entire 'smapts' folder to your web server directory:
   - For XAMPP: C:\xampp\htdocs\
   - For WAMP: C:\wamp64\www\
   - For LAMP: /var/www/html/

2. Ensure the following folders have write permissions:
   - smapts/assets/uploads/photos/
   - smapts/assets/uploads/resumes/

3. For Linux/Mac, run:
   chmod -R 777 smapts/assets/uploads/

STEP 4: DATABASE CONFIGURATION
---------------------
1. Open smapts/config/database.php
2. Update the database credentials if needed:
   - Default host: localhost
   - Default database: smapts
   - Default username: root
   - Default password: (empty)

STEP 5: ACCESS THE APPLICATION
---------------------
1. Open your web browser
2. Navigate to: http://localhost/smapts/
3. You will see the login page

DEFAULT LOGIN CREDENTIALS
================================================================================

ADMINISTRATOR
-------------
Username: admin
Password: admin123
Role: Full system access and control

MENTOR (Sample Account #1)
---------------------------
Username: mentor1
Password: admin123
Role: View mentees, manage meetings, track KPI

MENTOR (Sample Account #2)
---------------------------
Username: mentor2
Password: admin123
Role: View mentees, manage meetings, track KPI

MENTOR (Sample Account #3)
---------------------------
Username: mentor3
Password: admin123
Role: View mentees, manage meetings, track KPI

STUDENT (Sample Account #1)
----------------------------
Username: 1BI21IS001
Password: admin123
Role: View profile, edit info, track KPI

STUDENT (Sample Account #2)
----------------------------
Username: 1BI21IS002
Password: admin123
Role: View profile, edit info, track KPI

STUDENT (Sample Account #3)
----------------------------
Username: 1BI21IS003
Password: admin123
Role: View profile, edit info, track KPI

SYSTEM MODULES
================================================================================

1. ADMIN MODULE
   - Dashboard with overall statistics
   - Manage mentors (Add, Edit, Delete)
   - Manage students (Add, Edit, Delete)
   - Mentor-Student allocations (Auto & Manual)
   - Performance reports with export options
   - System settings

2. MENTOR MODULE
   - Personal dashboard with mentee overview
   - View all assigned mentees
   - Access student bio-data (read-only)
   - View individual student KPI charts
   - Schedule and manage meetings
   - Add feedback and meeting notes
   - Notifications center

3. STUDENT MODULE
   - Personal dashboard
   - Edit profile information
   - Upload profile photo and resume
   - View KPI progress with charts
   - View mentor details
   - Access meeting schedules
   - Notifications center

RULE-BASED ALLOCATION ENGINE
================================================================================
The system includes an intelligent allocation engine that assigns students to
mentors based on:

1. Domain Matching: Student's preferred domain matches mentor's specialization
2. Capacity Check: Mentor hasn't reached maximum mentee limit
3. Load Balancing: Distributes students evenly among available mentors
4. Similar Domain Fallback: If exact match not found, searches similar domains
5. Manual Override: Admin can manually allocate students to any mentor

KPI METRICS TRACKED
================================================================================
1. Course Completion Percentage
2. Meeting Attendance Percentage
3. Feedback Frequency
4. Project Milestone Completion
5. Average Academic Performance
6. Overall KPI (weighted average of all metrics)

Color Coding:
- Green (≥75%): Excellent Performance
- Yellow (50-74%): Average Performance
- Red (<50%): Needs Attention

FILE STRUCTURE
================================================================================
smapts/
├── admin/                  # Admin module pages
│   ├── dashboard.php
│   ├── manage_mentors.php
│   ├── manage_students.php
│   ├── allocations.php
│   ├── reports.php
│   └── profile.php
├── mentor/                 # Mentor module pages
│   ├── dashboard.php
│   ├── my_mentees.php
│   ├── view_mentee.php
│   ├── meetings.php
│   ├── notifications.php
│   └── profile.php
├── student/                # Student module pages
│   ├── dashboard.php
│   ├── profile.php
│   ├── kpi.php
│   └── notifications.php
├── assets/                 # Static resources
│   ├── css/
│   │   └── style.css
│   ├── js/
│   │   └── main.js
│   ├── images/
│   └── uploads/
│       ├── photos/
│       └── resumes/
├── config/                 # Configuration files
│   ├── config.php
│   └── database.php
├── includes/               # Shared components
│   ├── auth.php
│   ├── allocation_engine.php
│   ├── header.php
│   └── footer.php
├── index.php              # Login page
├── logout.php             # Logout handler
├── database.sql           # Database schema
└── README.txt             # This file

USAGE INSTRUCTIONS
================================================================================

FOR ADMINISTRATORS:
1. Login with admin credentials
2. Add mentors through "Manage Mentors" page
3. Add students through "Manage Students" page
4. Use "Auto Allocate" to automatically assign students to mentors
5. View reports and export data as needed

FOR MENTORS:
1. Login with mentor credentials
2. View assigned mentees on dashboard
3. Click on any mentee to view detailed profile and KPI
4. Schedule meetings through "Meetings" page
5. Add feedback after completing meetings
6. Monitor student progress through KPI charts

FOR STUDENTS:
1. Login with student credentials
2. Update profile information and upload photo/resume
3. View mentor details on dashboard
4. Track KPI progress through "My KPI" page
5. Check notifications for meeting reminders
6. Attend scheduled meetings with mentor

TROUBLESHOOTING
================================================================================

Q: Cannot login / "Connection error" message
A: - Check if MySQL service is running
   - Verify database credentials in config/database.php
   - Ensure 'smapts' database exists and is imported

Q: Upload folder errors
A: - Check folder permissions (chmod 777 for uploads folder)
   - Ensure Apache has write access to uploads directory

Q: Charts not displaying
A: - Check internet connection (Chart.js loads from CDN)
   - Clear browser cache
   - Try a different browser

Q: Allocation engine not working
A: - Ensure students have preferred_domain set
   - Verify mentors have specialization defined
   - Check mentor capacity (current_mentees < max_mentees)

Q: Blank page / PHP errors
A: - Enable error reporting in PHP (display_errors = On)
   - Check PHP version (requires 7.4+)
   - Review Apache error logs

SECURITY NOTES
================================================================================
1. All passwords are hashed using password_hash() (bcrypt)
2. Session management prevents unauthorized access
3. SQL injection prevention using PDO prepared statements
4. XSS protection through htmlspecialchars()
5. File upload validation checks file type and size
6. Direct URL access blocked by session checks

CUSTOMIZATION
================================================================================

TO CHANGE INSTITUTE LOGO:
1. Place your logo image (PNG/JPG) in assets/images/
2. Name it 'bit_logo.png'
3. Recommended size: 100x100 pixels

TO MODIFY COLOR SCHEME:
1. Open assets/css/style.css
2. Edit CSS variables in :root section:
   --bit-primary: #0d47a1;    (Primary color)
   --bit-secondary: #1976d2;  (Secondary color)
   --bit-accent: #2196f3;     (Accent color)

TO ADD MORE DOMAINS:
1. Open admin/manage_mentors.php and admin/manage_students.php
2. Add options in the specialization/preferred_domain dropdown

SUPPORT & CONTACT
================================================================================
For technical support or queries, contact:
Department of Information Science and Engineering
Bangalore Institute of Technology

PROJECT DEVELOPED BY: [Your Name/Team Name]
DATE: 2025
VERSION: 1.0

IMPORTANT NOTES
================================================================================
- This is a college project/submission system
- Change default passwords in production
- Backup database regularly
- Test thoroughly before deployment
- Read comments in code for detailed understanding

================================================================================
                            END OF DOCUMENTATION
================================================================================
