<?php
$required_role = 'user'; // Set the required role
include("session_protect.php"); // Handles session_start and role checking
include("db.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = intval($_SESSION['user_id']);
$error = "";
$success = "";

// Handle profile picture upload
if (isset($_POST['update_picture'])) {
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === 0) {
        $uploadDir = 'uploads/profile_photos/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

        $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
        $filename = 'user_' . $user_id . '_' . time() . '.' . $ext;
        $target = $uploadDir . $filename;

        if (move_uploaded_file($_FILES['photo']['tmp_name'], $target)) {
            $stmt = $conn->prepare("UPDATE user_profile SET photo_path = ? WHERE user_id = ?");
            $stmt->bind_param("si", $target, $user_id);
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

// Handle update of height, weight, age, and goal
if (isset($_POST['update_metrics'])) {
    $new_height = floatval($_POST['height_cm']);
    $new_weight = floatval($_POST['weight_kg']);
    $new_age = intval($_POST['age']);
    $new_goal = mysqli_real_escape_string($conn, $_POST['goal']);

    // Get gender and activity level
    $profile_check = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM user_profile WHERE user_id = $user_id"));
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
    $stmt->bind_param("ddisdii", $new_height, $new_weight, $new_age, $new_goal, $calorie_goal, $protein_goal, $user_id);
    if ($stmt->execute()) {
        $success = "Profile updated successfully!";
    } else {
        $error = "Failed to update profile.";
    }
    $stmt->close();

    // Re-fetch updated profile immediately
    $profile = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM user_profile WHERE user_id = $user_id LIMIT 1"));
}

// Handle password change
if (isset($_POST['change_password'])) {
    $current = $_POST['current_password'];
    $new = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];

    $fetch = mysqli_fetch_assoc(mysqli_query($conn, "SELECT password FROM users WHERE id = $user_id"));

    if (!password_verify($current, $fetch['password'])) {
        $error = "Current password is incorrect.";
    } elseif ($new !== $confirm) {
        $error = "New passwords do not match.";
    } elseif (strlen($new) < 6) {
        $error = "Password should be at least 6 characters.";
    } else {
        $hash = password_hash($new, PASSWORD_DEFAULT);
        mysqli_query($conn, "UPDATE users SET password = '$hash' WHERE id = $user_id");
        $success = "Password changed successfully.";
    }
}

// Handle account deletion
if (isset($_POST['delete_account'])) {
    mysqli_query($conn, "DELETE FROM users WHERE id = $user_id");
    mysqli_query($conn, "DELETE FROM user_profile WHERE user_id = $user_id");
    mysqli_query($conn, "DELETE FROM workouts WHERE user_id = $user_id");

    session_destroy();
    header("Location: register.php");
    exit();
}

// Fetch profile only if not already refreshed
if (!isset($profile)) {
    $profile = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM user_profile WHERE user_id = $user_id LIMIT 1"));
}

// Set page title and content for layout
$page_title = "User Profile - FitTrack";
ob_start();
?>

<style>
    :root {
        --primary-gradient: linear-gradient(135deg, #e65c00 0%, #F9A826 100%);
        --secondary-gradient: linear-gradient(135deg, #434343 0%, #000000 100%);
        --accent-gradient: linear-gradient(135deg, #ff7e5f 0%, #feb47b 100%);
        --dark-bg: #0f0f0f;
        --card-bg: #1a1a1a;
        --text-primary: #e2e8f0;
        --text-secondary: #94a3b8;
        --border-color: rgba(255, 165, 0, 0.2);
        --glass-bg: rgba(255, 255, 255, 0.1);
        --shadow-lg: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        --success-gradient: linear-gradient(135deg, #10b981 0%, #059669 100%);
        --warning-gradient: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        --danger-gradient: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        --info-gradient: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
    }

    .profile-wrapper {
        min-height: calc(100vh - 80px);
        background: var(--dark-bg);
        position: relative;
        padding: 2rem 0;
    }

    .profile-wrapper::before {
        content: '';
        position: absolute;
        inset: 0;
        background: 
            radial-gradient(circle at 25% 25%, rgba(230, 92, 0, 0.06) 0%, transparent 50%),
            radial-gradient(circle at 75% 75%, rgba(249, 168, 38, 0.04) 0%, transparent 50%);
        z-index: -1;
    }

    .page-header {
        text-align: center;
        margin-bottom: 3rem;
    }

    .page-title {
        font-size: 2.5rem;
        font-weight: 800;
        background: var(--primary-gradient);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        margin-bottom: 0.5rem;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 1rem;
    }

    .page-title i {
        font-size: 2.2rem;
        background: var(--primary-gradient);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }

    .profile-card {
        background: var(--card-bg);
        border: 1px solid var(--border-color);
        border-radius: 24px;
        padding: 2.5rem;
        margin-bottom: 2rem;
        backdrop-filter: blur(20px);
        box-shadow: var(--shadow-lg);
        position: relative;
        overflow: hidden;
        transition: all 0.3s ease;
    }

    .profile-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: var(--primary-gradient);
        border-radius: 24px 24px 0 0;
    }

    .profile-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 35px 60px -12px rgba(0, 0, 0, 0.3);
    }

    .profile-header {
        text-align: center;
        margin-bottom: 2rem;
        position: relative;
    }

    .profile-picture-container {
        position: relative;
        display: inline-block;
        margin-bottom: 1.5rem;
    }

    .profile-picture {
        width: 150px;
        height: 150px;
        border-radius: 50%;
        object-fit: cover;
        border: 4px solid #F9A826;
        box-shadow: 0 0 20px rgba(249, 168, 38, 0.3);
        transition: all 0.3s ease;
    }

    .profile-picture:hover {
        transform: scale(1.05);
        box-shadow: 0 0 30px rgba(249, 168, 38, 0.5);
    }

    .profile-name {
        font-size: 2rem;
        font-weight: 700;
        color: var(--text-primary);
        margin-bottom: 0.5rem;
    }

    .profile-address {
        color: var(--text-secondary);
        font-size: 1rem;
        margin-bottom: 1.5rem;
    }

    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }

    .stat-card {
        background: rgba(255, 255, 255, 0.05);
        border: 1px solid var(--border-color);
        border-radius: 16px;
        padding: 1.5rem;
        text-align: center;
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
    }

    .stat-card:hover {
        background: rgba(249, 168, 38, 0.1);
        border-color: rgba(249, 168, 38, 0.3);
        transform: translateY(-2px);
    }

    .stat-icon {
        font-size: 2rem;
        color: #F9A826;
        margin-bottom: 0.5rem;
    }

    .stat-label {
        font-size: 0.9rem;
        color: var(--text-secondary);
        margin-bottom: 0.25rem;
        text-transform: uppercase;
        font-weight: 600;
        letter-spacing: 0.5px;
    }

    .stat-value {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--text-primary);
    }

    .section-card {
        background: var(--card-bg);
        border: 1px solid var(--border-color);
        border-radius: 20px;
        padding: 2rem;
        margin-bottom: 2rem;
        backdrop-filter: blur(20px);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        transition: all 0.3s ease;
    }

    .section-card:hover {
        transform: translateY(-2px);
        box-shadow: var(--shadow-lg);
    }

    .section-title {
        font-size: 1.4rem;
        font-weight: 700;
        color: var(--text-primary);
        margin-bottom: 1.5rem;
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding-bottom: 0.75rem;
        border-bottom: 2px solid var(--border-color);
    }

    .section-title i {
        color: #F9A826;
        font-size: 1.2rem;
    }

    .form-group {
        margin-bottom: 1.5rem;
        position: relative;
    }

    .form-label {
        display: block;
        margin-bottom: 0.5rem;
        font-weight: 600;
        color: var(--text-primary);
        font-size: 0.95rem;
    }

    .form-control, .form-select {
        background: rgba(255, 255, 255, 0.08);
        border: 2px solid var(--border-color);
        border-radius: 12px;
        color: #ffffff !important;
        padding: 0.875rem 1.125rem;
        font-size: 1rem;
        font-weight: 500;
        transition: all 0.3s ease;
        width: 100%;
        backdrop-filter: blur(10px);
    }

    .form-control::placeholder {
        color: #94a3b8 !important;
        opacity: 0.9;
    }

    .form-control:focus, .form-select:focus {
        outline: none;
        border-color: #F9A826;
        background: rgba(249, 168, 38, 0.12);
        color: #ffffff !important;
        box-shadow: 0 0 0 3px rgba(249, 168, 38, 0.2);
        transform: translateY(-1px);
    }

    .form-select option {
        background-color: #1a1a1a;
        color: #ffffff;
        padding: 0.5rem;
    }

    .btn {
        border: none;
        border-radius: 12px;
        font-weight: 600;
        padding: 0.75rem 1.5rem;
        transition: all 0.3s ease;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        text-decoration: none;
    }

    .btn-primary {
        background: var(--primary-gradient);
        color: white;
    }

    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(230, 92, 0, 0.4);
        color: white;
    }

    .btn-success {
        background: var(--success-gradient);
        color: white;
    }

    .btn-success:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(16, 185, 129, 0.4);
        color: white;
    }

    .btn-warning {
        background: var(--warning-gradient);
        color: white;
    }

    .btn-warning:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(245, 158, 11, 0.4);
        color: white;
    }

    .btn-danger {
        background: var(--danger-gradient);
        color: white;
    }

    .btn-danger:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(239, 68, 68, 0.4);
        color: white;
    }

    .btn-sm {
        padding: 0.5rem 1rem;
        font-size: 0.9rem;
    }

    .alert {
        border: none;
        border-radius: 12px;
        padding: 1.25rem 1.5rem;
        margin-bottom: 2rem;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 0.75rem;
        backdrop-filter: blur(10px);
    }

    .alert-success {
        background: rgba(16, 185, 129, 0.15);
        color: #34d399;
        border: 1px solid rgba(16, 185, 129, 0.3);
    }

    .alert-danger {
        background: rgba(239, 68, 68, 0.15);
        color: #f87171;
        border: 1px solid rgba(239, 68, 68, 0.3);
    }

    .picture-upload-section {
        background: rgba(255, 255, 255, 0.03);
        border-radius: 16px;
        padding: 2rem;
        text-align: center;
        border: 1px solid var(--border-color);
    }

    .upload-instructions {
        color: var(--text-secondary);
        font-size: 0.9rem;
        margin-bottom: 1rem;
    }

    .danger-zone {
        background: rgba(239, 68, 68, 0.1);
        border: 2px solid rgba(239, 68, 68, 0.2);
        border-radius: 16px;
        padding: 2rem;
        margin-top: 2rem;
    }

    .danger-title {
        color: #ef4444;
        font-size: 1.2rem;
        font-weight: 700;
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .danger-warning {
        color: var(--text-secondary);
        font-size: 0.9rem;
        margin-bottom: 1.5rem;
        line-height: 1.6;
    }

    @media (max-width: 768px) {
        .page-title {
            font-size: 2rem;
            flex-direction: column;
            gap: 0.5rem;
        }

        .profile-card {
            padding: 1.5rem;
        }

        .section-card {
            padding: 1.5rem;
        }

        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
        }

        .profile-picture {
            width: 120px;
            height: 120px;
        }
    }
