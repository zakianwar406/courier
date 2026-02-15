<?php
$page_title = "New Shipment";
require_once __DIR__ . '/../includes/admin_header.php';
require_once __DIR__ . '/../config/email.php';

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get form data
    $sender_name = sanitize($_POST['sender_name']);
    $sender_phone = sanitize($_POST['sender_phone']);
    $sender_email = sanitize($_POST['sender_email']);
    $sender_address = sanitize($_POST['sender_address']);
    $sender_city = sanitize($_POST['sender_city']);
    $sender_state = sanitize($_POST['sender_state']);
    $sender_postal = sanitize($_POST['sender_postal']);
    
    $receiver_name = sanitize($_POST['receiver_name']);
    $receiver_phone = sanitize($_POST['receiver_phone']);
    $receiver_email = sanitize($_POST['receiver_email']);
    $receiver_address = sanitize($_POST['receiver_address']);
    $receiver_city = sanitize($_POST['receiver_city']);
    $receiver_state = sanitize($_POST['receiver_state']);
    $receiver_postal = sanitize($_POST['receiver_postal']);
    
    $package_desc = sanitize($_POST['package_description']);
    $package_weight = sanitize($_POST['package_weight']);
    $package_dimensions = sanitize($_POST['package_dimensions']);
    $quantity = sanitize($_POST['quantity']);
    $courier_type_id = sanitize($_POST['courier_type_id']);
    $courier_company_id = sanitize($_POST['courier_company_id']);
    $declared_value = sanitize($_POST['declared_value']);
    $payment_mode = sanitize($_POST['payment_mode']);
    $payment_status = sanitize($_POST['payment_status']);
    
    // Calculate charges
    $freight = calculateFreight($courier_type_id, $package_weight);
    $packing = ($freight * 0.05); // 5% of freight
    $insurance = ($declared_value * 0.01); // 1% of declared value
    $tax_percentage = getSetting('tax_percentage') ?? 18;
    $subtotal = $freight + $packing + $insurance;
    $tax = ($subtotal * $tax_percentage / 100);
    $total = $subtotal + $tax;
    
    // Expected delivery date (type-based)
    $type_query = "SELECT type_name FROM courier_types WHERE type_id = ?";
    $type_stmt = mysqli_prepare($conn, $type_query);
    mysqli_stmt_bind_param($type_stmt, "i", $courier_type_id);
    mysqli_stmt_execute($type_stmt);
    $type_result = mysqli_stmt_get_result($type_stmt);
    $type_row = mysqli_fetch_assoc($type_result);
    
    $delivery_days = 5; // Default
    if ($type_row) {
        $type_name = $type_row['type_name'];
        if (strpos($type_name, 'Overnight') !== false) {
            $delivery_days = 1;
        } elseif (strpos($type_name, 'Express') !== false) {
            $delivery_days = 3;
        }
    }
    mysqli_stmt_close($type_stmt);
    
    $expected_delivery = date('Y-m-d', strtotime("+$delivery_days days"));
    
    // Generate consignment number
    $consignment = generateConsignmentNumber();
    
    // Insert shipment
    $query = "INSERT INTO shipments (
        consignment_number, sender_name, sender_phone, sender_email, sender_address, 
        sender_city, sender_state, sender_postal_code, receiver_name, receiver_phone, 
        receiver_email, receiver_address, receiver_city, receiver_state, receiver_postal_code,
        package_description, package_weight, package_dimensions, quantity, courier_type_id, 
        courier_company_id, declared_value, freight_charges, packing_charges, insurance_charges, 
        tax_amount, total_amount, expected_delivery_date, origin_branch, destination_branch, 
        current_location, created_by_admin, payment_mode, payment_status, current_status
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "ssssssssssssssssdsiiddddddssssiss",
        $consignment, $sender_name, $sender_phone, $sender_email, $sender_address,
        $sender_city, $sender_state, $sender_postal, $receiver_name, $receiver_phone,
        $receiver_email, $receiver_address, $receiver_city, $receiver_state, $receiver_postal,
        $package_desc, $package_weight, $package_dimensions, $quantity, $courier_type_id,
        $courier_company_id, $declared_value, $freight, $packing, $insurance,
        $tax, $total, $expected_delivery, $sender_city, $receiver_city,
        $sender_city, $admin_id, $payment_mode, $payment_status, 'Booked'
    );
    
    if (mysqli_stmt_execute($stmt)) {
        $shipment_id = mysqli_insert_id($conn);
        
        // Log activity
        logActivity('Admin', $admin_id, 'Create Shipment', "Created shipment $consignment");
        
        // Send email notification
        if (!empty($sender_email)) {
            $shipment_data = [
                'consignment_number' => $consignment,
                'sender_name' => $sender_name,
                'sender_email' => $sender_email,
                'sender_city' => $sender_city,
                'receiver_city' => $receiver_city,
                'package_weight' => $package_weight,
                'total_amount' => $total,
                'expected_delivery_date' => formatDate($expected_delivery)
            ];
            sendBookingConfirmation($shipment_data);
        }
        
        $success = "Shipment created successfully! Consignment Number: <strong>$consignment</strong>";
    } else {
        $error = "Error creating shipment: " . mysqli_error($conn);
    }
    
    mysqli_stmt_close($stmt);
}

// Get courier types and companies
$types_query = "SELECT * FROM courier_types WHERE is_active = 1";
$types_result = mysqli_query($conn, $types_query);

