<?php
session_start();
include("db.php");

// Check if user is logged in and id is provided
if (!isset($_SESSION['user_id']) || !isset($_GET['id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$reminder_id = intval($_GET['id']);

// Update reminder status to Done, but only for reminders belonging to logged in user
$query = "UPDATE reminders SET status = 'Done' WHERE id = $reminder_id AND user_id = $user_id";
mysqli_query($conn, $query);

header("Location: reminder.php");
exit();
?>
