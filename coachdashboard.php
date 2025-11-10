<?php
$required_role = 'coach';
include("session_protect.php");
include("db.php");

// 🚫 Prevent dashboard caching in browser
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

// 🔐 Redirect if not logged in as coach
if (!isset($_SESSION['coach_id'])) {
    header("Location: login.php");
    exit();
}

$coach_id = $_SESSION['coach_id'];
$coach_name = $_SESSION['user_name'];

// ✅ Fetch users with active plan and successful payment under this coach
$premium_users = mysqli_query($conn, "
    SELECT u.id, u.name, u.email, up.start_date, up.end_date
    FROM users u
    JOIN user_plans up ON u.id = up.user_id
    JOIN payments p ON p.user_id = u.id AND p.coach_id = up.coach_id
    WHERE up.coach_id = $coach_id
      AND up.status = 'active'
      AND p.payment_status = 'success'
      AND p.assigned_status = 'assigned'
    ORDER BY up.start_date DESC
");

// ✅ Page Title
$page_title = "Coach Dashboard";

// ✅ Capture Page Content
ob_start();
?>

<style>
/* Dashboard Specific Styles - Override main-wrapper padding */
.main-wrapper {
    padding: 0 !important;
}

/* Dashboard Container - Perfect fit with coach layout */
.dashboard-content {
    min-height: calc(100vh - var(--header-height));
    background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 50%, #cbd5e1 100%);
    margin: 0;
    padding: 0;
    position: relative;
    overflow-x: hidden;
}

/* Background pattern to match coach theme */
.dashboard-content::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: 
        radial-gradient(circle at 25% 25%, rgba(26, 54, 93, 0.05) 0%, transparent 50%),
        radial-gradient(circle at 75% 75%, rgba(79, 209, 199, 0.08) 0%, transparent 50%),
        linear-gradient(135deg, rgba(246, 173, 85, 0.02) 0%, transparent 100%);
    pointer-events: none;
}

.dashboard-inner {
    padding: 2rem;
    position: relative;
    z-index: 1;
}

/* Welcome Section */
.welcome-section {
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.9) 0%, rgba(255, 255, 255, 0.95) 100%);
    backdrop-filter: blur(20px);
    border-radius: 20px;
    padding: 2.5rem;
    margin-bottom: 2rem;
    box-shadow: 
        0 20px 40px rgba(26, 54, 93, 0.1),
        0 0 0 1px rgba(79, 209, 199, 0.1);
    border: 1px solid rgba(79, 209, 199, 0.15);
    position: relative;
    overflow: hidden;
}

.welcome-section::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(135deg, var(--coach-primary) 0%, var(--coach-secondary) 50%, var(--coach-accent) 100%);
    background-size: 200% 100%;
    animation: shimmer 3s ease-in-out infinite;
}

@keyframes shimmer {
    0%, 100% { background-position: -200% 0; }
    50% { background-position: 200% 0; }
}

.welcome-title {
    font-family: 'Poppins', sans-serif;
    font-size: 2.5rem;
    font-weight: 800;
    color: var(--coach-primary);
    margin: 0 0 0.5rem 0;
    background: linear-gradient(135deg, var(--coach-primary) 0%, var(--coach-secondary) 50%, var(--coach-accent) 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.welcome-subtitle {
    font-size: 1.1rem;
    color: #64748b;
    margin: 0;
    font-weight: 500;
}

/* Stats Grid */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.stat-card {
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.9) 0%, rgba(255, 255, 255, 0.95) 100%);
    backdrop-filter: blur(20px);
    border-radius: 20px;
    padding: 2rem;
    text-align: center;
    box-shadow: 
        0 10px 30px rgba(26, 54, 93, 0.08),
        0 0 0 1px rgba(79, 209, 199, 0.1);
    border: 1px solid rgba(79, 209, 199, 0.15);
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    cursor: pointer;
    position: relative;
    overflow: hidden;
}

.stat-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(79, 209, 199, 0.1), transparent);
    transition: left 0.6s ease;
}

.stat-card:hover::before {
    left: 100%;
}

.stat-card:hover {
    transform: translateY(-8px) scale(1.02);
    box-shadow: 
        0 25px 50px rgba(26, 54, 93, 0.15),
        0 0 0 1px rgba(79, 209, 199, 0.2);
    border-color: rgba(79, 209, 199, 0.3);
}

.stat-card::after {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
}

