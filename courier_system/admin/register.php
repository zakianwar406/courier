<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Registration - Courier Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .register-container {
            max-width: 600px;
            margin: 50px auto;
        }
        .register-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
        }
        .register-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px 30px;
            text-align: center;
        }
        .register-header i {
            font-size: 50px;
            margin-bottom: 15px;
        }
        .register-header h2 {
            margin: 0;
            font-weight: 600;
        }
        .register-body {
            padding: 40px 30px;
        }
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .btn-register {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            padding: 12px;
            font-weight: 600;
            transition: transform 0.2s;
        }
        .btn-register:hover {
            background: linear-gradient(135deg, #764ba2 0%, #667eea 100%);
            transform: translateY(-2px);
        }
        .alert-info {
            background-color: #e7f3ff;
            border-color: #b3d9ff;
            color: #004085;
        }
        .password-strength {
            height: 5px;
            border-radius: 3px;
            margin-top: 5px;
            transition: all 0.3s;
        }
        .strength-weak { background-color: #dc3545; width: 33%; }
        .strength-medium { background-color: #ffc107; width: 66%; }
        .strength-strong { background-color: #28a745; width: 100%; }
        .input-group-text {
            cursor: pointer;
        }
        .error-message {
            color: #dc3545;
            font-size: 0.875rem;
            margin-top: 5px;
            display: none;
        }
        .form-control.is-invalid {
            border-color: #dc3545;
        }
        .form-control.is-valid {
            border-color: #28a745;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="register-container">
            <div class="register-card">
                <div class="register-header">
                    <i class="fas fa-user-shield"></i>
                    <h2>Admin Registration</h2>
                    <p class="mb-0">Request Admin Access</p>
                </div>
                <div class="register-body">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        <strong>Note:</strong> Admin registration requires approval from Super Administrator. You will be notified once your request is reviewed.
                    </div>

                    <?php
                    require_once '../config/database.php';

                    $success_message = '';
                    $error_message = '';

                    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
                        // Get form data
                        $username = clean_input($_POST['username']);
                        $password = $_POST['password'];
                        $confirm_password = $_POST['confirm_password'];
                        $full_name = clean_input($_POST['full_name']);
                        $email = clean_input($_POST['email']);
                        $phone = clean_input($_POST['phone']);

                        // Validation
                        $errors = [];

                        // Username validation
                        if (strlen($username) < 4) {
                            $errors[] = "Username must be at least 4 characters long.";
                        }

                        // Check if username already exists in admin or requests
                        $stmt = $conn->prepare("SELECT admin_id FROM admin WHERE username = ?");
                        $stmt->bind_param("s", $username);
                        $stmt->execute();
                        if ($stmt->get_result()->num_rows > 0) {
                            $errors[] = "Username already exists.";
                        }
                        $stmt->close();

                        $stmt = $conn->prepare("SELECT request_id FROM admin_requests WHERE username = ? AND request_status = 'pending'");
                        $stmt->bind_param("s", $username);
                        $stmt->execute();
                        if ($stmt->get_result()->num_rows > 0) {
                            $errors[] = "A registration request with this username is already pending.";
                        }
                        $stmt->close();

                        // Email validation
                        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                            $errors[] = "Invalid email format.";
                        }

                        $stmt = $conn->prepare("SELECT admin_id FROM admin WHERE email = ?");
                        $stmt->bind_param("s", $email);
                        $stmt->execute();
                        if ($stmt->get_result()->num_rows > 0) {
                            $errors[] = "Email already registered.";
                        }
                        $stmt->close();

                        $stmt = $conn->prepare("SELECT request_id FROM admin_requests WHERE email = ? AND request_status = 'pending'");
                        $stmt->bind_param("s", $email);
                        $stmt->execute();
                        if ($stmt->get_result()->num_rows > 0) {
                            $errors[] = "A registration request with this email is already pending.";
                        }
                        $stmt->close();

                        // Password validation
                        if (strlen($password) < 6) {
                            $errors[] = "Password must be at least 6 characters long.";
                        }

                        if ($password !== $confirm_password) {
                            $errors[] = "Passwords do not match.";
                        }

                        // Phone validation
                        if (!preg_match("/^[0-9]{10,15}$/", $phone)) {
                            $errors[] = "Phone number must be 10-15 digits.";
                        }

                        // If no errors, insert request
                        if (empty($errors)) {
                            $hashed_password = md5($password); // Consider using password_hash() for better security

                            $stmt = $conn->prepare("INSERT INTO admin_requests (username, password, full_name, email, phone, request_status) VALUES (?, ?, ?, ?, ?, 'pending')");
                            $stmt->bind_param("sssss", $username, $hashed_password, $full_name, $email, $phone);

                            if ($stmt->execute()) {
                                $success_message = "Registration request submitted successfully! You will receive an email once your request is approved by the Super Administrator.";
                                
                                // Log activity
                                log_activity('Admin', 0, 'Admin Registration Request', "Request submitted for: $username ($email)");
                            } else {
                                $error_message = "Registration failed. Please try again.";
                            }
                            $stmt->close();
                        } else {
                            $error_message = implode("<br>", $errors);
                        }
                    }
                    ?>

                    <?php if ($success_message): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i>
                            <?php echo $success_message; ?>
                        </div>
                        <div class="text-center mt-3">
                            <a href="login.php" class="btn btn-primary">
                                <i class="fas fa-sign-in-alt"></i> Go to Login
                            </a>
                        </div>
                    <?php else: ?>
                        <?php if ($error_message): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-triangle"></i>
                                <?php echo $error_message; ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="" id="registerForm">
                            <div class="mb-3">
                                <label class="form-label">
                                    <i class="fas fa-user"></i> Username *
                                </label>
                                <input type="text" class="form-control" name="username" id="username" required minlength="4" placeholder="Enter username (min 4 characters)">
                                <div class="error-message" id="username-error"></div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">
                                    <i class="fas fa-id-card"></i> Full Name *
                                </label>
                                <input type="text" class="form-control" name="full_name" required placeholder="Enter your full name">
                            </div>

                            <div class="mb-3">
                                <label class="form-label">
                                    <i class="fas fa-envelope"></i> Email *
                                </label>
                                <input type="email" class="form-control" name="email" id="email" required placeholder="admin@example.com">
                                <div class="error-message" id="email-error"></div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">
                                    <i class="fas fa-phone"></i> Phone Number *
                                </label>
                                <input type="tel" class="form-control" name="phone" id="phone" required pattern="[0-9]{10,15}" placeholder="10-15 digits">
                                <div class="error-message" id="phone-error"></div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">
                                    <i class="fas fa-lock"></i> Password *
                                </label>
                                <div class="input-group">
                                    <input type="password" class="form-control" name="password" id="password" required minlength="6" placeholder="Min 6 characters">
                                    <span class="input-group-text" onclick="togglePassword('password')">
                                        <i class="fas fa-eye" id="password-icon"></i>
                                    </span>
                                </div>
                                <div class="password-strength" id="password-strength"></div>
                                <div class="error-message" id="password-error"></div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">
                                    <i class="fas fa-lock"></i> Confirm Password *
                                </label>
                                <div class="input-group">
                                    <input type="password" class="form-control" name="confirm_password" id="confirm_password" required minlength="6" placeholder="Re-enter password">
                                    <span class="input-group-text" onclick="togglePassword('confirm_password')">
                                        <i class="fas fa-eye" id="confirm_password-icon"></i>
                                    </span>
                                </div>
                                <div class="error-message" id="confirm-password-error"></div>
                            </div>

                            <button type="submit" class="btn btn-register btn-primary w-100">
                                <i class="fas fa-paper-plane"></i> Submit Registration Request
                            </button>
                        </form>

                        <div class="text-center mt-4">
                            <p class="text-muted">Already have an account?</p>
                            <a href="login.php" class="btn btn-outline-primary">
                                <i class="fas fa-sign-in-alt"></i> Login
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle password visibility
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const icon = document.getElementById(fieldId + '-icon');
            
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

        // Password strength indicator
        document.getElementById('password').addEventListener('input', function() {
            const password = this.value;
            const strengthBar = document.getElementById('password-strength');
            
            let strength = 0;
            if (password.length >= 6) strength++;
            if (password.match(/[a-z]/) && password.match(/[A-Z]/)) strength++;
            if (password.match(/[0-9]/)) strength++;
            if (password.match(/[^a-zA-Z0-9]/)) strength++;
            
            strengthBar.className = 'password-strength';
            if (strength <= 1) {
                strengthBar.classList.add('strength-weak');
            } else if (strength <= 3) {
                strengthBar.classList.add('strength-medium');
            } else {
                strengthBar.classList.add('strength-strong');
            }
        });

        // Real-time password confirmation
        document.getElementById('confirm_password').addEventListener('input', function() {
            const password = document.getElementById('password').value;
            const confirmPassword = this.value;
            const errorDiv = document.getElementById('confirm-password-error');
            
            if (confirmPassword && password !== confirmPassword) {
                this.classList.add('is-invalid');
                this.classList.remove('is-valid');
                errorDiv.textContent = 'Passwords do not match';
                errorDiv.style.display = 'block';
            } else if (confirmPassword) {
                this.classList.remove('is-invalid');
                this.classList.add('is-valid');
                errorDiv.style.display = 'none';
            }
        });

        // Form validation
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Passwords do not match!');
                return false;
            }
            
            if (password.length < 6) {
                e.preventDefault();
                alert('Password must be at least 6 characters long!');
                return false;
            }
        });
    </script>
</body>
</html>