<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$is_logged_in = isLoggedIn('customer');

$shipment = null;
$tracking = [];
$error = '';

if (isset($_GET['consignment']) || isset($_POST['consignment'])) {
    $consignment = sanitize($_GET['consignment'] ?? $_POST['consignment']);
    
    $query = "SELECT s.*, ct.type_name, cc.company_name 
              FROM shipments s
              LEFT JOIN courier_types ct ON s.courier_type_id = ct.type_id
              LEFT JOIN courier_companies cc ON s.courier_company_id = cc.company_id
              WHERE s.consignment_number = ? AND s.is_deleted = 0";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "s", $consignment);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($row = mysqli_fetch_assoc($result)) {
        $shipment = $row;
        $tracking = getTrackingHistory($consignment);
    } else {
        $error = 'No shipment found with this consignment number!';
    }
    
    mysqli_stmt_close($stmt);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Shipment</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-info">
        <div class="container">
            <a class="navbar-brand" href="<?php echo $is_logged_in ? 'dashboard.php' : '../index.php'; ?>">
                <i class="fas fa-shipping-fast"></i> Swift Courier
            </a>
            <div class="navbar-nav ms-auto">
                <?php if ($is_logged_in): ?>
                    <a class="nav-link" href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
                    <a class="nav-link active" href="track.php"><i class="fas fa-search-location"></i> Track</a>
                    <a class="nav-link" href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                <?php else: ?>
                    <a class="nav-link" href="login.php"><i class="fas fa-sign-in-alt"></i> Login</a>
                    <a class="nav-link" href="register.php"><i class="fas fa-user-plus"></i> Register</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <div class="container mt-5">
        <div class="tracking-container">
            <div class="tracking-card">
                <h2 class="text-center mb-4">
                    <i class="fas fa-search-location"></i> Track Your Shipment
                </h2>
                
                <form method="POST" action="" class="mb-4">
                    <div class="input-group input-group-lg">
                        <input type="text" class="form-control" name="consignment" 
                               placeholder="Enter Consignment Number (e.g., CN20260212000001)"
                               value="<?php echo $consignment ?? ''; ?>" required>
                        <button class="btn btn-info" type="submit">
                            <i class="fas fa-search"></i> Track
                        </button>
                    </div>
                </form>

                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <?php if ($shipment): ?>
                    <!-- Shipment Details -->
                    <div class="card mb-4">
                        <div class="card-header bg-info text-white">
                            <h5 class="mb-0">
                                <i class="fas fa-box"></i> Shipment Details
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <strong>Consignment Number:</strong><br>
                                    <span class="badge bg-primary"><?php echo $shipment['consignment_number']; ?></span>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <strong>Current Status:</strong><br>
                                    <span class="badge bg-<?php echo getStatusBadge($shipment['current_status']); ?> fs-6">
                                        <?php echo $shipment['current_status']; ?>
                                    </span>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <strong>From:</strong><br>
                                    <?php echo $shipment['sender_city']; ?>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <strong>To:</strong><br>
                                    <?php echo $shipment['receiver_city']; ?>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <strong>Booking Date:</strong><br>
                                    <?php echo formatDate($shipment['booking_date'], 'd M Y H:i'); ?>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <strong>Expected Delivery:</strong><br>
                                    <?php echo formatDate($shipment['expected_delivery_date'], 'd M Y'); ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Tracking Timeline -->
                    <div class="card">
                        <div class="card-header bg-info text-white">
                            <h5 class="mb-0">
                                <i class="fas fa-route"></i> Tracking History
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="tracking-timeline">
                                <?php foreach ($tracking as $index => $track): ?>
                                <div class="tracking-item <?php echo $index === 0 ? 'active' : 'completed'; ?>">
                                    <div class="tracking-icon">
                                        <i class="fas fa-<?php echo $index === 0 ? 'map-marker-alt' : 'check'; ?>"></i>
                                    </div>
                                    <div class="tracking-line"></div>
                                    <div class="tracking-content">
                                        <h6><?php echo $track['status']; ?></h6>
                                        <p>
                                            <i class="fas fa-map-marker-alt"></i> <?php echo $track['location']; ?><br>
                                            <i class="fas fa-clock"></i> <?php echo formatDate($track['updated_at'], 'd M Y H:i'); ?>
                                            <?php if ($track['remarks']): ?>
                                                <br><i class="fas fa-comment"></i> <?php echo $track['remarks']; ?>
                                            <?php endif; ?>
                                        </p>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <div class="text-center mt-4 no-print">
                        <button onclick="window.print()" class="btn btn-secondary">
                            <i class="fas fa-print"></i> Print Details
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <footer class="bg-light text-center text-muted py-3 mt-5">
        <p class="mb-0">&copy; <?php echo date('Y'); ?> Swift Courier Services. All rights reserved.</p>
    </footer>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>