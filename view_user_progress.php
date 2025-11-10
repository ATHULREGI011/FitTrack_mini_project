<?php
$allowed_roles = ['coach', 'user'];
include("session_protect.php");
include("db.php");

// Allow only coach or user to access
if (!isset($_SESSION['user_id']) && !isset($_SESSION['coach_id'])) {
    header("Location: login.php");
    exit();
}

// Determine whose progress is being viewed
$view_user_id = isset($_GET['id']) ? intval($_GET['id']) : ($_SESSION['user_id'] ?? null);
if (!$view_user_id) {
    echo "❌ User ID missing.";
    exit();
}

// Fetch progress logs
$query = mysqli_query($conn, "
    SELECT * FROM progress_logs 
    WHERE user_id = '$view_user_id' 
    ORDER BY log_date DESC
");
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>View Progress</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<?php
// Include appropriate headers and sidebars
if (isset($_SESSION['coach_id'])) {
    include("coachheader.php");
    include("coachsidebar.php");
} elseif (isset($_SESSION['user_id'])) {
    include("userheader.php");
    include("sidebar.php");
}
?>

<div class="container-fluid">
    <div class="row">
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 mt-4">
            <h4 class="mb-4">📈 Progress Logs</h4>

            <?php if (mysqli_num_rows($query) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-bordered align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Date</th>
                                <th>Weight (kg)</th>
                                <th>Waist (cm)</th>
                                <th>Chest (cm)</th>
                                <th>Arms (cm)</th>
                                <th>Thighs (cm)</th>
                                <th>Image</th>
                                <th>Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = mysqli_fetch_assoc($query)): ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['log_date']) ?></td>
                                    <td><?= htmlspecialchars($row['weight']) ?></td>
                                    <td><?= htmlspecialchars($row['waist']) ?></td>
                                    <td><?= htmlspecialchars($row['chest']) ?></td>
                                    <td><?= $row['arms'] !== null ? htmlspecialchars($row['arms']) : '—' ?></td>
                                    <td><?= $row['thighs'] !== null ? htmlspecialchars($row['thighs']) : '—' ?></td>
                                    <td>
                                        <?php if (!empty($row['image_path']) && file_exists($row['image_path'])): ?>
                                            <img src="<?= $row['image_path'] ?>" alt="Progress Image" width="80" height="80">
                                        <?php else: ?>
                                            No image
                                        <?php endif; ?>
                                    </td>
                                    <td><?= nl2br(htmlspecialchars($row['notes'])) ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="alert alert-info">No progress logs available.</div>
            <?php endif; ?>

            <a href="<?= isset($_SESSION['coach_id']) ? 'coachdashboard.php' : 'dashboard.php'; ?>" class="btn btn-outline-secondary mt-3">⬅ Back</a>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
