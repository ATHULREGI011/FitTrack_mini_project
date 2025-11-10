<?php
include("session_protect.php");
include("db.php"); // ✅ Ensure DB connection is included

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$result = mysqli_query($conn, "SELECT * FROM coach_applications WHERE user_id = $user_id ORDER BY applied_at DESC LIMIT 1");
$app = mysqli_fetch_assoc($result);
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Coach Application Status</title>
</head>
<body>
    <h2>📝 Your Coach Application</h2>

    <?php if ($app): ?>
        <p><strong>Status:</strong> 
            <?php
            $status = $app['status'];
            echo $status === 'approved' ? "✅ Approved" :
                 ($status === 'rejected' ? "❌ Rejected" : "⏳ Pending");
            ?>
        </p>
        <p><strong>Applied on:</strong> <?php echo $app['applied_at']; ?></p>
    <?php else: ?>
        <p>You have not applied yet.</p>
    <?php endif; ?>
</body>
</html>
