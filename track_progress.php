<?php
$required_role = 'user';
include("session_protect.php");
include("db.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? 'User';
$message = "";

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $weight = $_POST['weight'];
    $waist = $_POST['waist'];
    $chest = $_POST['chest'];
    $arms = $_POST['arms'];
    $thighs = $_POST['thighs'];
    $notes = $_POST['notes'];

    $image_path = null;
    if (isset($_FILES['progress_image']) && $_FILES['progress_image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = "uploads/";
        $image_name = time() . '_' . basename($_FILES["progress_image"]["name"]);
        $target_file = $upload_dir . $image_name;
        if (move_uploaded_file($_FILES["progress_image"]["tmp_name"], $target_file)) {
            $image_path = $target_file;
        }
    }

    $stmt = $conn->prepare("INSERT INTO progress_logs 
        (user_id, weight, waist, chest, arms, thighs, notes, image_path) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("idddddss", $user_id, $weight, $waist, $chest, $arms, $thighs, $notes, $image_path);
    if ($stmt->execute()) {
        $message = "✅ Progress logged successfully!";
    } else {
        $message = "❌ Error: " . $stmt->error;
    }
    $stmt->close();
}

// Profile image
$profile_res = mysqli_query($conn, "SELECT photo_path FROM user_profile WHERE user_id = $user_id");
$profile = mysqli_fetch_assoc($profile_res);
$photo_src = (!empty($profile['photo_path']) && file_exists($profile['photo_path'])) ? $profile['photo_path'] : 'assets/default.jpg';

// Page title
$page_title = "Track Progress - FitTrack";

// Additional CSS
ob_start();
?>

<style>
/* PROGRESS TRACKER ENHANCED STYLING TO MATCH DASHBOARD */
.progress-container {
    padding: 2rem;
    max-width: 100%;
    margin-top: 0; /* Ensure no top margin */
}

/* Ensure content starts right below header */
.main-content {
    padding-top: 0 !important;
    margin-top: 0 !important;
}

.progress-header {
    background: linear-gradient(135deg, rgba(230, 92, 0, 0.1) 0%, rgba(249, 168, 38, 0.1) 100%);
    border: 1px solid rgba(255, 165, 0, 0.2);
    border-radius: 20px;
    padding: 2.5rem;
    margin-bottom: 2rem;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
    position: relative;
    overflow: hidden;
    backdrop-filter: blur(10px);
}

.progress-header::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(135deg, #e65c00 0%, #F9A826 100%);
}

.progress-title {
    font-size: 2.5rem;
    font-weight: 800;
    background: linear-gradient(135deg, #e65c00 0%, #F9A826 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    margin-bottom: 0.5rem;
    display: flex;
    align-items: center;
    gap: 1rem;
}

.progress-subtitle {
    color: #94a3b8;
    font-size: 1.1rem;
    font-weight: 500;
}

/* Form Styling */
.progress-form {
    background: rgba(30, 30, 30, 0.7);
    border: 1px solid rgba(255, 165, 0, 0.2);
    border-radius: 20px;
    padding: 2.5rem;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
    backdrop-filter: blur(10px);
    animation: fadeInUp 0.6s ease-out;
}

.progress-form::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
}

.progress-form:hover {
    transform: translateY(-5px);
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
    border-color: rgba(255, 165, 0, 0.4);
}

/* Form Groups */
.form-group {
    margin-bottom: 1.5rem;
    position: relative;
}

.form-group:last-child {
    margin-bottom: 0;
}

.form-label {
    color: #e2e8f0;
    font-weight: 600;
    margin-bottom: 0.75rem;
    font-size: 0.95rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.form-label::before {
    width: 4px;
    height: 20px;
    background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
    border-radius: 2px;
    content: '';
    display: inline-block;
}

.form-control, .form-select {
    background: rgba(15, 20, 26, 0.8);
    border: 1px solid rgba(255, 165, 0, 0.2);
    border-radius: 12px;
    color: #e2e8f0;
    padding: 0.875rem 1.125rem;
    font-size: 1rem;
    font-weight: 500;
    transition: all 0.3s ease;
    backdrop-filter: blur(10px);
}

.form-control:focus, .form-select:focus {
    background: rgba(15, 20, 26, 0.9);
    border-color: #4facfe;
    box-shadow: 0 0 0 3px rgba(79, 172, 254, 0.1);
    color: #e2e8f0;
    transform: translateY(-2px);
}

.form-control::placeholder {
    color: #94a3b8;
    opacity: 0.8;
}

/* Special input styling for measurements */
.measurement-input {
    position: relative;
}

.measurement-input::after {
    content: attr(data-unit);
    position: absolute;
    right: 1rem;
    top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
    font-size: 0.9rem;
    pointer-events: none;
}

/* File input styling */
.file-input-wrapper {
    position: relative;
    overflow: hidden;
    display: inline-block;
    width: 100%;
}

.file-input-wrapper input[type=file] {
    position: absolute;
    left: -9999px;
}

.file-input-label {
    background: linear-gradient(135deg, rgba(79, 172, 254, 0.1) 0%, rgba(0, 242, 254, 0.1) 100%);
    border: 2px dashed rgba(79, 172, 254, 0.3);
    border-radius: 12px;
    padding: 2rem;
    text-align: center;
    cursor: pointer;
    transition: all 0.3s ease;
    display: block;
    color: #4facfe;
    font-weight: 600;
}

.file-input-label:hover {
    border-color: rgba(79, 172, 254, 0.5);
    background: linear-gradient(135deg, rgba(79, 172, 254, 0.15) 0%, rgba(0, 242, 254, 0.15) 100%);
    transform: translateY(-2px);
}

.file-input-label i {
    font-size: 2rem;
    margin-bottom: 0.5rem;
    display: block;
}

/* Textarea styling */
textarea.form-control {
    resize: vertical;
    min-height: 120px;
}

/* Submit button */
.btn-submit {
    background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
    border: none;
    border-radius: 15px;
    padding: 1rem 2rem;
    font-size: 1.1rem;
    font-weight: 700;
    color: white;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
    width: 100%;
    margin-top: 1rem;
}

.btn-submit::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
    transition: left 0.5s;
}

.btn-submit:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 25px rgba(67, 233, 123, 0.3);
    background: linear-gradient(135deg, #38f9d7 0%, #43e97b 100%);
}

.btn-submit:hover::before {
    left: 100%;
}

.btn-submit:active {
    transform: translateY(-1px);
}

/* Alert Messages */
.alert {
    border-radius: 15px;
    padding: 1.5rem;
    margin-bottom: 2rem;
    border: none;
    font-weight: 600;
    backdrop-filter: blur(10px);
    animation: slideInDown 0.5s ease-out;
}

.alert-success {
    background: linear-gradient(135deg, rgba(16, 185, 129, 0.2) 0%, rgba(67, 233, 123, 0.2) 100%);
    border: 1px solid rgba(16, 185, 129, 0.3);
    color: #10b981;
}

.alert-danger {
    background: linear-gradient(135deg, rgba(239, 68, 68, 0.2) 0%, rgba(248, 113, 113, 0.2) 100%);
    border: 1px solid rgba(239, 68, 68, 0.3);
    color: #ef4444;
}

/* Form sections */
.form-section {
    margin-bottom: 2rem;
    padding-bottom: 2rem;
    border-bottom: 1px solid rgba(255, 165, 0, 0.1);
}

.form-section:last-child {
    border-bottom: none;
    margin-bottom: 0;
}

.section-title {
    color: #ffa500;
    font-size: 1.2rem;
    font-weight: 700;
    margin-bottom: 1.5rem;
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.section-title::before {
    width: 6px;
    height: 6px;
    background: #ffa500;
    border-radius: 50%;
    content: '';
}

/* Measurement grid */
.measurement-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1.5rem;
}

/* Progress tips */
.progress-tips {
    background: rgba(67, 233, 123, 0.05);
    border: 1px solid rgba(67, 233, 123, 0.1);
    border-radius: 15px;
    padding: 1.5rem;
    margin-bottom: 2rem;
    backdrop-filter: blur(10px);
}

.progress-tips h4 {
    color: #43e97b;
    font-size: 1.1rem;
    margin-bottom: 1rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.progress-tips ul {
    margin: 0;
    padding-left: 1.5rem;
}

.progress-tips li {
    color: #94a3b8;
    margin-bottom: 0.5rem;
    font-size: 0.9rem;
}

/* Responsive Design */
@media (max-width: 992px) {
    .progress-container {
        padding: 1.5rem;
    }
    
    .progress-title {
        font-size: 2rem;
    }
    
    .measurement-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 768px) {
    .progress-container {
        padding: 1rem;
    }
    
    .progress-header {
        padding: 1.5rem;
    }
    
    .progress-title {
        font-size: 1.8rem;
    }
    
    .progress-form {
        padding: 1.5rem;
    }
    
    .btn-submit {
        padding: 0.875rem 1.5rem;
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

@keyframes slideInDown {
    from {
        opacity: 0;
        transform: translateY(-20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Loading animation */
.btn-submit.loading {
    pointer-events: none;
    opacity: 0.8;
}

.btn-submit.loading::after {
    content: '';
    position: absolute;
    width: 20px;
    height: 20px;
    margin: auto;
    border: 2px solid transparent;
    border-top-color: #ffffff;
    border-radius: 50%;
    animation: spin 1s linear infinite;
    top: 0;
    left: 0;
    bottom: 0;
    right: 0;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}
</style>
<?php
$additional_head_content = ob_get_clean();

// Page content
ob_start();
?>
<div class="progress-container">
    <div class="progress-header">
        <h1 class="progress-title">📈 Track Your Progress</h1>
        <p class="progress-subtitle">Monitor your fitness journey with detailed measurements and photos</p>
    </div>

    <?php if ($message): ?>
        <div class="alert <?php echo str_starts_with($message, '✅') ? 'alert-success' : 'alert-danger'; ?>">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <div class="progress-tips">
        <h4>💡 Progress Tracking Tips</h4>
        <ul>
            <li>Take measurements at the same time of day for consistency</li>
            <li>Use the same scale and measuring tape each time</li>
            <li>Progress photos should be taken in the same lighting and position</li>
            <li>Track your progress weekly or bi-weekly for best results</li>
        </ul>
    </div>

    <form method="POST" enctype="multipart/form-data" class="progress-form">
        <div class="form-section">
            <h3 class="section-title">⚖️ Weight Measurement</h3>
            <div class="form-group">
                <label class="form-label">Weight (kg)</label>
                <input type="number" name="weight" step="0.1" class="form-control" required placeholder="Enter your current weight">
            </div>
        </div>

        <div class="form-section">
            <h3 class="section-title">📏 Body Measurements</h3>
            <div class="measurement-grid">
                <div class="form-group">
                    <label class="form-label">Waist (cm)</label>
                    <input type="number" name="waist" step="0.1" class="form-control" required placeholder="Waist circumference">
                </div>

                <div class="form-group">
                    <label class="form-label">Chest (cm)</label>
                    <input type="number" name="chest" step="0.1" class="form-control" required placeholder="Chest circumference">
                </div>

                <div class="form-group">
                    <label class="form-label">Arms (cm)</label>
                    <input type="number" name="arms" step="0.1" class="form-control" required placeholder="Arm circumference">
                </div>

                <div class="form-group">
                    <label class="form-label">Thighs (cm)</label>
                    <input type="number" name="thighs" step="0.1" class="form-control" required placeholder="Thigh circumference">
                </div>
            </div>
        </div>

        <div class="form-section">
            <h3 class="section-title">📸 Progress Photo</h3>
            <div class="form-group">
                <label class="form-label">Upload Progress Image</label>
                <div class="file-input-wrapper">
                    <input type="file" name="progress_image" accept="image/*" id="progress_image">
                    <label for="progress_image" class="file-input-label">
                        <i class="bi bi-cloud-upload"></i>
                        <div>Click to upload progress photo</div>
                        <small>Supports JPG, PNG, GIF (Max 5MB)</small>
                    </label>
                </div>
            </div>
        </div>

        <div class="form-section">
            <h3 class="section-title">📝 Additional Notes</h3>
            <div class="form-group">
                <label class="form-label">Notes</label>
                <textarea name="notes" rows="4" class="form-control"  required placeholder="Add any additional information about your progress, how you're feeling, achievements, etc..."></textarea>
            </div>
        </div>

        <button type="submit" class="btn-submit">
            📤 Submit Progress Log
        </button>
    </form>
</div>

<script>
// Enhanced form interactions
document.addEventListener('DOMContentLoaded', function() {
    const form = document.querySelector('.progress-form');
    const submitBtn = document.querySelector('.btn-submit');
    const fileInput = document.getElementById('progress_image');
    const fileLabel = document.querySelector('.file-input-label');
    
    // File input handling
    fileInput.addEventListener('change', function(e) {
        if (e.target.files.length > 0) {
            const fileName = e.target.files[0].name;
            const fileSize = (e.target.files[0].size / 1024 / 1024).toFixed(2);
            fileLabel.innerHTML = `
                <i class="bi bi-check-circle" style="color: #43e97b;"></i>
                <div>${fileName}</div>
                <small>File size: ${fileSize} MB</small>
            `;
            fileLabel.style.borderColor = 'rgba(67, 233, 123, 0.5)';
            fileLabel.style.background = 'linear-gradient(135deg, rgba(67, 233, 123, 0.15) 0%, rgba(56, 249, 215, 0.15) 100%)';
        }
    });
    
    // Form submission handling
    form.addEventListener('submit', function(e) {
        submitBtn.classList.add('loading');
        submitBtn.innerHTML = 'Processing...';
    });
    
    // Add hover effects to form inputs
    const inputs = document.querySelectorAll('.form-control');
    inputs.forEach(input => {
        input.addEventListener('focus', function() {
            this.parentElement.style.transform = 'translateY(-2px)';
        });
        
        input.addEventListener('blur', function() {
            this.parentElement.style.transform = 'translateY(0)';
        });
    });
    
    // Animate form sections on scroll
    const sections = document.querySelectorAll('.form-section');
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.animation = 'fadeInUp 0.6s ease-out';
            }
        });
    }, observerOptions);
    
    sections.forEach(section => {
        observer.observe(section);
    });
    
    // Form validation feedback
    const requiredInputs = document.querySelectorAll('input[required]');
    requiredInputs.forEach(input => {
        input.addEventListener('invalid', function() {
            this.style.borderColor = '#ef4444';
            this.style.boxShadow = '0 0 0 3px rgba(239, 68, 68, 0.1)';
        });
        
        input.addEventListener('input', function() {
            if (this.validity.valid) {
                this.style.borderColor = 'rgba(67, 233, 123, 0.5)';
                this.style.boxShadow = '0 0 0 3px rgba(67, 233, 123, 0.1)';
            }
        });
    });
});
</script>
<?php
$page_content = ob_get_clean();
include("layout.php");
?>