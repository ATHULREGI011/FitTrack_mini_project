<?php
$required_role = 'coach';
include("session_protect.php");
include("db.php");

// Redirect if not logged in
if (!isset($_SESSION['coach_id'])) {
    header("Location: login.php");
    exit();
}

$coach_id = $_SESSION['coach_id'];
$success = $error = "";

// Ensure user_profile exists
$profile_exists = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id FROM user_profile WHERE user_id = $coach_id"));
if (!$profile_exists) {
    mysqli_query($conn, "INSERT INTO user_profile (user_id) VALUES ($coach_id)");
}

// Fetch coach details with profile
$coach = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT u.*, up.* 
    FROM users u 
    LEFT JOIN user_profile up ON u.id = up.user_id 
    WHERE u.id = $coach_id
"));

$photo_path = !empty($coach['photo_path']) && file_exists($coach['photo_path']) ? $coach['photo_path'] : 'assets/default_user.png';

// Handle profile picture update
if (isset($_POST['update_picture'])) {
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === 0) {
        $uploadDir = 'uploads/coach_photos/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

        $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
        $filename = 'coach_' . $coach_id . '_' . time() . '.' . $ext;
        $target = $uploadDir . $filename;

        if (move_uploaded_file($_FILES['photo']['tmp_name'], $target)) {
            $stmt = $conn->prepare("UPDATE user_profile SET photo_path = ? WHERE user_id = ?");
            $stmt->bind_param("si", $target, $coach_id);
            $stmt->execute();
            $stmt->close();
            $success = "✅ Profile picture updated successfully.";
            $photo_path = $target;
        } else {
            $error = "❌ Failed to upload image.";
        }
    } else {
        $error = "❌ Please choose a valid image.";
    }
}

// Handle personal detail update (age, height, weight, goal)
if (isset($_POST['update_metrics'])) {
    $new_height = floatval($_POST['height_cm']);
    $new_weight = floatval($_POST['weight_kg']);
    $new_age = intval($_POST['age']);
    $new_goal = mysqli_real_escape_string($conn, $_POST['goal']);

    $gender = $coach['gender'];
    $activity = $coach['activity_level'];

    // BMR calculation
    if ($gender == 'male') {
        $bmr = 10 * $new_weight + 6.25 * $new_height - 5 * $new_age + 5;
    } elseif ($gender == 'female') {
        $bmr = 10 * $new_weight + 6.25 * $new_height - 5 * $new_age - 161;
    } else {
        $bmr = 10 * $new_weight + 6.25 * $new_height - 5 * $new_age;
    }

    $multipliers = ['sedentary'=>1.2, 'light'=>1.375, 'moderate'=>1.55, 'active'=>1.725];
    $calorie_goal = round($bmr * ($multipliers[$activity] ?? 1.2));
    $protein_goal = round($new_weight * 2);

    $stmt = $conn->prepare("UPDATE user_profile SET height_cm=?, weight_kg=?, age=?, goal=?, calorie_goal=?, protein_goal=? WHERE user_id=?");
    $stmt->bind_param("ddisdii", $new_height, $new_weight, $new_age, $new_goal, $calorie_goal, $protein_goal, $coach_id);
    if ($stmt->execute()) {
        $success = "✅ Profile updated successfully!";
    } else {
        $error = "❌ Failed to update profile.";
    }
    $stmt->close();
}

// Handle password change
if (isset($_POST['change_password'])) {
    $current = $_POST['current_password'];
    $new = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];

    $fetch = mysqli_fetch_assoc(mysqli_query($conn, "SELECT password FROM users WHERE id = $coach_id"));

    if (!password_verify($current, $fetch['password'])) {
        $error = "❌ Current password is incorrect.";
    } elseif ($new !== $confirm) {
        $error = "❌ New passwords do not match.";
    } elseif (strlen($new) < 6) {
        $error = "❌ Password should be at least 6 characters.";
    } else {
        $hash = password_hash($new, PASSWORD_DEFAULT);
        mysqli_query($conn, "UPDATE users SET password = '$hash' WHERE id = $coach_id");
        $success = "✅ Password changed successfully.";
    }
}

// Page title
$page_title = "Coach Profile";

