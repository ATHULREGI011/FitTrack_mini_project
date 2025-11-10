<?php
$required_role = 'user';
include("session_protect.php");
include("db.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$coach_id = $_SESSION['selected_coach_id'] ?? null;
$duration = $_SESSION['selected_duration'] ?? null;

if (!$coach_id || !$duration) {
    header("Location: choose_coach.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_FILES['screenshot'])) {
    $target_dir = "screenshots/";
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    $file_name = "pay_" . time() . "_" . basename($_FILES["screenshot"]["name"]);
    $target_file = $target_dir . $file_name;

if (move_uploaded_file($_FILES["screenshot"]["tmp_name"], $target_file)) {
    $amount = $_SESSION['calculated_amount'];

    $sql = "INSERT INTO payments (user_id, coach_id, duration, amount, payment_proof_path, payment_status, assigned_status)
            VALUES ($user_id, $coach_id, $duration, $amount, '$target_file', 'pending_verification', 'not_assigned')";

    mysqli_query($conn, $sql);

    unset($_SESSION['selected_coach_id'], $_SESSION['selected_duration'], $_SESSION['calculated_amount']);
    header("Location: user_subscriptions.php");
    exit();
} else {
    $error = "Failed to upload file.";
}

}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Upload Payment Screenshot</title>
    <link rel="stylesheet" href="dashboard.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<?php include("header.php"); ?>
<div class="container-fluid">
    <div class="row">
        <?php include("sidebar.php"); ?>
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 mt-4">
            <div class="container">
                <h2 class="mb-4">💳 Upload Payment Screenshot</h2>
                <div class="card p-4 shadow">
                    <p>Please make your payment using the following method and upload the payment confirmation screenshot.</p>
                    <ul>
                        <li><strong>UPI ID:</strong> <code>fittrack@upi</code></li>
                        <li><strong>Account:</strong> 1234567890 / HDFC Bank</li>
                        <li><strong>QR Code:</strong> <img src="assets/qr.png" width="120" alt="QR"></li>
                    </ul>

                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger"><?= $error ?></div>
                    <?php endif; ?>

                    <form method="POST" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label for="screenshot" class="form-label">Upload Screenshot</label>
                            <input type="file" class="form-control" name="screenshot" id="screenshot" required>
                        </div>
                        <button type="submit" class="btn btn-success">📤 Submit Payment Proof</button>
                    </form>
                </div>
            </div>
        </main>
    </div>
</div>

</body>
</html>
