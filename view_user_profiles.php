<?php
$allowed_roles = ['admin', 'coach']; 
include("session_protect.php");
include("db.php");

// Detect role
if (isset($_SESSION['admin_id'])) {
    $user_role = 'admin';
    $user_id   = $_SESSION['admin_id'];
} elseif (isset($_SESSION['coach_id'])) {
    $user_role = 'coach';
    $user_id   = $_SESSION['coach_id'];
} else {
    header("Location: login.php");
    exit();
}

// Fetch all users + profile (✅ FIXED query: removed u.photo_path, kept p.photo_path)
$query = "SELECT 
    u.id, 
    u.name AS login_name, 
    u.email, 
    u.role, 
    u.created_at, 
    p.photo_path AS profile_photo,
    p.full_name, 
    p.gender, 
    p.age, 
    p.height_cm, 
    p.weight_kg, 
    p.activity_level, 
    p.address, 
    p.body_type, 
    p.goal, 
    p.calorie_goal, 
    p.protein_goal
FROM users u
LEFT JOIN user_profile p ON u.id = p.user_id
ORDER BY u.id DESC";
$result = mysqli_query($conn, $query);

// Stats
$total_profiles   = mysqli_num_rows($result);
$admin_profiles   = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM users WHERE role = 'admin'"));
$coach_profiles   = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM users WHERE role = 'coach'"));
$user_profiles    = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM users WHERE role = 'user'"));
$complete_profiles= mysqli_num_rows(mysqli_query($conn, "SELECT * FROM users u INNER JOIN user_profile p ON u.id = p.user_id"));

// ✅ Page title
$page_title = "User Profiles";

// ✅ Capture page content
ob_start();
?>

<style>
/* Enhanced User Profiles Page Styles */
.profiles-container {
    padding: 0;
    margin: 0;
}

/* Header Section */
.page-header {
    background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
    border-radius: 12px;
    padding: 2rem;
    margin-bottom: 2rem;
    border: 1px solid #e2e8f0;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.page-header h1 {
    font-size: 2.5rem;
    font-weight: 700;
    color: #1e293b;
    margin-bottom: 0.5rem;
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.page-header h1 i {
    color: #3b82f6;
}

.page-subtitle {
    color: #64748b;
    font-size: 1.1rem;
    margin: 0;
}

/* Statistics Cards */
.stats-section {
    margin-bottom: 2rem;
}

.stat-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    transition: all 0.3s ease;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.stat-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.1);
}

.stat-card .card-body {
    padding: 1.5rem;
    text-align: center;
}

.stat-icon {
    width: 60px;
    height: 60px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 1rem;
    font-size: 1.5rem;
    color: #fff;
}

