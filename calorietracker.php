<?php
$required_role = 'user';
include("session_protect.php");
include("db.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$profile_query = mysqli_query($conn, "
    SELECT u.name, u.email, p.photo_path 
    FROM users u 
    LEFT JOIN user_profile p ON u.id = p.user_id 
    WHERE u.id = $user_id
");
$profile = mysqli_fetch_assoc($profile_query);

$bmr = $maintenance = $cutting = $bulking = null;
$gender = $age = $height = $weight = $activity = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $gender = $_POST["gender"];
    $age = (int) $_POST["age"];
    $height = (float) $_POST["height"];
    $weight = (float) $_POST["weight"];
    $activity = (float) $_POST["activity"];

    if ($gender == "male") {
        $bmr = 10 * $weight + 6.25 * $height - 5 * $age + 5;
    } else {
        $bmr = 10 * $weight + 6.25 * $height - 5 * $age - 161;
    }

    $maintenance = $bmr * $activity;
    $cutting = $maintenance - 500;
    $bulking = $maintenance + 500;
}

// ================== PAGE CONTENT ==================
ob_start();
?>
<style>
    :root {
        --primary-gradient: linear-gradient(135deg, #e65c00 0%, #F9A826 100%);
        --secondary-gradient: linear-gradient(135deg, #434343 0%, #000000 100%);
        --accent-gradient: linear-gradient(135deg, #ff7e5f 0%, #feb47b 100%);
        --dark-bg: #0f0f0f;
        --card-bg: #1a1a1a;
        --text-primary: #e2e8f0;
        --text-secondary: #94a3b8;
        --border-color: rgba(255, 165, 0, 0.2);
        --glass-bg: rgba(255, 255, 255, 0.1);
        --shadow-lg: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        --success-gradient: linear-gradient(135deg, #10b981 0%, #059669 100%);
        --warning-gradient: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        --danger-gradient: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        --info-gradient: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
    }

    .calorie-calculator-wrapper {
        min-height: calc(100vh - 80px);
        background: var(--dark-bg);
        position: relative;
        padding: 2rem 0;
    }

    .calorie-calculator-wrapper::before {
        content: '';
        position: absolute;
        inset: 0;
        background: 
            radial-gradient(circle at 20% 30%, rgba(230, 92, 0, 0.08) 0%, transparent 50%),
            radial-gradient(circle at 80% 70%, rgba(249, 168, 38, 0.06) 0%, transparent 50%),
            linear-gradient(180deg, rgba(15, 15, 15, 0.95) 0%, rgba(26, 26, 26, 0.98) 100%);
        z-index: -1;
    }

    .page-header {
        text-align: center;
        margin-bottom: 3rem;
        position: relative;
    }

    .page-title {
        font-size: 2.5rem;
        font-weight: 800;
        background: var(--primary-gradient);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        margin-bottom: 0.5rem;
        text-shadow: 0 2px 4px rgba(230, 92, 0, 0.2);
    }

    .page-subtitle {
        font-size: 1.1rem;
        color: var(--text-secondary);
        font-weight: 500;
        max-width: 600px;
        margin: 0 auto;
        line-height: 1.6;
    }

    .calculator-card {
        background: var(--card-bg);
        border: 1px solid var(--border-color);
        border-radius: 24px;
        padding: 2.5rem;
        margin-bottom: 2rem;
        backdrop-filter: blur(20px);
        box-shadow: var(--shadow-lg);
        position: relative;
        overflow: hidden;
        transition: all 0.3s ease;
    }

    .calculator-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: var(--primary-gradient);
        border-radius: 24px 24px 0 0;
    }

    .calculator-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 35px 60px -12px rgba(0, 0, 0, 0.3);
    }

    .form-section {
        margin-bottom: 2rem;
    }

    .form-section-title {
        font-size: 1.2rem;
        font-weight: 600;
        color: var(--text-primary);
        margin-bottom: 1.5rem;
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    .form-section-title i {
        font-size: 1.1rem;
        color: #F9A826;
    }

    .form-group {
        margin-bottom: 1.5rem;
        position: relative;
    }

    .form-label {
        display: block;
        margin-bottom: 0.5rem;
        font-weight: 600;
        color: var(--text-primary);
        font-size: 0.95rem;
        transition: all 0.2s ease;
    }

.form-control, 
.form-select {
    color: #ffffff !important;  /* ✅ makes entered text visible */
    background: rgba(255, 255, 255, 0.05);
    border: 2px solid rgba(255, 165, 0, 0.2);
    border-radius: 12px;
    padding: 0.75rem 1rem;
    font-size: 0.95rem;
    font-weight: 500;
    transition: all 0.3s ease;
    width: 100%;
    backdrop-filter: blur(10px);
}


.form-control::placeholder {
    color: #aaaaaa;  /* light gray, visible but different from typed text */
    opacity: 1;
}


    .form-control:focus, .form-select:focus {
        outline: none;
        border-color: #F9A826;
        background: rgba(249, 168, 38, 0.1);
        box-shadow: 0 0 0 3px rgba(249, 168, 38, 0.2);
        transform: translateY(-1px);
    }

    .form-select option {
        background: var(--card-bg);
        color: var(--text-primary);
    }

    .activity-descriptions {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1rem;
        margin-top: 1rem;
    }

    .activity-card {
        background: rgba(255, 255, 255, 0.03);
        border: 1px solid rgba(255, 165, 0, 0.1);
        border-radius: 12px;
        padding: 1rem;
        text-align: center;
        transition: all 0.3s ease;
        cursor: pointer;
    }

    .activity-card:hover {
        background: rgba(249, 168, 38, 0.1);
        border-color: rgba(249, 168, 38, 0.3);
        transform: translateY(-2px);
    }

    .activity-card.selected {
        background: rgba(249, 168, 38, 0.15);
        border-color: #F9A826;
        box-shadow: 0 0 20px rgba(249, 168, 38, 0.2);
    }

    .activity-title {
        font-weight: 600;
        color: #F9A826;
        margin-bottom: 0.5rem;
        font-size: 0.9rem;
    }

    .activity-desc {
        font-size: 0.8rem;
        color: var(--text-secondary);
        line-height: 1.4;
    }

    .calculate-btn {
        background: var(--primary-gradient);
        border: none;
        border-radius: 12px;
        color: white;
        font-weight: 700;
        font-size: 1.1rem;
        padding: 1rem 2rem;
        width: 100%;
        transition: all 0.3s ease;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        position: relative;
        overflow: hidden;
        margin-top: 1.5rem;
    }

    .calculate-btn::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
        transition: left 0.5s ease;
    }

    .calculate-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 15px 40px rgba(230, 92, 0, 0.4);
    }

    .calculate-btn:hover::before {
        left: 100%;
    }

    .results-section {
        margin-top: 3rem;
    }

    .results-title {
        text-align: center;
        font-size: 2rem;
        font-weight: 700;
        color: var(--text-primary);
        margin-bottom: 2rem;
    }

    .results-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 1.5rem;
        margin-top: 2rem;
    }

    .result-card {
        background: var(--card-bg);
        border-radius: 20px;
        padding: 2rem;
        text-align: center;
        position: relative;
        overflow: hidden;
        backdrop-filter: blur(20px);
        border: 2px solid transparent;
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        animation: slideInUp 0.6s ease-out forwards;
        opacity: 0;
        transform: translateY(30px);
    }

    .result-card:nth-child(1) { animation-delay: 0.1s; }
    .result-card:nth-child(2) { animation-delay: 0.2s; }
    .result-card:nth-child(3) { animation-delay: 0.3s; }
    .result-card:nth-child(4) { animation-delay: 0.4s; }

    .result-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        border-radius: 20px 20px 0 0;
    }

    .result-card::after {
        content: '';
        position: absolute;
        inset: 0;
        background: radial-gradient(circle at center, rgba(255, 255, 255, 0.05) 0%, transparent 70%);
        pointer-events: none;
        border-radius: 20px;
    }

    .result-bmr {
        border-color: rgba(239, 68, 68, 0.3);
        box-shadow: 0 8px 32px rgba(239, 68, 68, 0.15);
    }
    .result-bmr::before { background: var(--danger-gradient); }
    .result-bmr:hover {
        border-color: #ef4444;
        box-shadow: 0 20px 60px rgba(239, 68, 68, 0.25);
        transform: translateY(-8px) scale(1.02);
    }

    .result-maintenance {
        border-color: rgba(59, 130, 246, 0.3);
        box-shadow: 0 8px 32px rgba(59, 130, 246, 0.15);
    }
    .result-maintenance::before { background: var(--info-gradient); }
    .result-maintenance:hover {
        border-color: #3b82f6;
        box-shadow: 0 20px 60px rgba(59, 130, 246, 0.25);
        transform: translateY(-8px) scale(1.02);
    }

    .result-cutting {
        border-color: rgba(16, 185, 129, 0.3);
        box-shadow: 0 8px 32px rgba(16, 185, 129, 0.15);
    }
    .result-cutting::before { background: var(--success-gradient); }
    .result-cutting:hover {
        border-color: #10b981;
        box-shadow: 0 20px 60px rgba(16, 185, 129, 0.25);
        transform: translateY(-8px) scale(1.02);
    }

    .result-bulking {
        border-color: rgba(245, 158, 11, 0.3);
        box-shadow: 0 8px 32px rgba(245, 158, 11, 0.15);
    }
    .result-bulking::before { background: var(--warning-gradient); }
    .result-bulking:hover {
        border-color: #f59e0b;
        box-shadow: 0 20px 60px rgba(245, 158, 11, 0.25);
        transform: translateY(-8px) scale(1.02);
    }

    .result-icon {
        font-size: 2.5rem;
        margin-bottom: 1rem;
        display: block;
    }

    .result-bmr .result-icon { color: #ef4444; }
    .result-maintenance .result-icon { color: #3b82f6; }
    .result-cutting .result-icon { color: #10b981; }
    .result-bulking .result-icon { color: #f59e0b; }

    .result-title {
        font-size: 1.2rem;
        font-weight: 700;
        color: var(--text-primary);
        margin-bottom: 0.5rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .result-value {
        font-size: 2.5rem;
        font-weight: 800;
        margin: 0.5rem 0;
        display: block;
        background: var(--primary-gradient);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }

    .result-description {
        font-size: 0.9rem;
        color: var(--text-secondary);
        line-height: 1.5;
        margin-top: 0.75rem;
    }

    .info-section {
        background: var(--card-bg);
        border: 1px solid var(--border-color);
        border-radius: 20px;
        padding: 2rem;
        margin-top: 2rem;
        backdrop-filter: blur(20px);
    }

    .info-title {
        font-size: 1.4rem;
        font-weight: 700;
        color: var(--text-primary);
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    .info-title i {
        color: #F9A826;
    }

    .info-content {
        color: var(--text-secondary);
        line-height: 1.7;
        font-size: 0.95rem;
    }

    .info-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 1.5rem;
        margin-top: 1.5rem;
    }

    .info-item {
        background: rgba(255, 255, 255, 0.03);
        border-radius: 12px;
        padding: 1.5rem;
        border: 1px solid rgba(255, 165, 0, 0.1);
    }

    .info-item-title {
        font-weight: 600;
        color: #F9A826;
        margin-bottom: 0.5rem;
    }

    @keyframes slideInUp {
        from {
            opacity: 0;
            transform: translateY(30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @media (max-width: 768px) {
        .page-title {
            font-size: 2rem;
        }

        .calculator-card {
            padding: 1.5rem;
        }

        .results-grid {
            grid-template-columns: 1fr;
            gap: 1rem;
        }

        .result-card {
            padding: 1.5rem;
        }

        .result-value {
            font-size: 2rem;
        }
    }
</style>

<div class="calorie-calculator-wrapper">
    <div class="container">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-title">Daily Calorie Calculator</h1>
            <p class="page-subtitle">
                Calculate your daily caloric needs based on your personal metrics and activity level. 
                Get accurate BMR, maintenance, cutting, and bulking calorie recommendations.
            </p>
        </div>

        <!-- Calculator Form -->
        <div class="calculator-card">
            <form method="POST" class="calculator-form">
                <!-- Basic Information -->
                <div class="form-section">
                    <h3 class="form-section-title">
                        <i class="bi bi-person-circle"></i>
                        Basic Information
                    </h3>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="gender" class="form-label">Gender</label>
                                <select name="gender" id="gender" class="form-select" required>
                                    <option value="">Select your gender</option>
                                    <option value="male" <?php if ($gender === "male") echo "selected"; ?>>Male</option>
                                    <option value="female" <?php if ($gender === "female") echo "selected"; ?>>Female</option>
                                </select>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="age" class="form-label">Age (years)</label>
                                <input type="number" name="age" id="age" class="form-control" 
                                       placeholder="Enter your age" 
                                       value="<?= htmlspecialchars($age) ?>" 
                                       min="10" max="100" required>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="height" class="form-label">Height (cm)</label>
                                <input type="number" name="height" id="height" class="form-control" 
                                       placeholder="Enter your height" 
                                       value="<?= htmlspecialchars($height) ?>" 
                                       min="100" max="250" step="0.1" required>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="weight" class="form-label">Weight (kg)</label>
                                <input type="number" name="weight" id="weight" class="form-control" 
                                       placeholder="Enter your weight" 
                                       value="<?= htmlspecialchars($weight) ?>" 
                                       min="30" max="300" step="0.1" required>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Activity Level -->
                <div class="form-section">
                    <h3 class="form-section-title">
                        <i class="bi bi-lightning-charge"></i>
                        Activity Level
                    </h3>
                    
                    <div class="form-group">
                        <select name="activity" id="activity" class="form-select" required style="display: none;">
                            <option value="">Select your activity level</option>
                            <option value="1.2" <?php if ($activity == "1.2") echo "selected"; ?>>Sedentary</option>
                            <option value="1.375" <?php if ($activity == "1.375") echo "selected"; ?>>Lightly Active</option>
                            <option value="1.55" <?php if ($activity == "1.55") echo "selected"; ?>>Moderately Active</option>
                            <option value="1.725" <?php if ($activity == "1.725") echo "selected"; ?>>Very Active</option>
                        </select>

                        <div class="activity-descriptions">
                            <div class="activity-card" data-value="1.2">
                                <div class="activity-title">Sedentary</div>
                                <div class="activity-desc">Little to no exercise, desk job</div>
                            </div>
                            <div class="activity-card" data-value="1.375">
                                <div class="activity-title">Lightly Active</div>
                                <div class="activity-desc">Light exercise 1-3 days/week</div>
                            </div>
                            <div class="activity-card" data-value="1.55">
                                <div class="activity-title">Moderately Active</div>
                                <div class="activity-desc">Moderate exercise 3-5 days/week</div>
                            </div>
                            <div class="activity-card" data-value="1.725">
                                <div class="activity-title">Very Active</div>
                                <div class="activity-desc">Heavy exercise 6-7 days/week</div>
                            </div>
                        </div>
                    </div>
                </div>

                <button type="submit" class="calculate-btn">
                    <i class="bi bi-calculator me-2"></i>
                    Calculate My Calories
                </button>
            </form>
        </div>

        <!-- Results Section -->
        <?php if ($bmr): ?>
        <div class="results-section">
            <h2 class="results-title">Your Calorie Requirements</h2>
            
            <div class="results-grid">
                <div class="result-card result-bmr">
                    <i class="bi bi-heart-pulse result-icon"></i>
                    <h3 class="result-title">BMR</h3>
                    <span class="result-value"><?= number_format(round($bmr)) ?></span>
                    <p class="result-description">
                        Basal Metabolic Rate - calories burned at rest
                    </p>
                </div>

                <div class="result-card result-maintenance">
                    <i class="bi bi-speedometer result-icon"></i>
                    <h3 class="result-title">Maintenance</h3>
                    <span class="result-value"><?= number_format(round($maintenance)) ?></span>
                    <p class="result-description">
                        Calories to maintain current weight
                    </p>
                </div>

                <div class="result-card result-cutting">
                    <i class="bi bi-arrow-down-circle result-icon"></i>
                    <h3 class="result-title">Cutting</h3>
                    <span class="result-value"><?= number_format(round($cutting)) ?></span>
                    <p class="result-description">
                        Calories for weight loss (1 lb/week)
                    </p>
                </div>

                <div class="result-card result-bulking">
                    <i class="bi bi-arrow-up-circle result-icon"></i>
                    <h3 class="result-title">Bulking</h3>
                    <span class="result-value"><?= number_format(round($bulking)) ?></span>
                    <p class="result-description">
                        Calories for weight gain (1 lb/week)
                    </p>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Information Section -->
        <div class="info-section">
            <h3 class="info-title">
                <i class="bi bi-info-circle"></i>
                Understanding Your Results
            </h3>
            
            <div class="info-content">
                <p>These calculations are based on the Mifflin-St Jeor equation, which is considered one of the most accurate methods for estimating caloric needs. Here's what each value means:</p>
            </div>

            <div class="info-grid">
                <div class="info-item">
                    <h4 class="info-item-title">BMR (Basal Metabolic Rate)</h4>
                    <p>The minimum calories your body needs to function at rest, including breathing, circulation, and basic cellular functions.</p>
                </div>

                <div class="info-item">
                    <h4 class="info-item-title">Maintenance Calories</h4>
                    <p>The total calories needed to maintain your current weight, including your daily activities and exercise.</p>
                </div>

                <div class="info-item">
                    <h4 class="info-item-title">Cutting Calories</h4>
                    <p>A 500-calorie deficit from maintenance, typically resulting in about 1 pound of weight loss per week.</p>
                </div>

                <div class="info-item">
                    <h4 class="info-item-title">Bulking Calories</h4>
                    <p>A 500-calorie surplus from maintenance, typically resulting in about 1 pound of weight gain per week.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Activity level selection
    const activityCards = document.querySelectorAll('.activity-card');
    const activitySelect = document.getElementById('activity');
    
    // Set initial selection based on form value
    const currentActivity = activitySelect.value;
    if (currentActivity) {
        activityCards.forEach(card => {
            if (card.dataset.value === currentActivity) {
                card.classList.add('selected');
            }
        });
    }
    
    activityCards.forEach(card => {
        card.addEventListener('click', function() {
            // Remove previous selections
            activityCards.forEach(c => c.classList.remove('selected'));
            
            // Add selection to clicked card
            this.classList.add('selected');
            
            // Update hidden select
            activitySelect.value = this.dataset.value;
        });
    });
    
    // Form validation
    const form = document.querySelector('.calculator-form');
    form.addEventListener('submit', function(e) {
        const activity = document.getElementById('activity').value;
        if (!activity) {
            e.preventDefault();
            alert('Please select your activity level');
            return false;
        }
    });
    
    // Add loading animation to button
    const submitBtn = document.querySelector('.calculate-btn');
    form.addEventListener('submit', function() {
        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Calculating...';
        submitBtn.disabled = true;
    });
});
</script>

<?php
$page_content = ob_get_clean();
include("layout.php");
?>