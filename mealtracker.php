<?php
$required_role = 'user';
include("session_protect.php");
include("db.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get user profile info
$profile_query = mysqli_query($conn, "SELECT u.name, u.email, p.photo_path 
    FROM users u 
    LEFT JOIN user_profile p ON u.id = p.user_id 
    WHERE u.id = $user_id");
$profile = mysqli_fetch_assoc($profile_query);

$message = "";
$nutrition = null;
$selected_date = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['lookup_food'])) {
        $food_name = strtolower(trim($_POST['food_name']));
        $stmt = $conn->prepare("SELECT * FROM foods WHERE LOWER(food_name) = ?");
        $stmt->bind_param("s", $food_name);
        $stmt->execute();
        $nutrition = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$nutrition) $message = "⚠️ Nutrition info not found for '$food_name'.";
    }

    if (isset($_POST['save_meal'])) {
        $date = $_POST['date'];
        $food_item = $_POST['food_item'];
        $stmt = $conn->prepare("SELECT * FROM foods WHERE LOWER(food_name) = ?");
        $food_name = strtolower($food_item);
        $stmt->bind_param("s", $food_name);
        $stmt->execute();
        $food = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($food) {
            $query = "INSERT INTO meals (user_id, meal_date, food_id, servings) VALUES (?, ?, ?, 1)";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("isi", $user_id, $date, $food['id']);
            $stmt->execute();
            $message = "✅ Meal saved successfully!";
        } else {
            $message = "❌ Food not found in database.";
        }
    }

    if (isset($_POST['update_meal'])) {
        $meal_id = $_POST['meal_id'];
        $food_item = $_POST['food_item'];
        $date = $_POST['date'];
        $stmt = $conn->prepare("SELECT * FROM foods WHERE LOWER(food_name) = ?");
        $food_name = strtolower($food_item);
        $stmt->bind_param("s", $food_name);
        $stmt->execute();
        $food = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($food) {
            $query = "UPDATE meals SET meal_date=?, food_id=?, servings=1 WHERE id=? AND user_id=?";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("siii", $date, $food['id'], $meal_id, $user_id);
            $stmt->execute();
            $message = "✅ Meal updated successfully!";
        } else {
            $message = "❌ Updated food not found.";
        }
    }

    if (isset($_POST['delete_meal'])) {
        $meal_id = $_POST['meal_id'];
        $stmt = $conn->prepare("DELETE FROM meals WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $meal_id, $user_id);
        $stmt->execute();
        $message = "🗑️ Meal deleted successfully.";
    }

    if (isset($_POST['date'])) {
        $selected_date = $_POST['date'];
    }
}

