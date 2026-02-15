<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Courier Management System</title>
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
        .main-container {
            max-width: 1000px;
            margin: 50px auto;
        }
        .hero-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
        }
        .hero-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 60px 30px;
            text-align: center;
        }
        .hero-header h1 {
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 15px;
        }
        .hero-header p {
            font-size: 1.2rem;
            opacity: 0.9;
        }
        .module-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: all 0.3s;
            height: 100%;
            border: 2px solid transparent;
        }
        .module-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.2);
        }
        .module-card.admin-card:hover {
            border-color: #667eea;
        }
        .module-card.agent-card:hover {
            border-color: #11998e;
        }
        .module-card.customer-card:hover {
            border-color: #f093fb;
        }
        .module-icon {
            font-size: 4rem;
            margin-bottom: 20px;
        }
        .module-card h3 {
            font-weight: 600;
            margin-bottom: 15px;
        }
        .module-card p {
            color: #6c757d;
            margin-bottom: 20px;
        }
        .btn-custom {
            padding: 12px 30px;
            font-weight: 600;
            border-radius: 50px;
            transition: all 0.3s;
        }
        .btn-admin {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
        }
        .btn-admin:hover {
            background: linear-gradient(135deg, #764ba2 0%, #667eea 100%);
            transform: scale(1.05);
        }
        .btn-agent {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            border: none;
        }
        .btn-agent:hover {
            background: linear-gradient(135deg, #38ef7d 0%, #11998e 100%);
            transform: scale(1.05);
        }
        .btn-customer {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            border: none;
        }
        .btn-customer:hover {
            background: linear-gradient(135deg, #f5576c 0%, #f093fb 100%);
            transform: scale(1.05);
        }
        .features-list {
            text-align: left;
            padding-left: 20px;
        }
        .features-list li {
            margin-bottom: 8px;
            color: #6c757d;
        }
        .features-list i {
            color: #28a745;
            margin-right: 8px;
        }
        .footer {
            text-align: center;
            padding: 30px;
            background: rgba(255,255,255,0.1);
            color: white;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="main-container">
            <div class="hero-card">
                <div class="hero-header">
                    <i class="fas fa-shipping-fast fa-3x mb-3"></i>
                    <h1>Courier Management System</h1>
                    <p>Complete Tracking & Management Solution</p>
                </div>

                <div class="p-5">
                    <div class="row g-4">
                        <!-- Admin Module -->
                        <div class="col-md-4">
                            <div class="module-card admin-card text-center">
                                <i class="fas fa-user-shield module-icon text-primary"></i>
                                <h3>Administrator</h3>
                                <p>Manage entire system, approve users, view reports</p>
                                
                                <ul class="features-list mb-4">
                                    <li><i class="fas fa-check"></i> Manage shipments</li>
                                    <li><i class="fas fa-check"></i> Approve agents</li>
                                    <li><i class="fas fa-check"></i> View analytics</li>
                                    <li><i class="fas fa-check"></i> Full control</li>
                                </ul>

                                <a href="admin/login.php" class="btn btn-admin btn-primary btn-custom w-100 mb-2">
                                    <i class="fas fa-sign-in-alt"></i> Admin Login
                                </a>
                                <a href="admin/register.php" class="btn btn-outline-primary btn-custom w-100">
                                    <i class="fas fa-user-plus"></i> Request Access
                                </a>
                            </div>
                        </div>

                        <!-- Agent Module -->
                        <div class="col-md-4">
                            <div class="module-card agent-card text-center">
                                <i class="fas fa-user-tie module-icon text-success"></i>
                                <h3>Agent</h3>
                                <p>Manage branch operations and courier services</p>
                                
                                <ul class="features-list mb-4">
                                    <li><i class="fas fa-check"></i> Create couriers</li>
                                    <li><i class="fas fa-check"></i> Track shipments</li>
                                    <li><i class="fas fa-check"></i> Branch reports</li>
                                    <li><i class="fas fa-check"></i> Send SMS</li>
                                </ul>

                                <a href="agent/login.php" class="btn btn-agent btn-success btn-custom w-100 mb-2">
                                    <i class="fas fa-sign-in-alt"></i> Agent Login
                                </a>
                                <a href="agent/register.php" class="btn btn-outline-success btn-custom w-100">
                                    <i class="fas fa-user-plus"></i> Register Now
                                </a>
                            </div>
                        </div>

                        <!-- Customer Module -->
                        <div class="col-md-4">
                            <div class="module-card customer-card text-center">
                                <i class="fas fa-users module-icon" style="color: #f093fb;"></i>
                                <h3>Customer</h3>
                                <p>Track your shipments and manage deliveries</p>
                                
                                <ul class="features-list mb-4">
                                    <li><i class="fas fa-check"></i> Track packages</li>
                                    <li><i class="fas fa-check"></i> View history</li>
                                    <li><i class="fas fa-check"></i> Get updates</li>
                                    <li><i class="fas fa-check"></i> Print status</li>
                                </ul>

                                <a href="user/login.php" class="btn btn-customer btn-custom w-100 mb-2" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white;">
                                    <i class="fas fa-sign-in-alt"></i> Customer Login
                                </a>
                                <a href="user/register.php" class="btn btn-custom w-100" style="color: #f093fb; border: 2px solid #f093fb;">
                                    <i class="fas fa-user-plus"></i> Sign Up Free
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- System Features -->
                    <div class="mt-5">
                        <h3 class="text-center mb-4">System Features</h3>
                        <div class="row">
                            <div class="col-md-3 text-center mb-3">
                                <i class="fas fa-lock fa-3x text-primary mb-3"></i>
                                <h5>Secure Authentication</h5>
                                <p class="text-muted">Multi-level approval system</p>
                            </div>
                            <div class="col-md-3 text-center mb-3">
                                <i class="fas fa-map-marked-alt fa-3x text-success mb-3"></i>
                                <h5>Real-time Tracking</h5>
                                <p class="text-muted">Track packages live</p>
                            </div>
                            <div class="col-md-3 text-center mb-3">
                                <i class="fas fa-chart-line fa-3x text-info mb-3"></i>
                                <h5>Analytics & Reports</h5>
                                <p class="text-muted">Detailed insights</p>
                            </div>
                            <div class="col-md-3 text-center mb-3">
                                <i class="fas fa-mobile-alt fa-3x text-warning mb-3"></i>
                                <h5>SMS Notifications</h5>
                                <p class="text-muted">Instant updates</p>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Track -->
                    <div class="mt-5 p-4 bg-light rounded">
                        <h4 class="text-center mb-3">
                            <i class="fas fa-search"></i> Quick Track
                        </h4>
                        <form action="user/track.php" method="GET" class="row g-3">
                            <div class="col-md-9">
                                <input type="text" class="form-control form-control-lg" name="consignment" placeholder="Enter consignment number" required>
                            </div>
                            <div class="col-md-3">
                                <button type="submit" class="btn btn-primary btn-lg w-100">
                                    <i class="fas fa-search"></i> Track
                                </button>
                            </div>
                        </form>
                        <p class="text-center text-muted mt-2 mb-0">
                            <small>No login required for tracking</small>
                        </p>
                    </div>
                </div>

                <div class="footer">
                    <p class="mb-2">
                        <strong>Courier Management System v3.0</strong>
                    </p>
                    <p class="mb-0">
                        <small>Complete authentication system with approval workflow</small>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>