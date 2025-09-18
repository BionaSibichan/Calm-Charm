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

if (empty($email)) {
    echo json_encode(['success' => false, 'message' => 'Email is required']);
    exit();
}

// Get all cart items for the user
$query = "SELECT cart_id, prod_id, qty, added_date FROM cart WHERE email = '$email' ORDER BY added_date DESC";
$result = mysqli_query($data, $query);

if (!$result) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . mysqli_error($data)]);
    mysqli_close($data);
    exit();
}

$cartItems = array();
while ($row = mysqli_fetch_assoc($result)) {
    // Convert to appropriate data types
    $row['prod_id'] = (int)$row['prod_id'];
    $row['qty'] = (int)$row['qty'];
    $row['cart_id'] = (int)$row['cart_id'];
    $cartItems[] = $row;
}

echo json_encode([
    'success' => true, 
    'cartItems' => $cartItems,
    'count' => count($cartItems)
]);

mysqli_close($data);
?>