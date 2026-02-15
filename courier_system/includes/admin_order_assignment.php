<?php
session_start();
require_once '../config/database.php';
require_once 'order_assignment_system.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

$assignment_system = new OrderAssignmentSystem($conn);

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    switch ($_POST['action']) {
        case 'auto_assign':
            $result = $assignment_system->autoAssignOrder(
                $_POST['shipment_id'],
                $_POST['sender_city'],
                $_POST['receiver_city']
            );
            echo json_encode($result);
            exit();
            
        case 'manual_assign':
            $result = $assignment_system->manualAssignOrder(
                $_POST['shipment_id'],
                $_POST['agent_id'],
                $_SESSION['admin_id']
            );
            echo json_encode($result);
            exit();
            
        case 'reassign':
            $result = $assignment_system->reassignOrder(
                $_POST['shipment_id'],
                $_POST['new_agent_id'],
                $_POST['reason'],
                $_SESSION['admin_id']
            );
            echo json_encode($result);
            exit();
            
        case 'get_agents':
            $city = $_POST['city'] ?? null;
            $agents = $assignment_system->getAvailableAgents($city);
            echo json_encode(['success' => true, 'agents' => $agents]);
            exit();
    }
}

// Get unassigned orders
$unassigned_query = "SELECT 
    s.shipment_id,
    s.consignment_number,
    s.sender_name,
    s.sender_city,
    s.receiver_name,
    s.receiver_city,
    s.current_status,
    s.booking_date,
    s.total_amount,
    c.full_name as customer_name,
    ct.type_name as courier_type
FROM shipments s
LEFT JOIN customers c ON s.customer_id = c.customer_id
LEFT JOIN courier_types ct ON s.courier_type_id = ct.type_id
WHERE s.assigned_agent_id IS NULL
AND s.current_status NOT IN ('Delivered', 'Cancelled')
ORDER BY s.booking_date DESC";

$unassigned_result = $conn->query($unassigned_query);

// Get assigned orders
$assigned_query = "SELECT 
    s.shipment_id,
    s.consignment_number,
    s.sender_name,
    s.sender_city,
    s.receiver_name,
    s.receiver_city,
    s.current_status,
    s.booking_date,
    s.assigned_at,
    s.assignment_type,
    a.agent_id,
    a.full_name as agent_name,
    a.city as agent_city,
    a.branch_location
FROM shipments s
JOIN agents a ON s.assigned_agent_id = a.agent_id
WHERE s.current_status NOT IN ('Delivered', 'Cancelled')
ORDER BY s.assigned_at DESC
LIMIT 50";

$assigned_result = $conn->query($assigned_query);

