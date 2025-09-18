<?php
session_start();

// Logout logic (triggered by ?logout=1 in the URL)
if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit();
}

if (!isset($_SESSION["username"])) {
    header("location:login.php");
    exit();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title></title>
</head>
<body>
<h1>THIS IS ADMIN HOME PAGE</h1><?php echo $_SESSION["username"] ?>
<br>
<a href="adminhome.php?logout=1">Logout</a>
</body>
</html>
<?php
header("Location: ex.html");
?>