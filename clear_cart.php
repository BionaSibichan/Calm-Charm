<?php
// clear_cart.php
session_start();

// Set proper headers for JSON response
header('Content-Type: application/json');

// Get user email from multiple possible sources
$user_email = null;

// Method 1: Check session
if (isset($_SESSION['user'])) {
    $user_email = $_SESSION['user'];
}

// Method 2: Check POST data (if sent from JavaScript)
if (!$user_email && isset($_POST['email'])) {
    $user_email = $_POST['email'];
}

// Method 3: Check JSON input
if (!$user_email) {
    $input = json_decode(file_get_contents('php://input'), true);
    if (isset($input['email'])) {
        $user_email = $input['email'];
    }
}

// If still no user found, return error
if (!$user_email) {
    echo json_encode([
        "status" => "error", 
        "message" => "User not logged in or email not provided",
        "debug" => [
            "session_user" => isset($_SESSION['user']) ? $_SESSION['user'] : 'not set',
            "post_data" => $_POST,
            "method" => $_SERVER['REQUEST_METHOD']
        ]
    ]);
    exit();
}

// Database connection
$conn = new mysqli("localhost", "root", "", "mpro");
if ($conn->connect_error) {
    echo json_encode([
        "status" => "error", 
        "message" => "Database connection failed: " . $conn->connect_error
    ]);
    exit();
}

// Clear all items from user's cart
$stmt = $conn->prepare("DELETE FROM cart WHERE email = ?");
if (!$stmt) {
    echo json_encode([
        "status" => "error", 
        "message" => "Failed to prepare statement: " . $conn->error
    ]);
    exit();
}

$stmt->bind_param("s", $user_email);

if ($stmt->execute()) {
    $affected_rows = $stmt->affected_rows;
    echo json_encode([
        "status" => "success", 
        "message" => "Cart cleared successfully",
        "user_email" => $user_email,
        "cleared_items" => $affected_rows
    ]);
} else {
    echo json_encode([
        "status" => "error", 
        "message" => "Failed to clear cart: " . $stmt->error
    ]);
}

$stmt->close();
$conn->close();
?>