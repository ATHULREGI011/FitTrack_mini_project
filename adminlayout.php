<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include("db.php");

if (!isset($_SESSION['admin_id'])) {
    header("Location: adminlogin.php");
    exit();
}

$admin_name = htmlspecialchars($_SESSION['user_name'] ?? 'Admin');

$admin_info = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT u.email, up.photo_path 
    FROM users u
    LEFT JOIN user_profile up ON u.id = up.user_id
    WHERE u.id = {$_SESSION['admin_id']}
"));

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?? 'Admin Dashboard' ?> - FitTrack</title>
    
    <!-- External Libraries -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --header-height: 60px;
            --sidebar-width: 260px;
            --primary-color: #3b82f6;
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --dark-gradient: linear-gradient(135deg, #0c0c0c 0%, #1a1a1a 100%);
            --sidebar-bg: rgba(30, 41, 59, 0.95);
            --text-light: #e2e8f0;
            --text-muted: #94a3b8;
            --border-color: #334155;
            --accent-blue: #3b82f6;
            --accent-purple: #8b5cf6;
            --glass-bg: rgba(255, 255, 255, 0.1);
            --glass-border: rgba(255, 255, 255, 0.2);
            --shadow-lg: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            background: var(--dark-gradient);
            color: var(--text-light);
        }

        /* Enhanced Header */
        .admin-header {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: var(--header-height);
            background: rgba(15, 15, 35, 0.95);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid var(--glass-border);
            z-index: 1050;
            box-shadow: var(--shadow-lg);
        }

        .admin-header::before {
            content: '';
            position: absolute;
            inset: 0;
            background: var(--primary-gradient);
            opacity: 0.1;
            z-index: -1;
        }

        .header-content {
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 100%;
            padding: 0 1rem;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .mobile-toggle {
            display: none;
            background: var(--glass-bg);
            border: 1px solid var(--glass-border);
            border-radius: 12px;
            padding: 0.5rem;
            color: var(--text-light);
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .mobile-toggle:hover {
            background: var(--accent-blue);
            transform: scale(1.05);
        }

        .brand-logo {
            display: flex;
            align-items: center;
            text-decoration: none;
            color: var(--text-light);
            font-weight: 700;
            font-size: 1.25rem;
            transition: all 0.3s ease;
        }

        .brand-logo:hover {
            color: #fff;
            transform: translateY(-1px);
        }

        .brand-icon {
            width: 32px;
            height: 32px;
            background: var(--primary-gradient);
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 0.5rem;
            color: #fff;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }

        /* Enhanced Search */
        .search-container {
            position: relative;
            width: 300px;
        }

        .search-input {
            width: 100%;
            padding: 0.5rem 0.75rem 0.5rem 2.5rem;
            background: var(--glass-bg);
            border: 1px solid var(--glass-border);
            border-radius: 12px;
            color: var(--text-light);
            font-size: 0.9rem;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
        }

        .search-input::placeholder {
            color: var(--text-muted);
        }

        .search-input:focus {
            outline: none;
            border-color: var(--accent-blue);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15);
            background: rgba(59, 130, 246, 0.05);
        }

        .search-icon {
            position: absolute;
            left: 0.75rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--accent-blue);
        }

        .search-results {
            position: absolute;
            top: calc(100% + 4px);
            left: 0;
            right: 0;
            background: rgba(30, 41, 59, 0.98);
            border: 1px solid var(--glass-border);
            border-radius: 12px;
            backdrop-filter: blur(20px);
            max-height: 200px;
            overflow-y: auto;
            z-index: 1000;
            box-shadow: var(--shadow-lg);
        }

        .search-result-item {
            padding: 0.75rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            cursor: pointer;
            font-size: 0.9rem;
            color: var(--text-light);
            transition: all 0.2s ease;
        }

        .search-result-item:hover {
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.2), rgba(139, 92, 246, 0.2));
            color: #fff;
        }

        /* Enhanced Profile */
        .admin-profile {
            position: relative;
        }

        .profile-trigger {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.25rem 0.5rem;
            background: var(--glass-bg);
            border: 1px solid var(--glass-border);
            border-radius: 12px;
            color: var(--text-light);
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .profile-trigger:hover {
            background: rgba(59, 130, 246, 0.1);
            border-color: var(--accent-blue);
            color: #fff;
        }

        .profile-avatar {
            width: 28px;
            height: 28px;
            border-radius: 4px;
            border: 2px solid var(--accent-blue);
            object-fit: cover;
            transition: all 0.3s ease;
        }

        .profile-trigger:hover .profile-avatar {
            border-color: #fff;
            box-shadow: 0 0 15px rgba(59, 130, 246, 0.5);
        }

        .profile-name {
            font-weight: 500;
            font-size: 0.9rem;
        }

        .dropdown-menu {
            position: absolute;
            top: calc(100% + 4px);
            right: 0;
            min-width: 200px;
            background: rgba(30, 41, 59, 0.98);
            border: 1px solid var(--glass-border);
            border-radius: 12px;
            backdrop-filter: blur(20px);
            box-shadow: var(--shadow-lg);
            z-index: 1000;
            display: none;
        }

        .dropdown-menu.show {
            display: block;
            animation: slideIn 0.2s ease;
        }

        @keyframes slideIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .dropdown-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1rem;
            text-decoration: none;
            color: var(--text-light);
            font-size: 0.9rem;
            border-radius: 8px;
            margin: 0.25rem;
            transition: all 0.3s ease;
        }

        .dropdown-item:hover {
            background: linear-gradient(135deg, var(--accent-blue), var(--accent-purple));
            color: #fff;
        }

        /* Enhanced Sidebar */
        .admin-sidebar {
            position: fixed;
            top: var(--header-height);
            left: 0;
            width: var(--sidebar-width);
            height: calc(100vh - var(--header-height));
            background: var(--sidebar-bg);
            backdrop-filter: blur(20px);
            border-right: 1px solid var(--glass-border);
            z-index: 1040;
            overflow-y: auto;
            transition: transform 0.3s ease;
            box-shadow: var(--shadow-lg);
        }

        .admin-sidebar::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(180deg, #1e293b 0%, #0f172a 100%);
            opacity: 0.8;
            z-index: -1;
        }

        .sidebar-header {
            padding: 1rem;
            text-align: center;
            background: linear-gradient(135deg, var(--accent-blue), var(--accent-purple));
            margin: 1rem;
            border-radius: 12px;
            box-shadow: 0 8px 25px rgba(59, 130, 246, 0.3);
            position: relative;
            overflow: hidden;
        }

        .sidebar-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.1), transparent);
            animation: shimmer 3s infinite;
        }

        @keyframes shimmer {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }

        .sidebar-title {
            color: #fff;
            font-weight: 600;
            font-size: 1rem;
            margin-bottom: 0.25rem;
        }

        .sidebar-subtitle {
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.8rem;
        }

        /* Enhanced Navigation */
        .nav-section {
            padding: 0 1rem;
        }

        .nav-divider {
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.1), transparent);
            margin: 1rem;
            border: none;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem 1rem;
            margin: 0.25rem 0;
            color: var(--text-light);
            text-decoration: none;
            border-radius: 8px;
            font-size: 0.9rem;
            font-weight: 500;
            transition: all 0.3s ease;
            position: relative;
            border: 1px solid transparent;
        }

        .nav-link i {
            width: 18px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .nav-link:hover {
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.15), rgba(139, 92, 246, 0.15));
            color: #fff;
            transform: translateX(4px);
            border-color: rgba(59, 130, 246, 0.3);
        }

        .nav-link:hover i {
            color: var(--accent-blue);
        }

        .nav-link.active {
            background: linear-gradient(135deg, var(--accent-blue), var(--accent-purple));
            color: #fff;
            font-weight: 600;
            transform: translateX(6px);
            box-shadow: 0 8px 25px rgba(59, 130, 246, 0.4);
        }

        .nav-link.active i {
            color: #fff;
        }

        /* Collapsible Navigation */
        .nav-toggle::after {
            content: '\f107';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            margin-left: auto;
            transition: transform 0.2s ease;
            color: var(--text-muted);
        }

        .nav-toggle:not(.collapsed)::after {
            transform: rotate(180deg);
            color: var(--accent-blue);
        }

        .nav-collapse {
            background: rgba(15, 23, 42, 0.5);
            border-radius: 8px;
            margin: 0.5rem 0;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.05);
        }

        .nav-collapse .nav-link {
            padding-left: 2.5rem;
            font-size: 0.85rem;
            color: var(--text-muted);
        }

        .nav-collapse .nav-link:hover,
        .nav-collapse .nav-link.active {
            color: var(--text-light);
            background: rgba(59, 130, 246, 0.1);
        }

        /* Logout */
        .logout-link {
            background: linear-gradient(135deg, rgba(239, 68, 68, 0.1), rgba(220, 38, 38, 0.1)) !important;
            border: 1px solid rgba(239, 68, 68, 0.2);
            color: #fca5a5 !important;
            margin-top: 1rem;
        }

        .logout-link:hover {
            background: linear-gradient(135deg, #ef4444, #dc2626) !important;
            border-color: #ef4444;
            color: #fff !important;
            box-shadow: 0 8px 25px rgba(239, 68, 68, 0.4);
        }

        /* Main Content */
        .main-content {
            margin-left: var(--sidebar-width);
            margin-top: var(--header-height);
            padding: 1.5rem;
            min-height: calc(100vh - var(--header-height));
            background: var(--dark-gradient);
            position: relative;
        }

        .main-content::before {
            content: '';
            position: absolute;
            inset: 0;
            background: radial-gradient(circle at 20% 50%, rgba(59, 130, 246, 0.05) 0%, transparent 50%),
                       radial-gradient(circle at 80% 80%, rgba(139, 92, 246, 0.05) 0%, transparent 50%);
            z-index: -1;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .mobile-toggle {
                display: block;
            }

            .search-container {
                width: 200px;
            }

            .admin-sidebar {
                transform: translateX(-100%);
            }

            .admin-sidebar.show {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
            }

            .profile-name {
                display: none;
            }
        }

        @media (max-width: 480px) {
            .search-container {
                width: 150px;
            }

            .brand-logo span {
                display: none;
            }
        }

        /* Scrollbar */
        .admin-sidebar::-webkit-scrollbar {
            width: 6px;
        }

        .admin-sidebar::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.05);
        }

        .admin-sidebar::-webkit-scrollbar-thumb {
            background: linear-gradient(180deg, var(--accent-blue), var(--accent-purple));
            border-radius: 3px;
        }
    </style>
