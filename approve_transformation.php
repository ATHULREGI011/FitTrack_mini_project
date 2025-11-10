<?php
$required_role = 'admin';
include("session_protect.php");
include("db.php");

if (!isset($_SESSION['admin_id'])) {
    header("Location: adminlogin.php");
    exit();
}

// Handle approval/rejection
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $action = $_GET['action'];

    if ($action === 'approve') {
        $conn->query("UPDATE transformations SET is_approved = 1, status_message = 'approved' WHERE id = $id");
        $_SESSION['success_message'] = "Transformation #$id has been approved successfully!";
    } elseif ($action === 'reject') {
        $conn->query("UPDATE transformations SET is_approved = 0, status_message = 'rejected' WHERE id = $id");
        $_SESSION['success_message'] = "Transformation #$id has been rejected.";
    }

    header("Location: approve_transformation.php");
    exit();
}

// Fetch all transformations
$result = $conn->query("SELECT t.*, u.name FROM transformations t JOIN users u ON t.user_id = u.id ORDER BY uploaded_at DESC");

// Get statistics
$total_transformations = mysqli_num_rows($result);
$approved_count = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM transformations WHERE status_message = 'approved'"));
$rejected_count = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM transformations WHERE status_message = 'rejected'"));
$pending_count = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM transformations WHERE status_message IS NULL OR status_message = 'pending'"));

// Set page title for layout
$page_title = "Approve Transformations - FitTrack Admin";

// Page content
ob_start();
?>

<style>
/* Enhanced Transformation Approval Page Styles */
.transformations-container {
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

/* Filter Section */
.filter-section {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 1.5rem;
    margin-bottom: 2rem;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.filter-btn {
    padding: 0.75rem 1.5rem;
    border: 1px solid #d1d5db;
    border-radius: 8px;
    background: #fff;
    color: #374151;
    font-weight: 500;
    transition: all 0.3s ease;
    margin: 0.25rem;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}

.filter-btn:hover,
.filter-btn.active {
    background: #3b82f6;
    color: #fff;
    border-color: #3b82f6;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
}

/* Transformation Cards */
.transformation-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    overflow: hidden;
    margin-bottom: 2rem;
    transition: all 0.3s ease;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.transformation-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.1);
}

.image-container {
    position: relative;
    overflow: hidden;
}

.transformation-image {
    width: 100%;
    height: 400px;
    object-fit: cover;
    transition: transform 0.3s ease;
}

.transformation-image:hover {
    transform: scale(1.05);
}

.image-overlay {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.7);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transition: opacity 0.3s ease;
    font-weight: 600;
    font-size: 1.1rem;
    cursor: pointer;
}

.transformation-card:hover .image-overlay {
    opacity: 1;
}

.card-content {
    padding: 2rem;
}

