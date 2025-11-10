<?php
include("session_protect.php");
include("db.php"); // ✅ Ensure DB connection is included

// ✅ Access control: admin or coach
if (!isset($_SESSION['admin_id']) && !isset($_SESSION['coach_id'])) {
    header("Location: login.php"); // redirect to appropriate login
    exit();
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo "Invalid request.";
    exit();
}

$user_id = intval($_GET['id']);

// Fetch profile info
$query = "SELECT 
    u.id, u.name AS login_name, u.email, u.role, u.created_at,
    p.full_name, p.gender, p.age, p.height_cm, p.weight_kg, p.activity_level, 
    p.address, p.body_type, p.goal, p.calorie_goal, p.protein_goal, p.photo_path AS profile_photo
    FROM users u
    LEFT JOIN user_profile p ON u.id = p.user_id
    WHERE u.id = $user_id
    LIMIT 1";

$result = mysqli_query($conn, $query);
$user = mysqli_fetch_assoc($result);

if (!$user) {
    echo "User not found.";
    exit();
}

// Set page title
$page_title = "User Profile Details";

// Capture content for layout
ob_start();
?>

<div class="container-fluid mt-4">
    <h2 class="mb-4">👤 Profile: <?= htmlspecialchars($user['full_name'] ?? $user['login_name']) ?></h2>

    <div class="card mb-4">
        <div class="card-body">
            <div class="row">
                <div class="col-md-3 text-center">
                    <img src="<?= 
                        (!empty($user['profile_photo']) && file_exists($user['profile_photo'])) 
                            ? $user['profile_photo'] 
                            : 'assets/default.jpg' 
                    ?>" class="profile-img" alt="User" style="width:100px;height:100px;object-fit:cover;border-radius:50%;">

                    <div class="mt-2">
                        <span class="badge <?= $user['role'] === 'admin' ? 'bg-danger' : ($user['role'] === 'coach' ? 'bg-primary' : 'bg-secondary') ?>">
                            <?= ucfirst($user['role']) ?>
                        </span>
                    </div>
                </div>

                <div class="col-md-9">
                    <p><strong>Email:</strong> <?= htmlspecialchars($user['email']) ?></p>
                    <p><strong>Registered On:</strong> <?= date("d M Y", strtotime($user['created_at'])) ?></p>
                    <hr>
                    <p><strong>Full Name:</strong> <?= htmlspecialchars($user['full_name'] ?? 'N/A') ?></p>
                    <p><strong>Gender:</strong> <?= $user['gender'] ?? 'N/A' ?></p>
                    <p><strong>Age:</strong> <?= $user['age'] ?? 'N/A' ?></p>
                    <p><strong>Height:</strong> <?= $user['height_cm'] ?? 'N/A' ?> cm</p>
                    <p><strong>Weight:</strong> <?= $user['weight_kg'] ?? 'N/A' ?> kg</p>
                    <p><strong>Activity Level:</strong> <?= ucfirst($user['activity_level'] ?? 'N/A') ?></p>
                    <p><strong>Body Type:</strong> <?= $user['body_type'] ?? 'N/A' ?></p>
                    <p><strong>Goal:</strong> <?= ucwords(str_replace("_", " ", $user['goal'] ?? 'N/A')) ?></p>
                    <p><strong>Calorie Goal:</strong> <?= $user['calorie_goal'] ?? 'N/A' ?> kcal</p>
                    <p><strong>Protein Goal:</strong> <?= $user['protein_goal'] ?? 'N/A' ?> g</p>
                    <p><strong>Address:</strong> <?= htmlspecialchars($user['address'] ?? 'N/A') ?></p>
                </div>
            </div>
        </div>
    </div>

    <a href="<?= isset($_SESSION['coach_id']) ? 'coachdashboard.php' : 'view_user_profiles.php' ?>" 
       class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Back
    </a>
</div>

<?php
$page_content = ob_get_clean();

// ✅ Choose layout based on user type
if (isset($_SESSION['admin_id'])) {
    include("adminlayout.php");
} else {
    include("coachlayout.php");
}
?>
