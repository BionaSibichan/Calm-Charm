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
        if (empty($input['order_id']) || empty($input['prod_id']) || empty($input['email']) || 
            empty($input['rating']) || empty($input['review_text'])) {
            throw new Exception('Missing required fields');
        }
        
        $orderId = (int)$input['order_id'];
        $prodId = $input['prod_id'];
        $email = $input['email'];
        $rating = (int)$input['rating'];
        $reviewText = $input['review_text'];
        $updateExisting = isset($input['update_existing']) ? $input['update_existing'] : false;
        
        // Validate rating range
        if ($rating < 1 || $rating > 5) {
            throw new Exception('Rating must be between 1 and 5');
        }
        
        // Check if review already exists
        $checkSql = "SELECT review_id FROM reviews WHERE order_id = ? AND prod_id = ? AND email = ?";
        $checkStmt = $pdo->prepare($checkSql);
        $checkStmt->execute([$orderId, $prodId, $email]);
        $existingReview = $checkStmt->fetch();
        
        if ($existingReview && !$updateExisting) {
            throw new Exception('Review already exists for this product');
        }
        
        $currentDateTime = date('Y-m-d H:i:s');
        
        if ($existingReview && $updateExisting) {
            // Update existing review
            $updateSql = "UPDATE reviews SET 
                         rating = ?, 
                         review_text = ?, 
                         review_date = ? 
                         WHERE review_id = ?";
            
            $updateStmt = $pdo->prepare($updateSql);
            $updateStmt->execute([$rating, $reviewText, $currentDateTime, $existingReview['review_id']]);
            
            echo json_encode([
                'success' => true,
                'message' => 'Review updated successfully',
                'action' => 'updated'
            ]);
            
        } else {
            // Insert new review
            $insertSql = "INSERT INTO reviews (order_id, prod_id, email, rating, review_text, review_date) 
                         VALUES (?, ?, ?, ?, ?, ?)";
            
            $insertStmt = $pdo->prepare($insertSql);
            $insertStmt->execute([$orderId, $prodId, $email, $rating, $reviewText, $currentDateTime]);
            
            echo json_encode([
                'success' => true,
                'message' => 'Review saved successfully',
                'action' => 'created',
                'review_id' => $pdo->lastInsertId()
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