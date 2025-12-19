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
            $stmtCheckUsername->bind_param("s", $username);
            $stmtCheckUsername->execute();
            $resUser = $stmtCheckUsername->get_result();
            if ($resUser->num_rows === 0) {
                break;
            }
            $username = $baseUsername . $suffix;
            $suffix++;
        }
        $stmtCheckUsername->close();

        // Check if email already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $error = 'Email is already taken.';
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $role = 'user';
            $status = 'active';
            $created_by = null;

            $stmtInsert = $conn->prepare("INSERT INTO users (username, email, password, full_name, role, status, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmtInsert->bind_param("ssssssi", $username, $email, $hashed_password, $full_name, $role, $status, $created_by);

            if ($stmtInsert->execute()) {
                $new_user_id = $conn->insert_id;
                logActivity($conn, 'create', 'users', $new_user_id, "Self-registered user: $username");
                $stmtInsert->close();
                $stmt->close();
                $conn->close();

                header('Location: login.php?registered=1');
                exit();
            } else {
                $error = 'Error creating account: ' . $conn->error;
            }
            $stmtInsert->close();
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
    <title>Sign Up - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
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
            z-index: 1;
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
            backdrop-filter: blur(10px);
            flex-shrink: 0;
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


