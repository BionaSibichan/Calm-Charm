<?php
session_start();

if (!isset($_SESSION['user'])) {
    echo json_encode(["status" => "error", "message" => "Not logged in"]);
    exit();
}

$conn = new mysqli("localhost", "root", "", "mpro");
if ($conn->connect_error) {
    die(json_encode(["status" => "error", "message" => "DB connection failed"]));
}

$email = $_SESSION['user'];
$prod_id = intval($_GET['prod_id']);

$stmt = $conn->prepare("DELETE FROM cart WHERE email = ? AND prod_id = ?");
$stmt->bind_param("si", $email, $prod_id);
$stmt->execute();

if ($stmt->affected_rows > 0) {
    echo json_encode(["status" => "success"]);
} else {
    echo json_encode(["status" => "error", "message" => "Not found"]);
}

$conn->close();
?>
