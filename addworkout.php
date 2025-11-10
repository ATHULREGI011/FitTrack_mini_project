<?php
$required_role = 'user';
include("session_protect.php");
include("db.php");

$success = "";
$error = "";

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $workout_type = trim($_POST['type'] ?? '');
    $duration = $_POST['duration'] ?? '';
    $calories = $_POST['calories'] ?? '';
    $workout_date = $_POST['date'] ?? '';
    $user_id = intval($_SESSION['user_id']);

    // Basic validation
    if ($workout_type === '' || $duration === '' || $calories === '' || $workout_date === '') {
        $error = "All fields are required.";
    } else {
        $duration = floatval($duration);
        $calories = floatval($calories);
        $workout_date_esc = mysqli_real_escape_string($conn, $workout_date);

        // 1) Try to find an existing exercise in exercises_master by name
        $workout_type_esc = mysqli_real_escape_string($conn, $workout_type);
        $sel = mysqli_query($conn, "SELECT id FROM exercises_master WHERE name = '$workout_type_esc' LIMIT 1");

        if ($sel && mysqli_num_rows($sel) > 0) {
            $rw = mysqli_fetch_assoc($sel);
            $exercise_id = intval($rw['id']);
        } else {
            // 2) If not found, create a new exercises_master record so workouts can reference it.
            //    We assign a sensible default category based on the name.
            $cardio_types = ['Running','Walking','Cycling','Swimming'];
            $flex_types = ['Yoga'];
            if (in_array($workout_type, $cardio_types)) {
                $category = 'cardio';
            } elseif (in_array($workout_type, $flex_types)) {
                $category = 'flexibility';
            } else {
                $category = 'strength';
            }
            $category_esc = mysqli_real_escape_string($conn, $category);
            $muscle_group_esc = mysqli_real_escape_string($conn, $workout_type);
            $description_esc = mysqli_real_escape_string($conn, "Added from addworkout form");

            // NOTE: columns in exercises_master are (workout_type, name, category, equipment, muscle_group, description)
            // We'll set workout_type same as category for now, equipment = NULL
            $ins_ex = "INSERT INTO exercises_master (workout_type, name, category, equipment, muscle_group, description)
                       VALUES ('$category_esc', '$workout_type_esc', '$category_esc', NULL, '$muscle_group_esc', '$description_esc')";
            if (mysqli_query($conn, $ins_ex)) {
                $exercise_id = intval(mysqli_insert_id($conn));
            } else {
                $error = "Error: Could not create exercise entry. " . mysqli_error($conn);
            }
        }

        // 3) If we have an exercise_id, insert the workout using exercise_id (normalized)
        if (empty($error) && isset($exercise_id)) {
            $duration_val = $duration;
            $calories_val = $calories;
            $query = "INSERT INTO workouts (user_id, exercise_id, duration, calories, workout_date)
                      VALUES ($user_id, $exercise_id, $duration_val, $calories_val, '$workout_date_esc')";
            if (mysqli_query($conn, $query)) {
                header("Location: addworkout.php?success=1");
                exit();
            } else {
                $error = "Error: Could not save workout. " . mysqli_error($conn);
            }
        }
    }
}

$user_id = intval($_SESSION['user_id']);
$profile = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT u.email, u.role, p.photo_path 
    FROM users u
    LEFT JOIN user_profile p ON u.id = p.user_id 
    WHERE u.id = $user_id
"));

// Start output buffering for page content
ob_start();
?>
<style>
/* ADD WORKOUT ENHANCED STYLING */
.add-workout-container {
    padding: 2rem;
    max-width: 100%;
}

