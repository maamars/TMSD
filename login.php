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
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    <?php
    // Load color configuration
    $colors = require __DIR__ . '/config/colors.php';
    if (!is_array($colors)) {
        $colors = [
            'primary' => '#1F7A4C',
            'primary-dark' => '#1C2B25',
            'primary-light' => '#2E9E6F',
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
            background-color:
                <?php echo $colors['background']; ?>
            ;
            background-image: linear-gradient(135deg,
                    <?php echo $colors['background']; ?>
                    0%, #ffffff 40%,
                    <?php echo $colors['accent']; ?>
                    100%), url('img/BG.png');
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
            font-family: 'Inter', sans-serif;
            font-size: 14px;
            line-height: 1.5;
        }

        @media (max-width: 575.98px) {
            body {
                font-size: 13px;
            }
        }

        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.4);
            z-index: 0;
        }

        .login-wrapper {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            width: 100%;
            max-width: 350px;
            /* Reduced from 400px */
        }

        .logo-container {
            text-align: center;
            width: 100%;
            margin-bottom: 15px;
            /* Reduced margin */
            position: relative;
            z-index: 10;
        }

        .logo-container img {
            width: 90px;
            /* Reduced from 120px */
            height: 90px;
            border-radius: 50%;
            object-fit: cover;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .login-card {
            background: rgba(255, 255, 255, 0.98);
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.25);
            padding: 25px 25px 20px;
            /* Reduced padding */
            max-width: 350px;
            /* Reduced width */
            width: 100%;
            position: relative;
            z-index: 1;
            backdrop-filter: blur(5px);
            flex-shrink: 0;
            display: flex;
            flex-direction: column;
        }

        .welcome-text {
            color:
                <?php echo $colors['primary']; ?>
            ;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 4px;
            text-align: center;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .signin-title {
            color: #212529;
            font-weight: 700;
            font-size: 18px;
            /* Reduced from 20px */
            margin-bottom: 15px;
            text-align: center;
        }

        .form-label {
            font-weight: 600;
            color: #495057;
            margin-bottom: 4px;
            font-size: 12.5px;
        }

        .form-control {
            padding: 8px 12px;
            /* Reduced padding */
            border-radius: 6px;
            border: 1px solid #ced4da;
            font-size: 13.5px;
        }

        .mb-3 {
            margin-bottom: 12px !important;
            /* Reduced margin */
        }

        .form-control:focus {
            border-color:
                <?php echo $colors['primary']; ?>
            ;
            box-shadow: 0 0 0 0.2rem rgba(26, 84, 144, 0.15);
        }

        .password-toggle {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #6c757d;
            cursor: pointer;
            padding: 5px;
            display: flex;
            align-items: center;
        }

        .password-toggle:hover {
            color:
                <?php echo $colors['primary']; ?>
            ;
        }

        .password-wrapper {
            position: relative;
        }

        .form-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            margin-top: 8px;
            font-size: 12.5px;
        }

        .remember-me {
            display: flex;
            align-items: center;
            gap: 5px;
            color: #555;
        }

        .remember-me input[type="checkbox"] {
            width: 15px;
            height: 15px;
            cursor: pointer;
            border-radius: 4px;
            border: 1px solid #ced4da;
        }

        .forgot-password {
            color:
                <?php echo $colors['primary']; ?>
            ;
            text-decoration: none;
            font-weight: 500;
        }

        .forgot-password:hover {
            text-decoration: underline;
        }

        .btn-signin {
            background-color:
                <?php echo $colors['primary']; ?>
            ;
            border: none;
            padding: 9px;
            /* Reduced padding */
            border-radius: 6px;
            font-weight: 600;
            color: white;
            width: 100%;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.2s;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .btn-signin:hover {
            background-color:
                <?php echo $colors['primary-dark']; ?>
            ;
            transform: translateY(-1px);
            box-shadow: 0 5px 10px rgba(0, 0, 0, 0.15);
        }

        .btn-signin:active {
            transform: translateY(0);
        }

        .signup-link {
            text-align: center;
            margin-top: 15px;
            color: #6c757d;
            font-size: 12.5px;
        }

        .login-card .text-center {
            margin-top: 12px;
        }

        .signup-link a {
            color:
                <?php echo $colors['primary']; ?>
            ;
            text-decoration: none;
            font-weight: 600;
        }

        .signup-link a:hover {
            text-decoration: underline;
        }

        .alert {
            margin-bottom: 15px;
            border-radius: 6px;
            padding: 8px 12px;
            font-size: 13px;
        }
    </style>
</head>

<body>
    <div class="login-wrapper">
        <div class="login-card">
            <div class="logo-container">
                <img src="img/NCIP LOGO.png" alt="NCIP Logo">
            </div>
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
                    <input type="text" class="form-control" id="username" name="username"
                        placeholder="Email or phone number" required autofocus>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <div class="password-wrapper">
                        <input type="password" class="form-control" id="password" name="password"
                            placeholder="Enter password" required>
                        <button type="button" class="password-toggle" onclick="togglePassword()">
                            <i class="bi bi-eye" id="eyeIcon"></i>
                        </button>
                    </div>
                </div>

                <div class="form-options">
                    <div class="remember-me">
                        <input type="checkbox" id="remember" name="remember">
                        <label for="remember" style="margin: 0; font-weight: normal; cursor: pointer;">Remember
                            me</label>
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