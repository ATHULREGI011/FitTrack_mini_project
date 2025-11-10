<?php
session_start();
include("session_protect.php");
include("db.php");

// ✅ Check if admin or coach is logged in
if (!isset($_SESSION['admin_id']) && !isset($_SESSION['coach_id'])) {
    header("Location: login.php");
    exit();
}

// ✅ Validate and get user ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("❌ Invalid user ID.");
}
$user_id = intval($_GET['id']);

// ✅ Fetch user name
$user_result = mysqli_query($conn, "SELECT name FROM users WHERE id = $user_id");
if (!$user_result || mysqli_num_rows($user_result) === 0) {
    die("❌ User not found.");
}
$user = mysqli_fetch_assoc($user_result);

// ✅ Fetch meals joined with foods
$meals = mysqli_query($conn, "
    SELECT 
        m.meal_date,
        m.servings,
        f.food_name,
        f.calories * m.servings AS calories,
        f.protein * m.servings AS protein,
        f.carbs * m.servings AS carbs,
        f.fat * m.servings AS fat
    FROM meals m
    INNER JOIN foods f ON m.food_id = f.id
    WHERE m.user_id = $user_id
    ORDER BY m.meal_date DESC
");
if (!$meals) {
    die('❌ Error fetching meals: ' . mysqli_error($conn));
}

// ✅ Calculate summary statistics
$total_meals = mysqli_num_rows($meals);
$total_calories = 0;
$total_protein = 0;
$total_carbs = 0;
$total_fat = 0;
$meal_dates = [];

if ($total_meals > 0) {
    mysqli_data_seek($meals, 0); // Reset pointer
    while ($row = mysqli_fetch_assoc($meals)) {
        $total_calories += floatval($row['calories']);
        $total_protein += floatval($row['protein']);
        $total_carbs += floatval($row['carbs']);
        $total_fat += floatval($row['fat']);
        $meal_dates[] = $row['meal_date'];
    }
    mysqli_data_seek($meals, 0); // Reset pointer again for display
}

// ✅ Page Title
$page_title = "View User Meals";

// ✅ Capture Page Content
ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="page-title">
        <i class="fas fa-utensils me-2"></i>Meal Log
        <span class="text-muted fw-normal">of <?= htmlspecialchars($user['name']) ?></span>
    </h2>
    <div class="breadcrumb">
        <span class="text-muted">
            <?php if (isset($_SESSION['admin_id'])): ?>
                Dashboard &gt; Users &gt; Meals
            <?php elseif (isset($_SESSION['coach_id'])): ?>
                Dashboard &gt; Clients &gt; Meals
            <?php endif; ?>
        </span>
    </div>
</div>

<?php if (isset($_SESSION['admin_id'])): ?>
    <a class="btn btn-outline-primary mb-4" href="admindashboard.php">
        <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
    </a>
<?php elseif (isset($_SESSION['coach_id'])): ?>
    <a class="btn btn-outline-primary mb-4" href="coachdashboard.php">
        <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
    </a>
<?php endif; ?>

<!-- Summary Cards -->
<div class="row mb-4">
    <div class="col-md-3 mb-3">
        <div class="card bg-gradient-primary text-white shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="flex-grow-1">
                        <h6 class="card-title text-uppercase small">Total Meals</h6>
                        <h3 class="card-text fw-bold"><?= $total_meals ?></h3>
                    </div>
                    <div class="flex-shrink-0">
                        <i class="fas fa-utensils fa-2x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card bg-gradient-danger text-white shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="flex-grow-1">
                        <h6 class="card-title text-uppercase small">Total Calories</h6>
                        <h3 class="card-text fw-bold"><?= round($total_calories) ?></h3>
                    </div>
                    <div class="flex-shrink-0">
                        <i class="fas fa-fire fa-2x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card bg-gradient-info text-white shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="flex-grow-1">
                        <h6 class="card-title text-uppercase small">Total Protein</h6>
                        <h3 class="card-text fw-bold"><?= round($total_protein) ?>g</h3>
                    </div>
                    <div class="flex-shrink-0">
                        <i class="fas fa-dumbbell fa-2x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card bg-gradient-warning text-white shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="flex-grow-1">
                        <h6 class="card-title text-uppercase small">Meal Days</h6>
                        <h3 class="card-text fw-bold"><?= count(array_unique($meal_dates)) ?></h3>
                    </div>
                    <div class="flex-shrink-0">
                        <i class="fas fa-calendar-alt fa-2x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Nutrition Breakdown -->
<div class="row mb-4">
    <div class="col-md-12">
        <div class="card shadow-sm">
            <div class="card-header bg-gradient-secondary text-white">
                <h5 class="mb-0"><i class="fas fa-chart-pie me-2"></i>Nutrition Breakdown</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 text-center">
                        <div class="nutrition-card protein-card">
                            <div class="nutrition-icon bg-primary">
                                <i class="fas fa-dumbbell text-white"></i>
                            </div>
                            <h4 class="nutrition-value"><?= round($total_protein) ?>g</h4>
                            <p class="nutrition-label">Protein</p>
                            <div class="nutrition-percentage">
                                <?php 
                                $total_macros = $total_protein + $total_carbs + $total_fat;
                                $protein_percentage = $total_macros > 0 ? round(($total_protein / $total_macros) * 100) : 0;
                                ?>
                                <span class="badge bg-primary"><?= $protein_percentage ?>%</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 text-center">
                        <div class="nutrition-card carbs-card">
                            <div class="nutrition-icon bg-success">
                                <i class="fas fa-bread-slice text-white"></i>
                            </div>
                            <h4 class="nutrition-value"><?= round($total_carbs) ?>g</h4>
                            <p class="nutrition-label">Carbs</p>
                            <div class="nutrition-percentage">
                                <?php 
                                $carbs_percentage = $total_macros > 0 ? round(($total_carbs / $total_macros) * 100) : 0;
                                ?>
                                <span class="badge bg-success"><?= $carbs_percentage ?>%</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 text-center">
                        <div class="nutrition-card fat-card">
                            <div class="nutrition-icon bg-warning">
                                <i class="fas fa-oil-can text-white"></i>
                            </div>
                            <h4 class="nutrition-value"><?= round($total_fat) ?>g</h4>
                            <p class="nutrition-label">Fat</p>
                            <div class="nutrition-percentage">
                                <?php 
                                $fat_percentage = $total_macros > 0 ? round(($total_fat / $total_macros) * 100) : 0;
                                ?>
                                <span class="badge bg-warning"><?= $fat_percentage ?>%</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 text-center">
                        <div class="nutrition-card calories-card">
                            <div class="nutrition-icon bg-danger">
                                <i class="fas fa-fire text-white"></i>
                            </div>
                            <h4 class="nutrition-value"><?= round($total_calories) ?></h4>
                            <p class="nutrition-label">Calories</p>
                            <div class="nutrition-percentage">
                                <span class="badge bg-danger">Total</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if (mysqli_num_rows($meals) > 0): ?>
    <div class="card shadow-sm">
        <div class="card-header bg-gradient-secondary text-white">
            <h5 class="mb-0"><i class="fas fa-history me-2"></i>Meal History</h5>
        </div>
        <div class="card-body">
            
            <div class="table-responsive">
                <table class="table table-hover" id="mealsTable">
                    <thead class="table-light">
                        <tr>
                            <th><i class="fas fa-calendar me-1"></i> Date</th>
                            <th><i class="fas fa-utensils me-1"></i> Food Item</th>
                            <th><i class="fas fa-weight me-1"></i> Servings</th>
                            <th><i class="fas fa-fire me-1"></i> Calories</th>
                            <th><i class="fas fa-dumbbell me-1"></i> Protein (g)</th>
                            <th><i class="fas fa-bread-slice me-1"></i> Carbs (g)</th>
                            <th><i class="fas fa-oil-can me-1"></i> Fat (g)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = mysqli_fetch_assoc($meals)): 
                            $meal_date = strtotime($row['meal_date']);
                            $is_today = date('Y-m-d') == date('Y-m-d', $meal_date);
                            $is_yesterday = date('Y-m-d', strtotime('-1 day')) == date('Y-m-d', $meal_date);
                        ?>
                            <tr class="<?= $is_today ? 'table-success' : ($is_yesterday ? 'table-info' : '') ?>">
                                <td>
                                    <span class="d-block fw-bold"><?= date("d M Y", $meal_date) ?></span>
                                    <small class="text-muted"><?= date("l", $meal_date) ?></small>
                                </td>
                                <td><?= htmlspecialchars($row['food_name']) ?></td>
                                <td>
                                    <span class="badge bg-secondary"><?= $row['servings'] ?></span>
                                </td>
                                <td>
                                    <span class="badge bg-danger"><?= round($row['calories']) ?> kcal</span>
                                </td>
                                <td>
                                    <span class="badge bg-primary"><?= round($row['protein']) ?>g</span>
                                </td>
                                <td>
                                    <span class="badge bg-success"><?= round($row['carbs']) ?>g</span>
                                </td>
                                <td>
                                    <span class="badge bg-warning"><?= round($row['fat']) ?>g</span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            
             
        </div>
    </div>
