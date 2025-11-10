<?php
$required_role = 'admin'; 
include("session_protect.php");
include("db.php");

if (!isset($_SESSION['admin_id'])) {
    header("Location: adminlogin.php");
    exit();
}

$admin_id = intval($_SESSION['admin_id']);
$error = "";
$success = "";

// Handle profile picture upload
if (isset($_POST['update_picture'])) {
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === 0) {
        $uploadDir = 'uploads/admin_photos/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

        $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
        $filename = 'admin_' . $admin_id . '_' . time() . '.' . $ext;
        $target = $uploadDir . $filename;

        if (move_uploaded_file($_FILES['photo']['tmp_name'], $target)) {
            $stmt = $conn->prepare("UPDATE user_profile SET photo_path = ? WHERE user_id = ?");
            $stmt->bind_param("si", $target, $admin_id);
            $stmt->execute();
            $stmt->close();
            $success = "Profile picture updated successfully.";
        } else {
            $error = "Failed to upload image.";
        }
    } else {
        $error = "Please choose a valid image.";
    }
}

// Handle update of metrics (age, height, weight, goal)
if (isset($_POST['update_metrics'])) {
    $new_height = floatval($_POST['height_cm']);
    $new_weight = floatval($_POST['weight_kg']);
    $new_age = intval($_POST['age']);
    $new_goal = mysqli_real_escape_string($conn, $_POST['goal']);

    // Fetch current profile
    $profile_check = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM user_profile WHERE user_id = $admin_id"));
    $gender = $profile_check['gender'];
    $activity = $profile_check['activity_level'];

    // BMR calculation
    if ($gender == 'male') {
        $bmr = 10 * $new_weight + 6.25 * $new_height - 5 * $new_age + 5;
    } elseif ($gender == 'female') {
        $bmr = 10 * $new_weight + 6.25 * $new_height - 5 * $new_age - 161;
    } else {
        $bmr = 10 * $new_weight + 6.25 * $new_height - 5 * $new_age;
    }

    // Activity multiplier
    $multipliers = ['sedentary'=>1.2, 'light'=>1.375, 'moderate'=>1.55, 'active'=>1.725];
    $calorie_goal = round($bmr * ($multipliers[$activity] ?? 1.2));
    $protein_goal = round($new_weight * 2);

    // Update DB
    $stmt = $conn->prepare("UPDATE user_profile SET height_cm=?, weight_kg=?, age=?, goal=?, calorie_goal=?, protein_goal=? WHERE user_id=?");
    $stmt->bind_param("ddisdii", $new_height, $new_weight, $new_age, $new_goal, $calorie_goal, $protein_goal, $admin_id);
    if ($stmt->execute()) {
        $success = "Profile updated successfully!";
    } else {
        $error = "Failed to update profile.";
    }
    $stmt->close();

    // Refresh profile
    $profile = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM user_profile WHERE user_id = $admin_id LIMIT 1"));
}

// Handle password change
if (isset($_POST['change_password'])) {
    $current = $_POST['current_password'];
    $new = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];

    $fetch = mysqli_fetch_assoc(mysqli_query($conn, "SELECT password FROM users WHERE id = $admin_id"));

    if (!password_verify($current, $fetch['password'])) {
        $error = "Current password is incorrect.";
    } elseif ($new !== $confirm) {
        $error = "New passwords do not match.";
    } elseif (strlen($new) < 6) {
        $error = "Password should be at least 6 characters.";
    } else {
        $hash = password_hash($new, PASSWORD_DEFAULT);
        mysqli_query($conn, "UPDATE users SET password = '$hash' WHERE id = $admin_id");
        $success = "Password changed successfully.";
    }
}

// Handle account deletion (optional for admins)
if (isset($_POST['delete_account'])) {
    mysqli_query($conn, "DELETE FROM users WHERE id = $admin_id");
    mysqli_query($conn, "DELETE FROM user_profile WHERE user_id = $admin_id");

    session_destroy();
    header("Location: adminregister.php");
    exit();
}

// Fetch profile if not already refreshed
if (!isset($profile)) {
    $profile = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM user_profile WHERE user_id = $admin_id LIMIT 1"));
}

// Fetch user info
$user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id=$admin_id LIMIT 1"));

// Page title
$page_title = "Admin Profile - FitTrack";

ob_start();
?>

