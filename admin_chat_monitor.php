<?php 
$required_role = 'admin'; 
include("session_protect.php"); 
include("db.php");  

if (!isset($_SESSION['admin_id'])) {     
    header("Location: adminlogin.php");     
    exit(); 
}  

// Fetch recent messages with pagination
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

$query = "     
    SELECT          
        m.id,         
        u1.name AS sender_name,         
        u2.name AS receiver_name,         
        m.message,
        m.file_path,         
        m.sent_at     
    FROM messages m     
    JOIN users u1 ON m.sender_id = u1.id     
    JOIN users u2 ON m.receiver_id = u2.id     
    ORDER BY m.sent_at DESC 
    LIMIT $limit OFFSET $offset";  

$result = mysqli_query($conn, $query);

// Get total count for pagination
$total_query = "SELECT COUNT(*) as total FROM messages";
$total_result = mysqli_query($conn, $total_query);
$total_messages = mysqli_fetch_assoc($total_result)['total'];
$total_pages = ceil($total_messages / $limit);

// Get statistics
$today_messages = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM messages WHERE DATE(sent_at) = CURDATE()"));
$unique_users = mysqli_num_rows(mysqli_query($conn, "SELECT DISTINCT sender_id FROM messages UNION SELECT DISTINCT receiver_id FROM messages"));

// Set page title for layout
$page_title = "Admin Chat Monitor - FitTrack";

// Page content
ob_start();
?>

