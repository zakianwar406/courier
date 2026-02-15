<?php
/**
 * International Shipping Module
 * Handles customs, duties, international regulations, and worldwide shipping
 */

class InternationalShipping {
    private $conn;
    private $countries = [];
    
    public function __construct($connection) {
        $this->conn = $connection;
        $this->loadCountriesData();
    }
    
    /**
     * Load countries and shipping data
     */
    private function loadCountriesData() {
        // Major shipping destinations (can be expanded)
        $this->countries = [
            // Asia
            'CN' => ['name' => 'China', 'region' => 'Asia', 'customs_required' => true, 'duty_threshold' => 800],
            'IN' => ['name' => 'India', 'region' => 'Asia', 'customs_required' => true, 'duty_threshold' => 500],
            'JP' => ['name' => 'Japan', 'region' => 'Asia', 'customs_required' => true, 'duty_threshold' => 10000],
            'KR' => ['name' => 'South Korea', 'region' => 'Asia', 'customs_required' => true, 'duty_threshold' => 150],
            'TH' => ['name' => 'Thailand', 'region' => 'Asia', 'customs_required' => true, 'duty_threshold' => 1500],
            'MY' => ['name' => 'Malaysia', 'region' => 'Asia', 'customs_required' => true, 'duty_threshold' => 500],
            'SG' => ['name' => 'Singapore', 'region' => 'Asia', 'customs_required' => true, 'duty_threshold' => 400],
            'ID' => ['name' => 'Indonesia', 'region' => 'Asia', 'customs_required' => true, 'duty_threshold' => 75],
            'BD' => ['name' => 'Bangladesh', 'region' => 'Asia', 'customs_required' => true, 'duty_threshold' => 0],
            'LK' => ['name' => 'Sri Lanka', 'region' => 'Asia', 'customs_required' => true, 'duty_threshold' => 50],
            
            // Middle East
            'AE' => ['name' => 'United Arab Emirates', 'region' => 'Middle East', 'customs_required' => true, 'duty_threshold' => 1000],
            'SA' => ['name' => 'Saudi Arabia', 'region' => 'Middle East', 'customs_required' => true, 'duty_threshold' => 1000],
            'QA' => ['name' => 'Qatar', 'region' => 'Middle East', 'customs_required' => true, 'duty_threshold' => 1000],
            'KW' => ['name' => 'Kuwait', 'region' => 'Middle East', 'customs_required' => true, 'duty_threshold' => 500],
            'OM' => ['name' => 'Oman', 'region' => 'Middle East', 'customs_required' => true, 'duty_threshold' => 500],
            'BH' => ['name' => 'Bahrain', 'region' => 'Middle East', 'customs_required' => true, 'duty_threshold' => 500],
            
            // Europe
            'GB' => ['name' => 'United Kingdom', 'region' => 'Europe', 'customs_required' => true, 'duty_threshold' => 135],
            'DE' => ['name' => 'Germany', 'region' => 'Europe', 'customs_required' => true, 'duty_threshold' => 150],
            'FR' => ['name' => 'France', 'region' => 'Europe', 'customs_required' => true, 'duty_threshold' => 150],
            'IT' => ['name' => 'Italy', 'region' => 'Europe', 'customs_required' => true, 'duty_threshold' => 150],
            'ES' => ['name' => 'Spain', 'region' => 'Europe', 'customs_required' => true, 'duty_threshold' => 150],
            'NL' => ['name' => 'Netherlands', 'region' => 'Europe', 'customs_required' => true, 'duty_threshold' => 150],
            'BE' => ['name' => 'Belgium', 'region' => 'Europe', 'customs_required' => true, 'duty_threshold' => 150],
            
            // North America
            'US' => ['name' => 'United States', 'region' => 'North America', 'customs_required' => true, 'duty_threshold' => 800],
            'CA' => ['name' => 'Canada', 'region' => 'North America', 'customs_required' => true, 'duty_threshold' => 20],
            'MX' => ['name' => 'Mexico', 'region' => 'North America', 'customs_required' => true, 'duty_threshold' => 50],
            
            // Oceania
            'AU' => ['name' => 'Australia', 'region' => 'Oceania', 'customs_required' => true, 'duty_threshold' => 1000],
            'NZ' => ['name' => 'New Zealand', 'region' => 'Oceania', 'customs_required' => true, 'duty_threshold' => 400],
            
            // Africa
            'ZA' => ['name' => 'South Africa', 'region' => 'Africa', 'customs_required' => true, 'duty_threshold' => 500],
            'EG' => ['name' => 'Egypt', 'region' => 'Africa', 'customs_required' => true, 'duty_threshold' => 50],
            'NG' => ['name' => 'Nigeria', 'region' => 'Africa', 'customs_required' => true, 'duty_threshold' => 50],
            'KE' => ['name' => 'Kenya', 'region' => 'Africa', 'customs_required' => true, 'duty_threshold' => 50],
            
            // South America
            'BR' => ['name' => 'Brazil', 'region' => 'South America', 'customs_required' => true, 'duty_threshold' => 50],
            'AR' => ['name' => 'Argentina', 'region' => 'South America', 'customs_required' => true, 'duty_threshold' => 0],
            'CL' => ['name' => 'Chile', 'region' => 'South America', 'customs_required' => true, 'duty_threshold' => 30],
        ];
    }
    