// Capture content
ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="page-title">Coach Profile</h2>
    <div class="breadcrumb">
        <span class="text-muted">Dashboard &gt; Profile</span>
    </div>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?= $error ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (!empty($success)): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?= $success ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row">
    <!-- Profile Overview Card -->
    <div class="col-lg-4 mb-4">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-gradient-primary text-white text-center">
                <h5 class="mb-0"><i class="fas fa-crown me-2"></i>Coach Profile</h5>
            </div>
            <div class="card-body text-center">
                <div class="position-relative d-inline-block">
                    <img src="<?= $photo_path ?>" class="coach-pic" alt="Profile Picture">
                    <div class="position-absolute bottom-0 end-0 bg-primary rounded-circle p-2 border border-3 border-white">
                        <i class="fas fa-camera text-white"></i>
                    </div>
                </div>
                
                <h4 class="mt-3 mb-1"><?= htmlspecialchars($coach['name']) ?></h4>
                <p class="text-muted mb-3"><?= htmlspecialchars($coach['email']) ?></p>
                
                <div class="d-grid">
                    <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#pictureModal">
                        <i class="fas fa-camera me-2"></i>Change Profile Picture
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Profile Details Card -->
    <div class="col-lg-8 mb-4">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-gradient-info text-white">
                <h5 class="mb-0"><i class="fas fa-user-circle me-2"></i>Profile Details</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <div class="d-flex align-items-center p-3 bg-light rounded">
                            <div class="bg-primary rounded-circle p-3 me-3">
                                <i class="fas fa-birthday-cake text-white"></i>
                            </div>
                            <div>
                                <h6 class="mb-0 text-muted">Age</h6>
                                <p class="mb-0 fw-bold fs-5"><?= $coach['age'] ?? '-' ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="d-flex align-items-center p-3 bg-light rounded">
                            <div class="bg-success rounded-circle p-3 me-3">
                                <i class="fas fa-ruler-vertical text-white"></i>
                            </div>
                            <div>
                                <h6 class="mb-0 text-muted">Height</h6>
                                <p class="mb-0 fw-bold fs-5"><?= $coach['height_cm'] ?? '-' ?> cm</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="d-flex align-items-center p-3 bg-light rounded">
                            <div class="bg-warning rounded-circle p-3 me-3">
                                <i class="fas fa-weight text-white"></i>
                            </div>
                            <div>
                                <h6 class="mb-0 text-muted">Weight</h6>
                                <p class="mb-0 fw-bold fs-5"><?= $coach['weight_kg'] ?? '-' ?> kg</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="d-flex align-items-center p-3 bg-light rounded">
                            <div class="bg-info rounded-circle p-3 me-3">
                                <i class="fas fa-bullseye text-white"></i>
                            </div>
                            <div>
                                <h6 class="mb-0 text-muted">Goal</h6>
                                <p class="mb-0 fw-bold fs-5"><?= ucfirst(str_replace("_", " ", $coach['goal'] ?? '-')) ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="d-flex align-items-center p-3 bg-light rounded">
                            <div class="bg-danger rounded-circle p-3 me-3">
                                <i class="fas fa-fire text-white"></i>
                            </div>
                            <div>
                                <h6 class="mb-0 text-muted">Calorie Goal</h6>
                                <p class="mb-0 fw-bold fs-5"><?= $coach['calorie_goal'] ?? '-' ?> kcal</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="d-flex align-items-center p-3 bg-light rounded">
                            <div class="bg-secondary rounded-circle p-3 me-3">
                                <i class="fas fa-dumbbell text-white"></i>
                            </div>
                            <div>
                                <h6 class="mb-0 text-muted">Protein Goal</h6>
                                <p class="mb-0 fw-bold fs-5"><?= $coach['protein_goal'] ?? '-' ?> g</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="d-grid mt-3">
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#metricsModal">
                        <i class="fas fa-edit me-2"></i>Edit Profile Details
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Password Change Card -->
<div class="card shadow-sm mb-4">
    <div class="card-header bg-gradient-warning text-dark">
        <h5 class="mb-0"><i class="fas fa-lock me-2"></i>Security Settings</h5>
    </div>
    <div class="card-body">
        <form method="POST">
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-bold">Current Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-key"></i></span>
                        <input type="password" name="current_password" class="form-control" placeholder="Current Password" required>
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-bold">New Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                        <input type="password" name="new_password" class="form-control" placeholder="New Password" required>
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-bold">Confirm Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                        <input type="password" name="confirm_password" class="form-control" placeholder="Confirm Password" required>
                    </div>
                </div>
            </div>
            <div class="d-grid">
                <button type="submit" name="change_password" class="btn btn-warning btn-lg">
                    <i class="fas fa-shield-alt me-2"></i>Change Password
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Picture Update Modal -->
<div class="modal fade" id="pictureModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-gradient-primary text-white">
                <h5 class="modal-title"><i class="fas fa-camera me-2"></i>Update Profile Picture</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="photo" class="form-label fw-bold">Select New Image</label>
                        <input type="file" name="photo" class="form-control" accept="image/*" required>
                        <div class="form-text">Supported formats: JPG, PNG, GIF. Max size: 2MB</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="update_picture" class="btn btn-primary">Update Picture</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Metrics Update Modal -->
<div class="modal fade" id="metricsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-gradient-info text-white">
                <h5 class="modal-title"><i class="fas fa-user-edit me-2"></i>Update Profile Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Age</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-birthday-cake"></i></span>
                                <input type="number" name="age" class="form-control" min="18" max="100" value="<?= $coach['age'] ?? '' ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Height (cm)</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-ruler-vertical"></i></span>
                                <input type="number" name="height_cm" class="form-control" step="0.1" value="<?= $coach['height_cm'] ?? '' ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Weight (kg)</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-weight"></i></span>
                                <input type="number" name="weight_kg" class="form-control" step="0.1" value="<?= $coach['weight_kg'] ?? '' ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Goal</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-bullseye"></i></span>
                                <select name="goal" class="form-select" required>
                                    <option value="fat_loss" <?= ($coach['goal'] ?? '') == 'fat_loss' ? 'selected' : '' ?>>Fat Loss</option>
                                    <option value="muscle_gain" <?= ($coach['goal'] ?? '') == 'muscle_gain' ? 'selected' : '' ?>>Muscle Gain</option>
                                    <option value="maintenance" <?= ($coach['goal'] ?? '') == 'maintenance' ? 'selected' : '' ?>>Maintenance</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="update_metrics" class="btn btn-primary">Update Details</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Additional Styles -->