<style>
/* Enhanced Chat Monitor Styles - Clean Design */
.chat-monitor-container {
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

.stat-icon.messages { background: linear-gradient(135deg, #3b82f6, #1d4ed8); }
.stat-icon.today { background: linear-gradient(135deg, #10b981, #047857); }
.stat-icon.users { background: linear-gradient(135deg, #8b5cf6, #7c3aed); }

.stat-number {
    font-size: 2.5rem;
    font-weight: 800;
    margin-bottom: 0.5rem;
}

.stat-number.messages { color: #3b82f6; }
.stat-number.today { color: #10b981; }
.stat-number.users { color: #8b5cf6; }

.stat-label {
    color: #64748b;
    font-weight: 600;
    text-transform: uppercase;
    font-size: 0.8rem;
    letter-spacing: 0.05em;
}

/* Controls Section */
.controls-section {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 1.5rem;
    margin-bottom: 2rem;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.refresh-btn {
    background: linear-gradient(135deg, #10b981, #047857);
    border: none;
    color: #fff;
    padding: 0.75rem 1.5rem;
    border-radius: 8px;
    font-weight: 600;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.refresh-btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
    color: #fff;
}

.auto-refresh-btn {
    background: linear-gradient(135deg, #f59e0b, #d97706);
    border: none;
    color: #fff;
    padding: 0.75rem 1.5rem;
    border-radius: 8px;
    font-weight: 600;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.auto-refresh-btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(245, 158, 11, 0.3);
    color: #fff;
}

.auto-refresh-btn.active {
    background: linear-gradient(135deg, #ef4444, #dc2626);
}

/* Messages Table */
.messages-table-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 1.5rem;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.section-title {
    font-size: 1.5rem;
    font-weight: 700;
    color: #1e293b;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 1.5rem;
}

.section-title i {
    color: #3b82f6;
}

.table-container {
    max-height: 600px;
    overflow-y: auto;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
}

.table {
    margin: 0;
}

.table th {
    background: linear-gradient(135deg, #1e293b, #334155);
    color: #fff;
    font-weight: 600;
    padding: 1rem;
    border: none;
    position: sticky;
    top: 0;
    z-index: 10;
    font-size: 0.9rem;
}

.table td {
    padding: 1rem;
    vertical-align: middle;
    border-color: #f1f5f9;
    color: #374151;
}

.table-hover tbody tr:hover {
    background-color: #f8fafc;
}

/* Message Styling */
.message-cell {
    max-width: 300px;
    word-wrap: break-word;
    white-space: pre-wrap;
    background: #f8fafc;
    padding: 1rem;
    border-radius: 8px;
    font-size: 0.9rem;
    line-height: 1.5;
    border-left: 4px solid #3b82f6;
    position: relative;
}

.message-cell.long {
    max-height: 100px;
    overflow: hidden;
    position: relative;
}

.message-cell.long::after {
    content: '...';
    position: absolute;
    bottom: 1rem;
    right: 1rem;
    background: #f8fafc;
    padding-left: 1rem;
    color: #64748b;
    font-weight: 600;
}

.message-expand {
    background: none;
    border: none;
    color: #3b82f6;
    font-size: 0.8rem;
    font-weight: 600;
    cursor: pointer;
    margin-top: 0.5rem;
}

.message-expand:hover {
    color: #1d4ed8;
}

/* Image Styling */
.message-image-container {
    margin-top: 0.75rem;
    position: relative;
}

.message-image {
    max-width: 250px;
    max-height: 200px;
    border-radius: 8px;
    border: 2px solid #e2e8f0;
    cursor: pointer;
    transition: all 0.3s ease;
    display: block;
}

.message-image:hover {
    border-color: #3b82f6;
    transform: scale(1.02);
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}

.image-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    background: linear-gradient(135deg, #8b5cf6, #7c3aed);
    color: #fff;
    padding: 0.5rem 1rem;
    border-radius: 8px;
    font-size: 0.85rem;
    font-weight: 600;
    margin-top: 0.5rem;
}

/* Image Modal */
.image-modal {
    display: none;
    position: fixed;
    z-index: 9999;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.9);
    animation: fadeIn 0.3s ease;
}

.image-modal.active {
    display: flex;
    align-items: center;
    justify-content: center;
}

.image-modal-content {
    max-width: 90%;
    max-height: 90%;
    border-radius: 8px;
    box-shadow: 0 8px 32px rgba(0,0,0,0.3);
}

.image-modal-close {
    position: absolute;
    top: 20px;
    right: 35px;
    color: #fff;
    font-size: 40px;
    font-weight: bold;
    cursor: pointer;
    transition: 0.3s;
    background: rgba(0,0,0,0.5);
    width: 50px;
    height: 50px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    line-height: 1;
}

.image-modal-close:hover {
    background: rgba(0,0,0,0.8);
    transform: rotate(90deg);
}

/* User Badges */
.user-badge {
    background: linear-gradient(135deg, #3b82f6, #1d4ed8);
    color: #fff;
    padding: 0.5rem 1rem;
    border-radius: 20px;
    font-size: 0.85rem;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}

.user-badge.receiver {
    background: linear-gradient(135deg, #10b981, #047857);
}

.id-badge {
    background: #6b7280;
    color: #fff;
    padding: 0.25rem 0.75rem;
    border-radius: 15px;
    font-size: 0.8rem;
    font-weight: 600;
}

.time-badge {
    background: #f1f5f9;
    color: #64748b;
    padding: 0.5rem 1rem;
    border-radius: 8px;
    font-size: 0.85rem;
    font-weight: 500;
    text-align: center;
}

/* Pagination */
.pagination-section {
    margin-top: 2rem;
    display: flex;
    justify-content: center;
}

.pagination .page-link {
    border: 1px solid #e2e8f0;
    color: #64748b;
    padding: 0.5rem 0.75rem;
    margin: 0 2px;
    border-radius: 6px;
    transition: all 0.3s ease;
}

.pagination .page-link:hover {
    background: #f8fafc;
    border-color: #3b82f6;
    color: #3b82f6;
}

.pagination .page-item.active .page-link {
    background: #3b82f6;
    border-color: #3b82f6;
    color: #fff;
}

/* Empty State */
.no-messages {
    text-align: center;
    padding: 4rem 2rem;
    color: #64748b;
}

.no-messages i {
    font-size: 4rem;
    margin-bottom: 1rem;
    opacity: 0.5;
    color: #94a3b8;
}

.no-messages h3 {
    margin-bottom: 0.5rem;
    color: #374151;
    font-weight: 600;
}

/* Scrollbar Styling */
.table-container::-webkit-scrollbar {
    width: 8px;
}

.table-container::-webkit-scrollbar-track {
    background: #f1f5f9;
    border-radius: 4px;
}

.table-container::-webkit-scrollbar-thumb {
    background: #3b82f6;
    border-radius: 4px;
}

.table-container::-webkit-scrollbar-thumb:hover {
    background: #1d4ed8;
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
    
    .messages-table-card {
        padding: 1rem;
    }
    
    .table-container {
        max-height: 400px;
    }
    
    .table {
        font-size: 0.85rem;
    }
    
    .table th,
    .table td {
        padding: 0.75rem 0.5rem;
    }
    
    .message-cell {
        max-width: 200px;
        font-size: 0.8rem;
    }
    
    .message-image {
        max-width: 150px;
        max-height: 120px;
    }
    
    .controls-section .row > div {
        margin-bottom: 1rem;
    }
}

@media (max-width: 576px) {
    .stat-card .card-body {
        padding: 1rem;
    }
    
    .stat-number {
        font-size: 2rem;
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

@keyframes fadeIn {
    from {
        opacity: 0;
    }
    to {
        opacity: 1;
    }
}

.stat-card,
.messages-table-card {
    animation: fadeInUp 0.6s ease forwards;
}
</style>

<div class="chat-monitor-container">
    <!-- Header Section -->
    <div class="page-header">
        <h1>
            <i class="bi bi-chat-dots-fill"></i>
            Chat Monitor
        </h1>
        <p class="page-subtitle">Monitor and review all conversations between users and coaches</p>
    </div>

    <!-- Statistics Cards -->
    <div class="stats-section">
        <div class="row g-4">
            <div class="col-lg-4 col-md-6">
                <div class="card stat-card h-100">
                    <div class="card-body">
                        <div class="stat-icon messages">
                            <i class="bi bi-chat-text"></i>
                        </div>
                        <div class="stat-number messages"><?= $total_messages ?></div>
                        <div class="stat-label">Total Messages</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 col-md-6">
                <div class="card stat-card h-100">
                    <div class="card-body">
                        <div class="stat-icon today">
                            <i class="bi bi-calendar-day"></i>
                        </div>
                        <div class="stat-number today"><?= $today_messages ?></div>
                        <div class="stat-label">Today's Messages</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 col-md-6">
                <div class="card stat-card h-100">
                    <div class="card-body">
                        <div class="stat-icon users">
                            <i class="bi bi-people"></i>
                        </div>
                        <div class="stat-number users"><?= $unique_users ?></div>
                        <div class="stat-label">Active Users</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Controls Section -->
    <div class="controls-section">
        <div class="row align-items-center">
            <div class="col-md-6">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-sliders text-primary"></i>
                    <strong>Monitor Controls</strong>
                </div>
            </div>
            <div class="col-md-6 text-md-end">
                <div class="d-flex gap-2 justify-content-md-end">
                    <button class="refresh-btn" onclick="location.reload();">
                        <i class="bi bi-arrow-clockwise"></i>
                        Refresh
                    </button>
                    
                </div>
            </div>
        </div>
    </div>

    <!-- Messages Table -->
    <div class="messages-table-card">
        <h3 class="section-title">
            <i class="bi bi-envelope-open"></i>
            Recent Messages
        </h3>

        <?php if (mysqli_num_rows($result) > 0): ?>
            <div class="table-container">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th><i class="bi bi-hash me-1"></i>ID</th>
                            <th><i class="bi bi-send me-1"></i>Sender</th>
                            <th><i class="bi bi-inbox me-1"></i>Receiver</th>
                            <th><i class="bi bi-chat-quote me-1"></i>Message</th>
                            <th><i class="bi bi-clock me-1"></i>Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td>
                                    <span class="id-badge">#<?= $row['id']; ?></span>
                                </td>
                                <td>
                                    <div class="user-badge">
                                        <i class="bi bi-person"></i>
                                        <?= htmlspecialchars($row['sender_name']); ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="user-badge receiver">
                                        <i class="bi bi-person-check"></i>
                                        <?= htmlspecialchars($row['receiver_name']); ?>
                                    </div>
                                </td>
                                <td>
                                    <?php 
                                    $message = htmlspecialchars($row['message']);
                                    $isLong = strlen($message) > 100;
                                    $hasImage = !empty($row['file_path']);
                                    ?>
                                    
                                    <?php if (!empty($message)): ?>
                                        <div class="message-cell <?= $isLong ? 'long' : '' ?>" id="message-<?= $row['id'] ?>">
                                            <?= nl2br($message); ?>
                                        </div>
                                        <?php if ($isLong): ?>
                                            <button class="message-expand" onclick="toggleMessage(<?= $row['id'] ?>)">
                                                Show more
                                            </button>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                    
                                    <?php if ($hasImage): ?>
                                        <div class="message-image-container">
                                            <img src="<?= htmlspecialchars($row['file_path']); ?>" 
                                                 alt="Shared image" 
                                                 class="message-image"
                                                 onclick="openImageModal('<?= htmlspecialchars($row['file_path']); ?>')">
                                            <div class="image-badge">
                                                <i class="bi bi-image"></i>
                                                Image Attachment
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if (empty($message) && !$hasImage): ?>
                                        <span class="text-muted"><i>No content</i></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="time-badge">
                                        <?= date("M j, Y", strtotime($row['sent_at'])); ?><br>
                                        <small><?= date("h:i A", strtotime($row['sent_at'])); ?></small>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <div class="pagination-section">
                    <nav aria-label="Messages pagination">
                        <ul class="pagination">
                            <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?= $page - 1 ?>">
                                        <i class="bi bi-chevron-left"></i>
                                    </a>
                                </li>
                            <?php endif; ?>
                            
                            <?php
                            $start = max(1, $page - 2);
                            $end = min($total_pages, $page + 2);
                            
                            for ($i = $start; $i <= $end; $i++):
                            ?>
                                <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                    <a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a>
                                </li>
                            <?php endfor; ?>
                            
                            <?php if ($page < $total_pages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?= $page + 1 ?>">
                                        <i class="bi bi-chevron-right"></i>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="no-messages">
                <i class="bi bi-chat-x"></i>
                <h3>No Messages Found</h3>
                <p>There are no chat messages to display. Messages will appear here as users and coaches communicate.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Image Modal -->
<div id="imageModal" class="image-modal" onclick="closeImageModal()">
    <span class="image-modal-close" onclick="closeImageModal()">&times;</span>
    <img class="image-modal-content" id="modalImage">
</div>

<script>
let autoRefresh = false;
let refreshInterval;

function toggleAutoRefresh() {
    const btn = document.getElementById('autoRefreshBtn');
    autoRefresh = !autoRefresh;
    
    if (autoRefresh) {
        refreshInterval = setInterval(() => {
            location.reload();
        }, 30000); // 30 seconds
        
        btn.innerHTML = '<i class="bi bi-pause-fill"></i> Auto-Refresh ON';
        btn.classList.add('active');
    } else {
        clearInterval(refreshInterval);
        btn.innerHTML = '<i class="bi bi-play-fill"></i> Auto-Refresh';
        btn.classList.remove('active');
    }
}

function toggleMessage(id) {
    const messageEl = document.getElementById(`message-${id}`);
    const btn = messageEl.nextElementSibling;
    
    if (messageEl.classList.contains('long')) {
        messageEl.classList.remove('long');
        btn.textContent = 'Show less';
    } else {
        messageEl.classList.add('long');
        btn.textContent = 'Show more';
    }
}

function openImageModal(imageSrc) {
    const modal = document.getElementById('imageModal');
    const modalImg = document.getElementById('modalImage');
    modal.classList.add('active');
    modalImg.src = imageSrc;
}

function closeImageModal() {
    const modal = document.getElementById('imageModal');
    modal.classList.remove('active');
}

// Close modal on ESC key
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        closeImageModal();
    }
});

// Auto-hide alerts and smooth scrolling
document.addEventListener('DOMContentLoaded', function() {
    const tableContainer = document.querySelector('.table-container');
    if (tableContainer) {
        tableContainer.style.scrollBehavior = 'smooth';
    }
});
</script>

<?php
$page_content = ob_get_clean();

// Include the admin layout
include("adminlayout.php");
?>