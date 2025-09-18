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
        
        if (empty($input['email'])) {
            throw new Exception('Email is required');
        }
        
        // Validate email format
        $email = trim($input['email']);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Invalid email format');
        }
        
        // Query to get user details from users table
        // Adjust column names according to your actual table structure
        $sql = "SELECT 
                    email,
                    name,
                    phone,
                    full_name,
                    mobile,
                    phone_number,
                    contact_number
                FROM users 
                WHERE email = ? 
                LIMIT 1";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$email]);
        
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            // Handle different possible column names for name and phone
            $userName = '';
            $userPhone = '';
            
            // Try different name columns
            if (!empty($user['full_name'])) {
                $userName = $user['full_name'];
            } elseif (!empty($user['name'])) {
                $userName = $user['name'];
            }
            
            // Try different phone columns
            if (!empty($user['phone'])) {
                $userPhone = $user['phone'];
            } elseif (!empty($user['mobile'])) {
                $userPhone = $user['mobile'];
            } elseif (!empty($user['phone_number'])) {
                $userPhone = $user['phone_number'];
            } elseif (!empty($user['contact_number'])) {
                $userPhone = $user['contact_number'];
            }
            
            // Clean phone number (remove any non-digit characters except +)
            if ($userPhone) {
                $userPhone = preg_replace('/[^\d+]/', '', $userPhone);
                // If it starts with +91, remove it for Indian numbers
                if (strpos($userPhone, '+91') === 0) {
                    $userPhone = substr($userPhone, 3);
                }
            }
            
            echo json_encode([
                'success' => true,
                'user' => [
                    'email' => $user['email'],
                    'name' => $userName,
                    'phone' => $userPhone,
                    'full_name' => $userName // For consistency
                ]
            ]);
            
        } else {
            echo json_encode([
                'success' => false,
                'error' => 'User not found',
                'user' => [
                    'email' => $email,
                    'name' => '',
                    'phone' => '',
                    'full_name' => ''
                ]
            ]);
        }
        
    } catch (Exception $e) {
        error_log("Error in get_user_details.php: " . $e->getMessage());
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