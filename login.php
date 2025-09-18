<?php
$host = "localhost";
$user = "root";
$password = "";
$db = "mpro";
session_start();
$data = mysqli_connect($host, $user, $password, $db);
if ($data == false) {
    die("Connection error");
}
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    // Check admin table first
    $sql = "SELECT * FROM admin WHERE email=?";
    $stmt = $data->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();

    if ($row && password_verify($password, $row['password'])) {
        $_SESSION['admin'] = $email;
        header("Location: admindashboard.html");
        exit();
    }

    // If not admin, check users table
    $sql = "SELECT * FROM users WHERE email=?";
    $stmt = $data->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    // After successful login, add this line:
if ($row && password_verify($password, $row['password'])) {
    // In your login.php file, after successful authentication:
session_start();
 // Make sure this line exists
    $_SESSION['user'] = $email;
    // Add JavaScript to store email in localStorage
    echo "<script>localStorage.setItem('currentUser', '$email');</script>";
    header("Location: home.html?email=" . urlencode($email));
    exit();
}

    // If neither, show error
    echo "Invalid username or password";
}
?>