<?php
/**
 * Shopping Cart System for Courier Management
 * Allows customers to add multiple shipments to cart and checkout together
 */

class CourierShoppingCart {
    private $conn;
    
    public function __construct($connection) {
        $this->conn = $connection;
    }
    
    /**
     * Add shipment to cart
     */
    public function addToCart($customer_id, $shipment_data) {
        // Validate shipment data
        if (!$this->validateShipmentData($shipment_data)) {
            return ['success' => false, 'message' => 'Invalid shipment data'];
        }
        
        // Calculate rates from all carriers
        $multi_carrier = new MultiCarrierSystem($this->conn);
        $rates = $multi_carrier->compareRates($shipment_data);
        
        if (empty($rates)) {
            return ['success' => false, 'message' => 'No carriers available for this route'];
        }
        
        // Insert into cart
        $stmt = $this->conn->prepare("INSERT INTO courier_cart 
            (customer_id, sender_name, sender_phone, sender_address, sender_city, 
             sender_country, receiver_name, receiver_phone, receiver_address, 
             receiver_city, receiver_country, weight, length, width, height, 
             declared_value, shipment_type, special_instructions, 
             available_rates, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        
        $rates_json = json_encode($rates);
        
        $stmt->bind_param("issssssssssddddiss",
            $customer_id,
            $shipment_data['sender_name'],
            $shipment_data['sender_phone'],
            $shipment_data['sender_address'],
            $shipment_data['sender_city'],
            $shipment_data['sender_country'],
            $shipment_data['receiver_name'],
            $shipment_data['receiver_phone'],
            $shipment_data['receiver_address'],
            $shipment_data['receiver_city'],
            $shipment_data['receiver_country'],
            $shipment_data['weight'],
            $shipment_data['length'],
            $shipment_data['width'],
            $shipment_data['height'],
            $shipment_data['declared_value'],
            $shipment_data['shipment_type'],
            $shipment_data['special_instructions'],
            $rates_json
        );
        
        if ($stmt->execute()) {
            $cart_id = $stmt->insert_id;
            $stmt->close();
            
            return [
                'success' => true,
                'cart_id' => $cart_id,
                'rates' => $rates,
                'message' => 'Added to cart successfully'
            ];
        }
        
        $stmt->close();
        return ['success' => false, 'message' => 'Failed to add to cart'];
    }
    
    /**
     * Get cart items for customer
     */
    public function getCartItems($customer_id) {
        $stmt = $this->conn->prepare("SELECT * FROM courier_cart 
            WHERE customer_id = ? AND status = 'pending' 
            ORDER BY created_at DESC");
        $stmt->bind_param("i", $customer_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $items = [];
        $total_amount = 0;
        
        while ($row = $result->fetch_assoc()) {
            $row['available_rates'] = json_decode($row['available_rates'], true);
            $row['selected_rate'] = $this->getSelectedRate($row['cart_id']);
            
            if ($row['selected_rate']) {
                $total_amount += $row['selected_rate']['rate'];
            }
            
            $items[] = $row;
        }
        
        $stmt->close();
        
        return [
            'items' => $items,
            'total_items' => count($items),
            'total_amount' => $total_amount
        ];
    }
    
    /**
     * Update carrier selection for cart item
     */
    public function selectCarrier($cart_id, $carrier_code, $service_code, $rate) {
        $stmt = $this->conn->prepare("UPDATE courier_cart SET 
            selected_carrier_code = ?,
            selected_service_code = ?,
            selected_rate = ?
            WHERE cart_id = ?");
        
        $stmt->bind_param("ssdi", $carrier_code, $service_code, $rate, $cart_id);
        $success = $stmt->execute();
        $stmt->close();
        
        return $success;
    }
    
    /**
     * Get selected rate for cart item
     */
    private function getSelectedRate($cart_id) {
        $stmt = $this->conn->prepare("SELECT selected_carrier_code, selected_service_code, selected_rate 
            FROM courier_cart WHERE cart_id = ?");
        $stmt->bind_param("i", $cart_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $data = $result->fetch_assoc();
        $stmt->close();
        
        if ($data && $data['selected_carrier_code']) {
            return [
                'carrier_code' => $data['selected_carrier_code'],
                'service_code' => $data['selected_service_code'],
                'rate' => $data['selected_rate']
            ];
        }
        
        return null;
    }
    
    /**
     * Remove item from cart
     */
    public function removeFromCart($cart_id, $customer_id) {
        $stmt = $this->conn->prepare("DELETE FROM courier_cart 
            WHERE cart_id = ? AND customer_id = ?");
        $stmt->bind_param("ii", $cart_id, $customer_id);
        $success = $stmt->execute();
        $stmt->close();
        
        return $success;
    }
    
    /**
     * Clear entire cart
     */
    public function clearCart($customer_id) {
        $stmt = $this->conn->prepare("DELETE FROM courier_cart WHERE customer_id = ?");
        $stmt->bind_param("i", $customer_id);
        $success = $stmt->execute();
        $stmt->close();
        
        return $success;
    }
    
    /**
     * Checkout - Create all shipments
     */
    public function checkout($customer_id, $payment_method = 'cod') {
        // Get cart items
        $cart_data = $this->getCartItems($customer_id);
        
        if (empty($cart_data['items'])) {
            return ['success' => false, 'message' => 'Cart is empty'];
        }
        
        // Validate all items have selected carrier
        foreach ($cart_data['items'] as $item) {
            if (!$item['selected_rate']) {
                return [
                    'success' => false,
                    'message' => 'Please select carrier for all items'
                ];
            }
        }
        
        $created_shipments = [];
        $multi_carrier = new MultiCarrierSystem($this->conn);
        
        // Start transaction
        $this->conn->begin_transaction();
        
        try {
            foreach ($cart_data['items'] as $item) {
                // Create shipment
                $shipment_id = $this->createShipmentFromCart($item, $customer_id, $payment_method);
                
                if (!$shipment_id) {
                    throw new Exception('Failed to create shipment');
                }
                
                // Book with carrier
                $booking = $multi_carrier->bookShipment(
                    $shipment_id,
                    $item['selected_rate']['carrier_code'],
                    $item['selected_rate']['service_code']
                );
                
                if (!$booking['success']) {
                    throw new Exception('Carrier booking failed');
                }
                
                $created_shipments[] = [
                    'shipment_id' => $shipment_id,
                    'tracking_number' => $booking['tracking_number']
                ];
                
                // Mark cart item as processed
                $this->markCartItemProcessed($item['cart_id']);
            }
            
            // Commit transaction
            $this->conn->commit();
            
            // Send confirmation email
            $this->sendCheckoutConfirmation($customer_id, $created_shipments);
            
            return [
                'success' => true,
                'shipments' => $created_shipments,
                'total_amount' => $cart_data['total_amount'],
                'message' => count($created_shipments) . ' shipments created successfully'
            ];
            
        } catch (Exception $e) {
            $this->conn->rollback();
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    /**
     * Create shipment from cart item
     */
    private function createShipmentFromCart($cart_item, $customer_id, $payment_method) {
        // Generate consignment number
        $consignment_number = $this->generateConsignmentNumber();
        
        $stmt = $this->conn->prepare("INSERT INTO shipments 
            (consignment_number, customer_id, sender_name, sender_phone, sender_address, 
             sender_city, sender_country, receiver_name, receiver_phone, receiver_address, 
             receiver_city, receiver_country, weight, length, width, height, 
             declared_value, shipment_type, special_instructions, 
             current_status, payment_method, total_amount, booking_date) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 
                    'Pending', ?, ?, NOW())");
        
        $stmt->bind_param("sissssssssssddddssssd",
            $consignment_number,
            $customer_id,
            $cart_item['sender_name'],
            $cart_item['sender_phone'],
            $cart_item['sender_address'],
            $cart_item['sender_city'],
            $cart_item['sender_country'],
            $cart_item['receiver_name'],
            $cart_item['receiver_phone'],
            $cart_item['receiver_address'],
            $cart_item['receiver_city'],
            $cart_item['receiver_country'],
            $cart_item['weight'],
            $cart_item['length'],
            $cart_item['width'],
            $cart_item['height'],
            $cart_item['declared_value'],
            $cart_item['shipment_type'],
            $cart_item['special_instructions'],
            $payment_method,
            $cart_item['selected_rate']['rate']
        );
        
        if ($stmt->execute()) {
            $shipment_id = $stmt->insert_id;
            $stmt->close();
            return $shipment_id;
        }
        
        $stmt->close();
        return false;
    }
    
    /**
     * Generate consignment number
     */
    private function generateConsignmentNumber() {
        return 'CN' . date('Ymd') . sprintf('%06d', rand(1, 999999));
    }
    
    /**
     * Mark cart item as processed
     */
    private function markCartItemProcessed($cart_id) {
        $stmt = $this->conn->prepare("UPDATE courier_cart SET 
            status = 'processed', processed_at = NOW() 
            WHERE cart_id = ?");
        $stmt->bind_param("i", $cart_id);
        $stmt->execute();
        $stmt->close();
    }
    
    /**
     * Send checkout confirmation
     */
    private function sendCheckoutConfirmation($customer_id, $shipments) {
        // Get customer email
        $stmt = $this->conn->prepare("SELECT email, full_name FROM customers WHERE customer_id = ?");
        $stmt->bind_param("i", $customer_id);
        $stmt->execute();
        $customer = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        // In production, send actual email using PHPMailer
        // For now, log the action
        log_activity('Customer', $customer_id, 'Checkout', 
            count($shipments) . ' shipments created from cart');
    }
    
    /**
     * Validate shipment data
     */
    private function validateShipmentData($data) {
        $required = ['sender_name', 'sender_phone', 'sender_address', 'sender_city',
                    'receiver_name', 'receiver_phone', 'receiver_address', 'receiver_city',
                    'weight'];
        
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return false;
            }
        }
        
        return true;
    }
    
    /**
     * Get cart statistics
     */
    public function getCartStatistics($customer_id) {
        $stmt = $this->conn->prepare("SELECT 
            COUNT(*) as total_items,
            SUM(selected_rate) as total_value,
            COUNT(CASE WHEN selected_carrier_code IS NOT NULL THEN 1 END) as items_with_carrier
            FROM courier_cart 
            WHERE customer_id = ? AND status = 'pending'");
        
        $stmt->bind_param("i", $customer_id);
        $stmt->execute();
        $stats = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        return $stats;
    }
    
    /**
     * Save cart for later (guest checkout)
     */
    public function saveCartToken($customer_id) {
        $token = bin2hex(random_bytes(32));
        
        $stmt = $this->conn->prepare("INSERT INTO cart_tokens 
            (customer_id, token, expires_at) 
            VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 7 DAY))");
        $stmt->bind_param("is", $customer_id, $token);
        $stmt->execute();
        $stmt->close();
        
        return $token;
    }
    
    /**
     * Restore cart from token
     */
    public function restoreCartFromToken($token) {
        $stmt = $this->conn->prepare("SELECT customer_id FROM cart_tokens 
            WHERE token = ? AND expires_at > NOW()");
        $stmt->bind_param("s", $token);
        $stmt->execute();
        $result = $stmt->get_result();
        $data = $result->fetch_assoc();
        $stmt->close();
        
        if ($data) {
            return $this->getCartItems($data['customer_id']);
        }
        
        return null;
    }
}

/**
 * Quick add to cart helper
 */
function quickAddToCart($conn, $customer_id, $from_city, $to_city, $weight, $declared_value = 5000) {
    $cart = new CourierShoppingCart($conn);
    
    $shipment_data = [
        'sender_name' => '',
        'sender_phone' => '',
        'sender_address' => '',
        'sender_city' => $from_city,
        'sender_country' => 'PK',
        'receiver_name' => '',
        'receiver_phone' => '',
        'receiver_address' => '',
        'receiver_city' => $to_city,
        'receiver_country' => 'PK',
        'weight' => $weight,
        'length' => 30,
        'width' => 30,
        'height' => 30,
        'declared_value' => $declared_value,
        'shipment_type' => 'Package',
        'special_instructions' => ''
    ];
    
    return $cart->addToCart($customer_id, $shipment_data);
}

/**
 * Get popular routes
 */
function getPopularRoutes($conn, $limit = 10) {
    $query = "SELECT 
        sender_city,
        receiver_city,
        COUNT(*) as route_count,
        AVG(total_amount) as avg_cost
    FROM shipments
    WHERE booking_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    GROUP BY sender_city, receiver_city
    ORDER BY route_count DESC
    LIMIT ?";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $routes = [];
    while ($row = $result->fetch_assoc()) {
        $routes[] = $row;
    }
    
    $stmt->close();
    return $routes;
}
?>