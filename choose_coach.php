<?php  
$required_role = 'user';  
include("session_protect.php");  
include("db.php");    

// Access Control: Must be logged in as a normal user only
if (!isset($_SESSION['user_id']) || isset($_SESSION['coach_id']) || isset($_SESSION['admin_id'])) {     
    header("Location: login.php");     
    exit(); 
}  

// Session data 
$user_id = $_SESSION['user_id']; 
$user_name = $_SESSION['user_name'] ?? 'User';  

// Fetch profile photo 
$profile_res = mysqli_query($conn, "SELECT photo_path FROM user_profile WHERE user_id = $user_id"); 
$profile = mysqli_fetch_assoc($profile_res); 
$photo_src = (!empty($profile['photo_path']) && file_exists($profile['photo_path']))      
    ? $profile['photo_path']      
    : 'assets/default.jpg';  

// Check if user has an active plan 
$active_plan_res = mysqli_query($conn, "     
    SELECT * FROM user_plans     
    WHERE user_id = $user_id AND status = 'active' 
"); 
$has_active_plan = mysqli_num_rows($active_plan_res) > 0;  

// Fetch latest payment for feedback messages 
$payment_check = mysqli_query($conn, "     
    SELECT * FROM payments     
    WHERE user_id = $user_id     
    ORDER BY created_at DESC     
    LIMIT 1 
"); 
$payment_status = null; 
$assigned_status = null;  

if (mysqli_num_rows($payment_check) > 0) {     
    $payment = mysqli_fetch_assoc($payment_check);     
    $payment_status = $payment['payment_status'];     
    $assigned_status = $payment['assigned_status']; 
}  

// Fetch available coaches 
$coaches = mysqli_query($conn, "SELECT id, name FROM users WHERE role = 'coach'");  

// Set page title and content for layout 
$page_title = "Select Your Coach - FitTrack Premium";

// INJECT CSS INTO LAYOUT HEAD
ob_start();
?>
<style>
/* ENHANCED COACH SELECTION PAGE STYLING */
.coach-select-container {
    padding: 2rem;
    max-width: 1200px;
    margin: 0 auto;
    min-height: 80vh;
}

.coach-select-header {
    background: linear-gradient(135deg, rgba(230, 92, 0, 0.1) 0%, rgba(249, 168, 38, 0.1) 100%);
    border: 1px solid rgba(255, 165, 0, 0.2);
    border-radius: 24px;
    padding: 3rem 2rem;
    margin-bottom: 3rem;
    text-align: center;
    position: relative;
    overflow: hidden;
    backdrop-filter: blur(10px);
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
}

.coach-select-header::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(135deg, #e65c00 0%, #F9A826 100%);
}

.coach-select-header::after {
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

.coach-select-title {
    font-size: 3rem;
    font-weight: 900;
    background: linear-gradient(135deg, #e65c00 0%, #F9A826 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    margin-bottom: 1rem;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 1rem;
    flex-wrap: wrap;
}

.coach-select-subtitle {
    color: #94a3b8;
    font-size: 1.3rem;
    font-weight: 500;
    max-width: 600px;
    margin: 0 auto;
    line-height: 1.6;
}

.coach-premium-icon {
    width: 100px;
    height: 100px;
    background: linear-gradient(135deg, rgba(230, 92, 0, 0.2) 0%, rgba(249, 168, 38, 0.2) 100%);
    border-radius: 25px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 3rem;
    margin: 0 auto 2rem;
    border: 2px solid rgba(255, 165, 0, 0.3);
    backdrop-filter: blur(10px);
    animation: pulse 2s ease-in-out infinite;
}

@keyframes pulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.05); }
}

/* ENHANCED ALERT STYLES */
.alert {
    border: none;
    border-radius: 20px;
    padding: 2rem;
    margin-bottom: 2rem;
    font-weight: 600;
    font-size: 1.1rem;
    display: flex;
    align-items: center;
    gap: 1rem;
    backdrop-filter: blur(10px);
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
    position: relative;
    overflow: hidden;
}

.alert::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
}

.alert-success {
    background: rgba(34, 197, 94, 0.1);
    border: 1px solid rgba(34, 197, 94, 0.3);
    color: #bbf7d0;
}

.alert-success::before {
    background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);
}

.alert-warning {
    background: rgba(245, 158, 11, 0.1);
    border: 1px solid rgba(245, 158, 11, 0.3);
    color: #fde68a;
}

.alert-warning::before {
    background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
}

.alert-danger {
    background: rgba(239, 68, 68, 0.1);
    border: 1px solid rgba(239, 68, 68, 0.3);
    color: #fecaca;
}

.alert-danger::before {
    background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
}

.alert-icon {
    font-size: 2rem;
    min-width: 50px;
    height: 50px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    backdrop-filter: blur(10px);
}

.alert-success .alert-icon {
    background: rgba(34, 197, 94, 0.2);
    border: 1px solid rgba(34, 197, 94, 0.3);
}

.alert-warning .alert-icon {
    background: rgba(245, 158, 11, 0.2);
    border: 1px solid rgba(245, 158, 11, 0.3);
}

