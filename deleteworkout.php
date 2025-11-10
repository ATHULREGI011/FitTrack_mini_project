<?php
session_start();
include("db.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$id = $_GET['id'];
$user_id = $_SESSION['user_id'];

$delete = "DELETE FROM workouts WHERE id='$id' AND user_id='$user_id'";
if (mysqli_query($conn, $delete)) {
    header("Location: dashboard.php");
} else {
    echo "❌ Error deleting workout: " . mysqli_error($conn);
}
?>
