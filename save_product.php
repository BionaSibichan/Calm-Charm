<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Database connection
$servername = "localhost";
$username = "root"; // Replace with your database username
$password = ""; // Replace with your database password
$dbname = "mpro";

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        
        // Get the raw POST data
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input) {
            throw new Exception('No data received');
        }
        
        $action = $input['action'] ?? 'add';
        
        if ($action === 'add') {
            // Add new product
            $stmt = $conn->prepare("
                INSERT INTO product (
                    prod_name, brand, prod_desc, size, price, old_price, discount, 
                    image_url, rating, review_count, delivery_time, return_policy, 
                    payment_methods, skin_type, bestseller, stock_qty
                ) VALUES (
                    :name, :brand, :about, :size, :price, :old_price, :discount,
                    :image, :rating, :review_count, :delivery, :return_policy,
                    :payment, :skin_type, :bestseller, :stock
                )
            ");
            
            $skin_type_json = json_encode($input['skinType'] ?? ['All']);
            
            $stmt->execute([
                ':name' => $input['name'],
                ':brand' => $input['brand'],
                ':about' => $input['about'] ?? '',
                ':size' => $input['size'] ?? '',
                ':price' => $input['price'],
                ':old_price' => $input['oldPrice'],
                ':discount' => $input['discount'] ?? '0%',
                ':image' => $input['image'] ?? '',
                ':rating' => $input['rating'] ?? 4.0,
                ':review_count' => $input['reviewCount'] ?? 0,
                ':delivery' => '2-4 days',
                ':return_policy' => '7 days easy return',
                ':payment' => 'UPI, Card, COD',
                ':skin_type' => $skin_type_json,
                ':bestseller' => $input['bestseller'] ? 1 : 0,
                ':stock' => $input['stock'] ?? 0
            ]);
            
            $productId = $conn->lastInsertId();
            
            echo json_encode([
                'success' => true,
                'message' => 'Product added successfully',
                'product_id' => $productId
            ]);
            
        } elseif ($action === 'update') {
            // Update existing product
            $stmt = $conn->prepare("
                UPDATE product SET 
                    prod_name = :name,
                    brand = :brand,
                    prod_desc = :about,
                    size = :size,
                    price = :price,
                    old_price = :old_price,
                    discount = :discount,
                    image_url = :image,
                    rating = :rating,
                    review_count = :review_count,
                    skin_type = :skin_type,
                    bestseller = :bestseller,
                    stock_qty = :stock
                WHERE prod_id = :id
            ");
            
            $skin_type_json = json_encode($input['skinType'] ?? ['All']);
            
            $stmt->execute([
                ':id' => $input['id'],
                ':name' => $input['name'],
                ':brand' => $input['brand'],
                ':about' => $input['about'] ?? '',
                ':size' => $input['size'] ?? '',
                ':price' => $input['price'],
                ':old_price' => $input['oldPrice'],
                ':discount' => $input['discount'] ?? '0%',
                ':image' => $input['image'] ?? '',
                ':rating' => $input['rating'] ?? 4.0,
                ':review_count' => $input['reviewCount'] ?? 0,
                ':skin_type' => $skin_type_json,
                ':bestseller' => $input['bestseller'] ? 1 : 0,
                ':stock' => $input['stock'] ?? 0
            ]);
            
            echo json_encode([
                'success' => true,
                'message' => 'Product updated successfully'
            ]);
            
        } elseif ($action === 'delete') {
            // Delete product
            $stmt = $conn->prepare("DELETE FROM product WHERE prod_id = :id");
            $stmt->execute([':id' => $input['id']]);
            
            echo json_encode([
                'success' => true,
                'message' => 'Product deleted successfully'
            ]);
            
        } elseif ($action === 'get_all') {
            // Get all products
            $stmt = $conn->prepare("SELECT * FROM product ORDER BY prod_id DESC");
            $stmt->execute();
            $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Transform data for frontend
            $transformed = array_map(function($product) {
                return [
                    'id' => $product['prod_id'],
                    'name' => $product['prod_name'],
                    'brand' => $product['brand'],
                    'about' => $product['prod_desc'],
                    'size' => $product['size'],
                    'price' => floatval($product['price']),
                    'oldPrice' => floatval($product['old_price']),
                    'discount' => $product['discount'],
                    'img' => $product['image_url'],
                    'rating' => floatval($product['rating']),
                    'reviewCount' => intval($product['review_count']),
                    'delivery' => $product['delivery_time'],
                    'returnPolicy' => $product['return_policy'],
                    'payment' => $product['payment_methods'],
                    'skinType' => json_decode($product['skin_type'] ?? '["All"]'),
                    'bestseller' => boolval($product['bestseller']),
                    'stock' => intval($product['stock_qty']),
                    'reviews' => [['user' => 'Customer', 'text' => 'Great product!']] // Default review
                ];
            }, $products);
            
            echo json_encode([
                'success' => true,
                'products' => $transformed
            ]);
        }
        
    } else {
        throw new Exception('Invalid request method');
    }
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Database error: ' . $e->getMessage()
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>