.alert-danger .alert-icon {
    background: rgba(239, 68, 68, 0.2);
    border: 1px solid rgba(239, 68, 68, 0.3);
}

.alert-content {
    flex: 1;
}

.alert-title {
    font-size: 1.2rem;
    font-weight: 700;
    margin-bottom: 0.5rem;
}

.alert-message {
    font-size: 1rem;
    font-weight: 500;
    opacity: 0.9;
    line-height: 1.5;
}

/* COACH SUBSCRIPTION FORM CONTAINER */
.coach-subscription-container {
    background: rgba(20, 20, 20, 0.8);
    backdrop-filter: blur(20px);
    border: 1px solid rgba(255, 165, 0, 0.2);
    border-radius: 24px;
    padding: 3rem;
    box-shadow: 
        0 20px 40px rgba(0, 0, 0, 0.4),
        0 0 80px rgba(230, 92, 0, 0.1);
    position: relative;
    overflow: hidden;
}

.coach-subscription-container::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(135deg, #e65c00 0%, #F9A826 100%);
}

.coach-subscription-container::after {
    content: '';
    position: absolute;
    top: -50%;
    left: -50%;
    width: 200%;
    height: 200%;
    background: conic-gradient(
        transparent, 
        rgba(230, 92, 0, 0.05), 
        transparent 30%
    );
    animation: rotate 20s linear infinite;
    pointer-events: none;
    z-index: -1;
}

/* PREMIUM FEATURES SECTION */
.premium-features {
    background: rgba(30, 30, 30, 0.7);
    border: 1px solid rgba(255, 165, 0, 0.2);
    border-radius: 20px;
    padding: 2rem;
    margin-bottom: 2rem;
    backdrop-filter: blur(10px);
}

.premium-features-title {
    font-size: 1.5rem;
    font-weight: 700;
    color: #e2e8f0;
    margin-bottom: 1.5rem;
    text-align: center;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
}

.premium-features-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 1.5rem;
}

.premium-feature {
    background: rgba(255, 255, 255, 0.03);
    border: 1px solid rgba(255, 165, 0, 0.1);
    border-radius: 16px;
    padding: 1.5rem;
    transition: all 0.3s ease;
    backdrop-filter: blur(10px);
}

.premium-feature:hover {
    transform: translateY(-3px);
    border-color: rgba(255, 165, 0, 0.3);
    box-shadow: 0 10px 30px rgba(230, 92, 0, 0.2);
}

.premium-feature-icon {
    font-size: 2rem;
    margin-bottom: 1rem;
    color: #F9A826;
}

.premium-feature-title {
    font-size: 1.1rem;
    font-weight: 700;
    color: #e2e8f0;
    margin-bottom: 0.5rem;
}

.premium-feature-description {
    font-size: 0.9rem;
    color: #94a3b8;
    line-height: 1.5;
}

/* BACK BUTTON */
.back-to-dashboard {
    background: rgba(30, 30, 30, 0.7);
    border: 2px solid rgba(255, 165, 0, 0.2);
    border-radius: 16px;
    color: #e65c00;
    font-weight: 600;
    padding: 0.8rem 2rem;
    text-decoration: none;
    transition: all 0.3s ease;
    backdrop-filter: blur(10px);
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 2rem;
}

.back-to-dashboard:hover {
    background: rgba(230, 92, 0, 0.1);
    border-color: #e65c00;
    color: #F9A826;
    transform: translateX(-3px);
    text-decoration: none;
}

