<?php
session_start();
include("db.php");

$user_id = null;
$role = null;
$is_logged_in = false;

// Check login and role
if (isset($_SESSION['admin_id'])) {
    $user_id = intval($_SESSION['admin_id']);
    $role = "admin";
    $is_logged_in = true;
} elseif (isset($_SESSION['user_id'])) {
    $user_id = intval($_SESSION['user_id']);
    $is_logged_in = true;
    $checkRole = mysqli_fetch_assoc(mysqli_query($conn, "SELECT role FROM users WHERE id = $user_id"));
    if ($checkRole) {
        $role = $checkRole['role'];
    }
}

// Fetch approved transformations
$result = mysqli_query($conn, "
    SELECT t.*, u.name 
    FROM transformations t 
    JOIN users u ON t.user_id = u.id 
    WHERE is_approved = 1 
    ORDER BY uploaded_at DESC
");

// Page title
$page_title = "Transformation Gallery - FitTrack";

// Page content
ob_start();
?>

<style>
/* Enhanced Gallery Styles - Clean Design */
.gallery-container {
    padding: 0;
    margin: 0;
}

/* Public Navbar for non-logged users */
.public-navbar {
    background: #fff;
    border-bottom: 1px solid #e5e7eb;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    z-index: 1000;
    padding: 0.75rem 0;
}

.public-navbar .navbar-brand {
    font-size: 1.5rem;
    font-weight: 800;
    color: #1f2937;
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.public-navbar .brand-icon {
    width: 32px;
    height: 32px;
    background: linear-gradient(135deg, #3b82f6, #1d4ed8);
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-size: 1rem;
}

.public-navbar .btn {
    border-radius: 8px;
    font-weight: 600;
    padding: 0.5rem 1rem;
    transition: all 0.3s ease;
}

.public-navbar .btn-outline-primary {
    border-color: #3b82f6;
    color: #3b82f6;
}

.public-navbar .btn-outline-primary:hover {
    background: #3b82f6;
    border-color: #3b82f6;
    color: #fff;
}

.public-navbar .btn-primary {
    background: linear-gradient(135deg, #3b82f6, #1d4ed8);
    border: none;
    color: #fff;
}

.public-navbar .btn-primary:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
}

/* Header Section */
.gallery-header {
    background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
    border-radius: 12px;
    padding: 2.5rem;
    margin-bottom: 2rem;
    border: 1px solid #e2e8f0;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.gallery-header.public {
    margin-top: 1rem;
}

.gallery-title {
    font-size: 2.5rem;
    font-weight: 700;
    color: #1e293b;
    margin-bottom: 0.5rem;
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.gallery-title .icon {
    color: #3b82f6;
    font-size: 2.5rem;
}

.gallery-subtitle {
    color: #64748b;
    font-size: 1.1rem;
    margin: 0;
}

/* Gallery Stats */
.gallery-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.stat-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 1.5rem;
    text-align: center;
    transition: all 0.3s ease;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.stat-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.1);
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
    background: linear-gradient(135deg, #3b82f6, #1d4ed8);
}

.stat-value {
    font-size: 2.5rem;
    font-weight: 800;
    color: #3b82f6;
    margin-bottom: 0.5rem;
}

.stat-label {
    color: #64748b;
    font-weight: 600;
    text-transform: uppercase;
    font-size: 0.8rem;
    letter-spacing: 0.05em;
}

/* Gallery Grid */
.gallery-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
    gap: 2rem;
    margin-bottom: 2rem;
}

/* Transformation Cards */
.transformation-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    overflow: hidden;
    transition: all 0.3s ease;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    cursor: pointer;
}

.transformation-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 20px 40px rgba(0,0,0,0.15);
    border-color: #3b82f6;
}

.card-image-container {
    position: relative;
    overflow: hidden;
    height: 300px;
    background: #f8fafc;
}

.transformation-image {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.3s ease;
}

.transformation-card:hover .transformation-image {
    transform: scale(1.1);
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
    gap: 0.5rem;
}

.transformation-card:hover .image-overlay {
    opacity: 1;
}

.card-content {
    padding: 1.5rem;
}

.user-info {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
}