.stat-card:nth-child(1)::after {
    background: linear-gradient(135deg, var(--coach-primary) 0%, var(--coach-secondary) 100%);
}

.stat-card:nth-child(2)::after {
    background: linear-gradient(135deg, var(--coach-secondary) 0%, var(--coach-accent) 100%);
}

.stat-card:nth-child(3)::after {
    background: linear-gradient(135deg, var(--coach-accent) 0%, var(--coach-gold) 100%);
}

.stat-icon {
    font-size: 3rem;
    margin-bottom: 1rem;
    filter: drop-shadow(0 4px 8px rgba(26, 54, 93, 0.2));
}

.stat-number {
    font-family: 'Poppins', sans-serif;
    font-size: 2.8rem;
    font-weight: 800;
    color: var(--coach-primary);
    margin-bottom: 0.5rem;
    background: linear-gradient(135deg, var(--coach-primary) 0%, var(--coach-secondary) 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.stat-label {
    font-size: 0.95rem;
    color: #64748b;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

/* Users Table Container */
.users-table-container {
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.9) 0%, rgba(255, 255, 255, 0.95) 100%);
    backdrop-filter: blur(20px);
    border-radius: 20px;
    padding: 2rem;
    box-shadow: 
        0 20px 40px rgba(26, 54, 93, 0.1),
        0 0 0 1px rgba(79, 209, 199, 0.1);
    border: 1px solid rgba(79, 209, 199, 0.15);
    overflow: hidden;
    position: relative;
}

.users-table-container::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(135deg, var(--coach-primary) 0%, var(--coach-secondary) 50%, var(--coach-accent) 100%);
}

.section-title {
    font-family: 'Poppins', sans-serif;
    font-size: 1.6rem;
    font-weight: 700;
    color: var(--coach-primary);
    margin-bottom: 1.5rem;
    position: relative;
    padding-bottom: 0.5rem;
}

.section-title::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    width: 60px;
    height: 3px;
    background: linear-gradient(90deg, var(--coach-accent), var(--coach-gold));
    border-radius: 2px;
}

/* No Users Alert */
.no-users-alert {
    text-align: center;
    padding: 3rem 2rem;
    background: linear-gradient(135deg, rgba(79, 209, 199, 0.08) 0%, rgba(246, 173, 85, 0.05) 100%);
    border-radius: 16px;
    border: 2px dashed rgba(79, 209, 199, 0.3);
}

.no-users-alert h5 {
    font-size: 1.5rem;
    color: var(--coach-primary);
    margin-bottom: 1rem;
    font-weight: 600;
}

.no-users-alert p {
    color: #64748b;
    font-size: 1rem;
    line-height: 1.6;
}

/* Enhanced Table */
.table-responsive {
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(26, 54, 93, 0.08);
    border: 1px solid rgba(79, 209, 199, 0.1);
}

.enhanced-table {
    margin: 0;
    background: white;
    border: none;
}

.enhanced-table thead {
    background: linear-gradient(135deg, var(--coach-primary) 0%, var(--coach-secondary) 100%);
    color: white;
}

.enhanced-table thead th {
    padding: 1rem 1.5rem;
    font-weight: 600;
    border: none;
    font-size: 0.9rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    position: relative;
}

.enhanced-table thead th::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    height: 2px;
    background: var(--coach-accent);
    opacity: 0.3;
}

.enhanced-table tbody tr {
    transition: all 0.3s ease;
    border-bottom: 1px solid rgba(79, 209, 199, 0.05);
}

.enhanced-table tbody tr:hover {
    background: linear-gradient(135deg, rgba(79, 209, 199, 0.05) 0%, rgba(246, 173, 85, 0.03) 100%);
    transform: translateX(4px);
    box-shadow: 4px 0 15px rgba(79, 209, 199, 0.1);
}

.enhanced-table tbody td {
    padding: 1rem 1.5rem;
    border: none;
    vertical-align: middle;
    font-weight: 500;
    color: var(--coach-primary);
}

.enhanced-table tbody td:first-child {
    border-left: 3px solid transparent;
    transition: border-color 0.3s ease;
}

.enhanced-table tbody tr:hover td:first-child {
    border-left-color: var(--coach-accent);
}

/* Action Buttons */
.btn-group-vertical {
    gap: 0.4rem;
}