// Fetch meals with nutrition info
$meals_result = mysqli_query($conn, "
    SELECT m.id, m.meal_date, f.food_name, f.calories, f.protein, f.carbs, f.fat, m.servings
    FROM meals m
    INNER JOIN foods f ON m.food_id = f.id
    WHERE m.user_id = $user_id AND m.meal_date = '$selected_date'
    ORDER BY m.meal_date DESC
");

$goals = mysqli_query($conn, "SELECT calorie_goal, protein_goal FROM user_profile WHERE user_id = $user_id");
$user_goals = mysqli_fetch_assoc($goals);

$total_cal = 0;
$total_protein = 0;
$total_carbs = 0;
$total_fat = 0;

$all_meals_result = mysqli_query($conn, "
    SELECT f.calories, f.protein, f.carbs, f.fat, m.servings
    FROM meals m
    INNER JOIN foods f ON m.food_id = f.id
    WHERE m.user_id = $user_id AND m.meal_date = '$selected_date'
");

while ($meal = mysqli_fetch_assoc($all_meals_result)) {
    $total_cal += $meal['calories'] * $meal['servings'];
    $total_protein += $meal['protein'] * $meal['servings'];
    $total_carbs += $meal['carbs'] * $meal['servings'];
    $total_fat += $meal['fat'] * $meal['servings'];
}

$remaining_cal = isset($user_goals['calorie_goal']) ? ($user_goals['calorie_goal'] - $total_cal) : 'N/A';
$remaining_protein = isset($user_goals['protein_goal']) ? ($user_goals['protein_goal'] - $total_protein) : 'N/A';

// Page setup
$page_title = "Meal Tracker - FitTrack";

ob_start();
?>
<style>
    /* MEAL TRACKER ENHANCED STYLING */
.meal-tracker-container {
    padding: 1rem 2rem;
    max-width: 100%;
    margin-top: 0;
}

.meal-header {
    background: linear-gradient(135deg, rgba(230, 92, 0, 0.1) 0%, rgba(249, 168, 38, 0.1) 100%);
    border: 1px solid rgba(255, 165, 0, 0.2);
    border-radius: 20px;
    padding: 1.5rem;
    margin-bottom: 1.5rem;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
    position: relative;
    overflow: hidden;
    backdrop-filter: blur(10px);
}

.meal-header::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(135deg, #e65c00 0%, #F9A826 100%);
}

.meal-title {
    font-size: 2rem;
    font-weight: 800;
    background: linear-gradient(135deg, #e65c00 0%, #F9A826 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    margin-bottom: 0.5rem;
}

.meal-subtitle {
    color: #94a3b8;
    font-size: 1rem;
    font-weight: 500;
}

/* SEARCH FORM STYLING */
.meal-search-form {
    background: rgba(30, 30, 30, 0.7);
    border: 1px solid rgba(255, 165, 0, 0.2);
    border-radius: 20px;
    padding: 1.5rem;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
    backdrop-filter: blur(10px);
    margin-bottom: 1.5rem;
    position: relative; /* Added for dropdown positioning */
    overflow: visible !important; /* Ensure dropdown not clipped */
}

.form-label {
    font-weight: 600;
    color: #e2e8f0;
    margin-bottom: 0.75rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.form-control {
    background: rgba(255, 255, 255, 0.05);
    border: 1px solid rgba(255, 165, 0, 0.2);
    color: #e2e8f0;
    border-radius: 12px;
    padding: 0.875rem 1rem;
    transition: all 0.3s ease;
    width: 100%;
}

.form-control:focus {
    background: rgba(255, 255, 255, 0.08);
    border-color: #ffa500;
    box-shadow: 0 0 0 3px rgba(255, 165, 0, 0.1);
    color: #e2e8f0;
}

.form-control::placeholder {
    color: #94a3b8;
}

/* ✅ Added container for proper dropdown positioning */
.search-input-wrapper {
    position: relative;
    width: 100%;
}

/* BUTTON STYLING */
.btn-primary {
    background: linear-gradient(135deg, #e65c00 0%, #F9A826 100%);
    border: none;
    border-radius: 12px;
    padding: 0.875rem 1.5rem;
    font-weight: 600;
    color: white;
    transition: all 0.3s ease;
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 20px rgba(230, 92, 0, 0.4);
    color: white;
}

.btn-success {
    background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    border: none;
    border-radius: 12px;
    padding: 0.875rem 1.5rem;
    font-weight: 600;
    color: white;
    transition: all 0.3s ease;
}

.btn-success:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 20px rgba(16, 185, 129, 0.4);
    color: white;
}

/* NUTRITION CIRCLE STYLING */
.nutrition-circles {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 1rem;
    margin: 1.5rem 0;
}

.nutrition-circle {
    width: 120px;
    height: 120px;
    border-radius: 50%;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    margin: 0 auto;
    position: relative;
    overflow: hidden;
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
    transition: all 0.3s ease;
}

.nutrition-circle:hover {
    transform: scale(1.05);
    box-shadow: 0 12px 35px rgba(0, 0, 0, 0.4);
}

.nutrition-circle.calories { background: linear-gradient(135deg, #ff4d4d 0%, #8b0000 100%); }
.nutrition-circle.protein { background: linear-gradient(135deg, #1e90ff 0%, #001f3f 100%); }
.nutrition-circle.carbs { background: linear-gradient(135deg, #ffa500 0%, #663300 100%); }
.nutrition-circle.fat { background: linear-gradient(135deg, #28a745 0%, #004d00 100%); }

.nutrition-value {
    font-size: 1.5rem;
    font-weight: 800;
    color: white;
    margin: 0;
}

.nutrition-label {
    font-size: 0.8rem;
    color: rgba(255, 255, 255, 0.9);
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

/* ALERT STYLING */
.alert {
    border-radius: 12px;
    padding: 1rem;
    margin-bottom: 1.5rem;
    border: none;
    backdrop-filter: blur(10px);
    font-weight: 600;
}

.alert-info {
    background: linear-gradient(135deg, rgba(59, 130, 246, 0.2) 0%, rgba(37, 99, 235, 0.2) 100%);
    border: 1px solid rgba(59, 130, 246, 0.3);
    color: #3b82f6;
}

.alert-success {
    background: linear-gradient(135deg, rgba(16, 185, 129, 0.2) 0%, rgba(5, 150, 105, 0.2) 100%);
    border: 1px solid rgba(16, 185, 129, 0.3);
    color: #10b981;
}

.alert-danger {
    background: linear-gradient(135deg, rgba(239, 68, 68, 0.2) 0%, rgba(185, 28, 28, 0.2) 100%);
    border: 1px solid rgba(239, 68, 68, 0.3);
    color: #ef4444;
}

/* TABLE STYLING */
.meal-table-container {
    background: rgba(30, 30, 30, 0.7);
    border: 1px solid rgba(255, 165, 0, 0.2);
    border-radius: 20px;
    padding: 1.5rem;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
    backdrop-filter: blur(10px);
    margin-top: 1.5rem;
}

.table-title {
    font-size: 1.5rem;
    font-weight: 700;
    color: #e2e8f0;
    margin-bottom: 1rem;
    background: linear-gradient(135deg, #e65c00 0%, #F9A826 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.meal-table {
    width: 100%;
    background: transparent;
    border-radius: 15px;
    overflow: hidden;
    border-collapse: separate;
    border-spacing: 0;
    color: #e2e8f0;
}

.meal-table thead {
    background: linear-gradient(135deg, rgba(230, 92, 0, 0.3) 0%, rgba(249, 168, 38, 0.3) 100%);
    backdrop-filter: blur(10px);
}

.meal-table thead th {
    color: #e2e8f0;
    font-weight: 600;
    font-size: 0.9rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    padding: 1rem;
    border: none;
    background: none;
}

.meal-table tbody tr {
    background: rgba(255, 255, 255, 0.03);
    border-bottom: 1px solid rgba(255, 165, 0, 0.1);
    transition: all 0.2s ease;
}

.meal-table tbody tr:hover {
    background: rgba(255, 165, 0, 0.05);
    transform: scale(1.01);
}

.meal-table td {
    padding: 1rem;
    color: #e2e8f0;
    font-weight: 500;
    border: none;
    vertical-align: middle;
    background: none;
}

/* ACTION BUTTONS */
.btn-action {
    padding: 0.5rem 1rem;
    border-radius: 8px;
    font-weight: 600;
    font-size: 0.875rem;
    transition: all 0.2s ease;
    border: none;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}

.btn-edit {
    background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
    color: white;
}

.btn-edit:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(59, 130, 246, 0.4);
    color: white;
}

.btn-delete {
    background: linear-gradient(135deg, #ef4444 0%, #b91c1c 100%);
    color: white;
}

.btn-delete:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(239, 68, 68, 0.4);
    color: white;
}

/* SUMMARY STATS */
.summary-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 1rem;
    margin: 1.5rem 0;
    padding: 1.25rem;
    background: rgba(30, 30, 30, 0.5);
    border-radius: 15px;
    border: 1px solid rgba(255, 165, 0, 0.1);
    backdrop-filter: blur(10px);
}

.stat-item {
    text-align: center;
}

.stat-value {
    font-size: 1.3rem;
    font-weight: 800;
    color: #ffa500;
    margin-bottom: 0.5rem;
}

.stat-label {
    font-size: 0.8rem;
    color: #94a3b8;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

/* RESPONSIVE DESIGN */
@media (max-width: 768px) {
    .meal-tracker-container { padding: 1rem; }
    .meal-header { padding: 1.25rem; }
    .meal-title { font-size: 1.8rem; }
    .nutrition-circles { grid-template-columns: repeat(2, 1fr); gap: 0.75rem; }
    .nutrition-circle { width: 100px; height: 100px; }
    .nutrition-value { font-size: 1.2rem; }
    .meal-table-container { padding: 1.25rem; }
    .meal-table thead th, .meal-table td { padding: 0.75rem; font-size: 0.875rem; }
    .summary-stats { grid-template-columns: repeat(2, 1fr); }
}

/* ANIMATIONS */
@keyframes fadeInUp {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}

.meal-search-form,
.meal-table-container { animation: fadeInUp 0.6s ease-out; }

/* GLOW ANIMATION */
@keyframes glow {
    0% { box-shadow: 0 0 10px rgba(255, 165, 0, 0.3); }
    50% { box-shadow: 0 0 20px rgba(255, 165, 0, 0.5), 0 0 30px rgba(255, 165, 0, 0.3); }
    100% { box-shadow: 0 0 10px rgba(255, 165, 0, 0.3); }
}

.nutrition-circle {
    animation: glow 3s infinite ease-in-out;
}

.nutrition-circle:nth-child(1) { animation-delay: 0s; }
.nutrition-circle:nth-child(2) { animation-delay: 0.5s; }
.nutrition-circle:nth-child(3) { animation-delay: 1s; }
.nutrition-circle:nth-child(4) { animation-delay: 1.5s; }

/* MAIN CONTENT ADJUSTMENT */
.main-content { padding-top: 0 !important; margin-top: 0 !important; }
.content-wrapper { padding-top: 0 !important; }

/* FOOD SUGGESTIONS */
#food-suggestions {
    max-height: 220px;
    overflow-y: auto;
    border-radius: 0 0 12px 12px;
    box-shadow: 0 8px 24px rgba(0,0,0,0.15);
    background: #23272f;
    color: #e2e8f0;
    border: 1px solid #ffa500;
    display: none;
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    z-index: 9999 !important;
}

#food-suggestions .list-group-item {
    background: transparent;
    color: #e2e8f0;
    cursor: pointer;
    border: none;
    border-bottom: 1px solid #333;
    transition: background 0.2s;
}

#food-suggestions .list-group-item:last-child { border-bottom: none; }

#food-suggestions .list-group-item:hover, 
#food-suggestions .list-group-item:focus {
    background: #ffa500;
    color: #23272f;
}

/* EDIT MODE DROPDOWN */
.food-edit-suggestions {
    z-index: 9999 !important;
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    max-height: 220px;
    overflow-y: auto;
    border-radius: 0 0 12px 12px;
    box-shadow: 0 8px 24px rgba(0,0,0,0.15);
    background: #23272f;
    color: #e2e8f0;
    border: 1px solid #ffa500;
    display: none;
}

.food-edit-suggestions .list-group-item {
    background: transparent;
    color: #e2e8f0;
    cursor: pointer;
    border: none;
    border-bottom: 1px solid #333;
    transition: background 0.2s;
}

.food-edit-suggestions .list-group-item:last-child { border-bottom: none; }

.food-edit-suggestions .list-group-item:hover, 
.food-edit-suggestions .list-group-item:focus {
    background: #ffa500;
    color: #23272f;
}

/* Ensure parent containers are positioned */
.position-relative,
.col-md-8.position-relative,
td {
    position: relative;
}
/* === FIX DROPDOWN VISIBILITY BELOW SEARCH === */
.meal-search-form {
    position: relative;
    overflow: visible !important;
    z-index: 2;
}

.search-input-wrapper {
    position: relative;
    z-index: 10;
}

#food-suggestions {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    background: #1e293b; /* your dark theme */
    border: 1px solid #334155;
    border-radius: 10px;
    max-height: 250px;
    overflow-y: auto;
    z-index: 9999 !important;
}

    </style>
<?php
$additional_head_content = ob_get_clean();

ob_start();
?>

<div class="meal-tracker-container">
    <div class="meal-header">
        <h1 class="meal-title">🍱 Meal Tracker</h1>
        <p class="meal-subtitle">Track your nutrition and stay on top of your fitness goals</p>
    </div>

    <?php if ($message): ?>
        <div class="alert <?php echo strpos($message, '✅') !== false ? 'alert-success' : (strpos($message, '⚠️') !== false ? 'alert-info' : 'alert-danger'); ?>">
            <i class="bi <?php echo strpos($message, '✅') !== false ? 'bi-check-circle-fill' : (strpos($message, '⚠️') !== false ? 'bi-exclamation-triangle-fill' : 'bi-x-circle-fill'); ?>"></i> 
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <!-- Search Form -->
<div class="meal-search-form">
    <form method="POST" class="row g-3 align-items-end position-relative">
        <div class="col-md-8">
            <label class="form-label">
                <i class="bi bi-search"></i> Search Food
            </label>
            <div class="search-input-wrapper">
                <input type="text" name="food_name" id="food_name_input" class="form-control" autocomplete="off" placeholder="e.g. Egg, Rice, Chicken Breast" required>
                <div id="food-suggestions" class="list-group"></div>
            </div>
        </div>

        <div class="col-md-4">
            <button type="submit" name="lookup_food" class="btn btn-primary w-100">
                <i class="bi bi-search"></i> Search Nutrition
            </button>
        </div>
    </form>
</div>


    <?php if ($nutrition): ?>
        <!-- Nutrition Information -->
        <div class="meal-search-form">
            <h4 class="text-center mb-4" style="color: #e2e8f0;"><?php echo htmlspecialchars($nutrition['food_name']); ?> 
                <small style="color: #94a3b8;">(<?php echo $nutrition['serving_size']; ?>)</small>
            </h4>
            
            <div class="nutrition-circles">
                <div class="nutrition-circle calories">
                    <span class="nutrition-value"><?php echo $nutrition['calories']; ?></span>
                    <span class="nutrition-label">Calories</span>
                </div>
                <div class="nutrition-circle protein">
                    <span class="nutrition-value"><?php echo $nutrition['protein']; ?>g</span>
                    <span class="nutrition-label">Protein</span>
                </div>
                <div class="nutrition-circle carbs">
                    <span class="nutrition-value"><?php echo $nutrition['carbs']; ?>g</span>
                    <span class="nutrition-label">Carbs</span>
                </div>
                <div class="nutrition-circle fat">
                    <span class="nutrition-value"><?php echo $nutrition['fat']; ?>g</span>
                    <span class="nutrition-label">Fat</span>
                </div>
            </div>

            <form method="POST" class="text-center mt-4">
                <input type="hidden" name="food_item" value="<?php echo htmlspecialchars($nutrition['food_name']); ?>">
                <div class="row g-3 justify-content-center">
                    <div class="col-md-4">
                        <label class="form-label">Date</label>
                        <input type="date" name="date" class="form-control" value="<?php echo $selected_date; ?>" required>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <button type="submit" name="save_meal" class="btn btn-success w-100">
                            <i class="bi bi-save"></i> Save Meal
                        </button>
                    </div>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <!-- Daily Summary -->
    <div class="summary-stats">
        <div class="stat-item">
            <div class="stat-value"><?php echo $total_cal; ?></div>
            <div class="stat-label">Total Calories</div>
        </div>
        <div class="stat-item">
            <div class="stat-value"><?php echo $total_protein; ?>g</div>
            <div class="stat-label">Total Protein</div>
        </div>
        <div class="stat-item">
            <div class="stat-value"><?php echo $remaining_cal; ?></div>
            <div class="stat-label">Calories Remaining</div>
        </div>
        <div class="stat-item">
            <div class="stat-value"><?php echo $remaining_protein; ?>g</div>
            <div class="stat-label">Protein Remaining</div>
        </div>
    </div>

    <!-- Saved Meals Table -->
    <div class="meal-table-container">
        <h3 class="table-title">📋 Saved Meals for <?php echo $selected_date; ?></h3>
        
        <?php if (mysqli_num_rows($meals_result) > 0): ?>
            <div class="table-responsive">
                <table class="meal-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Food</th>
                            <th>Calories</th>
                            <th>Protein</th>
                            <th>Carbs</th>
                            <th>Fat</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($meal = mysqli_fetch_assoc($meals_result)): ?>
                            <tr>
                                <form method="POST">
                                    <td>
                                        <input type="date" name="date" value="<?php echo $meal['meal_date']; ?>" class="form-control form-control-sm">
                                    </td>
                                    <td>
                                        <input type="text" name="food_item" value="<?php echo $meal['food_name']; ?>" class="form-control form-control-sm food-edit-input" autocomplete="off">
                                        <div class="food-edit-suggestions list-group position-absolute w-100"></div>
                                    </td>
                                    <td><?php echo $meal['calories']; ?></td>
                                    <td><?php echo $meal['protein']; ?></td>
                                    <td><?php echo $meal['carbs']; ?></td>
                                    <td><?php echo $meal['fat']; ?></td>
                                    <td>
                                        <input type="hidden" name="meal_id" value="<?php echo $meal['id']; ?>">
                                        <button type="submit" name="update_meal" class="btn-action btn-edit">
                                            <i class="bi bi-pencil"></i> Edit
                                        </button>
                                        <button type="submit" name="delete_meal" class="btn-action btn-delete" onclick="return confirm('Are you sure you want to delete this meal?')">
                                            <i class="bi bi-trash"></i> Delete
                                        </button>
                                    </td>
                                </form>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-4">
                <i class="bi bi-egg-fried" style="font-size: 3rem; color: #94a3b8;"></i>
                <p class="mt-3" style="color: #94a3b8;">No meals added for this day. Start tracking your nutrition!</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>


document.addEventListener('DOMContentLoaded', function() {
    // Main search box fuzzy autocomplete
    const foodInput = document.getElementById('food_name_input');
    const suggestionsBox = document.getElementById('food-suggestions');
    let lastTerm = "";
    let blurTimeout = null;

    if (foodInput && suggestionsBox) {
        foodInput.addEventListener('input', function() {
            const term = this.value.trim();
            if (term.length < 2) {
                suggestionsBox.innerHTML = "";
                suggestionsBox.style.display = "none";
                return;
            }
            lastTerm = term;
            fetch('food_suggestions.php?term=' + encodeURIComponent(term))
                .then(res => res.json())
                .then(data => {
                    if (foodInput.value.trim() !== lastTerm) return; // Ignore out-of-order responses
                    suggestionsBox.innerHTML = "";
                    if (data.length > 0) {
                        data.forEach(food => {
                            const item = document.createElement('button');
                            item.type = "button";
                            item.className = "list-group-item list-group-item-action";
                            item.textContent = food;
                            item.onclick = function() {
                                foodInput.value = food;
                                suggestionsBox.innerHTML = "";
                                suggestionsBox.style.display = "none";
                            };
                            suggestionsBox.appendChild(item);
                        });
                        suggestionsBox.style.display = "block";
                    } else {
                        suggestionsBox.style.display = "none";
                    }
                });
        });

       // Prevent dropdown from closing before click
suggestionsBox.addEventListener('mousedown', function(e) {
    e.preventDefault(); // Stops blur from firing immediately
});

// Hide suggestions only when clicking outside both input & box
document.addEventListener('click', function(e) {
    if (!suggestionsBox.contains(e.target) && e.target !== foodInput) {
        suggestionsBox.innerHTML = "";
        suggestionsBox.style.display = "none";
    }
});

    }

    // Fuzzy autocomplete for edit fields in table
    document.querySelectorAll('.food-edit-input').forEach(function(editInput) {
        const editSuggestions = editInput.parentElement.querySelector('.food-edit-suggestions');
        let editLastTerm = "";
        let editBlurTimeout = null;

        editInput.addEventListener('input', function() {
            const term = this.value.trim();
            if (term.length < 2) {
                editSuggestions.innerHTML = "";
                editSuggestions.style.display = "none";
                return;
            }
            editLastTerm = term;
            fetch('food_suggestions.php?term=' + encodeURIComponent(term))
                .then(res => res.json())
                .then(data => {
                    if (editInput.value.trim() !== editLastTerm) return;
                    editSuggestions.innerHTML = "";
                    if (data.length > 0) {
                        data.forEach(food => {
                            const item = document.createElement('button');
                            item.type = "button";
                            item.className = "list-group-item list-group-item-action";
                            item.textContent = food;
                            item.onclick = function() {
                                editInput.value = food;
                                editSuggestions.innerHTML = "";
                                editSuggestions.style.display = "none";
                            };
                            editSuggestions.appendChild(item);
                        });
                        editSuggestions.style.display = "block";
                    } else {
                        editSuggestions.style.display = "none";
                    }
                });
        });

        editInput.addEventListener('blur', function() {
            editBlurTimeout = setTimeout(() => {
                editSuggestions.innerHTML = "";
                editSuggestions.style.display = "none";
            }, 150);
        });
        editSuggestions.addEventListener('mousedown', function() {
            if (editBlurTimeout) clearTimeout(editBlurTimeout);
        });
    });

    // Add hover effects to nutrition circles
    const circles = document.querySelectorAll('.nutrition-circle');
    circles.forEach(circle => {
        circle.addEventListener('mouseenter', function() {
            this.style.transform = 'scale(1.1)';
        });
        circle.addEventListener('mouseleave', function() {
            this.style.transform = 'scale(1)';
        });
    });

    // Add animation to form elements
    const formElements = document.querySelectorAll('.form-control');
    formElements.forEach((element, index) => {
        element.style.animationDelay = `${index * 0.1}s`;
        element.style.animation = 'fadeInUp 0.5s ease-out forwards';
    });

    // Auto-focus search input
    if (foodInput) {
        foodInput.focus();
    }
});
</script>

<?php
$page_content = ob_get_clean();
include("layout.php");
?>