// Get agent workload statistics
$workload_query = "SELECT * FROM agent_workload_view ORDER BY active_orders DESC";
$workload_result = $conn->query($workload_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Assignment Management - Courier System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        .order-card {
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 10px;
            cursor: move;
            transition: all 0.3s;
            background: white;
        }
        .order-card:hover {
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            transform: translateY(-2px);
        }
        .order-card.dragging {
            opacity: 0.5;
        }
        .agent-zone {
            background: #f8f9fa;
            border: 2px dashed #dee2e6;
            border-radius: 8px;
            padding: 20px;
            min-height: 200px;
            margin-bottom: 20px;
        }
        .agent-zone.drag-over {
            background: #e7f3ff;
            border-color: #0d6efd;
        }
        .workload-indicator {
            display: inline-block;
            width: 100px;
            height: 8px;
            background: #e9ecef;
            border-radius: 4px;
            overflow: hidden;
        }
        .workload-bar {
            height: 100%;
            transition: width 0.3s;
        }
        .workload-low { background: #28a745; }
        .workload-medium { background: #ffc107; }
        .workload-high { background: #dc3545; }
        .stats-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .quick-assign-btn {
            font-size: 0.875rem;
            padding: 0.25rem 0.5rem;
        }
        .route-info {
            font-size: 0.875rem;
            color: #6c757d;
        }
        .assignment-badge {
            font-size: 0.75rem;
        }
    </style>
</head>
<body>
    <?php include '../includes/admin_navbar.php'; ?>

    <div class="container-fluid mt-4">
        <div class="row">
            <div class="col-md-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="fas fa-tasks"></i> Order Assignment Management</h2>
                    <div class="btn-group">
                        <button class="btn btn-primary" onclick="autoAssignAll()">
                            <i class="fas fa-magic"></i> Auto-Assign All
                        </button>
                        <button class="btn btn-outline-primary" onclick="refreshView()">
                            <i class="fas fa-sync"></i> Refresh
                        </button>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="stats-card">
                            <h3><?php echo $unassigned_result->num_rows; ?></h3>
                            <p class="mb-0"><i class="fas fa-clock"></i> Unassigned Orders</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stats-card" style="background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);">
                            <h3><?php echo $assigned_result->num_rows; ?></h3>
                            <p class="mb-0"><i class="fas fa-check-circle"></i> Assigned Orders</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stats-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                            <h3><?php echo $workload_result->num_rows; ?></h3>
                            <p class="mb-0"><i class="fas fa-users"></i> Active Agents</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stats-card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                            <h3 id="assignmentRate">-</h3>
                            <p class="mb-0"><i class="fas fa-chart-line"></i> Assignment Rate</p>
                        </div>
                    </div>
                </div>

                <ul class="nav nav-tabs mb-3" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="unassigned-tab" data-bs-toggle="tab" 
                                data-bs-target="#unassigned" type="button" role="tab">
                            <i class="fas fa-inbox"></i> Unassigned Orders 
                            <span class="badge bg-danger"><?php echo $unassigned_result->num_rows; ?></span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="assigned-tab" data-bs-toggle="tab" 
                                data-bs-target="#assigned" type="button" role="tab">
                            <i class="fas fa-check"></i> Assigned Orders
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="agents-tab" data-bs-toggle="tab" 
                                data-bs-target="#agents" type="button" role="tab">
                            <i class="fas fa-users"></i> Agent Workload
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    <!-- Unassigned Orders Tab -->
                    <div class="tab-pane fade show active" id="unassigned" role="tabpanel">
                        <div class="card">
                            <div class="card-body">
                                <div class="row mb-3">
                                    <div class="col-md-4">
                                        <input type="text" class="form-control" id="searchUnassigned" 
                                               placeholder="Search by consignment, customer, city...">
                                    </div>
                                    <div class="col-md-3">
                                        <select class="form-select" id="filterCity">
                                            <option value="">All Cities</option>
                                            <?php
                                            $cities_query = "SELECT DISTINCT sender_city FROM shipments ORDER BY sender_city";
                                            $cities_result = $conn->query($cities_query);
                                            while ($city = $cities_result->fetch_assoc()) {
                                                echo "<option value='{$city['sender_city']}'>{$city['sender_city']}</option>";
                                            }
                                            ?>
                                        </select>
                                    </div>
                                </div>

                                <div id="unassignedOrdersList">
                                    <?php if ($unassigned_result->num_rows == 0): ?>
                                        <div class="alert alert-success">
                                            <i class="fas fa-check-circle"></i> All orders are assigned!
                                        </div>
                                    <?php else: ?>
                                        <?php while ($order = $unassigned_result->fetch_assoc()): ?>
                                            <div class="order-card" draggable="true" data-shipment-id="<?php echo $order['shipment_id']; ?>"
                                                 data-sender-city="<?php echo $order['sender_city']; ?>"
                                                 data-receiver-city="<?php echo $order['receiver_city']; ?>">
                                                <div class="row align-items-center">
                                                    <div class="col-md-4">
                                                        <h6 class="mb-1">
                                                            <i class="fas fa-box"></i>
                                                            <?php echo $order['consignment_number']; ?>
                                                        </h6>
                                                        <small class="text-muted">
                                                            <i class="fas fa-user"></i> <?php echo $order['customer_name']; ?>
                                                        </small>
                                                        <br>
                                                        <span class="badge bg-warning">
                                                            <?php echo $order['current_status']; ?>
                                                        </span>
                                                    </div>
                                                    <div class="col-md-4">
                                                        <div class="route-info">
                                                            <i class="fas fa-map-marker-alt text-success"></i>
                                                            <strong><?php echo $order['sender_city']; ?></strong>
                                                            <i class="fas fa-arrow-right mx-2"></i>
                                                            <i class="fas fa-map-marker-alt text-danger"></i>
                                                            <strong><?php echo $order['receiver_city']; ?></strong>
                                                        </div>
                                                        <small class="text-muted d-block mt-1">
                                                            <i class="fas fa-calendar"></i>
                                                            <?php echo date('d M Y, h:i A', strtotime($order['booking_date'])); ?>
                                                        </small>
                                                    </div>
                                                    <div class="col-md-4 text-end">
                                                        <h6 class="text-primary mb-2">
                                                            PKR <?php echo number_format($order['total_amount'], 2); ?>
                                                        </h6>
                                                        <div class="btn-group btn-group-sm">
                                                            <button class="btn btn-success quick-assign-btn" 
                                                                    onclick="autoAssignSingle(<?php echo $order['shipment_id']; ?>, 
                                                                                            '<?php echo $order['sender_city']; ?>', 
                                                                                            '<?php echo $order['receiver_city']; ?>')">
                                                                <i class="fas fa-magic"></i> Auto
                                                            </button>
                                                            <button class="btn btn-primary quick-assign-btn" 
                                                                    onclick="showManualAssign(<?php echo $order['shipment_id']; ?>,
                                                                                            '<?php echo $order['sender_city']; ?>')">
                                                                <i class="fas fa-hand-pointer"></i> Manual
                                                            </button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endwhile; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Assigned Orders Tab -->
                    <div class="tab-pane fade" id="assigned" role="tabpanel">
                        <div class="card">
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Consignment</th>
                                                <th>Route</th>
                                                <th>Assigned Agent</th>
                                                <th>Assignment Type</th>
                                                <th>Assigned At</th>
                                                <th>Status</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php while ($order = $assigned_result->fetch_assoc()): ?>
                                                <tr>
                                                    <td>
                                                        <strong><?php echo $order['consignment_number']; ?></strong>
                                                        <br>
                                                        <small class="text-muted"><?php echo $order['sender_name']; ?></small>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-success"><?php echo $order['sender_city']; ?></span>
                                                        <i class="fas fa-arrow-right mx-1"></i>
                                                        <span class="badge bg-danger"><?php echo $order['receiver_city']; ?></span>
                                                    </td>
                                                    <td>
                                                        <strong><?php echo $order['agent_name']; ?></strong>
                                                        <br>
                                                        <small class="text-muted">
                                                            <i class="fas fa-building"></i> <?php echo $order['branch_location']; ?>
                                                        </small>
                                                    </td>
                                                    <td>
                                                        <span class="badge assignment-badge <?php 
                                                            echo $order['assignment_type'] == 'auto' ? 'bg-info' : 
                                                                ($order['assignment_type'] == 'manual' ? 'bg-primary' : 'bg-warning'); 
                                                        ?>">
                                                            <?php echo ucfirst($order['assignment_type']); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <?php echo date('d M Y, h:i A', strtotime($order['assigned_at'])); ?>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-warning"><?php echo $order['current_status']; ?></span>
                                                    </td>
                                                    <td>
                                                        <button class="btn btn-sm btn-outline-primary" 
                                                                onclick="showReassign(<?php echo $order['shipment_id']; ?>, 
                                                                                     <?php echo $order['agent_id']; ?>)">
                                                            <i class="fas fa-exchange-alt"></i> Reassign
                                                        </button>
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Agent Workload Tab -->
                    <div class="tab-pane fade" id="agents" role="tabpanel">
                        <div class="card">
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Agent Name</th>
                                                <th>Branch / City</th>
                                                <th>Active Orders</th>
                                                <th>Pending</th>
                                                <th>In Transit</th>
                                                <th>Delivered Today</th>
                                                <th>Workload</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php 
                                            $workload_result->data_seek(0);
                                            while ($agent = $workload_result->fetch_assoc()): 
                                                $workload_percent = min(100, ($agent['active_orders'] / 20) * 100);
                                                $workload_class = $workload_percent < 50 ? 'workload-low' : 
                                                                 ($workload_percent < 80 ? 'workload-medium' : 'workload-high');
                                            ?>
                                                <tr>
                                                    <td>
                                                        <strong><?php echo $agent['full_name']; ?></strong>
                                                    </td>
                                                    <td>
                                                        <i class="fas fa-building"></i> <?php echo $agent['branch_location']; ?>
                                                        <br>
                                                        <small class="text-muted"><?php echo $agent['city']; ?></small>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-primary"><?php echo $agent['active_orders']; ?></span>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-warning"><?php echo $agent['pending_orders']; ?></span>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-info"><?php echo $agent['in_transit_orders']; ?></span>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-success"><?php echo $agent['delivered_today']; ?></span>
                                                    </td>
                                                    <td>
                                                        <div class="workload-indicator">
                                                            <div class="workload-bar <?php echo $workload_class; ?>" 
                                                                 style="width: <?php echo $workload_percent; ?>%"></div>
                                                        </div>
                                                        <small class="text-muted ms-2"><?php echo round($workload_percent); ?>%</small>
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

    <!-- Manual Assignment Modal -->
    <div class="modal fade" id="manualAssignModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-hand-pointer"></i> Manual Order Assignment
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="manualShipmentId">
                    <div class="mb-3">
                        <label class="form-label">Select Agent</label>
                        <div id="agentsList" class="row"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Reassign Modal -->
    <div class="modal fade" id="reassignModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-exchange-alt"></i> Reassign Order
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="reassignShipmentId">
                    <input type="hidden" id="reassignCurrentAgent">
                    <div class="mb-3">
                        <label class="form-label">Select New Agent</label>
                        <select class="form-select" id="reassignAgentSelect"></select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Reason for Reassignment</label>
                        <textarea class="form-control" id="reassignReason" rows="3" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" onclick="confirmReassign()">
                        <i class="fas fa-check"></i> Confirm Reassign
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        // Auto-assign single order
        function autoAssignSingle(shipmentId, senderCity, receiverCity) {
            if (!confirm('Auto-assign this order to the best available agent?')) return;
            
            $.ajax({
                url: '',
                method: 'POST',
                data: {
                    action: 'auto_assign',
                    shipment_id: shipmentId,
                    sender_city: senderCity,
                    receiver_city: receiverCity
                },
                success: function(response) {
                    if (response.success) {
                        showAlert('success', `Order assigned to ${response.agent_name}`);
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        showAlert('danger', response.message);
                    }
                }
            });
        }

        // Show manual assignment modal
        function showManualAssign(shipmentId, city) {
            $('#manualShipmentId').val(shipmentId);
            
            $.ajax({
                url: '',
                method: 'POST',
                data: {
                    action: 'get_agents',
                    city: city
                },
                success: function(response) {
                    if (response.success) {
                        let html = '';
                        response.agents.forEach(agent => {
                            html += `
                                <div class="col-md-6 mb-3">
                                    <div class="card agent-card" style="cursor: pointer;" 
                                         onclick="assignToAgent(${shipmentId}, ${agent.agent_id})">
                                        <div class="card-body">
                                            <h6>${agent.full_name}</h6>
                                            <small class="text-muted">${agent.branch_location}, ${agent.city}</small>
                                            <div class="mt-2">
                                                <span class="badge bg-warning">${agent.active_orders} Active</span>
                                                <span class="badge bg-success">${agent.monthly_completed} Completed</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            `;
                        });
                        $('#agentsList').html(html);
                        $('#manualAssignModal').modal('show');
                    }
                }
            });
        }

        // Assign to specific agent
        function assignToAgent(shipmentId, agentId) {
            $.ajax({
                url: '',
                method: 'POST',
                data: {
                    action: 'manual_assign',
                    shipment_id: shipmentId,
                    agent_id: agentId
                },
                success: function(response) {
                    if (response.success) {
                        showAlert('success', `Order assigned to ${response.agent_name}`);
                        $('#manualAssignModal').modal('hide');
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        showAlert('danger', response.message);
                    }
                }
            });
        }

        // Show reassign modal
        function showReassign(shipmentId, currentAgentId) {
            $('#reassignShipmentId').val(shipmentId);
            $('#reassignCurrentAgent').val(currentAgentId);
            
            $.ajax({
                url: '',
                method: 'POST',
                data: { action: 'get_agents' },
                success: function(response) {
                    if (response.success) {
                        let options = '<option value="">Select Agent</option>';
                        response.agents.forEach(agent => {
                            if (agent.agent_id != currentAgentId) {
                                options += `<option value="${agent.agent_id}">${agent.full_name} - ${agent.city} (${agent.active_orders} active)</option>`;
                            }
                        });
                        $('#reassignAgentSelect').html(options);
                        $('#reassignModal').modal('show');
                    }
                }
            });
        }

        // Confirm reassignment
        function confirmReassign() {
            const shipmentId = $('#reassignShipmentId').val();
            const newAgentId = $('#reassignAgentSelect').val();
            const reason = $('#reassignReason').val();
            
            if (!newAgentId || !reason) {
                alert('Please select an agent and provide a reason');
                return;
            }
            
            $.ajax({
                url: '',
                method: 'POST',
                data: {
                    action: 'reassign',
                    shipment_id: shipmentId,
                    new_agent_id: newAgentId,
                    reason: reason
                },
                success: function(response) {
                    if (response.success) {
                        showAlert('success', response.message);
                        $('#reassignModal').modal('hide');
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        showAlert('danger', response.message);
                    }
                }
            });
        }

        // Show alert
        function showAlert(type, message) {
            const alertHtml = `
                <div class="alert alert-${type} alert-dismissible fade show position-fixed top-0 end-0 m-3" 
                     style="z-index: 9999;">
                    ${message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            `;
            $('body').append(alertHtml);
            setTimeout(() => $('.alert').fadeOut(), 3000);
        }

        // Refresh view
        function refreshView() {
            location.reload();
        }

        // Calculate assignment rate on page load
        $(document).ready(function() {
            const unassigned = <?php echo $unassigned_result->num_rows; ?>;
            const assigned = <?php echo $assigned_result->num_rows; ?>;
            const total = unassigned + assigned;
            const rate = total > 0 ? Math.round((assigned / total) * 100) : 0;
            $('#assignmentRate').text(rate + '%');
        });
    </script>
</body>
</html>
