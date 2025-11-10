<?php
// layout.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include("db.php");

// Protect route
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = intval($_SESSION['user_id']);

$profile = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT u.email, u.role, p.photo_path 
    FROM users u
    LEFT JOIN user_profile p ON u.id = p.user_id 
    WHERE u.id = $user_id
"));

$user_name  = $_SESSION['user_name'] ?? 'User';
$photo_path = (!empty($profile['photo_path']) && file_exists($profile['photo_path']))
    ? $profile['photo_path']
    : 'assets/default.jpg';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitTrack Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #e65c00 0%, #F9A826 100%);
            --secondary-gradient: linear-gradient(135deg, #434343 0%, #000000 100%);
            --accent-gradient: linear-gradient(135deg, #ff7e5f 0%, #feb47b 100%);
            --dark-bg: #0f0f0f;
            --card-bg: #1a1a1a;
            --sidebar-bg: rgba(30, 30, 30, 0.95);
            --text-primary: #e2e8f0;
            --text-secondary: #94a3b8;
            --border-color: rgba(255, 165, 0, 0.2);
            --glass-bg: rgba(255, 255, 255, 0.1);
            --shadow-lg: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: var(--dark-bg);
            color: var(--text-primary);
            line-height: 1.6;
            overflow-x: hidden;
        }

        /* Enhanced Header */
        .navbar {
            background: rgba(30, 30, 30, 0.95);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid var(--border-color);
            box-shadow: var(--shadow-lg);
            padding: 0.75rem 1.5rem;
            position: sticky;
            top: 0;
            z-index: 1030;
            height: 80px;
        }

        .navbar::before {
            content: '';
            position: absolute;
            inset: 0;
            background: var(--primary-gradient);
            opacity: 0.1;
            z-index: -1;
        }

        .fittrack-logo {
            font-size: 1.75rem;
            font-weight: 800;
            color: white;
            text-decoration: none;
            background: linear-gradient(45deg, #e65c00, #F9A826);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            letter-spacing: -0.5px;
            position: relative;
            transition: all 0.3s ease;
        }

        .fittrack-logo:hover {
            transform: translateY(-1px);
        }

        .fittrack-logo::after {
            content: "💪";
            position: absolute;
            right: -30px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 1.5rem;
        }

        .search-container {
            position: relative;
            max-width: 500px;
            width: 100%;
        }

        .search-wrapper {
            position: relative;
            width: 100%;
        }

        .search-input {
            width: 100%;
            padding: 0.75rem 1rem 0.75rem 3rem;
            border: 1px solid var(--border-color);
            border-radius: 50px;
            background: var(--glass-bg);
            backdrop-filter: blur(10px);
            color: white;
            font-weight: 500;
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }

        .search-input::placeholder {
            color: var(--text-secondary);
        }

        .search-input:focus {
            outline: none;
            background: rgba(230, 92, 0, 0.1);
            border-color: #F9A826;
            box-shadow: 0 0 0 3px rgba(230, 92, 0, 0.3);
        }

        .search-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #F9A826;
            font-size: 1.1rem;
            z-index: 2;
        }

        .search-results {
            position: absolute;
            top: calc(100% + 0.5rem);
            left: 0;
            right: 0;
            background: var(--card-bg);
            border-radius: 16px;
            border: 1px solid var(--border-color);
            box-shadow: var(--shadow-lg);
            z-index: 1050;
            max-height: 300px;
            overflow-y: auto;
            display: none;
        }

        .search-results .list-group-item {
            background: transparent;
            border: none;
            border-bottom: 1px solid var(--border-color);
            padding: 0.75rem 1.25rem;
            color: white;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .search-results .list-group-item:last-child {
            border-bottom: none;
        }

        .search-results .list-group-item:hover,
        .search-results .list-group-item.active {
            background: var(--primary-gradient);
            color: white;
            transform: translateX(5px);
        }

        .search-results .list-group-item i {
            font-size: 0.9rem;
            opacity: 0.7;
        }

        /* Enhanced User Dropdown */
        .user-dropdown {
            position: relative;
        }

        .user-dropdown .dropdown-toggle {
            background: var(--glass-bg);
            border: 1px solid var(--border-color);
            border-radius: 50px;
            padding: 0.5rem 1rem;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: white;
            font-weight: 600;
        }

        .user-dropdown .dropdown-toggle:hover {
            background: rgba(230, 92, 0, 0.2);
            border-color: #F9A826;
            transform: translateY(-1px);
        }

        .user-dropdown .dropdown-toggle:after {
            display: none;
        }

        .profile-pic {
            width: 2.5rem;
            height: 2.5rem;
            border-radius: 50%;
            border: 2px solid #F9A826;
            object-fit: cover;
            transition: all 0.3s ease;
            box-shadow: 0 0 10px rgba(249, 168, 38, 0.3);
        }

        .dropdown-menu.user-profile-menu {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            backdrop-filter: blur(20px);
            box-shadow: var(--shadow-lg);
            width: 320px;
            margin-top: 0.75rem;
            padding: 0;
            overflow: hidden;
            opacity: 0;
            transform: translateY(-10px);
            transition: all 0.3s ease;
            z-index: 9999;
        }

        .dropdown-menu.user-profile-menu.show {
            opacity: 1;
            transform: translateY(0);
        }

        .dropdown-header.user-profile-header {
            background: var(--primary-gradient);
            color: white;
            text-align: center;
            padding: 1.5rem;
            position: relative;
        }

        .dropdown-header.user-profile-header img {
            width: 5rem;
            height: 5rem;
            border-radius: 50%;
            border: 3px solid white;
            margin-bottom: 0.75rem;
            object-fit: cover;
        }

        .user-stats {
            display: flex;
            justify-content: space-around;
            padding: 1rem;
            background: rgba(0, 0, 0, 0.3);
            border-bottom: 1px solid var(--border-color);
        }

        .stat-item {
            text-align: center;
        }

        .stat-value {
            font-size: 1.2rem;
            font-weight: 700;
            color: #F9A826;
        }

        .stat-label {
            font-size: 0.75rem;
            color: var(--text-secondary);
        }

        .dropdown-item {
            color: var(--text-primary);
            padding: 0.875rem 1.5rem;
            font-weight: 500;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            border-bottom: 1px solid var(--border-color);
        }

        .dropdown-item:last-child {
            border-bottom: none;
        }

        .dropdown-item:hover {
            background: var(--primary-gradient);
            color: white;
            padding-left: 2rem;
        }

        .dropdown-item i {
            font-size: 1.1rem;
            width: 20px;
            text-align: center;
        }

        /* Enhanced Sidebar */
        .sidebar {
            background: var(--sidebar-bg);
            backdrop-filter: blur(20px);
            min-height: 100vh;
            border-right: 1px solid var(--border-color);
            padding: 1.5rem 0;
            position: fixed;
            top: 80px;
            left: 0;
            width: 280px;
            z-index: 1020;
            overflow-y: auto;
            transition: all 0.3s ease;
            box-shadow: var(--shadow-lg);
        }

        .sidebar::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(180deg, #1e1e1e 0%, #0f0f0f 100%);
            opacity: 0.8;
            z-index: -1;
        }

        .sidebar::-webkit-scrollbar {
            width: 6px;
        }

        .sidebar::-webkit-scrollbar-track {
            background: transparent;
        }

        .sidebar::-webkit-scrollbar-thumb {
            background: var(--primary-gradient);
            border-radius: 3px;
        }

        .nav-section {
            margin-bottom: 2rem;
        }

        .nav-link {
            color: var(--text-secondary) !important;
            padding: 0.75rem 1.5rem;
            margin: 0.25rem 1rem;
            border-radius: 12px;
            font-weight: 500;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            position: relative;
            display: flex;
            align-items: center;
            background: rgba(0, 0, 0, 0.3);
            border: 1px solid transparent;
        }

        .nav-link:hover {
            background: rgba(230, 92, 0, 0.2);
            color: #F9A826 !important;
            transform: translateX(5px);
            border-color: var(--border-color);
        }

        .nav-link.active {
            background: var(--primary-gradient);
            color: white !important;
            box-shadow: 0 8px 25px rgba(230, 92, 0, 0.4);
            border-color: var(--border-color);
        }

        .nav-link i {
            font-size: 1.1rem;
            margin-right: 0.75rem;
            width: 20px;
            text-align: center;
        }

        .collapse-nav .nav-link {
            margin: 0.125rem 1rem 0.125rem 2.5rem;
            padding: 0.5rem 1rem;
            font-size: 0.875rem;
            background: rgba(0, 0, 0, 0.2);
        }

        .mobile-toggle {
            display: none;
            background: var(--primary-gradient);
            border: none;
            border-radius: 8px;
            padding: 0.5rem;
            color: white;
            transition: all 0.3s ease;
        }

        .mobile-toggle:hover {
            transform: scale(1.05);
        }

        /* Main Content */
        .main-content {
            margin-left: 280px;
            padding: 0;
            min-height: calc(100vh - 80px);
            background: var(--dark-bg);
            transition: all 0.3s ease;
            position: relative;
        }

        .main-content::before {
            content: '';
            position: absolute;
            inset: 0;
            background: radial-gradient(circle at 20% 50%, rgba(230, 92, 0, 0.05) 0%, transparent 50%),
                       radial-gradient(circle at 80% 80%, rgba(249, 168, 38, 0.05) 0%, transparent 50%);
            z-index: -1;
        }

        .content-wrapper {
            max-width: 100%;
            margin: 0 auto;
            padding: 0;
        }

        /* Card styles */
        .card {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            backdrop-filter: blur(10px);
            margin-bottom: 1.5rem;
            transition: all 0.3s ease;
        }

        .card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .card-header {
            background: transparent;
            border-bottom: 1px solid var(--border-color);
            padding: 1.25rem 1.5rem;
            font-weight: 600;
            font-size: 1.1rem;
        }

        .card-body {
            padding: 1.5rem;
        }

        .btn-primary {
            background: var(--primary-gradient);
            border: none;
            border-radius: 10px;
            padding: 0.75rem 1.5rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 25px rgba(230, 92, 0, 0.4);
        }

        /* Overlay for mobile */
        .sidebar-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1015;
            display: none;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .sidebar-overlay.show {
            display: block;
            opacity: 1;
        }

        /* Responsive */
        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .sidebar.show {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
            }

            .mobile-toggle {
                display: block;
            }

            .search-container {
                max-width: 300px;
            }

            .dropdown-menu.user-profile-menu {
                width: 280px;
                right: 0;
                left: auto;
            }
        }

        @media (max-width: 768px) {
            .navbar {
                padding: 0.5rem 1rem;
            }

            .search-container {
                max-width: 250px;
            }

            .user-dropdown .dropdown-toggle span {
                display: none;
            }

            .dropdown-menu.user-profile-menu {
                width: 250px;
            }
        }

        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes slideIn {
            from { opacity: 0; transform: translateX(-20px); }
            to { opacity: 1; transform: translateX(0); }
        }

        .dropdown-menu {
            animation: fadeIn 0.3s ease;
        }

        .sidebar .nav-link {
            animation: slideIn 0.3s ease;
        }
    </style>
    <?php if (isset($additional_head_content)) echo $additional_head_content; ?>
</head>
<body>
    <!-- Mobile Sidebar Overlay -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- Enhanced Header -->
    <nav class="navbar navbar-expand-lg">
        <div class="container-fluid">
            <!-- Mobile Toggle -->
            <button class="mobile-toggle me-3" id="sidebarToggle">
                <i class="bi bi-list"></i>
            </button>

            <!-- Logo -->
            <a href="dashboard.php" class="fittrack-logo text-decoration-none">
                FitTrack
            </a>

            <!-- Search Bar -->
            <div class="search-container mx-auto">
                <div class="search-wrapper">
                    <i class="bi bi-search search-icon"></i>
                    <input 
                        id="featureSearch" 
                        class="search-input" 
                        type="text" 
                        placeholder="Search workouts, exercises, nutrition..."
                        autocomplete="off"
                    >
                    <ul id="featureList" class="search-results list-group"></ul>
                </div>
            </div>

            <!-- Enhanced User Dropdown -->
            <div class="user-dropdown">
                <div class="dropdown">
                    <button class="btn dropdown-toggle d-flex align-items-center" 
                            type="button" 
                            id="userDropdown" 
                            data-bs-toggle="dropdown" 
                            aria-expanded="false">
                        <img src="<?= htmlspecialchars($photo_path) ?>" alt="User" class="profile-pic">
                        <span class="d-none d-md-inline ms-2"><?= htmlspecialchars($user_name) ?></span>
                        <i class="bi bi-chevron-down ms-1"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end user-profile-menu" aria-labelledby="userDropdown">
                        <li class="dropdown-header user-profile-header">
                            <img src="<?= htmlspecialchars($photo_path) ?>" alt="User">
                            <div class="fw-bold mt-2"><?= htmlspecialchars($user_name) ?></div>
                            <small class="text-light"><?= htmlspecialchars($profile['email']) ?></small>
                            <div class="mt-2">
                                <span class="badge bg-warning text-dark"><?= ucfirst($profile['role']) ?></span>
                            </div>
                        </li>
                        
                        
                        <li><hr class="dropdown-divider"></li>
                        
                        <li><a class="dropdown-item" href="user_profile.php">
                            <i class="bi bi-person"></i> My Profile
                        </a></li>
            
                        
                        <li><hr class="dropdown-divider"></li>
                        
                        <li><a class="dropdown-item" href="logout.php">
                            <i class="bi bi-box-arrow-right"></i> Logout
                        </a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <!-- Enhanced Sidebar -->
    <nav id="sidebar" class="sidebar">
        <div class="nav-section">
            <!-- Dashboard -->
            <div class="nav-item">
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : '' ?>" 
                   href="dashboard.php">
                    <i class="bi bi-speedometer2"></i>
                    <span>Dashboard</span>
                </a>
            </div>

            <!-- Workouts Section -->
            <div class="nav-item">
                <a class="nav-link" data-bs-toggle="collapse" href="#workoutsMenu" role="button">
                    <i class="bi bi-lightning-charge"></i>
                    <span>Workouts</span>
                    <i class="bi bi-chevron-down ms-auto"></i>
                </a>
                <div class="collapse collapse-nav" id="workoutsMenu">
                    <a href="workouts.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'workouts.php' ? 'active' : '' ?>">
                        <i class="bi bi-list-check"></i> View Workouts
                    </a>
                    <a href="addworkout.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'addworkout.php' ? 'active' : '' ?>">
                        <i class="bi bi-plus-circle"></i> Add Workout
                    </a>
                </div>
            </div>

            <!-- Nutrition Section -->
            <div class="nav-item">
                <a class="nav-link" data-bs-toggle="collapse" href="#nutritionMenu" role="button">
                    <i class="bi bi-apple"></i>
                    <span>Nutrition</span>
                    <i class="bi bi-chevron-down ms-auto"></i>
                </a>
                <div class="collapse collapse-nav" id="nutritionMenu">
                    <a href="mealtracker.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'mealtracker.php' ? 'active' : '' ?>">
                        <i class="bi bi-bowl"></i> Meal Tracker
                    </a>
                    <a href="calorietracker.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'calorietracker.php' ? 'active' : '' ?>">
                        <i class="bi bi-calculator"></i> Calorie Calculator
                    </a>
                </div>
            </div>

            <!-- Coach Plans Section -->
            <div class="nav-item">
                <a class="nav-link" data-bs-toggle="collapse" href="#coachPlansMenu" role="button">
                    <i class="bi bi-person-check"></i>
                    <span>Coach Plans</span>
                    <i class="bi bi-chevron-down ms-auto"></i>
                </a>
                <div class="collapse collapse-nav" id="coachPlansMenu">
                    <a href="assigned_workouts.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'assigned_workouts.php' ? 'active' : '' ?>">
                        <i class="bi bi-clipboard-check"></i> Assigned Workouts
                    </a>
                    <a href="assigned_diets.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'assigned_diets.php' ? 'active' : '' ?>">
                        <i class="bi bi-heart-pulse"></i> Assigned Diets
                    </a>
                </div>
            </div>

            <!-- Progress Section -->
            <div class="nav-item">
                <a class="nav-link" data-bs-toggle="collapse" href="#progressMenu" role="button">
                    <i class="bi bi-graph-up"></i>
                    <span>Progress</span>
                    <i class="bi bi-chevron-down ms-auto"></i>
                </a>
                <div class="collapse collapse-nav" id="progressMenu">
                    <a href="track_progress.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'track_progress.php' ? 'active' : '' ?>">
                        <i class="bi bi-target"></i> Track Progress
                    </a>
                    <a href="view_progress.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'view_progress.php' ? 'active' : '' ?>">
                        <i class="bi bi-bar-chart"></i> View Progress
                    </a>
                    <a href="transformation.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'transformation.php' ? 'active' : '' ?>">
                        <i class="bi bi-camera"></i> Submit Transformation
                    </a>
                    <a href="gallery.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'gallery.php' ? 'active' : '' ?>">
                        <i class="bi bi-images"></i> View Transformations
                    </a>
                </div>
            </div>

            <!-- Premium Section -->
            <div class="nav-item">
                <a class="nav-link" data-bs-toggle="collapse" href="#premiumMenu" role="button">
                    <i class="bi bi-star-fill"></i>
                    <span>Premium</span>
                    <i class="bi bi-chevron-down ms-auto"></i>
                </a>
                <div class="collapse collapse-nav" id="premiumMenu">
                    <a href="choose_coach.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'choose_coach.php' ? 'active' : '' ?>">
                        <i class="bi bi-mortarboard"></i> Choose Coach
                    </a>
                    <a href="chat.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'chat.php' ? 'active' : '' ?>">
                        <i class="bi bi-chat-dots"></i> Chat
                    </a>
                </div>
            </div>

            <!-- Apply as Coach -->
            <div class="nav-item">
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'apply_coach.php' ? 'active' : '' ?>" 
                   href="apply_coach.php">
                    <i class="bi bi-award"></i>
                    <span>Apply as Coach</span>
                </a>
            </div>

            <!-- Account Section -->
            <div class="nav-item">
                <a class="nav-link" data-bs-toggle="collapse" href="#accountMenu" role="button">
                    <i class="bi bi-gear"></i>
                    <span>Account</span>
                    <i class="bi bi-chevron-down ms-auto"></i>
                </a>
                <div class="collapse collapse-nav" id="accountMenu">
                    <a href="user_profile.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'user_profile.php' ? 'active' : '' ?>">
                        <i class="bi bi-person-lines-fill"></i> My Profile
                    </a>
                </div>
            </div>
        </div>

        <!-- Logout -->
        <div class="mt-4 px-4">
            <a class="nav-link text-warning border border-warning rounded-3 text-center" href="logout.php">
                <i class="bi bi-box-arrow-right me-2"></i> Logout
            </a>
        </div>
    </nav>

    <!-- Main Content Area -->
    <main class="main-content">
        <div class="content-wrapper">
            <?php
            // Content will be inserted here by individual pages
            if (isset($page_content)) {
                echo $page_content;
            }
            ?>
        </div>
    </main>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Enhanced JavaScript with Working Search -->
    <script>
        // Search data with comprehensive feature mapping
        const searchData = [
            { name: 'Dashboard', url: 'dashboard.php', icon: 'bi-speedometer2', category: 'Main' },
            { name: 'View Workouts', url: 'workouts.php', icon: 'bi-list-check', category: 'Workouts' },
            { name: 'Add Workout', url: 'addworkout.php', icon: 'bi-plus-circle', category: 'Workouts' },
            { name: 'Meal Tracker', url: 'mealtracker.php', icon: 'bi-bowl', category: 'Nutrition' },
            { name: 'Calorie Calculator', url: 'calorietracker.php', icon: 'bi-calculator', category: 'Nutrition' },
            { name: 'Assigned Workouts', url: 'assigned_workouts.php', icon: 'bi-clipboard-check', category: 'Coach Plans' },
            { name: 'Assigned Diets', url: 'assigned_diets.php', icon: 'bi-heart-pulse', category: 'Coach Plans' },
            { name: 'Track Progress', url: 'track_progress.php', icon: 'bi-target', category: 'Progress' },
            { name: 'View Progress', url: 'view_progress.php', icon: 'bi-bar-chart', category: 'Progress' },
            { name: 'Submit Transformation', url: 'transformation.php', icon: 'bi-camera', category: 'Progress' },
            { name: 'View Transformations', url: 'gallery.php', icon: 'bi-images', category: 'Progress' },
            { name: 'Choose Coach', url: 'choose_coach.php', icon: 'bi-mortarboard', category: 'Premium' },
            { name: 'Chat', url: 'chat.php', icon: 'bi-chat-dots', category: 'Premium' },
            { name: 'Reminders', url: 'reminder.php', icon: 'bi-bell', category: 'Premium' },
            { name: 'Apply as Coach', url: 'apply_coach.php', icon: 'bi-award', category: 'Career' },
            { name: 'My Profile', url: 'user_profile.php', icon: 'bi-person-lines-fill', category: 'Account' },
            
            // Additional searchable terms
            { name: 'Exercises', url: 'workouts.php', icon: 'bi-list-check', category: 'Workouts' },
            { name: 'Training', url: 'workouts.php', icon: 'bi-list-check', category: 'Workouts' },
            { name: 'Fitness', url: 'dashboard.php', icon: 'bi-speedometer2', category: 'Main' },
            { name: 'Nutrition', url: 'mealtracker.php', icon: 'bi-bowl', category: 'Nutrition' },
            { name: 'Diet', url: 'mealtracker.php', icon: 'bi-bowl', category: 'Nutrition' },
            { name: 'Calories', url: 'calorietracker.php', icon: 'bi-calculator', category: 'Nutrition' },
            { name: 'Weight Loss', url: 'track_progress.php', icon: 'bi-target', category: 'Progress' },
            { name: 'Muscle Gain', url: 'track_progress.php', icon: 'bi-target', category: 'Progress' },
            { name: 'Body Transformation', url: 'transformation.php', icon: 'bi-camera', category: 'Progress' },
            { name: 'Personal Trainer', url: 'choose_coach.php', icon: 'bi-mortarboard', category: 'Premium' },
            { name: 'Coach Support', url: 'chat.php', icon: 'bi-chat-dots', category: 'Premium' },
            { name: 'Settings', url: 'user_profile.php', icon: 'bi-person-lines-fill', category: 'Account' }
        ];

        class FitTrackSearch {
            constructor() {
                this.searchInput = document.getElementById('featureSearch');
                this.searchResults = document.getElementById('featureList');
                this.currentIndex = -1;
                this.filteredResults = [];
                
                this.initializeSearch();
            }

            initializeSearch() {
                if (!this.searchInput || !this.searchResults) return;

                // Input event listener with debouncing
                let searchTimeout;
                this.searchInput.addEventListener('input', (e) => {
                    clearTimeout(searchTimeout);
                    searchTimeout = setTimeout(() => {
                        this.handleSearch(e.target.value);
                    }, 150);
                });

                // Keyboard navigation
                this.searchInput.addEventListener('keydown', (e) => {
                    this.handleKeyNavigation(e);
                });

                // Focus events
                this.searchInput.addEventListener('focus', () => {
                    if (this.searchInput.value.trim()) {
                        this.showResults();
                    }
                });

                // Click outside to close
                document.addEventListener('click', (e) => {
                    if (!this.searchInput.contains(e.target) && !this.searchResults.contains(e.target)) {
                        this.hideResults();
                    }
                });
            }

            handleSearch(query) {
                const trimmedQuery = query.trim().toLowerCase();
                
                if (!trimmedQuery) {
                    this.hideResults();
                    return;
                }

                // Filter results with fuzzy matching
                this.filteredResults = searchData.filter(item => {
                    const nameMatch = item.name.toLowerCase().includes(trimmedQuery);
                    const categoryMatch = item.category.toLowerCase().includes(trimmedQuery);
                    
                    // Check for partial word matches
                    const words = trimmedQuery.split(' ');
                    const wordMatch = words.some(word => 
                        item.name.toLowerCase().includes(word) || 
                        item.category.toLowerCase().includes(word)
                    );
                    
                    return nameMatch || categoryMatch || wordMatch;
                });

                // Remove duplicates based on URL
                this.filteredResults = this.filteredResults.filter((item, index, arr) => 
                    arr.findIndex(i => i.url === item.url) === index
                );

                // Sort by relevance (exact matches first, then partial matches)
                this.filteredResults.sort((a, b) => {
                    const aExact = a.name.toLowerCase().startsWith(trimmedQuery);
                    const bExact = b.name.toLowerCase().startsWith(trimmedQuery);
                    
                    if (aExact && !bExact) return -1;
                    if (!aExact && bExact) return 1;
                    
                    return a.name.localeCompare(b.name);
                });

                this.displayResults();
            }

            displayResults() {
                this.searchResults.innerHTML = '';
                this.currentIndex = -1;

                if (this.filteredResults.length === 0) {
                    const noResults = document.createElement('li');
                    noResults.className = 'list-group-item text-muted';
                    noResults.innerHTML = '<i class="bi bi-search"></i> No results found';
                    this.searchResults.appendChild(noResults);
                    this.showResults();
                    return;
                }

                // Limit to 8 results for better UX
                const displayResults = this.filteredResults.slice(0, 8);
                
                displayResults.forEach((item, index) => {
                    const resultItem = document.createElement('li');
                    resultItem.className = 'list-group-item';
                    resultItem.innerHTML = `
                        <i class="bi ${item.icon}"></i>
                        <span>${item.name}</span>
                        <small class="text-muted ms-auto">${item.category}</small>
                    `;
                    
                    // Click handler
                    resultItem.addEventListener('click', () => {
                        this.selectResult(item);
                    });
                    
                    // Hover handler
                    resultItem.addEventListener('mouseenter', () => {
                        this.setActiveItem(index);
                    });
                    
                    this.searchResults.appendChild(resultItem);
                });

                this.showResults();
            }

            handleKeyNavigation(e) {
                const items = this.searchResults.querySelectorAll('.list-group-item:not(.text-muted)');
                
                switch(e.key) {
                    case 'ArrowDown':
                        e.preventDefault();
                        this.currentIndex = Math.min(this.currentIndex + 1, items.length - 1);
                        this.updateActiveItem();
                        break;
                        
                    case 'ArrowUp':
                        e.preventDefault();
                        this.currentIndex = Math.max(this.currentIndex - 1, -1);
                        this.updateActiveItem();
                        break;
                        
                    case 'Enter':
                        e.preventDefault();
                        if (this.currentIndex >= 0 && this.filteredResults[this.currentIndex]) {
                            this.selectResult(this.filteredResults[this.currentIndex]);
                        }
                        break;
                        
                    case 'Escape':
                        this.hideResults();
                        this.searchInput.blur();
                        break;
                }
            }

            setActiveItem(index) {
                this.currentIndex = index;
                this.updateActiveItem();
            }

            updateActiveItem() {
                const items = this.searchResults.querySelectorAll('.list-group-item:not(.text-muted)');
                
                items.forEach((item, index) => {
                    item.classList.toggle('active', index === this.currentIndex);
                });
            }

            selectResult(item) {
                // Add loading state
                this.searchInput.value = item.name;
                this.searchInput.disabled = true;
                
                // Navigate with smooth transition
                setTimeout(() => {
                    window.location.href = item.url;
                }, 100);
                
                this.hideResults();
            }

            showResults() {
                this.searchResults.style.display = 'block';
                this.searchResults.scrollTop = 0;
            }

            hideResults() {
                this.searchResults.style.display = 'none';
                this.currentIndex = -1;
            }
        }

        // Mobile sidebar functionality
        class SidebarManager {
            constructor() {
                this.sidebar = document.getElementById('sidebar');
                this.sidebarToggle = document.getElementById('sidebarToggle');
                this.sidebarOverlay = document.getElementById('sidebarOverlay');
                
                this.initializeSidebar();
            }

            initializeSidebar() {
                if (!this.sidebar || !this.sidebarToggle || !this.sidebarOverlay) return;

                // Toggle button click
                this.sidebarToggle.addEventListener('click', () => {
                    this.toggleSidebar();
                });

                // Overlay click
                this.sidebarOverlay.addEventListener('click', () => {
                    this.closeSidebar();
                });

                // Close sidebar when clicking nav links on mobile
                const navLinks = this.sidebar.querySelectorAll('.nav-link[href]:not([data-bs-toggle])');
                navLinks.forEach(link => {
                    link.addEventListener('click', () => {
                        if (window.innerWidth <= 992) {
                            this.closeSidebar();
                        }
                    });
                });

                // Handle window resize
                window.addEventListener('resize', () => {
                    if (window.innerWidth > 992) {
                        this.closeSidebar();
                    }
                });
            }

            toggleSidebar() {
                this.sidebar.classList.toggle('show');
                this.sidebarOverlay.classList.toggle('show');
                document.body.classList.toggle('sidebar-open');
            }

            closeSidebar() {
                this.sidebar.classList.remove('show');
                this.sidebarOverlay.classList.remove('show');
                document.body.classList.remove('sidebar-open');
            }
        }

        // User dropdown functionality
   



        // Utility functions
        const FitTrackUtils = {
            showToast(message, type = 'info') {
                const toastHTML = `
                    <div class="toast align-items-center text-white bg-${type} border-0" role="alert">
                        <div class="d-flex">
                            <div class="toast-body">${message}</div>
                            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                        </div>
                    </div>
                `;
                
                let toastContainer = document.querySelector('.toast-container');
                if (!toastContainer) {
                    toastContainer = document.createElement('div');
                    toastContainer.className = 'toast-container position-fixed top-0 end-0 p-3';
                    document.body.appendChild(toastContainer);
                }
                
                toastContainer.insertAdjacentHTML('beforeend', toastHTML);
                const toastElement = toastContainer.lastElementChild;
                const toast = new bootstrap.Toast(toastElement, { delay: 3000 });
                
                toast.show();
                
                toastElement.addEventListener('hidden.bs.toast', () => {
                    toastElement.remove();
                });
            },

            smoothScrollTo(elementId) {
                const element = document.getElementById(elementId);
                if (element) {
                    element.scrollIntoView({ 
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            },

            formatNumber(num) {
                return new Intl.NumberFormat().format(num);
            },

            debounce(func, wait) {
                let timeout;
                return function executedFunction(...args) {
                    const later = () => {
                        clearTimeout(timeout);
                        func(...args);
                    };
                    clearTimeout(timeout);
                    timeout = setTimeout(later, wait);
                };
            }
        };

        // Initialize everything when DOM is loaded
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize components
            new FitTrackSearch();
            new SidebarManager();
    

            // Initialize Bootstrap tooltips if any
            const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });

            // Loading states for forms
            const forms = document.querySelectorAll('form[data-loading]');
            forms.forEach(form => {
                form.addEventListener('submit', function() {
                    const submitBtn = form.querySelector('button[type="submit"]');
                    if (submitBtn) {
                        submitBtn.disabled = true;
                        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Loading...';
                    }
                });
            });

            // Auto-expand active menu sections
            const activeNavLinks = document.querySelectorAll('.sidebar .nav-link.active');
            activeNavLinks.forEach(link => {
                const collapse = link.closest('.collapse');
                if (collapse) {
                    collapse.classList.add('show');
                }
            });

            console.log('FitTrack Dashboard initialized successfully');
        });

        // Global error handler
        window.addEventListener('error', function(e) {
            console.error('FitTrack Error:', e.error);
            FitTrackUtils.showToast('An error occurred. Please refresh the page.', 'danger');
        });

        // Make FitTrackUtils globally available
        window.FitTrackUtils = FitTrackUtils;
    </script>
</body>
</html>