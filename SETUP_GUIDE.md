# Setup Guide - Record Keeping System

## Quick Start with XAMPP

### Option 1: Use XAMPP Apache (Recommended)

1. **Start XAMPP Control Panel**
2. **Start Apache** and **MySQL** services
3. **Import Database:**
   - Open phpMyAdmin: http://localhost/phpmyadmin
   - Click "New" to create a database (or use existing)
   - Click "Import" tab
   - Select `database/schema.sql`
   - Click "Go"
4. **Run Setup:**
   - Visit: http://localhost/TMSD/setup.php
   - This will create the default super admin user
5. **Login:**
   - Visit: http://localhost/TMSD/login.php
   - Username: `superadmin`
   - Password: `admin123`

### Option 2: Use PHP Built-in Server (For Development)

If you need to use PHP's built-in server with Xdebug:

1. **Add PHP to PATH (Windows):**
   - Press `Win + X` → System → Advanced system settings
   - Click "Environment Variables"
   - Under "System Variables", find "Path" and click "Edit"
   - Click "New" and add: `C:\xampp\php`
   - Click "OK" on all dialogs
   - **Restart your IDE/terminal**

2. **Verify PHP is in PATH:**
   ```powershell
   php -v
   ```

3. **Run the server:**
   ```powershell
   php -S localhost:8000 -t .
   ```

### Option 3: Configure IDE to Use Full PHP Path

If you're using VS Code or another IDE with Xdebug:

1. **Update your IDE settings** to use: `C:\xampp\php\php.exe`
2. **For VS Code**, update `.vscode/launch.json`:
   ```json
   {
       "version": "0.2.0",
       "configurations": [
           {
               "name": "Listen for Xdebug",
               "type": "php",
               "request": "launch",
               "port": 9003,
               "pathMappings": {
                   "/": "${workspaceFolder}"
               },
               "xdebugSettings": {
                   "max_data": 65535
               }
           }
       ]
   }
   ```

## Database Configuration

Edit `config/database.php` if your MySQL settings differ:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');        // Your MySQL username
define('DB_PASS', '');            // Your MySQL password
define('DB_NAME', 'record_keeping_system');
```

## Xdebug Configuration (Optional)

If you want to use Xdebug with XAMPP:

1. **Check if Xdebug is installed:**
   ```powershell
   C:\xampp\php\php.exe -m | findstr xdebug
   ```

2. **If not installed**, download Xdebug from: https://xdebug.org/download
   - Match your PHP version
   - Place `php_xdebug.dll` in `C:\xampp\php\ext\`
   - Add to `php.ini`:
     ```ini
     [XDebug]
     zend_extension = php_xdebug.dll
     xdebug.mode = debug
     xdebug.start_with_request = yes
     xdebug.client_host = 127.0.0.1
     xdebug.client_port = 9003
     ```

## Troubleshooting

### PHP Not Found Error
- **Solution:** Add `C:\xampp\php` to your system PATH (see Option 2 above)
- **Or:** Use XAMPP's Apache server instead (Option 1)

### Database Connection Error
- Check MySQL is running in XAMPP Control Panel
- Verify database credentials in `config/database.php`
- Ensure database `record_keeping_system` exists

### Permission Errors
- Ensure `uploads/` directory is writable
- On Windows, right-click folder → Properties → Security → Edit permissions

### Session Issues
- Clear browser cookies
- Check `php.ini` session settings
- Ensure `session.save_path` is writable

## Default Login Credentials

- **Username:** superadmin
- **Password:** admin123

⚠️ **Important:** Change the default password after first login!

