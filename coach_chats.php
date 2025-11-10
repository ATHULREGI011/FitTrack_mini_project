<?php
// Access control and DB
$required_role = 'coach';
include("session_protect.php");
include("db.php");

// Check if coach is logged in
if (!isset($_SESSION['coach_id'])) {
    header("Location: login.php");
    exit();
}

$coach_id = $_SESSION['coach_id'];

// Get subscribed users under the current coach with active plans
$query = "
    SELECT u.id, u.name, p.start_date, p.end_date
    FROM user_plans p
    JOIN users u ON p.user_id = u.id
    WHERE p.coach_id = $coach_id AND p.status = 'active' AND p.end_date >= CURDATE()
    ORDER BY u.name ASC
";
$users = mysqli_query($conn, $query);

// ✅ Page title
$page_title = "My Subscribers";

// ✅ Start capturing content
ob_start();
?>

<style>
/* Override main-wrapper padding for perfect fit */
.main-wrapper {
    padding: 0 !important;
}

/* Subscribers Page Container */
.subscribers-content {
    min-height: calc(100vh - var(--header-height));
    background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 50%, #cbd5e1 100%);
    margin: 0;
    padding: 0;
    position: relative;
    overflow-x: hidden;
}

.subscribers-content::before {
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

.subscribers-inner {
    padding: 2rem;
    position: relative;
    z-index: 1;
}

/* Page Header */
.page-header {
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.9) 0%, rgba(255, 255, 255, 0.95) 100%);
    backdrop-filter: blur(20px);
    border-radius: 20px;
    padding: 2rem;
    margin-bottom: 2rem;
    box-shadow: 
        0 20px 40px rgba(26, 54, 93, 0.1),
        0 0 0 1px rgba(79, 209, 199, 0.1);
    border: 1px solid rgba(79, 209, 199, 0.15);
    position: relative;
    overflow: hidden;
}

.page-header::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(135deg, var(--coach-primary) 0%, var(--coach-secondary) 50%, var(--coach-accent) 100%);
}

.page-title {
    font-family: 'Poppins', sans-serif;
    font-size: 2.2rem;
    font-weight: 800;
    color: var(--coach-primary);
    margin: 0;
    background: linear-gradient(135deg, var(--coach-primary) 0%, var(--coach-secondary) 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.page-title i {
    color: var(--coach-accent);
    margin-right: 0.75rem;
}

/* Search and View Controls */
.header-controls {
    display: flex;
    align-items: center;
    gap: 1.5rem;
    flex-wrap: wrap;
}

.search-box {
    position: relative;
    min-width: 300px;
}

.search-box i {
    position: absolute;
    left: 1rem;
    top: 50%;
    transform: translateY(-50%);
    color: var(--coach-secondary);
    font-size: 1rem;
    z-index: 2;
}

.search-box input {
    background: rgba(255, 255, 255, 0.9);
    border: 1px solid rgba(79, 209, 199, 0.2);
    border-radius: 25px;
    padding: 0.75rem 1rem 0.75rem 2.5rem;
    font-size: 0.95rem;
    color: var(--coach-primary);
    transition: all 0.3s ease;
    backdrop-filter: blur(10px);
    width: 100%;
}

.search-box input::placeholder {
    color: rgba(26, 54, 93, 0.5);
}

.search-box input:focus {
    outline: none;
    border-color: var(--coach-accent);
    box-shadow: 0 0 0 3px rgba(79, 209, 199, 0.1);
    background: rgba(255, 255, 255, 1);
    transform: scale(1.02);
}

.view-options {
    display: flex;
    background: rgba(255, 255, 255, 0.9);
    border-radius: 12px;
    padding: 0.3rem;
    border: 1px solid rgba(79, 209, 199, 0.2);
    backdrop-filter: blur(10px);
}

.view-btn {
    padding: 0.6rem 1rem;
    border: none;
    background: transparent;
    border-radius: 8px;
    color: var(--coach-secondary);
    cursor: pointer;
    transition: all 0.3s ease;
    font-size: 1rem;
}

.view-btn.active {
    background: linear-gradient(135deg, var(--coach-primary) 0%, var(--coach-secondary) 100%);
    color: white;
    box-shadow: 0 4px 15px rgba(26, 54, 93, 0.2);
}

.view-btn:hover:not(.active) {
    background: rgba(79, 209, 199, 0.1);
    color: var(--coach-primary);
}

/* User Cards - Grid View */
.grid-view {
    display: none;
}

.grid-view.active {
    display: block;
}

.user-card {
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.95) 0%, rgba(255, 255, 255, 0.98) 100%);
    backdrop-filter: blur(20px);
    border-radius: 20px;
    padding: 0;
    box-shadow: 
        0 10px 30px rgba(26, 54, 93, 0.08),
        0 0 0 1px rgba(79, 209, 199, 0.1);
    border: 1px solid rgba(79, 209, 199, 0.15);
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    overflow: hidden;
    position: relative;
    height: 100%;
}

