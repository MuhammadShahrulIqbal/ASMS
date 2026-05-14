# ASMS - Administrative School Management System

## Overview
The Administrative School Management System (ASMS) is a comprehensive web-based application designed to streamline school administration tasks, manage teacher data, track attendance, and facilitate communication between administrators and teachers.

## Features
- **User Authentication**: Secure login system with role-based access control
- **Dashboard**: Real-time statistics and reports for administrators and teachers
- **Teacher Management**: Complete biodata management for teaching staff
- **Attendance Tracking**: Monitor and report teacher attendance
- **Calendar Management**: School events and scheduling
- **Report Generation**: Generate RPH and attendance reports

## Security Features Implemented
- Password hashing using PHP's `password_hash()` and `password_verify()`
- SQL injection prevention with prepared statements
- Input validation and sanitization
- Session-based authentication
- Role-based access control

## Installation

### Prerequisites
- XAMPP/WAMP/MAMP server environment
- PHP 7.4 or higher
- MySQL/MariaDB database
- Web browser (Chrome, Firefox, Safari, Edge)

### Setup Instructions

1. **Database Setup**
   ```bash
   # Import the database schema
   mysql -u root -p < database_setup.sql
   ```

2. **File Placement**
   - Copy all files to your web server directory (e.g., `htdocs/ASMS/`)
   - Ensure the `Gambar/` folder exists with required logos

3. **Configuration**
   - Update `db.php` with your database credentials if different from default
   - Default XAMPP credentials: username `root`, password empty

4. **Access the System**
   - Open your browser and navigate to `http://localhost/ASMS/`
   - Default admin login:
     - Email: `admin@asms.com`
     - Password: `password`
     - Role: `Administrator`

## Default Users
After database setup, these test accounts are available:

| Email | Password | Role |
|-------|----------|------|
| admin@asms.com | password | Administrator |
| ahmadjais@asms.com | password | Guru |
| sitiaminah@asms.com | password | Guru |
| ridzuan@asms.com | password | Pentadbir |

## File Structure
```
ASMS/
├── db.php                    # Database connection
├── auth_helper.php           # Authentication helper functions
├── login.php                 # Login page with authentication
├── logout.php                # Logout handler
├── admindashboard.php        # Admin dashboard
├── teacherdashboard.php      # Teacher dashboard
├── adminurusbiodataguru.php  # Teacher management
├── adminlaporankehadiran.php # Attendance reports
├── adminurusbiodatapentadbir.php # Admin management
├── urustakwim.php          # Calendar management
├── external.css             # Common styles
├── database_setup.sql        # Database schema
├── index.html               # Landing page
└── Gambar/                 # Images and logos
```

## Security Notes
- All passwords are hashed using PHP's secure password hashing
- Database queries use prepared statements to prevent SQL injection
- User input is validated and sanitized
- Session management prevents unauthorized access
- Role-based permissions ensure users only access appropriate features

## Browser Compatibility
- Chrome 80+
- Firefox 75+
- Safari 13+
- Edge 80+

## Support
For technical support or issues, please check the error logs in your XAMPP control panel and ensure all database credentials are correctly configured.

## License
This project is for educational and institutional use. Please refer to your institution's guidelines for usage policies.
