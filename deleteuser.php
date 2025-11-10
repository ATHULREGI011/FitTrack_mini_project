<?php
session_start();
include("db.php");

// Only admin allowed
if (!isset($_SESSION['admin_id']) || !isset($_GET['id'])) {
    header("Location: adminlogin.php");
    exit();
}

$user_id = intval($_GET['id']);

// Delete related data first
mysqli_query($conn, "DELETE FROM workouts WHERE user_id = $user_id");
mysqli_query($conn, "DELETE FROM meals WHERE user_id = $user_id");
mysqli_query($conn, "DELETE FROM reminders WHERE user_id = $user_id");

// Then delete user
mysqli_query($conn, "DELETE FROM users WHERE id = $user_id");

header("Location: admindashboard.php");
exit();
?>