.user-name {
    font-size: 1.5rem;
    font-weight: 700;
    color: #1e293b;
    margin-bottom: 1rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.user-name i {
    color: #3b82f6;
}

.transformation-detail {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 1rem;
    margin-bottom: 1rem;
    display: flex;
    align-items: center;
    gap: 1rem;
}

.detail-icon {
    background: linear-gradient(135deg, #3b82f6, #1d4ed8);
    color: #fff;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.1rem;
}

.detail-content h6 {
    margin: 0;
    color: #1e293b;
    font-weight: 600;
    font-size: 0.9rem;
}

.detail-content p {
    margin: 0;
    color: #64748b;
    font-size: 1rem;
    font-weight: 500;
}

.upload-date {
    color: #64748b;
    font-size: 0.9rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 1rem;
    padding: 0.75rem;
    background: #f1f5f9;
    border-radius: 8px;
    border-left: 4px solid #3b82f6;
}

/* Status Badges */
.status-badge {
    padding: 0.75rem 1.5rem;
    border-radius: 25px;
    font-weight: 600;
    font-size: 0.9rem;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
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

/* Action Buttons */
.action-buttons {
    display: flex;
    gap: 1rem;
    margin-top: 1.5rem;
}

.action-btn {
    flex: 1;
    padding: 1rem 2rem;
    border-radius: 12px;
    font-weight: 600;
    font-size: 1rem;
    border: 1px solid transparent;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    text-decoration: none;
    position: relative;
    overflow: hidden;
}

.action-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}

.btn-approve {
    background: linear-gradient(135deg, #10b981, #047857);
    color: #fff;
}

.btn-approve:hover {
    color: #fff;
    box-shadow: 0 8px 25px rgba(16, 185, 129, 0.3);
}

.btn-reject {
    background: linear-gradient(135deg, #ef4444, #dc2626);
    color: #fff;
}

.btn-reject:hover {
    color: #fff;
    box-shadow: 0 8px 25px rgba(239, 68, 68, 0.3);
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 4rem 2rem;
    color: #64748b;
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.empty-state i {
    font-size: 4rem;
    margin-bottom: 1rem;
    opacity: 0.5;
    color: #94a3b8;
}

.empty-state h3 {
    margin-bottom: 0.5rem;
    color: #374151;
    font-weight: 600;
}

/* Modal for Full Image View */
.image-modal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.9);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 9999;
    cursor: pointer;
}

.image-modal img {
    max-width: 90%;
    max-height: 90%;
    object-fit: contain;
    border-radius: 12px;
    box-shadow: 0 20px 60px rgba(0,0,0,0.5);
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
    
    .transformation-card .row {
        flex-direction: column;
    }
    
    .card-content {
        padding: 1.5rem;
    }
    
    .action-buttons {
        flex-direction: column;
    }
    
    .filter-section {
        padding: 1rem;
    }
    
    .filter-btn {
        width: 100%;
        margin: 0.25rem 0;
        justify-content: center;
    }
}

@media (max-width: 576px) {
    .stat-card .card-body {
        padding: 1rem;
    }
    
    .stat-number {
        font-size: 2rem;
    }
    
    .transformation-image {
        height: 250px;
    }
    
    .card-content {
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

.stat-card,
.filter-section,
.transformation-card {
    animation: fadeInUp 0.6s ease forwards;
}
</style>

<div class="transformations-container">
    <!-- Header Section -->
    <div class="page-header">
        <h1>
            <i class="bi bi-check-circle-fill"></i>
            Transformation Approval
        </h1>
        <p class="page-subtitle">Review and approve user transformation submissions</p>
    </div>

    <!-- Statistics Cards -->
    <div class="stats-section">
        <div class="row g-4">
            <div class="col-lg-3 col-md-6">
                <div class="card stat-card h-100">
                    <div class="card-body">
                        <div class="stat-icon total">
                            <i class="bi bi-images"></i>
                        </div>
                        <div class="stat-number total"><?= $total_transformations ?></div>
                        <div class="stat-label">Total Submissions</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="card stat-card h-100">
                    <div class="card-body">
                        <div class="stat-icon pending">
                            <i class="bi bi-clock-history"></i>
                        </div>
                        <div class="stat-number pending"><?= $pending_count ?></div>
                        <div class="stat-label">Pending Review</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="card stat-card h-100">
                    <div class="card-body">
                        <div class="stat-icon approved">
                            <i class="bi bi-check-circle"></i>
                        </div>
                        <div class="stat-number approved"><?= $approved_count ?></div>
                        <div class="stat-label">Approved</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="card stat-card h-100">
                    <div class="card-body">
                        <div class="stat-icon rejected">
                            <i class="bi bi-x-circle"></i>
                        </div>
                        <div class="stat-number rejected"><?= $rejected_count ?></div>
                        <div class="stat-label">Rejected</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="alert alert-enhanced alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>
            <?= $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Filter Section -->
    <div class="filter-section">
        <div class="d-flex flex-wrap align-items-center">
            <h6 class="me-3 mb-2 mb-md-0"><i class="bi bi-funnel me-2"></i>Filter by Status:</h6>
            <div class="filter-buttons">
                <button class="filter-btn active" onclick="filterTransformations('all')">
                    <i class="bi bi-grid"></i>All Transformations
                </button>
                <button class="filter-btn" onclick="filterTransformations('pending')">
                    <i class="bi bi-clock"></i>Pending
                </button>
                <button class="filter-btn" onclick="filterTransformations('approved')">
                    <i class="bi bi-check-circle"></i>Approved
                </button>
                <button class="filter-btn" onclick="filterTransformations('rejected')">
                    <i class="bi bi-x-circle"></i>Rejected
                </button>
            </div>
        </div>
    </div>

    <!-- Transformations List -->
    <div id="transformationsList">
        <?php 
        mysqli_data_seek($result, 0);
        if (mysqli_num_rows($result) > 0):
            while ($row = $result->fetch_assoc()): 
                $status = $row['status_message'] ?? 'pending';
        ?>
            <div class="transformation-card" data-status="<?= $status ?>">
                <div class="row g-0">
                    <div class="col-lg-5">
                        <div class="image-container">
                            <img src="<?= htmlspecialchars($row['image_path']) ?>" 
                                 alt="Transformation Image" 
                                 class="transformation-image"
                                 onerror="this.src='assets/no-image.jpg'"
                                 onclick="viewFullImage(this.src)">
                            <div class="image-overlay">
                                <i class="bi bi-eye me-2"></i>View Full Size
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-7">
                        <div class="card-content">
                            <div class="user-name">
                                <i class="bi bi-person-circle"></i>
                                <?= htmlspecialchars($row['name']) ?>
                            </div>

                            <div class="transformation-detail">
                                <div class="detail-icon">
                                    <i class="bi bi-calendar-range"></i>
                                </div>
                                <div class="detail-content">
                                    <h6>Transformation Period</h6>
                                    <p><?= $row['days'] ?> days of dedication</p>
                                </div>
                            </div>

                            <div class="upload-date">
                                <i class="bi bi-upload"></i>
                                Submitted on <?= date('M j, Y \a\t g:i A', strtotime($row['uploaded_at'])) ?>
                            </div>

                            <div class="mt-3">
                                <?php if ($status === 'approved'): ?>
                                    <span class="status-badge status-approved">
                                        <i class="bi bi-check-circle-fill"></i>
                                        Approved
                                    </span>
                                <?php elseif ($status === 'rejected'): ?>
                                    <span class="status-badge status-rejected">
                                        <i class="bi bi-x-circle-fill"></i>
                                        Rejected
                                    </span>
                                <?php else: ?>
                                    <div class="action-buttons">
                                        <a href="?action=approve&id=<?= $row['id'] ?>" 
                                           class="action-btn btn-approve"
                                           onclick="return confirm('Are you sure you want to approve this transformation?');">
                                            <i class="bi bi-check-lg"></i>
                                            Approve Transformation
                                        </a>
                                        <a href="?action=reject&id=<?= $row['id'] ?>" 
                                           class="action-btn btn-reject"
                                           onclick="return confirm('Are you sure you want to reject this transformation?');">
                                            <i class="bi bi-x-lg"></i>
                                            Reject Transformation
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php 
            endwhile;
        else: 
        ?>
            <div class="empty-state">
                <i class="bi bi-inbox"></i>
                <h3>No Transformations Found</h3>
                <p>There are currently no transformation submissions to review.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Filter functionality
function filterTransformations(status) {
    const cards = document.querySelectorAll('.transformation-card');
    const filterBtns = document.querySelectorAll('.filter-btn');
    
    // Update active button
    filterBtns.forEach(btn => btn.classList.remove('active'));
    event.target.classList.add('active');
    
    cards.forEach(card => {
        if (status === 'all' || card.dataset.status === status) {
            card.style.display = 'block';
        } else {
            card.style.display = 'none';
        }
    });
}

// Full image view function
function viewFullImage(imageSrc) {
    const modal = document.createElement('div');
    modal.className = 'image-modal';
    
    const img = document.createElement('img');
    img.src = imageSrc;
    img.alt = 'Transformation Image';
    
    modal.appendChild(img);
    document.body.appendChild(modal);
    
    modal.addEventListener('click', () => {
        document.body.removeChild(modal);
    });
    
    // Close on Escape key
    document.addEventListener('keydown', function escapeHandler(e) {
        if (e.key === 'Escape' && document.body.contains(modal)) {
            document.body.removeChild(modal);
            document.removeEventListener('keydown', escapeHandler);
        }
    });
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