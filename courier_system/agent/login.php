<?php
session_start();
require_once '../config/database.php';

// Redirect if already logged in
if (isset($_SESSION['agent_logged_in']) && $_SESSION['agent_logged_in'] === true) {
    header("Location: dashboard.php");
    exit();
}

$error_message = '';
$warning_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = clean_input($_POST['username']);
    $password = $_POST['password'];

    // Check agent credentials - GET PASSWORD from database
    $stmt = $conn->prepare("SELECT agent_id, username, password, full_name, email, branch_location, city, is_active, approval_status FROM agents WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $agent = $result->fetch_assoc();
        
        // Check password - supports both bcrypt and MD5
        $password_valid = false;
        
        // Check if it's bcrypt (starts with $2y$ or $2a$)
        if (substr($agent['password'], 0, 4) === '$2y$' || substr($agent['password'], 0, 4) === '$2a$') {
            // Verify bcrypt password
            $password_valid = password_verify($password, $agent['password']);
        } else {
            // Verify MD5 password (legacy)
            $password_valid = ($agent['password'] === md5($password));
        }
        
        if ($password_valid) {
            // Check approval status first
            if ($agent['approval_status'] == 'pending') {
                $warning_message = "Your registration is pending approval from Administrator. You will receive an email once your account is approved. Please wait for approval before logging in.";
            } elseif ($agent['approval_status'] == 'rejected') {
                $error_message = "Your registration has been rejected. Please contact Administrator for more information.";
            } elseif ($agent['is_active'] == 0) {
                $error_message = "Your account has been deactivated. Please contact Administrator.";
            } elseif ($agent['approval_status'] == 'approved') {
                // Set session variables
                $_SESSION['agent_logged_in'] = true;
                $_SESSION['agent_id'] = $agent['agent_id'];
                $_SESSION['agent_username'] = $agent['username'];
                $_SESSION['agent_name'] = $agent['full_name'];
                $_SESSION['agent_email'] = $agent['email'];
                $_SESSION['agent_branch'] = $agent['branch_location'];
                $_SESSION['agent_city'] = $agent['city'];

                // Update last login
                $update_stmt = $conn->prepare("UPDATE agents SET last_login = NOW() WHERE agent_id = ?");
                $update_stmt->bind_param("i", $agent['agent_id']);
                $update_stmt->execute();
                $update_stmt->close();

                // Log activity
                log_activity('Agent', $agent['agent_id'], 'Login', 'Agent logged in successfully');

                // Redirect to dashboard
                header("Location: dashboard.php");
                exit();
            }
        } else {
            $error_message = "Invalid username or password.";
            
            // Log failed attempt
            log_activity('Agent', 0, 'Failed Login Attempt', "Failed login for username: $username");
        }
    } else {
        $error_message = "Invalid username or password.";
        
        // Log failed attempt
        log_activity('Agent', 0, 'Failed Login Attempt', "Failed login for username: $username");
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agent Login - Courier Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .login-container {
            max-width: 450px;
            margin: 0 auto;
        }
        .login-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
        }
        .login-header {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            color: white;
            padding: 40px 30px;
            text-align: center;
        }
        .login-header i {
            font-size: 60px;
            margin-bottom: 15px;
        }
        .login-header h2 {
            margin: 0;
            font-weight: 600;
        }
        .login-body {
            padding: 40px 30px;
        }
        .form-control:focus {
            border-color: #11998e;
            box-shadow: 0 0 0 0.2rem rgba(17, 153, 142, 0.25);
        }
        .btn-login {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            border: none;
            padding: 12px;
            font-weight: 600;
            transition: transform 0.2s;
        }
        .btn-login:hover {
            background: linear-gradient(135deg, #38ef7d 0%, #11998e 100%);
            transform: translateY(-2px);
        }
        .input-group-text {
            cursor: pointer;
            background-color: #f8f9fa;
        }
        .divider {
            text-align: center;
            margin: 20px 0;
            position: relative;
        }
        .divider::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
            background: #dee2e6;
        }
        .divider span {
            background: white;
            padding: 0 15px;
            position: relative;
            color: #6c757d;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="login-container">
            <div class="login-card">
                <div class="login-header">
                    <i class="fas fa-user-tie"></i>
                    <h2>Agent Login</h2>
                    <p class="mb-0">Courier Management System</p>
                </div>
                <div class="login-body">
                    <?php if ($error_message): ?>
                        <div class="alert alert-danger alert-dismissible fade show">
                            <i class="fas fa-exclamation-triangle"></i>
                            <?php echo $error_message; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if ($warning_message): ?>
                        <div class="alert alert-warning alert-dismissible fade show">
                            <i class="fas fa-clock"></i>
                            <?php echo $warning_message; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <div class="mb-3">
                            <label class="form-label">
                                <i class="fas fa-user"></i> Username
                            </label>
                            <input type="text" class="form-control" name="username" required placeholder="Enter your username" autofocus>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">
                                <i class="fas fa-lock"></i> Password
                            </label>
                            <div class="input-group">
                                <input type="password" class="form-control" name="password" id="password" required placeholder="Enter your password">
                                <span class="input-group-text" onclick="togglePassword()">
                                    <i class="fas fa-eye" id="password-icon"></i>
                                </span>
                            </div>
                        </div>

                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="remember">
                            <label class="form-check-label" for="remember">Remember me</label>
                        </div>

                        <button type="submit" class="btn btn-login btn-primary w-100">
                            <i class="fas fa-sign-in-alt"></i> Login
                        </button>
                    </form>

                    <div class="divider">
                        <span>OR</span>
                    </div>

                    <div class="text-center">
                        <p class="text-muted mb-2">Don't have an account?</p>
                        <a href="register.php" class="btn btn-outline-success w-100">
                            <i class="fas fa-user-plus"></i> Register as Agent
                        </a>
                    </div>

                    <div class="text-center mt-3">
                        <a href="../index.php" class="text-muted">
                            <i class="fas fa-home"></i> Back to Home
                        </a>
                    </div>
                </div>
            </div>

            <div class="text-center mt-4">
                <p class="text-white">
                    <small>
                        <i class="fas fa-user-shield"></i> Are you an Admin? 
                        <a href="../admin/login.php" class="text-white fw-bold">Login Here</a>
                    </small>
                </p>
                <p class="text-white">
                    <small>
                        <i class="fas fa-users"></i> Customer Login? 
                        <a href="../user/login.php" class="text-white fw-bold">Click Here</a>
                    </small>
                </p>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function togglePassword() {
            const field = document.getElementById('password');
            const icon = document.getElementById('password-icon');
            
            if (field.type === 'password') {
                field.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                field.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
    </script>
</body>
</html>