<?php
$required_role = 'coach';
include("session_protect.php");
include("db.php");

if (!isset($_SESSION['coach_id'])) {
    header("Location: login.php");
    exit();
}

$coach_id = $_SESSION['coach_id'];
$coach_name = $_SESSION['user_name'] ?? 'Coach';

if (!isset($_GET['user_id'])) {
    die("User ID not provided.");
}

$user_id = intval($_GET['user_id']);

// Get user name
$user_result = mysqli_query($conn, "SELECT name FROM users WHERE id = $user_id");
if (mysqli_num_rows($user_result) === 0) {
    die("User not found.");
}
$user = mysqli_fetch_assoc($user_result);
$user_name = $user['name'];

// Get active plan
$plan_stmt = $conn->prepare("SELECT id FROM user_plans WHERE coach_id = ? AND user_id = ? AND status = 'active' LIMIT 1");
$plan_stmt->bind_param("ii", $coach_id, $user_id);
$plan_stmt->execute();
$plan_result = $plan_stmt->get_result();

if ($plan_result->num_rows === 0) {
    die("❌ No active plan found between you and user $user_name.");
}
$plan = $plan_result->fetch_assoc();
$plan_id = $plan['id'];

// Handle message sending
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $message = !empty($_POST['message']) ? htmlspecialchars(trim($_POST['message'])) : '';
    $file_path = null;

    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/messages/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $file_tmp = $_FILES['image']['tmp_name'];
        $file_name = basename($_FILES['image']['name']);
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];

        if (in_array($file_ext, $allowed)) {
            $new_name = uniqid("chatimg_") . "." . $file_ext;
            $file_path = $upload_dir . $new_name;
            move_uploaded_file($file_tmp, $file_path);
        }
    }

    if ($message || $file_path) {
        $insert_stmt = $conn->prepare("INSERT INTO messages (plan_id, sender_id, receiver_id, message, file_path) VALUES (?, ?, ?, ?, ?)");
        $insert_stmt->bind_param("iiiss", $plan_id, $coach_id, $user_id, $message, $file_path);
        $insert_stmt->execute();
        
        // Refresh to show the new message
        header("Location: coach_view_chat.php?user_id=" . $user_id);
        exit();
    }
}

