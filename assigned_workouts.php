<?php
require 'session_protect.php';
require 'db.php';

$user_id = $_SESSION['user_id'];

// ✅ Auto-delete expired workout plans and orphan items
$conn->query("DELETE FROM assigned_workout_plans WHERE end_date < CURDATE()");
$conn->query("DELETE awi FROM assigned_workout_items awi 
              LEFT JOIN assigned_workout_plans awp ON awi.plan_id = awp.id 
              WHERE awp.id IS NULL");

// Check active subscription
$subCheck = $conn->prepare("SELECT coach_id FROM user_plans WHERE user_id = ? AND status = 'active' LIMIT 1");
$subCheck->bind_param("i", $user_id);
$subCheck->execute();
$subCheck->store_result();
$has_subscription = $subCheck->num_rows > 0;
$subCheck->close();

$plans = [];
if ($has_subscription) {
    // Fetch current and future workout plans with their items
    $stmt = $conn->prepare("
        SELECT 
            awp.id AS plan_id,
            awp.start_date, 
            awp.end_date,
            awp.created_at AS date_assigned,
            awp.coach_id,
            u.name AS coach_name,
            awi.id AS item_id,
            awi.exercise_id,
            awi.day_of_week,
            awi.sets,
            awi.reps,
            awi.rest_seconds,
            em.name AS exercise_name,
            em.workout_type
        FROM assigned_workout_plans awp
        JOIN users u ON u.id = awp.coach_id
        LEFT JOIN assigned_workout_items awi ON awi.plan_id = awp.id
        LEFT JOIN exercises_master em ON em.id = awi.exercise_id
        WHERE awp.user_id = ? 
        AND (awp.end_date >= CURDATE() OR awp.end_date IS NULL)
        ORDER BY awp.start_date DESC, awp.created_at DESC, awi.day_of_week, awi.id ASC
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $res = $stmt->get_result();
    
    // Group workout items by plan
    $grouped_plans = [];
    while ($row = $res->fetch_assoc()) {
        $plan_key = $row['plan_id'];
        
        if (!isset($grouped_plans[$plan_key])) {
            $grouped_plans[$plan_key] = [
                'plan_id' => $row['plan_id'],
                'coach_name' => $row['coach_name'],
                'date_assigned' => $row['date_assigned'],
                'start_date' => $row['start_date'],
                'end_date' => $row['end_date'],
                'days' => []
            ];
        }
        
        // Add workout items grouped by day
        if ($row['item_id']) {
            $day = ucfirst($row['day_of_week']);
            if (!isset($grouped_plans[$plan_key]['days'][$day])) {
                $grouped_plans[$plan_key]['days'][$day] = [];
            }
            
            $grouped_plans[$plan_key]['days'][$day][] = [
                'name' => $row['exercise_name'] ?? 'Unknown Exercise',
                'workout_type' => $row['workout_type'] ?? '',
                'sets' => $row['sets'],
                'reps' => $row['reps'],
                'rest_seconds' => $row['rest_seconds'],
                'sets_reps' => "Sets: {$row['sets']}, Reps: {$row['reps']}, Rest: {$row['rest_seconds']}s"
            ];
        }
    }
    
    $plans = array_values($grouped_plans);
    $stmt->close();
}

function h($v){ return htmlspecialchars($v, ENT_QUOTES,'UTF-8'); }

// Page title
$page_title = "Assigned Workouts - FitTrack";

// Additional CSS
ob_start();
?>
<style>
/* WORKOUT PLANS ENHANCED STYLING TO MATCH DASHBOARD */
.workout-container {
    padding: 2rem;
    max-width: 100%;
    margin-top: 0;
}

.main-content {
    padding-top: 0 !important;
    margin-top: 0 !important;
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
    display: flex;
    align-items: center;
    gap: 1rem;
}

.dashboard-subtitle {
    color: #94a3b8;
    font-size: 1.1rem;
    margin: 0;
}

.plan-card { 
    background: rgba(30, 30, 30, 0.7);
    border: 1px solid rgba(255, 165, 0, 0.2);
    border-radius: 20px;
    padding: 2rem;
    margin-bottom: 2rem;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
    backdrop-filter: blur(10px);
}

.plan-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
    border-color: rgba(255, 165, 0, 0.4);
}

.plan-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(135deg, #e65c00 0%, #F9A826 100%);
}

.plan-header { 
    border-bottom: 1px solid rgba(255, 165, 0, 0.2);
    margin-bottom: 1.5rem; 
    padding-bottom: 1rem;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 1rem;
}

.plan-header .fs-5 {
    font-size: 1.4rem !important;
    font-weight: 700;
    color: #e2e8f0;
    flex: 1 1 100%;
}

.workout-day { 
    margin-bottom: 2rem;
    background: rgba(15, 20, 26, 0.5);
    border: 1px solid rgba(255, 165, 0, 0.1);
    border-radius: 15px;
    padding: 1.5rem;
    transition: all 0.3s ease;
}

.workout-day:hover {
    border-color: rgba(255, 165, 0, 0.3);
    background: rgba(15, 20, 26, 0.7);
}

.workout-day h6 { 
    color: #ffa500;
    margin-bottom: 1rem;
    font-size: 1.3rem;
    font-weight: 700;
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding-bottom: 0.5rem;
    border-bottom: 1px solid rgba(255, 165, 0, 0.2);
}

.workout-day h6::before {
    content: "💪";
    font-size: 1.5rem;
}

.workout-list { 
    list-style: none; 
    padding-left: 0; 
    margin: 0;
    display: grid;
    gap: 0.75rem;
}

.workout-list li { 
    background: linear-gradient(135deg, rgba(15, 20, 26, 0.8) 0%, rgba(30, 30, 30, 0.6) 100%);
    border: 1px solid rgba(255, 165, 0, 0.15);
    border-radius: 12px;
    padding: 1rem 1.25rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
    transition: all 0.3s ease;
    backdrop-filter: blur(10px);
    position: relative;
    overflow: hidden;
}

.workout-list li::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 4px;
    background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
}

