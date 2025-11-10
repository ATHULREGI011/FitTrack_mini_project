<?php
$required_role = 'user';
include("session_protect.php");
include("db.php");

if (!isset($_SESSION['user_id']) || isset($_SESSION['coach_id']) || isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? 'User';

// Fetch latest payment & coach info
$query = "
    SELECT p.*, u.name AS coach_name, up.start_date, up.end_date
    FROM payments p
    LEFT JOIN users u ON p.coach_id = u.id
    LEFT JOIN user_plans up ON p.user_id = up.user_id AND p.coach_id = up.coach_id
    WHERE p.user_id = $user_id
    ORDER BY p.created_at DESC
    LIMIT 1
";
$result = mysqli_query($conn, $query);
$payment = mysqli_fetch_assoc($result);

// If no record found, redirect to coach selection
if (!$payment) {
    header("Location: choose_coach.php");
    exit();
}

// Auto-assign coach if approved and not yet assigned
if ($payment['payment_status'] === 'approved' && $payment['assigned_status'] !== 'assigned') {
    $duration_months = (int)$payment['duration'];
    $start_date = date('Y-m-d');
    $end_date = date('Y-m-d', strtotime("+$duration_months months"));

    // Insert user plan
    mysqli_query($conn, "
        INSERT INTO user_plans (user_id, coach_id, start_date, end_date, status)
        VALUES ($user_id, {$payment['coach_id']}, '$start_date', '$end_date', 'active')
    ");

    // Update assignment status
    mysqli_query($conn, "UPDATE payments SET assigned_status = 'assigned' WHERE id = {$payment['id']}");

    // Refresh page
    header("Location: user_subscriptions.php");
    exit();
}

// Handle screenshot re-upload if rejected
$upload_success = false;
$upload_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['screenshot']) && $payment['payment_status'] === 'rejected') {
    $target_dir = "screenshots/";
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    $file_name = "reupload_" . time() . "_" . basename($_FILES["screenshot"]["name"]);
    $target_file = $target_dir . $file_name;

    if (move_uploaded_file($_FILES["screenshot"]["tmp_name"], $target_file)) {
        mysqli_query($conn, "
            UPDATE payments 
            SET payment_status = 'pending_verification', screenshot_path = '$target_file', admin_comment = '', assigned_status = 'not_assigned'
            WHERE id = {$payment['id']}
        ");
        $upload_success = true;
        // Refresh page after successful upload
        header("Location: user_subscriptions.php");
        exit();
    } else {
        $upload_error = 'Failed to upload file. Please try again.';
    }
}

// Page setup
$page_title = "Your Subscription - FitTrack Premium";

// INJECT CSS INTO LAYOUT HEAD
ob_start();
?>
<style>
/* ENHANCED SUBSCRIPTION PAGE STYLING */
.subscription-container {
    padding: 2rem;
    max-width: 1000px;
    margin: 0 auto;
    min-height: 90vh;
}

.subscription-header {
    background: linear-gradient(135deg, rgba(230, 92, 0, 0.1) 0%, rgba(249, 168, 38, 0.1) 100%);
    border: 1px solid rgba(255, 165, 0, 0.2);
    border-radius: 24px;
    padding: 2.5rem;
    margin-bottom: 2rem;
    text-align: center;
    position: relative;
    overflow: hidden;
    backdrop-filter: blur(10px);
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
}

.subscription-header::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(135deg, #e65c00 0%, #F9A826 100%);
}

.subscription-header::after {
    content: '';
    position: absolute;
    top: -50%;
    left: -50%;
    width: 200%;
    height: 200%;
    background: conic-gradient(
        transparent, 
        rgba(230, 92, 0, 0.03), 
        transparent 30%
    );
    animation: rotate 25s linear infinite;
    pointer-events: none;
    z-index: -1;
}

@keyframes rotate {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

.subscription-icon {
    width: 80px;
    height: 80px;
    background: linear-gradient(135deg, rgba(230, 92, 0, 0.2) 0%, rgba(249, 168, 38, 0.2) 100%);
    border-radius: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2.5rem;
    margin: 0 auto 1.5rem;
    border: 1px solid rgba(255, 165, 0, 0.3);
    backdrop-filter: blur(10px);
}

.subscription-title {
    font-size: 2.5rem;
    font-weight: 800;
    background: linear-gradient(135deg, #e65c00 0%, #F9A826 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    margin-bottom: 1rem;
}

.subscription-subtitle {
    color: #94a3b8;
    font-size: 1.1rem;
    font-weight: 500;
}

.subscription-card {
    background: rgba(20, 20, 20, 0.8);
    backdrop-filter: blur(20px);
    border: 1px solid rgba(255, 165, 0, 0.2);
    border-radius: 24px;
    padding: 3rem;
    margin-bottom: 2rem;
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4);
    position: relative;
    overflow: hidden;
}

.subscription-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(135deg, #e65c00 0%, #F9A826 100%);
}

.subscription-details {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 2rem;
    margin-bottom: 2rem;
}

.detail-item {
    background: rgba(255, 255, 255, 0.03);
    border: 1px solid rgba(255, 165, 0, 0.1);
    border-radius: 16px;
    padding: 1.5rem;
    transition: all 0.3s ease;
    text-align: center;
}

.detail-item:hover {
    transform: translateY(-3px);
    border-color: rgba(255, 165, 0, 0.3);
    box-shadow: 0 10px 25px rgba(230, 92, 0, 0.2);
}

.detail-label {
    color: #94a3b8;
    font-size: 0.9rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 0.75rem;
}

.detail-value {
    color: #e2e8f0;
    font-size: 1.3rem;
    font-weight: 700;
}

.status-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.75rem 1.5rem;
    border-radius: 12px;
    font-weight: 700;
    font-size: 1rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.status-pending {
    background: rgba(245, 158, 11, 0.1);
    border: 1px solid rgba(245, 158, 11, 0.3);
    color: #fde68a;
}

.status-approved {
    background: rgba(34, 197, 94, 0.1);
    border: 1px solid rgba(34, 197, 94, 0.3);
    color: #bbf7d0;
}

.status-rejected {
    background: rgba(239, 68, 68, 0.1);
    border: 1px solid rgba(239, 68, 68, 0.3);
    color: #fecaca;
}

.screenshot-section {
    background: rgba(255, 255, 255, 0.02);
    border: 1px solid rgba(255, 165, 0, 0.1);
    border-radius: 16px;
    padding: 2rem;
    margin: 2rem 0;
    text-align: center;
}

.screenshot-title {
    color: #e2e8f0;
    font-size: 1.2rem;
    font-weight: 700;
    margin-bottom: 1.5rem;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
}

.screenshot-image {
    max-width: 100%;
    height: auto;
    border-radius: 16px;
    border: 3px solid rgba(255, 165, 0, 0.3);
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
    transition: all 0.3s ease;
    cursor: pointer;
}

.screenshot-image:hover {
    transform: scale(1.02);
    border-color: rgba(255, 165, 0, 0.5);
    box-shadow: 0 15px 40px rgba(230, 92, 0, 0.3);
}

.admin-message {
    background: rgba(239, 68, 68, 0.1);
    border: 1px solid rgba(239, 68, 68, 0.3);
    border-radius: 16px;
    padding: 1.5rem;
    margin: 2rem 0;
    color: #fecaca;
}

.admin-message-title {
    font-weight: 700;
    margin-bottom: 0.75rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.reupload-section {
    background: rgba(239, 68, 68, 0.05);
    border: 2px solid rgba(239, 68, 68, 0.2);
    border-radius: 20px;
    padding: 2rem;
    margin: 2rem 0;
}

.reupload-title {
    color: #fecaca;
    font-size: 1.3rem;
    font-weight: 700;
    margin-bottom: 1rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.reupload-description {
    color: #fca5a5;
    margin-bottom: 1.5rem;
    line-height: 1.6;
}

.form-control {
    background: rgba(30, 30, 30, 0.7);
    border: 2px solid rgba(255, 165, 0, 0.2);
    border-radius: 16px;
    color: #ffffff;
    font-size: 1rem;
    font-weight: 500;
    padding: 1.2rem;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    backdrop-filter: blur(10px);
}

.form-control:focus {
    background: rgba(30, 30, 30, 0.9);
    border-color: #e65c00;
    box-shadow: 
        0 0 0 4px rgba(230, 92, 0, 0.1),
        0 8px 32px rgba(230, 92, 0, 0.2);
    color: #ffffff;
    transform: translateY(-2px);
}

.form-control[type="file"] {
    padding: 0.75rem;
}

.form-control::file-selector-button {
    background: linear-gradient(135deg, #e65c00 0%, #F9A826 100%);
    border: none;
    border-radius: 8px;
    color: white;
    font-weight: 600;
    padding: 0.5rem 1rem;
    margin-right: 1rem;
    cursor: pointer;
    transition: all 0.3s ease;
}

.form-control::file-selector-button:hover {
    transform: scale(1.05);
    box-shadow: 0 4px 15px rgba(230, 92, 0, 0.3);
}

.form-label {
    color: #94a3b8;
    font-weight: 600;
    margin-bottom: 0.75rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.btn-resubmit {
    background: linear-gradient(135deg, #e65c00 0%, #F9A826 100%);
    border: none;
    border-radius: 16px;
    color: white;
    font-weight: 700;
    font-size: 1.1rem;
    padding: 1rem 2rem;
    width: 100%;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    text-transform: uppercase;
    letter-spacing: 0.5px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
}

.btn-resubmit:hover {
    transform: translateY(-3px);
    box-shadow: 
        0 12px 24px rgba(230, 92, 0, 0.3),
        0 0 40px rgba(249, 168, 38, 0.2);
    color: white;
}

.active-subscription {
    background: linear-gradient(135deg, rgba(34, 197, 94, 0.1) 0%, rgba(16, 185, 129, 0.1) 100%);
    border: 2px solid rgba(34, 197, 94, 0.3);
    border-radius: 20px;
    padding: 2rem;
    margin: 2rem 0;
}

.active-subscription::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(135deg, #22c55e 0%, #10b981 100%);
}

.active-subscription-title {
    color: #bbf7d0;
    font-size: 1.5rem;
    font-weight: 800;
    margin-bottom: 1.5rem;
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.active-dates {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1.5rem;
}

.date-item {
    background: rgba(34, 197, 94, 0.1);
    border: 1px solid rgba(34, 197, 94, 0.2);
    border-radius: 12px;
    padding: 1rem;
    text-align: center;
}

.date-label {
    color: #86efac;
    font-size: 0.9rem;
    font-weight: 600;
    margin-bottom: 0.5rem;
    text-transform: uppercase;
}

.date-value {
    color: #bbf7d0;
    font-size: 1.1rem;
    font-weight: 700;
}

.back-button {
    background: rgba(100, 100, 100, 0.2);
    border: 2px solid rgba(100, 100, 100, 0.3);
    border-radius: 16px;
    color: #9ca3af;
    font-weight: 600;
    padding: 0.8rem 2rem;
    text-decoration: none;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 2rem;
}

.back-button:hover {
    background: rgba(100, 100, 100, 0.3);
    border-color: rgba(100, 100, 100, 0.5);
    color: #d1d5db;
    text-decoration: none;
    transform: translateX(-3px);
}

.alert {
    border: none;
    border-radius: 16px;
    padding: 1.5rem;
    margin-bottom: 2rem;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 0.75rem;
    backdrop-filter: blur(10px);
}

.alert-success {
    background: rgba(34, 197, 94, 0.1);
    border: 1px solid rgba(34, 197, 94, 0.3);
    color: #bbf7d0;
}

.alert-danger {
    background: rgba(239, 68, 68, 0.1);
    border: 1px solid rgba(239, 68, 68, 0.3);
    color: #fecaca;
}

/* RESPONSIVE DESIGN */
@media (max-width: 992px) {
    .subscription-container {
        padding: 1.5rem;
    }
    
    .subscription-details {
        grid-template-columns: 1fr;
    }
    
    .active-dates {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 768px) {
    .subscription-container {
        padding: 1rem;
    }
    
    .subscription-header {
        padding: 2rem 1.5rem;
    }
    
    .subscription-title {
        font-size: 2rem;
    }
    
    .subscription-card {
        padding: 2rem;
    }
}

/* ANIMATIONS */
.subscription-container {
    animation: fadeInUp 0.8s ease-out;
}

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

.detail-item {
    animation: slideInLeft 0.6s ease-out;
}

.detail-item:nth-child(2) { animation-delay: 0.1s; }
.detail-item:nth-child(3) { animation-delay: 0.2s; }

@keyframes slideInLeft {
    from {
        opacity: 0;
        transform: translateX(-20px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}
</style>
<?php
$additional_head_content = ob_get_clean();

ob_start();
?>

<div class="subscription-container">
    <a href="dashboard.php" class="back-button">
        <i class="bi bi-arrow-left"></i> Back to Dashboard
    </a>

    <div class="subscription-header">
        <div class="subscription-icon">🧾</div>
        <h1 class="subscription-title">Your Subscription</h1>
        <p class="subscription-subtitle">Premium coaching subscription status and details</p>
    </div>

    <?php if ($upload_success): ?>
        <div class="alert alert-success">
            <i class="bi bi-check-circle-fill"></i>
            Screenshot re-uploaded successfully! Your payment is now pending verification.
        </div>
    <?php endif; ?>

    <?php if (!empty($upload_error)): ?>
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <?= htmlspecialchars($upload_error) ?>
        </div>
    <?php endif; ?>

    <div class="subscription-card">
        <div class="subscription-details">
            <div class="detail-item">
                <div class="detail-label">Selected Coach</div>
                <div class="detail-value"><?= htmlspecialchars($payment['coach_name']) ?></div>
            </div>
            
            <div class="detail-item">
                <div class="detail-label">Duration</div>
                <div class="detail-value"><?= (int)$payment['duration'] ?> Month<?= (int)$payment['duration'] > 1 ? 's' : '' ?></div>
            </div>
            
            <div class="detail-item">
                <div class="detail-label">Payment Status</div>
                <div class="detail-value">
                    <?php
                    if ($payment['payment_status'] === 'pending_verification') {
                        echo '<span class="status-badge status-pending"><i class="bi bi-clock"></i> Pending Verification</span>';
                    } elseif ($payment['payment_status'] === 'approved') {
                        echo '<span class="status-badge status-approved"><i class="bi bi-check-circle-fill"></i> Approved</span>';
                    } elseif ($payment['payment_status'] === 'rejected') {
                        echo '<span class="status-badge status-rejected"><i class="bi bi-x-circle-fill"></i> Rejected</span>';
                    }
                    ?>
                </div>
            </div>
        </div>

        <?php if (!empty($payment['screenshot_path']) && file_exists($payment['screenshot_path'])): ?>
            <div class="screenshot-section">
                <h4 class="screenshot-title">
                    <i class="bi bi-image"></i> Uploaded Payment Screenshot
                </h4>
                <img src="<?= htmlspecialchars($payment['screenshot_path']) ?>" 
                     alt="Payment Screenshot" 
                     class="screenshot-image" 
                     style="max-width: 400px;"
                     onclick="openImageModal(this.src)">
            </div>
        <?php endif; ?>

        <?php if (!empty($payment['admin_comment'])): ?>
            <div class="admin-message">
                <div class="admin-message-title">
                    <i class="bi bi-person-badge"></i> Admin Message
                </div>
                <p><?= htmlspecialchars($payment['admin_comment']) ?></p>
            </div>
        <?php endif; ?>

        <?php if ($payment['payment_status'] === 'rejected'): ?>
            <div class="reupload-section">
                <h4 class="reupload-title">
                    <i class="bi bi-arrow-clockwise"></i> Re-submit Payment Proof
                </h4>
                <p class="reupload-description">
                    Your payment screenshot was rejected. Please upload a clearer image of your payment confirmation and re-submit for verification.
                </p>
                
                <form method="post" enctype="multipart/form-data" id="reuploadForm">
                    <div class="mb-3">
                        <label for="screenshot" class="form-label">
                            <i class="bi bi-cloud-upload"></i> Select New Screenshot
                        </label>
                        <input type="file" name="screenshot" id="screenshot" class="form-control" 
                               accept="image/*" required>
                    </div>
                    <button type="submit" class="btn-resubmit" id="resubmitBtn">
                        <i class="bi bi-upload"></i> Re-submit Payment
                    </button>
                </form>
            </div>
        <?php elseif ($payment['assigned_status'] === 'assigned'): ?>
            <div class="active-subscription">
                <h4 class="active-subscription-title">
                    <i class="bi bi-check-circle-fill"></i> Subscription Active
                </h4>
                
                <div class="active-dates">
                    <div class="date-item">
                        <div class="date-label">Start Date</div>
                        <div class="date-value"><?= $payment['start_date'] ? date('M j, Y', strtotime($payment['start_date'])) : '-' ?></div>
                    </div>
                    <div class="date-item">
                        <div class="date-label">End Date</div>
                        <div class="date-value"><?= $payment['end_date'] ? date('M j, Y', strtotime($payment['end_date'])) : '-' ?></div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Image Modal -->
<div id="imageModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.9); z-index: 9999; cursor: pointer;" onclick="closeImageModal()">
    <img id="modalImage" style="max-width: 90%; max-height: 90%; margin: auto; display: block; position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); border-radius: 20px; box-shadow: 0 20px 60px rgba(0,0,0,0.8);">
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('reuploadForm');
    const fileInput = document.getElementById('screenshot');
    const resubmitBtn = document.getElementById('resubmitBtn');

    if (form && fileInput && resubmitBtn) {
        // File validation
        fileInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                // Check file size (5MB limit)
                if (file.size > 5 * 1024 * 1024) {
                    alert('File size must be less than 5MB');
                    this.value = '';
                    return;
                }

                // Check file type
                if (!file.type.startsWith('image/')) {
                    alert('Please select an image file');
                    this.value = '';
                    return;
                }
            }
        });

        // Form submission with loading state
        form.addEventListener('submit', function(e) {
            if (!fileInput.files || fileInput.files.length === 0) {
                e.preventDefault();
                alert('Please select a screenshot before submitting.');
                return;
            }

            const file = fileInput.files[0];
            if (!file.type.startsWith('image/')) {
                e.preventDefault();
                alert('Please select a valid image file.');
                return;
            }

            if (file.size > 5 * 1024 * 1024) {
                e.preventDefault();
                alert('File size must be less than 5MB.');
                return;
            }

            // Add loading state
            resubmitBtn.disabled = true;
            resubmitBtn.innerHTML = `
                <div class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></div>
                Re-submitting...
            `;
        });
    }

    // Enhanced hover effects for detail items
    const detailItems = document.querySelectorAll('.detail-item');
    detailItems.forEach(item => {
        item.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-5px) scale(1.02)';
        });
        
        item.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0) scale(1)';
        });
    });
});

// Image modal functions
function openImageModal(src) {
    const modal = document.getElementById('imageModal');
    const modalImage = document.getElementById('modalImage');
    modalImage.src = src;
    modal.style.display = 'block';
}

function closeImageModal() {
    const modal = document.getElementById('imageModal');
    modal.style.display = 'none';
}

// Close modal with Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeImageModal();
    }
});
</script>

<?php
$page_content = ob_get_clean();
include("layout.php");
?>