<?php else: ?>
    <div class="card border-info">
        <div class="card-body text-center py-5">
            <i class="fas fa-utensils text-info fa-4x mb-3"></i>
            <h4>No Meals Recorded</h4>
            <p class="text-muted">This user hasn't recorded any meals yet.</p>
            <?php if (isset($_SESSION['coach_id'])): ?>
                <a href="assigndietplan.php?user_id=<?= $user_id ?>" class="btn btn-primary mt-2">
                    <i class="fas fa-plus me-2"></i>Assign Diet Plan
                </a>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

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

.bg-gradient-danger {
    background: linear-gradient(135deg, #e53e3e 0%, #c53030 100%) !important;
}

.bg-gradient-info {
    background: linear-gradient(135deg, #4299e1 0%, #3182ce 100%) !important;
}

.bg-gradient-warning {
    background: linear-gradient(135deg, #f6ad55 0%, #ed8936 100%) !important;
}

.bg-gradient-secondary {
    background: linear-gradient(135deg, #718096 0%, #4a5568 100%) !important;
}

.nutrition-card {
    padding: 1.5rem;
    border-radius: 12px;
    background: #f8f9fa;
    transition: transform 0.3s ease;
}

.nutrition-card:hover {
    transform: translateY(-5px);
}

.nutrition-icon {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 1rem;
    font-size: 1.5rem;
}

.nutrition-value {
    font-weight: 700;
    margin-bottom: 0.5rem;
    color: var(--coach-dark);
}

.nutrition-label {
    color: #718096;
    margin-bottom: 0.5rem;
    font-weight: 600;
}

.table th {
    border-top: none;
    background: linear-gradient(135deg, var(--coach-primary) 0%, var(--coach-secondary) 100%);
    color: white;
    font-weight: 600;
    padding: 1rem;
}

.table td {
    padding: 1rem;
    vertical-align: middle;
}

.badge {
    font-size: 0.85em;
    padding: 0.5em 0.75em;
    border-radius: 6px;
}

.btn {
    border-radius: 8px;
    font-weight: 600;
    transition: all 0.3s ease;
}

.breadcrumb {
    font-size: 0.9rem;
}

.text-muted {
    color: #718096 !important;
}

.fa-4x {
    font-size: 3.5em;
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
.card:nth-child(4) { animation-delay: 0.4s; }

@media (max-width: 768px) {
    .page-title {
        font-size: 1.5rem;
    }
    
    .card-body {
        padding: 1rem;
    }
    
    .table-responsive {
        font-size: 0.9rem;
    }
    
    .nutrition-card {
        padding: 1rem;
        margin-bottom: 1rem;
    }
}
</style>

<!-- JavaScript for enhanced functionality -->
<script>
function exportTableToCSV(filename) {
    var csv = [];
    var rows = document.querySelectorAll("#mealsTable tr");
    
    for (var i = 0; i < rows.length; i++) {
        var row = [], cols = rows[i].querySelectorAll("td, th");
        
        for (var j = 0; j < cols.length; j++) 
            row.push('"' + cols[j].innerText.replace(/"/g, '""') + '"');
        
        csv.push(row.join(","));        
    }
    
    // Download CSV file
    var csvFile = new Blob([csv.join("\n")], {type: "text/csv"});
    var downloadLink = document.createElement("a");
    downloadLink.download = filename;
    downloadLink.href = window.URL.createObjectURL(csvFile);
    downloadLink.style.display = "none";
    document.body.appendChild(downloadLink);
    downloadLink.click();
}

function printMealTable() {
    var printContents = document.getElementById('mealsTable').outerHTML;
    var originalContents = document.body.innerHTML;
    
    document.body.innerHTML = '<html><head><title>Meal Log - <?= htmlspecialchars($user['name']) ?></title><style>body{font-family:Arial,sans-serif}table{width:100%;border-collapse:collapse}th,td{padding:8px;text-align:left;border:1px solid #ddd}th{background-color:#f2f2f2}</style></head><body><h2>Meal Log - <?= htmlspecialchars($user['name']) ?></h2>' + printContents + '</body></html>';
    
    window.print();
    document.body.innerHTML = originalContents;
    window.location.reload();
}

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
</script>

<?php
// ✅ Save content into $page_content
$page_content = ob_get_clean();

// ✅ Load correct layout
if (isset($_SESSION['admin_id'])) {
    include("adminlayout.php");
} elseif (isset($_SESSION['coach_id'])) {
    include("coachlayout.php");
}
?>