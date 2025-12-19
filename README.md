# Record Keeping System

A comprehensive web-based Record Keeping System with role-based account management supporting Super Admin, Admin, and User roles.

## Features

### User Roles
- **Super Admin**: Full system access including user management, records management, and activity logs
- **Admin**: User and records management (cannot manage super admins)
- **User**: Can create and manage their own records

### Core Features
- **User Management**: Create, edit, delete, and manage user accounts with role-based permissions
- **Record Management**: Create, view, edit, and delete records with file upload support
- **Activity Logging**: Track all system activities (Super Admin only)
- **Secure Authentication**: Password hashing and session management
- **Modern UI**: Responsive design with Bootstrap 5
- **File Uploads**: Support for document and image uploads

## Installation

### Requirements
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache web server (XAMPP recommended)
- mod_rewrite enabled

### Setup Instructions

1. **Database Setup**
   - Open phpMyAdmin or MySQL command line
   - Import the database schema from `database/schema.sql`
   - The database will be created automatically

2. **Configuration**
   - Edit `config/database.php` if your database credentials differ from default:
     - Default: Host: localhost, User: root, Password: (empty), Database: record_keeping_system

3. **File Permissions**
   - Ensure the `uploads/` directory is writable (will be created automatically)

4. **Access the System**
   - Navigate to: `http://localhost/TMSD/`
   - Default login credentials:
     - Username: `superadmin`
     - Password: `admin123`

## Default Login Credentials

- **Username**: superadmin
- **Password**: admin123

**Important**: Change the default password after first login!

## Directory Structure

```
TMSD/
├── config/
│   ├── config.php          # Main configuration
│   └── database.php         # Database connection
├── database/
│   └── schema.sql           # Database schema
├── includes/
│   ├── header.php           # Page header and navigation
│   └── footer.php           # Page footer
├── uploads/                 # File uploads directory (auto-created)
├── index.php                # Dashboard
├── login.php                # Login page
├── logout.php               # Logout handler
├── users.php                # User management
├── records.php              # Records management
├── activity_logs.php        # Activity logs (Super Admin only)
├── profile.php              # User profile
└── README.md                # This file
```

## Security Features

- Password hashing using PHP's `password_hash()`
- SQL injection prevention using prepared statements
- XSS protection with `htmlspecialchars()`
- Session-based authentication
- Role-based access control
- Activity logging for audit trails
- File upload validation

## User Permissions

### Super Admin
- Full access to all features
- Can create/edit/delete any user (including other super admins)
- Can view all records
- Can view activity logs
- Can manage system settings

### Admin
- Can create/edit/delete users (except super admins)
- Can view all records
- Can edit/delete any record
- Cannot view activity logs

### User
- Can create/edit/delete own records only
- Can view own records only
- Can update own profile
- Cannot access user management

## File Upload

- Supported file types: PDF, DOC, DOCX, TXT, JPG, JPEG, PNG
- Maximum file size: 5MB
- Files are stored in the `uploads/` directory
- Original filenames are preserved with timestamp prefix

## Support

For issues or questions, please contact the system administrator.

## License

This system is proprietary software. All rights reserved.

