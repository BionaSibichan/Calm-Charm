<?php
$host = 'localhost';
$user = 'root';
$pass = '';
$db = 'mpro';

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
  die("Connection failed: " . $conn->connect_error);
}

$action = $_GET['action'] ?? '';

if ($action == 'read') {
  $result = $conn->query("SELECT * FROM contact ORDER BY date_received DESC");
  $queries = [];
  while ($row = $result->fetch_assoc()) {
    $queries[] = $row;
  }
  echo json_encode($queries);
}

if ($action == 'mark_read' && isset($_GET['id'])) {
  $id = intval($_GET['id']);
  $conn->query("UPDATE contact SET status = 'read' WHERE cont_id = $id");
  echo "success";
}

$conn->close();
?>
