<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isLoggedIn('admin')) {
    redirect('login.php');
}

$type = $_GET['type'] ?? 'all';
$format = $_GET['format'] ?? 'xlsx';

// Build query based on type
$query = "SELECT 
    consignment_number,
    sender_name,
    sender_city,
    receiver_name,
    receiver_city,
    package_weight,
    total_amount,
    current_status,
    DATE_FORMAT(booking_date, '%d-%m-%Y %H:%i') as booking_date,
    DATE_FORMAT(expected_delivery_date, '%d-%m-%Y') as expected_delivery_date
    FROM shipments 
    WHERE is_deleted = 0";

if ($type == 'date') {
    $start_date = sanitize($_GET['start_date']);
    $end_date = sanitize($_GET['end_date']);
    $query .= " AND DATE(booking_date) BETWEEN '$start_date' AND '$end_date'";
} elseif ($type == 'city') {
    $city = sanitize($_GET['city']);
    $query .= " AND (sender_city = '$city' OR receiver_city = '$city')";
}

$query .= " ORDER BY booking_date DESC";
$result = mysqli_query($conn, $query);

// Generate Excel file
if ($format == 'xlsx') {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="shipment_report_' . date('Ymd_His') . '.xls"');
    header('Cache-Control: max-age=0');
    
    echo '<table border="1">';
    echo '<tr>';
    echo '<th>Consignment #</th>';
    echo '<th>Sender</th>';
    echo '<th>From</th>';
    echo '<th>Receiver</th>';
    echo '<th>To</th>';
    echo '<th>Weight (kg)</th>';
    echo '<th>Amount (₹)</th>';
    echo '<th>Status</th>';
    echo '<th>Booking Date</th>';
    echo '<th>Expected Delivery</th>';
    echo '</tr>';
    
    while ($row = mysqli_fetch_assoc($result)) {
        echo '<tr>';
        echo '<td>' . $row['consignment_number'] . '</td>';
        echo '<td>' . $row['sender_name'] . '</td>';
        echo '<td>' . $row['sender_city'] . '</td>';
        echo '<td>' . $row['receiver_name'] . '</td>';
        echo '<td>' . $row['receiver_city'] . '</td>';
        echo '<td>' . $row['package_weight'] . '</td>';
        echo '<td>' . $row['total_amount'] . '</td>';
        echo '<td>' . $row['current_status'] . '</td>';
        echo '<td>' . $row['booking_date'] . '</td>';
        echo '<td>' . $row['expected_delivery_date'] . '</td>';
        echo '</tr>';
    }
    
    echo '</table>';
}

exit();
?>
