<?php
$required_role = 'user';
include("session_protect.php");
include("db.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$userId = $_SESSION['user_id'];
$userName = $_SESSION['user_name'] ?? 'User';

$uploadAllowed = true;
$message = "";

// 1. Check if last upload was within 7 days
$lastUpload = $conn->query("SELECT uploaded_at FROM transformations WHERE user_id = $userId ORDER BY uploaded_at DESC LIMIT 1");
if ($lastUpload && $row = $lastUpload->fetch_assoc()) {
    $lastDate = strtotime($row['uploaded_at']);
    $now = time();
    $daysPassed = floor(($now - $lastDate) / (60 * 60 * 24));
    if ($daysPassed < 7) {
        $uploadAllowed = false;
        $message = "⚠️ You can upload only once every 7 days. Please wait " . (7 - $daysPassed) . " more day(s).";
    }
}

// 2. Handle delete request
if (isset($_GET['delete'])) {
    $deleteId = intval($_GET['delete']);
    $check = $conn->query("SELECT * FROM transformations WHERE id = $deleteId AND user_id = $userId");
    if ($check && $data = $check->fetch_assoc()) {
        if (file_exists($data['image_path'])) unlink($data['image_path']);
        $conn->query("DELETE FROM transformations WHERE id = $deleteId");
        header("Location: transformation.php");
        exit();
    }
}

// 3. Handle new submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['image']) && isset($_POST['days']) && $uploadAllowed) {
    $days = intval($_POST['days']);
    $image = $_FILES['image']['name'];
    $tmp_name = $_FILES['image']['tmp_name'];

    $uploadDir = 'uploads/';
    $imagePath = $uploadDir . time() . '_' . basename($image);
    move_uploaded_file($tmp_name, $imagePath);

    $stmt = $conn->prepare("INSERT INTO transformations (user_id, image_path, days) VALUES (?, ?, ?)");
    $stmt->bind_param("isi", $userId, $imagePath, $days);
    $stmt->execute();
    header("Location: transformation.php");
    exit();
}

// 4. Fetch transformations
$result = $conn->query("SELECT * FROM transformations WHERE user_id = $userId ORDER BY uploaded_at DESC");

// ================== PAGE CONTENT ==================
ob_start();
?>
    <style>
        body {
            background-color: #121212;
            color: #e0e0e0;
        }

        main {
            background-color: #121212;
            color: #e0e0e0;
            min-height: 100vh;
        }

        .form-label, h2, h4 {
            color: #4dd0e1;
        }

        .form-control {
            background-color: #1e1e1e;
            color: #fff;
            border: 1px solid #555;
        }

        .form-control:focus {
            border-color: #4dd0e1;
            box-shadow: 0 0 0 0.2rem rgba(77, 208, 225, 0.25);
        }

        .btn-primary {
            background-color: #00acc1;
            border: none;
        }

        .btn-primary:hover {
            background-color: #26c6da;
            box-shadow: 0 0 10px #26c6da;
        }

        .btn-danger {
            background-color: #e53935;
        }

        .btn-danger:hover {
            background-color: #ef5350;
            box-shadow: 0 0 10px #ef5350;
        }

        .card {
            background-color: #1e1e1e;
            border: 1px solid #333;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .card:hover {
            transform: scale(1.02);
            box-shadow: 0 0 10px rgba(77, 208, 225, 0.2);
        }

        .card-text.text-secondary {
            color: #b0bec5;
        }

        .alert-warning, .alert-info {
            background-color: #2c2c2c;
            color: #ffcc80;
            border: 1px solid #444;
        }

        .card-img-top {
            border-bottom: 1px solid #333;
        }
    </style>

    <h2 class="mb-4">📸 Submit Your Transformation</h2>

    <?php if (!$uploadAllowed): ?>
        <div class="alert alert-warning"><?= $message ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="card p-4 shadow-sm mb-4">
        <div class="mb-3">
            <label for="days" class="form-label">Number of Days in Transformation</label>
            <input type="number" name="days" id="days" class="form-control" required>
        </div>
        <div class="mb-3">
            <label for="image" class="form-label">Upload Transformation Image</label>
            <input type="file" name="image" id="image" class="form-control" accept="image/*" required>
        </div>
        <button type="submit" class="btn btn-primary" <?= !$uploadAllowed ? 'disabled' : '' ?>>Submit for Review</button>
    </form>

    <h4 class="mb-3">🕓 Your Previous Submissions</h4>
    <?php if ($result && $result->num_rows > 0): ?>
        <div class="row">
            <?php while ($row = $result->fetch_assoc()): ?>
                <div class="col-md-6 mb-4">
                    <div class="card shadow-sm">
                        <img src="<?= htmlspecialchars($row['image_path']) ?>" class="card-img-top" alt="Transformation">
                        <div class="card-body">
                            <p class="card-text"><strong>Days:</strong> <?= $row['days'] ?></p>
                            <p class="card-text text-secondary">
                                <?= $row['status_message'] ?? '⏳ Pending admin review...' ?>
                            </p>
                            <a href="?delete=<?= $row['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this transformation?')">
                                🗑 Delete
                            </a>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="alert alert-info">No submissions yet.</div>
    <?php endif; ?>
<?php
$page_content = ob_get_clean();

// Use layout.php
include("layout.php");
?>