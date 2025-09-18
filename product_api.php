<?php
$host = "localhost"; 
$user = "root"; 
$pass = ""; 
$db = "mpro";  

$conn = new mysqli($host, $user, $pass, $db); 
header('Content-Type: application/json');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

if ($conn->connect_error) {     
    http_response_code(500);     
    echo json_encode(['success' => false, 'error' => "Connection failed: " . $conn->connect_error]);     
    exit; 
}  

$action = $_GET['action'] ?? '';  

if ($action === 'read') {
    // Check if specific ID is requested for editing
    if (isset($_GET['id'])) {
        $id = intval($_GET['id']);
        $stmt = $conn->prepare("SELECT * FROM product WHERE prod_id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $rows = [];
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
        echo json_encode(['success' => true, 'products' => $rows]);
    } else {
        // Get all products
        $result = $conn->query("SELECT * FROM product ORDER BY prod_id DESC");
        if (!$result) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => $conn->error]);
            exit;
        }
        $rows = [];
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
        echo json_encode(['success' => true, 'products' => $rows]);
    }
    exit; 
}  

if ($action === 'create') {
    // Validate required fields
    $required_fields = ['prod_name', 'price', 'description', 'cat_id', 'stock_qty'];
    foreach ($required_fields as $field) {
        if (!isset($_POST[$field]) || empty($_POST[$field])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => "Field '$field' is required"]);
            exit;
        }
    }

    $imageName = '';
    if (!empty($_FILES['imageFile']['name'])) {
        $imageName = basename($_FILES['imageFile']['name']);
        $targetDir = __DIR__ . "/images/";
        
        // Create images directory if it doesn't exist
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }
        
        $targetPath = $targetDir . $imageName;
        if (!move_uploaded_file($_FILES['imageFile']['tmp_name'], $targetPath)) {
            echo json_encode(['success' => false, 'error' => 'Failed to upload image']);
            exit;
        }
    } else {
        $imageName = $_POST['image'] ?? '';
    }

    $stmt = $conn->prepare("INSERT INTO product (prod_name, price, description, cat_id, stock_qty, image) VALUES (?, ?, ?, ?, ?, ?)");
    if (!$stmt) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => $conn->error]);
        exit;
    }
    
    $stmt->bind_param("sdsdis", $_POST['prod_name'], $_POST['price'], $_POST['description'], $_POST['cat_id'], $_POST['stock_qty'], $imageName);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Product added successfully', 'id' => $conn->insert_id]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => $stmt->error]);
    }
    $stmt->close();
    exit; 
}  

if ($action === 'update') {
    // Validate required fields
    if (!isset($_POST['prod_id']) || empty($_POST['prod_id'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Product ID is required for update']);
        exit;
    }

    $required_fields = ['prod_name', 'price', 'description', 'cat_id', 'stock_qty'];
    foreach ($required_fields as $field) {
        if (!isset($_POST[$field]) || $_POST[$field] === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => "Field '$field' is required"]);
            exit;
        }
    }

    $imageName = $_POST['image'] ?? '';
    if (!empty($_FILES['imageFile']['name'])) {
        $imageName = basename($_FILES['imageFile']['name']);
        $targetDir = __DIR__ . "/images/";
        
        // Create images directory if it doesn't exist
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }
        
        $targetPath = $targetDir . $imageName;
        if (!move_uploaded_file($_FILES['imageFile']['tmp_name'], $targetPath)) {
            echo json_encode(['success' => false, 'error' => 'Failed to upload image']);
            exit;
        }
    }

    $stmt = $conn->prepare("UPDATE product SET prod_name=?, price=?, description=?, cat_id=?, stock_qty=?, image=? WHERE prod_id=?");
    if (!$stmt) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => $conn->error]);
        exit;
    }
    
    $stmt->bind_param("sdsdisi", $_POST['prod_name'], $_POST['price'], $_POST['description'], $_POST['cat_id'], $_POST['stock_qty'], $imageName, $_POST['prod_id']);
    
    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            echo json_encode(['success' => true, 'message' => 'Product updated successfully']);
        } else {
            echo json_encode(['success' => false, 'error' => 'No product found with the given ID or no changes made']);
        }
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => $stmt->error]);
    }
    $stmt->close();
    exit; 
}  

if ($action === 'delete') {
    if (!isset($_GET['id']) || empty($_GET['id'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Product ID is required']);
        exit;
    }
    
    $id = intval($_GET['id']);
    
    // First check if product exists
    $checkStmt = $conn->prepare("SELECT image FROM product WHERE prod_id = ?");
    $checkStmt->bind_param("i", $id);
    $checkStmt->execute();
    $result = $checkStmt->get_result();
    
    if ($result->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Product not found']);
        exit;
    }
    
    $row = $result->fetch_assoc();
    $imageName = $row['image'];
    $checkStmt->close();
    
    // Delete the product
    $stmt = $conn->prepare("DELETE FROM product WHERE prod_id = ?");
    if (!$stmt) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => $conn->error]);
        exit;
    }
    
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            // Delete associated image file if exists
            if (!empty($imageName) && file_exists(__DIR__ . "/images/" . $imageName)) {
                unlink(__DIR__ . "/images/" . $imageName);
            }
            echo json_encode(['success' => true, 'message' => 'Product deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'error' => 'No product found with the given ID']);
        }
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => $stmt->error]);
    }
    $stmt->close();
    exit; 
}

// Invalid action
http_response_code(400);
echo json_encode(['success' => false, 'error' => 'Invalid action specified']);

$conn->close();
?>