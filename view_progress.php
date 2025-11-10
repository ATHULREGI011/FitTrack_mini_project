<?php
$allowed_roles = ['user', 'coach'];
include("session_protect.php");
include("db.php");

if (isset($_SESSION['coach_id'])) {
    if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
        die("❌ Invalid or missing user ID.");
    }
    $user_id = intval($_GET['id']);
    $user_result = mysqli_query($conn, "SELECT name FROM users WHERE id = $user_id");
    $user_name = ($user_result && mysqli_num_rows($user_result) > 0) ? mysqli_fetch_assoc($user_result)['name'] : 'User';
} elseif (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $user_name = $_SESSION['user_name'] ?? 'User';
} else {
    header("Location: login.php");
    exit();
}

$profile_res = mysqli_query($conn, "SELECT photo_path FROM user_profile WHERE user_id = $user_id");
$profile = mysqli_fetch_assoc($profile_res);
$photo_src = (!empty($profile['photo_path']) && file_exists($profile['photo_path'])) ? $profile['photo_path'] : 'assets/default.jpg';

$result = mysqli_query($conn, "SELECT * FROM progress_logs WHERE user_id = $user_id ORDER BY id DESC");

// Set page title for layout
$page_title = "View Progress - FitTrack";

// Additional CSS for this page
ob_start();
?>

<style>
/* VIEW PROGRESS ENHANCED STYLING TO MATCH DASHBOARD */
.progress-view-container {
    padding: 2rem;
    max-width: 100%;
    margin-top: 0; /* Ensure no top margin */
}

/* Ensure content starts right below header */
.main-content {
    padding-top: 0 !important;
    margin-top: 0 !important;
}

.progress-view-header {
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

.progress-view-header::before {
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
}

.progress-subtitle {
    color: #94a3b8;
    font-size: 1.1rem;
    font-weight: 500;
}

/* Table Container */
.progress-table-section {
    background: rgba(30, 30, 30, 0.7);
    border: 1px solid rgba(255, 165, 0, 0.2);
    border-radius: 20px;
    padding: 2.5rem;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
    backdrop-filter: blur(10px);
    position: relative;
    overflow: hidden;
}

.progress-table-section::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
}

/* Enhanced Table Styles */
.progress-table {
    width: 100%;
    background: transparent;
    border-radius: 15px;
    overflow: hidden;
    border-collapse: separate;
    border-spacing: 0;
    color: #e2e8f0;
    margin: 0;
}

.progress-table thead {
    background: linear-gradient(135deg, rgba(67, 233, 123, 0.3) 0%, rgba(56, 249, 215, 0.3) 100%);
    backdrop-filter: blur(10px);
}

.progress-table thead th {
    color: #e2e8f0;
    font-weight: 700;
    font-size: 0.9rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    padding: 1.5rem 1rem;
    border: none;
    background: none;
    text-align: center;
    position: sticky;
    top: 0;
    z-index: 10;
}

.progress-table tbody tr {
    background: rgba(255, 255, 255, 0.02);
    border-bottom: 1px solid rgba(255, 165, 0, 0.1);
    transition: all 0.3s ease;
}

.progress-table tbody tr:hover {
    background: rgba(255, 165, 0, 0.05);
    transform: scale(1.01);
    box-shadow: 0 5px 15px rgba(255, 165, 0, 0.1);
}

.progress-table tbody tr:nth-child(even) {
    background: rgba(255, 255, 255, 0.03);
}

.progress-table tbody tr:nth-child(even):hover {
    background: rgba(255, 165, 0, 0.08);
}

.progress-table td {
    padding: 1.5rem 1rem;
    color: #e2e8f0;
    font-weight: 500;
    border: none;
    vertical-align: middle;
    background: none;
    text-align: center;
}

/* Progress Image Styling */
.progress-image {
    border-radius: 12px;
    border: 2px solid rgba(67, 233, 123, 0.3);
    transition: all 0.3s ease;
    cursor: pointer;
}

.progress-image:hover {
    border-color: rgba(67, 233, 123, 0.6);
    transform: scale(1.1);
    box-shadow: 0 8px 25px rgba(67, 233, 123, 0.2);
}

/* Measurement Values */
.measurement-value {
    font-weight: 700;
    color: #43e97b;
    font-size: 1.1rem;
}

