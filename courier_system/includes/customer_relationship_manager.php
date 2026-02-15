<?php
/**
 * Enhanced Customer Relationship Management System
 * Features: Customer profiling, interaction tracking, loyalty management, communication history
 */

class CustomerRelationshipManager {
    private $conn;
    
    public function __construct($connection) {
        $this->conn = $connection;
    }
    
    /**
     * Get comprehensive customer profile
     * @param int $customer_id
     * @return array Customer profile data
     */
    public function getCustomerProfile($customer_id) {
        $profile = [];
        
        // Basic customer info
        $stmt = $this->conn->prepare("SELECT 
            c.*,
            COUNT(DISTINCT s.shipment_id) as total_shipments,
            COUNT(DISTINCT CASE WHEN s.current_status = 'Delivered' THEN s.shipment_id END) as delivered_shipments,
            SUM(s.total_amount) as lifetime_value,
            MAX(s.booking_date) as last_order_date,
            MIN(s.booking_date) as first_order_date,
            AVG(s.total_amount) as avg_order_value
        FROM customers c
        LEFT JOIN shipments s ON c.customer_id = s.customer_id
        WHERE c.customer_id = ?
        GROUP BY c.customer_id");
        
        $stmt->bind_param("i", $customer_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $profile['basic'] = $result->fetch_assoc();
        $stmt->close();
        
        // Customer segment
        $profile['segment'] = $this->determineCustomerSegment($profile['basic']);
        
        // Shipping preferences
        $profile['preferences'] = $this->getShippingPreferences($customer_id);
        
        // Recent activity
        $profile['recent_activity'] = $this->getRecentActivity($customer_id, 10);
        
        // Communication history
        $profile['communications'] = $this->getCommunicationHistory($customer_id, 5);
        
        // Customer satisfaction score
        $profile['satisfaction'] = $this->calculateSatisfactionScore($customer_id);
        
        return $profile;
    }
    
    /**
     * Determine customer segment based on behavior
     */
    private function determineCustomerSegment($customer_data) {
        $lifetime_value = $customer_data['lifetime_value'] ?? 0;
        $total_shipments = $customer_data['total_shipments'] ?? 0;
        
        // Calculate days since last order
        $last_order = $customer_data['last_order_date'];
        $days_since_last = $last_order ? 
            (strtotime('now') - strtotime($last_order)) / (60 * 60 * 24) : 999;
        
        // Segmentation logic
        if ($lifetime_value >= 50000 && $total_shipments >= 20) {
            return [
                'segment' => 'VIP',
                'tier' => 'Platinum',
                'description' => 'High-value frequent customer',
                'benefits' => ['Priority support', 'Discount rates', 'Free insurance'],
                'color' => 'badge-dark'
            ];
        } elseif ($lifetime_value >= 25000 && $total_shipments >= 10) {
            return [
                'segment' => 'Premium',
                'tier' => 'Gold',
                'description' => 'Regular high-value customer',
                'benefits' => ['Priority processing', 'Loyalty points', 'Express options'],
                'color' => 'badge-warning'
            ];
        } elseif ($total_shipments >= 5) {
            return [
                'segment' => 'Regular',
                'tier' => 'Silver',
                'description' => 'Repeat customer',
                'benefits' => ['Standard processing', 'Email support'],
                'color' => 'badge-info'
            ];
        } elseif ($days_since_last > 90 && $total_shipments > 0) {
            return [
                'segment' => 'At Risk',
                'tier' => 'Inactive',
                'description' => 'Needs re-engagement',
                'benefits' => ['Win-back offers', 'Special promotions'],
                'color' => 'badge-danger'
            ];
        } else {
            return [
                'segment' => 'New',
                'tier' => 'Bronze',
                'description' => 'New customer',
                'benefits' => ['Welcome offer', 'Onboarding support'],
                'color' => 'badge-secondary'
            ];
        }
    }
    
    /**
     * Analyze shipping preferences
     */
    private function getShippingPreferences($customer_id) {
        $query = "SELECT 
            sender_city,
            COUNT(*) as frequency,
            receiver_city,
            courier_type_id,
            AVG(total_amount) as avg_amount
        FROM shipments
        WHERE customer_id = ?
        GROUP BY sender_city, receiver_city, courier_type_id
        ORDER BY frequency DESC
        LIMIT 5";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $customer_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $preferences = [
            'common_routes' => [],
            'preferred_courier_type' => null,
            'avg_shipment_value' => 0
        ];
        
        while ($row = $result->fetch_assoc()) {
            $preferences['common_routes'][] = [
                'from' => $row['sender_city'],
                'to' => $row['receiver_city'],
                'frequency' => $row['frequency']
            ];
        }
        
        $stmt->close();
        
        // Get most used courier type
        $stmt = $this->conn->prepare("SELECT 
            ct.type_name, 
            COUNT(*) as usage_count
        FROM shipments s
        JOIN courier_types ct ON s.courier_type_id = ct.type_id
        WHERE s.customer_id = ?
        GROUP BY s.courier_type_id
        ORDER BY usage_count DESC
        LIMIT 1");
        
        $stmt->bind_param("i", $customer_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $preferences['preferred_courier_type'] = $row['type_name'];
        }
        $stmt->close();
        
        return $preferences;
    }
    
    /**
     * Get recent customer activity
     */
    private function getRecentActivity($customer_id, $limit = 10) {
        $query = "SELECT 
            'shipment' as activity_type,
            s.consignment_number as reference,
            s.current_status as status,
            s.booking_date as activity_date,
            CONCAT(s.sender_city, ' → ', s.receiver_city) as description
        FROM shipments s
        WHERE s.customer_id = ?
        
        UNION ALL
        
        SELECT 
            'login' as activity_type,
            NULL as reference,
            'Success' as status,
            al.created_at as activity_date,
            al.description
        FROM activity_log al
        WHERE al.user_type = 'Customer' 
        AND al.user_id = ?
        
        ORDER BY activity_date DESC
        LIMIT ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("iii", $customer_id, $customer_id, $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $activities = [];
        while ($row = $result->fetch_assoc()) {
            $activities[] = $row;
        }
        
        $stmt->close();
        return $activities;
    }
    
    /**
     * Get communication history
     */
    private function getCommunicationHistory($customer_id, $limit = 5) {
        // Get SMS history
        $query = "SELECT 
            sl.sms_type,
            sl.phone_number,
            sl.message,
            sl.status,
            sl.sent_at,
            s.consignment_number
        FROM sms_log sl
        LEFT JOIN shipments s ON sl.shipment_id = s.shipment_id
        WHERE s.customer_id = ?
        ORDER BY sl.sent_at DESC
        LIMIT ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("ii", $customer_id, $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $communications = [];
        while ($row = $result->fetch_assoc()) {
            $communications[] = $row;
        }
        
        $stmt->close();
        return $communications;
    }
    
    /**
     * Calculate customer satisfaction score
     */
    private function calculateSatisfactionScore($customer_id) {
        $metrics = [
            'on_time_delivery' => 0,
            'delivery_success' => 0,
            'response_time' => 0,
            'overall_score' => 0
        ];
        
        // On-time delivery rate
        $stmt = $this->conn->prepare("SELECT 
            COUNT(*) as total_delivered,
            COUNT(CASE 
                WHEN actual_delivery_date <= expected_delivery_date 
                THEN 1 
            END) as on_time_delivered
        FROM shipments
        WHERE customer_id = ? 
        AND current_status = 'Delivered'");
        
        $stmt->bind_param("i", $customer_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $delivery_data = $result->fetch_assoc();
        $stmt->close();
        
        if ($delivery_data['total_delivered'] > 0) {
            $metrics['on_time_delivery'] = round(
                ($delivery_data['on_time_delivered'] / $delivery_data['total_delivered']) * 100, 
                2
            );
        }
        
        // Delivery success rate
        $stmt = $this->conn->prepare("SELECT 
            COUNT(*) as total_shipments,
            COUNT(CASE WHEN current_status = 'Delivered' THEN 1 END) as successful
        FROM shipments
        WHERE customer_id = ?");
        
        $stmt->bind_param("i", $customer_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $success_data = $result->fetch_assoc();
        $stmt->close();
        
        if ($success_data['total_shipments'] > 0) {
            $metrics['delivery_success'] = round(
                ($success_data['successful'] / $success_data['total_shipments']) * 100, 
                2
            );
        }
        
        // Overall satisfaction score (weighted average)
        $metrics['overall_score'] = round(
            ($metrics['on_time_delivery'] * 0.6) + 
            ($metrics['delivery_success'] * 0.4),
            2
        );
        
        // Determine satisfaction level
        if ($metrics['overall_score'] >= 90) {
            $metrics['level'] = 'Excellent';
            $metrics['color'] = 'success';
        } elseif ($metrics['overall_score'] >= 75) {
            $metrics['level'] = 'Good';
            $metrics['color'] = 'primary';
        } elseif ($metrics['overall_score'] >= 60) {
            $metrics['level'] = 'Average';
            $metrics['color'] = 'warning';
        } else {
            $metrics['level'] = 'Needs Improvement';
            $metrics['color'] = 'danger';
        }
        
        return $metrics;
    }
    
    /**
     * Record customer interaction
     */
    public function recordInteraction($customer_id, $interaction_type, $details, $agent_id = null) {
        $stmt = $this->conn->prepare("INSERT INTO customer_interactions 
            (customer_id, interaction_type, details, agent_id, interaction_date) 
            VALUES (?, ?, ?, ?, NOW())");
        $stmt->bind_param("issi", $customer_id, $interaction_type, $details, $agent_id);
        $success = $stmt->execute();
        $stmt->close();
        
        return $success;
    }
    
    /**
     * Get customer insights for marketing
     */
    public function getCustomerInsights($customer_id) {
        $insights = [
            'predicted_next_order' => null,
            'upsell_opportunities' => [],
            'retention_risk' => 'Low',
            'recommended_offers' => []
        ];
        
        // Predict next order date based on order frequency
        $stmt = $this->conn->prepare("SELECT 
            AVG(DATEDIFF(s2.booking_date, s1.booking_date)) as avg_days_between_orders,
            MAX(s1.booking_date) as last_order_date
        FROM shipments s1
        JOIN shipments s2 ON s1.customer_id = s2.customer_id 
            AND s2.booking_date > s1.booking_date
        WHERE s1.customer_id = ?");
        
        $stmt->bind_param("i", $customer_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $order_pattern = $result->fetch_assoc();
        $stmt->close();
        
        if ($order_pattern['avg_days_between_orders']) {
            $next_order_timestamp = strtotime($order_pattern['last_order_date']) + 
                ($order_pattern['avg_days_between_orders'] * 24 * 60 * 60);
            $insights['predicted_next_order'] = date('Y-m-d', $next_order_timestamp);
            
            // Calculate retention risk
            $days_since_last = (strtotime('now') - strtotime($order_pattern['last_order_date'])) / (60 * 60 * 24);
            $expected_days = $order_pattern['avg_days_between_orders'] * 1.5; // 50% buffer
            
            if ($days_since_last > $expected_days) {
                $insights['retention_risk'] = 'High';
                $insights['recommended_offers'][] = 'Re-engagement discount';
            } elseif ($days_since_last > $order_pattern['avg_days_between_orders']) {
                $insights['retention_risk'] = 'Medium';
                $insights['recommended_offers'][] = 'Reminder email';
            }
        }
        
        // Identify upsell opportunities
        $profile = $this->getCustomerProfile($customer_id);
        $avg_value = $profile['basic']['avg_order_value'] ?? 0;
        
        if ($avg_value > 0 && $avg_value < 5000) {
            $insights['upsell_opportunities'][] = 'Premium courier services';
        }
        
        if ($profile['basic']['total_shipments'] >= 5) {
            $insights['upsell_opportunities'][] = 'Bulk shipping discount';
            $insights['recommended_offers'][] = 'Loyalty program enrollment';
        }
        
        return $insights;
    }
    
    /**
     * Search customers with advanced filters
     */
    public function searchCustomers($filters = []) {
        $query = "SELECT 
            c.customer_id,
            c.username,
            c.full_name,
            c.email,
            c.phone,
            c.city,
            c.created_at,
            COUNT(DISTINCT s.shipment_id) as total_orders,
            SUM(s.total_amount) as lifetime_value,
            MAX(s.booking_date) as last_order_date
        FROM customers c
        LEFT JOIN shipments s ON c.customer_id = s.customer_id
        WHERE c.is_active = 1";
        
        $params = [];
        $types = "";
        
        if (!empty($filters['search'])) {
            $query .= " AND (c.full_name LIKE ? OR c.email LIKE ? OR c.phone LIKE ?)";
            $search_term = "%" . $filters['search'] . "%";
            $params[] = $search_term;
            $params[] = $search_term;
            $params[] = $search_term;
            $types .= "sss";
        }
        
        if (!empty($filters['city'])) {
            $query .= " AND c.city = ?";
            $params[] = $filters['city'];
            $types .= "s";
        }
        
        $query .= " GROUP BY c.customer_id";
        
        // Apply segment filters
        if (!empty($filters['segment'])) {
            // This would require custom logic based on segment criteria
        }
        
        $query .= " ORDER BY last_order_date DESC, lifetime_value DESC";
        
        if (!empty($filters['limit'])) {
            $query .= " LIMIT ?";
            $params[] = $filters['limit'];
            $types .= "i";
        }
        
        $stmt = $this->conn->prepare($query);
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        $customers = [];
        while ($row = $result->fetch_assoc()) {
            $customers[] = $row;
        }
        
        $stmt->close();
        return $customers;
    }
}

/**
 * Get customer lifetime value ranking
 */
function getCustomerLTVRanking($conn, $limit = 10) {
    $query = "SELECT 
        c.customer_id,
        c.full_name,
        c.email,
        c.city,
        COUNT(s.shipment_id) as total_orders,
        SUM(s.total_amount) as lifetime_value,
        AVG(s.total_amount) as avg_order_value
    FROM customers c
    JOIN shipments s ON c.customer_id = s.customer_id
    WHERE c.is_active = 1
    GROUP BY c.customer_id
    ORDER BY lifetime_value DESC
    LIMIT ?";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $ranking = [];
    $rank = 1;
    while ($row = $result->fetch_assoc()) {
        $row['rank'] = $rank++;
        $ranking[] = $row;
    }
    
    $stmt->close();
    return $ranking;
}

/**
 * Generate customer retention report
 */
function generateRetentionReport($conn) {
    $report = [];
    
    // Active customers (ordered in last 90 days)
    $stmt = $conn->prepare("SELECT COUNT(DISTINCT customer_id) as active_count
        FROM shipments
        WHERE booking_date >= DATE_SUB(NOW(), INTERVAL 90 DAY)");
    $stmt->execute();
    $result = $stmt->get_result();
    $report['active_customers'] = $result->fetch_assoc()['active_count'];
    $stmt->close();
    
    // At-risk customers (last order 90-180 days ago)
    $stmt = $conn->prepare("SELECT COUNT(DISTINCT s1.customer_id) as at_risk_count
        FROM shipments s1
        WHERE s1.booking_date BETWEEN DATE_SUB(NOW(), INTERVAL 180 DAY) 
            AND DATE_SUB(NOW(), INTERVAL 90 DAY)
        AND NOT EXISTS (
            SELECT 1 FROM shipments s2 
            WHERE s2.customer_id = s1.customer_id 
            AND s2.booking_date > DATE_SUB(NOW(), INTERVAL 90 DAY)
        )");
    $stmt->execute();
    $result = $stmt->get_result();
    $report['at_risk_customers'] = $result->fetch_assoc()['at_risk_count'];
    $stmt->close();
    
    // Churned customers (no orders in 180+ days)
    $stmt = $conn->prepare("SELECT COUNT(DISTINCT c.customer_id) as churned_count
        FROM customers c
        LEFT JOIN shipments s ON c.customer_id = s.customer_id 
            AND s.booking_date >= DATE_SUB(NOW(), INTERVAL 180 DAY)
        WHERE s.shipment_id IS NULL
        AND c.created_at < DATE_SUB(NOW(), INTERVAL 180 DAY)");
    $stmt->execute();
    $result = $stmt->get_result();
    $report['churned_customers'] = $result->fetch_assoc()['churned_count'];
    $stmt->close();
    
    // Calculate retention rate
    $total_eligible = $report['active_customers'] + $report['at_risk_customers'] + $report['churned_customers'];
    $report['retention_rate'] = $total_eligible > 0 
        ? round(($report['active_customers'] / $total_eligible) * 100, 2) 
        : 0;
    
    return $report;
}
?>
