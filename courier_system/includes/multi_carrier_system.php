<?php
/**
 * Multi-Carrier Integration System
 * Supports: TCS, Leopards, M&P, BlueEx, DHL, FedEx, UPS, Aramex
 * Features: Rate comparison, tracking, booking, international shipping
 */

class MultiCarrierSystem {
    private $conn;
    private $carriers = [];
    
    public function __construct($connection) {
        $this->conn = $connection;
        $this->initializeCarriers();
    }
    
    /**
     * Initialize all supported carriers
     */
    private function initializeCarriers() {
        $this->carriers = [
            // Domestic Pakistan Carriers
            'tcs' => [
                'name' => 'TCS (Tranzum Courier Services)',
                'code' => 'TCS',
                'type' => 'domestic',
                'logo' => 'tcs_logo.png',
                'api_endpoint' => 'https://api.tcs.com.pk/v1',
                'tracking_url' => 'https://www.tcsexpress.com/track',
                'countries' => ['PK'],
                'services' => [
                    'overnight' => ['name' => 'TCS Overnight', 'code' => 'TOV'],
                    'sameday' => ['name' => 'TCS Same Day', 'code' => 'TSD'],
                    'standard' => ['name' => 'TCS Standard', 'code' => 'TST'],
                ],
                'max_weight' => 50, // kg
                'features' => ['cod', 'insurance', 'tracking', 'pickup']
            ],
            'leopards' => [
                'name' => 'Leopards Courier',
                'code' => 'LCS',
                'type' => 'domestic',
                'logo' => 'leopards_logo.png',
                'api_endpoint' => 'https://api.leopardscourier.com/v1',
                'tracking_url' => 'https://www.leopardscourier.com/track',
                'countries' => ['PK'],
                'services' => [
                    'overnight' => ['name' => 'Leopards Overnight', 'code' => 'LOV'],
                    'standard' => ['name' => 'Leopards Standard', 'code' => 'LST'],
                    'economy' => ['name' => 'Leopards Economy', 'code' => 'LEC'],
                ],
                'max_weight' => 50,
                'features' => ['cod', 'insurance', 'tracking', 'pickup']
            ],
            'mnp' => [
                'name' => 'M&P Express',
                'code' => 'MNP',
                'type' => 'domestic',
                'logo' => 'mnp_logo.png',
                'api_endpoint' => 'https://api.mnpcourier.com/v1',
                'tracking_url' => 'https://www.mnpcourier.com/track',
                'countries' => ['PK'],
                'services' => [
                    'overnight' => ['name' => 'M&P Overnight', 'code' => 'MOV'],
                    'standard' => ['name' => 'M&P Standard', 'code' => 'MST'],
                ],
                'max_weight' => 40,
                'features' => ['cod', 'insurance', 'tracking', 'pickup']
            ],
            'blueex' => [
                'name' => 'BlueEx',
                'code' => 'BLX',
                'type' => 'domestic',
                'logo' => 'blueex_logo.png',
                'api_endpoint' => 'https://api.blue-ex.com/v1',
                'tracking_url' => 'https://www.blue-ex.com/track',
                'countries' => ['PK'],
                'services' => [
                    'overnight' => ['name' => 'BlueEx Overnight', 'code' => 'BOV'],
                    'standard' => ['name' => 'BlueEx Standard', 'code' => 'BST'],
                ],
                'max_weight' => 45,
                'features' => ['cod', 'tracking', 'pickup']
            ],
            // International Carriers
            'dhl' => [
                'name' => 'DHL Express',
                'code' => 'DHL',
                'type' => 'international',
                'logo' => 'dhl_logo.png',
                'api_endpoint' => 'https://api.dhl.com/v3',
                'tracking_url' => 'https://www.dhl.com/track',
                'countries' => ['WORLDWIDE'],
                'services' => [
                    'express' => ['name' => 'DHL Express Worldwide', 'code' => 'DHE'],
                    'economy' => ['name' => 'DHL Economy Select', 'code' => 'DHC'],
                ],
                'max_weight' => 70,
                'features' => ['insurance', 'tracking', 'customs', 'pickup']
            ],
            'fedex' => [
                'name' => 'FedEx',
                'code' => 'FDX',
                'type' => 'international',
                'logo' => 'fedex_logo.png',
                'api_endpoint' => 'https://api.fedex.com/v1',
                'tracking_url' => 'https://www.fedex.com/track',
                'countries' => ['WORLDWIDE'],
                'services' => [
                    'priority' => ['name' => 'FedEx International Priority', 'code' => 'FIP'],
                    'economy' => ['name' => 'FedEx International Economy', 'code' => 'FIE'],
                ],
                'max_weight' => 68,
                'features' => ['insurance', 'tracking', 'customs', 'pickup']
            ],
            'ups' => [
                'name' => 'UPS',
                'code' => 'UPS',
                'type' => 'international',
                'logo' => 'ups_logo.png',
                'api_endpoint' => 'https://api.ups.com/v1',
                'tracking_url' => 'https://www.ups.com/track',
                'countries' => ['WORLDWIDE'],
                'services' => [
                    'express' => ['name' => 'UPS Worldwide Express', 'code' => 'UWE'],
                    'saver' => ['name' => 'UPS Worldwide Saver', 'code' => 'UWS'],
                ],
                'max_weight' => 70,
                'features' => ['insurance', 'tracking', 'customs', 'pickup']
            ],
            'aramex' => [
                'name' => 'Aramex',
                'code' => 'ARX',
                'type' => 'international',
                'logo' => 'aramex_logo.png',
                'api_endpoint' => 'https://api.aramex.com/v1',
                'tracking_url' => 'https://www.aramex.com/track',
                'countries' => ['MIDDLE_EAST', 'ASIA', 'EUROPE'],
                'services' => [
                    'express' => ['name' => 'Aramex Express', 'code' => 'AEX'],
                    'standard' => ['name' => 'Aramex Standard', 'code' => 'AST'],
                ],
                'max_weight' => 60,
                'features' => ['insurance', 'tracking', 'customs', 'cod']
            ],
        ];
    }
    
