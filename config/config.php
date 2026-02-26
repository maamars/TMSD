<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Application configuration
define('APP_NAME', 'Record Keeping System');
define('APP_VERSION', '1.0.0');
$protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? "https" : "http";
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$req_uri = $_SERVER['REQUEST_URI'] ?? '/';
// This assumes the script is running from the root of the project or handles subdirs
$base_url = $protocol . "://" . $host . "/";
define('BASE_URL', $base_url);

// File upload configuration
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('MAX_FILE_SIZE', 5242880); // 5MB

// Security
define('SESSION_TIMEOUT', 3600); // 1 hour

// Include database connection
require_once __DIR__ . '/database.php';

// Helper functions
function isLoggedIn()
{
    return isset($_SESSION['user_id']) && isset($_SESSION['user_role']);
}

function requireLogin()
{
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . 'login.php');
        exit();
    }
}

function requireRole($allowedRoles)
{
    requireLogin();
    if (!in_array($_SESSION['user_role'], $allowedRoles)) {
        header('Location: ' . BASE_URL . 'index.php');
        exit();
    }
}

function logActivity($conn, $action, $table_name = null, $record_id = null, $details = null)
{
    $user_id = $_SESSION['user_id'] ?? null;
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;

    $stmt = $conn->prepare("INSERT INTO activity_logs (user_id, action, table_name, record_id, details, ip_address) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ississ", $user_id, $action, $table_name, $record_id, $details, $ip_address);
    $stmt->execute();
    $stmt->close();
}

function sanitizeInput($data)
{
    return htmlspecialchars(strip_tags(trim($data)));
}
?>