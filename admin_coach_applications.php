<?php
$required_role = 'admin';
include("session_protect.php");
include("db.php"); // Ensure DB connection is included

// Ensure only admins can access
if (!isset($_SESSION['admin_id'])) {
    header("Location: adminlogin.php");
    exit();
}

// Handle approval/rejection
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['id']) && isset($_POST['status'])) {
    $app_id = intval($_POST['id']);
    $action = $_POST['status'];

    if (in_array($action, ['approved', 'rejected'])) {
        $stmt = $conn->prepare("UPDATE coach_applications SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $action, $app_id);
        $stmt->execute();
        $stmt->close();

        $result = mysqli_query($conn, "SELECT user_id, email, name FROM coach_applications WHERE id = $app_id");
        $applicant = mysqli_fetch_assoc($result);
        $email = $applicant['email'];
        $name = $applicant['name'];
        $user_id = $applicant['user_id'];

        if ($action === 'approved' && $user_id) {
            mysqli_query($conn, "UPDATE users SET role = 'coach' WHERE id = $user_id");
        }

        $subject = "Your Coach Application Status - FitTrack";
        $message = ($action === 'approved') ?
            "Dear $name,\n\nCongratulations! Your coach application has been approved. You can now log in to your account as a coach on FitTrack.\n\nThank you!" :
            "Dear $name,\n\nWe're sorry to inform you that your coach application has been rejected. We appreciate your interest.\n\nRegards,\nFitTrack Team";

        $headers = "From: no-reply@fittrack.com";
        @mail($email, $subject, $message, $headers);

        $status_message = "Application #$app_id marked as $action.";
    } else {
        $status_message = "Invalid action.";
    }
}

$applications = mysqli_query($conn, "SELECT * FROM coach_applications ORDER BY applied_at DESC");
$total_applications = mysqli_num_rows($applications);
$pending_count = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM coach_applications WHERE status = 'pending'"));
$approved_count = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM coach_applications WHERE status = 'approved'"));
$rejected_count = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM coach_applications WHERE status = 'rejected'"));

// Set page title for layout
$page_title = "Coach Applications - FitTrack";

// Page content
ob_start();
?>

<style>
/* Enhanced Coach Applications Page Styles */
.applications-container {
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
.stat-icon.pending { background: linear-gradient(135deg, #f59e0b, #d97706); }
.stat-icon.approved { background: linear-gradient(135deg, #10b981, #047857); }
.stat-icon.rejected { background: linear-gradient(135deg, #ef4444, #dc2626); }

.stat-number {
    font-size: 2.5rem;
    font-weight: 800;
    margin-bottom: 0.5rem;
}

.stat-number.total { color: #3b82f6; }
.stat-number.pending { color: #f59e0b; }
.stat-number.approved { color: #10b981; }
.stat-number.rejected { color: #ef4444; }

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

/* Search and Filter Section */
.search-filter-section {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 1.5rem;
    margin-bottom: 2rem;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.search-input, .filter-select {
    border: 1px solid #d1d5db;
    border-radius: 8px;
    padding: 0.75rem 1rem;
    font-size: 0.95rem;
    transition: all 0.3s ease;
}

.search-input:focus, .filter-select:focus {
    outline: none;
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}

/* Applications Table */
.applications-table-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 1.5rem;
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
    font-size: 0.9rem;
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

/* Status Badges */
.status-badge {
    padding: 0.5rem 1rem;
    border-radius: 20px;
    font-weight: 600;
    font-size: 0.8rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
}

.status-pending { 
    background: linear-gradient(135deg, #fef3c7, #fde68a); 
    color: #92400e; 
    border: 1px solid #f59e0b;
}

.status-approved { 
    background: linear-gradient(135deg, #dcfce7, #bbf7d0); 
    color: #166534; 
    border: 1px solid #10b981;
}

.status-rejected { 
    background: linear-gradient(135deg, #fecaca, #fca5a5); 
    color: #991b1b; 
    border: 1px solid #ef4444;
}

/* Experience Badge */
.experience-badge {
    background: linear-gradient(135deg, #dbeafe, #bfdbfe);
    color: #1d4ed8;
    padding: 0.25rem 0.75rem;
    border-radius: 15px;
    font-size: 0.8rem;
    font-weight: 600;
    border: 1px solid #3b82f6;
}

/* File Links */
.file-link {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    color: #3b82f6;
    text-decoration: none;
    font-weight: 500;
    transition: all 0.3s ease;
    font-size: 0.9rem;
    padding: 0.25rem 0.5rem;
    border-radius: 6px;
    border: 1px solid #e0e7ff;
}

.file-link:hover {
    color: #1d4ed8;
    background: #f0f9ff;
    border-color: #3b82f6;
    transform: translateX(2px);
}

/* Action Buttons */
.action-buttons {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.btn-action {
    padding: 0.5rem 1rem;
    border-radius: 8px;
    font-size: 0.8rem;
    font-weight: 600;
    border: 1px solid transparent;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    text-decoration: none;
}

.btn-action:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

.btn-approve {
    background: linear-gradient(135deg, #10b981, #047857);
    color: #fff;
}

.btn-reject {
    background: linear-gradient(135deg, #ef4444, #dc2626);
    color: #fff;
}

.btn-view {
    background: linear-gradient(135deg, #3b82f6, #1d4ed8);
    color: #fff;
}

/* Application Card (Alternative Mobile View) */
.application-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 1.5rem;
    margin-bottom: 1rem;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    transition: all 0.3s ease;
}

.application-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.1);
}

.application-header {
    display: flex;
    justify-content: between;
    align-items: flex-start;
    margin-bottom: 1rem;
}

.applicant-info h4 {
    margin: 0;
    color: #1e293b;
    font-size: 1.1rem;
    font-weight: 600;
}

.applicant-info .email {
    color: #64748b;
    font-size: 0.9rem;
    margin: 0.25rem 0;
}

.applicant-info .phone {
    color: #64748b;
    font-size: 0.9rem;
}

.application-details {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin-bottom: 1rem;
}

.detail-group h6 {
    color: #64748b;
    font-size: 0.8rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    margin-bottom: 0.5rem;
}

.documents-section {
    margin-bottom: 1rem;
}

.documents-list {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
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

/* Loading Spinner */
.loading-spinner {
    display: none;
    width: 16px;
    height: 16px;
    border: 2px solid rgba(255, 255, 255, 0.3);
    border-radius: 50%;
    border-top-color: #fff;
    animation: spin 1s linear infinite;
    margin-left: 0.5rem;
}

@keyframes spin {
    to { transform: rotate(360deg); }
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
    
    .applications-table-card {
        padding: 1rem;
    }
    
    .table-responsive {
        font-size: 0.9rem;
    }
    
    .action-buttons {
        flex-direction: column;
    }
    
    .btn-action {
        justify-content: center;
    }
    
    .search-filter-section .row > div {
        margin-bottom: 1rem;
    }
}

@media (max-width: 576px) {
    .stat-card .card-body {
        padding: 1rem;
    }
    
    .stat-number {
        font-size: 2rem;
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

.stat-card, .applications-table-card {
    animation: fadeInUp 0.6s ease forwards;
}
</style>

<div class="applications-container">
    <!-- Header Section -->
    <div class="page-header">
        <h1><i class="bi bi-person-check-fill"></i> Coach Applications</h1>
        <p class="page-subtitle">Review and manage coach application requests</p>
    </div>

    <!-- Statistics Cards -->
    <div class="stats-section">
        <div class="row g-4">
            <div class="col-lg-3 col-md-6">
                <div class="card stat-card h-100">
                    <div class="card-body">
                        <div class="stat-icon total"><i class="bi bi-people"></i></div>
                        <div class="stat-number total"><?= $total_applications ?></div>
                        <div class="stat-label">Total Applications</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="card stat-card h-100">
                    <div class="card-body">
                        <div class="stat-icon pending"><i class="bi bi-clock"></i></div>
                        <div class="stat-number pending"><?= $pending_count ?></div>
                        <div class="stat-label">Pending Review</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="card stat-card h-100">
                    <div class="card-body">
                        <div class="stat-icon approved"><i class="bi bi-check-circle"></i></div>
                        <div class="stat-number approved"><?= $approved_count ?></div>
                        <div class="stat-label">Approved</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="card stat-card h-100">
                    <div class="card-body">
                        <div class="stat-icon rejected"><i class="bi bi-x-circle"></i></div>
                        <div class="stat-number rejected"><?= $rejected_count ?></div>
                        <div class="stat-label">Rejected</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if (!empty($status_message)): ?>
        <div class="alert alert-enhanced alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>
            <?= $status_message ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Search and Filter Section -->
    <div class="search-filter-section">
        <div class="row align-items-center">
            <div class="col-md-6">
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0">
                        <i class="bi bi-search"></i>
                    </span>
                    <input type="text" class="search-input form-control border-start-0" 
                           placeholder="Search applications by name or email..." id="applicationSearch">
                </div>
            </div>
            <div class="col-md-6">
                <select class="filter-select form-select" id="statusFilter">
                    <option value="">All Statuses</option>
                    <option value="pending">Pending</option>
                    <option value="approved">Approved</option>
                    <option value="rejected">Rejected</option>
                </select>
            </div>
        </div>
    </div>

    <!-- Applications Table -->
    <div class="applications-table-card">
        <h3 class="section-title">
            <i class="bi bi-list-ul"></i>
            All Applications
        </h3>
        
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th><i class="bi bi-hash me-1"></i>ID</th>
                        <th><i class="bi bi-person-fill me-1"></i>Applicant</th>
                        <th><i class="bi bi-envelope-fill me-1"></i>Contact</th>
                        <th><i class="bi bi-award-fill me-1"></i>Experience</th>
                        <th><i class="bi bi-file-earmark-text me-1"></i>Documents</th>
                        <th><i class="bi bi-clipboard-check me-1"></i>Status</th>
                        <th><i class="bi bi-calendar-event me-1"></i>Applied</th>
                        <th><i class="bi bi-gear-fill me-1"></i>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    mysqli_data_seek($applications, 0);
                    if (mysqli_num_rows($applications) > 0):
                        while ($app = mysqli_fetch_assoc($applications)): 
                    ?>
                        <tr data-name="<?= htmlspecialchars($app['name']) ?>" 
                            data-email="<?= htmlspecialchars($app['email']) ?>" 
                            data-status="<?= $app['status'] ?>">
                            <td>
                                <span class="badge bg-light text-dark">#<?= $app['id']; ?></span>
                            </td>
                            <td>
                                <div>
                                    <strong><?= htmlspecialchars($app['name']); ?></strong>
                                    <br>
                                    <small class="text-muted"><?= htmlspecialchars($app['email']); ?></small>
                                </div>
                            </td>
                            <td>
                                <div class="text-muted">
                                    <i class="bi bi-telephone me-1"></i>
                                    <?= htmlspecialchars($app['phone']); ?>
                                </div>
                            </td>
                            <td>
                                <span class="experience-badge">
                                    <?= htmlspecialchars($app['experience_years']); ?> years
                                </span>
                                <?php if ($app['certifications']): ?>
                                    <div class="mt-1">
                                        <small class="text-muted" title="<?= htmlspecialchars($app['certifications']); ?>">
                                            <i class="bi bi-award me-1"></i>Certified
                                        </small>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="d-flex flex-column gap-1">
                                    <?php if ($app['photo_path']): ?>
                                        <a href="<?= htmlspecialchars($app['photo_path']); ?>" target="_blank" class="file-link">
                                            <i class="bi bi-person-circle"></i> Photo
                                        </a>
                                    <?php endif; ?>
                                    <?php if ($app['certificate_path']): ?>
                                        <a href="<?= htmlspecialchars($app['certificate_path']); ?>" target="_blank" class="file-link">
                                            <i class="bi bi-file-earmark-pdf"></i> Certificate
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <span class="status-badge status-<?= $app['status']; ?>">
                                    <?php
                                    $status_icons = [
                                        'pending' => 'clock-fill',
                                        'approved' => 'check-circle-fill',
                                        'rejected' => 'x-circle-fill'
                                    ];
                                    ?>
                                    <i class="bi bi-<?= $status_icons[$app['status']]; ?>"></i>
                                    <?= ucfirst($app['status']); ?>
                                </span>
                            </td>
                            <td>
                                <small class="text-muted">
                                    <?= date('M j, Y', strtotime($app['applied_at'])); ?>
                                    <br>
                                    <span class="text-muted" style="font-size: 0.75rem;">
                                        <?= date('g:i A', strtotime($app['applied_at'])); ?>
                                    </span>
                                </small>
                            </td>
                            <td>
                                <?php if ($app['status'] == 'pending'): ?>
                                    <div class="action-buttons">
                                        <form method="POST" style="display:inline-block" onsubmit="showLoading(this)">
                                            <input type="hidden" name="id" value="<?= $app['id']; ?>">
                                            <input type="hidden" name="status" value="approved">
                                            <button type="submit" class="btn-action btn-approve">
                                                <i class="bi bi-check-lg"></i>Approve
                                                <span class="loading-spinner"></span>
                                            </button>
                                        </form>
                                        <form method="POST" style="display:inline-block" onsubmit="return confirmReject() && showLoading(this)">
                                            <input type="hidden" name="id" value="<?= $app['id']; ?>">
                                            <input type="hidden" name="status" value="rejected">
                                            <button type="submit" class="btn-action btn-reject">
                                                <i class="bi bi-x-lg"></i>Reject
                                                <span class="loading-spinner"></span>
                                            </button>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <span class="status-badge status-<?= $app['status']; ?>">
                                        <i class="bi bi-<?= $status_icons[$app['status']]; ?>"></i>
                                        <?= ucfirst($app['status']); ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php 
                        endwhile;
                    else: 
                    ?>
                        <tr>
                            <td colspan="8">
                                <div class="empty-state">
                                    <i class="bi bi-inbox"></i>
                                    <h3>No Applications Found</h3>
                                    <p>There are currently no coach applications to review.</p>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('applicationSearch');
    const statusFilter = document.getElementById('statusFilter');
    
    // Search and Filter functionality
    function filterApplications() {
        const searchTerm = searchInput.value.toLowerCase();
        const statusValue = statusFilter.value.toLowerCase();
        
        const rows = document.querySelectorAll('tbody tr[data-name]');
        
        rows.forEach(row => {
            const name = row.dataset.name.toLowerCase();
            const email = row.dataset.email.toLowerCase();
            const status = row.dataset.status.toLowerCase();
            
            const matchesSearch = name.includes(searchTerm) || email.includes(searchTerm);
            const matchesStatus = !statusValue || status === statusValue;
            
            if (matchesSearch && matchesStatus) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }
    
    searchInput.addEventListener('input', filterApplications);
    statusFilter.addEventListener('change', filterApplications);
});

function confirmReject() {
    return confirm('Are you sure you want to reject this application? This action cannot be undone.');
}

function showLoading(form) {
    const button = form.querySelector('button[type="submit"]');
    const spinner = form.querySelector('.loading-spinner');
    
    button.disabled = true;
    spinner.style.display = 'inline-block';
    
    return true;
}

// Auto-hide alerts after 5 seconds
setTimeout(function() {
    const alerts = document.querySelectorAll('.alert-enhanced');
    alerts.forEach(alert => {
        const bsAlert = new bootstrap.Alert(alert);
        bsAlert.close();
    });
}, 5000);
</script>

<?php
$page_content = ob_get_clean();

// Include the layout
include("adminlayout.php");
?>