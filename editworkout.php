<?php
include("session_protect.php");
include("db.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Validate ID
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    die("Invalid workout ID.");
}

// Fetch workout with joined exercise name
$query = mysqli_query($conn, "
    SELECT w.*, em.name AS exercise_name 
    FROM workouts w
    LEFT JOIN exercises_master em ON w.exercise_id = em.id
    WHERE w.id = '$id' AND w.user_id = '{$_SESSION['user_id']}'
");
$data = mysqli_fetch_assoc($query);
if (!$data) {
    die("Workout not found or you don't have permission to edit it.");
}

// Handle form submission
$error = "";
$success = "";
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $workout_type = trim($_POST['type'] ?? '');
    $duration = floatval($_POST['duration'] ?? 0);
    $calories = floatval($_POST['calories'] ?? 0);
    $workout_date = mysqli_real_escape_string($conn, $_POST['date'] ?? '');

    if ($workout_type && $duration && $calories && $workout_date) {
        // Find exercise_id
        $workout_type_esc = mysqli_real_escape_string($conn, $workout_type);
        $sel = mysqli_query($conn, "SELECT id FROM exercises_master WHERE name='$workout_type_esc' LIMIT 1");
        if ($sel && mysqli_num_rows($sel) > 0) {
            $row = mysqli_fetch_assoc($sel);
            $exercise_id = intval($row['id']);
        } else {
            // If not exists, create
            $category = in_array($workout_type, ['Running','Walking','Cycling','Swimming']) ? 'cardio' :
                        ($workout_type === 'Yoga' ? 'flexibility' : 'strength');
            $category_esc = mysqli_real_escape_string($conn, $category);
            $muscle_group_esc = mysqli_real_escape_string($conn, $workout_type);
            $desc_esc = mysqli_real_escape_string($conn, "Added via editworkout");

            $ins = "INSERT INTO exercises_master (workout_type, name, category, equipment, muscle_group, description)
                    VALUES ('$category_esc', '$workout_type_esc', '$category_esc', NULL, '$muscle_group_esc', '$desc_esc')";
            mysqli_query($conn, $ins);
            $exercise_id = mysqli_insert_id($conn);
        }

        // Update workout
        $update = "UPDATE workouts 
                   SET exercise_id='$exercise_id', duration='$duration', calories='$calories', workout_date='$workout_date' 
                   WHERE id='$id' AND user_id='{$_SESSION['user_id']}'";
        if (mysqli_query($conn, $update)) {
            $success = "Workout updated successfully!";
            // Update the data array to reflect changes
            $data['exercise_name'] = $workout_type;
            $data['duration'] = $duration;
            $data['calories'] = $calories;
            $data['workout_date'] = $workout_date;
        } else {
            $error = "Error updating workout: " . mysqli_error($conn);
        }
    } else {
        $error = "All fields are required.";
    }
}

// Page setup
$page_title = "Edit Workout - FitTrack";

// INJECT CSS INTO LAYOUT HEAD
ob_start();
?>
<style>
/* ENHANCED EDIT WORKOUT STYLING */
.edit-workout-container {
    padding: 2rem;
    max-width: 800px;
    margin: 0 auto;
}

.edit-workout-card {
    background: rgba(20, 20, 20, 0.8);
    backdrop-filter: blur(20px);
    border: 1px solid rgba(255, 165, 0, 0.2);
    border-radius: 24px;
    padding: 3rem;
    box-shadow: 
        0 20px 40px rgba(0, 0, 0, 0.4),
        0 0 80px rgba(230, 92, 0, 0.1);
    position: relative;
    overflow: hidden;
}

.edit-workout-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(135deg, #e65c00 0%, #F9A826 100%);
}

.edit-workout-card::after {
    content: '';
    position: absolute;
    top: -50%;
    left: -50%;
    width: 200%;
    height: 200%;
    background: conic-gradient(
        transparent, 
        rgba(230, 92, 0, 0.05), 
        transparent 30%
    );
    animation: rotate 20s linear infinite;
    pointer-events: none;
    z-index: -1;
}

