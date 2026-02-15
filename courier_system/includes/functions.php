<?php
require_once __DIR__ . '/../config/database.php';

/**
 * Sanitize input data
 */
function sanitize($data) {
    global $conn;
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return mysqli_real_escape_string($conn, $data);
}

/**
 * Check if user is logged in
 */
function isLoggedIn($type) {
    return isset($_SESSION[$type . '_id']) && !empty($_SESSION[$type . '_id']);
}

/**
 * Redirect to page
 */
function redirect($url) {
    header("Location: " . $url);
    exit();
}

/**
 * Generate consignment number
 */
function generateConsignmentNumber() {
    global $conn;
    
    $query = "SELECT COALESCE(MAX(shipment_id), 0) + 1 AS next_id FROM shipments";
    $result = mysqli_query($conn, $query);
    $row = mysqli_fetch_assoc($result);
    $next_id = $row['next_id'];
    
    $consignment = 'CN' . date('Ymd') . str_pad($next_id, 6, '0', STR_PAD_LEFT);
    return $consignment;
}

/**
 * Log activity
 */
function logActivity($user_type, $user_id, $action, $description = null) {
    global $conn;
    
    $ip_address = $_SERVER['REMOTE_ADDR'];
    
    $query = "INSERT INTO activity_log (user_type, user_id, action, description, ip_address) 
              VALUES (?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "sisss", $user_type, $user_id, $action, $description, $ip_address);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

/**
 * Get system setting
 */
function getSetting($key) {
    global $conn;
    
    $query = "SELECT setting_value FROM system_settings WHERE setting_key = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "s", $key);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($row = mysqli_fetch_assoc($result)) {
        return $row['setting_value'];
    }
    
    mysqli_stmt_close($stmt);
    return null;
}

/**
 * Calculate freight charges
 */
function calculateFreight($type_id, $weight) {
    global $conn;
    
    $query = "SELECT base_price, price_per_kg FROM courier_types WHERE type_id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $type_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($row = mysqli_fetch_assoc($result)) {
        $freight = $row['base_price'] + ($row['price_per_kg'] * $weight);
        mysqli_stmt_close($stmt);
        return $freight;
    }
    
    mysqli_stmt_close($stmt);
    return 0;
}

/**
 * Format date
 */
function formatDate($date, $format = 'd-m-Y') {
    if (empty($date) || $date == '0000-00-00' || $date == '0000-00-00 00:00:00') {
        return '-';
    }
    return date($format, strtotime($date));
}

/**
 * Format currency
 */
function formatCurrency($amount) {
    return '₹' . number_format($amount, 2);
}

/**
 * Get status badge class
 */
function getStatusBadge($status) {
    $badges = [
        'Booked' => 'info',
        'In Transit' => 'warning',
        'Out for Delivery' => 'primary',
        'Delivered' => 'success',
        'Cancelled' => 'danger',
        'Returned' => 'secondary'
    ];
    
    return $badges[$status] ?? 'secondary';
}

/**
 * Update shipment status
 */
function updateShipmentStatus($shipment_id, $status, $location, $remarks, $updated_by_type, $updated_by_id) {
    global $conn;
    
    // Update shipment
    $query = "UPDATE shipments SET current_status = ?, current_location = ? WHERE shipment_id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "ssi", $status, $location, $shipment_id);
    $success = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    
    if ($success) {
        // Get consignment number
        $query = "SELECT consignment_number FROM shipments WHERE shipment_id = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "i", $shipment_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($result);
        $consignment = $row['consignment_number'];
        mysqli_stmt_close($stmt);
        
        // Insert tracking record
        $query = "INSERT INTO shipment_tracking (shipment_id, consignment_number, status, location, remarks, updated_by_type, updated_by_id) 
                  VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "isssssi", $shipment_id, $consignment, $status, $location, $remarks, $updated_by_type, $updated_by_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        
        // Update delivery date if delivered
        if ($status == 'Delivered') {
            $query = "UPDATE shipments SET actual_delivery_date = NOW() WHERE shipment_id = ?";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "i", $shipment_id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    }
    
    return $success;
}

/**
 * Check agent branch access
 */
function checkAgentBranchAccess($city, $agent_city) {
    return strtolower($city) == strtolower($agent_city);
}

/**
 * Get shipment details
 */
function getShipmentDetails($shipment_id) {
    global $conn;
    
    $query = "SELECT s.*, ct.type_name, cc.company_name 
              FROM shipments s
              LEFT JOIN courier_types ct ON s.courier_type_id = ct.type_id
              LEFT JOIN courier_companies cc ON s.courier_company_id = cc.company_id
              WHERE s.shipment_id = ? AND s.is_deleted = 0";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $shipment_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $shipment = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    
    return $shipment;
}

/**
 * Get tracking history
 */
function getTrackingHistory($consignment_number) {
    global $conn;
    
    $query = "SELECT * FROM shipment_tracking 
              WHERE consignment_number = ? 
              ORDER BY updated_at DESC";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "s", $consignment_number);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $tracking = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $tracking[] = $row;
    }
    
    mysqli_stmt_close($stmt);
    return $tracking;
}
?>
