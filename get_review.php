<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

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
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception('Invalid JSON data');
        }
        
        // Validate required fields
        if (empty($input['order_id']) || empty($input['prod_id']) || empty($input['email'])) {
            throw new Exception('Missing required fields');
        }
        
        $orderId = (int)$input['order_id'];
        $prodId = $input['prod_id'];
        $email = $input['email'];
        
        // Get existing review for this product in this order
        $sql = "SELECT review_id, rating, review_text, review_date
                FROM reviews
                WHERE order_id = ? AND prod_id = ? AND email = ?";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$orderId, $prodId, $email]);
        
        $review = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // FIXED: Only one response block
        if ($review) {
            echo json_encode([
                'success' => true,
                'review' => $review
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'No review found'
            ]);
        }
        
    } catch (Exception $e) {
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