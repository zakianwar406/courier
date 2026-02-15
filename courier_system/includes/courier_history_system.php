<?php
/**
 * Courier History & Advanced Tracking System
 * Complete shipment history, analytics, and detailed tracking
 */

class CourierHistorySystem {
    private $conn;
    
    public function __construct($connection) {
        $this->conn = $connection;
    }
    
    /**
     * Get complete shipment history for customer
     */
    public function getCustomerHistory($customer_id, $filters = []) {
        $query = "SELECT 
            s.*,
            c.full_name as customer_name,
            c.email as customer_email,
            a.full_name as agent_name,
            COUNT(st.tracking_id) as tracking_events
        FROM shipments s
        LEFT JOIN customers c ON s.customer_id = c.customer_id
        LEFT JOIN agents a ON s.assigned_agent_id = a.agent_id
        LEFT JOIN shipment_tracking st ON s.shipment_id = st.shipment_id
        WHERE s.customer_id = ?";
        
        $params = [$customer_id];
        $types = "i";
        
        // Apply filters
        if (!empty($filters['status'])) {
            $query .= " AND s.current_status = ?";
            $params[] = $filters['status'];
            $types .= "s";
        }
        
        if (!empty($filters['carrier'])) {
            $query .= " AND s.carrier_code = ?";
            $params[] = $filters['carrier'];
            $types .= "s";
        }
        
        if (!empty($filters['date_from'])) {
            $query .= " AND s.booking_date >= ?";
            $params[] = $filters['date_from'];
            $types .= "s";
        }
        
        if (!empty($filters['date_to'])) {
            $query .= " AND s.booking_date <= ?";
            $params[] = $filters['date_to'];
            $types .= "s";
        }
        
        if (!empty($filters['search'])) {
            $query .= " AND (s.consignment_number LIKE ? OR s.receiver_name LIKE ?)";
            $search_term = "%" . $filters['search'] . "%";
            $params[] = $search_term;
            $params[] = $search_term;
            $types .= "ss";
        }
        
        $query .= " GROUP BY s.shipment_id ORDER BY s.booking_date DESC";
        
        if (isset($filters['limit'])) {
            $query .= " LIMIT ?";
            $params[] = $filters['limit'];
            $types .= "i";
        }
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $history = [];
        while ($row = $result->fetch_assoc()) {
            $row['tracking_history'] = $this->getTrackingHistory($row['shipment_id']);
            $row['documents'] = $this->getShipmentDocuments($row['shipment_id']);
            $history[] = $row;
        }
        
        $stmt->close();
        return $history;
    }
    
    /**
     * Get detailed tracking history for shipment
     */
    public function getTrackingHistory($shipment_id) {
        $query = "SELECT 
            st.*,
            CASE st.updated_by_type
                WHEN 'Admin' THEN a.full_name
                WHEN 'Agent' THEN ag.full_name
                ELSE 'System'
            END as updated_by_name
        FROM shipment_tracking st
        LEFT JOIN admin a ON st.updated_by_type = 'Admin' AND st.updated_by_id = a.admin_id
        LEFT JOIN agents ag ON st.updated_by_type = 'Agent' AND st.updated_by_id = ag.agent_id
        WHERE st.shipment_id = ?
        ORDER BY st.updated_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $shipment_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $history = [];
        while ($row = $result->fetch_assoc()) {
            $history[] = $row;
        }
        
        $stmt->close();
        return $history;
    }
    
