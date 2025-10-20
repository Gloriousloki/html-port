# 🎓 SMAPTS - Smart Mentorship and Academic Performance Tracking System

**Bangalore Institute of Technology**  
**Department of Information Science and Engineering**

## 📋 Project Overview

SMAPTS is a comprehensive web-based mentorship management portal designed to streamline mentor-student relationships and track academic performance through intelligent KPI analytics. The system provides distinct access privileges for Admin, Faculty Mentor, and Student roles with automated mentor allocation based on predefined rules.

## ✨ Key Features

### 🔐 Multi-Role Authentication System
- **Admin**: Complete system management and oversight
- **Faculty Mentor**: Mentee management and progress tracking
- **Student**: Profile management and progress monitoring

### 🤖 Rule-Based Mentor Allocation Engine
- Automatic mentor-student pairing based on:
  - Domain expertise matching
  - Final year project requirements
  - Career interest alignment
  - Mentor workload balancing
  - Experience factors

### 📊 KPI Analytics Dashboard
- Real-time performance monitoring with Chart.js visualizations
- Color-coded status indicators (Red <50%, Yellow 50-75%, Green >75%)
- Comprehensive tracking of:
  - Course completion percentage
  - Meeting attendance rate
  - Feedback frequency
  - Project milestone completion
  - Academic performance scores

### 👥 Complete User Management
- Student bio-data management with file uploads
- Mentor profile management
- Meeting scheduling and feedback system
- Notification and reminder system

### 📱 Responsive Design
- Mobile-first Bootstrap 5 implementation
- BIT-themed color scheme (Blue/White palette)
- Cross-device compatibility

## 🛠️ Technology Stack

- **Frontend**: HTML5, CSS3, Bootstrap 5, JavaScript, Chart.js
- **Backend**: PHP 7.4+ (Object-Oriented)
- **Database**: MySQL 8.0+
- **Authentication**: PHP Sessions with CSRF protection
- **File Handling**: Secure upload system for photos and resumes

## 📁 Project Structure

```
smapts/
├── admin/                  # Admin panel pages
│   ├── dashboard.php
│   ├── mentors.php
│   ├── students.php
│   ├── allocations.php
│   └── sidebar.php
├── mentor/                 # Mentor interface
│   ├── dashboard.php
│   ├── mentees.php
│   └── sidebar.php
├── student/                # Student portal
│   ├── dashboard.php
│   ├── profile.php
│   └── sidebar.php
├── api/                    # REST API endpoints
│   ├── notifications.php
│   └── allocation_suggestions.php
├── assets/                 # Static resources
│   ├── css/
│   │   └── style.css
│   ├── js/
│   │   └── common.js
│   ├── images/
│   └── uploads/
│       ├── photos/
│       └── resumes/
├── config/                 # Configuration files
│   └── database.php
├── includes/               # Core PHP classes and functions
│   ├── auth.php
│   ├── functions.php
│   ├── allocation_engine.php
│   ├── header.php
│   └── footer.php
├── database/               # Database scripts
│   ├── smapts_schema.sql
│   └── sample_data.sql
├── index.php              # Login page
├── logout.php
└── README.md
```

## 🚀 Installation Instructions

### Prerequisites
- Apache/Nginx web server
- PHP 7.4 or higher
- MySQL 8.0 or higher
- Web browser with JavaScript enabled

### Step 1: Download and Extract
1. Download the SMAPTS project files
2. Extract to your web server directory (e.g., `htdocs`, `www`, or `public_html`)

### Step 2: Database Setup
1. Create a new MySQL database named `smapts`
2. Import the database schema:
   ```sql
   mysql -u your_username -p smapts < database/smapts_schema.sql
   ```
3. Import sample data (optional):
   ```sql
   mysql -u your_username -p smapts < database/sample_data.sql
   ```

### Step 3: Configuration
1. Edit `config/database.php` and update database credentials:
   ```php
   private $host = "localhost";
   private $db_name = "smapts";
   private $username = "your_db_username";
   private $password = "your_db_password";
   ```

### Step 4: File Permissions
Set appropriate permissions for upload directories:
```bash
chmod 755 assets/uploads/
chmod 755 assets/uploads/photos/
chmod 755 assets/uploads/resumes/
```

### Step 5: Access the System
1. Open your web browser
2. Navigate to `http://your-domain/smapts/`
3. Use the demo accounts to login (see Demo Accounts section)

## 👤 Demo Accounts

### Default Admin Account
- **Username**: `admin`
- **Password**: `password123`
- **Email**: `admin@bit.edu.in`