<style>
:root {
    --coach-primary: #1a365d;
    --coach-secondary: #2d5aa0;
    --coach-accent: #4fd1c7;
    --coach-gold: #f6ad55;
    --coach-dark: #0f1419;
    --coach-light: #e2e8f0;
    --coach-success: #48bb78;
    --coach-shadow: 0 10px 25px rgba(26, 54, 93, 0.15);
    --coach-glow: 0 0 20px rgba(79, 209, 199, 0.3);
}

.page-title {
    color: var(--coach-primary);
    font-weight: 700;
    position: relative;
    padding-left: 15px;
}

.page-title::before {
    content: '';
    position: absolute;
    left: 0;
    top: 50%;
    transform: translateY(-50%);
    height: 80%;
    width: 4px;
    background: linear-gradient(to bottom, var(--coach-primary), var(--coach-accent));
    border-radius: 2px;
}

.card {
    border-radius: 12px;
    border: none;
    overflow: hidden;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.card:hover {
    transform: translateY(-5px);
    box-shadow: var(--coach-shadow);
}

.card-header {
    border-bottom: 1px solid rgba(255, 255, 255, 0.2);
    padding: 1rem 1.5rem;
}

.bg-gradient-primary {
    background: linear-gradient(135deg, var(--coach-primary) 0%, var(--coach-secondary) 100%) !important;
}

.bg-gradient-info {
    background: linear-gradient(135deg, #4299e1 0%, #3182ce 100%) !important;
}

.bg-gradient-warning {
    background: linear-gradient(135deg, #f6ad55 0%, #ed8936 100%) !important;
}

.coach-pic {
    width: 150px;
    height: 150px;
    object-fit: cover;
    border-radius: 50%;
    border: 4px solid white;
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
    transition: all 0.3s ease;
}

.coach-pic:hover {
    transform: scale(1.05);
    box-shadow: 0 12px 30px rgba(0, 0, 0, 0.2);
}

.btn {
    border-radius: 8px;
    font-weight: 600;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.btn::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
    transition: left 0.7s ease;
}

.btn:hover::before {
    left: 100%;
}

.alert {
    border-radius: 10px;
    border: none;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
}

.form-select, .form-control {
    border-radius: 8px;
    padding: 0.75rem 1rem;
    border: 1px solid #e2e8f0;
    transition: all 0.3s ease;
}

.form-select:focus, .form-control:focus {
    border-color: var(--coach-accent);
    box-shadow: 0 0 0 3px rgba(79, 209, 199, 0.2);
}

.breadcrumb {
    font-size: 0.9rem;
}

.text-muted {
    color: #718096 !important;
}

.input-group-text {
    background: linear-gradient(135deg, var(--coach-primary) 0%, var(--coach-secondary) 100%);
    color: white;
    border: none;
}

.modal-content {
    border-radius: 12px;
    overflow: hidden;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}

.card {
    animation: fadeIn 0.5s ease forwards;
}

.card:nth-child(1) { animation-delay: 0.1s; }
.card:nth-child(2) { animation-delay: 0.2s; }
.card:nth-child(3) { animation-delay: 0.3s; }
</style>

<!-- JavaScript for enhanced functionality -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Add smooth animations to cards
    const cards = document.querySelectorAll('.card');
    cards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        setTimeout(() => {
            card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, index * 100);
    });
    
    // Password strength indicator (optional enhancement)
    const newPassword = document.querySelector('input[name="new_password"]');
    if (newPassword) {
        newPassword.addEventListener('input', function() {
            const strengthIndicator = document.getElementById('password-strength') || 
                document.createElement('div');
            strengthIndicator.id = 'password-strength';
            strengthIndicator.className = 'form-text';
            
            if (!this.value) {
                strengthIndicator.textContent = '';
                return;
            }
            
            let strength = 'Weak';
            let color = 'danger';
            
            if (this.value.length >= 8) {
                strength = 'Medium';
                color = 'warning';
            }
            if (this.value.length >= 10 && /[A-Z]/.test(this.value) && /[0-9]/.test(this.value)) {
                strength = 'Strong';
                color = 'success';
            }
            
            strengthIndicator.innerHTML = `Password strength: <span class="text-${color} fw-bold">${strength}</span>`;
            
            if (!this.nextElementSibling || this.nextElementSibling.id !== 'password-strength') {
                this.parentNode.appendChild(strengthIndicator);
            }
        });
    }
});
</script>

<?php
$page_content = ob_get_clean();
include("coachlayout.php");
?>