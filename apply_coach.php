<?php
$required_role = 'user';
include("session_protect.php");
include("db.php");

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$user_id = $_SESSION['user_id'];

$user_res = mysqli_query($conn, "SELECT name, email, role FROM users WHERE id = $user_id LIMIT 1");
$user = mysqli_fetch_assoc($user_res);

if (!$user || $user['role'] !== 'user') {
    // Set page title and content for layout
    $page_title = "Apply to Become a Coach";
    ob_start();
    ?>
    <div class="container mt-4">
        <div class="alert alert-danger text-center">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            Only regular users can apply for a coach role.
        </div>
    </div>
    <?php
    $page_content = ob_get_clean();
    include("layout.php");
    exit();
}

$name = $user['name'];
$email = $user['email'];
$message = "";

$already_applied = mysqli_query($conn, "SELECT id FROM coach_applications WHERE user_id = $user_id");
if (mysqli_num_rows($already_applied) > 0) {
    $message = "<div class='alert alert-warning'><i class='bi bi-hourglass-split me-2'></i>You've already applied. Please wait for admin review.</div>";
} elseif ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Invalid CSRF token.");
    }

    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $experience = (int)$_POST['experience'];
    $certifications = mysqli_real_escape_string($conn, $_POST['certifications']);
    $about = mysqli_real_escape_string($conn, $_POST['about']);

    $allowed_image_types = ['image/jpeg', 'image/png'];
    $allowed_cert_types = ['application/pdf'];

    $photo_type = $_FILES['photo']['type'];
    $cert_type = $_FILES['certificate']['type'];

    if (!in_array($photo_type, $allowed_image_types) || !in_array($cert_type, $allowed_cert_types)) {
        $message = "<div class='alert alert-danger'><i class='bi bi-x-circle me-2'></i>Invalid file type. Photo must be JPG/PNG, certificate must be PDF.</div>";
    } else {
        $timestamp = time();
        $photo_name = $timestamp . "_" . basename($_FILES['photo']['name']);
        $cert_name = $timestamp . "_" . basename($_FILES['certificate']['name']);

        $photo_path = "uploads/photos/" . $photo_name;
        $cert_path = "uploads/certificates/" . $cert_name;

        if (!is_dir("uploads/photos")) mkdir("uploads/photos", 0777, true);
        if (!is_dir("uploads/certificates")) mkdir("uploads/certificates", 0777, true);

        if (move_uploaded_file($_FILES['photo']['tmp_name'], $photo_path) &&
            move_uploaded_file($_FILES['certificate']['tmp_name'], $cert_path)) {

            $stmt = $conn->prepare("INSERT INTO coach_applications 
                (user_id, name, email, phone, experience_years, certifications, about, photo_path, certificate_path) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("isssissss", $user_id, $name, $email, $phone, $experience, $certifications, $about, $photo_path, $cert_path);
            $stmt->execute();
            $stmt->close();

            $message = "<div class='alert alert-success'><i class='bi bi-check-circle me-2'></i>Application submitted successfully! You'll be notified once reviewed by admin.</div>";
        } else {
            $message = "<div class='alert alert-danger'><i class='bi bi-x-circle me-2'></i>File upload failed. Please try again.</div>";
        }
    }
}

// Set page title and content for layout
$page_title = "Apply to Become a Coach";
ob_start();
?>