/* RESPONSIVE DESIGN */
@media (max-width: 992px) {
    .coach-select-container {
        padding: 1.5rem;
    }
    
    .coach-select-header {
        padding: 2rem 1.5rem;
    }
    
    .coach-select-title {
        font-size: 2.5rem;
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .premium-features-grid {
        grid-template-columns: 1fr;
    }
    
    .coach-subscription-container {
        padding: 2rem;
    }
}

@media (max-width: 768px) {
    .coach-select-container {
        padding: 1rem;
    }
    
    .coach-select-header {
        padding: 1.5rem 1rem;
    }
    
    .coach-select-title {
        font-size: 2rem;
    }
    
    .coach-select-subtitle {
        font-size: 1.1rem;
    }
    
    .alert {
        flex-direction: column;
        text-align: center;
        gap: 1rem;
    }
    
    .alert-icon {
        margin: 0 auto;
    }
}

/* ANIMATIONS */
.coach-select-container {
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

.alert {
    animation: slideInDown 0.6s ease-out;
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

.premium-feature {
    animation: fadeInScale 0.6s ease-out;
}

.premium-feature:nth-child(2) { animation-delay: 0.1s; }
.premium-feature:nth-child(3) { animation-delay: 0.2s; }
.premium-feature:nth-child(4) { animation-delay: 0.3s; }

@keyframes fadeInScale {
    from {
        opacity: 0;
        transform: scale(0.9);
    }
    to {
        opacity: 1;
        transform: scale(1);
    }
}
</style>
<?php
$additional_head_content = ob_get_clean();

ob_start();
?>

<div class="coach-select-container">
    <a href="dashboard.php" class="back-to-dashboard">
        <i class="bi bi-arrow-left"></i> Back to Dashboard
    </a>

    <div class="coach-select-header">
        <div class="coach-premium-icon">🎯</div>
        <h1 class="coach-select-title">
            <span>Choose Your</span>
            <span>Premium Coach</span>
        </h1>
        <p class="coach-select-subtitle">
            Unlock your full potential with personalized training, nutrition guidance, and 24/7 support from certified fitness professionals
        </p>
    </div>

    <!-- Premium Features Overview -->
    <div class="premium-features">
        <h3 class="premium-features-title">
            <i class="bi bi-star-fill"></i> What You Get with Premium Coaching
        </h3>
        <div class="premium-features-grid">
            <div class="premium-feature">
                <div class="premium-feature-icon">💪</div>
                <h4 class="premium-feature-title">Personalized Workouts</h4>
                <p class="premium-feature-description">Custom training plans tailored to your goals, fitness level, and schedule</p>
            </div>
            <div class="premium-feature">
                <div class="premium-feature-icon">🥗</div>
                <h4 class="premium-feature-title">Nutrition Guidance</h4>
                <p class="premium-feature-description">Meal plans and dietary advice to fuel your fitness journey</p>
            </div>
            <div class="premium-feature">
                <div class="premium-feature-icon">💬</div>
                <h4 class="premium-feature-title">24/7 Support</h4>
                <p class="premium-feature-description">Direct chat with your coach for motivation and guidance</p>
            </div>
            <div class="premium-feature">
                <div class="premium-feature-icon">📊</div>
                <h4 class="premium-feature-title">Progress Tracking</h4>
                <p class="premium-feature-description">Detailed analytics and regular check-ins to monitor your progress</p>
            </div>
        </div>
    </div>

    <?php if ($has_active_plan): ?>
        <div class="alert alert-success">
            <div class="alert-icon">✅</div>
            <div class="alert-content">
                <div class="alert-title">You're All Set!</div>
                <div class="alert-message">
                    You already have an active premium subscription and are assigned to a coach.
                    <br><strong>Check your dashboard or start chatting with your coach right away!</strong>
                </div>
            </div>
        </div>

    <?php elseif ($payment_status === 'pending_verification'): ?>
        <div class="alert alert-warning">
            <div class="alert-icon">⏳</div>
            <div class="alert-content">
                <div class="alert-title">Payment Under Review</div>
                <div class="alert-message">
                    Your payment is currently being verified by our admin team. This usually takes 24-48 hours.
                    <br><strong>You'll receive an email confirmation once approved!</strong>
                </div>
            </div>
        </div>

    <?php elseif ($payment_status === 'failed'): ?>
        <div class="alert alert-danger">
            <div class="alert-icon">❌</div>
            <div class="alert-content">
                <div class="alert-title">Payment Issue</div>
                <div class="alert-message">
                    Your previous payment was not successful. Please review your payment details and try again.
                    <br><strong>Our support team is here to help if you need assistance!</strong>
                </div>
            </div>
        </div>
        <div class="coach-subscription-container">
            <?php include("coach_subscription_form.php"); ?>
        </div>

    <?php else: ?>
        <div class="coach-subscription-container">
            <?php include("coach_subscription_form.php"); ?>
        </div>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Add smooth scroll behavior
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            document.querySelector(this.getAttribute('href')).scrollIntoView({
                behavior: 'smooth'
            });
        });
    });

    // Enhanced hover effects for premium features
    const premiumFeatures = document.querySelectorAll('.premium-feature');
    premiumFeatures.forEach(feature => {
        feature.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-5px) scale(1.02)';
        });
        
        feature.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0) scale(1)';
        });
    });

    // Add ripple effect to alerts
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        alert.addEventListener('click', function(e) {
            const ripple = document.createElement('div');
            ripple.style.position = 'absolute';
            ripple.style.borderRadius = '50%';
            ripple.style.background = 'rgba(255, 255, 255, 0.3)';
            ripple.style.transform = 'scale(0)';
            ripple.style.animation = 'ripple 0.6s linear';
            ripple.style.left = (e.clientX - e.target.offsetLeft) + 'px';
            ripple.style.top = (e.clientY - e.target.offsetTop) + 'px';
            ripple.style.width = ripple.style.height = '20px';
            
            this.style.position = 'relative';
            this.style.overflow = 'hidden';
            this.appendChild(ripple);
            
            setTimeout(() => {
                ripple.remove();
            }, 600);
        });
    });

    // Add CSS for ripple animation
    const style = document.createElement('style');
    style.textContent = `
        @keyframes ripple {
            to {
                transform: scale(4);
                opacity: 0;
            }
        }
    `;
    document.head.appendChild(style);

    // Intersection Observer for animations
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };

    const observer = new IntersectionObserver(function(entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
            }
        });
    }, observerOptions);

    // Observe premium features for animation
    premiumFeatures.forEach(feature => {
        feature.style.opacity = '0';
        feature.style.transform = 'translateY(20px)';
        feature.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
        observer.observe(feature);
    });
});
</script>

<?php
$page_content = ob_get_clean();
include("layout.php");
?>