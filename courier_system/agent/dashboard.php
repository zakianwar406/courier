<?php
session_start();
require_once '../config/database.php';

// Check if agent is logged in
if (!isset($_SESSION['agent_logged_in']) || $_SESSION['agent_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

$agent_id = $_SESSION['agent_id'];
$agent_name = $_SESSION['agent_name'];
$agent_branch = $_SESSION['agent_branch'];
$agent_city = $_SESSION['agent_city'];

// Get statistics for this agent's branch
$stats = [];

// Total shipments from this branch
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM shipments WHERE created_by_agent = ? AND is_deleted = 0");
$stmt->bind_param("i", $agent_id);
$stmt->execute();
$stats['total_shipments'] = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// Booked shipments
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM shipments WHERE created_by_agent = ? AND current_status = 'Booked' AND is_deleted = 0");
$stmt->bind_param("i", $agent_id);
$stmt->execute();
$stats['booked'] = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// In Transit
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM shipments WHERE created_by_agent = ? AND current_status = 'In Transit' AND is_deleted = 0");
$stmt->bind_param("i", $agent_id);
$stmt->execute();
$stats['in_transit'] = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// Delivered
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM shipments WHERE created_by_agent = ? AND current_status = 'Delivered' AND is_deleted = 0");
$stmt->bind_param("i", $agent_id);
$stmt->execute();
$stats['delivered'] = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agent Dashboard - Courier Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: #f8f9fa;
        }
        .navbar {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .navbar-brand {
            font-weight: 600;
            font-size: 1.5rem;
        }
        .stats-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s;
            margin-bottom: 20px;
        }
        .stats-card:hover {
            transform: translateY(-5px);
        }
        .stats-icon {
            font-size: 3rem;
            opacity: 0.3;
        }
        .welcome-card {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            color: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-shipping-fast"></i> Courier System - Agent
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="dashboard.php">
                            <i class="fas fa-home"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-tie"></i> <?php echo htmlspecialchars($agent_name); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user"></i> Profile</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container mt-4">
        <!-- Welcome Card -->
        <div class="welcome-card">
            <h2><i class="fas fa-hand-wave"></i> Welcome back, <?php echo htmlspecialchars($agent_name); ?>!</h2>
            <p class="mb-1"><i class="fas fa-map-marker-alt"></i> <strong>Branch:</strong> <?php echo htmlspecialchars($agent_branch); ?></p>
            <p class="mb-0"><i class="fas fa-city"></i> <strong>City:</strong> <?php echo htmlspecialchars($agent_city); ?></p>
        </div>

        <!-- Statistics Cards -->
        <div class="row">
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h3 class="mb-0"><?php echo $stats['total_shipments']; ?></h3>
                            <p class="text-muted mb-0">Total Shipments</p>
                        </div>
                        <i class="fas fa-box stats-icon text-primary"></i>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="stats-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h3 class="mb-0 text-warning"><?php echo $stats['booked']; ?></h3>
                            <p class="text-muted mb-0">Booked</p>
                        </div>
                        <i class="fas fa-clock stats-icon text-warning"></i>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="stats-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h3 class="mb-0 text-info"><?php echo $stats['in_transit']; ?></h3>
                            <p class="text-muted mb-0">In Transit</p>
                        </div>
                        <i class="fas fa-truck stats-icon text-info"></i>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="stats-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h3 class="mb-0 text-success"><?php echo $stats['delivered']; ?></h3>
                            <p class="text-muted mb-0">Delivered</p>
                        </div>
                        <i class="fas fa-check-circle stats-icon text-success"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row mt-4">
            <div class="col-12">
                <h4 class="mb-3"><i class="fas fa-bolt"></i> Quick Actions</h4>
            </div>
            <div class="col-md-4 mb-3">
                <div class="stats-card text-center">
                    <i class="fas fa-plus-circle fa-3x text-primary mb-3"></i>
                    <h5>New Courier</h5>
                    <p class="text-muted">Create a new shipment</p>
                    <a href="new_shipment.php" class="btn btn-primary">Create</a>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="stats-card text-center">
                    <i class="fas fa-list fa-3x text-success mb-3"></i>
                    <h5>View Couriers</h5>
                    <p class="text-muted">All shipment details</p>
                    <a href="view_shipments.php" class="btn btn-success">View All</a>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="stats-card text-center">
                    <i class="fas fa-chart-bar fa-3x text-info mb-3"></i>
                    <h5>Branch Status</h5>
                    <p class="text-muted">Branch statistics</p>
                    <a href="branch_stats.php" class="btn btn-info">View Stats</a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>