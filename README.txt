Smart Mentorship and Academic Performance Tracking System (SMAPTS)
=================================================================

Tech Stack: PHP 8+, MySQL 8+, Bootstrap 5, Chart.js

Setup
-----
1) Create database and tables:
   - Import database/schema.sql in MySQL
   - Import database/seed.sql for sample data

2) Configure DB credentials:
   - Edit includes/config.php (DB_HOST, DB_NAME, DB_USER, DB_PASS)

3) Run the app via a PHP server:
   - php -S localhost:8000 -t /path/to/project
   - Or deploy on Apache/Nginx with document root set to the project folder

Sample Accounts
---------------
- Admin: username=admin, password=Admin@123
- Mentor: username=mentor1, password=Admin@123
- Student: username=1BI21IS001, password=Admin@123

Folders
-------
- admin/: Admin dashboards and management pages
- mentor/: Mentor dashboards and mentee views
- student/: Student dashboards and profile/KPI
- includes/: Config, DB, helpers, auth, allocation engine, notify
- assets/: CSS/JS/Images
- uploads/: Logo, profile photos, resumes
- database/: SQL schema and seed

Features
--------
- Rule-based mentor allocation (domain + capacity + least load)
- KPI dashboards (student and admin) with Chart.js
- Student biodata and limited self-edit
- File uploads: profile photo (JPG/PNG), resume (PDF)
- Notifications and meetings scheduling
- CSV export for admin KPI
- Institute header/footer with customizable logo via Admin > Settings

Security Notes
--------------
- CSRF tokens on forms
- Prepared statements
- Session-based auth with role checks
- Basic file upload MIME/size checks

Next Steps
----------
- Add PDF export (e.g., DOMPDF) if needed
- Optional email notifications via PHPMailer (configure SMTP)
- Add architecture diagram to a static page (admin or root)
