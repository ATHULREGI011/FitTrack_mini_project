<?php
include("session_protect.php");
include("db.php");

$action = $_GET['action'] ?? ($_POST['action'] ?? '');

if ($action === 'fetch_messages') {
    $plan_id = intval($_GET['plan_id']);
    $stmt = $conn->prepare("SELECT * FROM messages WHERE plan_id = ? ORDER BY sent_at ASC");
    $stmt->bind_param("i", $plan_id);
    $stmt->execute();
    $result = $stmt->get_result();

    $messages = [];
    while ($row = $result->fetch_assoc()) {
        $messages[] = $row;
    }

    echo json_encode($messages);
    exit;
}

if ($action === 'typing') {
    $plan_id = intval($_POST['plan_id']);
    $user_id = $_SESSION['user_id'];
    $is_typing = $_POST['typing'] === 'true' ? 1 : 0;

    mysqli_query($conn, "INSERT INTO typing_status (plan_id, user_id, is_typing) 
        VALUES ($plan_id, $user_id, $is_typing) 
        ON DUPLICATE KEY UPDATE is_typing = $is_typing, updated_at = CURRENT_TIMESTAMP");

    exit;
}

if ($action === 'send_message') {
    $user_id = $_SESSION['user_id'];
    $plan_id = intval($_POST['plan_id']);
    $message = trim($_POST['message'] ?? '');
    $file_path = null;

    // Upload file if exists
    if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/chat/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }

        $filename = basename($_FILES['file']['name']);
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'docx', 'xlsx'];

        if (in_array($ext, $allowed)) {
            $new_filename = uniqid() . '.' . $ext;
            $file_path = $upload_dir . $new_filename;
            move_uploaded_file($_FILES['file']['tmp_name'], $file_path);
        }
    }

    // Get coach_id from user_plans
    $coach_q = $conn->prepare("SELECT coach_id FROM user_plans WHERE id = ?");
    $coach_q->bind_param("i", $plan_id);
    $coach_q->execute();
    $coach_res = $coach_q->get_result();
    $coach_data = $coach_res->fetch_assoc();
    $coach_id = $coach_data['coach_id'];

    // Set receiver
    $receiver_id = $coach_id;

    // Insert message
    $stmt = $conn->prepare("INSERT INTO messages (plan_id, sender_id, receiver_id, message, file_path, sent_at, status) 
                            VALUES (?, ?, ?, ?, ?, NOW(), 'delivered')");
    $stmt->bind_param("iiiss", $plan_id, $user_id, $receiver_id, $message, $file_path);
    $stmt->execute();

    echo 'success';
    exit;
}
?>
