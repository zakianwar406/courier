<?php
$page_title = "All Shipments";
require_once __DIR__ . '/../includes/admin_header.php';

// Get all shipments
$query = "SELECT s.*, ct.type_name, cc.company_name 
          FROM shipments s
          LEFT JOIN courier_types ct ON s.courier_type_id = ct.type_id
          LEFT JOIN courier_companies cc ON s.courier_company_id = cc.company_id
          WHERE s.is_deleted = 0
          ORDER BY s.booking_date DESC";
$result = mysqli_query($conn, $query);
?>

<div class="row">
    <div class="col-12">
        <h2 class="mb-4"><i class="fas fa-list"></i> All Shipments</h2>
    </div>
</div>

<div class="table-container">
    <div class="table-responsive">
        <table class="table table-striped table-hover data-table">
            <thead>
                <tr>
                    <th>Consignment #</th>
                    <th>Sender</th>
                    <th>From</th>
                    <th>Receiver</th>
                    <th>To</th>
                    <th>Weight</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Booking Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                <tr>
                    <td><strong><?php echo $row['consignment_number']; ?></strong></td>
                    <td><?php echo $row['sender_name']; ?></td>
                    <td><?php echo $row['sender_city']; ?></td>
                    <td><?php echo $row['receiver_name']; ?></td>
                    <td><?php echo $row['receiver_city']; ?></td>
                    <td><?php echo $row['package_weight']; ?> kg</td>
                    <td><?php echo formatCurrency($row['total_amount']); ?></td>
                    <td>
                        <span class="badge bg-<?php echo getStatusBadge($row['current_status']); ?>">
                            <?php echo $row['current_status']; ?>
                        </span>
                    </td>
                    <td><?php echo formatDate($row['booking_date'], 'd M Y'); ?></td>
                    <td>
                        <a href="view_shipment.php?id=<?php echo $row['shipment_id']; ?>" 
                           class="btn btn-sm btn-info" title="View">
                            <i class="fas fa-eye"></i>
                        </a>
                        <a href="edit_shipment.php?id=<?php echo $row['shipment_id']; ?>" 
                           class="btn btn-sm btn-primary" title="Edit">
                            <i class="fas fa-edit"></i>
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
