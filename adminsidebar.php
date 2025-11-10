<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');

.sidebar {
    position: fixed;
    top: 56px;
    left: 0;
    width: 260px;
    height: calc(100vh - 56px);
    background: linear-gradient(180deg, #1e293b 0%, #0f172a 100%);
    z-index: 1040;
    padding-top: 0;
    margin-top: 0;
    overflow-y: auto;
    box-shadow: 4px 0 24px rgba(0, 0, 0, 0.15);
    border-right: 1px solid rgba(255, 255, 255, 0.1);
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
}

/* Custom scrollbar */
.sidebar::-webkit-scrollbar {
    width: 6px;
}

.sidebar::-webkit-scrollbar-track {
    background: rgba(255, 255, 255, 0.05);
    border-radius: 3px;
}

.sidebar::-webkit-scrollbar-thumb {
    background: linear-gradient(180deg, #6366f1, #8b5cf6);
    border-radius: 3px;
}

.sidebar::-webkit-scrollbar-thumb:hover {
    background: linear-gradient(180deg, #4f46e5, #7c3aed);
}

/* Admin Panel Header */
.admin-panel-header {
    background: linear-gradient(135deg, #6366f1, #8b5cf6);
    margin: 0;
    padding: 1.5rem 1rem;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    position: relative;
    overflow: hidden;
}

.admin-panel-header::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(45deg, transparent, rgba(255, 255, 255, 0.1), transparent);
    animation: shimmer 3s infinite;
}

@keyframes shimmer {
    0% { transform: translateX(-100%); }
    100% { transform: translateX(100%); }
}

.admin-panel-title {
    color: #ffffff;
    font-family: 'Inter', sans-serif;
    font-weight: 700;
    font-size: 1.1rem;
    letter-spacing: 0.02em;
    margin: 0;
    text-align: center;
    position: relative;
    z-index: 2;
    text-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
}

.admin-panel-subtitle {
    color: rgba(255, 255, 255, 0.8);
    font-size: 0.75rem;
    text-align: center;
    margin-top: 0.25rem;
    position: relative;
    z-index: 2;
}

/* Navigation Links */
.sidebar .nav-link {
    color: #cbd5e1;
    border-radius: 8px;
    margin: 0.25rem 0.75rem;
    padding: 0.875rem 1rem;
    font-weight: 500;
    font-size: 0.9rem;
    letter-spacing: 0.01em;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
    background: transparent;
    border: 1px solid transparent;
}

.sidebar .nav-link::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.1), transparent);
    transition: left 0.5s;
}

.sidebar .nav-link:hover::before {
    left: 100%;
}

.sidebar .nav-link i {
    width: 20px;
    margin-right: 0.75rem;
    font-size: 1rem;
    transition: all 0.3s ease;
}

.sidebar .nav-link:hover,
.sidebar .nav-link:focus {
    background: linear-gradient(135deg, rgba(99, 102, 241, 0.2), rgba(139, 92, 246, 0.2));
    color: #ffffff !important;
    transform: translateX(4px);
    border: 1px solid rgba(99, 102, 241, 0.3);
    box-shadow: 0 4px 16px rgba(99, 102, 241, 0.2);
    text-decoration: none;
}

.sidebar .nav-link:hover i {
    color: #a78bfa;
    transform: scale(1.1);
}