    /**
     * Get all countries
     */
    public function getAllCountries() {
        return $this->countries;
    }
    
    /**
     * Get countries by region
     */
    public function getCountriesByRegion($region) {
        return array_filter($this->countries, function($country) use ($region) {
            return $country['region'] === $region;
        });
    }
    
    /**
     * Calculate international shipping cost
     */
    public function calculateInternationalCost($from_country, $to_country, $weight, $dimensions, $declared_value) {
        $from = $this->countries[$from_country] ?? null;
        $to = $this->countries[$to_country] ?? null;
        
        if (!$from || !$to) {
            return ['success' => false, 'message' => 'Invalid country codes'];
        }
        
        // Base rates by region
        $regional_rates = [
            'Asia' => ['base' => 2000, 'per_kg' => 150],
            'Middle East' => ['base' => 2500, 'per_kg' => 180],
            'Europe' => ['base' => 4000, 'per_kg' => 250],
            'North America' => ['base' => 4500, 'per_kg' => 300],
            'Oceania' => ['base' => 5000, 'per_kg' => 320],
            'Africa' => ['base' => 3500, 'per_kg' => 220],
            'South America' => ['base' => 5500, 'per_kg' => 350]
        ];
        
        $region_rate = $regional_rates[$to['region']];
        
        // Calculate shipping cost
        $shipping_cost = $region_rate['base'] + ($weight * $region_rate['per_kg']);
        
        // Add dimensional weight if applicable
        $dim_weight = ($dimensions['length'] * $dimensions['width'] * $dimensions['height']) / 5000;
        if ($dim_weight > $weight) {
            $additional = ($dim_weight - $weight) * $region_rate['per_kg'] * 0.5;
            $shipping_cost += $additional;
        }
        
        // Calculate duties and taxes
        $duties = $this->calculateDuties($to_country, $declared_value);
        
        // Insurance (2% of declared value for international)
        $insurance = $declared_value * 0.02;
        
        // Customs clearance fee
        $customs_fee = $to['customs_required'] ? 500 : 0;
        
        $total_cost = $shipping_cost + $duties['total'] + $insurance + $customs_fee;
        
        return [
            'success' => true,
            'breakdown' => [
                'shipping_cost' => round($shipping_cost, 2),
                'duties_and_taxes' => round($duties['total'], 2),
                'insurance' => round($insurance, 2),
                'customs_clearance' => $customs_fee,
                'total' => round($total_cost, 2)
            ],
            'duties_detail' => $duties['detail'],
            'currency' => 'PKR',
            'estimated_days' => $this->estimateDeliveryDays($to['region'])
        ];
    }
    
