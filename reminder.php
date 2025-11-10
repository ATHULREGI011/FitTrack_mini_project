<?php
$required_role = 'user'; // Set the required role
include("session_protect.php"); // Handles session_start and role checking
include("db.php");



// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Handle new reminder submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['reminder_text'])) {
    $text = mysqli_real_escape_string($conn, $_POST['reminder_text']);
    $time = $_POST['reminder_time'];
    $user_id = $_SESSION['user_id'];

    $query = "INSERT INTO reminders (user_id, reminder_text, reminder_time, status) VALUES ('$user_id', '$text', '$time', 'Pending')";
    mysqli_query($conn, $query);
}

// Fetch reminders
$user_id = $_SESSION['user_id'];
$result = mysqli_query($conn, "SELECT * FROM reminders WHERE user_id = '$user_id' ORDER BY reminder_time ASC");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Reminders - FitTrack</title>
</head>
<body>
    <h2>Reminders</h2>
    <form method="POST">
        <input type="text" name="reminder_text" placeholder="Reminder..." required>
        <input type="datetime-local" name="reminder_time" required>
        <button type="submit">Add Reminder</button>
    </form>

    <h3>Upcoming Reminders</h3>
    <table border="1" cellpadding="10">
        <tr>
            <th>Text</th>
            <th>Time</th>
            <th>Status</th>
            <th>Actions</th>
        </tr>
        <?php while ($row = mysqli_fetch_assoc($result)): ?>
            <tr>
                <td><?php echo htmlspecialchars($row['reminder_text']); ?></td>
                <td><?php echo htmlspecialchars($row['reminder_time']); ?></td>
                <td><?php echo htmlspecialchars($row['status']); ?></td>
                <td>
                    <?php if ($row['status'] == 'Pending'): ?>
                        <a href="markdone.php?id=<?php echo $row['id']; ?>">✅ Done</a>
                    <?php endif; ?>
                    | <a href="deletedone.php?id=<?php echo $row['id']; ?>">🗑 Delete</a>
                </td>
            </tr>
        <?php endwhile; ?>
    </table>

    <br><a href="dashboard.php">⬅ Back to Dashboard</a>
</body>
</html>

