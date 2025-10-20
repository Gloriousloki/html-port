SMAPTS - Smart Mentorship and Academic Performance Tracking System
================================================================

🎓 BANGALORE INSTITUTE OF TECHNOLOGY
DEPARTMENT OF INFORMATION SCIENCE AND ENGINEERING

OVERVIEW
========
SMAPTS is a comprehensive web-based mentorship tracking and performance analytics system designed for educational institutions. It provides a complete solution for managing mentor-student relationships, tracking academic performance, and generating detailed analytics reports.

FEATURES
========
✅ Multi-role Access Control (Admin, Faculty Mentor, Student)
✅ Rule-based Mentor Allocation Engine
✅ KPI Analytics Dashboard with Chart.js
✅ Student Bio-data Management
✅ Meeting Scheduling and Management
✅ Notification & Reminder System
✅ File Upload (Profile Photos, Resumes, Documents)
✅ Export Functionality (CSV/PDF)
✅ Mobile-friendly Responsive Design
✅ Real-time Performance Tracking

TECHNOLOGY STACK
================
Frontend: HTML5, CSS3, Bootstrap 5, JavaScript, Chart.js
Backend: PHP 7.4+ (Object-Oriented)
Database: MySQL 5.7+
Authentication: PHP Sessions
File Upload: PHP with validation
Charts: Chart.js
Icons: Font Awesome 6

INSTALLATION INSTRUCTIONS
=========================

1. PREREQUISITES
   --------------
   - Web Server (Apache/Nginx)
   - PHP 7.4 or higher
   - MySQL 5.7 or higher
   - Web browser (Chrome, Firefox, Safari, Edge)

2. DATABASE SETUP
   ---------------
   a. Create a new MySQL database:
      CREATE DATABASE smapts_db;
   
   b. Import the database schema:
      mysql -u username -p smapts_db < database/schema.sql
   
   c. Update database credentials in config/database.php:
      - DB_HOST: 'localhost'
      - DB_USER: 'your_username'
      - DB_PASS: 'your_password'
      - DB_NAME: 'smapts_db'

3. FILE UPLOAD SETUP
   ------------------
   a. Create upload directories with proper permissions:
      mkdir -p uploads/profiles uploads/resumes uploads/documents uploads/temp
      chmod 755 uploads/
      chmod 755 uploads/profiles/
      chmod 755 uploads/resumes/
      chmod 755 uploads/documents/
      chmod 755 uploads/temp/

4. WEB SERVER CONFIGURATION
   -------------------------
   a. Point your web server document root to the project directory
   b. Ensure PHP has the following extensions enabled:
      - PDO
      - PDO_MySQL
      - GD (for image processing)
      - fileinfo (for file type detection)
      - openssl (for secure file handling)