.measurement-unit {
    color: #94a3b8;
    font-size: 0.9rem;
    margin-left: 0.25rem;
}

/* Date Styling */
.progress-date {
    background: linear-gradient(135deg, rgba(79, 172, 254, 0.2) 0%, rgba(0, 242, 254, 0.2) 100%);
    border: 1px solid rgba(79, 172, 254, 0.3);
    color: #4facfe;
    padding: 0.5rem 1rem;
    border-radius: 20px;
    font-weight: 600;
    font-size: 0.9rem;
    display: inline-block;
}

/* Notes Styling */
.progress-notes {
    max-width: 200px;
    word-wrap: break-word;
    font-style: italic;
    color: #94a3b8;
    font-size: 0.9rem;
}

.progress-notes:not(:empty) {
    background: rgba(148, 163, 184, 0.1);
    padding: 0.5rem 0.75rem;
    border-radius: 8px;
    border: 1px solid rgba(148, 163, 184, 0.2);
}

/* Coach Comment Styling */
.coach-comment {
    max-width: 250px;
    word-wrap: break-word;
}

.coach-comment:not(:empty) {
    background: linear-gradient(135deg, rgba(255, 165, 0, 0.1) 0%, rgba(249, 168, 38, 0.1) 100%);
    border: 1px solid rgba(255, 165, 0, 0.2);
    color: #ffa500;
    padding: 0.75rem;
    border-radius: 12px;
    font-weight: 600;
}

.coach-comment.awaiting {
    background: rgba(148, 163, 184, 0.1);
    border: 1px solid rgba(148, 163, 184, 0.2);
    color: #94a3b8;
    font-style: italic;
    font-weight: normal;
}

/* No Data State */
.no-progress-data {
    text-align: center;
    padding: 4rem 2rem;
    color: #94a3b8;
    background: rgba(30, 30, 30, 0.7);
    border: 1px solid rgba(255, 165, 0, 0.2);
    border-radius: 20px;
    backdrop-filter: blur(10px);
}

.no-progress-data .icon {
    font-size: 4rem;
    margin-bottom: 1.5rem;
    display: block;
    opacity: 0.7;
}

.no-progress-data h3 {
    color: #e2e8f0;
    margin-bottom: 1rem;
    font-size: 1.5rem;
}

.no-progress-data p {
    margin-bottom: 2rem;
    font-size: 1.1rem;
}

.no-progress-data .btn-track {
    background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
    border: none;
    border-radius: 12px;
    padding: 1rem 2rem;
    font-weight: 700;
    color: white;
    text-decoration: none;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    transition: all 0.3s ease;
    display: inline-block;
}

.no-progress-data .btn-track:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 25px rgba(67, 233, 123, 0.3);
    color: white;
    text-decoration: none;
}

/* Image Modal */
.image-modal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.8);
    display: none;
    justify-content: center;
    align-items: center;
    z-index: 1000;
    backdrop-filter: blur(10px);
}

.image-modal img {
    max-width: 90%;
    max-height: 90%;
    border-radius: 15px;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
}

.image-modal .close-modal {
    position: absolute;
    top: 2rem;
    right: 2rem;
    background: rgba(255, 255, 255, 0.2);
    border: none;
    border-radius: 50%;
    width: 50px;
    height: 50px;
    font-size: 1.5rem;
    color: white;
    cursor: pointer;
    backdrop-filter: blur(10px);
    transition: all 0.3s ease;
}

.image-modal .close-modal:hover {
    background: rgba(255, 255, 255, 0.3);
    transform: scale(1.1);
}

/* Progress Statistics */
.progress-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.stat-card {
    background: rgba(15, 20, 26, 0.8);
    border: 1px solid rgba(255, 165, 0, 0.2);
    border-radius: 15px;
    padding: 1.5rem;
    text-align: center;
    transition: all 0.3s ease;
    backdrop-filter: blur(10px);
}

.stat-card:hover {
    border-color: rgba(255, 165, 0, 0.4);
    transform: translateY(-5px);
}

.stat-value {
    font-size: 2rem;
    font-weight: 800;
    color: #43e97b;
    margin-bottom: 0.5rem;
}

