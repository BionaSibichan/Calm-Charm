<?php
// filepath: c:\xampp\htdocs\proj\update_cart.php
session_start();
$data = json_decode(file_get_contents('php://input'), true);
$email = $data['email'];
$cart = $data['cart']; // array of {prod_id, qty}

$host = "localhost";
$user = "root";
$password = "";
$db = "mpro";
$conn = new mysqli($host, $user, $password, $db);

if ($conn->connect_error) {
    http_response_code(500);
    exit("DB error");
}

// Remove old cart items for this user
$stmt = $conn->prepare("DELETE FROM cart WHERE email=?");
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->close();

// Insert new cart items
if (!empty($cart) && is_array($cart)) {
    $stmt = $conn->prepare("INSERT INTO cart (email, prod_id, qty, added_date) VALUES (?, ?, ?, NOW())");
    foreach ($cart as $item) {
        $prod_id = $item['prod_id'];
        $qty = $item['qty'];
        $stmt->bind_param("sii", $email, $prod_id, $qty);
        $stmt->execute();
    }
    $stmt->close();
}

$conn->close();
echo "OK";
?>