    /**
     * Calculate duties and taxes
     */
    private function calculateDuties($country_code, $declared_value) {
        $country = $this->countries[$country_code];
        
        if ($declared_value <= $country['duty_threshold']) {
            return [
                'total' => 0,
                'detail' => 'No duties - Below threshold'
            ];
        }
        
        // Standard duty rates (simplified - actual rates vary by product category)
        $duty_rate = 0.10; // 10%
        $vat_rate = 0.20; // 20%
        
        $duty = ($declared_value - $country['duty_threshold']) * $duty_rate;
        $vat = $declared_value * $vat_rate;
        
        return [
            'total' => $duty + $vat,
            'detail' => [
                'import_duty' => round($duty, 2),
                'vat' => round($vat, 2),
                'threshold' => $country['duty_threshold']
            ]
        ];
    }
    
    /**
     * Estimate delivery days by region
     */
    private function estimateDeliveryDays($region) {
        $days = [
            'Asia' => '3-7',
            'Middle East' => '2-5',
            'Europe' => '5-10',
            'North America' => '7-12',
            'Oceania' => '8-14',
            'Africa' => '7-12',
            'South America' => '10-15'
        ];
        
        return $days[$region] ?? '7-10';
    }
    
    /**
     * Generate customs declaration form
     */
    public function generateCustomsDeclaration($shipment_id) {
        // Get shipment details
        $stmt = $this->conn->prepare("SELECT * FROM shipments WHERE shipment_id = ?");
        $stmt->bind_param("i", $shipment_id);
        $stmt->execute();
        $shipment = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if (!$shipment) {
            return ['success' => false, 'message' => 'Shipment not found'];
        }
        
        // Get customs items
        $stmt = $this->conn->prepare("SELECT * FROM customs_items WHERE shipment_id = ?");
        $stmt->bind_param("i", $shipment_id);
        $stmt->execute();
        $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        
        // Generate form data
        $declaration = [
            'shipment_id' => $shipment_id,
            'consignment_number' => $shipment['consignment_number'],
            'sender' => [
                'name' => $shipment['sender_name'],
                'address' => $shipment['sender_address'],
                'city' => $shipment['sender_city'],
                'country' => $shipment['sender_country']
            ],
            'receiver' => [
                'name' => $shipment['receiver_name'],
                'address' => $shipment['receiver_address'],
                'city' => $shipment['receiver_city'],
                'country' => $shipment['receiver_country']
            ],
            'items' => $items,
            'total_value' => $shipment['declared_value'],
            'currency' => 'USD',
            'purpose' => $shipment['shipment_purpose'] ?? 'Gift',
            'date' => date('Y-m-d')
        ];
        
        // In production, generate actual PDF
        $pdf_path = $this->createCustomsPDF($declaration);
        
        return [
            'success' => true,
            'declaration' => $declaration,
            'pdf_url' => $pdf_path
        ];
    }
    
    /**
     * Create customs PDF (simulation)
     */
    private function createCustomsPDF($declaration) {
        // In production, use TCPDF or similar library
        return 'customs/' . $declaration['consignment_number'] . '_customs.pdf';
    }
    
