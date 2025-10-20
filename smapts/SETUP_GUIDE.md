# SMAPTS - Quick Setup Guide

## 🚀 Quick Start (5 Minutes)

### Step 1: Start Services
```bash
# Start XAMPP/WAMP
- Open XAMPP Control Panel
- Click "Start" for Apache
- Click "Start" for MySQL
```

### Step 2: Create Database
```bash
# Open phpMyAdmin
1. Go to http://localhost/phpmyadmin
2. Click "New" to create database
3. Name it: smapts
4. Click "Create"
```

### Step 3: Import Database
```bash
# In phpMyAdmin
1. Select 'smapts' database
2. Click "Import" tab
3. Choose 'database.sql' file
4. Click "Go"
```

### Step 4: Copy Files
```bash
# Copy project to web directory
Windows (XAMPP): C:\xampp\htdocs\smapts
Windows (WAMP):  C:\wamp64\www\smapts
Linux/Mac:       /var/www/html/smapts
```

### Step 5: Set Permissions
```bash
# For Linux/Mac only
cd /var/www/html/smapts
chmod -R 777 assets/uploads
```

### Step 6: Access Application
```bash
# Open browser and go to:
http://localhost/smapts/

# Login with:
Username: admin
Password: admin123
```

## ✅ Verification Checklist

- [ ] Apache is running
- [ ] MySQL is running
- [ ] Database 'smapts' created
- [ ] Database imported successfully
- [ ] Files copied to correct location
- [ ] Upload folders are writable
- [ ] Can access login page
- [ ] Can login successfully

## 🎓 Demo Accounts

| Role | Username | Password |
|------|----------|----------|
| Admin | admin | admin123 |
| Mentor | mentor1 | admin123 |
| Student | 1BI21IS001 | admin123 |

## 📱 Features to Test

1. **Admin**: Manage mentors and students
2. **Auto Allocation**: Click "Auto Allocate" in allocations page
3. **KPI Charts**: View student performance charts
4. **File Upload**: Upload student photo and resume
5. **Meetings**: Schedule mentor-student meetings
6. **Reports**: Export data to CSV

## 🔧 Common Issues

### "Cannot connect to database"
- Check MySQL is running
- Verify credentials in `config/database.php`

### "Upload failed"
- Check folder permissions
- Verify file size limits

### "Page not found"
- Check project folder name
- Verify .htaccess file exists

## 📞 Need Help?

Check README.txt for detailed documentation!
