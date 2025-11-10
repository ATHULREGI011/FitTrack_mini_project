<?php
$required_role = 'user'; // Set the required role
include("session_protect.php"); // Handles session_start and role checking
include("db.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = intval($_SESSION['user_id']);

// Helper function: delete from table only if it exists
function safe_delete($conn, $table, $user_id_col = 'user_id', $user_id_val) {
    $res = $conn->query("SHOW TABLES LIKE '$table'");
    if ($res && $res->num_rows > 0) {
        $conn->query("DELETE FROM $table WHERE $user_id_col = $user_id_val");
    }
}

// If user confirms deletion via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_delete'])) {

    // Delete from child tables
    safe_delete($conn, 'payments', 'user_id', $user_id);
    safe_delete($conn, 'user_profile', 'user_id', $user_id);
    safe_delete($conn, 'workouts', 'user_id', $user_id);
    safe_delete($conn, 'meals', 'user_id', $user_id);
    safe_delete($conn, 'reminders', 'user_id', $user_id);
    safe_delete($conn, 'progress_logs', 'user_id', $user_id);
    safe_delete($conn, 'transformations', 'user_id', $user_id);
    safe_delete($conn, 'assigned_workouts', 'user_id', $user_id);
    safe_delete($conn, 'assigned_diets', 'user_id', $user_id); // safe check
    safe_delete($conn, 'user_plans', 'user_id', $user_id);
    safe_delete($conn, 'subscribed_coaches', 'user_id', $user_id);

    // Delete from assigned diet normalized tables
    safe_delete($conn, 'assigned_diet_items', 'plan_id', $user_id); // optional, depends on your design
    safe_delete($conn, 'assigned_diet_plans', 'user_id', $user_id);

    // Delete from assigned workout normalized tables
    safe_delete($conn, 'assigned_workout_items', 'plan_id', $user_id); // optional, depends on your design
    safe_delete($conn, 'assigned_workout_plans', 'user_id', $user_id);

    // Finally delete user
    $conn->query("DELETE FROM users WHERE id = $user_id");

    // Destroy session
    session_destroy();
    header("Location: register.php");
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Delete Account - FitTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5">
    <div class="alert alert-danger text-center p-4 shadow-sm">
        <h4 class="mb-3">⚠️ Confirm Account Deletion</h4>
        <p>Are you sure you want to permanently delete your account?</p>
        <form method="POST">
            <button type="submit" name="confirm_delete" class="btn btn-danger">Yes, Delete My Account</button>
            <a href="user_profile.php" class="btn btn-secondary ms-2">Cancel</a>
        </form>
    </div>
</div>
</body>
</html>