@keyframes rotate {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

.edit-workout-header {
    text-align: center;
    margin-bottom: 2.5rem;
}

.edit-workout-title {
    font-size: 2.5rem;
    font-weight: 800;
    background: linear-gradient(135deg, #e65c00 0%, #F9A826 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    margin-bottom: 0.5rem;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.75rem;
}

.edit-workout-subtitle {
    color: #94a3b8;
    font-size: 1.1rem;
    font-weight: 500;
}

.workout-icon {
    width: 80px;
    height: 80px;
    background: linear-gradient(135deg, rgba(230, 92, 0, 0.2) 0%, rgba(249, 168, 38, 0.2) 100%);
    border-radius: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2.5rem;
    margin: 0 auto 1.5rem;
    border: 1px solid rgba(255, 165, 0, 0.3);
    backdrop-filter: blur(10px);
}

.form-floating {
    margin-bottom: 1.5rem;
    position: relative;
}

.form-control, .form-select {
    background: rgba(30, 30, 30, 0.7);
    border: 2px solid rgba(255, 165, 0, 0.1);
    border-radius: 16px;
    color: #ffffff;
    font-size: 1rem;
    font-weight: 500;
    padding: 1.2rem 1rem;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    backdrop-filter: blur(10px);
    height: calc(3.5rem + 2px);
}

.form-control:focus, .form-select:focus {
    background: rgba(30, 30, 30, 0.9);
    border-color: #e65c00;
    box-shadow: 
        0 0 0 4px rgba(230, 92, 0, 0.1),
        0 8px 32px rgba(230, 92, 0, 0.2);
    color: #ffffff;
    transform: translateY(-2px);
}

.form-control::placeholder, .form-select option {
    color: #94a3b8;
}

.form-floating > label {
    color: #94a3b8;
    font-weight: 600;
    font-size: 0.9rem;
    padding: 1rem 1rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.form-floating > .form-control:focus ~ label,
.form-floating > .form-control:not(:placeholder-shown) ~ label,
.form-floating > .form-select ~ label {
    color: #e65c00;
    transform: scale(0.85) translateY(-0.5rem) translateX(0.15rem);
}

.calories-readonly {
    background: rgba(16, 185, 129, 0.1) !important;
    border-color: rgba(16, 185, 129, 0.3) !important;
    cursor: not-allowed;
    position: relative;
}

.calories-readonly::after {
    content: '🔒 Auto-calculated';
    position: absolute;
    right: 1rem;
    top: 50%;
    transform: translateY(-50%);
    font-size: 0.8rem;
    color: #10b981;
    background: rgba(16, 185, 129, 0.1);
    padding: 0.25rem 0.5rem;
    border-radius: 6px;
    border: 1px solid rgba(16, 185, 129, 0.2);
}

.form-buttons {
    display: flex;
    gap: 1rem;
    margin-top: 2rem;
}

.btn-update {
    background: linear-gradient(135deg, #e65c00 0%, #F9A826 100%);
    border: none;
    border-radius: 16px;
    color: white;
    font-weight: 700;
    font-size: 1.1rem;
    padding: 1.2rem 2.5rem;
    flex: 2;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    text-transform: uppercase;
    letter-spacing: 0.5px;
    position: relative;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
}

.btn-update:hover {
    transform: translateY(-3px);
    box-shadow: 
        0 12px 24px rgba(230, 92, 0, 0.3),
        0 0 40px rgba(249, 168, 38, 0.2);
    color: white;
}

.btn-update:active {
    transform: translateY(-1px);
}

.btn-update:disabled {
    opacity: 0.6;
    cursor: not-allowed;
    transform: none !important;
    box-shadow: none !important;
}

.btn-cancel {
    background: rgba(100, 100, 100, 0.2);
    border: 2px solid rgba(100, 100, 100, 0.3);
    border-radius: 16px;
    color: #9ca3af;
    font-weight: 600;
    padding: 1.2rem 2rem;
    flex: 1;
    transition: all 0.3s ease;
    text-decoration: none;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
}

.btn-cancel:hover {
    background: rgba(100, 100, 100, 0.3);
    border-color: rgba(100, 100, 100, 0.5);
    color: #d1d5db;
    text-decoration: none;
    transform: translateY(-2px);
}

.btn-back {
    background: rgba(30, 30, 30, 0.7);
    border: 2px solid rgba(255, 165, 0, 0.2);
    border-radius: 16px;
    color: #e65c00;
    font-weight: 600;
    padding: 0.8rem 2rem;
    text-decoration: none;
    transition: all 0.3s ease;
    backdrop-filter: blur(10px);
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 2rem;
}

.btn-back:hover {
    background: rgba(230, 92, 0, 0.1);
    border-color: #e65c00;
    color: #F9A826;
    transform: translateX(-3px);
    text-decoration: none;
}

.alert {
    border: none;
    border-radius: 16px;
    padding: 1.5rem;
    margin-bottom: 2rem;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 0.75rem;
    backdrop-filter: blur(10px);
}

.alert-danger {
    background: rgba(239, 68, 68, 0.1);
    border: 1px solid rgba(239, 68, 68, 0.3);
    color: #fecaca;
}

.alert-success {
    background: rgba(34, 197, 94, 0.1);
    border: 1px solid rgba(34, 197, 94, 0.3);
    color: #bbf7d0;
}

.loading-spinner {
    display: none;
    width: 20px;
    height: 20px;
    border: 2px solid transparent;
    border-top: 2px solid white;
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

/* Form validation states */
.form-control.is-valid {
    border-color: rgba(34, 197, 94, 0.5);
    background: rgba(34, 197, 94, 0.05);
}

.form-control.is-invalid {
    border-color: rgba(239, 68, 68, 0.5);
    background: rgba(239, 68, 68, 0.05);
}

/* Responsive Design */
@media (max-width: 768px) {
    .edit-workout-container {
        padding: 1rem;
    }
    
    .edit-workout-card {
        padding: 2rem;
    }
    
    .edit-workout-title {
        font-size: 2rem;
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .form-buttons {
        flex-direction: column;
    }
    
    .btn-update, .btn-cancel {
        flex: 1;
    }
}

/* Animation for form elements */
.form-floating {
    animation: slideInUp 0.6s ease-out;
}

.form-floating:nth-child(2) { animation-delay: 0.1s; }
.form-floating:nth-child(3) { animation-delay: 0.2s; }
.form-floating:nth-child(4) { animation-delay: 0.3s; }
.form-floating:nth-child(5) { animation-delay: 0.4s; }

@keyframes slideInUp {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.edit-workout-card {
    animation: fadeInScale 0.8s cubic-bezier(0.4, 0, 0.2, 1);
}

@keyframes fadeInScale {
    from {
        opacity: 0;
        transform: scale(0.95) translateY(20px);
    }
    to {
        opacity: 1;
        transform: scale(1) translateY(0);
    }
}
</style>
<?php
$additional_head_content = ob_get_clean();

ob_start();
?>

<!-- Enhanced Edit Workout Content -->
<div class="edit-workout-container">
    <div class="edit-workout-card">
        <a href="dashboard.php" class="btn-back">
            <i class="bi bi-arrow-left"></i> Back to Dashboard
        </a>

        <div class="edit-workout-header">
            <div class="workout-icon">💪</div>
            <h1 class="edit-workout-title">
                <i class="bi bi-pencil-square"></i>
                Edit Workout
            </h1>
            <p class="edit-workout-subtitle">Update your workout details and track your progress</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success">
                <i class="bi bi-check-circle-fill"></i>
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>

        <form method="post" id="editWorkoutForm">
            <div class="form-floating">
                <select name="type" id="workoutType" class="form-select" required>
                    <option value="">-- Select Workout Type --</option>
                    <?php
                    $types = ['Chest','Shoulders','Back','Legs','Abs','Biceps','Triceps','Full Body','Weightlifting','Running','Walking','Cycling','Swimming','Yoga','Other'];
                    $currentType = $data['exercise_name'] ?? '';
                    foreach ($types as $t) {
                        $sel = ($currentType == $t) ? 'selected' : '';
                        echo "<option value=\"" . htmlspecialchars($t) . "\" $sel>" . htmlspecialchars($t) . "</option>";
                    }
                    ?>
                </select>
                <label for="workoutType">
                    <i class="bi bi-activity"></i> Workout Type
                </label>
            </div>

            <div class="form-floating">
                <input type="number" name="duration" id="duration" class="form-control" 
                       step="0.1" min="0.1" max="999.9"
                       value="<?php echo htmlspecialchars($data['duration']); ?>" 
                       required placeholder="Duration">
                <label for="duration">
                    <i class="bi bi-clock"></i> Duration (minutes)
                </label>
            </div>

            <div class="form-floating">
                <input type="number" name="calories" id="calories" class="form-control calories-readonly" 
                       step="0.1" min="0"
                       value="<?php echo htmlspecialchars($data['calories']); ?>" 
                       required readonly placeholder="Calories">
                <label for="calories">
                    <i class="bi bi-fire"></i> Calories Burned
                </label>
            </div>

            <div class="form-floating">
                <input type="date" name="date" id="workoutDate" class="form-control" 
                       value="<?php echo !empty($data['workout_date']) ? date('Y-m-d', strtotime($data['workout_date'])) : date('Y-m-d'); ?>" 
                       required placeholder="Date">
                <label for="workoutDate">
                    <i class="bi bi-calendar"></i> Workout Date
                </label>
            </div>

            <div class="form-buttons">
                <a href="dashboard.php" class="btn-cancel">
                    <i class="bi bi-x-lg"></i> Cancel
                </a>
                <button type="submit" class="btn-update" id="updateBtn">
                    <span class="btn-text">
                        <i class="bi bi-check-lg"></i> Update Workout
                    </span>
                    <span class="loading-spinner"></span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const typeEl = document.getElementById('workoutType');
    const durationEl = document.getElementById('duration');
    const caloriesEl = document.getElementById('calories');
    const form = document.getElementById('editWorkoutForm');
    const updateBtn = document.getElementById('updateBtn');

    // Calorie calculation function
    function updateCalories() {
        const type = typeEl.value;
        const duration = parseFloat(durationEl.value) || 0;

        if (type && duration > 0) {
            // Add calculating state
            caloriesEl.style.opacity = '0.6';
            
            fetch(`workout_calories.php?type=${encodeURIComponent(type)}&duration=${duration}`)
                .then(res => {
                    if (!res.ok) throw new Error('Network response was not ok');
                    return res.json();
                })
                .then(data => {
                    caloriesEl.value = data.calories || 0;
                    caloriesEl.style.opacity = '1';
                    validateForm();
                })
                .catch(error => {
                    console.error('Error calculating calories:', error);
                    // Fallback calculation
                    const baseMET = type.includes('Running') ? 8 :
                                   type.includes('Cycling') ? 6 :
                                   type.includes('Swimming') ? 7 :
                                   type.includes('Walking') ? 3.5 :
                                   type.includes('Yoga') ? 2.5 : 5;
                    caloriesEl.value = Math.round(baseMET * 70 * duration / 60); // Assuming 70kg person
                    caloriesEl.style.opacity = '1';
                    validateForm();
                });
        } else {
            caloriesEl.value = '';
            validateForm();
        }
    }

    // Form validation function
    function validateForm() {
        const type = typeEl.value.trim();
        const duration = parseFloat(durationEl.value);
        const calories = parseFloat(caloriesEl.value);
        const date = document.getElementById('workoutDate').value;

        const isValid = type && duration > 0 && calories > 0 && date;
        
        // Update button state
        updateBtn.disabled = !isValid;
        
        if (isValid) {
            updateBtn.style.opacity = '1';
            updateBtn.style.cursor = 'pointer';
        } else {
            updateBtn.style.opacity = '0.6';
            updateBtn.style.cursor = 'not-allowed';
        }

        // Visual feedback for inputs
        const inputs = [typeEl, durationEl, document.getElementById('workoutDate')];
        inputs.forEach(input => {
            if (input.value) {
                input.classList.add('is-valid');
                input.classList.remove('is-invalid');
            } else {
                input.classList.add('is-invalid');
                input.classList.remove('is-valid');
            }
        });
        
        return isValid;
    }

    // Event listeners
    typeEl.addEventListener('change', () => {
        updateCalories();
        validateForm();
    });

    durationEl.addEventListener('input', () => {
        updateCalories();
        validateForm();
    });

    document.getElementById('workoutDate').addEventListener('change', validateForm);

    // Form submission with loading state
    form.addEventListener('submit', function(e) {
        if (!validateForm()) {
            e.preventDefault();
            return;
        }

        const btnText = updateBtn.querySelector('.btn-text');
        const spinner = updateBtn.querySelector('.loading-spinner');

        updateBtn.disabled = true;
        btnText.style.display = 'none';
        spinner.style.display = 'inline-block';
        updateBtn.style.opacity = '0.8';
    });

    // Enhanced form interactions
    const inputs = form.querySelectorAll('.form-control, .form-select');
    inputs.forEach(input => {
        input.addEventListener('focus', function() {
            this.parentElement.style.transform = 'scale(1.02)';
            this.parentElement.style.zIndex = '10';
        });

        input.addEventListener('blur', function() {
            this.parentElement.style.transform = 'scale(1)';
            this.parentElement.style.zIndex = '1';
        });
    });

    // Initialize
    updateCalories();
    validateForm();
});
</script>

<?php
$page_content = ob_get_clean();
include("layout.php");
?>