    /**
     * Get all available carriers
     */
    public function getCarriers($type = 'all') {
        if ($type === 'all') {
            return $this->carriers;
        }
        
        return array_filter($this->carriers, function($carrier) use ($type) {
            return $carrier['type'] === $type;
        });
    }
    
    /**
     * Calculate shipping rates from all carriers
     */
    public function compareRates($shipment_data) {
        $rates = [];
        
        foreach ($this->carriers as $carrier_code => $carrier) {
            // Check if carrier services this route
            if (!$this->carrierServicesRoute($carrier, $shipment_data)) {
                continue;
            }
            
            foreach ($carrier['services'] as $service_code => $service) {
                $rate = $this->calculateRate(
                    $carrier_code,
                    $service_code,
                    $shipment_data
                );
                
                if ($rate) {
                    $rates[] = [
                        'carrier_code' => $carrier_code,
                        'carrier_name' => $carrier['name'],
                        'service_code' => $service_code,
                        'service_name' => $service['name'],
                        'rate' => $rate['amount'],
                        'currency' => $rate['currency'],
                        'delivery_time' => $rate['delivery_time'],
                        'features' => $carrier['features']
                    ];
                }
            }
        }
        
        // Sort by rate (cheapest first)
        usort($rates, function($a, $b) {
            return $a['rate'] <=> $b['rate'];
        });
        
        return $rates;
    }
    
    /**
     * Check if carrier services this route
     */
    private function carrierServicesRoute($carrier, $shipment_data) {
        $is_international = $shipment_data['sender_country'] !== $shipment_data['receiver_country'];
        
        if ($is_international && $carrier['type'] === 'domestic') {
            return false;
        }
        
        if (!$is_international && $carrier['type'] === 'international') {
            // International carriers can handle domestic in some cases
            if (!in_array($shipment_data['sender_country'], $carrier['countries']) && 
                $carrier['countries'][0] !== 'WORLDWIDE') {
                return false;
            }
        }
        
        // Check weight limits
        if ($shipment_data['weight'] > $carrier['max_weight']) {
            return false;
        }
        
        return true;
    }
    