.action-btn {
    padding: 0.5rem 1rem;
    border-radius: 10px;
    font-size: 0.85rem;
    font-weight: 600;
    border: none;
    transition: all 0.3s ease;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.4rem;
    min-width: 130px;
    position: relative;
    overflow: hidden;
}

.action-btn::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
    transition: left 0.5s ease;
}

.action-btn:hover::before {
    left: 100%;
}

.btn-workout {
    background: linear-gradient(135deg, var(--coach-primary) 0%, var(--coach-secondary) 100%);
    color: white;
    border: 1px solid rgba(26, 54, 93, 0.2);
}

.btn-workout:hover {
    background: linear-gradient(135deg, #0f2337 0%, #1e4976 100%);
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(26, 54, 93, 0.3);
    color: white;
}

.btn-meals {
    background: linear-gradient(135deg, var(--coach-secondary) 0%, var(--coach-accent) 100%);
    color: white;
    border: 1px solid rgba(45, 90, 160, 0.2);
}

.btn-meals:hover {
    background: linear-gradient(135deg, #1e4976 0%, #2dd4bf 100%);
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(79, 209, 199, 0.3);
    color: white;
}

.btn-progress {
    background: linear-gradient(135deg, var(--coach-accent) 0%, var(--coach-success) 100%);
    color: white;
    border: 1px solid rgba(79, 209, 199, 0.2);
}

.btn-progress:hover {
    background: linear-gradient(135deg, #2dd4bf 0%, #22c55e 100%);
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(72, 187, 120, 0.3);
    color: white;
}

.btn-assign-workout {
    background: linear-gradient(135deg, var(--coach-gold) 0%, #f59e0b 100%);
    color: white;
    border: 1px solid rgba(246, 173, 85, 0.2);
}

.btn-assign-workout:hover {
    background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(246, 173, 85, 0.4);
    color: white;
}

.btn-assign-diet {
    background: linear-gradient(135deg, #8b5cf6 0%, #a855f7 100%);
    color: white;
    border: 1px solid rgba(139, 92, 246, 0.2);
}

.btn-assign-diet:hover {
    background: linear-gradient(135deg, #7c3aed 0%, #9333ea 100%);
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(168, 85, 247, 0.4);
    color: white;
}

/* Responsive Design */
@media (max-width: 768px) {
    .dashboard-inner {
        padding: 1rem;
    }
    
    .welcome-section {
        padding: 1.5rem;
        text-align: center;
    }
    
    .welcome-title {
        font-size: 2rem;
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
        gap: 1rem;
    }
    
    .stat-card {
        padding: 1.5rem;
    }
    
    .users-table-container {
        padding: 1rem;
    }
    
    .enhanced-table {
        font-size: 0.9rem;
    }
    
    .enhanced-table thead th,
    .enhanced-table tbody td {
        padding: 0.75rem 0.5rem;
    }
    
    .btn-group-vertical .action-btn {
        min-width: 100px;
        font-size: 0.75rem;
        padding: 0.4rem 0.8rem;
    }
}

/* Animation for stats cards */
@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.stat-card {
    animation: fadeInUp 0.8s ease forwards;
    opacity: 0;
}

.stat-card:nth-child(1) { animation-delay: 0.1s; }
.stat-card:nth-child(2) { animation-delay: 0.3s; }
.stat-card:nth-child(3) { animation-delay: 0.5s; }

.users-table-container {
    animation: fadeInUp 0.8s ease forwards;
    animation-delay: 0.7s;
    opacity: 0;
}
</style>

<div class="dashboard-content">
    <div class="dashboard-inner">
        <!-- Welcome Section -->
        <div class="welcome-section">
            <h1 class="welcome-title">Welcome Coach <?= htmlspecialchars($coach_name); ?> 👋</h1>
            <p class="welcome-subtitle">Your comprehensive coaching dashboard to manage and track your clients' progress</p>
        </div>

      <div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon">👥</div>
        <div class="stat-number"><?= mysqli_num_rows($premium_users); ?></div>
        <div class="stat-label">Active Premium Users</div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">💪</div>
        <div class="stat-number">
            <?php
            // Fetch number of workouts assigned by this coach
            $workout_count_query = "SELECT COUNT(*) as count FROM assigned_workouts WHERE coach_id = $coach_id";
            $workout_count_result = mysqli_query($conn, $workout_count_query);
            $workout_data = mysqli_fetch_assoc($workout_count_result);
            echo $workout_data['count'] ?? 0;
            ?>
        </div>
        <div class="stat-label">Workout Plans Created</div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">🥗</div>
        <div class="stat-number">
            <?php
            // Fetch number of diet plans assigned by this coach
            $diet_count_query = "SELECT COUNT(*) as count FROM assigned_diet_plans WHERE coach_id = $coach_id";
            $diet_count_result = mysqli_query($conn, $diet_count_query);
            $diet_data = mysqli_fetch_assoc($diet_count_result);
            echo $diet_data['count'] ?? 0;
            ?>
        </div>
        <div class="stat-label">Diet Plans Created</div>
    </div>
</div>

        <!-- Users Table Section -->
        <div class="users-table-container">
            <h4 class="section-title">Your Active Premium Users</h4>

            <?php if (mysqli_num_rows($premium_users) === 0): ?>
                <div class="no-users-alert">
                    <h5>📭 No Active Premium Users Found</h5>
                    <p class="mb-0">You don't have any active premium users at the moment. Users will appear here once they subscribe to your coaching plans.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table enhanced-table align-middle">
                        <thead>
                            <tr>
                                <th>User ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Start Date</th>
                                <th>End Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($user = mysqli_fetch_assoc($premium_users)): ?>
                                <tr>
                                    <td><strong>#<?= $user['id']; ?></strong></td>
                                    <td><?= htmlspecialchars($user['name']); ?></td>
                                    <td><?= htmlspecialchars($user['email']); ?></td>
                                    <td><?= date('M j, Y', strtotime($user['start_date'])); ?></td>
                                    <td><?= date('M j, Y', strtotime($user['end_date'])); ?></td>
                                    <td>
                                        <div class="btn-group-vertical btn-group-sm" role="group">
                                            <a href="viewuserworkouts.php?id=<?= $user['id']; ?>" class="btn action-btn btn-workout">🏋️ Workouts</a>
                                            <a href="viewusermeals.php?id=<?= $user['id']; ?>" class="btn action-btn btn-meals">🍱 Meals</a>
                                            <a href="view_user_progress.php?id=<?= $user['id']; ?>" class="btn action-btn btn-progress">📈 Progress</a>
                                            <a href="assignworkoutplan.php?id=<?= $user['id']; ?>" class="btn action-btn btn-assign-workout">📝 Assign Workout</a>
                                            <a href="assigndietplan.php?id=<?= $user['id']; ?>" class="btn action-btn btn-assign-diet">🥗 Assign Diet</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Enhanced table row interactions
    const tableRows = document.querySelectorAll('.enhanced-table tbody tr');
    tableRows.forEach(row => {
        row.addEventListener('mouseenter', function() {
            this.style.transform = 'translateX(4px)';
        });
        row.addEventListener('mouseleave', function() {
            this.style.transform = 'translateX(0)';
        });
    });

    // Enhanced stat card interactions
    const statCards = document.querySelectorAll('.stat-card');
    statCards.forEach((card, index) => {
        card.addEventListener('click', function() {
            this.style.transform = 'translateY(-8px) scale(0.98)';
            setTimeout(() => {
                this.style.transform = 'translateY(-8px) scale(1.02)';
            }, 100);
        });
    });

    // Add ripple effect to action buttons
    document.querySelectorAll('.action-btn').forEach(button => {
        button.addEventListener('click', function(e) {
            const ripple = document.createElement('span');
            const rect = this.getBoundingClientRect();
            const size = Math.max(rect.width, rect.height);
            const x = e.clientX - rect.left - size / 2;
            const y = e.clientY - rect.top - size / 2;
            
            ripple.style.cssText = `
                position: absolute;
                width: ${size}px;
                height: ${size}px;
                left: ${x}px;
                top: ${y}px;
                background: rgba(255,255,255,0.4);
                border-radius: 50%;
                transform: scale(0);
                animation: ripple 0.6s ease-out;
                pointer-events: none;
            `;
            
            this.style.position = 'relative';
            this.style.overflow = 'hidden';
            this.appendChild(ripple);
            
            setTimeout(() => {
                ripple.remove();
            }, 600);
        });
    });

    // Add CSS for ripple animation
    const style = document.createElement('style');
    style.textContent = `
        @keyframes ripple {
            to {
                transform: scale(2);
                opacity: 0;
            }
        }
    `;
    document.head.appendChild(style);
});
</script>

<?php
// ✅ Save content into $page_content
$page_content = ob_get_clean();
include("coachlayout.php");
?>