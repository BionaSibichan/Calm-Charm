<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Database connection
$host = "localhost";
$user = "root";
$password = "";
$db = "mpro";
session_start();
$data = mysqli_connect($host, $user, $password, $db);

if (!$data) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed: ' . mysqli_connect_error()]);
    exit();
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    echo json_encode(['success' => false, 'message' => 'Invalid JSON input']);
    exit();
}

$email = $input['email'] ?? '';
$prod_id = $input['prod_id'] ?? 0;
$qty = $input['qty'] ?? 1;
$action = $input['action'] ?? 'add';

if (empty($email)) {
    echo json_encode(['success' => false, 'message' => 'Email is required']);
    exit();
}

switch ($action) {
    case 'add':
        // Check if item already exists in cart
        $check_query = "SELECT cart_id, qty FROM cart WHERE email = '$email' AND prod_id = $prod_id";
        $check_result = mysqli_query($data, $check_query);
        
        if (mysqli_num_rows($check_result) > 0) {
            // Update quantity if item exists
            $existing = mysqli_fetch_assoc($check_result);
            $newQty = $existing['qty'] + $qty;
            $update_query = "UPDATE cart SET qty = $newQty, added_date = CURRENT_TIMESTAMP WHERE cart_id = " . $existing['cart_id'];
            
            if (mysqli_query($data, $update_query)) {
                $message = 'Cart item quantity updated';
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to update quantity: ' . mysqli_error($data)]);
                exit();
            }
        } else {
            // Insert new item
            $insert_query = "INSERT INTO cart (email, prod_id, qty, added_date) VALUES ('$email', $prod_id, $qty, CURRENT_TIMESTAMP())";
            
            if (mysqli_query($data, $insert_query)) {
                $message = 'Item added to cart';
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to add item: ' . mysqli_error($data)]);
                exit();
            }
        }
        break;
        
    case 'remove':
        $delete_query = "DELETE FROM cart WHERE email = '$email' AND prod_id = $prod_id";
        
        if (mysqli_query($data, $delete_query)) {
            $message = 'Item removed from cart';
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to remove item: ' . mysqli_error($data)]);
            exit();
        }
        break;
        
    case 'update_qty':
        if ($qty <= 0) {
            // If quantity is 0 or negative, remove the item
            $delete_query = "DELETE FROM cart WHERE email = '$email' AND prod_id = $prod_id";
            
            if (mysqli_query($data, $delete_query)) {
                $message = 'Item removed from cart';
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to remove item: ' . mysqli_error($data)]);
                exit();
            }
        } else {
            // Update quantity
            $update_query = "UPDATE cart SET qty = $qty, added_date = CURRENT_TIMESTAMP WHERE email = '$email' AND prod_id = $prod_id";
            
            if (mysqli_query($data, $update_query)) {
                $message = 'Cart quantity updated';
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to update quantity: ' . mysqli_error($data)]);
                exit();
            }
        }
        break;
        
    case 'clear':
        $clear_query = "DELETE FROM cart WHERE email = '$email'";
        
        if (mysqli_query($data, $clear_query)) {
            $message = 'Cart cleared';
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to clear cart: ' . mysqli_error($data)]);
            exit();
        }
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        exit();
}

echo json_encode(['success' => true, 'message' => $message]);

mysqli_close($data);
?>