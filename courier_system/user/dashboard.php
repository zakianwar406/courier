<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Check if customer is logged in
if (!isLoggedIn('customer')) {
    redirect('login.php');
}

$customer_id = $_SESSION['customer_id'];

// Get customer details
$query = "SELECT * FROM customers WHERE customer_id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $customer_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$customer = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

// Get customer's shipments (as sender or receiver)
$shipments_query = "SELECT s.*, ct.type_name, cc.company_name 
                    FROM shipments s
                    LEFT JOIN courier_types ct ON s.courier_type_id = ct.type_id
                    LEFT JOIN courier_companies cc ON s.courier_company_id = cc.company_id
                    WHERE (s.sender_email = ? OR s.receiver_email = ?) 
                    AND s.is_deleted = 0
                    ORDER BY s.booking_date DESC";
$shipments_stmt = mysqli_prepare($conn, $shipments_query);
mysqli_stmt_bind_param($shipments_stmt, "ss", $customer['email'], $customer['email']);
mysqli_stmt_execute($shipments_stmt);
$shipments_result = mysqli_stmt_get_result($shipments_stmt);

// Count shipments by status
$total_shipments = 0;
$booked = 0;
$in_transit = 0;
$delivered = 0;

$count_query = "SELECT 
                COUNT(CASE WHEN current_status = 'Booked' THEN 1 END) as booked,
                COUNT(CASE WHEN current_status = 'In Transit' OR current_status = 'Out for Delivery' THEN 1 END) as in_transit,
                COUNT(CASE WHEN current_status = 'Delivered' THEN 1 END) as delivered,
                COUNT(*) as total
                FROM shipments 
                WHERE (sender_email = ? OR receiver_email = ?) 
                AND is_deleted = 0";
$count_stmt = mysqli_prepare($conn, $count_query);
mysqli_stmt_bind_param($count_stmt, "ss", $customer['email'], $customer['email']);
mysqli_stmt_execute($count_stmt);
$count_result = mysqli_stmt_get_result($count_stmt);
$counts = mysqli_fetch_assoc($count_result);
mysqli_stmt_close($count_stmt);