### Sample Mentor Accounts
- **Username**: `mentor1` | **Password**: `password123`
- **Username**: `mentor2` | **Password**: `password123`
- **Username**: `mentor3` | **Password**: `password123`

### Sample Student Accounts
- **Username**: `student1` | **Password**: `password123`
- **Username**: `student2` | **Password**: `password123`
- **Username**: `student3` | **Password**: `password123`

## 🔧 System Configuration

### File Upload Limits
- Maximum file size: 5MB
- Allowed photo formats: JPG, PNG, GIF
- Allowed resume formats: PDF
- Upload directory: `assets/uploads/`

### KPI Thresholds
- **Red Status**: < 50% (Needs Attention)
- **Yellow Status**: 50-75% (Average)
- **Green Status**: > 75% (Good)

### Notification Settings
- Auto-refresh interval: 30 seconds
- Email notifications: Configurable via admin panel
- Notification retention: 30 days

## 📊 Database Schema

### Core Tables
- `users` - Authentication and user roles
- `mentors` - Faculty mentor profiles
- `students` - Student bio-data and information
- `allocations` - Mentor-student assignments
- `meetings` - Meeting schedules and feedback
- `kpi_metrics` - Performance tracking data
- `notifications` - System notifications
- `allocation_rules` - Rule engine configuration

### Key Relationships
- Users → Mentors/Students (1:1)
- Mentors → Students (1:Many)
- Students → KPI Metrics (1:Many)
- Mentors/Students → Meetings (Many:Many)

## 🔒 Security Features

- **CSRF Protection**: All forms include CSRF tokens
- **Session Management**: Secure session handling with timeout
- **Input Validation**: Server-side validation for all inputs
- **File Upload Security**: Type and size validation
- **SQL Injection Prevention**: Prepared statements throughout
- **XSS Protection**: Output escaping and sanitization

## 🎯 Usage Guidelines

### For Administrators
1. **User Management**: Add/edit mentors and students
2. **Allocation Management**: Use auto-allocation or manual assignment
3. **System Monitoring**: Monitor KPIs and generate reports
4. **Settings Configuration**: Update system settings and rules

### For Mentors
1. **Mentee Overview**: View assigned students and their progress
2. **Meeting Management**: Schedule meetings and provide feedback
3. **Progress Tracking**: Monitor student KPIs and performance
4. **Communication**: Send notifications and updates

### For Students
1. **Profile Management**: Update personal information and upload files
2. **Progress Monitoring**: View KPI dashboard and performance trends
3. **Mentor Interaction**: View mentor details and meeting schedules
4. **Feedback Review**: Access mentor feedback and recommendations

## 🐛 Troubleshooting

### Common Issues

**Database Connection Error**
- Verify database credentials in `config/database.php`
- Ensure MySQL service is running
- Check database name and user permissions

**File Upload Issues**
- Verify upload directory permissions (755)
- Check PHP upload limits in `php.ini`
- Ensure sufficient disk space

**Login Problems**
- Clear browser cache and cookies
- Verify user credentials in database
- Check session configuration

**Chart Display Issues**
- Ensure JavaScript is enabled
- Verify Chart.js library loading
- Check browser console for errors

### Log Files
- PHP errors: Check server error logs
- Application logs: Enable debug mode in `config/database.php`
- Database logs: Check MySQL error logs

## 📈 Performance Optimization

### Recommended Settings
- **PHP Memory Limit**: 256MB minimum
- **Max Execution Time**: 300 seconds
- **Upload Max Size**: 10MB
- **Database Connections**: Connection pooling enabled

### Caching
- Browser caching for static assets
- Database query optimization with indexes
- Session data optimization

## 🔄 Backup and Maintenance

### Regular Backups
```bash
# Database backup
mysqldump -u username -p smapts > backup_$(date +%Y%m%d).sql

# File backup
tar -czf smapts_files_$(date +%Y%m%d).tar.gz assets/uploads/
```

### Maintenance Tasks
- Clean old notifications (monthly)
- Archive completed allocations (semester-end)
- Update KPI thresholds (as needed)
- Review and update allocation rules (annually)

## 📞 Support and Contact

**Technical Support**
- Email: admin@bit.edu.in
- Phone: +91-80-XXXXXXXX

**Development Team**
- Bangalore Institute of Technology
- Department of Information Science and Engineering

## 📄 License

This project is developed for educational purposes at Bangalore Institute of Technology. All rights reserved.

---

**© 2025 Bangalore Institute of Technology – Smart Mentorship Portal**

*For the latest updates and documentation, please refer to the system administrator.*