<style>
:root {
    --primary: #6366f1;
    --primary-dark: #4f46e5;
    --success: #10b981;
    --warning: #f59e0b;
    --danger: #ef4444;
    --light-bg: #f8fafc;
    --dark-text: #1e293b;
    --gray-text: #64748b;
    --border-color: #e2e8f0;
}

.profile-container {
    max-width: 1000px;
    margin: 0 auto;
    padding: 1.5rem;
}

.profile-header {
    background: linear-gradient(135deg, var(--primary), var(--primary-dark));
    color: white;
    border-radius: 16px;
    padding: 2rem;
    margin-bottom: 2rem;
    position: relative;
    overflow: hidden;
    box-shadow: 0 10px 30px rgba(99, 102, 241, 0.2);
}

.profile-header::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -10%;
    width: 300px;
    height: 300px;
    background: radial-gradient(circle, rgba(255, 255, 255, 0.15) 0%, transparent 70%);
    border-radius: 50%;
}

.profile-content {
    position: relative;
    z-index: 2;
}

.profile-title {
    font-size: 2rem;
    font-weight: 700;
    margin-bottom: 0.5rem;
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.profile-subtitle {
    opacity: 0.9;
    margin-bottom: 1.5rem;
}

.profile-card {
    background: white;
    border-radius: 16px;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
    padding: 2rem;
    margin-bottom: 2rem;
    border: 1px solid var(--border-color);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.profile-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
}

.card-title {
    font-size: 1.25rem;
    font-weight: 600;
    color: var(--dark-text);
    margin-bottom: 1.5rem;
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding-bottom: 0.75rem;
    border-bottom: 2px solid var(--border-color);
}

.profile-picture-container {
    text-align: center;
    margin-bottom: 2rem;
}

.profile-picture {
    width: 150px;
    height: 150px;
    object-fit: cover;
    border-radius: 50%;
    border: 4px solid white;
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    transition: all 0.3s ease;
}

.profile-picture:hover {
    transform: scale(1.05);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
}

.profile-info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.info-item {
    background: var(--light-bg);
    padding: 1.25rem;
    border-radius: 12px;
    text-align: center;
}

.info-label {
    font-size: 0.875rem;
    color: var(--gray-text);
    margin-bottom: 0.5rem;
    font-weight: 500;
}

.info-value {
    font-size: 1.25rem;
    font-weight: 700;
    color: var(--dark-text);
}

.info-unit {
    font-size: 0.875rem;
    color: var(--gray-text);
    margin-left: 0.25rem;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
}

.form-group {
    margin-bottom: 1rem;
}

.form-label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: 500;
    color: var(--dark-text);
}

.form-control {
    width: 100%;
    padding: 0.75rem 1rem;
    border: 1px solid var(--border-color);
    border-radius: 8px;
    font-size: 1rem;
    transition: all 0.3s ease;
}

.form-control:focus {
    outline: none;
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
}

.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    padding: 0.75rem 1.5rem;
    border-radius: 8px;
    font-weight: 600;
    font-size: 0.95rem;
    cursor: pointer;
    transition: all 0.3s ease;
    border: none;
    text-decoration: none;
}

.btn-primary {
    background: linear-gradient(135deg, var(--primary), var(--primary-dark));
    color: white;
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(99, 102, 241, 0.3);
}

.btn-success {
    background: linear-gradient(135deg, var(--success), #059669);
    color: white;
}

.btn-success:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(16, 185, 129, 0.3);
}

.btn-warning {
    background: linear-gradient(135deg, var(--warning), #d97706);
    color: white;
}

.btn-warning:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(245, 158, 11, 0.3);
}

.btn-danger {
    background: linear-gradient(135deg, var(--danger), #dc2626);
    color: white;
}

.btn-danger:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(239, 68, 68, 0.3);
}

