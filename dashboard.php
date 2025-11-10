<?php
$required_role = 'user';
include("session_protect.php");
include("db.php");

error_reporting(E_ALL);
ini_set('display_errors', 1);

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

$user_id = intval($_SESSION['user_id']);

// Profile
$profile = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT u.email, u.role, p.photo_path 
    FROM users u
    LEFT JOIN user_profile p ON u.id = p.user_id 
    WHERE u.id = $user_id
"));

// Redirect if profile missing
$check_profile = mysqli_query($conn, "SELECT * FROM user_profile WHERE user_id = $user_id LIMIT 1");
if (!$check_profile || mysqli_num_rows($check_profile) === 0) {
    header("Location: profile_form.php");
    exit();
}

// Workouts
$result = mysqli_query($conn, "
    SELECT w.id, w.workout_date, w.duration, w.calories, e.name AS workout_type
    FROM workouts w
    LEFT JOIN exercises_master e ON w.exercise_id = e.id
    WHERE w.user_id = $user_id
    ORDER BY w.workout_date DESC
");
$total_workouts = $result ? mysqli_num_rows($result) : 0;

// Meal goals
$today = date('Y-m-d');
$goals_query = mysqli_query($conn, "SELECT calorie_goal, protein_goal FROM user_profile WHERE user_id = $user_id");
$user_goals = mysqli_fetch_assoc($goals_query);

// Meals today
$meal_result = mysqli_query($conn, "
    SELECT 
        COALESCE(SUM(f.calories * m.servings), 0) AS total_cal, 
        COALESCE(SUM(f.protein * m.servings), 0) AS total_protein
    FROM meals m
    JOIN foods f ON m.food_id = f.id
    WHERE m.user_id = $user_id AND m.meal_date = '$today'
");
$meal_data = mysqli_fetch_assoc($meal_result);
$total_cal = intval($meal_data['total_cal'] ?? 0);
$total_protein = intval($meal_data['total_protein'] ?? 0);

// Calculate percentages and remaining amounts
$cal_percentage = min(100, round(($total_cal / max(1, $user_goals['calorie_goal'])) * 100));
$protein_percentage = min(100, round(($total_protein / max(1, $user_goals['protein_goal'])) * 100));
$cal_remaining = max(0, $user_goals['calorie_goal'] - $total_cal);
$protein_remaining = max(0, $user_goals['protein_goal'] - $total_protein);

// Page setup
$page_title = "Dashboard - FitTrack";

// INJECT CSS INTO LAYOUT HEAD
ob_start();
?>
<style>
/* DASHBOARD ENHANCED STYLING TO MATCH GYM THEME */
.dashboard-container {
    padding: 2rem;
    max-width: 100%;
    margin-top: 0; /* Ensure no top margin */
}

/* Ensure content starts right below header */
.main-content {
    padding-top: 0 !important;
    margin-top: 0 !important;
}

.dashboard-header {
    background: linear-gradient(135deg, rgba(230, 92, 0, 0.1) 0%, rgba(249, 168, 38, 0.1) 100%);
    border: 1px solid rgba(255, 165, 0, 0.2);
    border-radius: 20px;
    padding: 2.5rem;
    margin-bottom: 2rem;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
    position: relative;
    overflow: hidden;
    backdrop-filter: blur(10px);
}

.dashboard-header::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(135deg, #e65c00 0%, #F9A826 100%);
}

.dashboard-title {
    font-size: 2.5rem;
    font-weight: 800;
    background: linear-gradient(135deg, #e65c00 0%, #F9A826 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    margin-bottom: 0.5rem;
}

.dashboard-subtitle {
    color: #94a3b8;
    font-size: 1.1rem;
    font-weight: 500;
}

/* ENHANCED CARDS */
.dashboard-card {
    background: rgba(30, 30, 30, 0.7);
    border: 1px solid rgba(255, 165, 0, 0.2);
    border-radius: 20px;
    padding: 2rem;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
    height: 100%;
    backdrop-filter: blur(10px);
}

.dashboard-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
    border-color: rgba(255, 165, 0, 0.4);
}

.dashboard-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
}

.dashboard-card.workouts::before {
    background: linear-gradient(135deg, #e65c00 0%, #F9A826 100%);
}

.dashboard-card.calories::before {
    background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
}

.dashboard-card.protein::before {
    background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
}

.dashboard-icon {
    width: 70px;
    height: 70px;
    border-radius: 18px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2rem;
    margin-bottom: 1.5rem;
    background: rgba(255, 255, 255, 0.1);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.1);
}

.dashboard-icon.workouts { 
    background: linear-gradient(135deg, rgba(230, 92, 0, 0.2) 0%, rgba(249, 168, 38, 0.2) 100%);
    color: #ffa500;
}

.dashboard-icon.calories { 
    background: linear-gradient(135deg, rgba(67, 233, 123, 0.2) 0%, rgba(56, 249, 215, 0.2) 100%);
    color: #43e97b;
}

.dashboard-icon.protein { 
    background: linear-gradient(135deg, rgba(240, 147, 251, 0.2) 0%, rgba(245, 87, 108, 0.2) 100%);
    color: #f093fb;
}

.dashboard-card-title {
    font-size: 0.9rem;
    font-weight: 600;
    color: #94a3b8;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 0.75rem;
}

.dashboard-card-value {
    font-size: 2.8rem;
    font-weight: 800;
    color: #e2e8f0;
    margin-bottom: 1.5rem;
    line-height: 1;
}

.dashboard-card-subtitle {
    font-size: 0.9rem;
    color: #94a3b8;
}

/* PROGRESS BARS */
.dashboard-progress-section {
    margin-top: 1.5rem;
}

.dashboard-progress-stats {
    display: flex;
    justify-content: space-between;
    margin-bottom: 0.75rem;
    font-size: 0.9rem;
    font-weight: 600;
}

.dashboard-consumed { 
    color: #43e97b;
}

.dashboard-goal { 
    color: #4facfe;
}

.dashboard-remaining {
    color: #f59e0b;
    font-size: 0.8rem;
    margin-bottom: 1rem;
    padding: 0.6rem 1rem;
    background: rgba(245, 158, 11, 0.1);
    border-radius: 12px;
    border: 1px solid rgba(245, 158, 11, 0.2);
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.dashboard-remaining.achieved {
    background: rgba(16, 185, 129, 0.1);
    border-color: rgba(16, 185, 129, 0.2);
    color: #10b981;
}

.dashboard-progress {
    height: 14px;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 10px;
    overflow: hidden;
    border: 1px solid rgba(255, 255, 255, 0.05);
}

.dashboard-progress-bar {
    height: 100%;
    border-radius: 10px;
    transition: width 1s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
}

.dashboard-progress-bar::after {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
    animation: dashboard-shimmer 2s infinite;
}

@keyframes dashboard-shimmer {
    0% { transform: translateX(-100%); }
    100% { transform: translateX(100%); }
}

.dashboard-calories-bar { 
    background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
}

.dashboard-protein-bar { 
    background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
}

/* TABLE SECTION */
.dashboard-table-section {
    background: rgba(30, 30, 30, 0.7);
    border: 1px solid rgba(255, 165, 0, 0.2);
    border-radius: 20px;
    padding: 2.5rem;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
    margin-top: 2rem;
    backdrop-filter: blur(10px);
}

.dashboard-section-title {
    font-size: 1.8rem;
    font-weight: 700;
    color: #e2e8f0;
    margin-bottom: 2rem;
    display: flex;
    align-items: center;
    gap: 0.75rem;
    background: linear-gradient(135deg, #e65c00 0%, #F9A826 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

/* ENHANCED TABLE STYLES */
.dashboard-table {
    width: 100%;
    background: transparent;
    border-radius: 15px;
    overflow: hidden;
    border-collapse: separate;
    border-spacing: 0;
    color: #e2e8f0;
}

.dashboard-table thead {
    background: linear-gradient(135deg, rgba(230, 92, 0, 0.3) 0%, rgba(249, 168, 38, 0.3) 100%);
    backdrop-filter: blur(10px);
}

.dashboard-table thead th {
    color: #e2e8f0;
    font-weight: 600;
    font-size: 0.9rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    padding: 1.25rem 1.5rem;
    border: none;
    background: none;
}

.dashboard-table tbody tr {
    background: rgba(255, 255, 255, 0.03);
    border-bottom: 1px solid rgba(255, 165, 0, 0.1);
    transition: all 0.2s ease;
}

.dashboard-table tbody tr:hover {
    background: rgba(255, 165, 0, 0.05);
    transform: scale(1.01);
}

.dashboard-table td {
    padding: 1.25rem 1.5rem;
    color: #e2e8f0;
    font-weight: 500;
    border: none;
    vertical-align: middle;
    background: none;
}

.dashboard-buttons {
    display: flex;
    gap: 0.75rem;
}

.dashboard-btn {
    padding: 0.6rem 1.2rem;
    border-radius: 10px;
    font-weight: 600;
    font-size: 0.85rem;
    text-decoration: none;
    transition: all 0.2s ease;
    border: none;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}

.dashboard-btn-edit {
    background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
    color: white;
}

.dashboard-btn-edit:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(79, 172, 254, 0.4);
    color: white;
}

.dashboard-btn-delete {
    background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
    color: white;
}

.dashboard-btn-delete:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(245, 101, 108, 0.4);
    color: white;
}

.dashboard-no-workouts {
    text-align: center;
    padding: 3rem;
    color: #94a3b8;
    font-size: 1.1rem;
}

.dashboard-no-workouts p:first-child {
    font-size: 3rem;
    margin-bottom: 1rem;
}

/* QUICK ACTION BUTTONS */
.dashboard-actions {
    display: flex;
    gap: 1rem;
    margin-top: 2rem;
    flex-wrap: wrap;
}

.dashboard-action-btn {
    padding: 1rem 1.5rem;
    border-radius: 12px;
    background: linear-gradient(135deg, rgba(230, 92, 0, 0.1) 0%, rgba(249, 168, 38, 0.1) 100%);
    border: 1px solid rgba(255, 165, 0, 0.2);
    color: #e2e8f0;
    text-decoration: none;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 0.75rem;
    transition: all 0.3s ease;
    flex: 1;
    min-width: 200px;
    backdrop-filter: blur(10px);
}

.dashboard-action-btn:hover {
    background: linear-gradient(135deg, rgba(230, 92, 0, 0.2) 0%, rgba(249, 168, 38, 0.2) 100%);
    border-color: rgba(255, 165, 0, 0.4);
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(230, 92, 0, 0.2);
    color: #e2e8f0;
    text-decoration: none;
}

/* RESPONSIVE DESIGN */
@media (max-width: 992px) {
    .dashboard-container {
        padding: 1.5rem;
    }
    
    .dashboard-title {
        font-size: 2rem;
    }
    
    .dashboard-card-value {
        font-size: 2.2rem;
    }
    
    .dashboard-buttons {
        flex-direction: column;
    }
    
    .dashboard-action-btn {
        min-width: 100%;
    }
}

@media (max-width: 768px) {
    .dashboard-container {
        padding: 1rem;
    }
    
    .dashboard-header {
        padding: 1.5rem;
    }
    
    .dashboard-title {
        font-size: 1.8rem;
    }
    
    .dashboard-card {
        padding: 1.5rem;
    }
    
    .dashboard-table-section {
        padding: 1.5rem;
    }
    
    .dashboard-table thead th,
    .dashboard-table td {
        padding: 1rem;
    }
}

/* ANIMATIONS */
@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.dashboard-card {
    animation: fadeInUp 0.6s ease-out;
}

.dashboard-card:nth-child(2) {
    animation-delay: 0.1s;
}

.dashboard-card:nth-child(3) {
    animation-delay: 0.2s;
}

.dashboard-table-section {
    animation: fadeInUp 0.6s ease-out 0.3s both;
}
</style>
<?php
$additional_head_content = ob_get_clean();

ob_start();
?>

<!-- Enhanced Dashboard Content -->
<div class="dashboard-container">
    <div class="dashboard-header">
        <h1 class="dashboard-title">Welcome back, <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?>!</h1>
        <p class="dashboard-subtitle">Track your progress and crush your fitness goals</p>
        
        <!-- Quick Action Buttons -->
        <div class="dashboard-actions">
            <a href="addworkout.php" class="dashboard-action-btn">
                <i class="bi bi-plus-circle"></i> Log Workout
            </a>
            <a href="mealtracker.php" class="dashboard-action-btn">
                <i class="bi bi-egg-fried"></i> Track Meal
            </a>
            <a href="track_progress.php" class="dashboard-action-btn">
                <i class="bi bi-graph-up"></i> Record Progress
            </a>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="row g-4 mb-4">
        <!-- Total Workouts -->
        <div class="col-lg-4 col-md-6 col-12">
            <div class="dashboard-card workouts">
                <div class="dashboard-icon workouts">💪</div>
                <div class="dashboard-card-title">Total Workouts</div>
                <div class="dashboard-card-value"><?php echo $total_workouts; ?></div>
                <div class="dashboard-card-subtitle">Keep pushing forward!</div>
            </div>
        </div>

        <!-- Calories Card -->
        <div class="col-lg-4 col-md-6 col-12">
            <div class="dashboard-card calories">
                <div class="dashboard-icon calories">🔥</div>
                <div class="dashboard-card-title">Daily Calories</div>
                <div class="dashboard-card-value"><?php echo $total_cal; ?><span style="font-size: 1rem; color: #94a3b8;">kcal</span></div>
                
                <div class="dashboard-progress-section">
                    <div class="dashboard-progress-stats">
                        <span class="dashboard-consumed">Consumed: <?php echo $total_cal; ?>kcal</span>
                        <span class="dashboard-goal">Goal: <?php echo $user_goals['calorie_goal']; ?>kcal</span>
                    </div>
                    
                    <?php if ($cal_remaining > 0): ?>
                        <div class="dashboard-remaining">
                            <i class="bi bi-target"></i> <?php echo $cal_remaining; ?> calories remaining
                        </div>
                    <?php else: ?>
                        <div class="dashboard-remaining achieved">
                            <i class="bi bi-check-circle"></i> Daily goal achieved!
                        </div>
                    <?php endif; ?>
                    
                    <div class="dashboard-progress">
                        <div class="dashboard-progress-bar dashboard-calories-bar" style="width: <?php echo $cal_percentage; ?>%"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Protein Card -->
        <div class="col-lg-4 col-md-6 col-12">
            <div class="dashboard-card protein">
                <div class="dashboard-icon protein">🥩</div>
                <div class="dashboard-card-title">Daily Protein</div>
                <div class="dashboard-card-value"><?php echo $total_protein; ?><span style="font-size: 1rem; color: #94a3b8;">g</span></div>
                
                <div class="dashboard-progress-section">
                    <div class="dashboard-progress-stats">
                        <span class="dashboard-consumed">Consumed: <?php echo $total_protein; ?>g</span>
                        <span class="dashboard-goal">Goal: <?php echo $user_goals['protein_goal']; ?>g</span>
                    </div>
                    
                    <?php if ($protein_remaining > 0): ?>
                        <div class="dashboard-remaining">
                            <i class="bi bi-target"></i> <?php echo $protein_remaining; ?>g protein remaining
                        </div>
                    <?php else: ?>
                        <div class="dashboard-remaining achieved">
                            <i class="bi bi-check-circle"></i> Daily goal achieved!
                        </div>
                    <?php endif; ?>
                    
                    <div class="dashboard-progress">
                        <div class="dashboard-progress-bar dashboard-protein-bar" style="width: <?php echo $protein_percentage; ?>%"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Workouts Table -->
    <div class="dashboard-table-section">
        <h2 class="dashboard-section-title">
            <i class="bi bi-lightning-charge"></i> Your Recent Workouts
        </h2>
        
        <?php if ($result && $total_workouts > 0): ?>
            <div class="table-responsive">
                <table class="dashboard-table">
                    <thead>
                        <tr>
                            <th><i class="bi bi-calendar"></i> Date</th>
                            <th><i class="bi bi-activity"></i> Workout Type</th>
                            <th><i class="bi bi-clock"></i> Duration</th>
                            <th><i class="bi bi-fire"></i> Calories</th>
                            <th><i class="bi bi-gear"></i> Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        // Reset pointer to beginning for the second iteration
                        mysqli_data_seek($result, 0);
                        while ($row = mysqli_fetch_assoc($result)): 
                        ?>
                            <tr>
                                <td><?php echo date('M j, Y', strtotime($row['workout_date'])); ?></td>
                                <td><strong><?php echo htmlspecialchars($row['workout_type']); ?></strong></td>
                                <td><?php echo htmlspecialchars($row['duration']); ?> min</td>
                                <td><?php echo htmlspecialchars($row['calories']); ?> kcal</td>
                                <td>
                                    <div class="dashboard-buttons">
                                        <a href="editworkout.php?id=<?php echo (int)$row['id']; ?>" class="dashboard-btn dashboard-btn-edit">
                                            <i class="bi bi-pencil"></i> Edit
                                        </a>
                                        <a href="deleteworkout.php?id=<?php echo (int)$row['id']; ?>" 
                                           class="dashboard-btn dashboard-btn-delete" 
                                           onclick="return confirm('Are you sure you want to delete this workout?');">
                                            <i class="bi bi-trash"></i> Delete
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="dashboard-no-workouts">
                <p>📊</p>
                <p>No workouts logged yet. Start your fitness journey today!</p>
                <a href="addworkout.php" class="dashboard-btn dashboard-btn-edit mt-3">
                    <i class="bi bi-plus-circle"></i> Add Your First Workout
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Dashboard enhancements
document.addEventListener('DOMContentLoaded', function() {
    // Animate progress bars on load
    const progressBars = document.querySelectorAll('.dashboard-progress-bar');
    progressBars.forEach(bar => {
        const width = bar.style.width;
        bar.style.width = '0';
        setTimeout(() => {
            bar.style.width = width;
        }, 500);
    });

    // Add hover effects to cards
    const cards = document.querySelectorAll('.dashboard-card');
    cards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-8px) scale(1.02)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0) scale(1)';
        });
    });
    
    // Add pulse animation to action buttons
    const actionBtns = document.querySelectorAll('.dashboard-action-btn');
    actionBtns.forEach(btn => {
        btn.addEventListener('mouseenter', function() {
            this.style.boxShadow = '0 8px 25px rgba(230, 92, 0, 0.3)';
        });
        
        btn.addEventListener('mouseleave', function() {
            this.style.boxShadow = '0 5px 15px rgba(230, 92, 0, 0.2)';
        });
    });
});
</script>

<?php
$page_content = ob_get_clean();
include("layout.php");
?>