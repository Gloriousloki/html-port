SMAPTS - Smart Mentorship and Academic Performance Tracking System

Requirements:
- PHP 8.1+
- MySQL 8+
- Web server (Apache/Nginx). For Apache, set document root to the repository root or to /workspace/public.

Setup:
1) Create database and tables:
   - Import SQL: sql/schema.sql into your MySQL server.

2) Configure DB credentials:
   - Edit app/config/config.php with your DB host/user/pass and base_url.

3) Set server document root:
   - Point to the repo root or to /public.
   - If using built-in PHP server for local dev:
     php -S localhost:8080 -t public

4) Sample accounts (password for all: Admin@123):
   - Admin: admin@bit.edu
   - Mentor: mentor.ai@bit.edu, mentor.web@bit.edu
   - Students: s1@bit.edu, s2@bit.edu, s3@bit.edu

5) Uploads:
   - Logo: admin can upload to uploads/logo/logo.png (or via settings page when implemented)
   - Student profile photos go to uploads/profiles, resumes to uploads/resumes.

6) Notes:
   - This is an initial scaffold: Admin/Mentor/Student modules will be built next, including rule-based allocation, KPI dashboards, notifications, and exports.

Branding:
- The header shows:
  BANGALORE INSTITUTE OF TECHNOLOGY
  DEPARTMENT OF INFORMATION SCIENCE AND ENGINEERING
- Replace assets/img/logo-placeholder.png with BIT logo via admin settings page (to be added).
