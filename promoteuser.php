<?php
session_start();
include("db.php");

if (!isset($_SESSION['admin_id']) || !isset($_GET['id'])) {
    header("Location: adminlogin.php");
    exit();
}

$user_id = intval($_GET['id']);
mysqli_query($conn, "UPDATE users SET role='admin' WHERE id=$user_id");

header("Location: admindashboard.php");
exit();
