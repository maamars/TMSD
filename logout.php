<?php
require_once 'config/config.php';

if (isLoggedIn()) {
    $conn = getDBConnection();
    logActivity($conn, 'logout', 'users', $_SESSION['user_id'], 'User logged out');
    $conn->close();
}

session_destroy();
header('Location: login.php');
exit();
?>

