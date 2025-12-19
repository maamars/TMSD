# Quick Start - Run in Browser

## Step-by-Step Instructions

### Step 1: Start XAMPP Services

1. **Open XAMPP Control Panel**
   - Look for "XAMPP Control Panel" in your Start Menu
   - Or navigate to: `C:\xampp\xampp-control.exe`

2. **Start Apache**
   - Click the "Start" button next to Apache
   - Wait until it shows "Running" (green)

3. **Start MySQL**
   - Click the "Start" button next to MySQL
   - Wait until it shows "Running" (green)

### Step 2: Import Database

1. **Open phpMyAdmin**
   - In XAMPP Control Panel, click "Admin" button next to MySQL
   - Or open browser and go to: `http://localhost/phpmyadmin`

2. **Import the Database**
   - Click on "New" in the left sidebar (or "Databases" tab)
   - Database name: `record_keeping_system` (or any name you prefer)
   - Click "Create"
   - Select the database you just created
   - Click on "Import" tab at the top
   - Click "Choose File" button
   - Navigate to: `C:\xampp\htdocs\TMSD\database\schema.sql`
   - Click "Go" button at the bottom
   - Wait for "Import has been successfully finished" message

### Step 3: Run Setup (Create Default Admin)

1. **Open Setup Page**
   - Open your browser
   - Go to: `http://localhost/TMSD/setup.php`
   - This will create the default super admin user

### Step 4: Login to the System

1. **Open Login Page**
   - Go to: `http://localhost/TMSD/login.php`
   - Or simply: `http://localhost/TMSD/` (will redirect to login)

2. **Login Credentials**
   - **Username:** `superadmin`
   - **Password:** `admin123`

3. **Click "Sign In"**

### Step 5: You're In! 🎉

You should now see the Dashboard with:
- Statistics cards
- Recent records
- Navigation sidebar

## Quick Access URLs

- **Login:** http://localhost/TMSD/login.php
- **Dashboard:** http://localhost/TMSD/index.php (after login)
- **User Management:** http://localhost/TMSD/users.php (Admin/Super Admin only)
- **Records:** http://localhost/TMSD/records.php
- **Profile:** http://localhost/TMSD/profile.php

## Troubleshooting

### Apache won't start
- Check if port 80 is already in use
- In XAMPP Control Panel, click "Config" → "httpd.conf"
- Change `Listen 80` to `Listen 8080` (then use `http://localhost:8080/TMSD/`)

### MySQL won't start
- Check if port 3306 is already in use
- Make sure no other MySQL service is running

### Database connection error
- Make sure MySQL is running
- Check `config/database.php` for correct credentials
- Default: username `root`, password `` (empty)

### Page shows "404 Not Found"
- Make sure Apache is running
- Check the URL is correct: `http://localhost/TMSD/`
- Verify files are in `C:\xampp\htdocs\TMSD\`

### Login page shows database error
- Make sure you imported the database (Step 2)
- Run setup.php first (Step 3)

## Need Help?

Check the `README.md` or `SETUP_GUIDE.md` files for more detailed information.

