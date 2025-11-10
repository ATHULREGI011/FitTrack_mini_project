<?php
$required_role = 'admin';
include("session_protect.php");
include("db.php");

// Protect the admin route 
if (!isset($_SESSION['admin_id'])) {     
    header("Location: adminlogin.php");     
    exit(); 
} 

// Get statistics
$pending_count_result = mysqli_query($conn, "
    SELECT COUNT(*) as count 
    FROM payments 
    WHERE payment_status = 'pending_verification'
");
$pending_count = mysqli_fetch_assoc($pending_count_result)['count'];

$total_amount_result = mysqli_query($conn, "
    SELECT SUM(amount) as total 
    FROM payments 
    WHERE payment_status = 'pending_verification'
");
$total_amount = mysqli_fetch_assoc($total_amount_result)['total'] ?? 0;

// Fetch payments data
$result = mysqli_query($conn, "             
    SELECT p.*, u.name AS user_name, c.name AS coach_name             
    FROM payments p             
    JOIN users u ON p.user_id = u.id             
    JOIN users c ON p.coach_id = c.id             
    WHERE p.payment_status = 'pending_verification'             
    ORDER BY p.created_at DESC         
");

// Set page title for layout
$page_title = "Pending Payments - Admin Panel";

// Start output buffering for the page content
ob_start();
?>

<style>
    /* Enhanced Payment Verification Styles */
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

    .stat-icon.pending { background: linear-gradient(135deg, #f59e0b, #d97706); }
    .stat-icon.amount { background: linear-gradient(135deg, #10b981, #047857); }
    .stat-icon.updated { background: linear-gradient(135deg, #3b82f6, #1d4ed8); }

    .stat-number {
        font-size: 2.5rem;
        font-weight: 800;
        margin-bottom: 0.5rem;
    }

    .stat-number.pending { color: #f59e0b; }
    .stat-number.amount { color: #10b981; }
    .stat-number.updated { color: #3b82f6; }

    .stat-label {
        color: #64748b;
        font-weight: 600;
        text-transform: uppercase;
        font-size: 0.8rem;
        letter-spacing: 0.05em;
    }

    /* Payment Cards */
    .payment-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 1.5rem;
        margin-bottom: 1rem;
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        transition: all 0.3s ease;
    }

    .payment-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(0,0,0,0.1);
    }

    .payment-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 1rem;
        flex-wrap: wrap;
        gap: 1rem;
    }

    .payment-info h4 {
        margin: 0;
        color: #1e293b;
        font-size: 1.1rem;
        font-weight: 600;
    }

    .payment-info .user-badge {
        background: linear-gradient(135deg, #6366f1, #8b5cf6);
        color: white;
        padding: 0.5rem 1rem;
        border-radius: 20px;
        font-size: 0.9rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        margin-top: 0.5rem;
    }

    .payment-info .coach-badge {
        background: linear-gradient(135deg, #10b981, #059669);
        color: white;
        padding: 0.5rem 1rem;
        border-radius: 20px;
        font-size: 0.9rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        margin-top: 0.5rem;
    }

    .payment-details {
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

    .amount-badge {
        background: linear-gradient(135deg, #f59e0b, #d97706);
        color: white;
        padding: 0.75rem 1.25rem;
        border-radius: 12px;
        font-size: 1.25rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
    }

    .duration-badge {
        background: linear-gradient(135deg, #3b82f6, #2563eb);
        color: white;
        padding: 0.5rem 1rem;
        border-radius: 12px;
        font-size: 1rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
    }

    /* Proof Image */
    .proof-container {
        position: relative;
        display: inline-block;
        margin: 1rem 0;
    }

    .proof-image {
        border-radius: 12px;
        border: 3px solid #e2e8f0;
        transition: all 0.4s ease;
        cursor: pointer;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        max-width: 200px;
        height: auto;
    }

    .proof-image:hover {
        transform: scale(1.05);
        border-color: #6366f1;
        box-shadow: 0 15px 30px rgba(0, 0, 0, 0.2);
    }

    .proof-overlay {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0, 0, 0, 0.8);
        color: white;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        opacity: 0;
        transition: opacity 0.3s ease;
        border-radius: 12px;
        font-size: 0.9rem;
        font-weight: 600;
    }

    .proof-container:hover .proof-overlay {
        opacity: 1;
    }

    .proof-overlay i {
        font-size: 1.5rem;
        margin-bottom: 0.5rem;
    }

    /* Action Buttons */
    .action-buttons {
        display: flex;
        gap: 0.75rem;
        margin-top: 1rem;
        flex-wrap: wrap;
    }

    .btn-action {
        padding: 0.75rem 1.5rem;
        border-radius: 10px;
        font-weight: 600;
        font-size: 0.9rem;
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        text-decoration: none;
        border: none;
        cursor: pointer;
    }

    .btn-action:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
    }

    .btn-approve {
        background: linear-gradient(135deg, #10b981, #059669);
        color: #fff;
    }

    .btn-reject {
        background: linear-gradient(135deg, #ef4444, #dc2626);
        color: #fff;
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
        color: #10b981;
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
        }
        
        .payment-header {
            flex-direction: column;
        }
        
        .action-buttons {
            flex-direction: column;
            width: 100%;
        }
        
        .btn-action {
            justify-content: center;
            width: 100%;
        }
    }
</style>

<div class="applications-container">
    <!-- Header Section -->
    <div class="page-header">
        <h1><i class="bi bi-credit-card"></i> Payment Verification Center</h1>
        <p class="page-subtitle">Streamline payment approvals with our advanced verification system</p>
    </div>

    <!-- Statistics Cards -->
    <div class="stats-section">
        <div class="row g-4">
            <div class="col-lg-4 col-md-6">
                <div class="card stat-card h-100">
                    <div class="card-body">
                        <div class="stat-icon pending"><i class="bi bi-clock"></i></div>
                        <div class="stat-number pending"><?= $pending_count; ?></div>
                        <div class="stat-label">Pending Payments</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 col-md-6">
                <div class="card stat-card h-100">
                    <div class="card-body">
                        <div class="stat-icon amount"><i class="bi bi-currency-rupee"></i></div>
                        <div class="stat-number amount">₹<?= number_format($total_amount, 0); ?></div>
                        <div class="stat-label">Total Amount</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 col-md-6">
                <div class="card stat-card h-100">
                    <div class="card-body">
                        <div class="stat-icon updated"><i class="bi bi-calendar-check"></i></div>
                        <div class="stat-number updated"><?= date('d M Y'); ?></div>
                        <div class="stat-label">Last Updated</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Payments List -->
    <div class="applications-table-card">
        <h3 class="section-title">
            <i class="bi bi-clipboard-check"></i>
            Pending Verifications
        </h3>
        
        <?php if (mysqli_num_rows($result) === 0) { ?>
            <div class="empty-state">
                <i class="bi bi-check-circle"></i>
                <h3>All Caught Up!</h3>
                <p>No pending payments for verification at this time. All payments have been processed successfully.</p>
            </div>
        <?php } else { ?>
            <div class="row">
                <?php while ($row = mysqli_fetch_assoc($result)) { ?>
                    <div class="col-12 mb-4">
                        <div class="payment-card">
                            <div class="payment-header">
                                <div class="payment-info">
                                    <h4>Payment #<?= $row['id']; ?></h4>
                                    <div class="user-badge">
                                        <i class="bi bi-person"></i>
                                        <?= htmlspecialchars($row['user_name']); ?>
                                    </div>
                                    <div class="coach-badge">
                                        <i class="bi bi-person-badge"></i>
                                        <?= htmlspecialchars($row['coach_name']); ?>
                                    </div>
                                </div>
                                <div class="payment-date">
                                    <small class="text-muted">
                                        <?= date('M j, Y', strtotime($row['created_at'])); ?>
                                        <br>
                                        <span class="text-muted" style="font-size: 0.75rem;">
                                            <?= date('g:i A', strtotime($row['created_at'])); ?>
                                        </span>
                                    </small>
                                </div>
                            </div>
                            
                            <div class="payment-details">
                                <div class="detail-group">
                                    <h6>Duration</h6>
                                    <div class="duration-badge">
                                        <i class="bi bi-clock"></i>
                                        <?= intval($row['duration']); ?> Month<?= intval($row['duration']) > 1 ? 's' : ''; ?>
                                    </div>
                                </div>
                                
                                <div class="detail-group">
                                    <h6>Amount</h6>
                                    <div class="amount-badge">
                                        <i class="bi bi-currency-rupee"></i>
                                        <?= number_format($row['amount'], 2); ?>
                                    </div>
                                </div>
                                
                                <div class="detail-group">
                                    <h6>Payment Proof</h6>
                                    <div class="proof-container">
                                        <a href="<?= htmlspecialchars($row['payment_proof_path']); ?>" target="_blank">
                                            <img src="<?= htmlspecialchars($row['payment_proof_path']); ?>" 
                                                 alt="Payment Proof" 
                                                 class="proof-image">
                                            <div class="proof-overlay">
                                                <i class="bi bi-search"></i>
                                                <span>View Full Size</span>
                                            </div>
                                        </a>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="action-buttons">
                                <!-- Approve Form -->
                                <form method="POST" action="verify_payment.php" style="display:inline-block;">
                                    <input type="hidden" name="payment_id" value="<?= $row['id']; ?>">
                                    <input type="hidden" name="action" value="approve">
                                    <button type="submit" class="btn-action btn-approve" onclick="return confirmApprove(this)">
                                        <i class="bi bi-check-lg"></i>
                                        <span class="btn-text">Approve</span>
                                        <div class="loading-spinner"></div>
                                    </button>
                                </form>

                                <!-- Reject Form -->
                                <form method="POST" action="verify_payment.php" style="display:inline-block;">
                                    <input type="hidden" name="payment_id" value="<?= $row['id']; ?>">
                                    <input type="hidden" name="action" value="reject">
                                    <button type="submit" class="btn-action btn-reject" onclick="return confirmReject(this)">
                                        <i class="bi bi-x-lg"></i>
                                        <span class="btn-text">Reject</span>
                                        <div class="loading-spinner"></div>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php } ?>
            </div>
        <?php } ?>
    </div>
</div>

<script>
    // Enhanced loading animation
    function showLoading(button) {
        const btnText = button.querySelector('.btn-text');
        const spinner = button.querySelector('.loading-spinner');
        const icon = button.querySelector('i:not(.loading-spinner i)');
        
        if (btnText && spinner && icon) {
            btnText.style.display = 'none';
            icon.style.display = 'none';
            spinner.style.display = 'inline-block';
            button.style.opacity = '0.7';
            button.style.cursor = 'not-allowed';
            // button.disabled = true; // REMOVE THIS LINE
        }
    }

    // Confirmation for approve
    function confirmApprove(button) {
        const card = button.closest('.payment-card');
        const userName = card.querySelector('.user-badge').textContent.trim();
        const amount = card.querySelector('.amount-badge').textContent.trim();
        
        if (confirm(`Are you sure you want to APPROVE this payment?\n\nUser: ${userName}\nAmount: ${amount}\n\nThis will complete the payment verification process.`)) {
            showLoading(button);
            return true;
        }
        return false;
    }

    // Confirmation for reject
    function confirmReject(button) {
        const card = button.closest('.payment-card');
        const userName = card.querySelector('.user-badge').textContent.trim();
        const amount = card.querySelector('.amount-badge').textContent.trim();
        
        if (confirm(`Are you sure you want to REJECT this payment?\n\nUser: ${userName}\nAmount: ${amount}\n\n⚠️ This action cannot be undone and will permanently reject the payment.`)) {
            showLoading(button);
            return true;
        }
        return false;
    }

    // Enhanced image preview
    document.addEventListener('DOMContentLoaded', function() {
        const proofImages = document.querySelectorAll('.proof-image');
        proofImages.forEach(img => {
            img.addEventListener('click', function(e) {
                e.preventDefault();
                const src = this.src;
                
                // Create modal overlay
                const overlay = document.createElement('div');
                overlay.style.cssText = `
                    position: fixed;
                    top: 0;
                    left: 0;
                    right: 0;
                    bottom: 0;
                    background: rgba(0, 0, 0, 0.9);
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    z-index: 9999;
                    cursor: pointer;
                `;
                
                // Create image
                const modalImg = document.createElement('img');
                modalImg.src = src;
                modalImg.style.cssText = `
                    max-width: 90%;
                    max-height: 90%;
                    border-radius: 10px;
                    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.5);
                `;
                
                // Add close instruction
                const closeText = document.createElement('div');
                closeText.textContent = 'Click anywhere to close';
                closeText.style.cssText = `
                    position: absolute;
                    top: 2rem;
                    left: 50%;
                    transform: translateX(-50%);
                    color: white;
                    font-size: 1.1rem;
                    font-weight: 600;
                `;
                
                overlay.appendChild(modalImg);
                overlay.appendChild(closeText);
                document.body.appendChild(overlay);
                
                // Close on click
                overlay.addEventListener('click', function() {
                    document.body.removeChild(overlay);
                });
            });
        });

        // Add keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey && e.key === 'r') {
                e.preventDefault();
                location.reload();
            }
        });
    });
</script>

<?php
// Get the buffered content and assign to $page_content
$page_content = ob_get_clean();

// Include the layout
include("adminlayout.php");
?>