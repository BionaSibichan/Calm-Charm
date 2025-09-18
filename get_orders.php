<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit(0);
}

// Database connection
$host = 'localhost';
$dbname = 'mpro';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Database connection failed: ' . $e->getMessage()
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Get the JSON input
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception('Invalid JSON data');
        }
        
        // Validate email is provided
        if (empty($input['email']) || !is_string($input['email'])) {
            throw new Exception('Valid email is required');
        }
        
        // Validate email format
        $email = trim($input['email']);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Invalid email format');
        }
        
        // Log the request for debugging (remove in production)
        error_log("Getting orders for email: " . $email);
        
        // Get orders with delivery information - ONLY for this specific user
        $sql = "SELECT DISTINCT
                    o.order_id,
                    o.email,
                    o.order_name,
                    o.totalamt,
                    o.order_date,
                    o.order_status,
                    o.delivery_id,
                    o.payment_method,
                    o.items,
                    d.full_name,
                    d.mobile_number,
                    d.house_building_company,
                    d.area_locality,
                    d.city,
                    d.state,
                    d.pincode,
                    d.landmark,
                    d.address_type
                FROM orders o
                LEFT JOIN delivery d ON o.delivery_id = d.delivery_id
                WHERE o.email = ? 
                ORDER BY o.order_date DESC";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$email]);
        
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Log the number of orders found
        error_log("Found " . count($orders) . " orders for email: " . $email);
        
        // Process orders to include delivery address
        $processedOrders = [];
        foreach ($orders as $order) {
            // Double-check that this order belongs to the requested user
            if ($order['email'] !== $email) {
                error_log("WARNING: Order " . $order['order_id'] . " belongs to " . $order['email'] . " but was requested by " . $email);
                continue; // Skip this order
            }
            
            // Create delivery address object if delivery info exists
            $deliveryAddress = null;
            if ($order['delivery_id'] && $order['full_name']) {
                $deliveryAddress = [
                    'full_name' => $order['full_name'],
                    'mobile_number' => $order['mobile_number'],
                    'house_building_company' => $order['house_building_company'],
                    'area_locality' => $order['area_locality'],
                    'city' => $order['city'],
                    'state' => $order['state'],
                    'pincode' => $order['pincode'],
                    'landmark' => $order['landmark'],
                    'address_type' => $order['address_type']
                ];
            }
            
            // Process items - handle both JSON string and already parsed items
            $items = [];
            if (!empty($order['items'])) {
                if (is_string($order['items'])) {
                    $decodedItems = json_decode($order['items'], true);
                    if (json_last_error() === JSON_ERROR_NONE && is_array($decodedItems)) {
                        $items = $decodedItems;
                    }
                } elseif (is_array($order['items'])) {
                    $items = $order['items'];
                }
            }
            
            // Build the processed order
            $processedOrder = [
                'order_id' => $order['order_id'],
                'email' => $order['email'], // Always include for verification
                'order_name' => $order['order_name'],
                'totalamt' => floatval($order['totalamt']),
                'order_date' => $order['order_date'],
                'order_status' => $order['order_status'] ?: 'confirmed',
                'delivery_id' => $order['delivery_id'],
                'payment_method' => $order['payment_method'] ?: 'cod',
                'items' => $items,
                'delivery_address' => $deliveryAddress
            ];
            
            $processedOrders[] = $processedOrder;
        }
        
        echo json_encode([
            'success' => true,
            'orders' => $processedOrders,
            'count' => count($processedOrders),
            'requested_email' => $email, // For debugging
            'debug' => [
                'raw_count' => count($orders),
                'processed_count' => count($processedOrders)
            ]
        ]);
        
    } catch (Exception $e) {
        error_log("Error in get_orders.php: " . $e->getMessage());
        echo json_encode([
            'success' => false,
            'error' => $e->getMessage()
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'error' => 'Only POST method allowed'
    ]);
}
?>