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

// ✅ If COACH is logged in, check subscription
if (isset($_SESSION['coach_id'])) {
    $coach_id = intval($_SESSION['coach_id']);
    $check_subscriber = mysqli_query($conn, "
        SELECT u.id, u.name
        FROM user_plans p
        JOIN users u ON p.user_id = u.id
        WHERE p.coach_id = $coach_id 
          AND p.user_id = $user_id
          AND p.status = 'active' 
          AND p.end_date >= CURDATE()
        LIMIT 1
    ");
    if (!$check_subscriber || mysqli_num_rows($check_subscriber) === 0) {
        die("❌ You are not authorized to view this user's workouts.");
    }
    $user = mysqli_fetch_assoc($check_subscriber);
} else {
    // ✅ Admin can view any user
    $user_result = mysqli_query($conn, "SELECT id, name FROM users WHERE id = $user_id");
    if (!$user_result || mysqli_num_rows($user_result) === 0) {
        die("❌ User not found.");
    }
    $user = mysqli_fetch_assoc($user_result);
}

// ✅ Fetch workouts
$workouts = mysqli_query($conn, "
    SELECT 
        w.workout_date,
        e.workout_type,
        e.name AS exercise_name,
        w.duration,
        w.calories
    FROM workouts w
    INNER JOIN exercises_master e ON w.exercise_id = e.id
    WHERE w.user_id = $user_id
    ORDER BY w.workout_date DESC
");
if (!$workouts) {
    die('❌ Error fetching workouts: ' . mysqli_error($conn));
}

// ✅ Calculate summary statistics
$total_workouts = mysqli_num_rows($workouts);
$total_calories = 0;
$total_duration = 0;
$workout_dates = [];

if ($total_workouts > 0) {
    mysqli_data_seek($workouts, 0); // Reset pointer
    while ($row = mysqli_fetch_assoc($workouts)) {
        $total_calories += intval($row['calories']);
        $total_duration += intval($row['duration']);
        $workout_dates[] = $row['workout_date'];
    }
    mysqli_data_seek($workouts, 0); // Reset pointer again for display
}

// ✅ Page Title
$page_title = "View User Workouts";

// ✅ Capture Page Content
ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="page-title">
        <i class="fas fa-dumbbell me-2"></i>Workout History
        <span class="text-muted fw-normal">of <?= htmlspecialchars($user['name']) ?></span>
    </h2>
    <div class="breadcrumb">
        <span class="text-muted">
            <?php if (isset($_SESSION['admin_id'])): ?>
                Dashboard &gt; Users &gt; Workouts
            <?php elseif (isset($_SESSION['coach_id'])): ?>
                Dashboard &gt; Clients &gt; Workouts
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
                        <h6 class="card-title text-uppercase small">Total Workouts</h6>
                        <h3 class="card-text fw-bold"><?= $total_workouts ?></h3>
                    </div>
                    <div class="flex-shrink-0">
                        <i class="fas fa-dumbbell fa-2x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card bg-gradient-success text-white shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="flex-grow-1">
                        <h6 class="card-title text-uppercase small">Total Calories</h6>
                        <h3 class="card-text fw-bold"><?= $total_calories ?></h3>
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
                        <h6 class="card-title text-uppercase small">Total Duration</h6>
                        <h3 class="card-text fw-bold"><?= $total_duration ?> min</h3>
                    </div>
                    <div class="flex-shrink-0">
                        <i class="fas fa-clock fa-2x opacity-50"></i>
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
                        <h6 class="card-title text-uppercase small">Workout Days</h6>
                        <h3 class="card-text fw-bold"><?= count(array_unique($workout_dates)) ?></h3>
                    </div>
                    <div class="flex-shrink-0">
                        <i class="fas fa-calendar-alt fa-2x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if (mysqli_num_rows($workouts) > 0): ?>
    <div class="card shadow-sm">
        <div class="card-header bg-gradient-secondary text-white">
            <h5 class="mb-0"><i class="fas fa-history me-2"></i>Workout History</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover" id="workoutsTable">
                    <thead class="table-light">
                        <tr>
                            <th><i class="fas fa-calendar me-1"></i> Date</th>
                            <th><i class="fas fa-running me-1"></i> Workout Type</th>
                            <th><i class="fas fa-dumbbell me-1"></i> Exercise</th>
                            <th><i class="fas fa-clock me-1"></i> Duration (min)</th>
                            <th><i class="fas fa-fire me-1"></i> Calories Burned</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = mysqli_fetch_assoc($workouts)): 
                            $workout_date = strtotime($row['workout_date']);
                            $is_today = date('Y-m-d') == date('Y-m-d', $workout_date);
                            $is_yesterday = date('Y-m-d', strtotime('-1 day')) == date('Y-m-d', $workout_date);
                        ?>
                            <tr class="<?= $is_today ? 'table-success' : ($is_yesterday ? 'table-info' : '') ?>">
                                <td>
                                    <span class="d-block fw-bold"><?= date("d M Y", $workout_date) ?></span>
                                    <small class="text-muted"><?= date("l", $workout_date) ?></small>
                                </td>
                                <td>
                                    <span class="badge bg-primary"><?= htmlspecialchars($row['workout_type']) ?></span>
                                </td>
                                <td><?= htmlspecialchars($row['exercise_name']) ?></td>
                                <td>
                                    <span class="badge bg-info text-dark"><?= intval($row['duration']) ?> min</span>
                                </td>
                                <td>
                                    <span class="badge bg-danger"><?= intval($row['calories']) ?> kcal</span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Export Options -->
            <div class="mt-4 border-top pt-3">
                <h6 class="mb-3"><i class="fas fa-download me-2"></i>Export Workout Data</h6>
                <div class="btn-group">
                    <button type="button" class="btn btn-outline-primary" onclick="exportTableToCSV('workouts_<?= $user_id ?>.csv')">
                        <i class="fas fa-file-csv me-2"></i>Export as CSV
                    </button>
                    <button type="button" class="btn btn-outline-success" onclick="printWorkoutTable()">
                        <i class="fas fa-print me-2"></i>SAVE AS PDF
                    </button>
                </div>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="card border-info">
        <div class="card-body text-center py-5">
            <i class="fas fa-dumbbell text-info fa-4x mb-3"></i>
            <h4>No Workouts Recorded</h4>
            <p class="text-muted">This user hasn't recorded any workouts yet.</p>
            <?php if (isset($_SESSION['coach_id'])): ?>
                <a href="assignworkoutplan.php?user_id=<?= $user_id ?>" class="btn btn-primary mt-2">
                    <i class="fas fa-plus me-2"></i>Assign Workout Plan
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

.bg-gradient-success {
    background: linear-gradient(135deg, var(--coach-success) 0%, #38a169 100%) !important;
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
}
</style>

<!-- JavaScript for enhanced functionality -->
<script>
function exportTableToCSV(filename) {
    var csv = [];
    var rows = document.querySelectorAll("table tr");
    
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

function printWorkoutTable() {
    var printContents = document.getElementById('workoutsTable').outerHTML;
    var originalContents = document.body.innerHTML;
    
    document.body.innerHTML = '<html><head><title>Workout History - <?= htmlspecialchars($user['name']) ?></title><style>body{font-family:Arial,sans-serif}table{width:100%;border-collapse:collapse}th,td{padding:8px;text-align:left;border:1px solid #ddd}th{background-color:#f2f2f2}</style></head><body><h2>Workout History - <?= htmlspecialchars($user['name']) ?></h2>' + printContents + '</body></html>';
    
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
    
    // Add search functionality if needed
    const searchInput = document.createElement('input');
    searchInput.type = 'text';
    searchInput.placeholder = 'Search workouts...';
    searchInput.className = 'form-control mb-3';
    searchInput.style.maxWidth = '300px';
    
    searchInput.addEventListener('input', function() {
        const filter = this.value.toLowerCase();
        const rows = document.querySelectorAll('#workoutsTable tbody tr');
        
        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(filter) ? '' : 'none';
        });
    });
    
    const table = document.getElementById('workoutsTable');
    if (table) {
        table.parentNode.insertBefore(searchInput, table);
    }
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