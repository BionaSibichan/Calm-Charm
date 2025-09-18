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
        
        // Debug: Log what we received
        error_log('Order input received: ' . print_r($input, true));
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception('Invalid JSON received: ' . json_last_error_msg());
        }
        
        // Validate required fields for orders table
        if (empty($input['email'])) {
            throw new Exception('Email is required');
        }
        
        if (empty($input['order_name'])) {
            throw new Exception('Order name is required');
        }
        
        if (!isset($input['totalamt']) || !is_numeric($input['totalamt'])) {
            throw new Exception('Valid total amount is required');
        }
        
        // Validate email format
        if (!filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Invalid email format');
        }
        
        // Set default values based on your table structure
        $orderStatus = isset($input['order_status']) ? $input['order_status'] : 'confirmed';
        $deliveryId = isset($input['delivery_id']) && $input['delivery_id'] > 0 ? (int)$input['delivery_id'] : null;
        $paymentMethod = isset($input['payment_method']) ? $input['payment_method'] : 'cod';
        
        // Handle order_date - your table expects a date
        $orderDate = date('Y-m-d H:i:s');
        if (isset($input['order_date']) && !empty($input['order_date'])) {
            $orderDate = date('Y-m-d H:i:s', strtotime($input['order_date']));
        }
        
        // Handle items - convert to JSON string if it's an array (FIXED: removed duplicate)
        $itemsJson = null;
        if (isset($input['items']) && !empty($input['items'])) {
            if (is_array($input['items'])) {
                $itemsJson = json_encode($input['items']);
            } else if (is_string($input['items'])) {
                $itemsJson = $input['items'];
            }
        }
        
        // Debug: Log what we're about to save
        error_log('About to save order with data: ' . print_r([
            'email' => $input['email'],
            'order_name' => $input['order_name'],
            'totalamt' => $input['totalamt'],
            'order_date' => $orderDate,
            'order_status' => $orderStatus,
            'delivery_id' => $deliveryId,
            'payment_method' => $paymentMethod,
            'items' => $itemsJson
        ], true));
        
        // Prepare SQL based on your exact table structure (with items column)
        $sql = "INSERT INTO orders (
            email, 
            order_name, 
            totalamt, 
            order_date, 
            order_status, 
            delivery_id, 
            payment_method,
            items
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        
        $params = [
            $input['email'],
            $input['order_name'],
            $input['totalamt'],
            $orderDate,
            $orderStatus,
            $deliveryId,
            $paymentMethod,
            $itemsJson
        ];
        
        // Debug: Log the SQL and params
        error_log('SQL: ' . $sql);
        error_log('Params: ' . print_r($params, true));
        
        $stmt = $pdo->prepare($sql);
        
        if ($stmt->execute($params)) {
            $orderId = $pdo->lastInsertId();
            
            // Debug: Confirm the order was saved
            error_log('Order saved successfully with ID: ' . $orderId);
            
            // Verify it was actually inserted
            $verifyStmt = $pdo->prepare("SELECT * FROM orders WHERE order_id = ?");
            $verifyStmt->execute([$orderId]);
            $savedOrder = $verifyStmt->fetch(PDO::FETCH_ASSOC);
            
            error_log('Verified saved order: ' . print_r($savedOrder, true));
            
            echo json_encode([
                'success' => true,
                'message' => 'Order saved successfully',
                'order_id' => $orderId,
                'debug_saved_order' => $savedOrder,
                'data' => [
                    'order_id' => $orderId,
                    'email' => $input['email'],
                    'order_name' => $input['order_name'],
                    'totalamt' => $input['totalamt'],
                    'order_date' => $orderDate,
                    'order_status' => $orderStatus,
                    'delivery_id' => $deliveryId,
                    'payment_method' => $paymentMethod
                ]
            ]);
        } else {
            throw new Exception('Failed to execute insert statement');
        }
        
    } catch (PDOException $e) {
        error_log('PDO Error: ' . $e->getMessage());
        echo json_encode([
            'success' => false,
            'error' => 'Database error: ' . $e->getMessage(),
            'debug' => [
                'sql_error' => $e->getMessage(),
                'sql_code' => $e->getCode()
            ]
        ]);
    } catch (Exception $e) {
        error_log('General Error: ' . $e->getMessage());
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