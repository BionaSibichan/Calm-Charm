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
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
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
        
        // Check if JSON decoding was successful
        if (json_last_error() !== JSON_ERROR_NONE) {
            echo json_encode([
                'success' => false,
                'error' => 'Invalid JSON data: ' . json_last_error_msg()
            ]);
            exit;
        }
        
        // Validate required fields
        $requiredFields = ['email', 'full_name', 'mobile_number', 'house_building_company', 
                          'area_locality', 'city', 'state', 'pincode'];
        
        foreach ($requiredFields as $field) {
            if (empty($input[$field])) {
                echo json_encode([
                    'success' => false,
                    'error' => "Missing required field: $field"
                ]);
                exit;
            }
        }
        
        // Validate mobile number (10 digits)
        if (!preg_match('/^[0-9]{10}$/', $input['mobile_number'])) {
            echo json_encode([
                'success' => false,
                'error' => 'Invalid mobile number format. Must be 10 digits.'
            ]);
            exit;
        }
        
        // Validate pincode (6 digits)
        if (!preg_match('/^[0-9]{6}$/', $input['pincode'])) {
            echo json_encode([
                'success' => false,
                'error' => 'Invalid pincode format. Must be 6 digits.'
            ]);
            exit;
        }
        
        // Validate email format
        if (!filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
            echo json_encode([
                'success' => false,
                'error' => 'Invalid email format.'
            ]);
            exit;
        }
        
        // Handle optional fields
        $landmark = isset($input['landmark']) ? $input['landmark'] : '';
        $addressType = isset($input['address_type']) ? $input['address_type'] : 'home';
        
        // Prepare the SQL statement
        $sql = "INSERT INTO delivery (
            email, 
            full_name, 
            mobile_number, 
            house_building_company, 
            area_locality, 
            city, 
            state, 
            pincode, 
            landmark, 
            address_type
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $pdo->prepare($sql);
        
        // Execute with parameters array
        $params = [
            $input['email'],
            $input['full_name'],
            $input['mobile_number'],
            $input['house_building_company'],
            $input['area_locality'],
            $input['city'],
            $input['state'],
            $input['pincode'],
            $landmark,
            $addressType
        ];
        
        if ($stmt->execute($params)) {
            $deliveryId = $pdo->lastInsertId();
            
            echo json_encode([
                'success' => true,
                'message' => 'Delivery address saved successfully',
                'delivery_id' => $deliveryId,
                'data' => [
                    'delivery_id' => $deliveryId,
                    'email' => $input['email'],
                    'full_name' => $input['full_name'],
                    'mobile_number' => $input['mobile_number'],
                    'city' => $input['city'],
                    'state' => $input['state'],
                    'pincode' => $input['pincode']
                ]
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'error' => 'Failed to save delivery address'
            ]);
        }
        
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false,
            'error' => 'Database error: ' . $e->getMessage()
        ]);
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'error' => 'Server error: ' . $e->getMessage()
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'error' => 'Only POST method allowed'
    ]);
}
?>