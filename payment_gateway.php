<?php 
include("session_protect.php"); 
include("db.php"); // ✅ Ensure DB connection is included  

// Validate inputs 
if (!isset($_POST['coach_id'], $_POST['duration'])) {     
    die("Invalid request."); 
}  

$user_id = $_SESSION['user_id'] ?? null; 
$coach_id = $_POST['coach_id']; 
$duration = (int)$_POST['duration']; 
$price_per_month = 499.00; 
$amount = $duration * $price_per_month;  

// Save to session 
$_SESSION['selected_coach_id'] = $coach_id; 
$_SESSION['selected_duration'] = $duration; 
$_SESSION['calculated_amount'] = $amount; 

// Get coach name for display
$coach_query = mysqli_query($conn, "SELECT name FROM users WHERE id = $coach_id AND role = 'coach'");
$coach_data = mysqli_fetch_assoc($coach_query);
$coach_name = $coach_data['name'] ?? 'Selected Coach';

// Page setup
$page_title = "Complete Payment - FitTrack Premium";

// INJECT CSS INTO LAYOUT HEAD
ob_start();
?>
<style>
/* ENHANCED PAYMENT PAGE STYLING */
.payment-container {
    padding: 2rem;
    max-width: 900px;
    margin: 0 auto;
    min-height: 90vh;
}

.payment-header {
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

.payment-header::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(135deg, #e65c00 0%, #F9A826 100%);
}

.payment-header::after {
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

.payment-icon {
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
    animation: pulse 2s ease-in-out infinite;
}

@keyframes pulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.05); }
}

