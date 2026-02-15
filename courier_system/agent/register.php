<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agent Registration - Courier Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            min-height: 100vh;
            padding: 30px 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .register-container {
            max-width: 700px;
            margin: 0 auto;
        }
        .register-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
        }
        .register-header {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            color: white;
            padding: 30px;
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
            border-color: #11998e;
            box-shadow: 0 0 0 0.2rem rgba(17, 153, 142, 0.25);
        }
        .btn-register {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            border: none;
            padding: 12px;
            font-weight: 600;
            transition: transform 0.2s;
        }
        .btn-register:hover {
            background: linear-gradient(135deg, #38ef7d 0%, #11998e 100%);
            transform: translateY(-2px);
        }
        .alert-warning {
            background-color: #fff3cd;
            border-color: #ffc107;
            color: #856404;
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
        .form-section {
            border-left: 3px solid #11998e;
            padding-left: 20px;
            margin-bottom: 25px;
        }
        .form-section h5 {
            color: #11998e;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="register-container">
            <div class="register-card">
                <div class="register-header">
                    <i class="fas fa-user-tie"></i>
                    <h2>Agent Registration</h2>
                    <p class="mb-0">Join Our Courier Network</p>
                </div>
                <div class="register-body">
                    <div class="alert alert-warning">
                        <i class="fas fa-clock"></i>
                        <strong>Important:</strong> Agent registration requires approval from an Administrator. You can login only after your registration is approved. Please check your email for approval notification.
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
                        $branch_location = clean_input($_POST['branch_location']);
                        $city = clean_input($_POST['city']);
                        $state = clean_input($_POST['state']);
                        $postal_code = clean_input($_POST['postal_code']);
                        $address = clean_input($_POST['address']);

                        // Validation
                        $errors = [];

                        // Username validation
                        if (strlen($username) < 4) {
                            $errors[] = "Username must be at least 4 characters long.";
                        }

                        // Check if username already exists
                        $stmt = $conn->prepare("SELECT agent_id FROM agents WHERE username = ?");
                        $stmt->bind_param("s", $username);
                        $stmt->execute();
                        if ($stmt->get_result()->num_rows > 0) {
                            $errors[] = "Username already exists.";
                        }
                        $stmt->close();

                        // Email validation
                        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                            $errors[] = "Invalid email format.";
                        }

                        $stmt = $conn->prepare("SELECT agent_id FROM agents WHERE email = ?");
                        $stmt->bind_param("s", $email);
                        $stmt->execute();
                        if ($stmt->get_result()->num_rows > 0) {
                            $errors[] = "Email already registered.";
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

                        // If no errors, insert agent with pending status
                        if (empty($errors)) {
                            $hashed_password = md5($password);

                            // Insert agent with pending approval status
                            $stmt = $conn->prepare("INSERT INTO agents (username, password, full_name, email, phone, branch_location, city, state, postal_code, address, approval_status, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', 0)");
                            $stmt->bind_param("ssssssssss", $username, $hashed_password, $full_name, $email, $phone, $branch_location, $city, $state, $postal_code, $address);

                            if ($stmt->execute()) {
                                $agent_id = $conn->insert_id;
                                
                                // Also create entry in agent_requests table
                                $stmt2 = $conn->prepare("INSERT INTO agent_requests (agent_id, username, full_name, email, phone, branch_location, city, request_status) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')");
                                $stmt2->bind_param("issssss", $agent_id, $username, $full_name, $email, $phone, $branch_location, $city);
                                $stmt2->execute();
                                $stmt2->close();

                                $success_message = "Registration submitted successfully! Your application is pending approval. You will receive an email once your registration is approved by an Administrator.";
                                
                                // Log activity
                                log_activity('Agent', $agent_id, 'Agent Registration Request', "Request submitted for: $username ($email) - $branch_location");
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
                            <p class="text-muted mb-2">Your registration is under review</p>
                            <a href="login.php" class="btn btn-primary">
                                <i class="fas fa-sign-in-alt"></i> Go to Login Page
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
                            <!-- Account Information -->
                            <div class="form-section">
                                <h5><i class="fas fa-user-circle"></i> Account Information</h5>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Username *</label>
                                        <input type="text" class="form-control" name="username" required minlength="4" placeholder="Min 4 characters">
                                    </div>

                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Full Name *</label>
                                        <input type="text" class="form-control" name="full_name" required placeholder="Your full name">
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Email *</label>
                                        <input type="email" class="form-control" name="email" required placeholder="agent@example.com">
                                    </div>

                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Phone Number *</label>
                                        <input type="tel" class="form-control" name="phone" required pattern="[0-9]{10,15}" placeholder="10-15 digits">
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Password *</label>
                                        <div class="input-group">
                                            <input type="password" class="form-control" name="password" id="password" required minlength="6" placeholder="Min 6 characters">
                                            <span class="input-group-text" onclick="togglePassword('password')">
                                                <i class="fas fa-eye" id="password-icon"></i>
                                            </span>
                                        </div>
                                        <div class="password-strength" id="password-strength"></div>
                                    </div>

                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Confirm Password *</label>
                                        <div class="input-group">
                                            <input type="password" class="form-control" name="confirm_password" id="confirm_password" required minlength="6" placeholder="Re-enter password">
                                            <span class="input-group-text" onclick="togglePassword('confirm_password')">
                                                <i class="fas fa-eye" id="confirm_password-icon"></i>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Branch Information -->
                            <div class="form-section">
                                <h5><i class="fas fa-map-marker-alt"></i> Branch Information</h5>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Branch Location *</label>
                                        <input type="text" class="form-control" name="branch_location" required placeholder="e.g., Main Branch, Downtown">
                                    </div>

                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">City *</label>
                                        <input type="text" class="form-control" name="city" required placeholder="City name">
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">State</label>
                                        <input type="text" class="form-control" name="state" placeholder="State name">
                                    </div>

                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Postal Code</label>
                                        <input type="text" class="form-control" name="postal_code" placeholder="PIN code">
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Full Address</label>
                                    <textarea class="form-control" name="address" rows="3" placeholder="Complete branch address"></textarea>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-register btn-primary w-100">
                                <i class="fas fa-paper-plane"></i> Submit Registration
                            </button>
                        </form>

                        <div class="text-center mt-4">
                            <p class="text-muted">Already registered?</p>
                            <a href="login.php" class="btn btn-outline-primary">
                                <i class="fas fa-sign-in-alt"></i> Login
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="text-center mt-4">
                <p class="text-white">
                    <small>
                        <i class="fas fa-user-shield"></i> Are you an Admin? 
                        <a href="../admin/login.php" class="text-white fw-bold">Login Here</a>
                    </small>
                </p>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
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