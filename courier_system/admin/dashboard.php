<?php
session_start();
require_once '../config/database.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

$admin_id = $_SESSION['admin_id'];
$admin_name = $_SESSION['admin_name'];
$is_super_admin = $_SESSION['is_super_admin'];

// Handle approval/rejection actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        
        // Handle Agent Approval/Rejection
        if ($action == 'approve_agent' && isset($_POST['agent_id'])) {
            $agent_id = intval($_POST['agent_id']);
            
            $stmt = $conn->prepare("UPDATE agents SET approval_status = 'approved', approved_by = ?, approved_at = NOW(), is_active = 1 WHERE agent_id = ?");
            $stmt->bind_param("ii", $admin_id, $agent_id);
            
            if ($stmt->execute()) {
                // Update agent_requests table
                $stmt2 = $conn->prepare("UPDATE agent_requests SET request_status = 'approved', approved_by = ?, approved_at = NOW() WHERE agent_id = ?");
                $stmt2->bind_param("ii", $admin_id, $agent_id);
                $stmt2->execute();
                $stmt2->close();
                
                // Get agent info
                $stmt3 = $conn->prepare("SELECT full_name, email FROM agents WHERE agent_id = ?");
                $stmt3->bind_param("i", $agent_id);
                $stmt3->execute();
                $agent_info = $stmt3->get_result()->fetch_assoc();
                $stmt3->close();
                
                log_activity('Admin', $admin_id, 'Agent Approved', "Approved agent: {$agent_info['full_name']} ({$agent_info['email']})");
                
                $_SESSION['success_message'] = "Agent approved successfully!";
            }
            $stmt->close();
        }
        elseif ($action == 'reject_agent' && isset($_POST['agent_id'])) {
            $agent_id = intval($_POST['agent_id']);
            $rejection_reason = clean_input($_POST['rejection_reason']);
            
            $stmt = $conn->prepare("UPDATE agents SET approval_status = 'rejected', approved_by = ?, approved_at = NOW(), rejection_reason = ?, is_active = 0 WHERE agent_id = ?");
            $stmt->bind_param("isi", $admin_id, $rejection_reason, $agent_id);
            
            if ($stmt->execute()) {
                // Update agent_requests table
                $stmt2 = $conn->prepare("UPDATE agent_requests SET request_status = 'rejected', approved_by = ?, approved_at = NOW(), rejection_reason = ? WHERE agent_id = ?");
                $stmt2->bind_param("isi", $admin_id, $rejection_reason, $agent_id);
                $stmt2->execute();
                $stmt2->close();
                
                log_activity('Admin', $admin_id, 'Agent Rejected', "Rejected agent ID: $agent_id");
                
                $_SESSION['success_message'] = "Agent rejected successfully!";
            }
            $stmt->close();
        }
        // Handle Admin Approval/Rejection (Super Admin only)
        elseif ($is_super_admin && $action == 'approve_admin' && isset($_POST['request_id'])) {
            $request_id = intval($_POST['request_id']);
            
            // Get admin request details
            $stmt = $conn->prepare("SELECT username, password, full_name, email, phone FROM admin_requests WHERE request_id = ?");
            $stmt->bind_param("i", $request_id);
            $stmt->execute();
            $request = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            
            if ($request) {
                // Insert into admin table
                $stmt = $conn->prepare("INSERT INTO admin (username, password, full_name, email, phone, is_active, is_super_admin) VALUES (?, ?, ?, ?, ?, 1, 0)");
                $stmt->bind_param("sssss", $request['username'], $request['password'], $request['full_name'], $request['email'], $request['phone']);
                
                if ($stmt->execute()) {
                    // Update request status
                    $stmt2 = $conn->prepare("UPDATE admin_requests SET request_status = 'approved', approved_by = ?, approved_at = NOW() WHERE request_id = ?");
                    $stmt2->bind_param("ii", $admin_id, $request_id);
                    $stmt2->execute();
                    $stmt2->close();
                    
                    log_activity('Admin', $admin_id, 'Admin Request Approved', "Approved admin: {$request['full_name']} ({$request['email']})");
                    
                    $_SESSION['success_message'] = "Admin approved successfully!";
                }
                $stmt->close();
            }
        }
        elseif ($is_super_admin && $action == 'reject_admin' && isset($_POST['request_id'])) {
            $request_id = intval($_POST['request_id']);
            $rejection_reason = clean_input($_POST['rejection_reason']);
            
            $stmt = $conn->prepare("UPDATE admin_requests SET request_status = 'rejected', approved_by = ?, approved_at = NOW(), rejection_reason = ? WHERE request_id = ?");
            $stmt->bind_param("isi", $admin_id, $rejection_reason, $request_id);
            
            if ($stmt->execute()) {
                log_activity('Admin', $admin_id, 'Admin Request Rejected', "Rejected admin request ID: $request_id");
                
                $_SESSION['success_message'] = "Admin request rejected successfully!";
            }
            $stmt->close();
        }
    }
}