// Fetch messages
$msg_stmt = $conn->prepare("SELECT * FROM messages WHERE plan_id = ? ORDER BY sent_at ASC");
$msg_stmt->bind_param("i", $plan_id);
$msg_stmt->execute();
$msg_result = $msg_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat with <?php echo htmlspecialchars($user_name); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #4361ee;
            --secondary: #3a0ca3;
            --light: #f8f9fa;
            --dark: #212529;
            --success: #4cc9f0;
            --coach-msg: #4361ee;
            --user-msg: #3a0ca3;
            --coach-bg: #e8f4ff;
            --user-bg: #f0e8ff;
            --border-radius: 12px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #121212 0%, #2d2d2d 100%);
            color: var(--light);
            min-height: 100vh;
            padding: 0;
        }

        .chat-container {
            max-width: 1000px;
            margin: 0 auto;
            background-color: rgba(30, 30, 30, 0.9);
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .chat-header {
            background: linear-gradient(to right, var(--primary), var(--secondary));
            padding: 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(to right, var(--success), var(--primary));
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            font-weight: bold;
            color: white;
        }

        .user-details h2 {
            font-size: 1.4rem;
            margin-bottom: 5px;
        }

        .user-details p {
            font-size: 0.9rem;
            opacity: 0.8;
        }

        .back-btn {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 50px;
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
        }

        .back-btn:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        .chat-box {
            flex: 1;
            padding: 20px;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 15px;
            background: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 40 40"><rect width="40" height="40" fill="rgba(30,30,30,1)"/><path d="M0 20 L40 20 M20 0 L20 40" stroke="rgba(50,50,50,0.5)" stroke-width="0.5"/></svg>');
        }

        .message {
            display: flex;
            flex-direction: column;
            max-width: 70%;
        }

        .message.coach {
            align-self: flex-end;
        }

        .message.user {
            align-self: flex-start;
        }

        .message-bubble {
            padding: 15px;
            border-radius: var(--border-radius);
            position: relative;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .message.coach .message-bubble {
            background: var(--coach-bg);
            color: var(--dark);
            border-bottom-right-radius: 5px;
        }

        .message.user .message-bubble {
            background: var(--user-bg);
            color: var(--dark);
            border-bottom-left-radius: 5px;
        }

        .message-content {
            margin-bottom: 5px;
            line-height: 1.5;
        }

        .chat-image {
            margin-top: 10px;
            max-width: 250px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
            transition: transform 0.3s;
        }

        .chat-image:hover {
            transform: scale(1.02);
        }

        .timestamp {
            font-size: 0.7rem;
            opacity: 0.7;
            margin-top: 5px;
            align-self: flex-end;
        }

        .message.user .timestamp {
            align-self: flex-start;
        }

        .chat-input-container {
            padding: 20px;
            background: rgba(35, 35, 35, 0.95);
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }

        .chat-form {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .input-group {
            display: flex;
            gap: 10px;
        }

        .message-input {
            flex: 1;
            padding: 15px;
            border-radius: 50px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            background: rgba(50, 50, 50, 0.8);
            color: white;
            font-size: 1rem;
            outline: none;
            transition: all 0.3s;
        }

        .message-input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 2px rgba(67, 97, 238, 0.3);
        }

        .file-upload {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .file-label {
            background: var(--secondary);
            color: white;
            padding: 12px 20px;
            border-radius: 50px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }

        .file-label:hover {
            background: #2d0a8a;
        }

        .file-input {
            display: none;
        }

        .send-btn {
            background: var(--primary);
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 50px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }

        .send-btn:hover {
            background: #3251d4;
        }

        .file-preview {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px;
            background: rgba(50, 50, 50, 0.5);
            border-radius: 8px;
            margin-top: 5px;
        }

        .file-preview img {
            max-width: 40px;
            border-radius: 5px;
        }

        .remove-file {
            background: #ff4757;
            color: white;
            border: none;
            width: 25px;
            height: 25px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }

        /* Scrollbar styling */
        .chat-box::-webkit-scrollbar {
            width: 8px;
        }

        .chat-box::-webkit-scrollbar-track {
            background: rgba(50, 50, 50, 0.5);
            border-radius: 10px;
        }

        .chat-box::-webkit-scrollbar-thumb {
            background: var(--primary);
            border-radius: 10px;
        }

        .chat-box::-webkit-scrollbar-thumb:hover {
            background: var(--secondary);
        }

        /* Responsive design */
        @media (max-width: 768px) {
            .chat-container {
                border-radius: 0;
                height: 100vh;
            }
            
            .message {
                max-width: 85%;
            }
            
            .input-group {
                flex-direction: column;
            }
            
            .file-upload {
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="chat-container">
        <div class="chat-header">
            <div class="user-info">
                <div class="avatar"><?php echo strtoupper(substr($user_name, 0, 1)); ?></div>
                <div class="user-details">
                    <h2><?php echo htmlspecialchars($user_name); ?></h2>
                    <p>Active Plan: #<?php echo $plan_id; ?></p>
                </div>
            </div>
            <a href="coachdashboard.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>

        <div class="chat-box" id="chatBox">
            <?php while ($msg = mysqli_fetch_assoc($msg_result)): ?>
                <div class="message <?php echo $msg['sender_id'] == $coach_id ? 'coach' : 'user'; ?>">
                    <div class="message-bubble">
                        <div class="message-content">
                            <?php echo htmlspecialchars($msg['message']); ?>
                            
                            <?php if (!empty($msg['file_path']) && file_exists($msg['file_path'])): ?>
                                <a href="<?php echo $msg['file_path']; ?>" target="_blank">
                                    <img src="<?php echo $msg['file_path']; ?>" class="chat-image" alt="Chat Image">
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="timestamp">
                        <?php 
                        $sent_time = strtotime($msg['sent_at']);
                        echo date('M j, g:i A', $sent_time); 
                        ?>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>

        <div class="chat-input-container">
            <form method="POST" enctype="multipart/form-data" class="chat-form" id="chatForm">
                <div class="input-group">
                    <input type="text" name="message" class="message-input" placeholder="Type your message..." autocomplete="off">
                    <div class="file-upload">
                        <label for="imageInput" class="file-label">
                            <i class="fas fa-image"></i> Image
                        </label>
                        <input type="file" name="image" id="imageInput" class="file-input" accept="image/*">
                    </div>
                    <button type="submit" class="send-btn">
                        <i class="fas fa-paper-plane"></i> Send
                    </button>
                </div>
                <div id="filePreview" class="file-preview" style="display: none;">
                    <img id="previewImage" src="" alt="Preview">
                    <span id="fileName"></span>
                    <button type="button" class="remove-file" id="removeFile">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Scroll to bottom of chat
        const chatBox = document.getElementById('chatBox');
        chatBox.scrollTop = chatBox.scrollHeight;
        
        // File upload preview
        const imageInput = document.getElementById('imageInput');
        const filePreview = document.getElementById('filePreview');
        const previewImage = document.getElementById('previewImage');
        const fileName = document.getElementById('fileName');
        const removeFile = document.getElementById('removeFile');
        
        imageInput.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                const file = this.files[0];
                
                // Check if file is an image
                if (file.type.match('image.*')) {
                    const reader = new FileReader();
                    
                    reader.onload = function(e) {
                        previewImage.src = e.target.result;
                        fileName.textContent = file.name;
                        filePreview.style.display = 'flex';
                    }
                    
                    reader.readAsDataURL(file);
                } else {
                    alert('Please select an image file (jpg, jpeg, png, gif)');
                    this.value = '';
                }
            }
        });
        
        removeFile.addEventListener('click', function() {
            imageInput.value = '';
            filePreview.style.display = 'none';
        });
        
        // Auto focus on message input
        document.querySelector('.message-input').focus();
    </script>
</body>
</html>