.user-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(79, 209, 199, 0.1), transparent);
    transition: left 0.6s ease;
}

.user-card:hover::before {
    left: 100%;
}

.user-card:hover {
    transform: translateY(-8px) scale(1.02);
    box-shadow: 
        0 25px 50px rgba(26, 54, 93, 0.15),
        0 0 0 1px rgba(79, 209, 199, 0.2);
    border-color: rgba(79, 209, 199, 0.3);
}

.user-card-header {
    background: linear-gradient(135deg, var(--coach-primary) 0%, var(--coach-secondary) 100%);
    padding: 1rem 1.5rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
    color: white;
    font-weight: 600;
    font-size: 0.9rem;
}

.days-badge {
    background: rgba(255, 255, 255, 0.2) !important;
    color: white !important;
    border: 1px solid rgba(255, 255, 255, 0.3);
    border-radius: 20px;
    padding: 0.4rem 0.8rem;
    font-size: 0.8rem;
    font-weight: 600;
}

.user-card-body {
    padding: 1.5rem;
}

.user-info {
    display: flex;
    align-items: center;
    margin-bottom: 1.5rem;
}

.user-avatar {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--coach-accent) 0%, var(--coach-gold) 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: 700;
    font-size: 1.2rem;
    margin-right: 1rem;
    box-shadow: 0 8px 25px rgba(79, 209, 199, 0.3);
    border: 3px solid rgba(255, 255, 255, 0.9);
}

.user-details {
    flex: 1;
}

.user-name {
    font-weight: 700;
    color: var(--coach-primary);
    margin: 0 0 0.3rem 0;
    font-size: 1.1rem;
}

.user-plan {
    color: #64748b;
    font-size: 0.9rem;
    font-weight: 500;
}

.user-stats {
    display: flex;
    justify-content: space-around;
    margin-bottom: 1.5rem;
    padding: 1rem;
    background: rgba(79, 209, 199, 0.05);
    border-radius: 12px;
    border: 1px solid rgba(79, 209, 199, 0.1);
}

.stat-item {
    text-align: center;
}

.stat-value {
    font-size: 1.4rem;
    font-weight: 800;
    color: var(--coach-secondary);
    line-height: 1;
}

.stat-label {
    font-size: 0.8rem;
    color: #64748b;
    font-weight: 500;
    margin-top: 0.2rem;
}

.chat-btn {
    background: linear-gradient(135deg, var(--coach-accent) 0%, var(--coach-success) 100%) !important;
    border: none;
    border-radius: 12px;
    padding: 0.75rem 1.5rem;
    color: white;
    font-weight: 600;
    transition: all 0.3s ease;
    text-decoration: none;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
}

.chat-btn:hover {
    background: linear-gradient(135deg, #2dd4bf 0%, #22c55e 100%) !important;
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(79, 209, 199, 0.3);
    color: white;
    text-decoration: none;
}

/* List View */
.list-view {
    display: none;
}

.list-view.active {
    display: block;
}

.list-view .user-card {
    border-radius: 16px;
    padding: 1.5rem;
    margin-bottom: 1rem;
}

.list-view .user-avatar {
    width: 50px;
    height: 50px;
    font-size: 1rem;
}

.list-view .user-stats {
    background: transparent;
    border: none;
    padding: 0;
    margin: 0;
}

.list-view .stat-item {
    margin-right: 2rem;
}

.list-view .stat-value {
    font-size: 1.2rem;
}

/* No Users State */
.no-users-card {
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.9) 0%, rgba(255, 255, 255, 0.95) 100%);
    backdrop-filter: blur(20px);
    border-radius: 20px;
    padding: 4rem 2rem;
    text-align: center;
    box-shadow: 
        0 20px 40px rgba(26, 54, 93, 0.1),
        0 0 0 1px rgba(79, 209, 199, 0.1);
    border: 2px dashed rgba(79, 209, 199, 0.3);
}

