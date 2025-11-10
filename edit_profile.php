<?php
include("session_protect.php");
include("db.php"); // ✅ Ensure DB connection is included

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $gender = $_POST['gender'];
    $age = intval($_POST['age']);
    $height_cm = floatval($_POST['height_cm']);
    $weight_kg = floatval($_POST['weight_kg']);
    $activity_level = $_POST['activity_level'];
    $body_type = mysqli_real_escape_string($conn, $_POST['body_type']);
    $goal = mysqli_real_escape_string($conn, $_POST['goal']);
    $calorie_goal = floatval($_POST['calorie_goal']);
    $protein_goal = floatval($_POST['protein_goal']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);

    // Check if profile exists
    $check = mysqli_query($conn, "SELECT * FROM user_profile WHERE user_id = $user_id");
    if (mysqli_num_rows($check) > 0) {
        // Update
        $update = mysqli_query($conn, "UPDATE user_profile SET 
            full_name='$full_name', gender='$gender', age=$age, height_cm=$height_cm,
            weight_kg=$weight_kg, activity_level='$activity_level', body_type='$body_type',
            goal='$goal', calorie_goal=$calorie_goal, protein_goal=$protein_goal, address='$address'
            WHERE user_id = $user_id");
    } else {
        // Insert
        $insert = mysqli_query($conn, "INSERT INTO user_profile 
            (user_id, full_name, gender, age, height_cm, weight_kg, activity_level, body_type, goal, calorie_goal, protein_goal, address) VALUES
            ($user_id, '$full_name', '$gender', $age, $height_cm, $weight_kg, '$activity_level', '$body_type', '$goal', $calorie_goal, $protein_goal, '$address')");
    }

    header("Location: user_profile.php");
    exit();
}

// Pre-fill form
$profile = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM user_profile WHERE user_id = $user_id"));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Profile</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-5">
    <h2>Edit Profile</h2>
    <form method="POST">
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label">Full Name</label><input type="text" name="full_name" class="form-control" value="<?= $profile['full_name'] ?? '' ?>" required></div>
            <div class="col-md-6"><label class="form-label">Gender</label>
                <select name="gender" class="form-select">
                    <option value="male" <?= ($profile['gender'] ?? '') === 'male' ? 'selected' : '' ?>>Male</option>
                    <option value="female" <?= ($profile['gender'] ?? '') === 'female' ? 'selected' : '' ?>>Female</option>
                    <option value="other" <?= ($profile['gender'] ?? '') === 'other' ? 'selected' : '' ?>>Other</option>
                </select>
            </div>
            <div class="col-md-4"><label class="form-label">Age</label><input type="number" name="age" class="form-control" value="<?= $profile['age'] ?? '' ?>"></div>
            <div class="col-md-4"><label class="form-label">Height (cm)</label><input type="text" name="height_cm" class="form-control" value="<?= $profile['height_cm'] ?? '' ?>"></div>
            <div class="col-md-4"><label class="form-label">Weight (kg)</label><input type="text" name="weight_kg" class="form-control" value="<?= $profile['weight_kg'] ?? '' ?>"></div>
            <div class="col-md-6"><label class="form-label">Activity Level</label>
                <select name="activity_level" class="form-select">
                    <?php
                    $levels = ['sedentary', 'light', 'moderate', 'active'];
                    foreach ($levels as $lvl) {
                        $selected = ($profile['activity_level'] ?? '') === $lvl ? 'selected' : '';
                        echo "<option value='$lvl' $selected>" . ucfirst($lvl) . "</option>";
                    }
                    ?>
                </select>
            </div>
            <div class="col-md-6"><label class="form-label">Body Type</label><input type="text" name="body_type" class="form-control" value="<?= $profile['body_type'] ?? '' ?>"></div>
            <div class="col-md-6"><label class="form-label">Goal</label><input type="text" name="goal" class="form-control" value="<?= $profile['goal'] ?? '' ?>"></div>
            <div class="col-md-3"><label class="form-label">Calorie Goal</label><input type="text" name="calorie_goal" class="form-control" value="<?= $profile['calorie_goal'] ?? '' ?>"></div>
            <div class="col-md-3"><label class="form-label">Protein Goal</label><input type="text" name="protein_goal" class="form-control" value="<?= $profile['protein_goal'] ?? '' ?>"></div>
            <div class="col-md-12"><label class="form-label">Address</label><textarea name="address" class="form-control"><?= $profile['address'] ?? '' ?></textarea></div>
        </div>
        <div class="mt-4">
            <button type="submit" class="btn btn-primary">💾 Save</button>
            <a href="user_profile.php" class="btn btn-secondary">↩ Back</a>
        </div>
    </form>
</div>
</body>
</html>