$companies_query = "SELECT * FROM courier_companies WHERE is_active = 1";
$companies_result = mysqli_query($conn, $companies_query);
?>

<div class="row">
    <div class="col-12">
        <h2 class="mb-4"><i class="fas fa-plus-circle"></i> Create New Shipment</h2>
    </div>
</div>

<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle"></i> <?php echo $success; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="form-card">
    <form method="POST" action="">
        <!-- Sender Details -->
        <div class="form-section">
            <h5><i class="fas fa-user"></i> Sender Details</h5>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="sender_name" class="form-label">Full Name *</label>
                    <input type="text" class="form-control" id="sender_name" name="sender_name" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="sender_phone" class="form-label">Phone *</label>
                    <input type="tel" class="form-control" id="sender_phone" name="sender_phone" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="sender_email" class="form-label">Email</label>
                    <input type="email" class="form-control" id="sender_email" name="sender_email">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="sender_city" class="form-label">City *</label>
                    <input type="text" class="form-control" id="sender_city" name="sender_city" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="sender_state" class="form-label">State</label>
                    <input type="text" class="form-control" id="sender_state" name="sender_state">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="sender_postal" class="form-label">Postal Code *</label>
                    <input type="text" class="form-control" id="sender_postal" name="sender_postal" required>
                </div>
                <div class="col-12 mb-3">
                    <label for="sender_address" class="form-label">Address *</label>
                    <textarea class="form-control" id="sender_address" name="sender_address" rows="2" required></textarea>
                </div>
            </div>
        </div>

        <!-- Receiver Details -->
        <div class="form-section">
            <h5><i class="fas fa-user-check"></i> Receiver Details</h5>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="receiver_name" class="form-label">Full Name *</label>
                    <input type="text" class="form-control" id="receiver_name" name="receiver_name" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="receiver_phone" class="form-label">Phone *</label>
                    <input type="tel" class="form-control" id="receiver_phone" name="receiver_phone" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="receiver_email" class="form-label">Email</label>
                    <input type="email" class="form-control" id="receiver_email" name="receiver_email">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="receiver_city" class="form-label">City *</label>
                    <input type="text" class="form-control" id="receiver_city" name="receiver_city" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="receiver_state" class="form-label">State</label>
                    <input type="text" class="form-control" id="receiver_state" name="receiver_state">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="receiver_postal" class="form-label">Postal Code *</label>
                    <input type="text" class="form-control" id="receiver_postal" name="receiver_postal" required>
                </div>
                <div class="col-12 mb-3">
                    <label for="receiver_address" class="form-label">Address *</label>
                    <textarea class="form-control" id="receiver_address" name="receiver_address" rows="2" required></textarea>
                </div>
            </div>
        </div>

        <!-- Package Details -->
        <div class="form-section">
            <h5><i class="fas fa-box"></i> Package Details</h5>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="package_description" class="form-label">Description *</label>
                    <input type="text" class="form-control" id="package_description" name="package_description" required>
                </div>
                <div class="col-md-3 mb-3">
                    <label for="package_weight" class="form-label">Weight (kg) *</label>
                    <input type="number" step="0.01" class="form-control" id="package_weight" name="package_weight" required>
                </div>
                <div class="col-md-3 mb-3">
                    <label for="quantity" class="form-label">Quantity</label>
                    <input type="number" class="form-control" id="quantity" name="quantity" value="1">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="package_dimensions" class="form-label">Dimensions (L x W x H)</label>
                    <input type="text" class="form-control" id="package_dimensions" name="package_dimensions" 
                           placeholder="e.g., 30 x 20 x 10 cm">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="declared_value" class="form-label">Declared Value (₹)</label>
                    <input type="number" step="0.01" class="form-control" id="declared_value" name="declared_value" value="0">
                </div>
            </div>
        </div>

        <!-- Courier Details -->
        <div class="form-section">
            <h5><i class="fas fa-shipping-fast"></i> Courier Details</h5>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="courier_type_id" class="form-label">Courier Type *</label>
                    <select class="form-select" id="courier_type_id" name="courier_type_id" required>
                        <option value="">Select Type</option>
                        <?php while ($type = mysqli_fetch_assoc($types_result)): ?>
                            <option value="<?php echo $type['type_id']; ?>">
                                <?php echo $type['type_name']; ?> - Base: ₹<?php echo $type['base_price']; ?> 
                                + ₹<?php echo $type['price_per_kg']; ?>/kg
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="courier_company_id" class="form-label">Courier Company *</label>
                    <select class="form-select" id="courier_company_id" name="courier_company_id" required>
                        <option value="">Select Company</option>
                        <?php while ($company = mysqli_fetch_assoc($companies_result)): ?>
                            <option value="<?php echo $company['company_id']; ?>">
                                <?php echo $company['company_name']; ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="payment_mode" class="form-label">Payment Mode *</label>
                    <select class="form-select" id="payment_mode" name="payment_mode" required>
                        <option value="Cash">Cash</option>
                        <option value="Card">Card</option>
                        <option value="Online">Online</option>
                        <option value="COD">Cash on Delivery</option>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="payment_status" class="form-label">Payment Status *</label>
                    <select class="form-select" id="payment_status" name="payment_status" required>
                        <option value="Pending">Pending</option>
                        <option value="Paid">Paid</option>
                        <option value="COD">COD</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="text-end">
            <button type="reset" class="btn btn-secondary">
                <i class="fas fa-redo"></i> Reset
            </button>
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Create Shipment
            </button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