5. SECURITY CONFIGURATION
   -----------------------
   a. Set proper file permissions:
      chmod 644 *.php
      chmod 644 config/*.php
      chmod 644 includes/*.php
      chmod 644 assets/css/*.css
   
   b. Ensure uploads directory is not directly accessible via web:
      Add to .htaccess in uploads/ directory:
      Options -Indexes
      <Files "*">
        Order Deny,Allow
        Deny from all
      </Files>

6. INITIAL SETUP
   --------------
   a. Access the system via web browser
   b. Login with default admin credentials:
      Email: admin@smapts.bit.edu
      Password: password
      Role: Administrator
   
   c. Change default passwords immediately
   d. Upload institute logo to assets/images/bit-logo.png
   e. Configure system settings in admin panel

DEFAULT ACCOUNTS
================
Administrator:
- Email: admin@smapts.bit.edu
- Password: password
- Role: admin

Sample Mentor:
- Email: mentor1@smapts.bit.edu
- Password: password
- Role: mentor

Sample Student:
- Email: student1@smapts.bit.edu
- Password: password
- Role: student

DIRECTORY STRUCTURE
===================
smapts/
├── admin/                  # Admin panel pages
│   ├── dashboard.php
│   ├── students.php
│   ├── mentors.php
│   ├── allocations.php
│   ├── analytics.php
│   ├── notifications.php
│   └── reports.php
├── mentor/                 # Mentor dashboard pages
│   ├── dashboard.php
│   ├── mentees.php
│   ├── meetings.php
│   └── feedback.php
├── student/                # Student portal pages
│   ├── dashboard.php
│   ├── profile.php
│   ├── mentor.php
│   ├── meetings.php
│   └── kpi.php
├── assets/                 # Static assets
│   ├── css/
│   │   └── style.css
│   └── images/
│       └── bit-logo.png
├── config/                 # Configuration files
│   └── database.php
├── includes/               # Common includes
│   ├── auth.php
│   ├── login.php
│   ├── logout.php
│   ├── notifications.php
│   └── file_upload.php
├── uploads/                # File uploads
│   ├── profiles/
│   ├── resumes/
│   ├── documents/
│   └── temp/
├── database/               # Database files
│   └── schema.sql
├── index.php              # Main login page
└── README.txt             # This file

USER ROLES & PERMISSIONS
========================

ADMINISTRATOR:
- Add/edit/delete mentors & students
- View all mentor-mentee allocations
- Access KPI analytics dashboard
- Export data (CSV/PDF)
- Upload institute logo and control content
- Manage system settings
- Create notifications and reminders

FACULTY MENTOR:
- View assigned mentees
- Access each student's full bio-data (read-only)
- View KPI chart for each student
- Add qualitative feedback and meeting notes
- Schedule meetings (with date, time, purpose)
- View notifications/reminders of upcoming meetings

STUDENT:
- Login to view mentor details
- Edit/update personal information (limited fields)
- Upload profile photo and resume (PDF)
- View KPI progress & mentor feedback summary
- Receive notifications about meetings & progress

RULE-BASED MENTOR ALLOCATION
============================
The system automatically pairs mentors and students based on:

1. Domain Matching (Highest Priority):
   - Student's project domain matches mentor's specialization
   - AI students → AI mentors
   - Web Development students → Web Development mentors

2. Student Preferences:
   - Seeking guidance → Project guidance mentors
   - Higher studies → Research-focused mentors
   - Placement focused → Industry-experienced mentors

3. Load Balancing:
   - Assigns to mentors with fewer current mentees
   - Respects maximum mentee capacity limits

4. Manual Override:
   - Admin can manually assign or reassign mentors
   - Override automatic allocation when needed

KPI METRICS TRACKED
===================
1. Course Completion (%)
2. Meeting Attendance (%)
3. Project Progress (%)
4. Academic Performance (%)

Performance Levels:
- Excellent: ≥85%
- Good: 70-84%
- Poor: <70%

NOTIFICATION SYSTEM
===================
- Meeting reminders (24 hours before)
- KPI drop alerts (below threshold)
- Mentor assignment notifications
- Feedback received alerts
- System announcements

File Upload Support:
- Profile Photos: JPEG, PNG, GIF (max 2MB)
- Resumes: PDF (max 5MB)
- Documents: PDF, DOC, DOCX, TXT, JPEG, PNG (max 10MB)

SECURITY FEATURES
=================
- Password hashing (PHP password_hash)
- SQL injection prevention (PDO prepared statements)
- File upload validation
- Session-based authentication
- Role-based access control
- XSS protection (htmlspecialchars)
- CSRF protection (form tokens)

TROUBLESHOOTING
===============

Common Issues:

1. Database Connection Error:
   - Check database credentials in config/database.php
   - Ensure MySQL service is running
   - Verify database exists and user has permissions

2. File Upload Issues:
   - Check upload directory permissions (755)
   - Verify PHP upload_max_filesize and post_max_size
   - Ensure uploads directory is writable

3. Session Issues:
   - Check PHP session configuration
   - Ensure session directory is writable
   - Clear browser cookies and cache

4. Chart.js Not Loading:
   - Check internet connection (CDN dependency)
   - Verify Chart.js library is loaded
   - Check browser console for JavaScript errors

5. Email Notifications Not Working:
   - Configure PHPMailer settings
   - Check SMTP server credentials
   - Verify email server configuration

PERFORMANCE OPTIMIZATION
========================
- Enable MySQL query caching
- Use PHP OPcache
- Optimize database indexes
- Compress CSS/JS files
- Use CDN for static assets
- Implement database connection pooling

MAINTENANCE
===========
- Regular database backups
- Clean up old notifications (30+ days)
- Monitor file upload directory size
- Update system regularly
- Review and rotate logs
- Monitor system performance

SUPPORT
=======
For technical support or questions:
- Check this README file
- Review error logs
- Contact system administrator
- Refer to PHP/MySQL documentation

VERSION HISTORY
===============
v1.0.0 - Initial Release
- Complete mentorship management system
- Rule-based allocation engine
- KPI analytics dashboard
- Multi-role access control
- File upload functionality
- Export capabilities

FUTURE ENHANCEMENTS
===================
- Mobile app development
- Advanced analytics with machine learning
- Integration with learning management systems
- Real-time chat functionality
- Video meeting integration
- Advanced reporting features
- API development for third-party integrations

LICENSE
=======
© 2025 Bangalore Institute of Technology
All rights reserved.

This software is developed for educational purposes at Bangalore Institute of Technology, Department of Information Science and Engineering.

For commercial use or distribution, please contact the institution.

ACKNOWLEDGMENTS
===============
- Bootstrap 5 for responsive design
- Chart.js for data visualization
- Font Awesome for icons
- PHP community for excellent documentation
- MySQL team for robust database system

END OF DOCUMENTATION
====================