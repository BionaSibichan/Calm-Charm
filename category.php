<?php
// category.php

// MySQL Database Configuration
$host = "localhost";
$user = "root";        // your DB username
$pass = "";            // your DB password
$db   = "mpro";        // your DB name

// Establish Connection
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
  die("Connection failed: " . $conn->connect_error);
}

// Handle different actions
$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {

  // -------------------
  case 'fetch':
    $sql = "SELECT * FROM category ORDER BY cat_id";
    $result = $conn->query($sql);

    $categories = [];
    while ($row = $result->fetch_assoc()) {
      $categories[] = $row;
    }

    echo json_encode($categories);
    break;

  // -------------------
  case 'add':
    $cat_id = $_POST['cat_id'] ?? '';
    $cat_name = $_POST['cat_name'] ?? '';

    if (!$cat_id || !$cat_name) {
      echo "error";
      break;
    }

    $sql = "INSERT INTO category (cat_id, cat_name) VALUES (?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("is", $cat_id, $cat_name);

    echo $stmt->execute() ? "success" : "error";
    $stmt->close();
    break;

  // -------------------
  case 'update':
    $cat_id = $_POST['cat_id'] ?? '';
    $cat_name = $_POST['cat_name'] ?? '';

    if (!$cat_id || !$cat_name) {
      echo "error";
      break;
    }

    $sql = "UPDATE category SET cat_name=? WHERE cat_id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $cat_name, $cat_id);

    echo $stmt->execute() ? "success" : "error";
    $stmt->close();
    break;

  // -------------------
  case 'delete':
    $cat_id = $_POST['cat_id'] ?? '';

    if (!$cat_id) {
      echo "error";
      break;
    }

    $sql = "DELETE FROM category WHERE cat_id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $cat_id);

    echo $stmt->execute() ? "success" : "error";
    $stmt->close();
    break;

  // -------------------
  default:
    echo "Invalid action";
    break;
}

$conn->close();
?>
