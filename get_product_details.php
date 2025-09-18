<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Database configuration
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "mpro";

try {
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['product_id'])) {
        throw new Exception('Product ID is required');
    }
    
    $product_id = $input['product_id'];
    
    // Create connection
    $conn = new mysqli($servername, $username, $password, $dbname);
    
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    
    // Prepare statement to get product details
    // Adjust the table name and column names according to your database schema
    $stmt = $conn->prepare("
        SELECT 
            prod_id,
            prod_name,
            prod_desc,
            prod_price,
            prod_image,
            prod_category,
            prod_stock
        FROM products 
        WHERE prod_id = ?
    ");
    
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }
    
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $product = $result->fetch_assoc();
        
        // Ensure image path is properly formatted
        if (!empty($product['prod_image']) && !filter_var($product['prod_image'], FILTER_VALIDATE_URL)) {
            // If it's not a full URL, assume it's a relative path
            $product['prod_image'] = 'images/' . ltrim($product['prod_image'], '/');
        }
        
        echo json_encode([
            'success' => true,
            'product' => $product
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'error' => 'Product not found',
            'product_id' => $product_id
        ]);
    }
    
    $stmt->close();
    $conn->close();
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>