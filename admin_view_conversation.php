<?php
$required_role = 'admin';
include("session_protect.php");
include("db.php"); // ✅ Ensure DB connection is included

// Restrict to admins only
if (!isset($_SESSION['admin_id'])) {
    header("Location: adminlogin.php");
    exit();
}

// Validate query params
if (!isset($_GET['uid1']) || !isset($_GET['uid2'])) {
    echo "❌ Missing user IDs.";
    exit();
}

$uid1 = (int)$_GET['uid1'];
$uid2 = (int)$_GET['uid2'];

// Fetch user names
$user1 = mysqli_fetch_assoc(mysqli_query($conn, "SELECT name, role FROM users WHERE id = $uid1"));
$user2 = mysqli_fetch_assoc(mysqli_query($conn, "SELECT name, role FROM users WHERE id = $uid2"));

if (!$user1 || !$user2) {
    echo "❌ Invalid user IDs.";
    exit();
}

// Fetch messages between the two users
$messages = mysqli_query($conn, "
    SELECT * FROM messages
    WHERE (sender_id = $uid1 AND receiver_id = $uid2)
       OR (sender_id = $uid2 AND receiver_id = $uid1)
    ORDER BY timestamp ASC
");
?>

<!DOCTYPE html>
<html>
<head>
    <title>View Conversation - Admin</title>
    <style>
        body {
            font-family: Arial;
            background: #f1f1f1;
            padding: 20px;
        }
        .chat-container {
            background: white;
            padding: 20px;
            max-width: 700px;
            margin: auto;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .msg {
            padding: 10px;
            margin: 10px 0;
            border-radius: 6px;
        }
        .user {
            background: #d1ecf1;
            border-left: 5px solid #0c5460;
        }
        .coach {
            background: #d4edda;
            border-left: 5px solid #155724;
        }
        .meta {
            font-size: 0.9rem;
            color: #555;
            margin-bottom: 5px;
        }
        h2 {
            text-align: center;
            color: #333;
        }
    </style>
</head>
<body>

<div class="chat-container">
    <h2>🗨️ Chat Between "<?php echo $user1['name']; ?>" (<?php echo $user1['role']; ?>) & "<?php echo $user2['name']; ?>" (<?php echo $user2['role']; ?>)</h2>

    <?php if (mysqli_num_rows($messages) == 0): ?>
        <p>No messages exchanged yet.</p>
    <?php else: ?>
        <?php while ($msg = mysqli_fetch_assoc($messages)): 
            $sender = ($msg['sender_id'] == $uid1) ? $user1 : $user2;
            $role_class = ($sender['role'] == 'coach') ? 'coach' : 'user';
        ?>
            <div class="msg <?php echo $role_class; ?>">
                <div class="meta"><strong><?php echo $sender['name']; ?> (<?php echo $sender['role']; ?>)</strong> at <?php echo $msg['timestamp']; ?></div>
                <div><?php echo nl2br(htmlspecialchars($msg['message'])); ?></div>
            </div>
        <?php endwhile; ?>
    <?php endif; ?>
</div>

</body>
</html>