.alert {
    padding: 1rem 1.5rem;
    border-radius: 12px;
    margin-bottom: 1.5rem;
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.alert-success {
    background: linear-gradient(135deg, #dcfce7, #bbf7d0);
    color: #166534;
    border: 1px solid #86efac;
}

.alert-danger {
    background: linear-gradient(135deg, #fee2e2, #fecaca);
    color: #991b1b;
    border: 1px solid #fca5a5;
}

.file-upload {
    position: relative;
    display: inline-block;
    width: 100%;
}

.file-upload-label {
    display: block;
    padding: 0.75rem 1rem;
    background: var(--light-bg);
    border: 1px dashed var(--border-color);
    border-radius: 8px;
    text-align: center;
    cursor: pointer;
    transition: all 0.3s ease;
}

.file-upload-label:hover {
    border-color: var(--primary);
    background: rgba(99, 102, 241, 0.05);
}

.file-upload-input {
    position: absolute;
    left: 0;
    top: 0;
    opacity: 0;
    width: 100%;
    height: 100%;
    cursor: pointer;
}

.password-toggle {
    position: relative;
}

.password-toggle-icon {
    position: absolute;
    right: 1rem;
    top: 50%;
    transform: translateY(-50%);
    cursor: pointer;
    color: var(--gray-text);
}

.delete-section {
    background: linear-gradient(135deg, #fef2f2, #fee2e2);
    border: 1px solid #fecaca;
    border-radius: 12px;
    padding: 1.5rem;
    text-align: center;
}

.delete-warning {
    color: #991b1b;
    margin-bottom: 1rem;
    font-weight: 500;
}

@media (max-width: 768px) {
    .profile-container {
        padding: 1rem;
    }
    
    .profile-header {
        padding: 1.5rem;
    }
    
    .profile-title {
        font-size: 1.5rem;
    }
    
    .profile-info-grid {
        grid-template-columns: 1fr;
    }
    
    .form-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="profile-container">
    <!-- Header Section -->
    <div class="profile-header">
        <div class="profile-content">
            <h1 class="profile-title">
                <i class="bi bi-person-gear"></i>
                Admin Profile
            </h1>
            <p class="profile-subtitle">Manage your account settings and personal information</p>
        </div>
    </div>

    <!-- Alerts -->
    <?php if ($error): ?>
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-circle-fill"></i>
            <?= $error ?>
        </div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success">
            <i class="bi bi-check-circle-fill"></i>
            <?= $success ?>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Left Column - Profile Info -->
        <div class="col-md-4">
            <div class="profile-card">
                <div class="profile-picture-container">
                    <img src="<?= (!empty($profile['photo_path']) && file_exists($profile['photo_path']) ? $profile['photo_path'] : 'assets/default_user.png') ?>" 
                         class="profile-picture" alt="Profile Picture">
                    
                    <div class="mt-3">
                        <form method="POST" enctype="multipart/form-data">
                            <div class="file-upload">
                                <label class="file-upload-label">
                                    <i class="bi bi-cloud-arrow-up"></i>
                                    Change Photo
                                </label>
                                <input type="file" name="photo" class="file-upload-input" accept="image/*" required>
                            </div>
                            <button type="submit" name="update_picture" class="btn btn-primary mt-2 w-100">
                                <i class="bi bi-upload"></i> Upload
                            </button>
                        </form>
                    </div>
                </div>

                <h5 class="text-center mb-3"><?= htmlspecialchars($profile['full_name'] ?? $user['name']) ?></h5>
                <p class="text-center text-muted mb-4"><?= htmlspecialchars($user['email']) ?></p>

                <div class="profile-info-grid">
                    <div class="info-item">
                        <div class="info-label">Age</div>
                        <div class="info-value"><?= $profile['age'] ?><span class="info-unit">yrs</span></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Height</div>
                        <div class="info-value"><?= $profile['height_cm'] ?><span class="info-unit">cm</span></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Weight</div>
                        <div class="info-value"><?= $profile['weight_kg'] ?><span class="info-unit">kg</span></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Goal</div>
                        <div class="info-value"><?= ucfirst(str_replace("_", " ", $profile['goal'])) ?></div>
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-label">Calorie Goal</div>
                    <div class="info-value"><?= $profile['calorie_goal'] ?><span class="info-unit">kcal</span></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Protein Goal</div>
                    <div class="info-value"><?= $profile['protein_goal'] ?><span class="info-unit">g</span></div>
                </div>
            </div>
        </div>

        <!-- Right Column - Forms -->
        <div class="col-md-8">
            <!-- Update Metrics Form -->
            <div class="profile-card">
                <h3 class="card-title">
                    <i class="bi bi-sliders"></i>
                    Update Profile Metrics
                </h3>
                
                <form method="POST">
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">Age</label>
                            <input type="number" name="age" class="form-control" min="18" max="100" value="<?= $profile['age'] ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Height (cm)</label>
                            <input type="number" name="height_cm" class="form-control" step="0.1" value="<?= $profile['height_cm'] ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Weight (kg)</label>
                            <input type="number" name="weight_kg" class="form-control" step="0.1" value="<?= $profile['weight_kg'] ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Goal</label>
                            <select name="goal" class="form-control" required>
                                <option value="fat_loss" <?= $profile['goal'] == 'fat_loss' ? 'selected' : '' ?>>Fat Loss</option>
                                <option value="muscle_gain" <?= $profile['goal'] == 'muscle_gain' ? 'selected' : '' ?>>Muscle Gain</option>
                                <option value="maintenance" <?= $profile['goal'] == 'maintenance' ? 'selected' : '' ?>>Maintenance</option>
                            </select>
                        </div>
                    </div>
                    <button type="submit" name="update_metrics" class="btn btn-success mt-2">
                        <i class="bi bi-check-lg"></i> Update Profile
                    </button>
                </form>
            </div>

            <!-- Change Password Form -->
            <div class="profile-card">
                <h3 class="card-title">
                    <i class="bi bi-shield-lock"></i>
                    Change Password
                </h3>
                
                <form method="POST">
                    <div class="form-group">
                        <label class="form-label">Current Password</label>
                        <div class="password-toggle">
                            <input type="password" name="current_password" class="form-control" placeholder="Enter current password" required>
                            <i class="bi bi-eye-slash password-toggle-icon" id="toggleCurrentPassword"></i>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">New Password</label>
                        <div class="password-toggle">
                            <input type="password" name="new_password" class="form-control" placeholder="Enter new password" required>
                            <i class="bi bi-eye-slash password-toggle-icon" id="toggleNewPassword"></i>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Confirm New Password</label>
                        <div class="password-toggle">
                            <input type="password" name="confirm_password" class="form-control" placeholder="Confirm new password" required>
                            <i class="bi bi-eye-slash password-toggle-icon" id="toggleConfirmPassword"></i>
                        </div>
                    </div>
                    <button type="submit" name="change_password" class="btn btn-warning">
                        <i class="bi bi-key"></i> Change Password
                    </button>
                </form>
            </div>

            <!-- Delete Account Section -->
            <div class="profile-card delete-section">
                <h3 class="card-title text-danger">
                    <i class="bi bi-exclamation-triangle"></i>
                    Danger Zone
                </h3>
                
                <p class="delete-warning">
                    Once you delete your account, there is no going back. Please be certain.
                </p>
                
                <form method="POST" onsubmit="return confirm('Are you sure you want to delete your account? This action cannot be undone.');">
                    <button type="submit" name="delete_account" class="btn btn-danger">
                        <i class="bi bi-trash3"></i> Delete My Account
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Password visibility toggle
document.addEventListener('DOMContentLoaded', function() {
    // Toggle for current password
    const toggleCurrentPassword = document.getElementById('toggleCurrentPassword');
    const currentPasswordField = document.querySelector('input[name="current_password"]');
    
    toggleCurrentPassword.addEventListener('click', function() {
        const type = currentPasswordField.getAttribute('type') === 'password' ? 'text' : 'password';
        currentPasswordField.setAttribute('type', type);
        this.classList.toggle('bi-eye');
        this.classList.toggle('bi-eye-slash');
    });
    
    // Toggle for new password
    const toggleNewPassword = document.getElementById('toggleNewPassword');
    const newPasswordField = document.querySelector('input[name="new_password"]');
    
    toggleNewPassword.addEventListener('click', function() {
        const type = newPasswordField.getAttribute('type') === 'password' ? 'text' : 'password';
        newPasswordField.setAttribute('type', type);
        this.classList.toggle('bi-eye');
        this.classList.toggle('bi-eye-slash');
    });
    
    // Toggle for confirm password
    const toggleConfirmPassword = document.getElementById('toggleConfirmPassword');
    const confirmPasswordField = document.querySelector('input[name="confirm_password"]');
    
    toggleConfirmPassword.addEventListener('click', function() {
        const type = confirmPasswordField.getAttribute('type') === 'password' ? 'text' : 'password';
        confirmPasswordField.setAttribute('type', type);
        this.classList.toggle('bi-eye');
        this.classList.toggle('bi-eye-slash');
    });
    
    // File upload preview
    const fileUpload = document.querySelector('.file-upload-input');
    const profilePicture = document.querySelector('.profile-picture');
    
    fileUpload.addEventListener('change', function(e) {
        if (this.files && this.files[0]) {
            const reader = new FileReader();
            
            reader.onload = function(e) {
                profilePicture.src = e.target.result;
            }
            
            reader.readAsDataURL(this.files[0]);
        }
    });
});
</script>

<?php
$page_content = ob_get_clean();
include("adminlayout.php");
?>