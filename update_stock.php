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
        
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input) {
            throw new Exception('No data received');
        }
        
        $action = $input['action'] ?? '';
        
        if ($action === 'get_all_stock') {
            // Get all product stock information
            $stmt = $conn->prepare("SELECT prod_id, stock_qty FROM product");
            $stmt->execute();
            $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode([
                'success' => true,
                'products' => $products
            ]);
            
        } elseif ($action === 'update_stock') {
            // Update stock after order
            $orderItems = $input['orderItems'] ?? [];
            $updatedItems = [];
            
            $conn->beginTransaction();
            
            foreach ($orderItems as $item) {
                $productId = $item['id'] ?? $item['prod_id'];
                $quantity = $item['quantity'] ?? $item['qty'];
                
                // Get current stock
                $stmt = $conn->prepare("SELECT stock_qty FROM product WHERE prod_id = :id");
                $stmt->execute([':id' => $productId]);
                $product = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($product) {
                    $currentStock = $product['stock_qty'];
                    $newStock = max(0, $currentStock - $quantity);
                    
                    // Update stock
                    $stmt = $conn->prepare("UPDATE product SET stock_qty = :stock WHERE prod_id = :id");
                    $stmt->execute([
                        ':stock' => $newStock,
                        ':id' => $productId
                    ]);
                    
                    $updatedItems[] = [
                        'prod_id' => $productId,
                        'old_stock' => $currentStock,
                        'new_stock' => $newStock,
                        'quantity_ordered' => $quantity
                    ];
                }
            }
            
            $conn->commit();
            
            echo json_encode([
                'success' => true,
                'message' => 'Stock updated successfully',
                'updated_items' => $updatedItems
            ]);
            
        } elseif ($action === 'check_stock') {
            // Check stock availability before order
            $items = $input['items'] ?? [];
            $stockStatus = [];
            
            foreach ($items as $item) {
                $productId = $item['id'] ?? $item['prod_id'];
                $requestedQty = $item['quantity'] ?? $item['qty'];
                
                $stmt = $conn->prepare("SELECT stock_qty FROM product WHERE prod_id = :id");
                $stmt->execute([':id' => $productId]);
                $product = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($product) {
                    $currentStock = $product['stock_qty'];
                    $stockStatus[] = [
                        'prod_id' => $productId,
                        'requested_qty' => $requestedQty,
                        'current_stock' => $currentStock,
                        'available' => $currentStock >= $requestedQty
                    ];
                } else {
                    $stockStatus[] = [
                        'prod_id' => $productId,
                        'requested_qty' => $requestedQty,
                        'current_stock' => 0,
                        'available' => false
                    ];
                }
            }
            
            echo json_encode([
                'success' => true,
                'stock_status' => $stockStatus
            ]);
            
        } else {
            throw new Exception('Invalid action');
        }
        
    } else {
        throw new Exception('Invalid request method');
    }
    
} catch (PDOException $e) {
    if (isset($conn) && $conn->inTransaction()) {
        $conn->rollBack();
    }
    echo json_encode([
        'success' => false,
        'error' => 'Database error: ' . $e->getMessage()
    ]);
} catch (Exception $e) {
    if (isset($conn) && $conn->inTransaction()) {
        $conn->rollBack();
    }
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>