.workout-list li:hover {
    border-color: rgba(255, 165, 0, 0.4);
    transform: translateX(5px);
    background: linear-gradient(135deg, rgba(15, 20, 26, 0.9) 0%, rgba(30, 30, 30, 0.8) 100%);
}

.workout-list li span:first-child {
    color: #e2e8f0;
    font-weight: 600;
    font-size: 1rem;
}

.workout-details {
    display: flex;
    gap: 0.5rem;
    align-items: center;
    flex-wrap: wrap;
}

.sets-reps { 
    color: #4facfe;
    font-size: 0.85rem;
    font-weight: 600;
    background: rgba(79, 172, 254, 0.1);
    padding: 0.35rem 0.7rem;
    border-radius: 15px;
    border: 1px solid rgba(79, 172, 254, 0.2);
    white-space: nowrap;
}

.rest-time {
    color: #43e97b;
    font-size: 0.85rem;
    font-weight: 600;
    background: rgba(67, 233, 123, 0.1);
    padding: 0.35rem 0.7rem;
    border-radius: 15px;
    border: 1px solid rgba(67, 233, 123, 0.2);
    display: flex;
    align-items: center;
    gap: 0.3rem;
    white-space: nowrap;
}

.rest-time::before {
    content: "⏱️";
    font-size: 0.9rem;
}

.date-badge {
    background: linear-gradient(135deg, rgba(67, 233, 123, 0.2) 0%, rgba(56, 249, 215, 0.2) 100%);
    border: 1px solid rgba(67, 233, 123, 0.3);
    color: #43e97b;
    padding: 0.4rem 0.9rem;
    border-radius: 20px;
    font-size: 0.85rem;
    font-weight: 600;
    white-space: nowrap;
}

.date-badge.start-date {
    background: linear-gradient(135deg, rgba(76, 175, 80, 0.2) 0%, rgba(67, 160, 71, 0.2) 100%);
    border-color: rgba(76, 175, 80, 0.3);
    color: #66bb6a;
}

.date-badge.end-date {
    background: linear-gradient(135deg, rgba(244, 67, 54, 0.2) 0%, rgba(229, 57, 53, 0.2) 100%);
    border-color: rgba(244, 67, 54, 0.3);
    color: #ef5350;
}

.alert {
    border-radius: 15px;
    padding: 1.5rem;
    margin-bottom: 2rem;
    border: none;
    backdrop-filter: blur(10px);
}

.alert-warning {
    background: linear-gradient(135deg, rgba(245, 158, 11, 0.1) 0%, rgba(251, 191, 36, 0.1) 100%);
    border: 1px solid rgba(245, 158, 11, 0.3);
    color: #fbbf24;
}

.alert-info {
    background: linear-gradient(135deg, rgba(79, 172, 254, 0.1) 0%, rgba(0, 242, 254, 0.1) 100%);
    border: 1px solid rgba(79, 172, 254, 0.3);
    color: #60a5fa;
}

.alert-link {
    color: #ffa500;
    text-decoration: none;
    font-weight: 600;
}

.alert-link:hover {
    color: #e65c00;
    text-decoration: underline;
}

.no-data {
    text-align: center;
    padding: 3rem;
    color: #94a3b8;
    font-size: 1.1rem;
}

.no-data p:first-child {
    font-size: 3rem;
    margin-bottom: 1rem;
}

/* Responsive Design */
@media (max-width: 992px) {
    .workout-container {
        padding: 1.5rem;
    }
    
    .workout-title {
        font-size: 2rem;
    }
    
    .plan-header {
        flex-direction: column;
        align-items: flex-start;
    }
}

@media (max-width: 768px) {
    .workout-container {
        padding: 1rem;
    }
    
    .workout-header {
        padding: 1.5rem;
    }
    
    .workout-title {
        font-size: 1.8rem;
    }
    
    .plan-card {
        padding: 1.5rem;
    }
    
    .workout-day {
        padding: 1rem;
    }
    
    .workout-list li {
        flex-direction: column;
        gap: 0.75rem;
        align-items: flex-start;
    }
    
    .workout-details {
        align-self: flex-start;
        width: 100%;
        justify-content: flex-start;
    }

    .date-badge {
        font-size: 0.75rem;
        padding: 0.3rem 0.6rem;
    }

    .sets-reps, .rest-time {
        font-size: 0.8rem;
        padding: 0.3rem 0.6rem;
    }
}

