# Smart Tracking System - Biometric Attendance Management

A comprehensive web-based biometric attendance management system designed to streamline student attendance tracking using unique identification codes and time-based attendance windows.

## Features

### Core Functionality
- **Student Registration & Enrollment** - Register students and enroll devices to student records
- **Biometric Attendance Tracking** - Mark attendance with time-in and time-out timestamps
- **Admin Dashboard** - Comprehensive admin interface for system management
- **Student Portal** - Dedicated student interface for viewing attendance records
- **Teacher Dashboard** - Teachers can view and manage class attendance data
- **Attendance Reports** - Generate and download detailed attendance reports

### System Features
- **Device Management** - Register and manage biometric devices per student
- **Attendance Windows** - Enforce configured time windows for attendance marking
- **Duplicate Prevention** - Prevent multiple time-in/time-out entries on the same day
- **Database Validation** - Verify student enrollment before marking attendance
- **Secure Authentication** - Role-based login system for admins, teachers, and students
- **SMS Notifications** - Send enrollment confirmation and attendance alerts via SMS

## File Structure

```
├── admin_login.php              # Admin authentication
├── dashboard.php                # Admin dashboard
├── student_login.php            # Student login interface
├── student_dashboard.php        # Student attendance view
├── teacher_login.php            # Teacher authentication
├── teacher_dashboard.php        # Teacher class management
├── db.php                       # Database configuration
├── functions.php                # Helper functions
├── header.php                   # Common header component
├── footer.php                   # Common footer component
├── enroll_student.php           # Student enrollment interface
├── enroll.php                   # Enrollment processor
├── search_student.php           # Student search utility
├── search_attendance.php        # Attendance search/records
├── manage_teachers.php          # Teacher management
├── student_operations.php       # Student CRUD operations
├── download_report.php          # Report download functionality
├── logout.php                   # Session logout
├── help.php                     # User help/documentation
├── index.php                    # System entry point
└── README.md                    # This file
```

## Installation & Setup

### Prerequisites
- PHP 7.0 or higher
- MySQL/MariaDB
- Apache Web Server (XAMPP recommended)
- Web browser with JavaScript enabled

### Configuration

1. **Database Setup**
   - Create a MySQL database named `biometric_attendance_system`
   - Update database credentials in `db.php`

2. **XAMPP Setup**
   - Place this project folder in `D:\xampp\htdocs\data\`
   - Start Apache and MySQL services from XAMPP Control Panel

3. **Access the System**
   - Open browser and navigate to: `http://localhost/data/index.php`

## User Roles

### Admin
- Manage the entire system
- Create and manage user accounts
- Configure attendance settings
- View system-wide reports
- Manage teachers and students

### Teacher
- View class attendance records
- Download attendance reports
- Manage student attendance for assigned classes
- Export attendance data

### Student
- View personal attendance records
- Enroll biometric devices
- Check attendance history
- Receive notifications

## ID Format

Student device IDs follow this format:
```
CCSSRRRX
Where:
  CC   = Class number (2 digits)
  SS   = Section (2 digits)
  RRR  = Roll number (3 digits)
  X    = Device identifier (1 digit)
```

Example: `0100201A0001`
- Class: 01
- Section: 02
- Roll: 001
- Device: A
- Serial: 0001

## API Endpoints

The system processes attendance requests through standardized JSON payloads:

### Enrollment
```json
{
  "id": "0100201A0001",
  "action": "enrollment"
}
```

### Search/Attendance
```json
{
  "id": "0100201A0001",
  "action": "search"
}
```

## Support & Help

For assistance with the system, refer to:
- **Help Page**: Access via the help.php link in the navigation menu
- **Admin Dashboard**: Review configured settings and documentation
- **System Logs**: Check application logs for troubleshooting

## Security Considerations

- All passwords are stored securely using hashing
- Session-based authentication prevents unauthorized access
- Database queries use prepared statements to prevent SQL injection
- Input validation on all user-facing forms
- Role-based access control for different user types

## Troubleshooting

| Issue | Solution |
|-------|----------|
| Database connection error | Check credentials in db.php and ensure MySQL is running |
| Cannot enroll student | Verify student exists and no device already enrolled |
| Attendance not marking | Check if within attendance time window and not already marked |
| Login issues | Clear browser cache and cookies, check user credentials |

## License

This project is developed for educational and institutional use.

## Version

Version 1.0 - December 2025
