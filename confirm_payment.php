<?php

include("session_protect.php");
include("db.php"); // ✅ Ensure DB connection is included

if (!isset($_SESSION['user_id'], $_SESSION['payment_id'])) {
    header("Location: login.php");
    exit();
}

$payment_id = $_SESSION['payment_id'];
$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['payment_proof'])) {
    $file = $_FILES['payment_proof'];

    $target_dir = "uploads/payments/";
    if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $filename = uniqid("proof_") . "." . $ext;
    $target_path = $target_dir . $filename;

    if (in_array($ext, ['jpg', 'jpeg', 'png']) && move_uploaded_file($file['tmp_name'], $target_path)) {
        // Update payment status and proof
        $stmt = $conn->prepare("UPDATE payments SET payment_status='pending_verification', payment_proof_path=? WHERE id=? AND user_id=?");
        $stmt->bind_param("sii", $target_path, $payment_id, $user_id);
        $stmt->execute();

        echo "<script>alert('Payment proof submitted! Awaiting admin verification.'); window.location.href='dashboard.php';</script>";
    } else {
        echo "<script>alert('Upload failed. Please try a valid image format.'); window.history.back();</script>";
    }
}
?>
