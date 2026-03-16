<?php
require_once 'config/config.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: index.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = sanitizeInput($_POST['full_name'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($full_name) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } else {
        $conn = getDBConnection();

        // Auto-generate a username from the email (before @) and ensure uniqueness
        $baseUsername = strstr($email, '@', true);
        if ($baseUsername === false || $baseUsername === '') {
            $baseUsername = preg_replace('/[^a-zA-Z0-9]/', '', $full_name);
        }
        if ($baseUsername === '') {
            $baseUsername = 'user';
        }

        $username = $baseUsername;
        $suffix = 1;
        $stmtCheckUsername = $conn->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
        while (true) {
            $stmtCheckUsername->execute([$username]);
            if (!$stmtCheckUsername->fetch()) {
                break;
            }
            $username = $baseUsername . $suffix;
            $suffix++;
        }

        // Check if email already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);

        if ($stmt->fetch()) {
            $error = 'Email is already taken.';
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $role = 'user';
            $status = 'active';
            $created_by = null;

            $stmtInsert = $conn->prepare("INSERT INTO users (username, email, password, full_name, role, status, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)");

            if ($stmtInsert->execute([$username, $email, $hashed_password, $full_name, $role, $status, $created_by])) {
                $new_user_id = $conn->lastInsertId();
                logActivity($conn, 'create', 'users', $new_user_id, "Self-registered user: $username");
                $conn = null;

                header('Location: login.php?registered=1');
                exit();
            } else {
                $error = 'Error creating account.';
            }
        }

        $conn = null;
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    <?php
    // Load color configuration - using our global TMSD palette values
    $colors = require __DIR__ . '/config/colors.php';
    ?>
    <style>
        :root {
            --primary-color: #596E31;
            --primary-dark: #3F4E22;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html {
            background-color: #F4F7EF;
            /* Matches start of the body gradient to prevent white flash between page loads */
        }

        body {
            background: linear-gradient(135deg, #F4F7EF 0%, #ECF5D7 50%, #BDDB75 100%);
            background-attachment: fixed;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
            font-family: 'Inter', sans-serif;
            position: relative;
        }

        /* Animated background glow */
        body::before {
            content: '';
            position: fixed;
            top: -20%;
            left: -10%;
            width: 60%;
            height: 60%;
            background: radial-gradient(circle, rgba(142, 168, 45, 0.15) 0%, transparent 70%);
            z-index: 0;
            pointer-events: none;
            animation: pulse 10s infinite alternate;
        }

        @keyframes pulse {
            0% {
                transform: scale(1);
                opacity: 0.5;
            }

            100% {
                transform: scale(1.1);
                opacity: 0.8;
            }
        }

        .login-wrapper {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 420px;
            animation: fadeIn 0.4s ease-out;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .login-card {
            background: rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.4);
            border-radius: 28px;
            box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.07);
            padding: 40px;
            width: 100%;
            transition: transform 0.4s ease, background 0.4s ease;
        }

        .login-card:hover {
            transform: translateY(-3px);
            background: rgba(255, 255, 255, 0.85);
        }

        .logo-container {
            text-align: center;
            margin-bottom: 24px;
        }

        .logo-container img {
            width: 90px;
            height: 90px;
            object-fit: contain;
            filter: drop-shadow(0 10px 15px rgba(0, 0, 0, 0.2));
            animation: floatLogo 3s ease-in-out infinite;
        }

        @keyframes floatLogo {
            0% {
                transform: translateY(0px) scale(1);
                filter: drop-shadow(0 10px 15px rgba(0, 0, 0, 0.2));
            }

            50% {
                transform: translateY(-8px) scale(1.02);
                filter: drop-shadow(0 15px 20px rgba(0, 0, 0, 0.15));
            }

            100% {
                transform: translateY(0px) scale(1);
                filter: drop-shadow(0 10px 15px rgba(0, 0, 0, 0.2));
            }
        }

        .welcome-text {
            color: #6c757d;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            text-align: center;
            margin-bottom: 8px;
        }

        .signin-title {
            color: var(--primary-dark);
            font-family: 'Poppins', sans-serif;
            font-weight: 700;
            font-size: 24px;
            margin-bottom: 30px;
            text-align: center;
            letter-spacing: -0.01em;
        }

        .form-label {
            font-weight: 600;
            color: #333333;
            margin-bottom: 8px;
            font-size: 13px;
            display: block;
        }

        .form-control {
            background: rgba(255, 255, 255, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.5);
            border-radius: 14px;
            padding: 12px 16px;
            font-size: 13.5px;
            transition: all 0.3s;
        }

        .form-control:focus {
            background: rgba(255, 255, 255, 0.95);
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(89, 110, 49, 0.15);
            outline: none;
        }

        .mb-3 {
            margin-bottom: 20px !important;
        }

        .btn-signin {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            border: none;
            padding: 14px;
            border-radius: 14px;
            font-weight: 700;
            color: white;
            width: 100%;
            font-size: 13px;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 4px 15px rgba(89, 110, 49, 0.2) !important;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-top: 10px;
        }

        .btn-signin:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(89, 110, 49, 0.3) !important;
            filter: brightness(1.1);
        }

        .signup-link {
            text-align: center;
            margin-top: 25px;
            color: #6c757d;
            font-size: 13px;
        }

        .signup-link a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 600;
        }

        .signup-link a:hover {
            text-decoration: underline;
        }

        .alert {
            border-radius: 14px;
            padding: 12px 16px;
            font-size: 13px;
            font-weight: 500;
            margin-bottom: 24px;
            border: none;
        }

        .alert-danger {
            background: rgba(220, 53, 69, 0.1);
            color: #dc3545;
        }

        .alert-success {
            background: rgba(47, 159, 86, 0.1);
            color: #2f9f56;
        }
    </style>
</head>

<body>
    <div class="login-wrapper">
        <div class="login-card">
            <div class="logo-container">
                <img src="img/NCIP LOGO.png" alt="NCIP Logo">
            </div>

            <div class="welcome-text">Create your account</div>
            <div class="signin-title">Sign up</div>

            <?php if ($error): ?>
                <div class="alert alert-danger" role="alert">
                    <i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="mb-3">
                    <label for="full_name" class="form-label">Full Name</label>
                    <input type="text" class="form-control" id="full_name" name="full_name" required>
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" class="form-control" id="email" name="email" required>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" class="form-control" id="password" name="password" required>
                </div>

                <div class="mb-3">
                    <label for="confirm_password" class="form-label">Confirm Password</label>
                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                </div>

                <button type="submit" class="btn-signin">
                    Sign up
                </button>
            </form>

            <div class="signup-link">
                Already have an account? <a href="login.php">Sign in</a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>