.user-name {
    color: #1e293b;
    font-weight: 700;
    font-size: 1.1rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.user-name i {
    color: #3b82f6;
}

.transformation-days {
    background: linear-gradient(135deg, #dcfce7, #bbf7d0);
    color: #166534;
    padding: 0.5rem 1rem;
    border-radius: 20px;
    font-weight: 600;
    font-size: 0.9rem;
    border: 1px solid #10b981;
    display: flex;
    align-items: center;
    gap: 0.25rem;
}

.uploaded-date {
    margin-top: 0.75rem;
    padding-top: 0.75rem;
    border-top: 1px solid #f1f5f9;
    color: #64748b;
    font-size: 0.85rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

/* Search and Filter */
.search-filter-section {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 1.5rem;
    margin-bottom: 2rem;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.search-input {
    border: 1px solid #d1d5db;
    border-radius: 8px;
    padding: 0.75rem 1rem;
    font-size: 0.95rem;
    transition: all 0.3s ease;
    width: 100%;
}

.search-input:focus {
    outline: none;
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}

/* No Data State */
.no-transformations {
    text-align: center;
    padding: 4rem 2rem;
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.no-transformations .icon {
    font-size: 4rem;
    margin-bottom: 1.5rem;
    color: #94a3b8;
}

.no-transformations h3 {
    color: #1e293b;
    margin-bottom: 1rem;
    font-size: 1.5rem;
    font-weight: 600;
}

.no-transformations p {
    color: #64748b;
    margin: 0;
    font-size: 1.1rem;
}

/* Modal */
.transformation-modal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.9);
    display: none;
    justify-content: center;
    align-items: center;
    z-index: 2000;
    backdrop-filter: blur(10px);
}

.transformation-modal img {
    max-width: 90%;
    max-height: 90%;
    border-radius: 12px;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
}

.modal-close {
    position: absolute;
    top: 2rem;
    right: 2rem;
    background: rgba(255, 255, 255, 0.9);
    border: none;
    border-radius: 50%;
    width: 50px;
    height: 50px;
    font-size: 1.5rem;
    color: #1e293b;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
}

.modal-close:hover {
    background: #fff;
    transform: scale(1.1);
}

/* Public layout spacing */
.public-layout {
    padding-top: 80px;
}

.public-layout .gallery-container {
    padding: 2rem;
}

/* Responsive Design */
@media (max-width: 768px) {
    .gallery-container {
        padding: 1rem;
    }
    
    .public-layout .gallery-container {
        padding: 1rem;
    }
    
    .gallery-header {
        padding: 1.5rem;
    }
    
    .gallery-title {
        font-size: 2rem;
        flex-direction: column;
        text-align: center;
        gap: 0.5rem;
    }
    
    .gallery-grid {
        grid-template-columns: 1fr;
        gap: 1rem;
    }
    
    .gallery-stats {
        grid-template-columns: 1fr;
        gap: 1rem;
    }
    
    .stat-card {
        padding: 1rem;
    }
    
    .stat-value {
        font-size: 2rem;
    }
    
    .card-image-container {
        height: 250px;
    }
    
    .user-info {
        flex-direction: column;
        align-items: flex-start;
        gap: 0.5rem;
    }
    
    .search-filter-section {
        padding: 1rem;
    }
}

@media (max-width: 576px) {
    .public-navbar .navbar-brand span {
        display: none;
    }
    
    .transformation-modal img {
        max-width: 95%;
        max-height: 95%;
    }
    
    .modal-close {
        width: 40px;
        height: 40px;
        font-size: 1.2rem;
    }
}

/* Loading Animation */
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

.transformation-card {
    animation: fadeInUp 0.6s ease forwards;
}

.stat-card {
    animation: fadeInUp 0.6s ease forwards;
}

.transformation-card:nth-child(even) {
    animation-delay: 0.1s;
}

.transformation-card:nth-child(3n) {
    animation-delay: 0.2s;
}
</style>

<?php if (!$is_logged_in): ?>
<div class="public-layout">
    <nav class="navbar navbar-expand-lg public-navbar">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <div class="brand-icon">
                    <i class="bi bi-shield-alt"></i>
                </div>
                <span>FitTrack</span>
            </a>
            <div>
                <a href="login.php" class="btn btn-outline-primary btn-sm me-2">Login</a>
                <a href="register.php" class="btn btn-primary btn-sm">Sign Up</a>
            </div>
        </div>
    </nav>
<?php endif; ?>

<div class="gallery-container">
    <div class="gallery-header <?= !$is_logged_in ? 'public' : '' ?>">
        <h1 class="gallery-title">
            <span class="icon">
                <i class="bi bi-images"></i>
            </span>
            Transformation Gallery
        </h1>
        <p class="gallery-subtitle">Inspiring success stories from our fitness community</p>
    </div>

    <?php if ($result && mysqli_num_rows($result) > 0): ?>
        <?php 
        $total_transformations = mysqli_num_rows($result);
        $transformations = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $transformations[] = $row;
        }
        ?>
        
        <!-- Gallery Stats -->
        <div class="gallery-stats">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="bi bi-images"></i>
                </div>
                <div class="stat-value" data-count="<?= $total_transformations ?>"><?= $total_transformations ?></div>
                <div class="stat-label">Transformations</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="bi bi-people"></i>
                </div>
                <div class="stat-value" data-count="<?= count(array_unique(array_column($transformations, 'user_id'))) ?>"><?= count(array_unique(array_column($transformations, 'user_id'))) ?></div>
                <div class="stat-label">Success Stories</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="bi bi-calendar-event"></i>
                </div>
                <div class="stat-value" data-count="<?= round(array_sum(array_column($transformations, 'days')) / count($transformations)) ?>"><?= round(array_sum(array_column($transformations, 'days')) / count($transformations)) ?></div>
                <div class="stat-label">Average Days</div>
            </div>
        </div>

        <!-- Search Section -->
        <div class="search-filter-section">
            <div class="input-group">
                <span class="input-group-text bg-light border-end-0">
                    <i class="bi bi-search"></i>
                </span>
                <input type="text" class="search-input form-control border-start-0" 
                       placeholder="Search transformations by name..." id="transformationSearch">
            </div>
        </div>

        <!-- Gallery Grid -->
        <div class="gallery-grid" id="galleryGrid">
            <?php foreach ($transformations as $index => $transformation): ?>
                <div class="transformation-card" 
                     data-name="<?= htmlspecialchars($transformation['name']) ?>"
                     onclick="openModal('<?= htmlspecialchars($transformation['image_path']); ?>')">
                    <div class="card-image-container">
                        <img src="<?= htmlspecialchars($transformation['image_path']); ?>" 
                             alt="Transformation by <?= htmlspecialchars($transformation['name']); ?>"
                             class="transformation-image"
                             loading="lazy"
                             onerror="this.src='assets/no-image.jpg'">
                        <div class="image-overlay">
                            <i class="bi bi-eye"></i>
                            View Full Size
                        </div>
                    </div>
                    <div class="card-content">
                        <div class="user-info">
                            <div class="user-name">
                                <i class="bi bi-person-circle"></i>
                                <?= htmlspecialchars($transformation['name']); ?>
                            </div>
                            <div class="transformation-days">
                                <i class="bi bi-star-fill"></i>
                                <?= $transformation['days']; ?> Days
                            </div>
                        </div>
                        <div class="uploaded-date">
                            <i class="bi bi-calendar-event"></i>
                            <?= date('M j, Y', strtotime($transformation['uploaded_at'])) ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="no-transformations">
            <div class="icon">
                <i class="bi bi-images"></i>
            </div>
            <h3>No Transformations Yet</h3>
            <p>Be the first to share your amazing transformation journey with our community!</p>
        </div>
    <?php endif; ?>
</div>

<?php if (!$is_logged_in): ?>
</div>
<?php endif; ?>

<!-- Transformation Modal -->
<div id="transformationModal" class="transformation-modal" onclick="closeModal()">
    <button class="modal-close" onclick="closeModal()" aria-label="Close">
        <i class="bi bi-x"></i>
    </button>
    <img id="modalImage" src="" alt="Transformation">
</div>

<script>
// Modal functionality
function openModal(imageSrc) {
    const modal = document.getElementById('transformationModal');
    const modalImg = document.getElementById('modalImage');
    modal.style.display = 'flex';
    modalImg.src = imageSrc;
    document.body.style.overflow = 'hidden';
    
    event.stopPropagation();
}

function closeModal() {
    const modal = document.getElementById('transformationModal');
    modal.style.display = 'none';
    document.body.style.overflow = 'auto';
}

document.addEventListener('DOMContentLoaded', function() {
    // Search functionality
    const searchInput = document.getElementById('transformationSearch');
    const galleryGrid = document.getElementById('galleryGrid');
    
    if (searchInput && galleryGrid) {
        searchInput.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const cards = galleryGrid.querySelectorAll('.transformation-card');
            
            cards.forEach(card => {
                const name = card.dataset.name.toLowerCase();
                if (name.includes(searchTerm)) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        });
    }
    
    // Animate stats counter
    const statValues = document.querySelectorAll('.stat-value[data-count]');
    statValues.forEach(stat => {
        const finalValue = parseInt(stat.dataset.count);
        if (!isNaN(finalValue) && finalValue > 0) {
            let current = 0;
            const increment = Math.max(1, Math.ceil(finalValue / 30));
            const timer = setInterval(() => {
                current += increment;
                if (current >= finalValue) {
                    current = finalValue;
                    clearInterval(timer);
                }
                stat.textContent = current;
            }, 50);
        }
    });
    
    // Keyboard navigation
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeModal();
        }
    });
    
    // Image lazy loading with intersection observer
    const images = document.querySelectorAll('img[loading="lazy"]');
    const imageObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const img = entry.target;
                observer.unobserve(img);
            }
        });
    });
    
    images.forEach(img => imageObserver.observe(img));
});
</script>

<?php
$page_content = ob_get_clean();

// Include appropriate layout
if ($is_logged_in) {
    if ($role === "admin") {
        include("adminlayout.php");
    } else {
        include("layout.php");
    }
} else {
    // For non-logged in users
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <title><?= $page_title ?></title>
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    </head>
    <body>
        <?= $page_content ?>
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    </body>
    </html>
    <?php
}
?>