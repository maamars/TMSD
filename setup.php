<?php
/**
 * Setup Script for Record Keeping System
 * Run this file once to set up the database and create default admin user
 */

require_once 'config/database.php';

echo "<h2>Record Keeping System - Setup</h2>";

try {
    $conn = getDBConnection();
    
    // Database and tables are automatically created by getDBConnection()
    echo "<p style='color: green;'>✓ Database connection successful!</p>";
    echo "<p style='color: green;'>✓ Database and tables created automatically.</p>";
    
    // Check if super admin exists
    $result = $conn->query("SELECT id FROM users WHERE username = 'superadmin'");
    
    if ($result->num_rows == 0) {
        // Create super admin with correct password hash
        $password = 'admin123';
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt = $conn->prepare("INSERT INTO users (username, email, password, full_name, role, status) VALUES (?, ?, ?, ?, ?, ?)");
        $username = 'superadmin';
        $email = 'superadmin@system.com';
        $full_name = 'Super Administrator';
        $role = 'super_admin';
        $status = 'active';
        
        $stmt->bind_param("ssssss", $username, $email, $hashed_password, $full_name, $role, $status);
        
        if ($stmt->execute()) {
            echo "<p style='color: green;'>✓ Super admin user created successfully!</p>";
            echo "<p><strong>Default Login Credentials:</strong></p>";
            echo "<ul>";
            echo "<li>Username: <strong>superadmin</strong></li>";
            echo "<li>Password: <strong>admin123</strong></li>";
            echo "</ul>";
            echo "<p style='color: orange;'><strong>⚠ Important:</strong> Please change the default password after first login!</p>";
        } else {
            echo "<p style='color: red;'>Error creating super admin: " . $conn->error . "</p>";
        }
        $stmt->close();
    } else {
        echo "<p style='color: blue;'>Super admin user already exists.</p>";
        echo "<p><strong>Default Login Credentials:</strong></p>";
        echo "<ul>";
        echo "<li>Username: <strong>superadmin</strong></li>";
        echo "<li>Password: <strong>admin123</strong></li>";
        echo "</ul>";
    }
    
    // Check uploads directory
    if (!file_exists('uploads')) {
        mkdir('uploads', 0777, true);
        echo "<p style='color: green;'>✓ Uploads directory created.</p>";
    } else {
        echo "<p style='color: blue;'>✓ Uploads directory exists.</p>";
    }
    
    // Check if uploads directory is writable
    if (is_writable('uploads')) {
        echo "<p style='color: green;'>✓ Uploads directory is writable.</p>";
    } else {
        echo "<p style='color: red;'>✗ Uploads directory is not writable. Please set proper permissions.</p>";
    }
    
    echo "<hr>";
    echo "<p><strong>Setup Complete!</strong></p>";
    echo "<p><a href='login.php' style='background: #1e7f44; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Login Page</a></p>";
    
    $conn->close();
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
    echo "<p>Please check your database configuration in config/database.php</p>";
}
?>

