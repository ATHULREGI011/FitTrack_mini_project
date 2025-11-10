<?php
include("session_protect.php");
include("db.php"); // ✅ Ensure DB connection is included

// Check if coach is logged in
if (!isset($_SESSION['coach_id']) || !isset($_GET['id'])) {
    header("Location: login.php");
    exit();
}

$log_id = intval($_GET['id']);

// Handle comment submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $comment = mysqli_real_escape_string($conn, $_POST['coach_comment']);
    mysqli_query($conn, "UPDATE progress_logs SET coach_comment = '$comment' WHERE id = $log_id");
    header("Location: view_user_progress.php?id=" . intval($_POST['user_id']));
    exit();
}

// Get progress log details
$result = mysqli_query($conn, "SELECT * FROM progress_logs WHERE id = $log_id");
$log = mysqli_fetch_assoc($result);
?>

<h2>🗒 Add Coach Comment</h2>
<form method="POST">
    <input type="hidden" name="user_id" value="<?php echo $log['user_id']; ?>">
    <textarea name="coach_comment" rows="5" cols="50" required><?php echo htmlspecialchars($log['coach_comment']); ?></textarea><br><br>
    <button type="submit">💬 Submit Comment</button>
</form>