$total_shipments = $counts['total'];
$booked = $counts['booked'];
$in_transit = $counts['in_transit'];
$delivered = $counts['delivered'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard - Swift Courier</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .stats-card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border: none;
            border-radius: 15px;
        }
        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.2);
        }
        .stats-icon {
            font-size: 2.5rem;
            opacity: 0.8;
        }
        .profile-card {
            border-radius: 15px;
            border: none;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .nav-pills .nav-link {
            border-radius: 10px;
            margin-bottom: 10px;
        }
        .nav-pills .nav-link.active {
            background: linear-gradient(135deg, #17a2b8 0%, #20c997 100%);
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-info">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-shipping-fast"></i> Swift Courier
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">
                            <i class="fas fa-home"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="track.php">
                            <i class="fas fa-search-location"></i> Track Shipment
                        </a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($customer['full_name']); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#profileModal">
                                <i class="fas fa-user-edit"></i> Edit Profile
                            </a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php">
                                <i class="fas fa-sign-out-alt"></i> Logout
                            </a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container-fluid mt-4">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 mb-4">
                <div class="card profile-card">
                    <div class="card-body text-center">
                        <div class="mb-3">
                            <i class="fas fa-user-circle" style="font-size: 5rem; color: #17a2b8;"></i>
                        </div>
                        <h5 class="card-title"><?php echo htmlspecialchars($customer['full_name']); ?></h5>
                        <p class="text-muted small mb-2">
                            <i class="fas fa-envelope"></i> <?php echo htmlspecialchars($customer['email']); ?>
                        </p>
                        <p class="text-muted small mb-3">
                            <i class="fas fa-phone"></i> <?php echo htmlspecialchars($customer['phone']); ?>
                        </p>
                        <hr>
                        <div class="nav flex-column nav-pills">
                            <a class="nav-link active" href="#overview" data-bs-toggle="pill">
                                <i class="fas fa-chart-line"></i> Overview
                            </a>
                            <a class="nav-link" href="#shipments" data-bs-toggle="pill">
                                <i class="fas fa-box"></i> My Shipments
                            </a>
                            <a class="nav-link" href="track.php">
                                <i class="fas fa-search"></i> Track Package
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10">
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="fas fa-check-circle"></i> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <div class="tab-content">
                    <!-- Overview Tab -->
                    <div class="tab-pane fade show active" id="overview">
                        <h2 class="mb-4">
                            <i class="fas fa-chart-line"></i> Dashboard Overview
                        </h2>

                        <!-- Statistics Cards -->
                        <div class="row mb-4">
                            <div class="col-md-6 col-lg-3 mb-3">
                                <div class="card stats-card bg-primary text-white">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <h6 class="text-uppercase mb-1">Total Shipments</h6>
                                                <h2 class="mb-0"><?php echo $total_shipments; ?></h2>
                                            </div>
                                            <i class="fas fa-box stats-icon"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6 col-lg-3 mb-3">
                                <div class="card stats-card bg-info text-white">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <h6 class="text-uppercase mb-1">Booked</h6>
                                                <h2 class="mb-0"><?php echo $booked; ?></h2>
                                            </div>
                                            <i class="fas fa-clipboard-check stats-icon"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6 col-lg-3 mb-3">
                                <div class="card stats-card bg-warning text-white">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <h6 class="text-uppercase mb-1">In Transit</h6>
                                                <h2 class="mb-0"><?php echo $in_transit; ?></h2>
                                            </div>
                                            <i class="fas fa-truck stats-icon"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6 col-lg-3 mb-3">
                                <div class="card stats-card bg-success text-white">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <h6 class="text-uppercase mb-1">Delivered</h6>
                                                <h2 class="mb-0"><?php echo $delivered; ?></h2>
                                            </div>
                                            <i class="fas fa-check-circle stats-icon"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Quick Actions -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header bg-info text-white">
                                        <h5 class="mb-0"><i class="fas fa-bolt"></i> Quick Actions</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-md-4 mb-3">
                                                <a href="track.php" class="btn btn-outline-info w-100 btn-lg">
                                                    <i class="fas fa-search-location"></i><br>
                                                    Track Shipment
                                                </a>
                                            </div>
                                            <div class="col-md-4 mb-3">
                                                <a href="#" onclick="$('#shipments-tab').click();" class="btn btn-outline-primary w-100 btn-lg">
                                                    <i class="fas fa-box"></i><br>
                                                    View My Shipments
                                                </a>
                                            </div>
                                            <div class="col-md-4 mb-3">
                                                <a href="#" data-bs-toggle="modal" data-bs-target="#profileModal" class="btn btn-outline-success w-100 btn-lg">
                                                    <i class="fas fa-user-edit"></i><br>
                                                    Update Profile
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Recent Activity -->
                        <div class="row">
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header bg-info text-white">
                                        <h5 class="mb-0"><i class="fas fa-history"></i> Recent Shipments</h5>
                                    </div>
                                    <div class="card-body">
                                        <?php 
                                        mysqli_data_seek($shipments_result, 0);
                                        $count = 0;
                                        ?>
                                        <div class="table-responsive">
                                            <table class="table table-hover">
                                                <thead>
                                                    <tr>
                                                        <th>Consignment No.</th>
                                                        <th>From → To</th>
                                                        <th>Status</th>
                                                        <th>Booking Date</th>
                                                        <th>Action</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php while ($shipment = mysqli_fetch_assoc($shipments_result)): 
                                                        if ($count >= 5) break;
                                                        $count++;
                                                    ?>
                                                        <tr>
                                                            <td>
                                                                <strong><?php echo htmlspecialchars($shipment['consignment_number']); ?></strong>
                                                            </td>
                                                            <td>
                                                                <?php echo htmlspecialchars($shipment['sender_city']); ?> 
                                                                <i class="fas fa-arrow-right text-muted"></i> 
                                                                <?php echo htmlspecialchars($shipment['receiver_city']); ?>
                                                            </td>
                                                            <td>
                                                                <span class="badge bg-<?php echo getStatusBadge($shipment['current_status']); ?>">
                                                                    <?php echo htmlspecialchars($shipment['current_status']); ?>
                                                                </span>
                                                            </td>
                                                            <td><?php echo formatDate($shipment['booking_date'], 'd M Y'); ?></td>
                                                            <td>
                                                                <a href="track.php?consignment=<?php echo urlencode($shipment['consignment_number']); ?>" 
                                                                   class="btn btn-sm btn-info">
                                                                    <i class="fas fa-search"></i> Track
                                                                </a>
                                                            </td>
                                                        </tr>
                                                    <?php endwhile; ?>
                                                    <?php if ($total_shipments == 0): ?>
                                                        <tr>
                                                            <td colspan="5" class="text-center text-muted">
                                                                <i class="fas fa-inbox fa-3x mb-3 d-block"></i>
                                                                No shipments found. Start by booking a shipment!
                                                            </td>
                                                        </tr>
                                                    <?php endif; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Shipments Tab -->
                    <div class="tab-pane fade" id="shipments">
                        <h2 class="mb-4">
                            <i class="fas fa-box"></i> My Shipments
                        </h2>

                        <div class="card">
                            <div class="card-header bg-info text-white">
                                <h5 class="mb-0"><i class="fas fa-list"></i> All Shipments</h5>
                            </div>
                            <div class="card-body">
                                <?php mysqli_data_seek($shipments_result, 0); ?>
                                <div class="table-responsive">
                                    <table id="shipmentsTable" class="table table-striped table-hover">
                                        <thead>
                                            <tr>
                                                <th>Consignment No.</th>
                                                <th>Sender</th>
                                                <th>Receiver</th>
                                                <th>From → To</th>
                                                <th>Type</th>
                                                <th>Status</th>
                                                <th>Booking Date</th>
                                                <th>Amount</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php while ($shipment = mysqli_fetch_assoc($shipments_result)): ?>
                                                <tr>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($shipment['consignment_number']); ?></strong>
                                                    </td>
                                                    <td>
                                                        <?php echo htmlspecialchars($shipment['sender_name']); ?><br>
                                                        <small class="text-muted"><?php echo htmlspecialchars($shipment['sender_phone']); ?></small>
                                                    </td>
                                                    <td>
                                                        <?php echo htmlspecialchars($shipment['receiver_name']); ?><br>
                                                        <small class="text-muted"><?php echo htmlspecialchars($shipment['receiver_phone']); ?></small>
                                                    </td>
                                                    <td>
                                                        <?php echo htmlspecialchars($shipment['sender_city']); ?> 
                                                        <i class="fas fa-arrow-right"></i> 
                                                        <?php echo htmlspecialchars($shipment['receiver_city']); ?>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($shipment['type_name'] ?? 'N/A'); ?></td>
                                                    <td>
                                                        <span class="badge bg-<?php echo getStatusBadge($shipment['current_status']); ?>">
                                                            <?php echo htmlspecialchars($shipment['current_status']); ?>
                                                        </span>
                                                    </td>
                                                    <td><?php echo formatDate($shipment['booking_date'], 'd M Y'); ?></td>
                                                    <td><?php echo formatCurrency($shipment['total_amount']); ?></td>
                                                    <td>
                                                        <a href="track.php?consignment=<?php echo urlencode($shipment['consignment_number']); ?>" 
                                                           class="btn btn-sm btn-info" title="Track Shipment">
                                                            <i class="fas fa-search"></i>
                                                        </a>
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Profile Edit Modal -->
    <div class="modal fade" id="profileModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title"><i class="fas fa-user-edit"></i> Edit Profile</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="update_profile.php">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Full Name *</label>
                                <input type="text" class="form-control" name="full_name" 
                                       value="<?php echo htmlspecialchars($customer['full_name']); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email *</label>
                                <input type="email" class="form-control" name="email" 
                                       value="<?php echo htmlspecialchars($customer['email']); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Phone *</label>
                                <input type="tel" class="form-control" name="phone" 
                                       value="<?php echo htmlspecialchars($customer['phone']); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">City *</label>
                                <input type="text" class="form-control" name="city" 
                                       value="<?php echo htmlspecialchars($customer['city']); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">State</label>
                                <input type="text" class="form-control" name="state" 
                                       value="<?php echo htmlspecialchars($customer['state']); ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Postal Code</label>
                                <input type="text" class="form-control" name="postal_code" 
                                       value="<?php echo htmlspecialchars($customer['postal_code']); ?>">
                            </div>
                            <div class="col-12 mb-3">
                                <label class="form-label">Address</label>
                                <textarea class="form-control" name="address" rows="2"><?php echo htmlspecialchars($customer['address']); ?></textarea>
                            </div>
                            <div class="col-12">
                                <hr>
                                <h6>Change Password (Leave blank to keep current password)</h6>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">New Password</label>
                                <input type="password" class="form-control" name="new_password" id="new_password">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Confirm Password</label>
                                <input type="password" class="form-control" name="confirm_password" id="confirm_password">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times"></i> Cancel
                        </button>
                        <button type="submit" class="btn btn-info">
                            <i class="fas fa-save"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <footer class="bg-light text-center text-muted py-3 mt-5">
        <p class="mb-0">&copy; <?php echo date('Y'); ?> Swift Courier Services. All rights reserved.</p>
    </footer>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    <script>
        $(document).ready(function() {
            // Initialize DataTable
            $('#shipmentsTable').DataTable({
                "order": [[6, "desc"]], // Sort by booking date
                "pageLength": 10,
                "language": {
                    "emptyTable": "No shipments found"
                }
            });

            // Password validation
            $('#confirm_password').on('keyup', function() {
                var password = $('#new_password').val();
                var confirmPassword = $(this).val();
                
                if (password !== '' && confirmPassword !== '') {
                    if (password !== confirmPassword) {
                        $(this).addClass('is-invalid');
                    } else {
                        $(this).removeClass('is-invalid').addClass('is-valid');
                    }
                } else {
                    $(this).removeClass('is-invalid is-valid');
                }
            });

            // Tab navigation from pill buttons
            $('a[href="#shipments"]').on('click', function(e) {
                e.preventDefault();
                $('a[href="#shipments"][data-bs-toggle="pill"]').tab('show');
            });
        });
    </script>
</body>
</html>
<?php mysqli_stmt_close($shipments_stmt); ?>
