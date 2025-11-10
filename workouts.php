<?php
$required_role = 'user';
include("session_protect.php");
include("db.php");

$user_id = intval($_SESSION['user_id']);
$profile = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT u.email, u.role, p.photo_path 
    FROM users u
    LEFT JOIN user_profile p ON u.id = p.user_id 
    WHERE u.id = $user_id
"));

$page_title = "Workout Library - FitTrack";

ob_start();
?>
<style>
/* WORKOUT LIBRARY ENHANCED STYLING TO MATCH DASHBOARD */
.workout-library-container {
    padding: 2rem;
    max-width: 100%;
    margin-top: 0; /* Ensure no top margin */
}

/* Ensure content starts right below header */
.main-content {
    padding-top: 0 !important;
    margin-top: 0 !important;
}

.workout-header {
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

.workout-header::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(135deg, #e65c00 0%, #F9A826 100%);
}

.workout-title {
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

.workout-subtitle {
    color: #94a3b8;
    font-size: 1.1rem;
    font-weight: 500;
}

/* SEARCH AND FILTER SECTION */
.workout-search {
    background: rgba(30, 30, 30, 0.7);
    border: 1px solid rgba(255, 165, 0, 0.2);
    border-radius: 20px;
    padding: 2rem;
    margin-bottom: 2rem;
    backdrop-filter: blur(10px);
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
}

.search-input {
    background: rgba(15, 20, 26, 0.8);
    border: 1px solid rgba(255, 165, 0, 0.2);
    color: #e2e8f0;
    border-radius: 12px;
    padding: 1rem 1.5rem;
    width: 100%;
    font-size: 1rem;
    transition: all 0.3s ease;
    backdrop-filter: blur(10px);
}

.search-input:focus {
    outline: none;
    border-color: #4facfe;
    box-shadow: 0 0 0 3px rgba(79, 172, 254, 0.1);
    background: rgba(15, 20, 26, 0.9);
}

.search-input::placeholder {
    color: #94a3b8;
}

.filter-buttons {
    display: flex;
    gap: 1rem;
    margin-top: 1.5rem;
    flex-wrap: wrap;
}

.filter-btn {
    padding: 0.75rem 1.5rem;
    border-radius: 25px;
    background: rgba(255, 165, 0, 0.1);
    border: 1px solid rgba(255, 165, 0, 0.2);
    color: #ffa500;
    font-size: 0.9rem;
    font-weight: 600;
    transition: all 0.3s ease;
    cursor: pointer;
}

.filter-btn:hover,
.filter-btn.active {
    background: linear-gradient(135deg, #e65c00 0%, #F9A826 100%);
    color: white;
    border-color: transparent;
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(230, 92, 0, 0.3);
}

/* STATS SECTION */
.workout-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.stat-item {
    background: rgba(15, 20, 26, 0.8);
    border: 1px solid rgba(255, 165, 0, 0.2);
    border-radius: 15px;
    padding: 1.5rem;
    text-align: center;
    transition: all 0.3s ease;
    backdrop-filter: blur(10px);
}

.stat-item:hover {
    border-color: rgba(255, 165, 0, 0.4);
    transform: translateY(-5px);
}

.stat-value {
    font-size: 2.5rem;
    font-weight: 800;
    color: #43e97b;
    margin-bottom: 0.5rem;
}

.stat-label {
    font-size: 0.9rem;
    color: #94a3b8;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

/* ENHANCED WORKOUT CARDS */
.workout-card {
    background: rgba(30, 30, 30, 0.7);
    border: 1px solid rgba(255, 165, 0, 0.2);
    border-radius: 20px;
    padding: 2.5rem;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
    height: 100%;
    backdrop-filter: blur(10px);
    text-align: center;
}

.workout-card:hover {
    transform: translateY(-8px) scale(1.02);
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
    border-color: rgba(255, 165, 0, 0.4);
}

.workout-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
}

.workout-card.gym::before {
    background: linear-gradient(135deg, #e65c00 0%, #F9A826 100%);
}

.workout-card.home::before {
    background: linear-gradient(135deg, #8b5cf6 0%, #ec4899 100%);
}

.workout-card.yoga::before {
    background: linear-gradient(135deg, #10b981 0%, #3b82f6 100%);
}

.workout-card.warmup::before {
    background: linear-gradient(135deg, #ef4444 0%, #f97316 100%);
}

.workout-icon {
    width: 80px;
    height: 80px;
    border-radius: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2.5rem;
    margin: 0 auto 1.5rem auto;
    background: rgba(255, 255, 255, 0.1);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.1);
    transition: all 0.3s ease;
}

.workout-card:hover .workout-icon {
    transform: scale(1.1) rotate(5deg);
}

.workout-icon.gym { 
    background: linear-gradient(135deg, rgba(230, 92, 0, 0.2) 0%, rgba(249, 168, 38, 0.2) 100%);
    color: #ffa500;
}

.workout-icon.home { 
    background: linear-gradient(135deg, rgba(139, 92, 246, 0.2) 0%, rgba(236, 72, 153, 0.2) 100%);
    color: #8b5cf6;
}

.workout-icon.yoga { 
    background: linear-gradient(135deg, rgba(16, 185, 129, 0.2) 0%, rgba(59, 130, 246, 0.2) 100%);
    color: #10b981;
}

.workout-icon.warmup { 
    background: linear-gradient(135deg, rgba(239, 68, 68, 0.2) 0%, rgba(249, 115, 22, 0.2) 100%);
    color: #ef4444;
}

.workout-card-title {
    font-size: 1.5rem;
    font-weight: 700;
    color: #e2e8f0;
    margin-bottom: 1rem;
}

.workout-card-text {
    font-size: 1rem;
    color: #94a3b8;
    margin-bottom: 2rem;
    line-height: 1.6;
}

.workout-btn {
    padding: 1rem 2rem;
    border-radius: 12px;
    font-weight: 600;
    font-size: 1rem;
    text-decoration: none;
    transition: all 0.3s ease;
    border: none;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    position: relative;
    overflow: hidden;
}

.workout-btn::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
    transition: left 0.5s ease;
}

.workout-btn:hover::before {
    left: 100%;
}

.workout-btn.gym {
    background: linear-gradient(135deg, #e65c00 0%, #F9A826 100%);
    color: white;
}

.workout-btn.gym:hover {
    box-shadow: 0 5px 20px rgba(230, 92, 0, 0.4);
    transform: translateY(-2px);
    color: white;
    text-decoration: none;
}

.workout-btn.home {
    background: linear-gradient(135deg, #8b5cf6 0%, #ec4899 100%);
    color: white;
}

.workout-btn.home:hover {
    box-shadow: 0 5px 20px rgba(139, 92, 246, 0.4);
    transform: translateY(-2px);
    color: white;
    text-decoration: none;
}

.workout-btn.yoga {
    background: linear-gradient(135deg, #10b981 0%, #3b82f6 100%);
    color: white;
}

.workout-btn.yoga:hover {
    box-shadow: 0 5px 20px rgba(16, 185, 129, 0.4);
    transform: translateY(-2px);
    color: white;
    text-decoration: none;
}

.workout-btn.warmup {
    background: linear-gradient(135deg, #ef4444 0%, #f97316 100%);
    color: white;
}

.workout-btn.warmup:hover {
    box-shadow: 0 5px 20px rgba(239, 68, 68, 0.4);
    transform: translateY(-2px);
    color: white;
    text-decoration: none;
}

/* WORKOUT GRID LAYOUT */
.workout-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 2rem;
    margin-top: 2rem;
}

/* FEATURED WORKOUTS */
.featured-section {
    background: rgba(30, 30, 30, 0.7);
    border: 1px solid rgba(255, 165, 0, 0.2);
    border-radius: 20px;
    padding: 2.5rem;
    margin-top: 3rem;
    backdrop-filter: blur(10px);
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
}

.featured-section::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
}

.featured-title {
    font-size: 1.8rem;
    font-weight: 700;
    color: #e2e8f0;
    margin-bottom: 2rem;
    text-align: center;
    background: linear-gradient(135deg, #e65c00 0%, #F9A826 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

/* RESPONSIVE DESIGN */
@media (max-width: 992px) {
    .workout-library-container {
        padding: 1.5rem;
    }
    
    .workout-title {
        font-size: 2rem;
    }
    
    .workout-grid {
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 1.5rem;
    }
    
    .workout-stats {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 768px) {
    .workout-library-container {
        padding: 1rem;
    }
    
    .workout-header {
        padding: 1.5rem;
    }
    
    .workout-title {
        font-size: 1.8rem;
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .workout-card {
        padding: 2rem;
    }
    
    .workout-icon {
        width: 70px;
        height: 70px;
        font-size: 2rem;
    }
    
    .workout-stats {
        grid-template-columns: 1fr;
    }
    
    .filter-buttons {
        justify-content: center;
    }
}

/* ANIMATIONS */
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

.workout-card {
    animation: fadeInUp 0.6s ease-out;
}

.workout-card:nth-child(1) { animation-delay: 0.1s; }
.workout-card:nth-child(2) { animation-delay: 0.2s; }
.workout-card:nth-child(3) { animation-delay: 0.3s; }
.workout-card:nth-child(4) { animation-delay: 0.4s; }

/* Special featured cards */
.featured-card {
    position: relative;
}

.featured-card::before {
    background: linear-gradient(135deg, #3b82f6 0%, #8b5cf6 100%) !important;
}

.featured-card.challenge {
    background: linear-gradient(135deg, rgba(59, 130, 246, 0.1) 0%, rgba(139, 92, 246, 0.1) 100%);
    border-color: rgba(59, 130, 246, 0.2);
}

.featured-card.quickburn {
    background: linear-gradient(135deg, rgba(239, 68, 68, 0.1) 0%, rgba(249, 115, 22, 0.1) 100%);
    border-color: rgba(239, 68, 68, 0.2);
}

.featured-btn-challenge {
    background: linear-gradient(135deg, #3b82f6 0%, #8b5cf6 100%);
    color: white;
}

.featured-btn-challenge:hover {
    box-shadow: 0 5px 20px rgba(59, 130, 246, 0.4);
    transform: translateY(-2px);
    color: white;
    text-decoration: none;
}

.featured-btn-quickburn {
    background: linear-gradient(135deg, #ef4444 0%, #f97316 100%);
    color: white;
}

.featured-btn-quickburn:hover {
    box-shadow: 0 5px 20px rgba(239, 68, 68, 0.4);
    transform: translateY(-2px);
    color: white;
    text-decoration: none;
}
</style>
<?php
$additional_head_content = ob_get_clean();

ob_start();
?>

<div class="workout-library-container">
    <div class="workout-header">
        <h1 class="workout-title">🏋️ Workout Library</h1>
        <p class="workout-subtitle">Discover the perfect workout routine for your fitness journey</p>
    </div>

    <!-- Quick Stats -->
    <div class="workout-stats">
        <div class="stat-item">
            <div class="stat-value">50+</div>
            <div class="stat-label">Workout Plans</div>
        </div>
        <div class="stat-item">
            <div class="stat-value">4</div>
            <div class="stat-label">Categories</div>
        </div>
        <div class="stat-item">
            <div class="stat-value">100%</div>
            <div class="stat-label">Customizable</div>
        </div>
    </div>

   
    <!-- Workout Categories Grid -->
    <div class="workout-grid">
        <!-- Gym Workouts -->
        <div class="workout-card gym">
            <div class="workout-icon gym">💪</div>
            <h3 class="workout-card-title">Gym Workouts</h3>
            <p class="workout-card-text">Strength training, weightlifting, and machine-based exercises for maximum muscle growth and strength development.</p>
            <a href="gym_workouts.php" class="workout-btn gym">
                <i class="bi bi-arrow-right"></i> Explore Routines
            </a>
        </div>

        <!-- Home Workouts -->
        <div class="workout-card home">
            <div class="workout-icon home">🏠</div>
            <h3 class="workout-card-title">Home Workouts</h3>
            <p class="workout-card-text">Effective bodyweight and minimal equipment routines you can do anywhere, anytime.</p>
            <a href="home_workouts.php" class="workout-btn home">
                <i class="bi bi-arrow-right"></i> Explore Routines
            </a>
        </div>

        <!-- Yoga & Meditation -->
        <div class="workout-card yoga">
            <div class="workout-icon yoga">🧘</div>
            <h3 class="workout-card-title">Yoga & Meditation</h3>
            <p class="workout-card-text">Balance your body and mind with guided yoga flows, stretching routines, and meditation practices.</p>
            <a href="yoga.php" class="workout-btn yoga">
                <i class="bi bi-arrow-right"></i> Explore Routines
            </a>
        </div>

        <!-- Warm-up & Cooldown -->
        <div class="workout-card warmup">
            <div class="workout-icon warmup">🔥</div>
            <h3 class="workout-card-title">Warm-up & Cooldown</h3>
            <p class="workout-card-text">Essential routines for injury prevention, flexibility improvement, and recovery optimization.</p>
            <a href="warmup_cooldown.php" class="workout-btn warmup">
                <i class="bi bi-arrow-right"></i> Explore Routines
            </a>
        </div>
    </div>


<script>
// Workout Library enhancements
document.addEventListener('DOMContentLoaded', function() {
    // Add hover effects to cards
    const cards = document.querySelectorAll('.workout-card');
    cards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-10px) scale(1.02)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0) scale(1)';
        });
    });

    // Filter button functionality
    const filterButtons = document.querySelectorAll('.filter-btn');
    filterButtons.forEach(button => {
        button.addEventListener('click', function() {
            filterButtons.forEach(btn => btn.classList.remove('active'));
            this.classList.add('active');
            // Add actual filter functionality here
        });
    });

    // Search functionality
    const searchInput = document.querySelector('.search-input');
    searchInput.addEventListener('input', function() {
        // Add search functionality here
        console.log('Searching for:', this.value);
    });

    // Animate stats on load
    const statValues = document.querySelectorAll('.stat-value');
    statValues.forEach(stat => {
        const finalValue = stat.textContent;
        if (!isNaN(parseInt(finalValue))) {
            const numValue = parseInt(finalValue);
            stat.textContent = '0';
            let current = 0;
            const increment = Math.ceil(numValue / 20);
            const timer = setInterval(() => {
                current += increment;
                if (current >= numValue) {
                    current = numValue;
                    clearInterval(timer);
                }
                stat.textContent = current + (finalValue.includes('+') ? '+' : '') + (finalValue.includes('%') ? '%' : '');
            }, 50);
        }
    });

    // Intersection observer for animations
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

    cards.forEach(card => {
        observer.observe(card);
    });
});
</script>

<?php
$page_content = ob_get_clean();
include("layout.php");
?>