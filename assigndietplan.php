<?php
$required_role = 'coach';
include("session_protect.php");
include("db.php");

if (!isset($_SESSION['coach_id'])) {
    header("Location: login.php");
    exit();
}

$coach_id = $_SESSION['coach_id'];
$selected_user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;

// ✅ Auto-delete expired diet plans and orphan items
$conn->query("DELETE FROM assigned_diet_plans WHERE end_date < CURDATE()");
$conn->query("DELETE adi FROM assigned_diet_items adi 
              LEFT JOIN assigned_diet_plans adp ON adi.plan_id = adp.id 
              WHERE adp.id IS NULL");

// Initialize session cart for diets
if (!isset($_SESSION['diet_cart'])) {
    $_SESSION['diet_cart'] = [];
}

// 📌 Fetch active users under this coach
$users = mysqli_query($conn, "
    SELECT u.id, u.name, u.email
    FROM user_plans p
    JOIN users u ON p.user_id = u.id
    WHERE p.coach_id = $coach_id AND p.status = 'active'
    ORDER BY u.name
");

// 📌 Fetch foods from existing foods table
$foods = mysqli_query($conn, "SELECT * FROM foods ORDER BY food_name");

// Initialize messages
$success = '';
$error   = '';
$warning = '';

// ---- FORM HANDLERS ----

// Add food to temporary cart
if (isset($_POST['add_temp'])) {
    $food_id   = intval($_POST['food_id']);
    $servings  = floatval($_POST['servings']);
    $meal_type = $_POST['meal_type'];

    $food = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM foods WHERE id=$food_id"));
    if ($food) {
        $_SESSION['diet_cart'][] = [
            'meal_type' => $meal_type,
            'food_id'   => $food['id'],
            'food_name' => $food['food_name'],
            'serving_size' => $food['serving_size'],
            'servings'  => $servings,
            'calories'  => $food['calories'] * $servings,
            'protein'   => $food['protein'] * $servings,
            'carbs'     => $food['carbs'] * $servings,
            'fat'       => $food['fat'] * $servings
        ];
    }
    header("Location: assigndietplan.php?user_id=$selected_user_id");
    exit();
}

// Remove food from cart
if (isset($_GET['remove'])) {
    $index = intval($_GET['remove']);
    if (isset($_SESSION['diet_cart'][$index])) {
        unset($_SESSION['diet_cart'][$index]);
        $_SESSION['diet_cart'] = array_values($_SESSION['diet_cart']); // reindex
    }
    header("Location: assigndietplan.php?user_id=$selected_user_id");
    exit();
}

// Final assign diet plan
if (isset($_POST['final_assign'])) {
    $user_id    = intval($_POST['user_id']);
    $start_date = $_POST['start_date'];
    $end_date   = $_POST['end_date'];

    if (!empty($_SESSION['diet_cart'])) {
        // ✅ Check if user already has an active diet
        $activeCheck = mysqli_query($conn, "
            SELECT * FROM assigned_diet_plans 
            WHERE user_id = $user_id AND end_date >= CURDATE()
            ORDER BY end_date DESC LIMIT 1
        ");
        if (mysqli_num_rows($activeCheck) > 0) {
            $activePlan = mysqli_fetch_assoc($activeCheck);
            $warning = "⚠️ This user already has an active diet until <b>{$activePlan['end_date']}</b>. 
                        You are assigning a new one before it expires.";
        }

        // Insert new plan
        mysqli_query($conn, "
            INSERT INTO assigned_diet_plans (user_id, coach_id, start_date, end_date)
            VALUES ($user_id, $coach_id, '$start_date', '$end_date')
        ");
        $plan_id = mysqli_insert_id($conn);

        // Insert items
        foreach ($_SESSION['diet_cart'] as $item) {
            mysqli_query($conn, "
                INSERT INTO assigned_diet_items (plan_id, meal_type, food_id, servings)
                VALUES ($plan_id, '{$item['meal_type']}', {$item['food_id']}, {$item['servings']})
            ");
        }

        // Clear cart
        $_SESSION['diet_cart'] = [];
        $success = "✅ Diet Plan assigned successfully!";
    } else {
        $error = "❌ Please add at least one food before assigning.";
    }
}

// Set page title for layout
$page_title = "Assign Diet Plan";

// Start output buffering
ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="page-title">Assign Diet Plan</h2>
    <div class="breadcrumb">
        <span class="text-muted">Dashboard &gt; Diet Plans &gt; Assign</span>
    </div>
</div>

<?php if (!empty($success)) echo "<div class='alert alert-success alert-dismissible fade show' role='alert'>$success<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>"; ?>
<?php if (!empty($error)) echo "<div class='alert alert-danger alert-dismissible fade show' role='alert'>$error<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>"; ?>
<?php if (!empty($warning)) echo "<div class='alert alert-warning alert-dismissible fade show' role='alert'>$warning<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>"; ?>

<!-- User Selection -->
<div class="card mb-4 shadow-sm">
    <div class="card-header bg-gradient-primary text-white">
        <h5 class="mb-0"><i class="fas fa-users me-2"></i> Step 1: Select User</h5>
    </div>
    <div class="card-body">
        <form>
            <div class="mb-3">
                <label class="form-label fw-bold">Select User:</label>
                <select name="user_id" class="form-select form-select-lg" required
                    onchange="window.location='assigndietplan.php?user_id='+this.value">
                    <option value="">-- Select a User to Assign Diet Plan --</option>
                    <?php mysqli_data_seek($users, 0); while ($u = mysqli_fetch_assoc($users)) { ?>
                        <option value="<?= $u['id']; ?>" <?= ($u['id']==$selected_user_id ? 'selected' : '') ?>>
                            <?= htmlspecialchars($u['name']); ?> (<?= $u['email']; ?>)
                        </option>
                    <?php } ?>
                </select>
            </div>
        </form>
    </div>
</div>

<?php if ($selected_user_id): ?>
<!-- Add Food -->
<div class="card mb-4 shadow-sm">
    <div class="card-header bg-gradient-success text-white">
        <h5 class="mb-0"><i class="fas fa-utensils me-2"></i> Step 2: Add Foods</h5>
    </div>
    <div class="card-body">
        <form method="POST">
            <input type="hidden" name="user_id" value="<?= $selected_user_id ?>">
            <div class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label fw-bold">Meal Type</label>
                    <select name="meal_type" class="form-select" required>
                        <option value="">Choose Meal</option>
                        <option value="morning">Breakfast</option>
                        <option value="lunch">Lunch</option>
                        <option value="snacks">Snacks</option>
                        <option value="dinner">Dinner</option>
                    </select>
                </div>
                <div class="col-md-5">
                    <label class="form-label fw-bold">Food</label>
                    <select name="food_id" class="form-select" required>
                        <option value="">Choose Food</option>
                        <?php mysqli_data_seek($foods, 0); while ($f = mysqli_fetch_assoc($foods)): ?>
                        <option value="<?= $f['id']; ?>">
                            <?= $f['food_name']; ?> (<?= $f['calories']; ?> kcal / <?= $f['serving_size']; ?>)
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold">Servings</label>
                    <input type="number" name="servings" step="0.1" min="0.1" class="form-control" placeholder="1.0" required>
                </div>
                <div class="col-md-2">
                    <button type="submit" name="add_temp" class="btn btn-success btn-lg w-100">
                        <i class="fas fa-plus me-2"></i> Add
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Review Cart -->
<?php if (!empty($_SESSION['diet_cart'])): ?>
<div class="card mb-4 shadow-sm">
    <div class="card-header bg-gradient-info text-white">
        <h5 class="mb-0"><i class="fas fa-shopping-cart me-2"></i> Step 3: Review Diet Plan</h5>
    </div>
    <div class="card-body">
        <h6 class="text-muted mb-3"><i class="fas fa-list me-2"></i>Current Diet Plan Preview</h6>
        <div class="table-responsive">
            <table class="table table-bordered table-hover">
                <thead class="table-dark">
                    <tr>
                        <th><i class="fas fa-utensil-spoon me-2"></i> Meal</th>
                        <th><i class="fas fa-apple-alt me-2"></i> Food</th>
                        <th><i class="fas fa-weight me-2"></i> Servings</th>
                        <th><i class="fas fa-fire me-2"></i> Calories</th>
                        <th><i class="fas fa-dumbbell me-2"></i> Protein</th>
                        <th><i class="fas fa-bread-slice me-2"></i> Carbs</th>
                        <th><i class="fas fa-oil-can me-2"></i> Fat</th>
                        <th><i class="fas fa-cog me-2"></i> Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $totals = ['calories'=>0, 'protein'=>0, 'carbs'=>0, 'fat'=>0];
                    foreach ($_SESSION['diet_cart'] as $i => $item): 
                        $totals['calories'] += $item['calories'];
                        $totals['protein']  += $item['protein'];
                        $totals['carbs']    += $item['carbs'];
                        $totals['fat']      += $item['fat'];
                    ?>
                    <tr>
                        <td><span class="badge bg-primary"><?= ucfirst($item['meal_type']); ?></span></td>
                        <td><?= $item['food_name']; ?></td>
                        <td class="text-center"><span class="badge bg-secondary"><?= $item['servings']; ?></span></td>
                        <td class="text-center"><?= round($item['calories']); ?></td>
                        <td class="text-center"><?= round($item['protein']); ?>g</td>
                        <td class="text-center"><?= round($item['carbs']); ?>g</td>
                        <td class="text-center"><?= round($item['fat']); ?>g</td>
                        <td class="text-center">
                            <a href="?user_id=<?= $selected_user_id ?>&remove=<?= $i ?>" 
                               class="btn btn-sm btn-outline-danger" 
                               onclick="return confirm('Remove this food item?')">
                                <i class="fas fa-trash-alt"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="table-secondary">
                    <tr>
                        <th colspan="3" class="text-end">Daily Total</th>
                        <th class="text-center"><?= round($totals['calories']); ?></th>
                        <th class="text-center"><?= round($totals['protein']); ?>g</th>
                        <th class="text-center"><?= round($totals['carbs']); ?>g</th>
                        <th class="text-center"><?= round($totals['fat']); ?>g</th>
                        <th></th>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- Final Assign -->
        <div class="card mt-4 border-primary">
            <div class="card-header bg-gradient-primary text-white">
                <h6 class="mb-0"><i class="fas fa-calendar-alt me-2"></i> Step 4: Set Diet Plan Duration</h6>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="user_id" value="<?= $selected_user_id ?>">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Start Date:</label>
                            <input type="date" name="start_date" class="form-control form-control-lg" 
                                   value="<?= date('Y-m-d'); ?>" min="<?= date('Y-m-d'); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">End Date:</label>
                            <input type="date" name="end_date" class="form-control form-control-lg" 
                                   value="<?= date('Y-m-d', strtotime('+30 days')); ?>" 
                                   min="<?= date('Y-m-d', strtotime('+1 day')); ?>" required>
                        </div>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" name="final_assign" class="btn btn-primary btn-lg">
                            <i class="fas fa-check-circle me-2"></i> ✅ Assign Diet Plan
                        </button>
                    </div>
                    
                    <div class="text-center mt-3">
                        <small class="text-muted">
                            <i class="fas fa-info-circle me-1"></i> 
                            This diet plan will be assigned to the selected user.
                        </small>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php else: ?>
<div class="card border-warning">
    <div class="card-body text-center py-4">
        <i class="fas fa-exclamation-triangle text-warning fa-3x mb-3"></i>
        <h5>No foods in plan yet</h5>
        <p class="text-muted">Add some foods above to create the diet plan.</p>
    </div>
</div>
<?php endif; ?>

<?php else: ?>
<div class="card border-info">
    <div class="card-body text-center py-5">
        <i class="fas fa-user-plus text-info fa-4x mb-3"></i>
        <h4>Select a User First</h4>
        <p class="text-muted">Please select a user from the dropdown above to start creating their diet plan.</p>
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

.bg-gradient-success {
    background: linear-gradient(135deg, var(--coach-success) 0%, #38a169 100%) !important;
}

.bg-gradient-info {
    background: linear-gradient(135deg, #4299e1 0%, #3182ce 100%) !important;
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

.btn-lg {
    padding: 0.75rem 1.5rem;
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
    font-size: 0.9em;
    padding: 0.5em 0.75em;
    border-radius: 6px;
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

.fa-3x {
    font-size: 2.5em;
}

.fa-4x {
    font-size: 3.5em;
}
</style>

<!-- JavaScript for enhanced functionality -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Set minimum end date based on start date
    const startDateInput = document.querySelector('input[name="start_date"]');
    const endDateInput = document.querySelector('input[name="end_date"]');
    
    if (startDateInput && endDateInput) {
        startDateInput.addEventListener('change', function() {
            const startDate = new Date(this.value);
            const nextDay = new Date(startDate);
            nextDay.setDate(nextDay.getDate() + 1);
            endDateInput.min = nextDay.toISOString().split('T')[0];
            
            if (new Date(endDateInput.value) <= startDate) {
                const defaultEnd = new Date(startDate);
                defaultEnd.setDate(defaultEnd.getDate() + 30);
                endDateInput.value = defaultEnd.toISOString().split('T')[0];
            }
        });
    }
    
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
});
</script>

<?php
$page_content = ob_get_clean();
include("coachlayout.php");
?>