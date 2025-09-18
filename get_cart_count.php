<?php
// get_cart_count.php
session_start();

if (!isset($_SESSION['user'])) {
    echo json_encode(["status" => "error", "message" => "User not logged in"]);
    exit();
}

$conn = new mysqli("localhost", "root", "", "mpro");
if ($conn->connect_error) {
    die(json_encode(["status" => "error", "message" => "DB connection failed"]));
}

$email = $_SESSION['user'];

$stmt = $conn->prepare("SELECT SUM(qty) as total_count FROM cart WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();

$count = $row['total_count'] ? intval($row['total_count']) : 0;

echo json_encode(["status" => "success", "count" => $count]);
$conn->close();
?>

<?php
// get_cart_items.php
session_start();

if (!isset($_SESSION['user'])) {
    echo json_encode(["status" => "error", "message" => "User not logged in"]);
    exit();
}

$conn = new mysqli("localhost", "root", "", "mpro");
if ($conn->connect_error) {
    die(json_encode(["status" => "error", "message" => "DB connection failed"]));
}

$email = $_SESSION['user'];

// Join cart table with products table to get product details
$stmt = $conn->prepare("
    SELECT c.prod_id, c.qty, p.prod_name as name, p.price, p.description, 
           p.image as img, p.stock_qty, p.cat_id
    FROM cart c 
    JOIN products p ON c.prod_id = p.prod_id 
    WHERE c.email = ?
");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

$items = [];
while ($row = $result->fetch_assoc()) {
    // Add default values for fields that don't exist in your products table
    $row['oldPrice'] = $row['price'] * 1.2; // Assuming 20% discount
    $row['discount'] = '20% OFF';
    $row['rating'] = 4.5; // Default rating
    $row['reviewCount'] = rand(50, 200); // Random review count
    $row['brand'] = 'Beauty Brand'; // Default brand
    $row['about'] = $row['description'];
    $row['size'] = '50ml'; // Default size
    $row['delivery'] = 'Free delivery';
    $row['returnPolicy'] = '30 days return';
    $row['payment'] = 'COD available';
    $row['skinType'] = ['All Skin Types'];
    $row['bestseller'] = false;
    
    $items[] = $row;
}

echo json_encode(["status" => "success", "items" => $items]);
$conn->close();
?>

<?php
// update_cart_qty.php
session_start();

if (!isset($_SESSION['user'])) {
    echo json_encode(["status" => "error", "message" => "User not logged in"]);
    exit();
}

$conn = new mysqli("localhost", "root", "", "mpro");
if ($conn->connect_error) {
    die(json_encode(["status" => "error", "message" => "DB connection failed"]));
}

$email = $_SESSION['user'];
$prod_id = intval($_POST['prod_id']);
$qty = intval($_POST['qty']);

if ($qty <= 0) {
    echo json_encode(["status" => "error", "message" => "Invalid quantity"]);
    exit();
}

$stmt = $conn->prepare("UPDATE cart SET qty = ? WHERE email = ? AND prod_id = ?");
$stmt->bind_param("isi", $qty, $email, $prod_id);

if ($stmt->execute()) {
    echo json_encode(["status" => "success"]);
} else {
    echo json_encode(["status" => "error", "message" => "Failed to update quantity"]);
}

$conn->close();
?>

<?php
// remove_from_cart.php
session_start();

if (!isset($_SESSION['user'])) {
    echo json_encode(["status" => "error", "message" => "User not logged in"]);
    exit();
}

$conn = new mysqli("localhost", "root", "", "mpro");
if ($conn->connect_error) {
    die(json_encode(["status" => "error", "message" => "DB connection failed"]));
}

$email = $_SESSION['user'];
$prod_id = intval($_POST['prod_id']);

$stmt = $conn->prepare("DELETE FROM cart WHERE email = ? AND prod_id = ?");
$stmt->bind_param("si", $email, $prod_id);

if ($stmt->execute()) {
    echo json_encode(["status" => "success"]);
} else {
    echo json_encode(["status" => "error", "message" => "Failed to remove item"]);
}

$conn->close();
?>