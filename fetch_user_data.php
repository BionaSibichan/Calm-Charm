<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Database configuration
$servername = "localhost"; // Change as needed
$username = "root"; // Change to your DB username
$password = ""; // Change to your DB password
$dbname = "mpro"; // Your database name

try {
    // Get the JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['email']) || empty($input['email'])) {
        throw new Exception('Email is required');
    }
    
    $email = $input['email'];
    
    // Create connection
    $conn = new mysqli($servername, $username, $password, $dbname);
    
    // Check connection
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    
    // Prepare and execute query
    $stmt = $conn->prepare("SELECT name, phoneno, email FROM users WHERE email = ?");
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }
    
    $stmt->bind_param("s", $email);
    $stmt->execute();
    
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $user_data = $result->fetch_assoc();
        
        // Return success response
        echo json_encode([
            'success' => true,
            'data' => [
                'full_name' => $user_data['name'],
                'mobile' => $user_data['phoneno'],
                'email' => $user_data['email']
            ],
            'message' => 'User data retrieved successfully'
        ]);
    } else {
        // User not found
        echo json_encode([
            'success' => false,
            'data' => null,
            'message' => 'User not found'
        ]);
    }
    
    $stmt->close();
    $conn->close();
    
} catch (Exception $e) {
    // Return error response
    echo json_encode([
        'success' => false,
        'data' => null,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>