.no-users-icon {
    font-size: 4rem;
    color: var(--coach-accent);
    margin-bottom: 1.5rem;
}

.no-users-card h3 {
    color: var(--coach-primary);
    font-weight: 700;
    margin-bottom: 1rem;
}

.no-users-card p {
    color: #64748b;
    font-size: 1.1rem;
    margin: 0;
}

/* Responsive Design */
@media (max-width: 992px) {
    .subscribers-inner {
        padding: 1.5rem;
    }
    
    .page-header {
        padding: 1.5rem;
        flex-direction: column;
        align-items: stretch;
        gap: 1.5rem;
    }
    
    .header-controls {
        justify-content: space-between;
    }
    
    .search-box {
        min-width: 200px;
        flex: 1;
    }
}

@media (max-width: 768px) {
    .subscribers-inner {
        padding: 1rem;
    }
    
    .page-title {
        font-size: 1.8rem;
    }
    
    .user-card-body {
        padding: 1rem;
    }
    
    .user-stats {
        flex-direction: column;
        gap: 1rem;
    }
    
    .stat-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .list-view .user-stats {
        flex-direction: row;
        gap: 0;
    }
    
    .search-box {
        min-width: 100%;
    }
    
    .view-options {
        align-self: center;
    }
}

/* Animations */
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

.user-card {
    animation: fadeInUp 0.6s ease forwards;
    opacity: 0;
}

.user-card:nth-child(1) { animation-delay: 0.1s; }
.user-card:nth-child(2) { animation-delay: 0.2s; }
.user-card:nth-child(3) { animation-delay: 0.3s; }
.user-card:nth-child(4) { animation-delay: 0.4s; }
.user-card:nth-child(5) { animation-delay: 0.5s; }
.user-card:nth-child(6) { animation-delay: 0.6s; }

.no-users-card {
    animation: fadeInUp 0.8s ease forwards 0.3s;
    opacity: 0;
}
</style>