/* Animations */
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

@keyframes slideIn {
    from {
        opacity: 0;
        transform: translateX(-20px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

.plan-card {
    animation: fadeInUp 0.6s ease-out;
}

.workout-day {
    animation: fadeInUp 0.6s ease-out;
}

.workout-list li {
    animation: slideIn 0.4s ease-out;
}

.workout-list li:nth-child(even) {
    animation-delay: 0.1s;
}

.workout-list li::after {
    content: '🏋️';
    font-size: 1.2rem;
    opacity: 0.7;
    margin-left: 1rem;
}

.workout-day:hover h6 {
    color: #e65c00;
    transform: translateX(5px);
    transition: all 0.3s ease;
}
</style>
<?php
$additional_head_content = ob_get_clean();

// Page content
ob_start();
?>
<div class="workout-container">
    <div class="workout-header">
        <h1 class="workout-title">🏋️ Assigned Workouts</h1>
        <p class="dashboard-subtitle">Follow your coach's training plan to reach your fitness goals</p>
    </div>

    <?php if (!$has_subscription): ?>
        <div class="alert alert-warning">
            <strong>No Active Subscription</strong><br>
            You are not subscribed to any coach. 
            <a href="choose_coach.php" class="alert-link">Click here to subscribe</a>.
        </div>
    <?php elseif (empty($plans)): ?>
        <div class="alert alert-info no-data">
            <p>🏋️</p>
            <p><strong>No Workout Plans Yet</strong></p>
            <p>No workouts have been assigned by your coach yet. Check back soon!</p>
        </div>
    <?php else: ?>
        <?php foreach ($plans as $plan): ?>
            <div class="plan-card">
                <div class="plan-header">
                    <div class="fs-5">👨‍🏫 Coach: <strong><?= h($plan['coach_name']) ?></strong></div>
                    <div class="date-badge">📅 Assigned: <?= date('M j, Y', strtotime($plan['date_assigned'])) ?></div>
                    <div class="date-badge start-date">🟢 Start: <?= !empty($plan['start_date']) ? date('M j, Y', strtotime($plan['start_date'])) : 'N/A' ?></div>
                    <div class="date-badge end-date">🔴 End: <?= !empty($plan['end_date']) ? date('M j, Y', strtotime($plan['end_date'])) : 'N/A' ?></div>
                </div>

                <?php if (!empty($plan['days'])): ?>
                    <?php 
                    // Sort days in week order
                    $dayOrder = ['Monday' => 1, 'Tuesday' => 2, 'Wednesday' => 3, 'Thursday' => 4, 'Friday' => 5, 'Saturday' => 6, 'Sunday' => 7];
                    uksort($plan['days'], function($a, $b) use ($dayOrder) {
                        return ($dayOrder[$a] ?? 999) - ($dayOrder[$b] ?? 999);
                    });
                    ?>
                    <?php foreach ($plan['days'] as $dayName => $workouts): ?>
                        <div class="workout-day">
                            <h6><?= h($dayName) ?></h6>
                            <ul class="workout-list">
                                <?php foreach ($workouts as $w): ?>
                                    <li>
                                        <span><?= h($w['name']) ?></span>
                                        <div class="workout-details">
                                            <span class="sets-reps">Sets: <?= h($w['sets']) ?> | Reps: <?= h($w['reps']) ?></span>
                                            <span class="rest-time"><?= h($w['rest_seconds']) ?>s</span>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="alert alert-info">
                        <p>No exercises assigned to this workout plan yet.</p>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const workoutItems = document.querySelectorAll('.workout-list li');
    workoutItems.forEach(item => {
        item.addEventListener('mouseenter', function() {
            this.style.transform = 'translateX(10px) scale(1.02)';
            this.style.boxShadow = '0 5px 15px rgba(255, 165, 0, 0.2)';
        });
        item.addEventListener('mouseleave', function() {
            this.style.transform = 'translateX(5px) scale(1)';
            this.style.boxShadow = 'none';
        });
    });

    const planCards = document.querySelectorAll('.plan-card');
    planCards.forEach(card => {
        card.addEventListener('mouseenter', function() { 
            this.style.transform = 'translateY(-8px)'; 
        });
        card.addEventListener('mouseleave', function() { 
            this.style.transform = 'translateY(0)'; 
        });
    });

    const workoutDays = document.querySelectorAll('.workout-day');
    workoutDays.forEach(day => {
        day.addEventListener('mouseenter', function() {
            this.style.background = 'rgba(15, 20, 26, 0.8)';
            this.style.borderColor = 'rgba(255, 165, 0, 0.4)';
        });
        day.addEventListener('mouseleave', function() {
            this.style.background = 'rgba(15, 20, 26, 0.5)';
            this.style.borderColor = 'rgba(255, 165, 0, 0.1)';
        });
    });
});
</script>
<?php
$page_content = ob_get_clean();
include("layout.php");
?>