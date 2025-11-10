<?php
$required_role = 'admin';
include("session_protect.php");
include("db.php");

if (!isset($_SESSION['admin_id'])) {
    header("Location: adminlogin.php");
    exit();
}

// Prevent dashboard caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

$users = mysqli_query($conn, "SELECT * FROM users ORDER BY id DESC");

if (!$users) {
    die("❌ Error fetching users: " . mysqli_error($conn));
}

// Get statistics
$total_users = mysqli_num_rows($users);
$admin_count = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM users WHERE role = 'admin'"));
$coach_count = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM users WHERE role = 'coach'"));
$user_count = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM users WHERE role = 'user'"));
$pending_applications = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM coach_applications WHERE status = 'pending'"));

// Set page title for layout
$page_title = "Admin Dashboard - FitTrack";

// Page content
ob_start();
?>

<style>
/* Fixed Dashboard Styles - Proper Spacing */
.dashboard-container {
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

.welcome-title {
    font-size: 2.5rem;
    font-weight: 700;
    color: #1e293b;
    margin-bottom: 0.5rem;
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.welcome-title i {
    color: #3b82f6;
}

.welcome-subtitle {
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
.stat-icon.pending { background: linear-gradient(135deg, #ef4444, #dc2626); }

.stat-number {
    font-size: 2.5rem;
    font-weight: 800;
    margin-bottom: 0.5rem;
}

.stat-number.total { color: #3b82f6; }
.stat-number.admins { color: #10b981; }
.stat-number.coaches { color: #f59e0b; }
.stat-number.users { color: #8b5cf6; }
.stat-number.pending { color: #ef4444; }

.stat-label {
    color: #64748b;
    font-weight: 600;
    text-transform: uppercase;
    font-size: 0.8rem;
    letter-spacing: 0.05em;
}

/* Alert */
.alert-enhanced {
    background: linear-gradient(135deg, #dcfce7, #bbf7d0);
    border: 1px solid #86efac;
    color: #166534;
    border-radius: 12px;
    margin-bottom: 2rem;
}

/* Quick Links */
.quick-links-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 2rem;
    margin-bottom: 2rem;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.section-title {
    font-size: 1.5rem;
    font-weight: 700;
    color: #1e293b;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 1.5rem;
}

.section-title i {
    color: #3b82f6;
}

.quick-link-btn {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 1.25rem 1.5rem;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    color: #374151;
    text-decoration: none;
    font-weight: 600;
    transition: all 0.3s ease;
    height: 100%;
}

.quick-link-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.1);
    color: #fff;
}

.quick-link-btn.transformations:hover { 
    background: linear-gradient(135deg, #3b82f6, #1d4ed8);
    border-color: #3b82f6;
}
.quick-link-btn.gallery:hover { 
    background: linear-gradient(135deg, #8b5cf6, #7c3aed);
    border-color: #8b5cf6;
}
.quick-link-btn.applications:hover { 
    background: linear-gradient(135deg, #f59e0b, #d97706);
    border-color: #f59e0b;
}
.quick-link-btn.chat:hover { 
    background: linear-gradient(135deg, #10b981, #047857);
    border-color: #10b981;
}
.quick-link-btn.logout:hover { 
    background: linear-gradient(135deg, #ef4444, #dc2626);
    border-color: #ef4444;
}

/* Users Table */
.users-table-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 2rem;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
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

/* Role Badges */
.role-badge {
    padding: 0.5rem 1rem;
    border-radius: 20px;
    font-weight: 600;
    font-size: 0.85rem;
    color: #fff;
}

.role-admin { background: linear-gradient(135deg, #10b981, #047857); }
.role-coach { background: linear-gradient(135deg, #f59e0b, #d97706); }
.role-user { background: linear-gradient(135deg, #3b82f6, #1d4ed8); }

/* Action Buttons */
.actions-container {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
}

.action-btn {
    padding: 0.5rem 0.75rem;
    border-radius: 8px;
    font-size: 0.8rem;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.3s ease;
    border: 1px solid transparent;
    color: #fff;
}

.action-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
    color: #fff;
}

.btn-view { background: linear-gradient(135deg, #3b82f6, #1d4ed8); }
.btn-workouts { background: linear-gradient(135deg, #f59e0b, #d97706); }
.btn-meals { background: linear-gradient(135deg, #8b5cf6, #7c3aed); }
.btn-demote { background: linear-gradient(135deg, #ef4444, #dc2626); }
.btn-delete { background: linear-gradient(135deg, #ef4444, #dc2626); }

/* Empty State */
.empty-state {
    text-align: center;
    padding: 3rem 1rem;
    color: #64748b;
}

.empty-state i {
    font-size: 3rem;
    margin-bottom: 1rem;
    opacity: 0.5;
    color: #94a3b8;
}

.empty-state h5 {
    margin-bottom: 0.5rem;
    color: #374151;
}

/* Responsive Design */
@media (max-width: 768px) {
    .page-header {
        padding: 1.5rem;
        margin-bottom: 1.5rem;
    }
    
    .welcome-title {
        font-size: 2rem;
        flex-direction: column;
        text-align: center;
        gap: 0.5rem;
    }
    
    .stat-card .card-body {
        padding: 1rem;
    }
    
    .stat-number {
        font-size: 2rem;
    }
    
    .quick-links-card, .users-table-card {
        padding: 1.5rem;
    }
    
    .actions-container {
        flex-direction: column;
        gap: 0.25rem;
    }
    
    .action-btn {
        width: 100%;
        text-align: center;
        justify-content: center;
    }
}

@media (max-width: 480px) {
    .quick-link-btn {
        padding: 1rem;
        font-size: 0.9rem;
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

.stat-card, .quick-links-card, .users-table-card {
    animation: fadeInUp 0.6s ease forwards;
}

.spin {
    animation: spin 1s linear infinite;
}

@keyframes spin {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}
</style>

<div class="dashboard-container">
    <!-- Header Section -->
    <div class="page-header">
        <h1 class="welcome-title">
            <i class="bi bi-speedometer2"></i>
            Welcome, <?= htmlspecialchars($_SESSION['user_name']); ?>!
        </h1>
        <p class="welcome-subtitle">Manage your FitTrack platform from this comprehensive dashboard</p>
    </div>

    <!-- Statistics Cards -->
    <div class="stats-section">
        <div class="row g-4">
            <div class="col-xl-2 col-lg-4 col-md-6">
                <div class="card stat-card h-100">
                    <div class="card-body">
                        <div class="stat-icon total">
                            <i class="bi bi-people-fill"></i>
                        </div>
                        <div class="stat-number total"><?= $total_users ?></div>
                        <div class="stat-label">Total Users</div>
                    </div>
                </div>
            </div>
            <div class="col-xl-2 col-lg-4 col-md-6">
                <div class="card stat-card h-100">
                    <div class="card-body">
                        <div class="stat-icon admins">
                            <i class="bi bi-shield-check"></i>
                        </div>
                        <div class="stat-number admins"><?= $admin_count ?></div>
                        <div class="stat-label">Admins</div>
                    </div>
                </div>
            </div>
            <div class="col-xl-2 col-lg-4 col-md-6">
                <div class="card stat-card h-100">
                    <div class="card-body">
                        <div class="stat-icon coaches">
                            <i class="bi bi-person-badge"></i>
                        </div>
                        <div class="stat-number coaches"><?= $coach_count ?></div>
                        <div class="stat-label">Coaches</div>
                    </div>
                </div>
            </div>
            <div class="col-xl-2 col-lg-4 col-md-6">
                <div class="card stat-card h-100">
                    <div class="card-body">
                        <div class="stat-icon users">
                            <i class="bi bi-person"></i>
                        </div>
                        <div class="stat-number users"><?= $user_count ?></div>
                        <div class="stat-label">Members</div>
                    </div>
                </div>
            </div>
            <div class="col-xl-2 col-lg-4 col-md-6">
                <div class="card stat-card h-100">
                    <div class="card-body">
                        <div class="stat-icon pending">
                            <i class="bi bi-clock-history"></i>
                        </div>
                        <div class="stat-number pending"><?= $pending_applications ?></div>
                        <div class="stat-label">Pending</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if (isset($_SESSION['message'])): ?>
        <div class="alert alert-enhanced alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>
            <?= htmlspecialchars($_SESSION['message']); unset($_SESSION['message']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Quick Links Section -->
    <div class="quick-links-card">
        <h3 class="section-title">
            <i class="bi bi-lightning-fill"></i>
            Quick Actions
        </h3>
        <div class="row g-3">
            <div class="col-lg-4 col-md-6">
                <a href="approve_transformation.php" class="quick-link-btn transformations">
                    <i class="bi bi-images"></i>
                    Approve Transformations
                </a>
            </div>
            <div class="col-lg-4 col-md-6">
                <a href="gallery.php" class="quick-link-btn gallery">
                    <i class="bi bi-camera-fill"></i>
                    Gallery Management
                </a>
            </div>
            <div class="col-lg-4 col-md-6">
                <a href="admin_coach_applications.php" class="quick-link-btn applications">
                    <i class="bi bi-file-earmark-person"></i>
                    Coach Applications
                </a>
            </div>
            <div class="col-lg-4 col-md-6">
                <a href="admin_chat_monitor.php" class="quick-link-btn chat">
                    <i class="bi bi-chat-dots-fill"></i>
                    Chat Monitor
                </a>
            </div>
            <div class="col-lg-4 col-md-6">
                <a href="logout.php" class="quick-link-btn logout" onclick="return confirm('Are you sure you want to logout?')">
                    <i class="bi bi-box-arrow-right"></i>
                    Logout
                </a>
            </div>
        </div>
    </div>

    <!-- Users Table Section -->
    <div class="users-table-card">
        <h3 class="section-title">
            <i class="bi bi-people-fill"></i>
            Registered Users
        </h3>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th><i class="bi bi-hash me-1"></i>ID</th>
                        <th><i class="bi bi-person-fill me-1"></i>Name</th>
                        <th><i class="bi bi-envelope-fill me-1"></i>Email</th>
                        <th><i class="bi bi-shield-check me-1"></i>Role</th>
                        <th><i class="bi bi-gear-fill me-1"></i>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    mysqli_data_seek($users, 0); // Reset pointer
                    if (mysqli_num_rows($users) > 0):
                        while ($row = mysqli_fetch_assoc($users)): 
                    ?>
                        <tr>
                            <td>
                                <span class="badge bg-light text-dark">#<?= $row['id']; ?></span>
                            </td>
                            <td>
                                <strong><?= htmlspecialchars($row['name']); ?></strong>
                            </td>
                            <td>
                                <?= htmlspecialchars($row['email']); ?>
                            </td>
                            <td>
                                <span class="role-badge role-<?= $row['role']; ?>">
                                    <?php
                                    $role_icons = [
                                        'admin' => 'shield-check',
                                        'coach' => 'person-badge',
                                        'user' => 'person'
                                    ];
                                    ?>
                                    <i class="bi bi-<?= $role_icons[$row['role']]; ?> me-1"></i>
                                                                        <?= htmlspecialchars($row['role']); ?>
                                </span>
                            </td>
                            <td>
                                <div class="actions-container">
                                    <!-- View Profile -->
                                    <a href="user_profile_details.php?id=<?= $row['id'] ?>" class="action-btn btn-view" title="View Profile">
                                        <i class="bi bi-person-lines-fill me-1"></i>Profile
                                    </a>

                                    <!-- View Workouts -->
                                    <a href="viewuserworkouts.php?id=<?= $row['id']; ?>" class="action-btn btn-workouts" title="View Workouts">
                                        <i class="bi bi-activity me-1"></i>Workouts
                                    </a>

                                    <!-- View Meals -->
                                    <a href="viewusermeals.php?id=<?= $row['id']; ?>" class="action-btn btn-meals" title="View Meals">
                                        <i class="bi bi-egg-fried me-1"></i>Meals
                                    </a>

                                    <!-- Role Management: Only demote coaches -->
                                    <?php if ($row['role'] === 'coach'): ?>
                                        <a href="demote_coach.php?id=<?= $row['id']; ?>" class="action-btn btn-demote" 
                                           onclick="return confirm('Demote this coach to user?');" title="Demote to User">
                                            <i class="bi bi-arrow-down-circle me-1"></i>Demote
                                        </a>
                                    <?php endif; ?>

                                    <!-- Delete User -->
                                    <a href="deleteuser.php?id=<?= $row['id']; ?>" class="action-btn btn-delete" 
                                       onclick="return confirm('Delete this user? This action cannot be undone.');" title="Delete User">
                                        <i class="bi bi-trash me-1"></i>Delete
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php 
                        endwhile;
                    else: 
                    ?>
                        <tr>
                            <td colspan="5">
                                <div class="empty-state">
                                    <i class="bi bi-inbox"></i>
                                    <h5>No Users Found</h5>
                                    <p>There are currently no registered users in the system.</p>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Auto-hide alerts after 5 seconds
    setTimeout(function() {
        const alerts = document.querySelectorAll('.alert-enhanced');
        alerts.forEach(alert => {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        });
    }, 5000);

    // Add loading states to action buttons
    document.querySelectorAll('a[onclick*="confirm"]').forEach(link => {
        link.addEventListener('click', function(e) {
            if (this.onclick && this.onclick()) {
                this.innerHTML = '<i class="bi bi-arrow-clockwise spin me-1"></i>Processing...';
                this.style.pointerEvents = 'none';
            }
        });
    });
</script>

<?php
$page_content = ob_get_clean();

// Include the layout
include("adminlayout.php");
?>