<div class="subscribers-content">
    <div class="subscribers-inner">
        <!-- Page Header -->
        <div class="page-header d-flex justify-content-between align-items-center">
            <h1 class="page-title"><i class="fas fa-users"></i>My Subscribers</h1>
            <div class="header-controls">
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" id="userSearch" class="form-control" placeholder="Search subscribers...">
                </div>
                <div class="view-options">
                    <div class="view-btn active" data-view="grid"><i class="fas fa-th"></i></div>
                    <div class="view-btn" data-view="list"><i class="fas fa-list"></i></div>
                </div>
            </div>
        </div>

        <!-- Grid View -->
        <div class="grid-view active">
            <div class="row">
                <?php if ($users && mysqli_num_rows($users) > 0): ?>
                    <?php while ($user = mysqli_fetch_assoc($users)):
                        $end_date = new DateTime($user['end_date']);
                        $today = new DateTime();
                        $days_remaining = $today->diff($end_date)->format('%a');

                        // Initials for avatar
                        $name_parts = explode(' ', $user['name']);
                        $initials = strtoupper(substr($name_parts[0], 0, 1));
                        if (count($name_parts) > 1) {
                            $initials .= strtoupper(substr($name_parts[1], 0, 1));
                        }
                    ?>
                        <div class="col-lg-4 col-md-6 mb-4">
                            <div class="user-card">
                                <div class="user-card-header">
                                    <span>Active Plan</span>
                                    <span class="badge days-badge"><?php echo $days_remaining; ?> days left</span>
                                </div>
                                <div class="user-card-body">
                                    <div class="user-info">
                                        <div class="user-avatar"><?php echo $initials; ?></div>
                                        <div class="user-details">
                                            <h5 class="user-name"><?= htmlspecialchars($user['name']) ?></h5>
                                            <div class="user-plan">Since <?= date('M j, Y', strtotime($user['start_date'])) ?></div>
                                        </div>
                                    </div>
                                    <div class="user-stats">
                                        <div class="stat-item">
                                            <div class="stat-value">12</div>
                                            <div class="stat-label">Workouts</div>
                                        </div>
                                        <div class="stat-item">
                                            <div class="stat-value">8</div>
                                            <div class="stat-label">Messages</div>
                                        </div>
                                        <div class="stat-item">
                                            <div class="stat-value">92%</div>
                                            <div class="stat-label">Progress</div>
                                        </div>
                                    </div>
                                    <div class="d-grid">
                                        <a href="coach_view_chat.php?user_id=<?= $user['id'] ?>" class="btn chat-btn">
                                            <i class="fas fa-comment-dots"></i> Start Chat
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="no-users-card">
                            <div class="no-users-icon"><i class="fas fa-user-slash"></i></div>
                            <h3>No Active Subscribers</h3>
                            <p class="text-muted">You don't have any active subscribers at the moment.</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- List View -->
        <div class="list-view">
            <?php if ($users && mysqli_num_rows($users) > 0): ?>
                <?php mysqli_data_seek($users, 0); ?>
                <?php while ($user = mysqli_fetch_assoc($users)):
                    $end_date = new DateTime($user['end_date']);
                    $today = new DateTime();
                    $days_remaining = $today->diff($end_date)->format('%a');

                    $name_parts = explode(' ', $user['name']);
                    $initials = strtoupper(substr($name_parts[0], 0, 1));
                    if (count($name_parts) > 1) {
                        $initials .= strtoupper(substr($name_parts[1], 0, 1));
                    }
                ?>
                    <div class="user-card">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="user-info d-flex align-items-center">
                                <div class="user-avatar me-3"><?= $initials; ?></div>
                                <div class="user-details">
                                    <h5 class="user-name mb-1"><?= htmlspecialchars($user['name']) ?></h5>
                                    <div class="user-plan">Member since <?= date('M j, Y', strtotime($user['start_date'])) ?> • <?= $days_remaining ?> days remaining</div>
                                </div>
                            </div>
                            <div class="d-flex align-items-center">
                                <div class="user-stats me-4">
                                    <div class="d-flex">
                                        <div class="stat-item me-3">
                                            <div class="stat-value">12</div>
                                            <div class="stat-label">Workouts</div>
                                        </div>
                                        <div class="stat-item">
                                            <div class="stat-value">8</div>
                                            <div class="stat-label">Messages</div>
                                        </div>
                                    </div>
                                </div>
                                <a href="coach_view_chat.php?user_id=<?= $user['id'] ?>" class="btn chat-btn">
                                    <i class="fas fa-comment-dots"></i> Chat
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-users-card">
                    <div class="no-users-icon"><i class="fas fa-user-slash"></i></div>
                    <h3>No Active Subscribers</h3>
                    <p class="text-muted">You don't have any active subscribers at the moment.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const viewButtons = document.querySelectorAll('.view-btn');
    const gridView = document.querySelector('.grid-view');
    const listView = document.querySelector('.list-view');
    
    viewButtons.forEach(button => {
        button.addEventListener('click', function() {
            viewButtons.forEach(btn => btn.classList.remove('active'));
            this.classList.add('active');
            
            if (this.getAttribute('data-view') === 'grid') {
                gridView.classList.add('active');
                listView.classList.remove('active');
            } else {
                gridView.classList.remove('active');
                listView.classList.add('active');
            }
        });
    });

    // Enhanced search functionality
    const searchInput = document.getElementById('userSearch');
    if (searchInput) {
        searchInput.addEventListener('keyup', function() {
            const searchTerm = this.value.toLowerCase();
            const userCards = document.querySelectorAll('.user-card');
            let visibleCount = 0;
            
            userCards.forEach((card, index) => {
                const userName = card.querySelector('.user-name');
                if (userName) {
                    const isVisible = userName.textContent.toLowerCase().includes(searchTerm);
                    card.style.display = isVisible ? '' : 'none';
                    
                    if (isVisible) {
                        card.style.animationDelay = (visibleCount * 0.1) + 's';
                        visibleCount++;
                    }
                }
            });
        });
    }

    // Add hover effects
    const userCards = document.querySelectorAll('.user-card');
    userCards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            if (!this.classList.contains('no-users-card')) {
                this.style.transform = 'translateY(-8px) scale(1.02)';
            }
        });
        
        card.addEventListener('mouseleave', function() {
            if (!this.classList.contains('no-users-card')) {
                this.style.transform = 'translateY(0) scale(1)';
            }
        });
    });
});
</script>

<?php
// ✅ End capture and include coach layout
$page_content = ob_get_clean();
include("coachlayout.php");
?>