    /**
     * Calculate shipping rate for specific carrier
     */
    private function calculateRate($carrier_code, $service_code, $shipment_data) {
        $carrier = $this->carriers[$carrier_code];
        $is_international = $shipment_data['sender_country'] !== $shipment_data['receiver_country'];
        
        // Base rate calculation
        $weight = $shipment_data['weight'];
        $distance = $this->calculateDistance(
            $shipment_data['sender_city'],
            $shipment_data['receiver_city']
        );
        
        // Rate matrix (simplified - in production, use carrier APIs)
        $base_rates = [
            'tcs' => ['overnight' => 250, 'sameday' => 400, 'standard' => 180],
            'leopards' => ['overnight' => 230, 'standard' => 170, 'economy' => 150],
            'mnp' => ['overnight' => 240, 'standard' => 175],
            'blueex' => ['overnight' => 235, 'standard' => 165],
            'dhl' => ['express' => 5000, 'economy' => 3500],
            'fedex' => ['priority' => 4800, 'economy' => 3300],
            'ups' => ['express' => 4900, 'saver' => 3400],
            'aramex' => ['express' => 4200, 'standard' => 2800],
        ];
        
        $base_rate = $base_rates[$carrier_code][$service_code] ?? 200;
        
        // Weight multiplier
        $weight_charge = $weight * ($is_international ? 150 : 15);
        
        // Distance multiplier (for domestic)
        $distance_charge = $is_international ? 0 : ($distance * 0.5);
        
        // Service multiplier
        $service_multiplier = $this->getServiceMultiplier($service_code);
        
        // Calculate total
        $total = ($base_rate + $weight_charge + $distance_charge) * $service_multiplier;
        
        // Add insurance if valuable
        if (isset($shipment_data['declared_value']) && $shipment_data['declared_value'] > 10000) {
            $total += $shipment_data['declared_value'] * 0.02; // 2% insurance
        }
        
        // Delivery time estimation
        $delivery_time = $this->estimateDeliveryTime($carrier_code, $service_code, $is_international);
        
        return [
            'amount' => round($total, 2),
            'currency' => $is_international ? 'USD' : 'PKR',
            'delivery_time' => $delivery_time
        ];
    }
    
    /**
     * Get service speed multiplier
     */
    private function getServiceMultiplier($service_code) {
        $multipliers = [
            'sameday' => 2.0,
            'overnight' => 1.5,
            'express' => 1.8,
            'priority' => 1.7,
            'standard' => 1.0,
            'economy' => 0.85,
            'saver' => 0.9
        ];
        
        return $multipliers[$service_code] ?? 1.0;
    }
    
    /**
     * Estimate delivery time
     */
    private function estimateDeliveryTime($carrier_code, $service_code, $is_international) {
        if ($is_international) {
            $times = [
                'express' => '2-3 business days',
                'priority' => '3-4 business days',
                'economy' => '5-7 business days',
                'standard' => '7-10 business days',
                'saver' => '4-6 business days'
            ];
        } else {
            $times = [
                'sameday' => 'Same day',
                'overnight' => 'Next day',
                'express' => '1-2 days',
                'standard' => '2-3 days',
                'economy' => '3-5 days'
            ];
        }
        
        return $times[$service_code] ?? '3-5 business days';
    }
    
    /**
     * Calculate distance between cities (simplified)
     */
    private function calculateDistance($city1, $city2) {
        // In production, use actual geocoding API
        $distances = [
            'karachi-lahore' => 1200,
            'karachi-islamabad' => 1400,
            'lahore-islamabad' => 380,
            'karachi-peshawar' => 1600,
            'lahore-peshawar' => 450,
        ];
        
        $key = strtolower($city1 . '-' . $city2);
        $reverse_key = strtolower($city2 . '-' . $city1);
        
        return $distances[$key] ?? $distances[$reverse_key] ?? 500;
    }
    