    /**
     * Add customs item to shipment
     */
    public function addCustomsItem($shipment_id, $item_data) {
        $stmt = $this->conn->prepare("INSERT INTO customs_items 
            (shipment_id, description, quantity, weight, unit_value, total_value, 
             hs_code, country_of_origin) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        
        $total_value = $item_data['quantity'] * $item_data['unit_value'];
        
        $stmt->bind_param("isiddiss",
            $shipment_id,
            $item_data['description'],
            $item_data['quantity'],
            $item_data['weight'],
            $item_data['unit_value'],
            $total_value,
            $item_data['hs_code'],
            $item_data['country_of_origin']
        );
        
        $success = $stmt->execute();
        $stmt->close();
        
        return $success;
    }
    
    /**
     * Get restricted items by country
     */
    public function getRestrictedItems($country_code) {
        $restrictions = [
            'US' => ['Liquids', 'Batteries (lithium)', 'Food items', 'Plants'],
            'AU' => ['Food items', 'Plants', 'Seeds', 'Soil'],
            'SA' => ['Alcohol', 'Pork products', 'Religious materials'],
            'IN' => ['Gold', 'Currency', 'Satellite phones'],
            'CN' => ['Books (certain)', 'Maps', 'DVDs'],
        ];
        
        return $restrictions[$country_code] ?? [];
    }
    
    /**
     * Validate international shipment
     */
    public function validateInternationalShipment($shipment_data) {
        $errors = [];
        
        // Check if destination country is supported
        if (!isset($this->countries[$shipment_data['receiver_country']])) {
            $errors[] = "Destination country not supported";
        }
        
        // Check declared value
        if ($shipment_data['declared_value'] <= 0) {
            $errors[] = "Declared value must be greater than 0 for international shipments";
        }
        
        // Check weight limits (70kg max for international)
        if ($shipment_data['weight'] > 70) {
            $errors[] = "Weight exceeds maximum limit of 70kg for international shipping";
        }
        
        // Check dimensions
        $max_dimension = max(
            $shipment_data['length'],
            $shipment_data['width'],
            $shipment_data['height']
        );
        if ($max_dimension > 150) {
            $errors[] = "Maximum dimension exceeds 150cm limit";
        }
        
        // Check restricted items
        $restricted = $this->getRestrictedItems($shipment_data['receiver_country']);
        if (!empty($restricted)) {
            $errors[] = "Please check restricted items for destination country: " . 
                       implode(', ', $restricted);
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors
        ];
    }
    
    /**
     * Get shipping zones
     */
    public function getShippingZones() {
        return [
            'Zone 1' => ['countries' => ['IN', 'BD', 'LK', 'NP', 'AF'], 'name' => 'South Asia'],
            'Zone 2' => ['countries' => ['AE', 'SA', 'QA', 'KW', 'OM', 'BH'], 'name' => 'Middle East'],
            'Zone 3' => ['countries' => ['CN', 'JP', 'KR', 'TH', 'MY', 'SG'], 'name' => 'East Asia'],
            'Zone 4' => ['countries' => ['GB', 'DE', 'FR', 'IT', 'ES', 'NL'], 'name' => 'Europe'],
            'Zone 5' => ['countries' => ['US', 'CA', 'MX'], 'name' => 'North America'],
            'Zone 6' => ['countries' => ['AU', 'NZ'], 'name' => 'Oceania'],
        ];
    }
    
    /**
     * Track international shipment
     */
    public function trackInternational($tracking_number, $carrier_code) {
        // In production, call actual carrier international tracking API
        return [
            'success' => true,
            'tracking_number' => $tracking_number,
            'current_location' => 'International Hub - Dubai',
            'status' => 'In Transit',
            'customs_status' => 'Cleared',
            'estimated_delivery' => date('Y-m-d', strtotime('+5 days')),
            'events' => [
                ['date' => date('Y-m-d H:i', strtotime('-5 days')), 'location' => 'Karachi, PK', 'status' => 'Picked up'],
                ['date' => date('Y-m-d H:i', strtotime('-4 days')), 'location' => 'Karachi Airport, PK', 'status' => 'Departed origin'],
                ['date' => date('Y-m-d H:i', strtotime('-3 days')), 'location' => 'Dubai Hub, AE', 'status' => 'In transit'],
                ['date' => date('Y-m-d H:i', strtotime('-2 days')), 'location' => 'Dubai Hub, AE', 'status' => 'Customs clearance'],
                ['date' => date('Y-m-d H:i', strtotime('-1 day')), 'location' => 'Dubai Hub, AE', 'status' => 'Customs cleared'],
            ]
        ];
    }
}

/**
 * Get popular international destinations
 */
function getPopularDestinations($conn, $limit = 10) {
    $query = "SELECT 
        receiver_country,
        COUNT(*) as shipment_count,
        AVG(total_amount) as avg_cost
    FROM shipments
    WHERE sender_country != receiver_country
    AND booking_date >= DATE_SUB(NOW(), INTERVAL 90 DAY)
    GROUP BY receiver_country
    ORDER BY shipment_count DESC
    LIMIT ?";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $destinations = [];
    while ($row = $result->fetch_assoc()) {
        $destinations[] = $row;
    }
    
    $stmt->close();
    return $destinations;
}
?>