</head>

<body>
    <!-- Header -->
    <header class="admin-header">
        <div class="header-content">
            <div class="header-left">
                <button class="mobile-toggle" type="button" id="sidebarToggle">
                    <i class="fas fa-bars"></i>
                </button>
                
                <a class="brand-logo" href="admindashboard.php">
                    <div class="brand-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <span>FitTrack Admin</span>
                </a>
            </div>

            <!-- Search -->
            <div class="search-container">
                <i class="search-icon fas fa-search"></i>
                <input class="search-input" type="text" placeholder="Search..." id="adminSearchInput" autocomplete="off">
                <ul id="adminSearchResults" class="search-results" style="display: none;"></ul>
            </div>

            <!-- Profile -->
            <div class="admin-profile">
                <div class="profile-trigger" id="profileDropdownTrigger">
                    <img src="<?= !empty($admin_info['photo_path']) && file_exists($admin_info['photo_path']) ? $admin_info['photo_path'] : 'assets/default.jpg'; ?>" 
                         alt="Admin Avatar" class="profile-avatar">
                    <span class="profile-name"><?= $admin_name ?></span>
                    <i class="fas fa-chevron-down" style="font-size: 0.8rem;"></i>
                </div>
                
                <div class="dropdown-menu" id="profileDropdown">
                    <a class="dropdown-item" href="adminprofile.php">
                        <i class="fas fa-user"></i>Profile
                    </a>
                    <a class="dropdown-item" href="logout.php" onclick="return confirm('Logout?')">
                        <i class="fas fa-sign-out-alt"></i>Logout
                    </a>
                </div>
            </div>
        </div>
    </header>

    <!-- Sidebar -->
    <nav id="adminSidebar" class="admin-sidebar">
        <div class="sidebar-header">
            <h6 class="sidebar-title">Admin Control</h6>
            <div class="sidebar-subtitle">Management Portal</div>
        </div>

        <div class="nav-section">
            <!-- Dashboard -->
            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'admindashboard.php' ? 'active' : '' ?>" href="admindashboard.php">
                <i class="fas fa-tachometer-alt"></i>
                <span>Dashboard</span>
            </a>

            <hr class="nav-divider">

            <!-- User Management -->
            <a class="nav-link nav-toggle" data-bs-toggle="collapse" href="#userManagement" role="button">
                <i class="fas fa-users"></i>
                <span>User Management</span>
            </a>
            <div class="collapse nav-collapse" id="userManagement">
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'view_user_profiles.php' ? 'active' : '' ?>" href="view_user_profiles.php">
                    <span>View User Profiles</span>
                </a>
            </div>

            <!-- Coach Management -->
            <a class="nav-link nav-toggle" data-bs-toggle="collapse" href="#coachManagement" role="button">
                <i class="fas fa-user-tie"></i>
                <span>Coach Management</span>
            </a>
            <div class="collapse nav-collapse" id="coachManagement">
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'admin_coach_applications.php' ? 'active' : '' ?>" href="admin_coach_applications.php">
                    <span>Coach Applications</span>
                </a>
            </div>

            <!-- Transformations -->
            <a class="nav-link nav-toggle" data-bs-toggle="collapse" href="#transformations" role="button">
                <i class="fas fa-images"></i>
                <span>Transformations</span>
            </a>
            <div class="collapse nav-collapse" id="transformations">
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'approve_transformation.php' ? 'active' : '' ?>" href="approve_transformation.php">
                    <span>Approve Submissions</span>
                </a>
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'gallery.php' ? 'active' : '' ?>" href="gallery.php">
                    <span>Gallery Management</span>
                </a>
            </div>

            <!-- Communication -->
            <a class="nav-link nav-toggle" data-bs-toggle="collapse" href="#communication" role="button">
                <i class="fas fa-comments"></i>
                <span>Communication</span>
            </a>
            <div class="collapse nav-collapse" id="communication">
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'admin_chat_monitor.php' ? 'active' : '' ?>" href="admin_chat_monitor.php">
                    <span>Chat Monitor</span>
                </a>
            </div>

            <!-- Payments -->
            <a class="nav-link nav-toggle" data-bs-toggle="collapse" href="#payments" role="button">
                <i class="fas fa-credit-card"></i>
                <span>Payments</span>
            </a>
            <div class="collapse nav-collapse" id="payments">
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'admin_pending_payments.php' ? 'active' : '' ?>" href="admin_pending_payments.php">
                    <span>Pending Verifications</span>
                </a>
            </div>

            <hr class="nav-divider">

            <!-- Settings -->
            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'adminprofile.php' ? 'active' : '' ?>" href="adminprofile.php">
                <i class="fas fa-cog"></i>
                <span>Settings</span>
            </a>

            <!-- Logout -->
            <a class="nav-link logout-link" href="logout.php" onclick="return confirm('Logout?')">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="main-content">
        <?php if (isset($page_content)) echo $page_content; ?>
    </main>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Profile dropdown
            const profileTrigger = document.getElementById('profileDropdownTrigger');
            const profileDropdown = document.getElementById('profileDropdown');
            
            if (profileTrigger && profileDropdown) {
                profileTrigger.addEventListener('click', function(e) {
                    e.stopPropagation();
                    profileDropdown.classList.toggle('show');
                });
                
                document.addEventListener('click', function(e) {
                    if (!profileTrigger.contains(e.target) && !profileDropdown.contains(e.target)) {
                        profileDropdown.classList.remove('show');
                    }
                });
            }
            
            // Mobile sidebar toggle
            const sidebarToggle = document.getElementById('sidebarToggle');
            const sidebar = document.getElementById('adminSidebar');
            
            if (sidebarToggle && sidebar) {
                sidebarToggle.addEventListener('click', function() {
                    sidebar.classList.toggle('show');
                });
            }
            
            // Search functionality
            const searchInput = document.getElementById('adminSearchInput');
            const resultsBox = document.getElementById('adminSearchResults');
            
            if (searchInput && resultsBox) {
                const searchData = [
                    { name: 'User Profiles', url: 'view_user_profiles.php' },
                    { name: 'Coach Applications', url: 'admin_coach_applications.php' },
                    { name: 'Approve Transformations', url: 'approve_transformation.php' },
                    { name: 'Chat Monitor', url: 'admin_chat_monitor.php' },
                    { name: 'Payment Verifications', url: 'admin_pending_payments.php' }
                ];
                
                searchInput.addEventListener('input', function() {
                    const query = this.value.trim().toLowerCase();
                    
                    if (query.length === 0) {
                        resultsBox.style.display = 'none';
                        return;
                    }
                    
                    const filtered = searchData.filter(item => 
                        item.name.toLowerCase().includes(query)
                    );
                    
                    resultsBox.innerHTML = '';
                    
                    if (filtered.length === 0) {
                        resultsBox.innerHTML = '<li class="search-result-item">No results found</li>';
                    } else {
                        filtered.forEach(item => {
                            const li = document.createElement('li');
                            li.className = 'search-result-item';
                            li.textContent = item.name;
                            li.onclick = () => {
                                window.location.href = item.url;
                                resultsBox.style.display = 'none';
                            };
                            resultsBox.appendChild(li);
                        });
                    }
                    
                    resultsBox.style.display = 'block';
                });
                
                document.addEventListener('click', function(e) {
                    if (!searchInput.contains(e.target) && !resultsBox.contains(e.target)) {
                        resultsBox.style.display = 'none';
                    }
                });
            }
            
            // Auto-expand current section
            const currentPath = window.location.pathname.split('/').pop();
            const activeLink = document.querySelector(`.nav-link[href*="${currentPath}"]`);
            
            if (activeLink && activeLink.closest('.collapse')) {
                const parentCollapse = activeLink.closest('.collapse');
                const bsCollapse = new bootstrap.Collapse(parentCollapse, {show: true});
            }
        });
    </script>
</body>
</html>