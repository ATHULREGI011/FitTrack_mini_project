<?php
include("session_protect.php");
include("db.php"); // ✅ Ensure DB connection is included

// User must be logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];

$message = "";

// Fetch available coaches
$coaches = mysqli_query($conn, "SELECT id, name FROM users WHERE role = 'coach'");

// Fetch profile photo
$profile_res = mysqli_query($conn, "SELECT photo_path FROM user_profile WHERE user_id = $user_id");
$profile = mysqli_fetch_assoc($profile_res);
$photo_src = (!empty($profile['photo_path']) && file_exists($profile['photo_path'])) ? $profile['photo_path'] : 'assets/default.jpg';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $coach_id = intval($_POST['coach_id'] ?? 0);
    $duration = $_POST['plan_duration'] ?? '';

    if (!$coach_id || !in_array($duration, ['1 month', '2 months', '3 months'])) {
        $message = "❌ Invalid input.";
    } else {
        // Start and end dates
        $start_date = date('Y-m-d');
        $end_date = match ($duration) {
            '1 month' => date('Y-m-d', strtotime("+1 month")),
            '2 months' => date('Y-m-d', strtotime("+2 months")),
            '3 months' => date('Y-m-d', strtotime("+3 months")),
        };

        // Check active plan
        $check = $conn->prepare("SELECT * FROM user_plans WHERE user_id = ? AND status = 'active'");
        $check->bind_param("i", $user_id);
        $check->execute();
        $result = $check->get_result();

        if ($result->num_rows > 0) {
            $message = "⚠️ You already have an active subscription.";
        } else {
            $stmt = $conn->prepare("INSERT INTO user_plans (user_id, coach_id, start_date, end_date, status) VALUES (?, ?, ?, ?, 'active')");
            $stmt->bind_param("iiss", $user_id, $coach_id, $start_date, $end_date);

            if ($stmt->execute()) {
                $message = "✅ Subscription successful! Your coach is assigned.";
            } else {
                $message = "❌ Failed to subscribe.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Choose Your Coach Plan</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>

<?php include("header.php"); ?>

<!-- Sidebar + Content -->
<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <nav id="sidebarMenu" class="col-md-3 col-lg-2 d-md-block bg-dark sidebar collapse">
            <div class="position-sticky pt-3 sidebar">
                <h6 class="sidebar-heading text-white-50 px-3">Navigation</h6>
                <ul class="nav flex-column">
                    <li class="nav-item"><a class="nav-link" href="dashboard.php">🏠 Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="addworkout.php">🏋️ Add Workout</a></li>
                    <li class="nav-item"><a class="nav-link" href="mealtracker.php">🍽️ Meal Tracker</a></li>
                    <li class="nav-item"><a class="nav-link" href="view_progress.php">📈 View Progress</a></li>
                    <li class="nav-item"><a class="nav-link" href="calorietracker.php">🧮 Calorie Calculator</a></li>
                    <li class="nav-item"><a class="nav-link active" href="#">📅 Choose Plan</a></li>
                    <li class="nav-item"><a class="nav-link" href="logout.php">📋 Logout</a></li>
                </ul>
            </div>
        </nav>

        <!-- Main Content -->
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 mt-4">
            <div class="container">
                <h2 class="mb-4">📅 Choose a Coach Plan</h2>

                <?php if (!empty($message)): ?>
                    <div class="alert <?php echo str_starts_with($message, '✅') ? 'alert-success' : 'alert-danger'; ?>">
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <label for="coach_id">Select Coach</label>
                    <select name="coach_id" id="coach_id" required>
                        <option value="">-- Choose Coach --</option>
                        <?php while ($row = mysqli_fetch_assoc($coaches)): ?>
                            <option value="<?php echo $row['id']; ?>">
                                <?php echo htmlspecialchars($row['name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>

                    <label for="plan_duration">Plan Duration</label>
                    <select name="plan_duration" id="plan_duration" required>
                        <option value="">-- Choose Duration --</option>
                        <option value="1 month">1 Month</option>
                        <option value="2 months">2 Months</option>
                        <option value="3 months">3 Months</option>
                    </select>

                    <input type="submit" class="btn btn-success mt-3" value="Subscribe">
                </form>
            </div>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
const searchInput = document.getElementById("featureSearch");
const suggestionBox = document.getElementById("featureList");

searchInput?.addEventListener("input", function () {
    const val = this.value.trim();
    suggestionBox.innerHTML = "";

    if (!val) {
        suggestionBox.style.display = "none";
        return;
    }

    fetch(`search.php?q=${encodeURIComponent(val)}`)
        .then(res => res.json())
        .then(data => {
            suggestionBox.innerHTML = "";
            if (Array.isArray(data) && data.length > 0) {
                data.forEach(item => {
                    const li = document.createElement("li");
                    li.textContent = item.name;
                    li.className = "search-suggestion";
                    li.onclick = () => window.location.href = item.url;
                    suggestionBox.appendChild(li);
                });
                suggestionBox.style.display = "block";
            } else {
                suggestionBox.style.display = "none";
            }
        });
});

document.addEventListener("click", (e) => {
    if (!searchInput.contains(e.target)) {
        suggestionBox.style.display = "none";
    }
});
</script>
</body>
</html>
