<?php
require 'session_protect.php';
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];

// ✅ Auto-delete expired diet plans (where end_date is before today)
$conn->query("DELETE FROM assigned_diet_plans WHERE end_date < CURDATE()");

// 1) Check active subscription
$subCheck = $conn->prepare("
    SELECT coach_id 
    FROM user_plans 
    WHERE user_id = ? 
      AND status = 'active'
    LIMIT 1
");
$subCheck->bind_param("i", $user_id);
$subCheck->execute();
$subCheck->store_result();
$has_subscription = $subCheck->num_rows > 0;
$subCheck->close();

// 2) Fetch assigned diet plans (only current and future plans)
$plans = [];
if ($has_subscription) {
    $plansStmt = $conn->prepare("
        SELECT adp.id, adp.coach_id, adp.start_date, adp.end_date, adp.created_at,
               u.name AS coach_name
        FROM assigned_diet_plans adp
        JOIN users u ON u.id = adp.coach_id
        WHERE adp.user_id = ?
        AND (adp.end_date >= CURDATE() OR adp.end_date IS NULL)
        ORDER BY adp.start_date DESC, adp.id DESC
    ");
    $plansStmt->bind_param("i", $user_id);
    $plansStmt->execute();
    $plansRes = $plansStmt->get_result();
    while ($row = $plansRes->fetch_assoc()) {
        $plans[] = $row;
    }
    $plansStmt->close();
}

// 3) Fetch plan items
function fetchPlanItems(mysqli $conn, int $plan_id): array {
    $sql = "
        SELECT 
            adi.meal_type, 
            adi.servings,
            f.food_name, f.serving_size,
            f.calories, f.protein, f.carbs, f.fat
        FROM assigned_diet_items adi
        JOIN foods f ON f.id = adi.food_id
        WHERE adi.plan_id = ?
        ORDER BY FIELD(adi.meal_type,'morning','lunch','snacks','dinner'), f.food_name
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $plan_id);
    $stmt->execute();
    $res = $stmt->get_result();

    $items = [];
    while ($r = $res->fetch_assoc()) {
        $items[] = $r;
    }
    $stmt->close();
    return $items;
}

function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

// Page title
$page_title = "Assigned Diets - FitTrack";

// Additional CSS
ob_start();
?>
<style>
/* DIET PLANS ENHANCED STYLING TO MATCH DASHBOARD */
.diet-container {
    padding: 2rem;
    max-width: 100%;
    margin-top: 0; /* Ensure no top margin */
}

/* Ensure content starts right below header */
.main-content {
    padding-top: 0 !important;
    margin-top: 0 !important;
}

.diet-header {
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

.diet-header::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(135deg, #e65c00 0%, #F9A826 100%);
}

.diet-title {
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
}

.meal-card { 
    background: rgba(15, 20, 26, 0.8);
    border: 1px solid rgba(255, 165, 0, 0.15);
    border-radius: 15px;
    padding: 1.5rem;
    height: 100%;
    transition: all 0.3s ease;
    backdrop-filter: blur(10px);
}

.meal-card:hover {
    border-color: rgba(255, 165, 0, 0.3);
    transform: translateY(-2px);
}

.meal-card h6 { 
    margin: 0 0 1rem 0; 
    color: #ffa500;
    font-size: 1.2rem;
    font-weight: 700;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

table.meal-table { 
    width: 100%; 
    border-collapse: collapse; 
    font-size: .95rem;
    background: transparent;
    border-radius: 10px;
    overflow: hidden;
}

table.meal-table th, table.meal-table td { 
    border: 1px solid rgba(255, 165, 0, 0.2);
    padding: .75rem .75rem;
    text-align: center;
}

table.meal-table th { 
    background: linear-gradient(135deg, rgba(230, 92, 0, 0.3) 0%, rgba(249, 168, 38, 0.3) 100%);
    color: #e2e8f0; 
    font-weight: 600;
    font-size: 0.85rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

table.meal-table tbody tr {
    background: rgba(255, 255, 255, 0.02);
    transition: all 0.2s ease;
}

table.meal-table tbody tr:hover {
    background: rgba(255, 165, 0, 0.05);
}

table.meal-table tbody td {
    color: #e2e8f0;
    font-weight: 500;
}

table.meal-table tfoot th {
    background: linear-gradient(135deg, rgba(67, 233, 123, 0.3) 0%, rgba(56, 249, 215, 0.3) 100%);
    color: #43e97b;
    font-weight: 700;
}

.totals { 
    background: linear-gradient(135deg, rgba(67, 233, 123, 0.1) 0%, rgba(56, 249, 215, 0.1) 100%);
    border: 2px solid rgba(67, 233, 123, 0.2);
    border-radius: 15px; 
    padding: 1.5rem; 
    margin-top: 2rem;
    backdrop-filter: blur(10px);
    text-align: center;
    font-size: 1.1rem;
}

.totals strong {
    color: #43e97b;
    font-size: 1.2rem;
    display: block;
    margin-bottom: 0.5rem;
}

.badge-range { 
    background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
    color: white; 
    padding: .5rem 1rem; 
    border-radius: 25px; 
    font-size: .85rem;
    font-weight: 600;
    display: inline-block;
}

.muted { 
    color: #94a3b8;
    font-size: 0.9rem;
}

/* Alert Styling */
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

/* Meal type icons */
.meal-card h6::before {
    font-size: 1.5rem;
}

.meal-card h6[data-meal="morning"]::before {
    content: "🌅";
}

.meal-card h6[data-meal="lunch"]::before {
    content: "🍽️";
}

.meal-card h6[data-meal="snacks"]::before {
    content: "🍪";
}

.meal-card h6[data-meal="dinner"]::before {
    content: "🌙";
}

/* Responsive Design */
@media (max-width: 992px) {
    .diet-container {
        padding: 1.5rem;
    }
    
    .diet-title {
        font-size: 2rem;
    }
    
    .plan-header {
        flex-direction: column;
        align-items: flex-start;
    }
}

@media (max-width: 768px) {
    .diet-container {
        padding: 1rem;
    }
    
    .diet-header {
        padding: 1.5rem;
    }
    
    .diet-title {
        font-size: 1.8rem;
    }
    
    .plan-card {
        padding: 1.5rem;
    }
    
    .meal-card {
        padding: 1rem;
    }
    
    table.meal-table th,
    table.meal-table td {
        padding: .5rem .4rem;
        font-size: 0.8rem;
    }
    
    .totals {
        font-size: 1rem;
        padding: 1rem;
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

.plan-card {
    animation: fadeInUp 0.6s ease-out;
}

.plan-card:nth-child(even) {
    animation-delay: 0.1s;
}

/* No data styling */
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
</style>
<?php
$additional_head_content = ob_get_clean();

// Page content
ob_start();
?>
<div class="diet-container">
    <div class="diet-header">
        <h1 class="diet-title">🥗 Assigned Diets</h1>
        <p class="dashboard-subtitle">Follow your coach's nutrition plan for optimal results</p>
    </div>

    <?php if (!$has_subscription): ?>
        <div class="alert alert-warning">
            <strong>No Active Subscription</strong><br>
            You are not subscribed to any coach.
            <a href="choose_coach.php" class="alert-link">Click here to subscribe</a>.
        </div>
    <?php elseif (empty($plans)): ?>
        <div class="alert alert-info no-data">
            <p>📋</p>
            <p><strong>No Diet Plans Yet</strong></p>
            <p>No diets have been assigned by your coach yet. Check back soon!</p>
        </div>
    <?php else: ?>

        <?php foreach ($plans as $plan): ?>
            <?php
            $items = fetchPlanItems($conn, (int)$plan['id']);
            $grouped = ['morning'=>[], 'lunch'=>[], 'snacks'=>[], 'dinner'=>[]];
            foreach ($items as $it) { $grouped[$it['meal_type']][] = $it; }
            $dayTotals = ['cal'=>0,'p'=>0,'c'=>0,'f'=>0];
            ?>
            <div class="plan-card">
                <div class="plan-header">
                    <div class="fs-5">Coach: <strong><?= h($plan['coach_name']) ?></strong></div>
                    <span class="badge-range"><?= h($plan['start_date']) ?> → <?= h($plan['end_date']) ?></span>
                    <span class="ms-auto muted">Assigned on: <?= h($plan['created_at']) ?></span>
                </div>

                <div class="row g-3">
                    <?php
                    $mealOrder = ['morning'=>'Morning','lunch'=>'Lunch','snacks'=>'Snacks','dinner'=>'Dinner'];
                    foreach ($mealOrder as $key => $label):
                        $mealTotals = ['cal'=>0,'p'=>0,'c'=>0,'f'=>0];
                        $rows = $grouped[$key] ?? [];
                    ?>
                    <div class="col-md-6 col-xl-6">
                        <div class="meal-card">
                            <h6 data-meal="<?= $key ?>"><?= h($label) ?></h6>
                            <?php if (empty($rows)): ?>
                                <div class="muted">No items added for this meal.</div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="meal-table">
                                        <thead>
                                            <tr>
                                                <th>Food</th>
                                                <th>Serving Size</th>
                                                <th>Servings</th>
                                                <th>Kcal</th>
                                                <th>P</th>
                                                <th>C</th>
                                                <th>F</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                        <?php foreach ($rows as $r):
                                            $serv = (float)$r['servings'];
                                            $kc  = (float)$r['calories'] * $serv;
                                            $pr  = (float)$r['protein']  * $serv;
                                            $cb  = (float)$r['carbs']    * $serv;
                                            $ft  = (float)$r['fat']      * $serv;

                                            $mealTotals['cal'] += $kc;
                                            $mealTotals['p']   += $pr;
                                            $mealTotals['c']   += $cb;
                                            $mealTotals['f']   += $ft;
                                        ?>
                                            <tr>
                                                <td><?= h($r['food_name']) ?></td>
                                                <td><?= h($r['serving_size']) ?></td>
                                                <td><?= h($serv) ?></td>
                                                <td><?= (int)round($kc) ?></td>
                                                <td><?= (int)round($pr) ?></td>
                                                <td><?= (int)round($cb) ?></td>
                                                <td><?= (int)round($ft) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                        </tbody>
                                        <tfoot>
                                            <tr>
                                                <th colspan="3">Meal Total</th>
                                                <th><?= (int)round($mealTotals['cal']) ?></th>
                                                <th><?= (int)round($mealTotals['p']) ?></th>
                                                <th><?= (int)round($mealTotals['c']) ?></th>
                                                <th><?= (int)round($mealTotals['f']) ?></th>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php
                        $dayTotals['cal'] += $mealTotals['cal'];
                        $dayTotals['p']   += $mealTotals['p'];
                        $dayTotals['c']   += $mealTotals['c'];
                        $dayTotals['f']   += $mealTotals['f'];
                    endforeach; ?>
                </div>

                <div class="totals">
                    <strong>Daily Total</strong>
                    <div>
                        <?= (int)round($dayTotals['cal']) ?> kcal &nbsp; | &nbsp;
                        Protein: <?= (int)round($dayTotals['p']) ?> g &nbsp; | &nbsp;
                        Carbs: <?= (int)round($dayTotals['c']) ?> g &nbsp; | &nbsp;
                        Fat: <?= (int)round($dayTotals['f']) ?> g
                    </div>
                </div>
            </div>
        <?php endforeach; ?>

    <?php endif; ?>
</div>

<script>
// Add hover effects and animations
document.addEventListener('DOMContentLoaded', function() {
    // Add hover effects to meal cards
    const mealCards = document.querySelectorAll('.meal-card');
    mealCards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-5px)';
            this.style.boxShadow = '0 10px 25px rgba(255, 165, 0, 0.2)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(-2px)';
            this.style.boxShadow = 'none';
        });
    });
    
    // Add hover effects to plan cards
    const planCards = document.querySelectorAll('.plan-card');
    planCards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-8px)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });
});
</script>
<?php
$page_content = ob_get_clean();
include("layout.php");
?>