</style>


<div class="profile-wrapper">
    <div class="container">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-title">
                <i class="bi bi-person-circle"></i>
                Your Profile
            </h1>
        </div>

        <!-- Alert Messages -->
        <?php if ($error): ?>
            <div class="alert alert-danger">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <?= $error ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="bi bi-check-circle-fill"></i>
                <?= $success ?>
            </div>
        <?php endif; ?>

        <!-- Main Profile Card -->
        <div class="profile-card">
            <div class="profile-header">
                <div class="profile-picture-container">
                    <img 
                        src="<?= (!empty($profile['photo_path']) && file_exists($profile['photo_path'])) ? $profile['photo_path'] : 'assets/default_user.png' ?>" 
                        class="profile-picture" 
                        alt="Profile Picture"
                    >
                </div>
                
                <h2 class="profile-name"><?= htmlspecialchars($profile['full_name']) ?></h2>
                <p class="profile-address"><?= htmlspecialchars($profile['address']) ?></p>
            </div>

            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <i class="bi bi-calendar-heart stat-icon"></i>
                    <div class="stat-label">Age</div>
                    <div class="stat-value"><?= $profile['age'] ?> years</div>
                </div>

                <div class="stat-card">
                    <i class="bi bi-rulers stat-icon"></i>
                    <div class="stat-label">Height</div>
                    <div class="stat-value"><?= $profile['height_cm'] ?> cm</div>
                </div>

                <div class="stat-card">
                    <i class="bi bi-speedometer2 stat-icon"></i>
                    <div class="stat-label">Weight</div>
                    <div class="stat-value"><?= $profile['weight_kg'] ?> kg</div>
                </div>

                <div class="stat-card">
                    <i class="bi bi-bullseye stat-icon"></i>
                    <div class="stat-label">Goal</div>
                    <div class="stat-value"><?= ucfirst(str_replace("_", " ", $profile['goal'])) ?></div>
                </div>

                <div class="stat-card">
                    <i class="bi bi-fire stat-icon"></i>
                    <div class="stat-label">Daily Calories</div>
                    <div class="stat-value"><?= $profile['calorie_goal'] ?> kcal</div>
                </div>

                <div class="stat-card">
                    <i class="bi bi-lightning-charge stat-icon"></i>
                    <div class="stat-label">Protein Goal</div>
                    <div class="stat-value"><?= $profile['protein_goal'] ?> g</div>
                </div>
            </div>
        </div>

        <!-- Picture Upload Section -->
        <div class="section-card">
            <h3 class="section-title">
                <i class="bi bi-camera-fill"></i>
                Update Profile Picture
            </h3>
            
            <div class="picture-upload-section">
                <p class="upload-instructions">
                    Choose a clear, professional photo that represents you well. 
                    Accepted formats: JPG, PNG, GIF (max 5MB)
                </p>
                
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <input 
                            type="file" 
                            name="photo" 
                            class="form-control" 
                            accept="image/*" 
                            required
                            style="margin-bottom: 1rem;"
                        >
                    </div>
                    <button type="submit" name="update_picture" class="btn btn-primary">
                        <i class="bi bi-cloud-upload"></i>
                        Update Picture
                    </button>
                </form>
            </div>
        </div>

        <!-- Profile Metrics Update Section -->
        <div class="section-card">
            <h3 class="section-title">
                <i class="bi bi-sliders"></i>
                Update Profile Metrics
            </h3>
            
            <form method="POST">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label">Age (years)</label>
                            <input 
                                type="number" 
                                name="age" 
                                class="form-control" 
                                min="12" 
                                max="100" 
                                value="<?= $profile['age'] ?>" 
                                required
                            >
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label">Height (cm)</label>
                            <input 
                                type="number" 
                                name="height_cm" 
                                class="form-control" 
                                step="0.1" 
                                min="100" 
                                max="250" 
                                value="<?= $profile['height_cm'] ?>" 
                                required
                            >
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label">Weight (kg)</label>
                            <input 
                                type="number" 
                                name="weight_kg" 
                                class="form-control" 
                                step="0.1" 
                                min="30" 
                                max="300" 
                                value="<?= $profile['weight_kg'] ?>" 
                                required
                            >
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label">Fitness Goal</label>
                            <select name="goal" class="form-select" required>
                                <option value="fat_loss" <?= $profile['goal'] == 'fat_loss' ? 'selected' : '' ?>>Fat Loss</option>
                                <option value="muscle_gain" <?= $profile['goal'] == 'muscle_gain' ? 'selected' : '' ?>>Muscle Gain</option>
                                <option value="maintenance" <?= $profile['goal'] == 'maintenance' ? 'selected' : '' ?>>Maintenance</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <button type="submit" name="update_metrics" class="btn btn-success">
                    <i class="bi bi-check-circle"></i>
                    Update Metrics
                </button>
            </form>
        </div>

        <!-- Password Change Section -->
        <div class="section-card">
            <h3 class="section-title">
                <i class="bi bi-shield-lock"></i>
                Change Password
            </h3>
            
            <form method="POST">
                <div class="form-group">
                    <label class="form-label">Current Password</label>
                    <input 
                        type="password" 
                        name="current_password" 
                        class="form-control" 
                        placeholder="Enter your current password"
                        required
                    >
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label">New Password</label>
                            <input 
                                type="password" 
                                name="new_password" 
                                class="form-control" 
                                placeholder="Enter new password"
                                minlength="6"
                                required
                            >
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label">Confirm New Password</label>
                            <input 
                                type="password" 
                                name="confirm_password" 
                                class="form-control" 
                                placeholder="Confirm new password"
                                minlength="6"
                                required
                            >
                        </div>
                    </div>
                </div>
                
                <button type="submit" name="change_password" class="btn btn-warning">
                    <i class="bi bi-key"></i>
                    Change Password
                </button>
            </form>
        </div>

        <!-- Danger Zone -->
        <div class="danger-zone">
            <h3 class="danger-title">
                <i class="bi bi-exclamation-triangle-fill"></i>
                Danger Zone
            </h3>
            
            <p class="danger-warning">
                Deleting your account is permanent and cannot be undone. All your data including workouts, 
                progress tracking, and personal information will be permanently removed from our system.
            </p>
            
            <form 
                method="POST" 
                onsubmit="return confirm('Are you absolutely sure you want to delete your account? This action cannot be undone and all your data will be permanently lost.');"
            >
                <button type="submit" name="delete_account" class="btn btn-danger">
                    <i class="bi bi-trash3"></i>
                    Delete My Account
                </button>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Password confirmation validation
    const newPassword = document.querySelector('input[name="new_password"]');
    const confirmPassword = document.querySelector('input[name="confirm_password"]');
    
    if (newPassword && confirmPassword) {
        confirmPassword.addEventListener('input', function() {
            if (newPassword.value !== confirmPassword.value) {
                confirmPassword.setCustomValidity('Passwords do not match');
            } else {
                confirmPassword.setCustomValidity('');
            }
        });
        
        newPassword.addEventListener('input', function() {
            if (confirmPassword.value && newPassword.value !== confirmPassword.value) {
                confirmPassword.setCustomValidity('Passwords do not match');
            } else {
                confirmPassword.setCustomValidity('');
            }
        });
    }
    
    // File upload validation
    const photoInput = document.querySelector('input[name="photo"]');
    if (photoInput) {
        photoInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                // Check file size (5MB limit)
                if (file.size > 5 * 1024 * 1024) {
                    alert('File size must be less than 5MB.');
                    e.target.value = '';
                    return;
                }
                
                // Check file type
                const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
                if (!allowedTypes.includes(file.type)) {
                    alert('Please select a valid image file (JPG, PNG, or GIF).');
                    e.target.value = '';
                    return;
                }
            }
        });
    }
});
</script>

<?php
$page_content = ob_get_clean();
include("layout.php");
?>