// Get statistics
$stats = [];

// Total shipments
$result = $conn->query("SELECT COUNT(*) as total FROM shipments WHERE is_deleted = 0");
$stats['total_shipments'] = $result->fetch_assoc()['total'];

// Pending agents
$result = $conn->query("SELECT COUNT(*) as total FROM agents WHERE approval_status = 'pending'");
$stats['pending_agents'] = $result->fetch_assoc()['total'];

// Active agents
$result = $conn->query("SELECT COUNT(*) as total FROM agents WHERE is_active = 1 AND approval_status = 'approved'");
$stats['active_agents'] = $result->fetch_assoc()['total'];

// Pending admin requests (Super Admin only)
if ($is_super_admin) {
    $result = $conn->query("SELECT COUNT(*) as total FROM admin_requests WHERE request_status = 'pending'");
    $stats['pending_admins'] = $result->fetch_assoc()['total'];
}

// Get pending agent registrations
$pending_agents = [];
$result = $conn->query("SELECT * FROM agents WHERE approval_status = 'pending' ORDER BY created_at DESC");
while ($row = $result->fetch_assoc()) {
    $pending_agents[] = $row;
}

// Get pending admin requests (Super Admin only)
$pending_admin_requests = [];
if ($is_super_admin) {
    $result = $conn->query("SELECT * FROM admin_requests WHERE request_status = 'pending' ORDER BY created_at DESC");
    while ($row = $result->fetch_assoc()) {
        $pending_admin_requests[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Courier Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        body {
            background: #f8f9fa;
        }
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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
        }
        .stats-card:hover {
            transform: translateY(-5px);
        }
        .stats-icon {
            font-size: 3rem;
            opacity: 0.3;
        }
        .badge-pending {
            background-color: #ffc107;
        }
        .badge-approved {
            background-color: #28a745;
        }
        .badge-rejected {
            background-color: #dc3545;
        }
        .section-title {
            border-left: 4px solid #667eea;
            padding-left: 15px;
            margin: 30px 0 20px 0;
        }
        .card {
            border: none;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-shipping-fast"></i> Courier System - Admin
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
                            <i class="fas fa-user-shield"></i> <?php echo htmlspecialchars($admin_name); ?>
                            <?php if ($is_super_admin): ?>
                                <span class="badge bg-warning text-dark">Super Admin</span>
                            <?php endif; ?>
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
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle"></i>
                <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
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
            
            <div class="col-md-3 mb-3">
                <div class="stats-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h3 class="mb-0"><?php echo $stats['active_agents']; ?></h3>
                            <p class="text-muted mb-0">Active Agents</p>
                        </div>
                        <i class="fas fa-users stats-icon text-success"></i>
                    </div>
                </div>
            </div>

            <div class="col-md-3 mb-3">
                <div class="stats-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h3 class="mb-0 text-warning"><?php echo $stats['pending_agents']; ?></h3>
                            <p class="text-muted mb-0">Pending Agents</p>
                        </div>
                        <i class="fas fa-clock stats-icon text-warning"></i>
                    </div>
                </div>
            </div>

            <?php if ($is_super_admin): ?>
            <div class="col-md-3 mb-3">
                <div class="stats-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h3 class="mb-0 text-info"><?php echo $stats['pending_admins']; ?></h3>
                            <p class="text-muted mb-0">Pending Admins</p>
                        </div>
                        <i class="fas fa-user-shield stats-icon text-info"></i>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Pending Agent Registrations -->
        <?php if (!empty($pending_agents)): ?>
        <h4 class="section-title">
            <i class="fas fa-user-clock"></i> Pending Agent Registrations
            <span class="badge bg-warning"><?php echo count($pending_agents); ?></span>
        </h4>
        
        <div class="card mb-4">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover" id="agentsTable">
                        <thead>
                            <tr>
                                <th>Username</th>
                                <th>Full Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Branch</th>
                                <th>City</th>
                                <th>Registered Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pending_agents as $agent): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($agent['username']); ?></td>
                                <td><?php echo htmlspecialchars($agent['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($agent['email']); ?></td>
                                <td><?php echo htmlspecialchars($agent['phone']); ?></td>
                                <td><?php echo htmlspecialchars($agent['branch_location']); ?></td>
                                <td><?php echo htmlspecialchars($agent['city']); ?></td>
                                <td><?php echo date('M d, Y', strtotime($agent['created_at'])); ?></td>
                                <td>
                                    <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#approveAgentModal<?php echo $agent['agent_id']; ?>">
                                        <i class="fas fa-check"></i> Approve
                                    </button>
                                    <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#rejectAgentModal<?php echo $agent['agent_id']; ?>">
                                        <i class="fas fa-times"></i> Reject
                                    </button>
                                </td>
                            </tr>

                            <!-- Approve Modal -->
                            <div class="modal fade" id="approveAgentModal<?php echo $agent['agent_id']; ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header bg-success text-white">
                                            <h5 class="modal-title">Approve Agent</h5>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                        </div>
                                        <form method="POST">
                                            <div class="modal-body">
                                                <p>Are you sure you want to approve <strong><?php echo htmlspecialchars($agent['full_name']); ?></strong>?</p>
                                                <p class="text-muted">The agent will be able to login and access the system.</p>
                                            </div>
                                            <div class="modal-footer">
                                                <input type="hidden" name="action" value="approve_agent">
                                                <input type="hidden" name="agent_id" value="<?php echo $agent['agent_id']; ?>">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                <button type="submit" class="btn btn-success">Approve</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <!-- Reject Modal -->
                            <div class="modal fade" id="rejectAgentModal<?php echo $agent['agent_id']; ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header bg-danger text-white">
                                            <h5 class="modal-title">Reject Agent</h5>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                        </div>
                                        <form method="POST">
                                            <div class="modal-body">
                                                <p>Reject <strong><?php echo htmlspecialchars($agent['full_name']); ?></strong>?</p>
                                                <div class="mb-3">
                                                    <label class="form-label">Reason for Rejection *</label>
                                                    <textarea class="form-control" name="rejection_reason" rows="3" required placeholder="Provide a reason..."></textarea>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <input type="hidden" name="action" value="reject_agent">
                                                <input type="hidden" name="agent_id" value="<?php echo $agent['agent_id']; ?>">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                <button type="submit" class="btn btn-danger">Reject</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Pending Admin Requests (Super Admin Only) -->
        <?php if ($is_super_admin && !empty($pending_admin_requests)): ?>
        <h4 class="section-title">
            <i class="fas fa-user-shield"></i> Pending Admin Requests
            <span class="badge bg-info"><?php echo count($pending_admin_requests); ?></span>
        </h4>
        
        <div class="card mb-4">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover" id="adminsTable">
                        <thead>
                            <tr>
                                <th>Username</th>
                                <th>Full Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Request Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pending_admin_requests as $request): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($request['username']); ?></td>
                                <td><?php echo htmlspecialchars($request['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($request['email']); ?></td>
                                <td><?php echo htmlspecialchars($request['phone']); ?></td>
                                <td><?php echo date('M d, Y', strtotime($request['created_at'])); ?></td>
                                <td>
                                    <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#approveAdminModal<?php echo $request['request_id']; ?>">
                                        <i class="fas fa-check"></i> Approve
                                    </button>
                                    <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#rejectAdminModal<?php echo $request['request_id']; ?>">
                                        <i class="fas fa-times"></i> Reject
                                    </button>
                                </td>
                            </tr>

                            <!-- Approve Modal -->
                            <div class="modal fade" id="approveAdminModal<?php echo $request['request_id']; ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header bg-success text-white">
                                            <h5 class="modal-title">Approve Admin</h5>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                        </div>
                                        <form method="POST">
                                            <div class="modal-body">
                                                <p>Approve <strong><?php echo htmlspecialchars($request['full_name']); ?></strong> as Admin?</p>
                                                <p class="text-muted">They will have full access to the admin panel.</p>
                                            </div>
                                            <div class="modal-footer">
                                                <input type="hidden" name="action" value="approve_admin">
                                                <input type="hidden" name="request_id" value="<?php echo $request['request_id']; ?>">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                <button type="submit" class="btn btn-success">Approve</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <!-- Reject Modal -->
                            <div class="modal fade" id="rejectAdminModal<?php echo $request['request_id']; ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header bg-danger text-white">
                                            <h5 class="modal-title">Reject Admin Request</h5>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                        </div>
                                        <form method="POST">
                                            <div class="modal-body">
                                                <p>Reject <strong><?php echo htmlspecialchars($request['full_name']); ?></strong>?</p>
                                                <div class="mb-3">
                                                    <label class="form-label">Reason for Rejection *</label>
                                                    <textarea class="form-control" name="rejection_reason" rows="3" required placeholder="Provide a reason..."></textarea>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <input type="hidden" name="action" value="reject_admin">
                                                <input type="hidden" name="request_id" value="<?php echo $request['request_id']; ?>">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                <button type="submit" class="btn btn-danger">Reject</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- No Pending Requests Message -->
        <?php if (empty($pending_agents) && ($is_super_admin && empty($pending_admin_requests))): ?>
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i>
            <strong>All Clear!</strong> There are no pending approval requests at the moment.
        </div>
        <?php endif; ?>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#agentsTable').DataTable({
                "pageLength": 10,
                "order": [[6, "desc"]]
            });
            
            $('#adminsTable').DataTable({
                "pageLength": 10,
                "order": [[4, "desc"]]
            });
        });
    </script>
</body>
</html>