.workout-header {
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

.workout-header::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(135deg, #e65c00 0%, #F9A826 100%);
}

.workout-title {
    font-size: 2.5rem;
    font-weight: 800;
    background: linear-gradient(135deg, #e65c00 0%, #F9A826 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    margin-bottom: 0.5rem;
}

.workout-subtitle {
    color: #94a3b8;
    font-size: 1.1rem;
    font-weight: 500;
}

/* FORM STYLING */
.workout-form-container {
    background: rgba(30, 30, 30, 0.7);
    border: 1px solid rgba(255, 165, 0, 0.2);
    border-radius: 20px;
    padding: 2.5rem;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
    backdrop-filter: blur(10px);
}

.form-label {
    font-weight: 600;
    color: #e2e8f0;
    margin-bottom: 0.75rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.form-control, .form-select {
    background: rgba(255, 255, 255, 0.05);
    border: 1px solid rgba(255, 165, 0, 0.2);
    color: #e2e8f0;
    border-radius: 12px;
    padding: 0.875rem 1rem;
    transition: all 0.3s ease;
}

/* Date input specific styling */
input[type="date"].form-control {
    color-scheme: dark;
}

input[type="date"].form-control::-webkit-calendar-picker-indicator {
    filter: invert(1);
    cursor: pointer;
}

.form-control:focus, .form-select:focus {
    background: rgba(255, 255, 255, 0.08);
    border-color: #ffa500;
    box-shadow: 0 0 0 3px rgba(255, 165, 0, 0.1);
    color: #e2e8f0;
}

.form-control::placeholder {
    color: #94a3b8;
}

.form-control:read-only {
    background: rgba(255, 165, 0, 0.1);
    border-color: rgba(255, 165, 0, 0.3);
}

/* BUTTON STYLING */
.btn-submit {
    background: linear-gradient(135deg, #e65c00 0%, #F9A826 100%);
    border: none;
    border-radius: 12px;
    padding: 1rem 2rem;
    font-weight: 600;
    font-size: 1.1rem;
    color: white;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    margin-top: 1rem;
}

.btn-submit:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 20px rgba(230, 92, 0, 0.4);
    color: white;
}

/* ALERT STYLING */
.alert {
    border-radius: 12px;
    padding: 1.25rem;
    margin-bottom: 2rem;
    border: none;
    backdrop-filter: blur(10px);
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

/* FORM ROW STYLING */
.form-row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 1.5rem;
    margin-bottom: 1.5rem;
}

.form-group {
    margin-bottom: 1.5rem;
}

/* CALCULATION INFO */
.calculation-info {
    background: rgba(255, 165, 0, 0.1);
    border: 1px solid rgba(255, 165, 0, 0.2);
    border-radius: 12px;
    padding: 1rem;
    margin-top: 1rem;
    font-size: 0.9rem;
    color: #94a3b8;
}

/* RESPONSIVE DESIGN */
@media (max-width: 768px) {
    .add-workout-container {
        padding: 1rem;
    }
    
    .workout-header {
        padding: 1.5rem;
    }
    
    .workout-title {
        font-size: 2rem;
    }
    
    .workout-form-container {
        padding: 1.5rem;
    }
    
    .form-row {
        grid-template-columns: 1fr;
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

.workout-form-container {
    animation: fadeInUp 0.6s ease-out;
}

/* ICON STYLING */
.form-icon {
    font-size: 1.2rem;
    width: 24px;
    text-align: center;
}

/* WORKOUT TYPE OPTION STYLING */
.form-select option {
    background: #1a1a2e;
    color: #e2e8f0;
    padding: 0.5rem;
}

.form-select option:hover {
    background: linear-gradient(135deg, #e65c00 0%, #F9A826 100%);
}

/* HOVER EFFECTS */
.form-control:hover, .form-select:hover {
    border-color: rgba(255, 165, 0, 0.4);
}

/* FOCUS EFFECTS */
.form-control:focus, .form-select:focus {
    transform: translateY(-1px);
    box-shadow: 0 5px 15px rgba(230, 92, 0, 0.2);
}

/* DISABLED STATE */
.form-control:disabled {
    background: rgba(255, 255, 255, 0.03);
    color: #64748b;
    border-color: rgba(255, 165, 0, 0.1);
}
</style>

<div class="add-workout-container">
    <div class="workout-header">
        <h1 class="workout-title">➕ Add Workout</h1>
        <p class="workout-subtitle">Track your progress and stay motivated with your fitness journey</p>
    </div>

    <?php if (isset($_GET['success']) && $_GET['success'] == 1): ?>
        <div class="alert alert-success">
            <i class="bi bi-check-circle-fill"></i> ✅ Workout added successfully!
        </div>
    <?php elseif ($error): ?>
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-triangle-fill"></i> <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <div class="workout-form-container">
        <form method="post" class="row g-4">
            <div class="col-md-6">
                <label class="form-label">
                    <span class="form-icon">💪</span> Workout Type
                </label>
                <select name="type" id="workoutType" class="form-select" required>
                    <option value="">-- Select Workout Type --</option>
                    <option value="Chest">Chest</option>
                    <option value="Shoulders">Shoulders</option>
                    <option value="Back">Back</option>
                    <option value="Legs">Legs</option>
                    <option value="Abs">Abs</option>
                    <option value="Biceps">Biceps</option>
                    <option value="Triceps">Triceps</option>
                    <option value="Full Body">Full Body</option>
                    <option value="Weightlifting">Weightlifting</option>
                    <option value="Running">Running</option>
                    <option value="Walking">Walking</option>
                    <option value="Cycling">Cycling</option>
                    <option value="Swimming">Swimming</option>
                    <option value="Yoga">Yoga</option>
                    <option value="Other">Other</option>
                </select>
            </div>
            
            <div class="col-md-6">
                <label class="form-label">
                    <span class="form-icon">⏱️</span> Duration (minutes)
                </label>
                <input type="number" name="duration" id="duration" class="form-control" step="0.1" min="1" max="300" required placeholder="Enter duration in minutes">
            </div>
            
            <div class="col-md-6">
                <label class="form-label">
                    <span class="form-icon">🔥</span> Calories Burned
                </label>
                <input type="number" name="calories" id="calories" class="form-control" step="0.1" required readonly>
                <div class="calculation-info">
                    <small>Calories are calculated automatically based on workout type and duration</small>
                </div>
            </div>
            
              <div class="col-md-6">
                <label class="form-label">
                    <span class="form-icon">📅</span> Date
                </label>
                <input type="date"
                       name="date"
                       class="form-control"
                       value="<?php echo date('Y-m-d'); ?>"
                       min="<?php echo date('Y-m-d'); ?>"
                       max="<?php echo date('Y-m-d'); ?>"
                       required
                       aria-readonly="true">
                <!-- min and max set to today; server enforces exact date too -->
            </div>
            
            <div class="col-12">
                <button type="submit" class="btn btn-submit">
                    <i class="bi bi-plus-circle"></i> Add Workout
                </button>
            </div>
        </form>
    </div>

    <!-- Quick Stats Section -->
    <div class="workout-stats" style="margin-top: 3rem;">
        <div class="row text-center">
            <div class="col-md-4">
                <div class="stat-value"><?php echo date('M j, Y'); ?></div>
                <div class="stat-label">Today's Date</div>
            </div>
            <div class="col-md-4">
                <div class="stat-value" id="estimatedTime">0</div>
                <div class="stat-label">Estimated Calories</div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const typeEl = document.getElementById('workoutType');
    const durationEl = document.getElementById('duration');
    const caloriesEl = document.getElementById('calories');
    const estimatedTimeEl = document.getElementById('estimatedTime');
    const workoutCountEl = document.getElementById('workoutCount');

    // Fetch workout count for the week
    fetch('get_workout_count.php')
        .then(res => res.json())
        .then(data => {
            if (data.count !== undefined) {
                workoutCountEl.textContent = data.count;
            }
        })
        .catch(err => {
            console.error('Workout count fetch error', err);
            workoutCountEl.textContent = '0';
        });

    function updateCalories() {
        const type = typeEl.value;
        const duration = durationEl.value;

        if (type && duration > 0) {
            fetch(`workout_calories.php?type=${encodeURIComponent(type)}&duration=${duration}`)
                .then(res => res.json())
                .then(data => {
                    if (data.calories) {
                        caloriesEl.value = data.calories;
                        estimatedTimeEl.textContent = data.calories;
                    }
                })
                .catch(err => {
                    console.error('Calorie fetch error', err);
                    caloriesEl.value = '';
                    estimatedTimeEl.textContent = '0';
                });
        } else {
            caloriesEl.value = '';
            estimatedTimeEl.textContent = '0';
        }
    }

    typeEl.addEventListener('change', updateCalories);
    durationEl.addEventListener('input', updateCalories);

    // Add input validation
    durationEl.addEventListener('blur', function() {
        if (this.value < 1) this.value = 1;
        if (this.value > 300) this.value = 300;
    });

    // Add form validation
    const form = document.querySelector('form');
    form.addEventListener('submit', function(e) {
        if (!typeEl.value || !durationEl.value) {
            e.preventDefault();
            alert('Please fill in all required fields');
        }
    });

    // Add animation to form elements
    const formElements = document.querySelectorAll('.form-control, .form-select');
    formElements.forEach((element, index) => {
        element.style.animationDelay = `${index * 0.1}s`;
        element.style.animation = 'fadeInUp 0.5s ease-out forwards';
    });
});
</script>

<?php
// Save page content into variable
$page_content = ob_get_clean();

// Include layout wrapper (with header + sidebar)
include "layout.php";