.stat-icon.total { background: linear-gradient(135deg, #3b82f6, #1d4ed8); }
.stat-icon.admins { background: linear-gradient(135deg, #10b981, #047857); }
.stat-icon.coaches { background: linear-gradient(135deg, #f59e0b, #d97706); }
.stat-icon.users { background: linear-gradient(135deg, #8b5cf6, #7c3aed); }
.stat-icon.complete { background: linear-gradient(135deg, #06b6d4, #0891b2); }

.stat-number {
    font-size: 2.5rem;
    font-weight: 800;
    margin-bottom: 0.5rem;
}

.stat-number.total { color: #3b82f6; }
.stat-number.admins { color: #10b981; }
.stat-number.coaches { color: #f59e0b; }
.stat-number.users { color: #8b5cf6; }
.stat-number.complete { color: #06b6d4; }

.stat-label {
    color: #64748b;
    font-weight: 600;
    text-transform: uppercase;
    font-size: 0.8rem;
    letter-spacing: 0.05em;
}

/* Search and Filter Section */
.search-filter-section {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 1.5rem;
    margin-bottom: 2rem;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.search-input {
    border: 1px solid #d1d5db;
    border-radius: 8px;
    padding: 0.75rem 1rem;
    font-size: 0.95rem;
    transition: all 0.3s ease;
}

.search-input:focus {
    outline: none;
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}

.filter-select {
    border: 1px solid #d1d5db;
    border-radius: 8px;
    padding: 0.75rem 1rem;
    font-size: 0.95rem;
    transition: all 0.3s ease;
    background: #fff;
}

.filter-select:focus {
    outline: none;
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}

/* Users Grid */
.users-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.user-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 1.5rem;
    transition: all 0.3s ease;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.user-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.1);
}

.user-header {
    display: flex;
    align-items: center;
    gap: 1rem;
    margin-bottom: 1rem;
}

.user-avatar {
    width: 60px;
    height: 60px;
    border-radius: 12px;
    object-fit: cover;
    border: 2px solid #e2e8f0;
    background: linear-gradient(135deg, #f1f5f9, #e2e8f0);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    color: #64748b;
}

.user-info h4 {
    margin: 0;
    font-size: 1.1rem;
    font-weight: 600;
    color: #1e293b;
}

.user-info .email {
    color: #64748b;
    font-size: 0.9rem;
    margin: 0.25rem 0 0.5rem 0;
}

.role-badge {
    padding: 0.25rem 0.75rem;
    border-radius: 20px;
    font-weight: 600;
    font-size: 0.75rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.role-admin { background: linear-gradient(135deg, #10b981, #047857); color: #fff; }
.role-coach { background: linear-gradient(135deg, #f59e0b, #d97706); color: #fff; }
.role-user { background: linear-gradient(135deg, #3b82f6, #1d4ed8); color: #fff; }

.user-details {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0.75rem;
    margin-bottom: 1rem;
}

.detail-item {
    display: flex;
    flex-direction: column;
}

.detail-label {
    font-size: 0.75rem;
    font-weight: 600;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    margin-bottom: 0.25rem;
}

.detail-value {
    font-size: 0.9rem;
    font-weight: 500;
    color: #1e293b;
}

.user-actions {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
    margin-top: 1rem;
    padding-top: 1rem;
    border-top: 1px solid #f1f5f9;
}

.action-btn {
    padding: 0.5rem 0.75rem;
    border-radius: 8px;
    font-size: 0.8rem;
    font-weight: 600;
    text-decoration: none;
    border: 1px solid transparent;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 0.25rem;
}

.action-btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

.btn-primary {
    background: linear-gradient(135deg, #3b82f6, #1d4ed8);
    color: #fff;
}

.btn-secondary {
    background: linear-gradient(135deg, #6b7280, #4b5563);
    color: #fff;
}

.btn-success {
    background: linear-gradient(135deg, #10b981, #047857);
    color: #fff;
}

/* Users Table (Alternative View) */
.table-view {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 1.5rem;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    display: none;
}

.table-view.active {
    display: block;
}

.table {
    border-radius: 12px;
    overflow: hidden;
    border: 1px solid #e2e8f0;
    margin: 0;
}

.table th {
    background: linear-gradient(135deg, #1e293b, #334155);
    color: #fff;
    font-weight: 600;
    padding: 1rem;
    border: none;
}

.table td {
    padding: 1rem;
    vertical-align: middle;
    border-color: #f1f5f9;
    color: #374151;
}

.table-hover tbody tr:hover {
    background-color: #f8fafc;
}

/* View Toggle */
.view-toggle {
    display: flex;
    gap: 0.5rem;
    margin-bottom: 1rem;
}

.toggle-btn {
    padding: 0.5rem 1rem;
    border: 1px solid #d1d5db;
    border-radius: 8px;
    background: #fff;
    color: #6b7280;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s ease;
}

.toggle-btn.active {
    background: #3b82f6;
    color: #fff;
    border-color: #3b82f6;
}

.toggle-btn:hover:not(.active) {
    background: #f9fafb;
    color: #374151;
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 3rem;
    color: #64748b;
}

.empty-state i {
    font-size: 3rem;
    margin-bottom: 1rem;
    opacity: 0.5;
}

.empty-state h3 {
    margin-bottom: 0.5rem;
    color: #374151;
}

/* Responsive Design */
@media (max-width: 768px) {
    .page-header {
        padding: 1.5rem;
    }
    
    .page-header h1 {
        font-size: 2rem;
        flex-direction: column;
        text-align: center;
        gap: 0.5rem;
    }
    
    .users-grid {
        grid-template-columns: 1fr;
        gap: 1rem;
    }
    
    .user-card {
        padding: 1rem;
    }
    
    .user-details {
        grid-template-columns: 1fr;
        gap: 0.5rem;
    }
    
    .user-actions {
        flex-direction: column;
    }
    
    .action-btn {
        justify-content: center;
    }
    
    .search-filter-section .row > div {
        margin-bottom: 1rem;
    }
}

/* Loading Animation */
.loading {
    opacity: 0.6;
    pointer-events: none;
}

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

.user-card, .stat-card {
    animation: fadeInUp 0.6s ease forwards;
}
</style>

<div class="profiles-container">
    <!-- Header Section -->
    <div class="page-header">
        <h1><i class="bi bi-people-fill"></i> User Profiles</h1>
        <p class="page-subtitle">View and manage all user profiles and their fitness information</p>
    </div>

    <!-- Statistics Cards -->
    <div class="stats-section">
        <div class="row g-4">
            <div class="col-xl-2 col-lg-4 col-md-6">
                <div class="card stat-card h-100">
                    <div class="card-body">
                        <div class="stat-icon total"><i class="bi bi-people"></i></div>
                        <div class="stat-number total"><?= $total_profiles ?></div>
                        <div class="stat-label">Total Users</div>
                    </div>
                </div>
            </div>
            <div class="col-xl-2 col-lg-4 col-md-6">
                <div class="card stat-card h-100">
                    <div class="card-body">
                        <div class="stat-icon admins"><i class="bi bi-shield-check"></i></div>
                        <div class="stat-number admins"><?= $admin_profiles ?></div>
                        <div class="stat-label">Admins</div>
                    </div>
                </div>
            </div>
            <div class="col-xl-2 col-lg-4 col-md-6">
                <div class="card stat-card h-100">
                    <div class="card-body">
                        <div class="stat-icon coaches"><i class="bi bi-person-badge"></i></div>
                        <div class="stat-number coaches"><?= $coach_profiles ?></div>
                        <div class="stat-label">Coaches</div>
                    </div>
                </div>
            </div>
            <div class="col-xl-2 col-lg-4 col-md-6">
                <div class="card stat-card h-100">
                    <div class="card-body">
                        <div class="stat-icon users"><i class="bi bi-person"></i></div>
                        <div class="stat-number users"><?= $user_profiles ?></div>
                        <div class="stat-label">Members</div>
                    </div>
                </div>
            </div>
            <div class="col-xl-2 col-lg-4 col-md-6">
                <div class="card stat-card h-100">
                    <div class="card-body">
                        <div class="stat-icon complete"><i class="bi bi-check-circle"></i></div>
                        <div class="stat-number complete"><?= $complete_profiles ?></div>
                        <div class="stat-label">Complete</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Search and Filter Section -->
    <div class="search-filter-section">
        <div class="row align-items-center">
            <div class="col-md-6">
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0">
                        <i class="bi bi-search"></i>
                    </span>
                    <input type="text" class="search-input form-control border-start-0" 
                           placeholder="Search users by name or email..." id="userSearch">
                </div>
            </div>
            <div class="col-md-3">
                <select class="filter-select form-select" id="roleFilter">
                    <option value="">All Roles</option>
                    <option value="admin">Admin</option>
                    <option value="coach">Coach</option>
                    <option value="user">Member</option>
                </select>
            </div>
            <div class="col-md-3">
                <div class="view-toggle">
                    <button class="toggle-btn active" id="gridView">
                        <i class="bi bi-grid-3x3-gap-fill me-1"></i>Grid
                    </button>
                    <button class="toggle-btn" id="tableView">
                        <i class="bi bi-table me-1"></i>Table
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Users Grid View -->
    <div class="users-grid" id="usersGrid">
        <?php 
        mysqli_data_seek($result, 0);
        if (mysqli_num_rows($result) > 0):
            while ($row = mysqli_fetch_assoc($result)): 
        ?>
            <div class="user-card" data-role="<?= $row['role'] ?>" data-name="<?= htmlspecialchars($row['login_name']) ?>" data-email="<?= htmlspecialchars($row['email']) ?>">
                <div class="user-header">
                    <?php if (!empty($row['profile_photo']) && file_exists($row['profile_photo'])): ?>
                        <img src="<?= htmlspecialchars($row['profile_photo']) ?>" alt="Profile" class="user-avatar">
                    <?php else: ?>
                        <div class="user-avatar">
                            <i class="bi bi-person-fill"></i>
                        </div>
                    <?php endif; ?>
                    
                    <div class="user-info">
                        <h4><?= htmlspecialchars($row['full_name'] ?: $row['login_name']) ?></h4>
                        <p class="email"><?= htmlspecialchars($row['email']) ?></p>
                        <span class="role-badge role-<?= $row['role'] ?>">
                            <?= ucfirst($row['role']) ?>
                        </span>
                    </div>
                </div>
                
                <div class="user-details">
                    <?php if ($row['age']): ?>
                        <div class="detail-item">
                            <span class="detail-label">Age</span>
                            <span class="detail-value"><?= $row['age'] ?> years</span>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($row['gender']): ?>
                        <div class="detail-item">
                            <span class="detail-label">Gender</span>
                            <span class="detail-value"><?= ucfirst($row['gender']) ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($row['height_cm'] && $row['weight_kg']): ?>
                        <div class="detail-item">
                            <span class="detail-label">Height</span>
                            <span class="detail-value"><?= $row['height_cm'] ?> cm</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Weight</span>
                            <span class="detail-value"><?= $row['weight_kg'] ?> kg</span>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($row['activity_level']): ?>
                        <div class="detail-item">
                            <span class="detail-label">Activity</span>
                            <span class="detail-value"><?= ucfirst(str_replace('_', ' ', $row['activity_level'])) ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($row['goal']): ?>
                        <div class="detail-item">
                            <span class="detail-label">Goal</span>
                            <span class="detail-value"><?= ucfirst(str_replace('_', ' ', $row['goal'])) ?></span>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="user-actions">
                    <a href="user_profile_details.php?id=<?= $row['id'] ?>" class="action-btn btn-primary">
                        <i class="bi bi-eye"></i> View Profile
                    </a>
                    <?php if ($user_role === 'admin'): ?>
                        <a href="viewuserworkouts.php?id=<?= $row['id'] ?>" class="action-btn btn-secondary">
                            <i class="bi bi-activity"></i> Workouts
                        </a>
                        <a href="viewusermeals.php?id=<?= $row['id'] ?>" class="action-btn btn-success">
                            <i class="bi bi-egg-fried"></i> Meals
                        </a>
                    <?php endif; ?>
                </div>
                
                <div class="mt-2">
                    <small class="text-muted">
                        <i class="bi bi-calendar-event me-1"></i>
                        Joined <?= date('M j, Y', strtotime($row['created_at'])) ?>
                    </small>
                </div>
            </div>
        <?php 
            endwhile;
        else: 
        ?>
            <div class="empty-state col-12">
                <i class="bi bi-inbox"></i>
                <h3>No Users Found</h3>
                <p>There are currently no users in the system.</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Users Table View -->
    <div class="table-view" id="usersTable">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th><i class="bi bi-hash me-1"></i>ID</th>
                        <th><i class="bi bi-person me-1"></i>Name</th>
                        <th><i class="bi bi-envelope me-1"></i>Email</th>
                        <th><i class="bi bi-shield-check me-1"></i>Role</th>
                        <th><i class="bi bi-calendar-event me-1"></i>Registered</th>
                        <th><i class="bi bi-gear me-1"></i>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    mysqli_data_seek($result, 0);
                    while ($row = mysqli_fetch_assoc($result)): 
                    ?>
                        <tr data-role="<?= $row['role'] ?>" data-name="<?= htmlspecialchars($row['login_name']) ?>" data-email="<?= htmlspecialchars($row['email']) ?>">
                            <td><span class="badge bg-light text-dark">#<?= $row['id'] ?></span></td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <?php if (!empty($row['profile_photo']) && file_exists($row['profile_photo'])): ?>
                                        <img src="<?= htmlspecialchars($row['profile_photo']) ?>" alt="Profile" 
                                             class="rounded me-2" style="width: 32px; height: 32px; object-fit: cover;">
                                    <?php else: ?>
                                        <div class="bg-light rounded me-2 d-flex align-items-center justify-content-center" 
                                             style="width: 32px; height: 32px;">
                                            <i class="bi bi-person"></i>
                                        </div>
                                    <?php endif; ?>
                                    <strong><?= htmlspecialchars($row['full_name'] ?: $row['login_name']) ?></strong>
                                </div>
                            </td>
                            <td><?= htmlspecialchars($row['email']) ?></td>
                            <td><span class="role-badge role-<?= $row['role'] ?>"><?= ucfirst($row['role']) ?></span></td>
                            <td><?= date('M j, Y', strtotime($row['created_at'])) ?></td>
                            <td>
                                <div class="d-flex gap-1">
                                    <a href="user_profile_details.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <?php if ($user_role === 'admin'): ?>
                                        <a href="viewuserworkouts.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-secondary">
                                            <i class="bi bi-activity"></i>
                                        </a>
                                        <a href="viewusermeals.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-success">
                                            <i class="bi bi-egg-fried"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('userSearch');
    const roleFilter = document.getElementById('roleFilter');
    const gridView = document.getElementById('gridView');
    const tableView = document.getElementById('tableView');
    const usersGrid = document.getElementById('usersGrid');
    const usersTable = document.getElementById('usersTable');
    
    // Search and Filter functionality
    function filterUsers() {
        const searchTerm = searchInput.value.toLowerCase();
        const roleFilter_value = roleFilter.value.toLowerCase();
        
        const gridCards = usersGrid.querySelectorAll('.user-card');
        const tableRows = usersTable.querySelectorAll('tbody tr');
        
        // Filter grid cards
        gridCards.forEach(card => {
            const name = card.dataset.name.toLowerCase();
            const email = card.dataset.email.toLowerCase();
            const role = card.dataset.role.toLowerCase();
            
            const matchesSearch = name.includes(searchTerm) || email.includes(searchTerm);
            const matchesRole = !roleFilter_value || role === roleFilter_value;
            
            if (matchesSearch && matchesRole) {
                card.style.display = 'block';
            } else {
                card.style.display = 'none';
            }
        });
        
        // Filter table rows
        tableRows.forEach(row => {
            const name = row.dataset.name.toLowerCase();
            const email = row.dataset.email.toLowerCase();
            const role = row.dataset.role.toLowerCase();
            
            const matchesSearch = name.includes(searchTerm) || email.includes(searchTerm);
            const matchesRole = !roleFilter_value || role === roleFilter_value;
            
            if (matchesSearch && matchesRole) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }
    
    searchInput.addEventListener('input', filterUsers);
    roleFilter.addEventListener('change', filterUsers);
    
    // View toggle functionality
    gridView.addEventListener('click', function() {
        gridView.classList.add('active');
        tableView.classList.remove('active');
        usersGrid.style.display = 'grid';
        usersTable.classList.remove('active');
    });
    
    tableView.addEventListener('click', function() {
        tableView.classList.add('active');
        gridView.classList.remove('active');
        usersGrid.style.display = 'none';
        usersTable.classList.add('active');
    });
});
</script>

<?php
// ✅ Store captured page content
$page_content = ob_get_clean();

// ✅ Layout based on role
if ($user_role === 'admin') {
    include("adminlayout.php");
} else {
    include("coachlayout.php");
}
?>
