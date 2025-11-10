<?php
session_start();
include("db.php");

// Ensure only admins can access
if (!isset($_SESSION['admin_id'])) {
    header("Location: adminlogin.php");
    exit();
}

// Get the coach ID
if (isset($_GET['id'])) {
    $coach_id = intval($_GET['id']);

    // Check if this user is actually a coach
    $res = mysqli_query($conn, "SELECT role FROM users WHERE id = $coach_id");
    $user = mysqli_fetch_assoc($res);

    if ($user && $user['role'] === 'coach') {
        // Demote to user
        mysqli_query($conn, "UPDATE users SET role = 'user' WHERE id = $coach_id");
        $_SESSION['message'] = "✅ Coach has been demoted to user.";
    } else {
        $_SESSION['message'] = "❌ Invalid user or not a coach.";
    }
} else {
    $_SESSION['message'] = "❌ No ID specified.";
}

header("Location: admindashboard.php");
exit();