<style>
    :root {
        --primary-gradient: linear-gradient(135deg, #e65c00 0%, #F9A826 100%);
        --secondary-gradient: linear-gradient(135deg, #434343 0%, #000000 100%);
        --accent-gradient: linear-gradient(135deg, #ff7e5f 0%, #feb47b 100%);
        --dark-bg: #0f0f0f;
        --card-bg: #1a1a1a;
        --text-primary: #e2e8f0;
        --text-secondary: #94a3b8;
        --border-color: rgba(255, 165, 0, 0.2);
        --glass-bg: rgba(255, 255, 255, 0.1);
        --shadow-lg: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        --success-gradient: linear-gradient(135deg, #10b981 0%, #059669 100%);
        --warning-gradient: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        --danger-gradient: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        --info-gradient: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
    }

    .coach-application-wrapper {
        min-height: calc(100vh - 80px);
        background: var(--dark-bg);
        position: relative;
        padding: 2rem 0;
    }

    .coach-application-wrapper::before {
        content: '';
        position: absolute;
        inset: 0;
        background: 
            radial-gradient(circle at 30% 20%, rgba(230, 92, 0, 0.06) 0%, transparent 50%),
            radial-gradient(circle at 70% 80%, rgba(249, 168, 38, 0.04) 0%, transparent 50%);
        z-index: -1;
    }

    .page-header {
        text-align: center;
        margin-bottom: 3rem;
        position: relative;
    }

    .page-title {
        font-size: 2.5rem;
        font-weight: 800;
        background: var(--primary-gradient);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        margin-bottom: 0.5rem;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 1rem;
    }

    .page-title i {
        font-size: 2.2rem;
        background: var(--primary-gradient);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }

    .page-subtitle {
        font-size: 1.1rem;
        color: var(--text-secondary);
        font-weight: 500;
        max-width: 700px;
        margin: 0 auto;
        line-height: 1.6;
    }

    .user-info-card {
        background: var(--card-bg);
        border: 1px solid var(--border-color);
        border-radius: 16px;
        padding: 1.5rem;
        margin-bottom: 2rem;
        backdrop-filter: blur(20px);
        display: flex;
        align-items: center;
        gap: 1rem;
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
    }

    .user-info-icon {
        width: 50px;
        height: 50px;
        background: var(--primary-gradient);
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 1.5rem;
    }

    .user-info-content {
        flex: 1;
    }

    .user-info-name {
        font-size: 1.2rem;
        font-weight: 700;
        color: var(--text-primary);
        margin-bottom: 0.25rem;
    }

    .user-info-role {
        color: var(--text-secondary);
        font-size: 0.9rem;
    }

    .application-card {
        background: var(--card-bg);
        border: 2px solid var(--border-color);
        border-radius: 24px;
        padding: 2.5rem;
        backdrop-filter: blur(20px);
        box-shadow: var(--shadow-lg);
        position: relative;
        overflow: hidden;
        transition: all 0.3s ease;
    }

    .application-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: var(--primary-gradient);
        border-radius: 24px 24px 0 0;
    }

    .application-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 35px 60px -12px rgba(0, 0, 0, 0.3);
        border-color: rgba(249, 168, 38, 0.4);
    }

    .form-section {
        margin-bottom: 2.5rem;
    }

    .form-section-title {
        font-size: 1.3rem;
        font-weight: 700;
        color: var(--text-primary);
        margin-bottom: 1.5rem;
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding-bottom: 0.75rem;
        border-bottom: 2px solid var(--border-color);
    }

    .form-section-title i {
        color: #F9A826;
        font-size: 1.2rem;
    }

    .form-group {
        margin-bottom: 2rem;
        position: relative;
    }

    .form-label {
        display: block;
        margin-bottom: 0.75rem;
        font-weight: 600;
        color: var(--text-primary);
        font-size: 1rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .form-label i {
        color: #F9A826;
        font-size: 0.9rem;
    }

    .form-control, .form-select {
        background: rgba(255, 255, 255, 0.08);
        border: 2px solid var(--border-color);
        border-radius: 12px;
        color: #ffffff !important;
        padding: 0.875rem 1.125rem;
        font-size: 1rem;
        font-weight: 500;
        transition: all 0.3s ease;
        width: 100%;
        backdrop-filter: blur(10px);
        resize: vertical;
    }

    .form-control::placeholder {
        color: #94a3b8 !important;
        opacity: 0.9;
    }

    .form-control:focus, .form-select:focus {
        outline: none;
        border-color: #F9A826;
        background: rgba(249, 168, 38, 0.12);
        color: #ffffff !important;
        box-shadow: 0 0 0 3px rgba(249, 168, 38, 0.2);
        transform: translateY(-1px);
    }

    .form-select option {
        background-color: #1a1a1a;
        color: #ffffff;
        padding: 0.5rem;
    }

    .form-control[type="file"] {
        padding: 0.75rem;
        background: rgba(255, 255, 255, 0.03);
    }

    .form-control[type="file"]::-webkit-file-upload-button {
        background: var(--primary-gradient);
        border: none;
        border-radius: 8px;
        color: white;
        font-weight: 600;
        padding: 0.5rem 1rem;
        margin-right: 1rem;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .form-control[type="file"]::-webkit-file-upload-button:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(230, 92, 0, 0.3);
    }

    .file-requirements {
        font-size: 0.8rem;
        color: var(--text-secondary);
        margin-top: 0.5rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .submit-btn {
        background: var(--primary-gradient);
        border: none;
        border-radius: 12px;
        color: white;
        font-weight: 700;
        font-size: 1.1rem;
        padding: 1rem 2.5rem;
        transition: all 0.3s ease;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        position: relative;
        overflow: hidden;
        cursor: pointer;
        display: flex;
        align-items: center;
        gap: 0.75rem;
        margin: 2rem auto 0;
    }

    .submit-btn::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
        transition: left 0.5s ease;
    }

    .submit-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 15px 40px rgba(230, 92, 0, 0.4);
    }

    .submit-btn:hover::before {
        left: 100%;
    }

    .alert {
        border: none;
        border-radius: 12px;
        padding: 1.25rem 1.5rem;
        margin-bottom: 2rem;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 0.75rem;
        backdrop-filter: blur(10px);
    }

    .alert-success {
        background: rgba(16, 185, 129, 0.15);
        color: #34d399;
        border: 1px solid rgba(16, 185, 129, 0.3);
    }

    .alert-warning {
        background: rgba(245, 158, 11, 0.15);
        color: #fbbf24;
        border: 1px solid rgba(245, 158, 11, 0.3);
    }

    .alert-danger {
        background: rgba(239, 68, 68, 0.15);
        color: #f87171;
        border: 1px solid rgba(239, 68, 68, 0.3);
    }

    .alert-info {
        background: rgba(59, 130, 246, 0.15);
        color: #60a5fa;
        border: 1px solid rgba(59, 130, 246, 0.3);
    }

    .info-section {
        background: var(--card-bg);
        border: 1px solid var(--border-color);
        border-radius: 16px;
        padding: 2rem;
        margin-top: 2rem;
        border-left: 4px solid #3b82f6;
    }

    .info-title {
        font-size: 1.2rem;
        font-weight: 600;
        color: var(--text-primary);
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .info-title i {
        color: #3b82f6;
    }

    .info-content {
        color: var(--text-secondary);
        line-height: 1.7;
        font-size: 0.95rem;
    }

    .requirements-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1.5rem;
        margin-top: 2rem;
    }

    .requirement-card {
        background: rgba(255, 255, 255, 0.03);
        border-radius: 12px;
        padding: 1.5rem;
        border: 1px solid var(--border-color);
        text-align: center;
    }

    .requirement-icon {
        font-size: 2rem;
        color: #F9A826;
        margin-bottom: 1rem;
    }

    .requirement-title {
        font-weight: 600;
        color: var(--text-primary);
        margin-bottom: 0.5rem;
    }

    .requirement-desc {
        color: var(--text-secondary);
        font-size: 0.9rem;
        line-height: 1.5;
    }

    @media (max-width: 768px) {
        .page-title {
            font-size: 2rem;
            flex-direction: column;
            gap: 0.5rem;
        }

        .application-card {
            padding: 1.5rem;
        }

        .form-section-title {
            font-size: 1.1rem;
        }

        .submit-btn {
            width: 100%;
            justify-content: center;
        }

        .user-info-card {
            flex-direction: column;
            text-align: center;
        }
    }
</style>

<div class="coach-application-wrapper">
    <div class="container">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-title">
                <i class="bi bi-award-fill"></i>
                Become a FitTrack Coach
            </h1>
            <p class="page-subtitle">
                Join our team of certified fitness professionals and help others achieve their health and wellness goals. 
                Share your expertise and make a meaningful impact in the fitness community.
            </p>
        </div>

        <!-- User Information -->
        <div class="user-info-card">
            <div class="user-info-icon">
                <i class="bi bi-person-circle"></i>
            </div>
            <div class="user-info-content">
                <div class="user-info-name"><?php echo htmlspecialchars($name); ?></div>
                <div class="user-info-role">Current Role: User Account</div>
            </div>
        </div>

        <!-- Messages -->
        <?php echo $message; ?>

        <?php if (!str_contains($message, 'check-circle')): ?>
        <!-- Application Form -->
        <div class="application-card">
            <form method="POST" enctype="multipart/form-data" class="application-form">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">

                <!-- Personal Information Section -->
                <div class="form-section">
                    <h3 class="form-section-title">
                        <i class="bi bi-person-lines-fill"></i>
                        Personal Information
                    </h3>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="phone" class="form-label">
                                    <i class="bi bi-telephone-fill"></i>
                                    Phone Number
                                </label>
                                <input 
                                    type="tel" 
                                    name="phone" 
                                    id="phone" 
                                    class="form-control" 
                                    placeholder="Enter your phone number"
                                    required
                                >
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="experience" class="form-label">
                                    <i class="bi bi-calendar-check"></i>
                                    Years of Experience
                                </label>
                                <input 
                                    type="number" 
                                    name="experience" 
                                    id="experience" 
                                    class="form-control" 
                                    placeholder="Years in fitness coaching"
                                    min="0" 
                                    max="50"
                                    required
                                >
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Professional Information Section -->
                <div class="form-section">
                    <h3 class="form-section-title">
                        <i class="bi bi-briefcase-fill"></i>
                        Professional Background
                    </h3>
                    
                    <div class="form-group">
                        <label for="certifications" class="form-label">
                            <i class="bi bi-award"></i>
                            Certifications & Qualifications
                        </label>
                        <textarea 
                            name="certifications" 
                            id="certifications" 
                            class="form-control" 
                            rows="3"
                            placeholder="List your fitness certifications, degrees, and relevant qualifications..."
                            required
                        ></textarea>
                    </div>

                    <div class="form-group">
                        <label for="about" class="form-label">
                            <i class="bi bi-chat-text"></i>
                            About You & Your Coaching Philosophy
                        </label>
                        <textarea 
                            name="about" 
                            id="about" 
                            class="form-control" 
                            rows="4"
                            placeholder="Tell us about your fitness journey, coaching philosophy, and what makes you a great coach..."
                            required
                        ></textarea>
                    </div>
                </div>

                <!-- Documentation Section -->
                <div class="form-section">
                    <h3 class="form-section-title">
                        <i class="bi bi-cloud-upload-fill"></i>
                        Required Documentation
                    </h3>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="photo" class="form-label">
                                    <i class="bi bi-camera-fill"></i>
                                    Professional Photo
                                </label>
                                <input 
                                    type="file" 
                                    name="photo" 
                                    id="photo" 
                                    class="form-control" 
                                    accept="image/jpeg,image/png" 
                                    required
                                >
                                <div class="file-requirements">
                                    <i class="bi bi-info-circle"></i>
                                    JPG or PNG format, max 5MB
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="certificate" class="form-label">
                                    <i class="bi bi-file-earmark-pdf-fill"></i>
                                    Certification Document
                                </label>
                                <input 
                                    type="file" 
                                    name="certificate" 
                                    id="certificate" 
                                    class="form-control" 
                                    accept="application/pdf" 
                                    required
                                >
                                <div class="file-requirements">
                                    <i class="bi bi-info-circle"></i>
                                    PDF format only, max 10MB
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <button type="submit" class="submit-btn">
                    <i class="bi bi-send-fill"></i>
                    Submit Application
                </button>
            </form>
        </div>
        <?php endif; ?>

        <!-- Requirements Information -->
        <div class="info-section">
            <h3 class="info-title">
                <i class="bi bi-lightbulb-fill"></i>
                Coach Requirements & Benefits
            </h3>
            <div class="info-content">
                <p>As a FitTrack coach, you'll have the opportunity to guide and inspire others on their fitness journey. Here's what we look for in our coaching team:</p>
            </div>

            <div class="requirements-grid">
                <div class="requirement-card">
                    <i class="bi bi-patch-check-fill requirement-icon"></i>
                    <h4 class="requirement-title">Certified Professional</h4>
                    <p class="requirement-desc">Valid fitness certifications from recognized organizations</p>
                </div>

                <div class="requirement-card">
                    <i class="bi bi-people-fill requirement-icon"></i>
                    <h4 class="requirement-title">Client-Focused</h4>
                    <p class="requirement-desc">Passion for helping others achieve their fitness goals</p>
                </div>

                <div class="requirement-card">
                    <i class="bi bi-chat-dots-fill requirement-icon"></i>
                    <h4 class="requirement-title">Great Communicator</h4>
                    <p class="requirement-desc">Ability to motivate and guide clients effectively</p>
                </div>

                <div class="requirement-card">
                    <i class="bi bi-star-fill requirement-icon"></i>
                    <h4 class="requirement-title">Experienced</h4>
                    <p class="requirement-desc">Proven track record in fitness coaching or training</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.querySelector('.application-form');
    const submitBtn = document.querySelector('.submit-btn');

    if (form && submitBtn) {
        form.addEventListener('submit', function(e) {
            // Basic validation
            const phone = document.getElementById('phone').value.trim();
            const experience = document.getElementById('experience').value.trim();
            const certifications = document.getElementById('certifications').value.trim();
            const about = document.getElementById('about').value.trim();
            const photo = document.getElementById('photo').files[0];
            const certificate = document.getElementById('certificate').files[0];

            if (!phone || !experience || !certifications || !about || !photo || !certificate) {
                e.preventDefault();
                alert('Please fill in all required fields and upload both files.');
                return false;
            }

            // File size validation
            if (photo && photo.size > 5 * 1024 * 1024) { // 5MB
                e.preventDefault();
                alert('Photo file size must be less than 5MB.');
                return false;
            }

            if (certificate && certificate.size > 10 * 1024 * 1024) { // 10MB
                e.preventDefault();
                alert('Certificate file size must be less than 10MB.');
                return false;
            }

            // File type validation
            const allowedImageTypes = ['image/jpeg', 'image/png'];
            if (photo && !allowedImageTypes.includes(photo.type)) {
                e.preventDefault();
                alert('Please upload a valid image file (JPG or PNG).');
                return false;
            }

            if (certificate && certificate.type !== 'application/pdf') {
                e.preventDefault();
                alert('Please upload a valid PDF certificate.');
                return false;
            }

            // Update submit button
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Submitting Application...';
            submitBtn.disabled = true;
        });
    }

    // Phone number formatting
    const phoneInput = document.getElementById('phone');
    if (phoneInput) {
        phoneInput.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length >= 6) {
                value = value.replace(/(\d{3})(\d{3})(\d{4})/, '($1) $2-$3');
            } else if (value.length >= 3) {
                value = value.replace(/(\d{3})(\d{1,3})/, '($1) $2');
            }
            e.target.value = value;
        });
    }

    // Character counter for textareas
    const textareas = document.querySelectorAll('textarea');
    textareas.forEach(textarea => {
        const maxLength = 1000;
        const counter = document.createElement('div');
        counter.className = 'character-counter';
        counter.style.cssText = 'font-size: 0.8rem; color: var(--text-secondary); text-align: right; margin-top: 0.5rem;';
        
        textarea.parentNode.appendChild(counter);
        
        function updateCounter() {
            const remaining = maxLength - textarea.value.length;
            counter.textContent = `${textarea.value.length}/${maxLength} characters`;
            if (remaining < 100) {
                counter.style.color = '#ef4444';
            } else {
                counter.style.color = 'var(--text-secondary)';
            }
        }
        
        textarea.addEventListener('input', updateCounter);
        updateCounter();
    });
});
</script>

<?php
$page_content = ob_get_clean();
include("layout.php");
?>