    /**
     * Get shipment documents (labels, invoices, etc.)
     */
    private function getShipmentDocuments($shipment_id) {
        $stmt = $this->conn->prepare("SELECT * FROM shipment_documents 
            WHERE shipment_id = ? ORDER BY created_at DESC");
        $stmt->bind_param("i", $shipment_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $documents = [];
        while ($row = $result->fetch_assoc()) {
            $documents[] = $row;
        }
        
        $stmt->close();
        return $documents;
    }
    
    /**
     * Get shipment statistics for customer
     */
    public function getCustomerStatistics($customer_id, $period = 'all') {
        $date_condition = "";
        if ($period === 'year') {
            $date_condition = "AND s.booking_date >= DATE_SUB(NOW(), INTERVAL 1 YEAR)";
        } elseif ($period === 'month') {
            $date_condition = "AND s.booking_date >= DATE_SUB(NOW(), INTERVAL 1 MONTH)";
        }
        
        $query = "SELECT 
            COUNT(*) as total_shipments,
            COUNT(CASE WHEN current_status = 'Delivered' THEN 1 END) as delivered,
            COUNT(CASE WHEN current_status = 'In Transit' THEN 1 END) as in_transit,
            COUNT(CASE WHEN current_status = 'Pending' THEN 1 END) as pending,
            COUNT(CASE WHEN current_status = 'Cancelled' THEN 1 END) as cancelled,
            SUM(total_amount) as total_spent,
            AVG(total_amount) as avg_shipment_cost,
            SUM(weight) as total_weight,
            COUNT(DISTINCT sender_city) as unique_sender_cities,
            COUNT(DISTINCT receiver_city) as unique_receiver_cities,
            COUNT(DISTINCT CASE WHEN sender_country != receiver_country THEN shipment_id END) as international_shipments
        FROM shipments s
        WHERE s.customer_id = ? $date_condition";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $customer_id);
        $stmt->execute();
        $stats = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        // Calculate delivery success rate
        $stats['success_rate'] = $stats['total_shipments'] > 0 
            ? round(($stats['delivered'] / $stats['total_shipments']) * 100, 2) 
            : 0;
        
        // Get most used carrier
        $stats['favorite_carrier'] = $this->getFavoriteCarrier($customer_id);
        
        // Get most frequent route
        $stats['most_frequent_route'] = $this->getMostFrequentRoute($customer_id);
        
        return $stats;
    }
    
    /**
     * Get customer's favorite carrier
     */
    private function getFavoriteCarrier($customer_id) {
        $stmt = $this->conn->prepare("SELECT carrier_name, COUNT(*) as usage_count
            FROM shipments
            WHERE customer_id = ? AND carrier_name IS NOT NULL
            GROUP BY carrier_name
            ORDER BY usage_count DESC
            LIMIT 1");
        $stmt->bind_param("i", $customer_id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        return $result['carrier_name'] ?? 'N/A';
    }
    
    /**
     * Get most frequent shipping route
     */
    private function getMostFrequentRoute($customer_id) {
        $stmt = $this->conn->prepare("SELECT 
            CONCAT(sender_city, ' → ', receiver_city) as route,
            COUNT(*) as frequency
            FROM shipments
            WHERE customer_id = ?
            GROUP BY sender_city, receiver_city
            ORDER BY frequency DESC
            LIMIT 1");
        $stmt->bind_param("i", $customer_id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        return $result['route'] ?? 'N/A';
    }
    
    /**
     * Get monthly shipment trends
     */
    public function getShipmentTrends($customer_id, $months = 12) {
        $query = "SELECT 
            DATE_FORMAT(booking_date, '%Y-%m') as month,
            COUNT(*) as shipment_count,
            SUM(total_amount) as total_spent,
            AVG(total_amount) as avg_cost
        FROM shipments
        WHERE customer_id = ?
        AND booking_date >= DATE_SUB(NOW(), INTERVAL ? MONTH)
        GROUP BY DATE_FORMAT(booking_date, '%Y-%m')
        ORDER BY month ASC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("ii", $customer_id, $months);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $trends = [];
        while ($row = $result->fetch_assoc()) {
            $trends[] = $row;
        }
        
        $stmt->close();
        return $trends;
    }
    
    /**
     * Export history to CSV
     */
    public function exportToCSV($customer_id, $filters = []) {
        $history = $this->getCustomerHistory($customer_id, $filters);
        
        $filename = 'shipment_history_' . date('Y-m-d') . '.csv';
        $filepath = 'exports/' . $filename;
        
        $fp = fopen($filepath, 'w');
        
        // CSV Headers
        $headers = [
            'Consignment Number', 'Booking Date', 'Status', 'Carrier', 
            'Sender', 'Sender City', 'Receiver', 'Receiver City', 
            'Weight (kg)', 'Amount', 'Delivered Date', 'Tracking Events'
        ];
        fputcsv($fp, $headers);
        
        // Data rows
        foreach ($history as $shipment) {
            $row = [
                $shipment['consignment_number'],
                $shipment['booking_date'],
                $shipment['current_status'],
                $shipment['carrier_name'] ?? 'N/A',
                $shipment['sender_name'],
                $shipment['sender_city'],
                $shipment['receiver_name'],
                $shipment['receiver_city'],
                $shipment['weight'],
                $shipment['total_amount'],
                $shipment['actual_delivery_date'] ?? 'N/A',
                $shipment['tracking_events']
            ];
            fputcsv($fp, $row);
        }
        
        fclose($fp);
        
        return [
            'success' => true,
            'filename' => $filename,
            'filepath' => $filepath,
            'record_count' => count($history)
        ];
    }
    
    /**
     * Generate shipment receipt/invoice
     */
    public function generateReceipt($shipment_id) {
        $stmt = $this->conn->prepare("SELECT s.*, c.full_name, c.email, c.phone
            FROM shipments s
            JOIN customers c ON s.customer_id = c.customer_id
            WHERE s.shipment_id = ?");
        $stmt->bind_param("i", $shipment_id);
        $stmt->execute();
        $shipment = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if (!$shipment) {
            return ['success' => false, 'message' => 'Shipment not found'];
        }
        
        // Generate PDF receipt (in production, use TCPDF/FPDF)
        $receipt_data = [
            'receipt_number' => 'RCP-' . $shipment['consignment_number'],
            'date' => date('Y-m-d'),
            'shipment' => $shipment,
            'breakdown' => [
                'base_rate' => $shipment['total_amount'] * 0.8,
                'fuel_surcharge' => $shipment['total_amount'] * 0.1,
                'handling' => $shipment['total_amount'] * 0.05,
                'insurance' => $shipment['total_amount'] * 0.05,
                'total' => $shipment['total_amount']
            ]
        ];
        
        $pdf_url = 'receipts/' . $receipt_data['receipt_number'] . '.pdf';
        
        return [
            'success' => true,
            'receipt' => $receipt_data,
            'pdf_url' => $pdf_url
        ];
    }
    
    /**
     * Get delivery performance report
     */
    public function getDeliveryPerformance($customer_id) {
        $query = "SELECT 
            COUNT(*) as total_deliveries,
            COUNT(CASE 
                WHEN actual_delivery_date <= expected_delivery_date 
                THEN 1 
            END) as on_time_deliveries,
            AVG(TIMESTAMPDIFF(HOUR, booking_date, actual_delivery_date)) as avg_delivery_hours,
            MIN(TIMESTAMPDIFF(HOUR, booking_date, actual_delivery_date)) as fastest_delivery,
            MAX(TIMESTAMPDIFF(HOUR, booking_date, actual_delivery_date)) as slowest_delivery
        FROM shipments
        WHERE customer_id = ?
        AND current_status = 'Delivered'
        AND actual_delivery_date IS NOT NULL";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $customer_id);
        $stmt->execute();
        $performance = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        $performance['on_time_rate'] = $performance['total_deliveries'] > 0
            ? round(($performance['on_time_deliveries'] / $performance['total_deliveries']) * 100, 2)
            : 0;
        
        return $performance;
    }
    
    /**
     * Search across all history
     */
    public function globalSearch($customer_id, $search_term) {
        $query = "SELECT s.*, 'shipment' as result_type
            FROM shipments s
            WHERE s.customer_id = ?
            AND (
                s.consignment_number LIKE ? OR
                s.sender_name LIKE ? OR
                s.receiver_name LIKE ? OR
                s.sender_city LIKE ? OR
                s.receiver_city LIKE ? OR
                s.sender_phone LIKE ? OR
                s.receiver_phone LIKE ?
            )
            ORDER BY s.booking_date DESC
            LIMIT 50";
        
        $search_pattern = "%" . $search_term . "%";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("isssssss", 
            $customer_id, $search_pattern, $search_pattern, $search_pattern,
            $search_pattern, $search_pattern, $search_pattern, $search_pattern
        );
        $stmt->execute();
        $results = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        
        return $results;
    }
    
    /**
     * Get shipment comparison (compare multiple shipments)
     */
    public function compareShipments($shipment_ids) {
        $placeholders = implode(',', array_fill(0, count($shipment_ids), '?'));
        $query = "SELECT * FROM shipments WHERE shipment_id IN ($placeholders)";
        
        $stmt = $this->conn->prepare($query);
        $types = str_repeat('i', count($shipment_ids));
        $stmt->bind_param($types, ...$shipment_ids);
        $stmt->execute();
        $shipments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        
        // Calculate comparison metrics
        $comparison = [
            'shipments' => $shipments,
            'metrics' => [
                'avg_cost' => array_sum(array_column($shipments, 'total_amount')) / count($shipments),
                'avg_weight' => array_sum(array_column($shipments, 'weight')) / count($shipments),
                'carriers_used' => array_unique(array_column($shipments, 'carrier_name')),
                'total_spent' => array_sum(array_column($shipments, 'total_amount'))
            ]
        ];
        
        return $comparison;
    }
    
    /**
     * Get shipment analytics dashboard data
     */
    public function getAnalyticsDashboard($customer_id) {
        return [
            'overview' => $this->getCustomerStatistics($customer_id, 'year'),
            'trends' => $this->getShipmentTrends($customer_id, 12),
            'performance' => $this->getDeliveryPerformance($customer_id),
            'recent_shipments' => $this->getCustomerHistory($customer_id, ['limit' => 5]),
            'cost_breakdown' => $this->getCostBreakdown($customer_id)
        ];
    }
    
    /**
     * Get cost breakdown by category
     */
    private function getCostBreakdown($customer_id) {
        $query = "SELECT 
            carrier_name,
            COUNT(*) as shipment_count,
            SUM(total_amount) as total_spent,
            AVG(total_amount) as avg_cost
        FROM shipments
        WHERE customer_id = ?
        AND booking_date >= DATE_SUB(NOW(), INTERVAL 1 YEAR)
        AND carrier_name IS NOT NULL
        GROUP BY carrier_name";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $customer_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $breakdown = [];
        while ($row = $result->fetch_assoc()) {
            $breakdown[] = $row;
        }
        
        $stmt->close();
        return $breakdown;
    }
}

/**
 * Quick track shipment
 */
function quickTrack($conn, $tracking_number) {
    $stmt = $conn->prepare("SELECT * FROM shipments WHERE consignment_number = ?");
    $stmt->bind_param("s", $tracking_number);
    $stmt->execute();
    $shipment = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if (!$shipment) {
        return ['success' => false, 'message' => 'Shipment not found'];
    }
    
    $history_system = new CourierHistorySystem($conn);
    $tracking = $history_system->getTrackingHistory($shipment['shipment_id']);
    
    return [
        'success' => true,
        'shipment' => $shipment,
        'tracking' => $tracking
    ];
}
?>