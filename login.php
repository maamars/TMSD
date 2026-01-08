<?php
require_once 'config/config.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: index.php');
    exit();
}

$error = '';
$success = '';

// Detect first-time visitor for dynamic welcome text
$isFirstVisit = !isset($_COOKIE['tmsd_visited']);
// Set a long-lived cookie so next time it's considered a returning visit
setcookie('tmsd_visited', '1', time() + (365 * 24 * 60 * 60), '/');

// Check if redirected after successful registration
if (isset($_GET['registered']) && $_GET['registered'] == '1') {
    $success = 'Account created successfully. You can now sign in.';
}


if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = sanitizeInput($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password.';
    } else {
        $conn = getDBConnection();
        $stmt = $conn->prepare("SELECT id, username, email, password, full_name, role, status FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            
            if ($user['status'] == 'inactive') {
                $error = 'Your account is inactive. Please contact administrator.';
            } elseif (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['login_time'] = time();
                
                logActivity($conn, 'login', 'users', $user['id'], 'User logged in');
                 
                header('Location: index.php');
                exit();
            } else {
                $error = 'Invalid username or password.';
            }
        } else {
            $error = 'Invalid username or password.';
        }
        
        $stmt->close();
        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <?php
    // Load color configuration
    $colors = require __DIR__ . '/config/colors.php';
    if (!is_array($colors)) {
        $colors = [
            'primary' => '#1a5490',
            'primary-dark' => '#0d3a5f',
            'primary-light' => '#2d6ba8',
        ];
    }
    ?>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background-image: url('img/BG.png');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            background-attachment: fixed;
            height: 100vh;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            position: relative;
            padding: 10px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-size: 17px;
            line-height: 1.6;
        }

        @media (max-width: 575.98px) {
            body { font-size: 16px; }
        }
        
        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            /* Palette-based overlay for better contrast */
            background: rgba(0, 0, 0, 0.18);
            z-index: 0;
        }
        
        .login-wrapper {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            width: 100%;
            max-width: 450px;
        }
        
        .logo-container {
            text-align: center;
            position: absolute;
            top: -100px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 10;
            width: 180px;
            height: 180px;
        }
        
        .logo-container img {
            width: 180px;
            height: 180px;
            border-radius: 50%;
            object-fit: cover;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            background: white;
            border: 4px solid white;
        }
        
        .login-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
            padding: 25px;
            padding-top: 105px;
            max-width: 450px;
            width: 100%;
            position: relative;
            z-index: 1;
            backdrop-filter: blur(10px);
            flex-shrink: 0;
            margin-top: 0;
        }
        
        .welcome-text {
            color: <?php echo $colors['primary']; ?>;
            font-size: 16px;
            margin-bottom: 5px;
            text-align: center;
        }
        
        .signin-title {
            color: #000;
            font-weight: 700;
            font-size: 24px;
            margin-bottom: 16px;
            text-align: center;
        }
        
        .form-label {
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
        }
        
        .form-control {
            padding: 10px 15px;
            border-radius: 8px;
            border: 1px solid #ddd;
            font-size: 16px;
        }
        
        .mb-3 {
            margin-bottom: 15px !important;
        }
        
        .form-control:focus {
            border-color: <?php echo $colors['primary']; ?>;
            box-shadow: 0 0 0 0.2rem rgba(0, 0, 0, 0.08);
        }
        
        .password-toggle {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #6c757d;
            cursor: pointer;
            padding: 5px;
        }
        
        .password-toggle:hover {
            color: <?php echo $colors['primary']; ?>;
        }
        
        .password-wrapper {
            position: relative;
        }
        
        .form-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            margin-top: 8px;
        }
        
        .remember-me {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .remember-me input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }
        
        .forgot-password {
            color: #007bff;
            text-decoration: none;
            font-size: 16px;
        }
        
        .forgot-password:hover {
            text-decoration: underline;
            color: #0056b3;
        }
        
        .btn-signin {
            background-color: <?php echo $colors['primary-dark']; ?>;
            border: none;
            padding: 12px;
            border-radius: 8px;
            font-weight: 600;
            color: white;
            width: 100%;
            font-size: 17px;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        
        .btn-signin:hover {
            background-color: <?php echo $colors['primary']; ?>;
            color: white;
        }
        
        .signup-link {
            text-align: center;
            margin-top: 15px;
            color: #6c757d;
            font-size: 15px;
        }
        
        .login-card .text-center {
            margin-top: 10px;
        }
        
        .signup-link a {
            color: #007bff;
            text-decoration: none;
            font-weight: 500;
        }
        
        .signup-link a:hover {
            text-decoration: underline;
        }
        
        .alert {
            margin-bottom: 20px;
            border-radius: 8px;
        }
    </style>
</head>
<body>
    <div class="login-wrapper">
        <div class="logo-container">
            <img src="img/NCIP LOGO.png" alt="NCIP Logo">
        </div>
        
        <div class="login-card">
        <div class="welcome-text">
            <?php echo $isFirstVisit ? 'Welcome to TMSD System' : 'Welcome back to TMSD System'; ?>
        </div>
        <div class="signin-title">Please Sign in</div>
        
        <?php if ($success): ?>
        <div class="alert alert-success" role="alert">
            <i class="bi bi-check-circle"></i> <?php echo $success; ?>
        </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
        <div class="alert alert-danger" role="alert">
            <i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?>
        </div>
        <?php endif; ?>
        
        <form method="POST" action="" id="loginForm">
            <div class="mb-3">
                <label for="username" class="form-label">Login</label>
                <input type="text" class="form-control" id="username" name="username" placeholder="Email or phone number" required autofocus>
            </div>
            
            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <div class="password-wrapper">
                    <input type="password" class="form-control" id="password" name="password" placeholder="Enter password" required>
                    <button type="button" class="password-toggle" onclick="togglePassword()">
                        <i class="bi bi-eye" id="eyeIcon"></i>
                    </button>
                </div>
            </div>
            
            <div class="form-options">
                <div class="remember-me">
                    <input type="checkbox" id="remember" name="remember">
                    <label for="remember" style="margin: 0; font-weight: normal; cursor: pointer;">Remember me</label>
                </div>
                <a href="#" class="forgot-password">Forgot password?</a>
            </div>
            
            <button type="submit" class="btn-signin">
                Sign in
            </button>
        </form>
        
        <div class="signup-link">
            Don't have an account? <a href="register.php">Sign up now</a>
        </div>
        
        <div class="text-center mt-3">
            <small class="text-muted" style="font-size: 14px;">Default: superadmin / admin123</small>
        </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const eyeIcon = document.getElementById('eyeIcon');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                eyeIcon.classList.remove('bi-eye');
                eyeIcon.classList.add('bi-eye-slash');
            } else {
                passwordInput.type = 'password';
                eyeIcon.classList.remove('bi-eye-slash');
                eyeIcon.classList.add('bi-eye');
            }
        }
    </script>
</body>
</html>

