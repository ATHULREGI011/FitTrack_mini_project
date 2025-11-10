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

// ✅ Auto-delete expired workout plans and orphan items
$conn->query("DELETE FROM assigned_workout_plans WHERE end_date < CURDATE()");
$conn->query("DELETE awi FROM assigned_workout_items awi 
              LEFT JOIN assigned_workout_plans awp ON awi.plan_id = awp.id 
              WHERE awp.id IS NULL");

// Initialize session cart for workouts
if (!isset($_SESSION['workout_cart'])) {
    $_SESSION['workout_cart'] = [];
}

// 📌 Fetch active users under this coach
$users = mysqli_query($conn, "
    SELECT u.id, u.name, u.email
    FROM user_plans p
    JOIN users u ON p.user_id = u.id
    WHERE p.coach_id = $coach_id AND p.status = 'active'
    ORDER BY u.name
");

// 📌 Fetch workouts from exercises_master
$workouts = mysqli_query($conn, "
    SELECT id, workout_type, name 
    FROM exercises_master 
    ORDER BY workout_type, name
");

// Initialize messages
$success = '';
$error   = '';
$warning = '';

// ---- FORM HANDLERS ----

// Add workout to temporary cart
if (isset($_POST['add_temp'])) {
    $workout_id = intval($_POST['workout_id']);
    $sets       = intval($_POST['sets']);
    $reps       = intval($_POST['reps']);
    $rest_seconds = isset($_POST['rest_seconds']) ? intval($_POST['rest_seconds']) : 60;
    $days       = isset($_POST['days']) ? $_POST['days'] : [];

    $workout = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM exercises_master WHERE id=$workout_id"));
    if ($workout && !empty($days)) {
        foreach ($days as $day) {
            $_SESSION['workout_cart'][] = [
                'exercise_id'   => $workout['id'],
                'exercise_name' => $workout['name'],
                'workout_type'  => $workout['workout_type'],
                'day_of_week'   => strtolower($day),
                'sets'          => $sets,
                'reps'          => $reps,
                'rest_seconds'  => $rest_seconds
            ];
        }
    }
    header("Location: assignworkoutplan.php?user_id=$selected_user_id");
    exit();
}

// Remove workout from cart
if (isset($_GET['remove'])) {
    $index = intval($_GET['remove']);
    if (isset($_SESSION['workout_cart'][$index])) {
        unset($_SESSION['workout_cart'][$index]);
        $_SESSION['workout_cart'] = array_values($_SESSION['workout_cart']); // reindex
    }
    header("Location: assignworkoutplan.php?user_id=$selected_user_id");
    exit();
}

// Final assign workout plan
if (isset($_POST['final_assign'])) {
    $user_id    = intval($_POST['user_id']);
    $start_date = $_POST['start_date'];
    $end_date   = $_POST['end_date'];

    if (!empty($_SESSION['workout_cart'])) {
        // ✅ Check if user already has an active workout plan
        $activeCheck = mysqli_query($conn, "
            SELECT * FROM assigned_workout_plans 
            WHERE user_id = $user_id AND end_date >= CURDATE()
            ORDER BY end_date DESC LIMIT 1
        ");
        if (mysqli_num_rows($activeCheck) > 0) {
            $activePlan = mysqli_fetch_assoc($activeCheck);
            $warning = "⚠️ This user already has an active workout plan until <b>{$activePlan['end_date']}</b>. 
                        You are assigning a new one before it expires.";
        }

        // Insert new workout plan
        mysqli_query($conn, "
            INSERT INTO assigned_workout_plans (user_id, coach_id, start_date, end_date)
            VALUES ($user_id, $coach_id, '$start_date', '$end_date')
        ");
        $plan_id = mysqli_insert_id($conn);

        // Insert workout items
        foreach ($_SESSION['workout_cart'] as $item) {
            mysqli_query($conn, "
                INSERT INTO assigned_workout_items (plan_id, exercise_id, day_of_week, sets, reps, rest_seconds)
                VALUES ($plan_id, {$item['exercise_id']}, '{$item['day_of_week']}', {$item['sets']}, {$item['reps']}, {$item['rest_seconds']})
            ");
        }

        // Clear cart
        $_SESSION['workout_cart'] = [];
        $success = "✅ Workout Plan assigned successfully!";
    } else {
        $error = "❌ Please add at least one workout before assigning.";
    }
}

// Set page title for layout
$page_title = "Assign Workout Plan";

// Start output buffering
ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="page-title">Assign Workout Plan</h2>
    <div class="breadcrumb">
        <span class="text-muted">Dashboard &gt; Workout Plans &gt; Assign</span>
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
                    onchange="window.location='assignworkoutplan.php?user_id='+this.value">
                    <option value="">-- Select a User to Assign Workout Plan --</option>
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
<!-- Add Workout -->
<div class="card mb-4 shadow-sm">
    <div class="card-header bg-gradient-success text-white">
        <h5 class="mb-0"><i class="fas fa-dumbbell me-2"></i> Step 2: Add Workouts</h5>
    </div>
    <div class="card-body">
        <form method="POST">
            <input type="hidden" name="user_id" value="<?= $selected_user_id ?>">
            <div class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label fw-bold">Select Workout</label>
                    <select name="workout_id" class="form-select" required>
                        <option value="">Choose Workout</option>
                        <?php 
                        mysqli_data_seek($workouts, 0); 
                        $current_type = "";
                        while ($w = mysqli_fetch_assoc($workouts)): 
                            if ($w['workout_type'] != $current_type) {
                                if ($current_type != "") echo "</optgroup>";
                                $current_type = $w['workout_type'];
                                echo "<optgroup label='".htmlspecialchars($current_type)."'>";
                            }
                        ?>
                        <option value="<?= $w['id']; ?>"><?= htmlspecialchars($w['name']); ?></option>
                        <?php endwhile; if ($current_type != "") echo "</optgroup>"; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold">Sets</label>
                    <input type="number" name="sets" class="form-control" value="3" min="1" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold">Reps</label>
                    <input type="number" name="reps" class="form-control" value="10" min="1" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold">Rest (sec)</label>
                    <input type="number" name="rest_seconds" class="form-control" value="60" min="0" required>
                </div>
            </div>
            <div class="row mt-3">
                <div class="col-12">
                    <label class="form-label fw-bold">Select Days</label>
                    <div class="days-checkbox-container">
                        <?php $daysOfWeek = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday']; ?>
                        <?php foreach ($daysOfWeek as $day): ?>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="checkbox" name="days[]" value="<?= $day ?>" id="<?= $day ?>">
                                <label class="form-check-label" for="<?= $day ?>"><?= $day ?></label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <div class="mt-3">
                <button type="submit" name="add_temp" class="btn btn-success btn-lg">
                    <i class="fas fa-plus me-2"></i> Add Workout
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Review Cart -->
<?php if (!empty($_SESSION['workout_cart'])): ?>
<div class="card mb-4 shadow-sm">
    <div class="card-header bg-gradient-info text-white">
        <h5 class="mb-0"><i class="fas fa-shopping-cart me-2"></i> Step 3: Review Workout Plan</h5>
    </div>
    <div class="card-body">
        <h6 class="text-muted mb-3"><i class="fas fa-list me-2"></i>Current Workout Plan Preview</h6>
        <div class="table-responsive">
            <table class="table table-bordered table-hover">
                <thead class="table-dark">
                    <tr>
                        <th><i class="fas fa-layer-group me-2"></i> Type</th>
                        <th><i class="fas fa-running me-2"></i> Exercise</th>
                        <th><i class="fas fa-calendar-day me-2"></i> Day</th>
                        <th><i class="fas fa-redo me-2"></i> Sets</th>
                        <th><i class="fas fa-repeat me-2"></i> Reps</th>
                        <th><i class="fas fa-clock me-2"></i> Rest</th>
                        <th><i class="fas fa-cog me-2"></i> Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($_SESSION['workout_cart'] as $i => $item): ?>
                    <tr>
                        <td><span class="badge bg-secondary"><?= ucfirst($item['workout_type']); ?></span></td>
                        <td><?= $item['exercise_name']; ?></td>
                        <td><span class="badge bg-primary"><?= ucfirst($item['day_of_week']); ?></span></td>
                        <td class="text-center"><span class="badge bg-success"><?= $item['sets']; ?></span></td>
                        <td class="text-center"><span class="badge bg-info"><?= $item['reps']; ?></span></td>
                        <td class="text-center"><?= $item['rest_seconds']; ?>s</td>
                        <td class="text-center">
                            <a href="?user_id=<?= $selected_user_id ?>&remove=<?= $i ?>" 
                               class="btn btn-sm btn-outline-danger" 
                               onclick="return confirm('Remove this workout?')">
                                <i class="fas fa-trash-alt"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Final Assign -->
        <div class="card mt-4 border-primary">
            <div class="card-header bg-gradient-primary text-white">
                <h6 class="mb-0"><i class="fas fa-calendar-alt me-2"></i> Step 4: Set Workout Plan Duration</h6>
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
                            <i class="fas fa-check-circle me-2"></i> ✅ Assign Workout Plan
                        </button>
                    </div>
                    
                    <div class="text-center mt-3">
                        <small class="text-muted">
                            <i class="fas fa-info-circle me-1"></i> 
                            This workout plan will be assigned to the selected user.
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
        <h5>No workouts in plan yet</h5>
        <p class="text-muted">Add some workouts above to create the workout plan.</p>
    </div>
</div>
<?php endif; ?>

<?php else: ?>
<div class="card border-info">
    <div class="card-body text-center py-5">
        <i class="fas fa-user-plus text-info fa-4x mb-3"></i>
        <h4>Select a User First</h4>
        <p class="text-muted">Please select a user from the dropdown above to start creating their workout plan.</p>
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

.days-checkbox-container {
    display: flex;
    flex-wrap: wrap;
    gap: 15px;
    background: rgba(0, 0, 0, 0.03);
    padding: 15px;
    border-radius: 8px;
    border: 1px solid #e2e8f0;
}

.form-check-inline {
    margin-right: 0;
}

.form-check-input {
    width: 20px;
    height: 20px;
    margin-top: 0;
    cursor: pointer;
}

.form-check-input:checked {
    background-color: var(--coach-primary);
    border-color: var(--coach-primary);
}

.form-check-label {
    margin-left: 0.5rem;
    cursor: pointer;
    user-select: none;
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
    
    // Validate that at least one day is selected before adding workout
    const addTempButton = document.querySelector('button[name="add_temp"]');
    if (addTempButton) {
        addTempButton.closest('form').addEventListener('submit', function(e) {
            const checkboxes = this.querySelectorAll('input[name="days[]"]:checked');
            if (checkboxes.length === 0) {
                e.preventDefault();
                alert('Please select at least one day for the workout.');
                return false;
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