    /**
     * Book shipment with selected carrier
     */
    public function bookShipment($shipment_id, $carrier_code, $service_code) {
        $carrier = $this->carriers[$carrier_code];
        
        // Get shipment details
        $stmt = $this->conn->prepare("SELECT * FROM shipments WHERE shipment_id = ?");
        $stmt->bind_param("i", $shipment_id);
        $stmt->execute();
        $shipment = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        // In production, call actual carrier API
        $booking_response = $this->callCarrierAPI($carrier, $shipment, $service_code);
        
        if ($booking_response['success']) {
            // Update shipment with carrier details
            $stmt = $this->conn->prepare("UPDATE shipments SET 
                carrier_code = ?,
                carrier_name = ?,
                carrier_service = ?,
                carrier_tracking_number = ?,
                carrier_label_url = ?
                WHERE shipment_id = ?");
            
            $stmt->bind_param("sssssi",
                $carrier_code,
                $carrier['name'],
                $service_code,
                $booking_response['tracking_number'],
                $booking_response['label_url'],
                $shipment_id
            );
            
            $stmt->execute();
            $stmt->close();
            
            // Log carrier booking
            $this->logCarrierBooking($shipment_id, $carrier_code, $booking_response);
            
            return [
                'success' => true,
                'tracking_number' => $booking_response['tracking_number'],
                'label_url' => $booking_response['label_url']
            ];
        }
        
        return ['success' => false, 'message' => $booking_response['error']];
    }
    
    /**
     * Simulate carrier API call (replace with real API integration)
     */
    private function callCarrierAPI($carrier, $shipment, $service_code) {
        // This is a simulation - in production, call actual carrier API
        $tracking_number = $this->generateTrackingNumber($carrier['code']);
        
        return [
            'success' => true,
            'tracking_number' => $tracking_number,
            'label_url' => 'labels/' . $tracking_number . '.pdf',
            'estimated_delivery' => date('Y-m-d', strtotime('+3 days'))
        ];
    }
    
    /**
     * Generate tracking number
     */
    private function generateTrackingNumber($carrier_code) {
        return $carrier_code . date('Ymd') . sprintf('%06d', rand(1, 999999));
    }
    
    /**
     * Track shipment across all carriers
     */
    public function trackShipment($tracking_number) {
        // Determine carrier from tracking number format
        $carrier_code = substr($tracking_number, 0, 3);
        
        if (!isset($this->carriers[$carrier_code])) {
            return ['success' => false, 'message' => 'Invalid tracking number'];
        }
        
        $carrier = $this->carriers[$carrier_code];
        
        // In production, call carrier tracking API
        $tracking_data = $this->getTrackingFromCarrier($carrier, $tracking_number);
        
        return $tracking_data;
    }
    
    /**
     * Get tracking information from carrier
     */
    private function getTrackingFromCarrier($carrier, $tracking_number) {
        // Simulation - replace with real API call
        return [
            'success' => true,
            'tracking_number' => $tracking_number,
            'carrier' => $carrier['name'],
            'status' => 'In Transit',
            'current_location' => 'Lahore Distribution Center',
            'estimated_delivery' => date('Y-m-d', strtotime('+2 days')),
            'history' => [
                ['date' => date('Y-m-d H:i', strtotime('-2 days')), 'location' => 'Karachi', 'status' => 'Picked up'],
                ['date' => date('Y-m-d H:i', strtotime('-1 day')), 'location' => 'Karachi Hub', 'status' => 'In transit'],
                ['date' => date('Y-m-d H:i'), 'location' => 'Lahore Hub', 'status' => 'Arrived at destination city'],
            ]
        ];
    }
    
    /**
     * Log carrier booking for audit
     */
    private function logCarrierBooking($shipment_id, $carrier_code, $response) {
        $stmt = $this->conn->prepare("INSERT INTO carrier_bookings 
            (shipment_id, carrier_code, tracking_number, booking_response, created_at) 
            VALUES (?, ?, ?, ?, NOW())");
        
        $response_json = json_encode($response);
        $stmt->bind_param("isss", $shipment_id, $carrier_code, 
            $response['tracking_number'], $response_json);
        $stmt->execute();
        $stmt->close();
    }
}

/**
 * Get carrier statistics
 */
function getCarrierStatistics($conn) {
    $query = "SELECT 
        carrier_code,
        carrier_name,
        COUNT(*) as total_shipments,
        COUNT(CASE WHEN current_status = 'Delivered' THEN 1 END) as delivered,
        AVG(TIMESTAMPDIFF(HOUR, booking_date, actual_delivery_date)) as avg_delivery_hours,
        SUM(total_amount) as total_revenue
    FROM shipments
    WHERE carrier_code IS NOT NULL
    AND booking_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    GROUP BY carrier_code, carrier_name
    ORDER BY total_shipments DESC";
    
    $result = $conn->query($query);
    $stats = [];
    
    while ($row = $result->fetch_assoc()) {
        $row['success_rate'] = $row['total_shipments'] > 0 
            ? round(($row['delivered'] / $row['total_shipments']) * 100, 2) 
            : 0;
        $stats[] = $row;
    }
    
    return $stats;
}

/**
 * Get best carrier for route
 */
function getBestCarrierForRoute($conn, $sender_city, $receiver_city, $weight) {
    $multi_carrier = new MultiCarrierSystem($conn);
    
    $shipment_data = [
        'sender_city' => $sender_city,
        'receiver_city' => $receiver_city,
        'sender_country' => 'PK',
        'receiver_country' => 'PK',
        'weight' => $weight,
        'declared_value' => 5000
    ];
    
    $rates = $multi_carrier->compareRates($shipment_data);
    
    return $rates[0] ?? null; // Return cheapest option
}
?>