.payment-title {
    font-size: 2.5rem;
    font-weight: 800;
    background: linear-gradient(135deg, #e65c00 0%, #F9A826 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    margin-bottom: 1rem;
}

.payment-subtitle {
    color: #94a3b8;
    font-size: 1.1rem;
    font-weight: 500;
}

.payment-summary {
    background: rgba(20, 20, 20, 0.8);
    backdrop-filter: blur(20px);
    border: 1px solid rgba(255, 165, 0, 0.2);
    border-radius: 20px;
    padding: 2rem;
    margin-bottom: 2rem;
    box-shadow: 0 15px 35px rgba(0, 0, 0, 0.3);
}

.payment-summary-title {
    font-size: 1.5rem;
    font-weight: 700;
    color: #e2e8f0;
    margin-bottom: 1.5rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.payment-details {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.payment-detail {
    background: rgba(255, 255, 255, 0.03);
    border: 1px solid rgba(255, 165, 0, 0.1);
    border-radius: 12px;
    padding: 1.5rem;
    text-align: center;
    transition: all 0.3s ease;
}

.payment-detail:hover {
    transform: translateY(-3px);
    border-color: rgba(255, 165, 0, 0.3);
    box-shadow: 0 10px 25px rgba(230, 92, 0, 0.2);
}

.payment-detail-label {
    color: #94a3b8;
    font-size: 0.9rem;
    font-weight: 600;
    margin-bottom: 0.5rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.payment-detail-value {
    color: #e2e8f0;
    font-size: 1.2rem;
    font-weight: 700;
}

.payment-amount {
    background: linear-gradient(135deg, rgba(34, 197, 94, 0.1) 0%, rgba(16, 185, 129, 0.1) 100%);
    border: 2px solid rgba(34, 197, 94, 0.3);
    border-radius: 16px;
    padding: 2rem;
    text-align: center;
    margin-bottom: 2rem;
    position: relative;
    overflow: hidden;
}

.payment-amount::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(135deg, #22c55e 0%, #10b981 100%);
}

.payment-amount-label {
    color: #86efac;
    font-size: 1rem;
    font-weight: 600;
    margin-bottom: 0.5rem;
}

.payment-amount-value {
    color: #bbf7d0;
    font-size: 3rem;
    font-weight: 900;
    text-shadow: 0 0 20px rgba(34, 197, 94, 0.3);
}

.payment-methods {
    background: rgba(20, 20, 20, 0.8);
    backdrop-filter: blur(20px);
    border: 1px solid rgba(255, 165, 0, 0.2);
    border-radius: 20px;
    padding: 2rem;
    margin-bottom: 2rem;
    box-shadow: 0 15px 35px rgba(0, 0, 0, 0.3);
    position: relative;
    overflow: hidden;
}

.payment-methods::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(135deg, #e65c00 0%, #F9A826 100%);
}

.payment-methods-title {
    font-size: 1.5rem;
    font-weight: 700;
    color: #e2e8f0;
    margin-bottom: 1.5rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.payment-methods-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.payment-method {
    background: rgba(255, 255, 255, 0.05);
    border: 1px solid rgba(255, 165, 0, 0.2);
    border-radius: 16px;
    padding: 1.5rem;
    transition: all 0.3s ease;
    position: relative;
}

.payment-method:hover {
    transform: translateY(-5px);
    border-color: rgba(255, 165, 0, 0.4);
    box-shadow: 0 15px 30px rgba(230, 92, 0, 0.3);
}

.payment-method-icon {
    font-size: 2rem;
    margin-bottom: 1rem;
    color: #F9A826;
}

.payment-method-title {
    font-size: 1.1rem;
    font-weight: 700;
    color: #e2e8f0;
    margin-bottom: 0.5rem;
}

.payment-method-info {
    font-size: 0.9rem;
    color: #94a3b8;
    font-family: 'Courier New', monospace;
    background: rgba(0, 0, 0, 0.3);
    padding: 0.5rem;
    border-radius: 8px;
    border: 1px solid rgba(255, 165, 0, 0.1);
}

.qr-code-container {
    text-align: center;
    grid-column: 1 / -1;
}

.qr-code-image {
    max-width: 250px;
    border-radius: 16px;
    border: 3px solid rgba(255, 165, 0, 0.3);
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
    transition: all 0.3s ease;
}

.qr-code-image:hover {
    transform: scale(1.05);
    border-color: rgba(255, 165, 0, 0.5);
    box-shadow: 0 15px 40px rgba(230, 92, 0, 0.3);
}

.upload-section {
    background: rgba(20, 20, 20, 0.8);
    backdrop-filter: blur(20px);
    border: 1px solid rgba(255, 165, 0, 0.2);
    border-radius: 20px;
    padding: 2rem;
    box-shadow: 0 15px 35px rgba(0, 0, 0, 0.3);
    position: relative;
    overflow: hidden;
}

.upload-section::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(135deg, #e65c00 0%, #F9A826 100%);
}

.upload-section-title {
    font-size: 1.5rem;
    font-weight: 700;
    color: #e2e8f0;
    margin-bottom: 1.5rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.form-floating {
    margin-bottom: 2rem;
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

.btn-complete {
    background: linear-gradient(135deg, #e65c00 0%, #F9A826 100%);
    border: none;
    border-radius: 16px;
    color: white;
    font-weight: 700;
    font-size: 1.2rem;
    padding: 1.5rem 3rem;
    width: 100%;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    text-transform: uppercase;
    letter-spacing: 0.5px;
    position: relative;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.75rem;
}

.btn-complete:hover {
    transform: translateY(-3px);
    box-shadow: 
        0 15px 30px rgba(230, 92, 0, 0.4),
        0 0 50px rgba(249, 168, 38, 0.3);
    color: white;
}

.btn-complete:active {
    transform: translateY(-1px);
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

/* FILE UPLOAD ENHANCEMENT */
.file-upload-area {
    border: 2px dashed rgba(255, 165, 0, 0.3);
    border-radius: 16px;
    padding: 2rem;
    text-align: center;
    transition: all 0.3s ease;
    background: rgba(255, 255, 255, 0.02);
    position: relative;
    cursor: pointer;
    margin-bottom: 1rem;
}

.file-upload-area:hover {
    border-color: rgba(255, 165, 0, 0.5);
    background: rgba(255, 165, 0, 0.05);
}

.file-upload-area.dragover {
    border-color: #e65c00;
    background: rgba(230, 92, 0, 0.1);
    transform: scale(1.02);
}

.file-upload-icon {
    font-size: 3rem;
    color: #F9A826;
    margin-bottom: 1rem;
}

.file-upload-text {
    color: #94a3b8;
    font-size: 1.1rem;
    margin-bottom: 0.5rem;
}

.file-upload-subtext {
    color: #64748b;
    font-size: 0.9rem;
}

.selected-file-info {
    background: rgba(34, 197, 94, 0.1);
    border: 1px solid rgba(34, 197, 94, 0.3);
    border-radius: 12px;
    padding: 1rem;
    margin-bottom: 1rem;
    color: #bbf7d0;
    display: flex;
    align-items: center;
    font-weight: 600;
}

/* RESPONSIVE DESIGN */
@media (max-width: 992px) {
    .payment-container {
        padding: 1.5rem;
    }
    
    .payment-details {
        grid-template-columns: 1fr;
    }
    
    .payment-methods-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 768px) {
    .payment-container {
        padding: 1rem;
    }
    
    .payment-header {
        padding: 2rem 1.5rem;
    }
    
    .payment-title {
        font-size: 2rem;
    }
    
    .payment-amount-value {
        font-size: 2.5rem;
    }
    
    .btn-complete {
        padding: 1.2rem 2rem;
        font-size: 1.1rem;
    }
}

/* ANIMATIONS */
.payment-container {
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

.payment-method {
    animation: slideInLeft 0.6s ease-out;
}

.payment-method:nth-child(2) { animation-delay: 0.1s; }
.payment-method:nth-child(3) { animation-delay: 0.2s; }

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

<div class="payment-container">
    <a href="javascript:history.back()" class="back-button">
        <i class="bi bi-arrow-left"></i> Go Back
    </a>

    <div class="payment-header">
        <div class="payment-icon">💳</div>
        <h1 class="payment-title">Complete Your Payment</h1>
        <p class="payment-subtitle">You're just one step away from premium coaching!</p>
    </div>

    <div class="payment-summary">
        <h3 class="payment-summary-title">
            <i class="bi bi-receipt"></i> Order Summary
        </h3>
        
        <div class="payment-details">
            <div class="payment-detail">
                <div class="payment-detail-label">Selected Coach</div>
                <div class="payment-detail-value"><?= htmlspecialchars($coach_name) ?></div>
            </div>
            <div class="payment-detail">
                <div class="payment-detail-label">Duration</div>
                <div class="payment-detail-value"><?= $duration ?> Month<?= $duration > 1 ? 's' : '' ?></div>
            </div>
        </div>

        <div class="payment-amount">
            <div class="payment-amount-label">Total Amount to Pay</div>
            <div class="payment-amount-value">₹<?= number_format($amount, 2) ?></div>
        </div>
    </div>

    <div class="payment-methods">
        <h3 class="payment-methods-title">
            <i class="bi bi-credit-card"></i> Payment Methods
        </h3>
        
        <div class="payment-methods-grid">
            <div class="payment-method">
                <div class="payment-method-icon">📱</div>
                <h4 class="payment-method-title">UPI Payment</h4>
                <div class="payment-method-info">athuljozzephregi@oksbi</div>
            </div>
            
            <div class="payment-method">
                <div class="payment-method-icon">🏦</div>
                <h4 class="payment-method-title">Bank Transfer</h4>
                <div class="payment-method-info">HDFC Bank – 1234567890</div>
            </div>
            
            <div class="payment-method qr-code-container">
                <div class="payment-method-icon">📷</div>
                <h4 class="payment-method-title">Scan QR Code</h4>
                <img src="qr.jpg" class="qr-code-image" alt="Payment QR Code">
            </div>
        </div>
    </div>

    <div class="upload-section">
        <h3 class="upload-section-title">
            <i class="bi bi-cloud-upload"></i> Upload Payment Proof
        </h3>
        
        <form action="upload_screenshot.php" method="POST" enctype="multipart/form-data" id="paymentForm">
            <div class="mb-3">
                <label for="screenshot" class="form-label">
                    <i class="bi bi-image"></i> Select Screenshot Image
                </label>
                <div class="file-upload-area" id="fileUploadArea">
                    <div class="file-upload-icon">📤</div>
                    <div class="file-upload-text">Click to select or drag & drop your screenshot</div>
                    <div class="file-upload-subtext">Supported formats: JPG, PNG, WebP (Max 5MB)</div>
                </div>
                <input type="file" class="form-control" name="screenshot" id="screenshot" 
                       accept="image/*" required style="margin-top: 1rem;">
            </div>
            
            <div class="selected-file-info" style="display: none;" id="selectedFileInfo">
                <i class="bi bi-check-circle-fill" style="color: #22c55e; margin-right: 0.5rem;"></i>
                <span id="fileName">No file selected</span>
            </div>
            
            <button type="submit" class="btn-complete" id="submitBtn" disabled>
                <i class="bi bi-shield-check"></i>
                Complete Payment & Upload Proof
            </button>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const fileInput = document.getElementById('screenshot');
    const fileUploadArea = document.getElementById('fileUploadArea');
    const selectedFileInfo = document.getElementById('selectedFileInfo');
    const fileName = document.getElementById('fileName');
    const submitBtn = document.getElementById('submitBtn');
    const form = document.getElementById('paymentForm');

    // Make upload area clickable
    fileUploadArea.addEventListener('click', function() {
        fileInput.click();
    });

    // File input change handler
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

            fileName.textContent = file.name;
            selectedFileInfo.style.display = 'flex';
            submitBtn.disabled = false;
            submitBtn.style.opacity = '1';
            fileUploadArea.style.borderColor = 'rgba(34, 197, 94, 0.5)';
            fileUploadArea.style.background = 'rgba(34, 197, 94, 0.05)';
            
            // Update upload area text
            fileUploadArea.querySelector('.file-upload-text').textContent = 'File selected successfully!';
            fileUploadArea.querySelector('.file-upload-icon').textContent = '✅';
        } else {
            selectedFileInfo.style.display = 'none';
            submitBtn.disabled = true;
            submitBtn.style.opacity = '0.6';
            fileUploadArea.style.borderColor = 'rgba(255, 165, 0, 0.3)';
            fileUploadArea.style.background = 'rgba(255, 255, 255, 0.02)';
            
            // Reset upload area text
            fileUploadArea.querySelector('.file-upload-text').textContent = 'Click to select or drag & drop your screenshot';
            fileUploadArea.querySelector('.file-upload-icon').textContent = '📤';
        }
    });

    // Drag and drop functionality
    ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
        fileUploadArea.addEventListener(eventName, preventDefaults, false);
        document.body.addEventListener(eventName, preventDefaults, false);
    });

    ['dragenter', 'dragover'].forEach(eventName => {
        fileUploadArea.addEventListener(eventName, highlight, false);
    });

    ['dragleave', 'drop'].forEach(eventName => {
        fileUploadArea.addEventListener(eventName, unhighlight, false);
    });

    fileUploadArea.addEventListener('drop', handleDrop, false);

    function preventDefaults(e) {
        e.preventDefault();
        e.stopPropagation();
    }

    function highlight(e) {
        fileUploadArea.classList.add('dragover');
    }

    function unhighlight(e) {
        fileUploadArea.classList.remove('dragover');
    }

    function handleDrop(e) {
        const dt = e.dataTransfer;
        const files = dt.files;

        if (files.length > 0) {
            const file = files[0];
            
            // Check if it's an image
            if (!file.type.startsWith('image/')) {
                alert('Please drop an image file');
                return;
            }

            // Create a new FileList-like object
            const dataTransfer = new DataTransfer();
            dataTransfer.items.add(file);
            fileInput.files = dataTransfer.files;
            
            // Trigger change event
            const event = new Event('change', { bubbles: true });
            fileInput.dispatchEvent(event);
        }
    }

    // Form submission with validation and loading state
    form.addEventListener('submit', function(e) {
        if (!fileInput.files || fileInput.files.length === 0) {
            e.preventDefault();
            alert('Please select a payment screenshot before submitting.');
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
        submitBtn.disabled = true;
        submitBtn.innerHTML = `
            <div class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></div>
            Processing Payment...
        `;
    });

    // Enhanced hover effects for payment methods
    const paymentMethods = document.querySelectorAll('.payment-method');
    paymentMethods.forEach(method => {
        method.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-8px) scale(1.02)';
        });
        
        method.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0) scale(1)';
        });
    });

    // Copy payment details to clipboard
    const paymentInfos = document.querySelectorAll('.payment-method-info');
    paymentInfos.forEach(info => {
        info.style.cursor = 'pointer';
        info.title = 'Click to copy';
        
        info.addEventListener('click', function() {
            navigator.clipboard.writeText(this.textContent).then(function() {
                // Show success feedback
                const originalText = info.textContent;
                info.textContent = 'Copied! ✓';
                info.style.color = '#22c55e';
                
                setTimeout(() => {
                    info.textContent = originalText;
                    info.style.color = '#94a3b8';
                }, 2000);
            }).catch(function() {
                // Fallback for older browsers
                const textArea = document.createElement('textarea');
                textArea.value = info.textContent;
                document.body.appendChild(textArea);
                textArea.select();
                try {
                    document.execCommand('copy');
                    const originalText = info.textContent;
                    info.textContent = 'Copied! ✓';
                    info.style.color = '#22c55e';
                    
                    setTimeout(() => {
                        info.textContent = originalText;
                        info.style.color = '#94a3b8';
                    }, 2000);
                } catch (err) {
                    console.log('Failed to copy text');
                }
                document.body.removeChild(textArea);
            });
        });
    });

    // QR code zoom functionality
    const qrImage = document.querySelector('.qr-code-image');
    if (qrImage) {
        qrImage.addEventListener('click', function() {
            // Create modal for enlarged QR code
            const modal = document.createElement('div');
            modal.style.cssText = `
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
            `;
            
            const enlargedImg = document.createElement('img');
            enlargedImg.src = this.src;
            enlargedImg.style.cssText = `
                max-width: 90%;
                max-height: 90%;
                border-radius: 20px;
                box-shadow: 0 20px 60px rgba(0, 0, 0, 0.8);
            `;
            
            modal.appendChild(enlargedImg);
            document.body.appendChild(modal);
            
            modal.addEventListener('click', () => {
                document.body.removeChild(modal);
            });
        });
    }

    // Add animation delays for staggered entrance
    const animatedElements = document.querySelectorAll('.payment-method');
    animatedElements.forEach((el, index) => {
        el.style.animationDelay = `${index * 0.1}s`;
    });
});
</script>

<?php
$page_content = ob_get_clean();
include("layout.php");
?>