.sidebar .nav-link.active {
    background: linear-gradient(135deg, #6366f1, #8b5cf6);
    color: #ffffff !important;
    font-weight: 600;
    border: 1px solid rgba(255, 255, 255, 0.2);
    box-shadow: 0 8px 24px rgba(99, 102, 241, 0.4);
    transform: translateX(6px);
    position: relative;
}

.sidebar .nav-link.active::after {
    content: '';
    position: absolute;
    left: -1px;
    top: 50%;
    transform: translateY(-50%);
    width: 4px;
    height: 24px;
    background: #ffffff;
    border-radius: 0 4px 4px 0;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
}

.sidebar .nav-link.active i {
    color: #ffffff;
    text-shadow: 0 0 8px rgba(255, 255, 255, 0.5);
}

/* Dropdown toggles */
.sidebar .nav-link[data-bs-toggle="collapse"] {
    position: relative;
}

.sidebar .nav-link[data-bs-toggle="collapse"]::after {
    content: '\f107';
    font-family: 'Font Awesome 6 Free';
    font-weight: 900;
    position: absolute;
    right: 1rem;
    top: 50%;
    transform: translateY(-50%);
    transition: transform 0.3s ease;
    color: #94a3b8;
}

.sidebar .nav-link[data-bs-toggle="collapse"]:not(.collapsed)::after {
    transform: translateY(-50%) rotate(180deg);
    color: #a78bfa;
}

.sidebar .nav-link[data-bs-toggle="collapse"]:hover::after {
    color: #a78bfa;
}

/* Collapse content */
.sidebar .collapse {
    background: rgba(15, 23, 42, 0.6);
    border-radius: 8px;
    margin: 0 0.75rem 0.5rem;
    border: 1px solid rgba(255, 255, 255, 0.05);
}

.sidebar .collapse .nav-link {
    padding: 0.75rem 1rem 0.75rem 2.5rem;
    margin: 0.25rem 0.5rem;
    font-size: 0.85rem;
    color: #94a3b8;
    background: transparent;
    position: relative;
}

.sidebar .collapse .nav-link::before {
    content: '';
    position: absolute;
    left: 1.5rem;
    top: 50%;
    transform: translateY(-50%);
    width: 6px;
    height: 6px;
    background: #475569;
    border-radius: 50%;
    transition: all 0.3s ease;
}

.sidebar .collapse .nav-link:hover::before,
.sidebar .collapse .nav-link.active::before {
    background: #a78bfa;
    box-shadow: 0 0 8px rgba(167, 139, 250, 0.6);
    transform: translateY(-50%) scale(1.2);
}

.sidebar .collapse .nav-link:hover {
    color: #e2e8f0;
    background: rgba(99, 102, 241, 0.1);
    transform: translateX(8px);
}

.sidebar .collapse .nav-link.active {
    color: #a78bfa;
    background: rgba(99, 102, 241, 0.2);
    font-weight: 600;
    transform: translateX(8px);
}

/* Section dividers */
.sidebar hr {
    border: none;
    height: 1px;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
    margin: 1rem 1.5rem;
}

/* Logout button special styling */
.sidebar .nav-link.text-danger {
    background: linear-gradient(135deg, rgba(239, 68, 68, 0.1), rgba(220, 38, 38, 0.1));
    border: 1px solid rgba(239, 68, 68, 0.2);
    color: #fca5a5 !important;
    margin-top: 1.5rem;
    font-weight: 600;
}

.sidebar .nav-link.text-danger:hover {
    background: linear-gradient(135deg, #ef4444, #dc2626);
    color: #ffffff !important;
    border: 1px solid rgba(239, 68, 68, 0.4);
    box-shadow: 0 4px 16px rgba(239, 68, 68, 0.3);
}

.sidebar .nav-link.text-danger:hover i {
    color: #ffffff;
    transform: scale(1.1) rotate(10deg);
}

/* Admin badge */
.admin-badge {
    display: inline-block;
    background: linear-gradient(135deg, #10b981, #059669);
    color: #ffffff;
    padding: 0.25rem 0.75rem;
    border-radius: 50px;
    font-size: 0.7rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    margin-top: 0.5rem;
    box-shadow: 0 2px 8px rgba(16, 185, 129, 0.3);
}

/* Notification dots */
.notification-dot {
    position: absolute;
    top: 0.5rem;
    right: 0.5rem;
    width: 8px;
    height: 8px;
    background: #ef4444;
    border-radius: 50%;
    border: 2px solid #1e293b;
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0% {
        box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7);
    }
    70% {
        box-shadow: 0 0 0 6px rgba(239, 68, 68, 0);
    }
    100% {
        box-shadow: 0 0 0 0 rgba(239, 68, 68, 0);
    }
}

/* Responsive design */
@media (max-width: 768px) {
    .sidebar {
        width: 100%;
        transform: translateX(-100%);
        transition: transform 0.3s ease-in-out;
    }
    
    .sidebar.show {
        transform: translateX(0);
    }
}

/* Loading state for nav items */
.nav-link.loading {
    pointer-events: none;
    opacity: 0.6;
}

.nav-link.loading::after {
    content: '';
    position: absolute;
    right: 1rem;
    top: 50%;
    transform: translateY(-50%);
    width: 16px;
    height: 16px;
    border: 2px solid transparent;
    border-top: 2px solid currentColor;
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: translateY(-50%) rotate(0deg); }
    100% { transform: translateY(-50%) rotate(360deg); }
}
</style>

<nav id="sidebarMenu" class="sidebar">
    <div class="admin-panel-header">
        <h6 class="admin-panel-title">
            <i class="fas fa-shield-alt"></i> Admin Control
        </h6>
        <div class="admin-panel-subtitle">Management Portal</div>
        <div class="admin-badge">ADMINISTRATOR</div>
    </div>

    <ul class="nav flex-column">
        <!-- 🏠 Dashboard -->
        <li class="nav-item">
            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'admindashboard.php' ? 'active' : '' ?>" 
               href="admindashboard.php">
                <i class="fas fa-tachometer-alt"></i>
                Dashboard
            </a>
        </li>

        <hr>

        <!-- 👤 User Management -->
        <li class="nav-item">
            <a class="nav-link d-flex justify-content-between align-items-center" 
               data-bs-toggle="collapse" 
               href="#userDetails" 
               role="button" 
               aria-expanded="false" 
               aria-controls="userDetails">
                <span><i class="fas fa-users"></i> User Management</span>
            </a>
            <div class="collapse" id="userDetails">
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'view_user_profiles.php' ? 'active' : '' ?>" 
                           href="view_user_profiles.php">
                            <i class="fas fa-user-circle"></i> View User Profiles
                        </a>
                    </li>
                </ul>
            </div>
        </li>

        <!-- 🧑‍🏫 Coach Management -->
        <li class="nav-item">
            <a class="nav-link d-flex justify-content-between align-items-center" 
               data-bs-toggle="collapse" 
               href="#coachManagement" 
               role="button" 
               aria-expanded="false" 
               aria-controls="coachManagement">
                <span><i class="fas fa-user-tie"></i> Coach Management</span>
                <span class="notification-dot" title="New applications pending"></span>
            </a>
            <div class="collapse" id="coachManagement">
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'admin_coach_applications.php' ? 'active' : '' ?>" 
                           href="admin_coach_applications.php">
                            <i class="fas fa-clipboard-check"></i> Coach Applications
                        </a>
                    </li>
                </ul>
            </div>
        </li>

        <!-- 🔁 Transformations -->
        <li class="nav-item">
            <a class="nav-link d-flex justify-content-between align-items-center" 
               data-bs-toggle="collapse" 
               href="#transformations" 
               role="button" 
               aria-expanded="false" 
               aria-controls="transformations">
                <span><i class="fas fa-images"></i> Transformations</span>
            </a>
            <div class="collapse" id="transformations">
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'approve_transformation.php' ? 'active' : '' ?>" 
                           href="approve_transformation.php">
                            <i class="fas fa-check-circle"></i> Approve Submissions
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'gallery.php' ? 'active' : '' ?>" 
                           href="gallery.php">
                            <i class="fas fa-photo-video"></i> Gallery Management
                        </a>
                    </li>
                </ul>
            </div>
        </li>

        <!-- 💬 Communication -->
        <li class="nav-item">
            <a class="nav-link d-flex justify-content-between align-items-center" 
               data-bs-toggle="collapse" 
               href="#communication" 
               role="button" 
               aria-expanded="false" 
               aria-controls="communication">
                <span><i class="fas fa-comments"></i> Communication</span>
            </a>
            <div class="collapse" id="communication">
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'admin_chat_monitor.php' ? 'active' : '' ?>" 
                           href="admin_chat_monitor.php">
                            <i class="fas fa-eye"></i> Chat Monitor
                        </a>
                    </li>
                </ul>
            </div>
        </li>

        <!-- 💰 Payments -->
        <li class="nav-item">
            <a class="nav-link d-flex justify-content-between align-items-center" 
               data-bs-toggle="collapse" 
               href="#payments" 
               role="button" 
               aria-expanded="false" 
               aria-controls="payments">
                <span><i class="fas fa-credit-card"></i> Payments</span>
                <span class="notification-dot" title="Pending verifications"></span>
            </a>
            <div class="collapse" id="payments">
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'admin_pending_payments.php' ? 'active' : '' ?>" 
                           href="admin_pending_payments.php">
                            <i class="fas fa-clock"></i> Pending Verifications
                        </a>
                    </li>
                </ul>
            </div>
        </li>

        <hr>

        <!-- ⚙️ Admin Settings -->
        <li class="nav-item">
            <a class="nav-link d-flex justify-content-between align-items-center" 
               data-bs-toggle="collapse" 
               href="#adminAccount" 
               role="button" 
               aria-expanded="false" 
               aria-controls="adminAccount">
                <span><i class="fas fa-cog"></i> Settings</span>
            </a>
            <div class="collapse" id="adminAccount">
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'adminprofile.php' ? 'active' : '' ?>" 
                           href="adminprofile.php">
                            <i class="fas fa-user-cog"></i> Profile & Settings
                        </a>
                    </li>
                </ul>
            </div>
        </li>

        <!-- 🚪 Logout -->
        <li class="nav-item">
            <a class="nav-link text-danger" 
               href="logout.php" 
               onclick="return confirm('Are you sure you want to logout?')">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </li>
    </ul>
</nav>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Auto-collapse other sections when opening a new one
    const collapseElements = document.querySelectorAll('.collapse');
    const toggleButtons = document.querySelectorAll('[data-bs-toggle="collapse"]');
    
    toggleButtons.forEach(button => {
        button.addEventListener('click', function() {
            const targetId = this.getAttribute('href').substring(1);
            
            collapseElements.forEach(collapse => {
                if (collapse.id !== targetId && collapse.classList.contains('show')) {
                    new bootstrap.Collapse(collapse, {toggle: false}).hide();
                }
            });
        });
    });
    
    // Add loading state to nav links
    const navLinks = document.querySelectorAll('.nav-link:not([data-bs-toggle="collapse"])');
    navLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            if (this.getAttribute('href') !== '#' && !this.classList.contains('text-danger')) {
                this.classList.add('loading');
                
                // Remove loading state after navigation (or timeout)
                setTimeout(() => {
                    this.classList.remove('loading');
                }, 2000);
            }
        });
    });
    
    // Smooth scroll for better UX
    document.querySelectorAll('.nav-link').forEach(link => {
        link.style.scrollBehavior = 'smooth';
    });
    
    // Auto-expand current section
    const currentPath = window.location.pathname.split('/').pop();
    const activeLink = document.querySelector(`.nav-link[href*="${currentPath}"]`);
    
    if (activeLink && activeLink.closest('.collapse')) {
        const parentCollapse = activeLink.closest('.collapse');
        new bootstrap.Collapse(parentCollapse, {show: true});
    }
});
</script>