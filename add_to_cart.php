<?php
session_start();

if (!isset($_SESSION['user'])) {
    echo json_encode(["status" => "error", "message" => "User not logged in"]);
    exit();
}

$conn = new mysqli("localhost", "root", "", "mpro");
if ($conn->connect_error) {
    die(json_encode(["status" => "error", "message" => "DB connection failed"]));
}

$email = $_SESSION['user']; // Logged-in user's email
$prod_id = intval($_POST['prod_id']);
$qty = intval($_POST['qty']);

// Check if product already exists in cart for this user
$stmt = $conn->prepare("SELECT qty FROM cart WHERE email = ? AND prod_id = ?");
$stmt->bind_param("si", $email, $prod_id);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    // Update quantity
    $new_qty = $row['qty'] + $qty;
    $update_stmt = $conn->prepare("UPDATE cart SET qty = ? WHERE email = ? AND prod_id = ?");
    $update_stmt->bind_param("isi", $new_qty, $email, $prod_id);
    $update_stmt->execute();
} else {
    // Insert new item
    $insert_stmt = $conn->prepare("INSERT INTO cart (email, prod_id, qty) VALUES (?, ?, ?)");
    $insert_stmt->bind_param("sii", $email, $prod_id, $qty);
    $insert_stmt->execute();
}

echo json_encode(["status" => "success"]);
$conn->close();
?>