.stat-label {
    color: #94a3b8;
    font-size: 0.9rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

/* Responsive Design */
@media (max-width: 1200px) {
    .progress-table th,
    .progress-table td {
        padding: 1rem 0.5rem;
        font-size: 0.9rem;
    }
    
    .progress-notes,
    .coach-comment {
        max-width: 150px;
    }
}

@media (max-width: 992px) {
    .progress-view-container {
        padding: 1.5rem;
    }
    
    .progress-title {
        font-size: 2rem;
    }
    
    .progress-table-section {
        padding: 1.5rem;
    }
    
    .progress-stats {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 768px) {
    .progress-view-container {
        padding: 1rem;
    }
    
    .progress-view-header {
        padding: 1.5rem;
    }
    
    .progress-title {
        font-size: 1.8rem;
    }
    
    .progress-table {
        font-size: 0.8rem;
    }
    
    .progress-table th,
    .progress-table td {
        padding: 0.75rem 0.4rem;
    }
    
    .progress-stats {
        grid-template-columns: 1fr;
    }
    
    .progress-notes,
    .coach-comment {
        max-width: 120px;
        font-size: 0.8rem;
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

@keyframes slideIn {
    from {
        opacity: 0;
        transform: translateX(-20px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

.progress-table tbody tr {
    animation: slideIn 0.4s ease-out;
}

.progress-table tbody tr:nth-child(even) {
    animation-delay: 0.1s;
}

.progress-table-section {
    animation: fadeInUp 0.6s ease-out;
}

/* Table scroll styling */
.table-responsive::-webkit-scrollbar {
    height: 8px;
}

.table-responsive::-webkit-scrollbar-track {
    background: rgba(255, 255, 255, 0.1);
    border-radius: 4px;
}

.table-responsive::-webkit-scrollbar-thumb {
    background: linear-gradient(135deg, #e65c00 0%, #F9A826 100%);
    border-radius: 4px;
}

.table-responsive::-webkit-scrollbar-thumb:hover {
    background: linear-gradient(135deg, #F9A826 0%, #e65c00 100%);
}
</style>
<?php
$additional_head_content = ob_get_clean();

// Additional JS for this page
ob_start();
?>
<script>
// Enhanced progress view functionality
document.addEventListener('DOMContentLoaded', function() {
    // Image modal functionality
    const images = document.querySelectorAll('.progress-image');
    const modal = document.getElementById('imageModal');
    const modalImg = document.getElementById('modalImage');
    const closeModal = document.querySelector('.close-modal');
    
    images.forEach(img => {
        img.addEventListener('click', function() {
            modal.style.display = 'flex';
            modalImg.src = this.src;
            document.body.style.overflow = 'hidden';
        });
    });
    
    if (closeModal) {
        closeModal.addEventListener('click', function() {
            modal.style.display = 'none';
            document.body.style.overflow = 'auto';
        });
    }
    
    if (modal) {
        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                modal.style.display = 'none';
                document.body.style.overflow = 'auto';
            }
        });
    }
    
    // Add hover effects to table rows
    const tableRows = document.querySelectorAll('.progress-table tbody tr');
    tableRows.forEach(row => {
        row.addEventListener('mouseenter', function() {
            this.style.transform = 'scale(1.02)';
        });
        
        row.addEventListener('mouseleave', function() {
            this.style.transform = 'scale(1)';
        });
    });
    
    // Animate stat cards
    const statCards = document.querySelectorAll('.stat-card');
    statCards.forEach((card, index) => {
        card.style.animationDelay = `${index * 0.1}s`;
        card.style.animation = 'fadeInUp 0.6s ease-out both';
    });
    
    // Enhanced table scroll
    const tableContainer = document.querySelector('.table-responsive');
    if (tableContainer) {
        tableContainer.addEventListener('scroll', function() {
            const scrollPercentage = this.scrollLeft / (this.scrollWidth - this.clientWidth);
            const header = document.querySelector('.progress-table thead');
            if (header) {
                header.style.background = `linear-gradient(135deg, 
                    rgba(67, 233, 123, ${0.3 + scrollPercentage * 0.2}) 0%, 
                    rgba(56, 249, 215, ${0.3 + scrollPercentage * 0.2}) 100%)`;
            }
        });
    }
});

// Keyboard navigation for modal
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        const modal = document.getElementById('imageModal');
        if (modal && modal.style.display === 'flex') {
            modal.style.display = 'none';
            document.body.style.overflow = 'auto';
        }
    }
});
</script>
<?php
$additional_js_content = ob_get_clean();

// Page content
ob_start();
?>
<div class="progress-view-container">
    <div class="progress-view-header">
        <h1 class="progress-title">📋 <?php echo htmlspecialchars($user_name); ?>'s Progress History</h1>
        <p class="progress-subtitle">Track your fitness journey over time</p>
    </div>

    <?php if (mysqli_num_rows($result) > 0): ?>
        <?php 
        // Calculate some basic stats
        $total_entries = mysqli_num_rows($result);
        mysqli_data_seek($result, 0);
        $latest = mysqli_fetch_assoc($result);
        
        // Get the oldest entry by seeking to the last row
        mysqli_data_seek($result, $total_entries - 1);
        $oldest = mysqli_fetch_assoc($result);
        
        $weight_change = $latest['weight'] - $oldest['weight'];
        $waist_change = $latest['waist'] - $oldest['waist'];
        ?>
        
        <div class="progress-stats">
            <div class="stat-card">
                <div class="stat-value"><?php echo $total_entries; ?></div>
                <div class="stat-label">Total Entries</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo ($weight_change >= 0 ? '+' : '') . number_format($weight_change, 1); ?> kg</div>
                <div class="stat-label">Weight Change</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo ($waist_change >= 0 ? '+' : '') . number_format($waist_change, 1); ?> cm</div>
                <div class="stat-label">Waist Change</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $latest['weight']; ?> kg</div>
                <div class="stat-label">Current Weight</div>
            </div>
        </div>

        <div class="progress-table-section">
            <div class="table-responsive">
                <table class="progress-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Weight</th>
                            <th>Waist</th>
                            <th>Chest</th>
                            <th>Arms</th>
                            <th>Thighs</th>
                            <th>Image</th>
                            <th>Notes</th>
        
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        mysqli_data_seek($result, 0);
                        while ($row = mysqli_fetch_assoc($result)): 
                        ?>
                            <tr>
                                <td>
                                    <span class="progress-date">
                                        <?php echo date('d M Y', strtotime($row['log_date'] ?? $row['date'])); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="measurement-value"><?php echo $row['weight']; ?></span>
                                    <span class="measurement-unit">kg</span>
                                </td>
                                <td>
                                    <span class="measurement-value"><?php echo $row['waist']; ?></span>
                                    <span class="measurement-unit">cm</span>
                                </td>
                                <td>
                                    <span class="measurement-value"><?php echo $row['chest']; ?></span>
                                    <span class="measurement-unit">cm</span>
                                </td>
                                <td>
                                    <?php if ($row['arms']): ?>
                                        <span class="measurement-value"><?php echo $row['arms']; ?></span>
                                        <span class="measurement-unit">cm</span>
                                    <?php else: ?>
                                        <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($row['thighs']): ?>
                                        <span class="measurement-value"><?php echo $row['thighs']; ?></span>
                                        <span class="measurement-unit">cm</span>
                                    <?php else: ?>
                                        <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($row['image_path']) && file_exists($row['image_path'])): ?>
                                        <img src="<?php echo $row['image_path']; ?>" alt="Progress" width="80" height="80" class="progress-image">
                                    <?php else: ?>
                                        <span class="text-muted">No image</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="progress-notes">
                                        <?php echo !empty($row['notes']) ? htmlspecialchars($row['notes']) : ''; ?>
                                    </div>
                                </td>
                            
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php else: ?>
        <div class="no-progress-data">
            <span class="icon">📊</span>
            <h3>No Progress Data Yet</h3>
            <p>Start tracking your progress to see your fitness journey over time.</p>
            <a href="track_progress.php" class="btn-track">Track Your First Entry</a>
        </div>
    <?php endif; ?>
</div>

<!-- Image Modal -->
<div id="imageModal" class="image-modal">
    <button class="close-modal">&times;</button>
    <img id="modalImage" src="" alt="Progress Image">
</div>
<?php
$page_content = ob_get_clean();

// Include the layout
include("layout.php");
?>