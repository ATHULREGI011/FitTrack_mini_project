<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enhanced Coach Sidebar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>

<style>
    :root {
        --header-height: 70px; /* Same as in coacheader.php */
        --coach-primary: #1a365d;
        --coach-secondary: #2d5aa0;
        --coach-accent: #4fd1c7;
        --coach-gold: #f6ad55;
        --coach-dark: #0f1419;
        --coach-light: #e2e8f0;
        --coach-success: #48bb78;
        --coach-shadow: 0 10px 25px rgba(26, 54, 93, 0.15);
        --coach-glow: 0 0 20px rgba(79, 209, 199, 0.3);
    }

    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@500;600;700;800&display=swap');
    
    * {
        box-sizing: border-box;
    }
    
    body {
        margin: 0;
        padding: 0;
        background: #f8fafc;
        font-family: 'Inter', sans-serif;
    }
    
    .bg-coach {
        background: linear-gradient(135deg, var(--coach-primary) 0%, var(--coach-secondary) 50%, var(--coach-accent) 100%);
    }
    
    .sidebar {
        font-family: 'Inter', Arial, sans-serif;
        font-size: 0.95rem;
        letter-spacing: 0.01em;
        position: fixed;
        top: var(--header-height);
        left: 0;
        height: calc(100vh - var(--header-height));
        width: 16.666667%;
        min-width: 240px;
        max-width: 280px;
        background: linear-gradient(180deg, var(--coach-primary) 0%, var(--coach-secondary) 70%, var(--coach-accent) 100%);
        z-index: 1040;
        padding: 1.5rem 0;
        margin-top: 0;
        overflow-y: auto;
        box-shadow: var(--coach-shadow);
        border-right: 1px solid rgba(79, 209, 199, 0.1);
    }
    
    .sidebar::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: 
            radial-gradient(circle at 20% 30%, rgba(79, 209, 199, 0.1) 0%, transparent 50%),
            radial-gradient(circle at 80% 70%, rgba(246, 173, 85, 0.08) 0%, transparent 50%);
        pointer-events: none;
    }
    
    .sidebar .nav {
        position: relative;
        z-index: 1;
    }
    
    .coach-header {
        text-align: center;
        margin-bottom: 2rem;
        padding: 0 1.5rem;
    }
    
    .coach-title {
        background: linear-gradient(135deg, var(--coach-gold) 0%, #ffd700 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        font-family: 'Poppins', sans-serif;
        font-weight: 800;
        font-size: 1.1rem;
        letter-spacing: 0.05em;
        margin-bottom: 0.5rem;
        text-transform: uppercase;
        filter: drop-shadow(0 2px 4px rgba(246, 173, 85, 0.3));
    }
    
    .coach-subtitle {
        color: rgba(255, 255, 255, 0.8);
        font-size: 0.75rem;
        font-weight: 500;
        letter-spacing: 0.1em;
        text-transform: uppercase;
    }
    
    .coach-divider {
        height: 2px;
        background: linear-gradient(90deg, transparent 0%, var(--coach-gold) 50%, transparent 100%);
        border: none;
        margin: 1rem 2rem;
        border-radius: 1px;
    }
    
    .sidebar .nav-link {
        color: rgba(255, 255, 255, 0.9);
        border-radius: 12px;
        margin: 4px 1rem;
        font-weight: 500;
        padding: 0.9rem 1.5rem;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        border: 1px solid transparent;
        position: relative;
        overflow: hidden;
        backdrop-filter: blur(10px);
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }
    
    .sidebar .nav-link::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: linear-gradient(135deg, rgba(255, 255, 255, 0.1) 0%, transparent 100%);
        opacity: 0;
        transition: opacity 0.3s ease;
    }
    
    .sidebar .nav-link:hover {
        background: rgba(79, 209, 199, 0.15);
        color: #ffffff;
        transform: translateX(8px) scale(1.02);
        border-color: rgba(79, 209, 199, 0.3);
        box-shadow: 
            0 8px 25px rgba(79, 209, 199, 0.2),
            0 0 20px rgba(79, 209, 199, 0.1);
    }
    
    .sidebar .nav-link:hover::before {
        opacity: 1;
    }
    
    .sidebar .nav-link.active {
        background: linear-gradient(135deg, rgba(255, 255, 255, 0.95) 0%, rgba(255, 255, 255, 0.9) 100%);
        color: var(--coach-primary) !important;
        font-weight: 700;
        transform: translateX(8px);
        box-shadow: 
            var(--coach-glow),
            0 8px 30px rgba(79, 209, 199, 0.25),
            inset 0 1px 0 rgba(255, 255, 255, 0.2);
        border-left: 4px solid var(--coach-gold);
        border-color: rgba(79, 209, 199, 0.4);
    }
    
    .sidebar .nav-link.active::after {
        content: '';
        position: absolute;
        right: 1rem;
        top: 50%;
        transform: translateY(-50%);
        width: 8px;
        height: 8px;
        background: var(--coach-success);
        border-radius: 50%;
        box-shadow: 0 0 10px var(--coach-success);
        animation: pulse 2s infinite;
    }
    
    @keyframes pulse {
        0%, 100% { opacity: 1; transform: translateY(-50%) scale(1); }
        50% { opacity: 0.7; transform: translateY(-50%) scale(1.2); }
    }
    
    .sidebar .nav-item .nav-link[data-bs-toggle="collapse"] {
        font-weight: 600;
        font-size: 0.9rem;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        position: relative;
    }
    
    .sidebar .nav-item .nav-link[data-bs-toggle="collapse"]::after {
        content: '\F285'; /* Bootstrap chevron-down */
        font-family: 'Bootstrap Icons';
        position: absolute;
        right: 1.5rem;
        top: 50%;
        transform: translateY(-50%) rotate(0deg);
        transition: transform 0.3s ease;
        font-size: 0.8rem;
        opacity: 0.7;
    }
    
    .sidebar .nav-item .nav-link[data-bs-toggle="collapse"]:not(.collapsed)::after {
        transform: translateY(-50%) rotate(180deg);
    }
    
    .sidebar .collapse .nav-link {
        padding: 0.7rem 1.5rem 0.7rem 3rem;
        font-size: 0.85rem;
        margin: 2px 1rem;
        background: rgba(255, 255, 255, 0.05);
        border-left: 2px solid transparent;
        position: relative;
    }
    
    .sidebar .collapse .nav-link::before {
        content: '';
        position: absolute;
        left: 2rem;
        top: 50%;
        transform: translateY(-50%);
        width: 4px;
        height: 4px;
        background: rgba(79, 209, 199, 0.6);
        border-radius: 50%;
        transition: all 0.3s ease;
    }
    
    .sidebar .collapse .nav-link:hover::before {
        background: var(--coach-gold);
        transform: translateY(-50%) scale(1.5);
        box-shadow: 0 0 8px var(--coach-gold);
    }
    
    .sidebar .collapse .nav-link.active {
        border-left-color: var(--coach-gold);
        background: rgba(246, 173, 85, 0.1);
    }
    
    .nav-icon {
        font-size: 1.1rem;
        width: 20px;
        text-align: center;
        opacity: 0.9;
        transition: all 0.3s ease;
    }
    
    .sidebar .nav-link:hover .nav-icon {
        opacity: 1;
        transform: scale(1.1);
    }
    
    .sidebar .nav-link.active .nav-icon {
        opacity: 1;
        color: var(--coach-secondary);
    }
    
    /* Scrollbar Styling */
    .sidebar::-webkit-scrollbar {
        width: 4px;
    }
    
    .sidebar::-webkit-scrollbar-track {
        background: rgba(255, 255, 255, 0.1);
        border-radius: 2px;
    }
    
    .sidebar::-webkit-scrollbar-thumb {
        background: rgba(79, 209, 199, 0.5);
        border-radius: 2px;
    }
    
    .sidebar::-webkit-scrollbar-thumb:hover {
        background: rgba(79, 209, 199, 0.8);
    }
    
    /* Mobile Responsive */
    @media (max-width: 768px) {
        .sidebar {
            position: fixed;
            top: var(--header-height);
            left: -100%;
            width: 280px;
            transition: left 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: none;
        }
        .sidebar.show {
            left: 0;
            box-shadow: 20px 0 50px rgba(0, 0, 0, 0.3);
        }
        
        .coach-title {
            font-size: 1rem;
        }
        
        .sidebar .nav-link {
            margin: 3px 0.75rem;
            padding: 0.8rem 1.25rem;
        }
    }
    
    /* Enhanced Focus States */
    .sidebar .nav-link:focus {
        outline: 2px solid var(--coach-gold);
        outline-offset: 2px;
    }
    
    /* Loading Animation for Active States */
    @keyframes slideIn {
        from {
            transform: translateX(-10px);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    .sidebar .nav-link {
        animation: slideIn 0.3s ease-out;
    }
</style>

<nav id="sidebarMenu" class="sidebar">
    <div class="coach-header">
        <div class="coach-title">👑 Coach Panel</div>
        <div class="coach-subtitle">Performance Dashboard</div>
    </div>
    <hr class="coach-divider">
    
    <ul class="nav flex-column text-white">
        <li class="nav-item">
            <a class="nav-link active" href="coachdashboard.php">
                <span class="nav-icon">📊</span>
                <span>Dashboard</span>
            </a>
        </li>
        
        <li class="nav-item">
            <a class="nav-link collapsed" data-bs-toggle="collapse" href="#clientsMenu" role="button" aria-expanded="false" aria-controls="clientsMenu">
                <span class="nav-icon">👥</span>
                <span>Clients</span>
            </a>
            <div class="collapse" id="clientsMenu">
                <ul class="btn-toggle-nav list-unstyled fw-normal">
                    <li>
                        <a href="view_user_profiles.php" class="nav-link">
                            <span class="nav-icon">👤</span>
                            <span>View Profiles</span>
                        </a>
                    </li>
                    <li>
                        <a href="coach_chats.php" class="nav-link">
                            <span class="nav-icon">💬</span>
                            <span>Chat with Users</span>
                        </a>
                    </li>
                </ul>
            </div>
        </li>
        
        <li class="nav-item">
            <a class="nav-link collapsed" data-bs-toggle="collapse" href="#plansMenu" role="button" aria-expanded="false" aria-controls="plansMenu">
                <span class="nav-icon">📝</span>
                <span>Assign Plans</span>
            </a>
            <div class="collapse" id="plansMenu">
                <ul class="btn-toggle-nav list-unstyled fw-normal">
                    <li>
                        <a href="assignworkoutplan.php" class="nav-link">
                            <span class="nav-icon">🏋️</span>
                            <span>Workout Plan</span>
                        </a>
                    </li>
                    <li>
                        <a href="assigndietplan.php" class="nav-link">
                            <span class="nav-icon">🥗</span>
                            <span>Diet Plan</span>
                        </a>
                    </li>
                </ul>
            </div>
        </li>
        
        <li class="nav-item">
            <a class="nav-link collapsed" data-bs-toggle="collapse" href="#accountMenu" role="button" aria-expanded="false" aria-controls="accountMenu">
                <span class="nav-icon">⚙️</span>
                <span>Account</span>
            </a>
            <div class="collapse" id="accountMenu">
                <ul class="btn-toggle-nav list-unstyled fw-normal">
                    <li>
                        <a href="coach_profile.php" class="nav-link">
                            <span class="nav-icon">🙍‍♂️</span>
                            <span>My Profile</span>
                        </a>
                    </li>
                    <li>
                        <a href="logout.php" class="nav-link">
                            <span class="nav-icon">🚪</span>
                            <span>Logout</span>
                        </a>
                    </li>
                </ul>
            </div>
        </li>
    </ul>
</nav>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Demo script to show active states
document.addEventListener('DOMContentLoaded', function() {
    // Simulate PHP active state logic for demo
    const currentPage = 'coachdashboard.php'; // This would be dynamic in PHP
    
    // Handle collapse states based on active pages
    const collapseItems = document.querySelectorAll('.collapse');
    collapseItems.forEach(collapse => {
        const activeLink = collapse.querySelector('.nav-link.active');
        if (activeLink) {
            collapse.classList.add('show');
            const toggleLink = document.querySelector(`[href="#${collapse.id}"]`);
            if (toggleLink) {
                toggleLink.classList.remove('collapsed');
                toggleLink.setAttribute('aria-expanded', 'true');
            }
        }
    });
    
    // Add smooth animations on hover
    const navLinks = document.querySelectorAll('.sidebar .nav-link');
    navLinks.forEach(link => {
        link.addEventListener('mouseenter', function() {
            this.style.transition = 'all 0.3s cubic-bezier(0.4, 0, 0.2, 1)';
        });
    });
});
</script>

</body>
</html>