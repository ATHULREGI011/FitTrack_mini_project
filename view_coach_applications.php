<?php
$required_role = 'admin';
include("session_protect.php");
include("db.php"); // ✅ Ensure DB connection is included

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

if (isset($_GET['approve'])) {
    $id = (int)$_GET['approve'];
    mysqli_query($conn, "UPDATE coach_applications SET status='approved' WHERE id=$id");
}
if (isset($_GET['reject'])) {
    $id = (int)$_GET['reject'];
    mysqli_query($conn, "UPDATE coach_applications SET status='rejected' WHERE id=$id");
}

$result = mysqli_query($conn, "SELECT * FROM coach_applications ORDER BY applied_at DESC");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Coach Applications - Admin</title>
</head>
<body>
    <h2>📑 Coach Applications</h2>
    <table border="1" cellpadding="10">
        <tr>
            <th>Name</th><th>Email</th><th>Phone</th><th>Experience</th>
            <th>Certifications</th><th>About</th><th>Photo</th><th>Certificate</th><th>Status</th><th>Actions</th>
        </tr>
        <?php while ($row = mysqli_fetch_assoc($result)): ?>
        <tr>
            <td><?= $row['name'] ?></td>
            <td><?= $row['email'] ?></td>
            <td><?= $row['phone'] ?></td>
            <td><?= $row['experience_years'] ?> yrs</td>
            <td><?= nl2br($row['certifications']) ?></td>
            <td><?= nl2br($row['about']) ?></td>
            <td><img src="<?= $row['photo'] ?>" width="60"></td>
            <td><a href="<?= $row['certificate_file'] ?>" target="_blank">📎 View</a></td>
            <td><?= ucfirst($row['status']) ?></td>
            <td>
                <?php if ($row['status'] == 'pending'): ?>
                    <a href="?approve=<?= $row['id'] ?>">✅ Approve</a><br>
                    <a href="?reject=<?= $row['id'] ?>">❌ Reject</a>
                <?php else: ?>
                    <i>No action</i>
                <?php endif; ?>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>
</body>
</html>
