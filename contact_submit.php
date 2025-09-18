<?php
// filepath: c:\xampp\htdocs\proj\contact_submit.php

$conn = new mysqli("localhost", "root", "", "mpro");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$name = $_POST['name'];
$email = $_POST['email'];
$query = $_POST['query']; // Assuming your form field is still named 'query'
$status = 'unread';

$sql = "INSERT INTO contact (name, email, query, status) VALUES (?, ?, ?, ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ssss", $name, $email, $query, $status);

if ($stmt->execute()) {
    echo "success";
} else {
    echo "error";
}
$stmt->close();
$conn->close();
?>