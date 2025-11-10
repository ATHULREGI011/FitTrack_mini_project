<?php
include("db.php");

// Protect coach routes
if (!isset($_SESSION['coach_id'])) {
    header("Location: login.php");
    exit();
}

$coach_id = $_SESSION['coach_id'];
$coach_name = $_SESSION['user_name'] ?? "Coach";

// Fetch coach photo
$photo_query = mysqli_query($conn, "SELECT photo_path FROM user_profile WHERE user_id = $coach_id LIMIT 1");
$photo_data = mysqli_fetch_assoc($photo_query);
$photo_path = (!empty($photo_data['photo_path']) && file_exists($photo_data['photo_path']))
    ? $photo_data['photo_path']
    : 'assets/default_user.png';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Coach Dashboard - FitTrack Pro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Poppins:wght@500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --coach-primary: #1a365d;
            --coach-secondary: #2d5aa0;
            --coach-accent: #4fd1c7;
            --coach-gold: #f6ad55;
            --coach-dark: #0f1419;
            --coach-light: #e2e8f0;
            --coach-success: #48bb78;
            --coach-shadow: 0 10px 25px rgba(26, 54, 93, 0.15);
            --coach-glow: 0 0 20px rgba(79, 209, 199, 0.3);
            --header-height: 70px;
            --sidebar-width: 280px;
            --text-primary: #ffffff;
            --text-secondary: rgba(255, 255, 255, 0.8);
            --border-color: rgba(79, 209, 199, 0.1);
            --hover-bg: rgba(79, 209, 199, 0.15);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* Top Navigation Bar */
        .navbar-coach {
            background: linear-gradient(135deg, var(--coach-primary) 0%, var(--coach-secondary) 50%, var(--coach-accent) 100%) !important;
            box-shadow: 
                0 4px 20px rgba(26, 54, 93, 0.15),
                0 1px 3px rgba(0, 0, 0, 0.1),
                inset 0 1px 0 rgba(255, 255, 255, 0.1);
            height: var(--header-height);
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1030;
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(79, 209, 199, 0.2);
        }

        .navbar-coach::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: 
                radial-gradient(circle at 15% 50%, rgba(79, 209, 199, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 85% 50%, rgba(246, 173, 85, 0.08) 0%, transparent 50%);
            pointer-events: none;
        }

        .navbar-coach > * {
            position: relative;
            z-index: 1;
        }

        .brand-section {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 0 2rem;
        }

        .brand-logo {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, var(--coach-gold) 0%, #ffd700 100%);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 1.2rem;
            box-shadow: 0 4px 15px rgba(246, 173, 85, 0.3);
        }

        .fittrack-glow {
            font-family: 'Poppins', sans-serif;
            font-size: 1.4rem;
            font-weight: 800;
            background: linear-gradient(135deg, var(--coach-gold) 0%, #ffd700 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            filter: drop-shadow(0 2px 4px rgba(246, 173, 85, 0.3));
        }

        .fittrack-subtitle {
            font-size: 0.8rem;
            color: rgba(255, 255, 255, 0.8);
            font-weight: 500;
        }

        .search-container {
            flex: 1;
            max-width: 600px;
            margin: 0 auto;
            position: relative;
            padding: 0 2rem;
        }

        .search-input {
            background: rgba(255, 255, 255, 0.1) !important;
            border: 1px solid rgba(255, 255, 255, 0.2) !important;
            border-radius: 25px !important;
            color: #ffffff !important;
            padding: 0.75rem 1.5rem !important;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            backdrop-filter: blur(10px);
        }

        .search-input::placeholder {
            color: rgba(255, 255, 255, 0.7) !important;
        }

        .search-input:focus {
            background: rgba(255, 255, 255, 0.15) !important;
            border-color: var(--coach-accent) !important;
            box-shadow: 0 0 0 3px rgba(79, 209, 199, 0.2) !important;
            outline: none !important;
            transform: scale(1.02);
        }

        .profile-section {
            padding: 0 1.5rem;
        }

        .profile-dropdown {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 25px;
            padding: 0.5rem 1rem;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border: 1px solid rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .profile-dropdown:hover {
            background: rgba(79, 209, 199, 0.2);
            transform: translateY(-1px);
            box-shadow: 0 8px 25px rgba(79, 209, 199, 0.15);
            border-color: rgba(79, 209, 199, 0.3);
            color: inherit;
            text-decoration: none;
        }

        .profile-avatar {
            width: 36px;
            height: 36px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            transition: all 0.3s ease;
            object-fit: cover;
        }

        .profile-name {
            font-weight: 600;
            font-size: 0.9rem;
            color: rgba(255, 255, 255, 0.95);
        }

        /* Sidebar Navigation */
        .sidebar-nav {
            position: fixed;
            top: var(--header-height);
            left: 0;
            width: var(--sidebar-width);
            height: calc(100vh - var(--header-height));
            background: linear-gradient(180deg, var(--coach-primary) 0%, var(--coach-secondary) 70%, var(--coach-accent) 100%);
            backdrop-filter: blur(20px);
            border-right: 1px solid var(--border-color);
            overflow-y: auto;
            z-index: 1020;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: var(--coach-shadow);
        }

        .sidebar-nav::before {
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

        .sidebar-nav::-webkit-scrollbar {
            width: 4px;
        }

        .sidebar-nav::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 2px;
        }

        .sidebar-nav::-webkit-scrollbar-thumb {
            background: rgba(79, 209, 199, 0.5);
            border-radius: 2px;
        }

        .nav-section {
            padding: 25px 0;
            position: relative;
            z-index: 2;
        }

        .nav-section-title {
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 1px;
            margin: 0 25px 15px;
            padding-bottom: 8px;
            border-bottom: 1px solid var(--border-color);
        }

        .sidebar-nav .nav-link {
            color: var(--text-secondary);
            padding: 15px 25px;
            margin: 4px 15px;
            border-radius: 12px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 500;
            position: relative;
            overflow: hidden;
            border: 1px solid transparent;
            backdrop-filter: blur(10px);
        }

        .sidebar-nav .nav-link::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.1) 0%, transparent 100%);
            opacity: 0;
            transition: opacity 0.3s ease;
            border-radius: 12px;
        }

        .sidebar-nav .nav-link i {
            font-size: 1.1rem;
            position: relative;
            z-index: 2;
            transition: all 0.3s ease;
            width: 20px;
            text-align: center;
            opacity: 0.9;
        }

        .sidebar-nav .nav-link span {
            position: relative;
            z-index: 2;
        }

        .sidebar-nav .nav-link:hover {
            background: var(--hover-bg);
            color: var(--text-primary);
            transform: translateX(8px) scale(1.02);
            border-color: rgba(79, 209, 199, 0.3);
            box-shadow: 
                0 8px 25px rgba(79, 209, 199, 0.2),
                0 0 20px rgba(79, 209, 199, 0.1);
            text-decoration: none;
        }

        .sidebar-nav .nav-link:hover::before {
            opacity: 1;
        }

        .sidebar-nav .nav-link:hover i {
            opacity: 1;
            transform: scale(1.1);
        }

        .sidebar-nav .nav-link.active {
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

        .sidebar-nav .nav-link.active i {
            opacity: 1;
            color: var(--coach-secondary);
        }

        .collapse .nav-link {
            margin-left: 30px;
            padding: 10px 20px 10px 50px;
            font-size: 0.85rem;
            color: var(--text-secondary);
            background: rgba(255, 255, 255, 0.05);
            border-left: 2px solid transparent;
            position: relative;
        }

        .collapse .nav-link::before {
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

        .collapse .nav-link:hover {
            background: var(--hover-bg);
            transform: translateX(3px);
            border-left-color: rgba(79, 209, 199, 0.3);
        }

        /* Main Content Area */
        .main-wrapper {
            margin-left: var(--sidebar-width);
            margin-top: var(--header-height);
            width: calc(100% - var(--sidebar-width));
            min-height: calc(100vh - var(--header-height));
            padding: 30px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        /* Search Results */
        #coachFeatureList {
            max-height: 300px;
            overflow-y: auto;
            box-shadow: 
                0 10px 40px rgba(26, 54, 93, 0.2),
                0 0 20px rgba(79, 209, 199, 0.1);
            border-radius: 12px;
            border: 1px solid rgba(79, 209, 199, 0.3);
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            margin-top: 0.5rem;
            z-index: 9999;
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            display: none;
        }

        #coachFeatureList .list-group-item {
            cursor: pointer;
            font-weight: 500;
            color: var(--coach-primary);
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            border: none;
            background: transparent;
            padding: 0.75rem 1.25rem;
            border-radius: 8px;
            margin: 0 0.5rem;
            position: relative;
        }

        #coachFeatureList .list-group-item:hover {
            background: linear-gradient(135deg, var(--coach-accent) 0%, var(--coach-secondary) 100%);
            color: #ffffff;
            transform: translateX(8px);
            box-shadow: 0 4px 15px rgba(79, 209, 199, 0.2);
        }

        .dropdown-menu {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(79, 209, 199, 0.3);
            border-radius: 12px;
            box-shadow: 
                0 10px 40px rgba(26, 54, 93, 0.15),
                0 0 20px rgba(79, 209, 199, 0.1);
            padding: 0.5rem 0;
            margin-top: 0.5rem;
        }

        .dropdown-item {
            color: var(--coach-primary);
            font-weight: 500;
            padding: 0.75rem 1.25rem;
            transition: all 0.2s ease;
            border-radius: 8px;
            margin: 0 0.5rem;
        }

        .dropdown-item:hover {
            background: linear-gradient(135deg, var(--coach-accent) 0%, var(--coach-secondary) 100%);
            color: #ffffff;
            transform: translateX(4px);
        }

        /* Mobile Menu Button */
        .mobile-menu-btn {
            position: fixed;
            top: 15px;
            left: 15px;
            z-index: 1051;
            width: 50px;
            height: 50px;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--coach-primary) 0%, var(--coach-secondary) 100%);
            border: none;
            color: white;
            font-size: 1.2rem;
            box-shadow: 0 8px 25px rgba(26, 54, 93, 0.3);
            transition: all 0.3s ease;
            display: none;
        }

        .mobile-menu-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 30px rgba(26, 54, 93, 0.4);
        }

        /* Mobile Responsiveness */
        @media (max-width: 768px) {
            .mobile-menu-btn {
                display: block;
            }

            .brand-section {
                display: none;
            }
            
            .search-container {
                padding: 0 1rem;
                max-width: 200px;
            }
            
            .profile-section {
                padding: 0 1rem;
            }
            
            .profile-dropdown {
                padding: 0.4rem 0.8rem;
            }
            
            .profile-name {
                display: none;
            }
            
            .sidebar-nav {
                transform: translateX(-100%);
                transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            }
            
            .sidebar-nav.show {
                transform: translateX(0);
                box-shadow: 20px 0 50px rgba(0, 0, 0, 0.3);
            }
            
            .main-wrapper {
                margin-left: 0;
                width: 100%;
            }
        }

        /* Animations */
        @keyframes slideInRight {
            from {
                opacity: 0;
                transform: translateX(30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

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

        .sidebar-nav .nav-item {
            animation: slideInRight 0.3s ease forwards;
        }

        .sidebar-nav .nav-item:nth-child(1) { animation-delay: 0.1s; }
        .sidebar-nav .nav-item:nth-child(2) { animation-delay: 0.2s; }
        .sidebar-nav .nav-item:nth-child(3) { animation-delay: 0.3s; }
        .sidebar-nav .nav-item:nth-child(4) { animation-delay: 0.4s; }
        .sidebar-nav .nav-item:nth-child(5) { animation-delay: 0.5s; }

        .main-wrapper > * {
            animation: fadeInUp 0.5s ease forwards;
        }
    </style>
</head>
<body>

<!-- Mobile Menu Button -->
<button class="mobile-menu-btn d-md-none" type="button" onclick="toggleSidebar()">
    <i class="bi bi-list"></i>
</button>

<!-- Top Navigation Bar -->
<nav class="navbar navbar-coach navbar-expand-lg">
    <!-- Brand Section -->
    <div class="brand-section d-none d-lg-flex">
        <div class="brand-logo">F</div>
        <div>
            <div class="fittrack-glow">FitTrack Pro</div>
            <div class="fittrack-subtitle">Coach Portal</div>
        </div>
    </div>

    <!-- Search Container -->
    <div class="search-container">
        <input class="form-control search-input" 
               type="text" 
               placeholder="Search features, clients, reports..." 
               id="coachSearch" 
               aria-label="Search">
        <ul id="coachFeatureList" class="list-group"></ul>
    </div>

    <!-- Profile Section -->
    <div class="profile-section">
        <div class="dropdown">
            <a class="profile-dropdown dropdown-toggle" 
               href="#" 
               role="button" 
               data-bs-toggle="dropdown" 
               aria-expanded="false">
                <img src="<?= htmlspecialchars($photo_path) ?>" 
                     alt="Coach Profile" 
                     class="rounded-circle profile-avatar">
                <div class="d-none d-sm-block">
                    <div class="profile-name"><?= htmlspecialchars($coach_name) ?></div>
                </div>
            </a>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item d-flex align-items-center gap-2" href="coach_profile.php">
                    <i class="bi bi-person-circle"></i> My Profile
                </a></li>
             
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item d-flex align-items-center gap-2 text-danger" href="logout.php">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </a></li>
            </ul>
        </div>
    </div>
</nav>

<!-- Sidebar Navigation -->
<nav id="sidebarMenu" class="sidebar-nav">
    <div class="nav-section">
        <div class="nav-section-title">Dashboard</div>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link active" href="coachdashboard.php">
                    <i class="bi bi-speedometer2"></i>
                    <span>Overview</span>
                </a>
            </li>
        </ul>
    </div>

 <div class="nav-section">
    <div class="nav-section-title">Client Management</div>
    <ul class="nav flex-column">
        <li class="nav-item">
            <a class="nav-link" data-bs-toggle="collapse" href="#clientsMenu" role="button" aria-expanded="false">
                <i class="bi bi-people-fill"></i>
                <span>Clients</span>
                <i class="bi bi-chevron-down ms-auto"></i>
            </a>
            <div class="collapse" id="clientsMenu">
                <ul class="list-unstyled">
                    <li>
                        <a href="coach_chats.php" class="nav-link">
                            <i class="bi bi-chat-dots-fill"></i>
                            <span>Messages</span>
                        </a>
                    </li>

                    <?php
                    // Fetch subscribed clients dynamically
                    $coach_id = $_SESSION['coach_id'];
                    $sub_query = "
                        SELECT u.id, u.name 
                        FROM user_plans p
                        JOIN users u ON p.user_id = u.id
                        WHERE p.coach_id = $coach_id 
                          AND p.status = 'active' 
                          AND p.end_date >= CURDATE()
                        ORDER BY u.name ASC
                    ";
                    $sub_users = mysqli_query($conn, $sub_query);

                    if (mysqli_num_rows($sub_users) > 0) {
                        echo '<li class="nav-item">';
                        echo '<span class="nav-link text-muted small">Workouts</span>';
                        echo '<ul class="list-unstyled ms-3">';
                        while ($su = mysqli_fetch_assoc($sub_users)) {
                            echo '<li><a href="viewuserworkouts.php?id='.$su['id'].'" class="nav-link">';
                            echo '<i class="bi bi-activity"></i> '.$su['name'].'</a></li>';
                        }
                        echo '</ul></li>';

                        // Reset pointer to reuse same query result
                        mysqli_data_seek($sub_users, 0);

                        echo '<li class="nav-item">';
                        echo '<span class="nav-link text-muted small">Meals</span>';
                        echo '<ul class="list-unstyled ms-3">';
                        while ($su = mysqli_fetch_assoc($sub_users)) {
                            echo '<li><a href="viewusermeals.php?id='.$su['id'].'" class="nav-link">';
                            echo '<i class="bi bi-egg-fried"></i> '.$su['name'].'</a></li>';
                        }
                        echo '</ul></li>';
                    } else {
                        echo '<li><span class="nav-link text-muted">No Active Clients</span></li>';
                    }
                    ?>
                </ul>
            </div>
        </li>
    </ul>
</div>
<div class="nav-section">
    <div class="nav-section-title">User Management</div>
    <ul class="nav flex-column">
        <li class="nav-item">
            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'view_user_profiles.php' ? 'active' : '' ?>" 
               href="view_user_profiles.php">
                <i class="bi bi-person-lines-fill"></i>
                <span>View User Profiles</span>
            </a>
        </li>
    </ul>
</div>



    <div class="nav-section">
        <div class="nav-section-title">Program Management</div>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link" data-bs-toggle="collapse" href="#plansMenu" role="button" aria-expanded="false">
                    <i class="bi bi-clipboard2-check-fill"></i>
                    <span>Assign Plans</span>
                    <i class="bi bi-chevron-down ms-auto"></i>
                </a>
                <div class="collapse" id="plansMenu">
                    <ul class="list-unstyled">
                        <li><a href="assignworkoutplan.php" class="nav-link">
                            <i class="bi bi-lightning-charge-fill"></i>
                            <span>Workout Plans</span>
                        </a></li>
                        <li><a href="assigndietplan.php" class="nav-link">
                            <i class="bi bi-egg-fried"></i>
                            <span>Diet Plans</span>
                        </a></li>
                    </ul>
                </div>
            </li>
        </ul>
    </div>

    <div class="nav-section">
        <div class="nav-section-title">Account</div>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link" href="coach_profile.php">
                    <i class="bi bi-person-circle"></i>
                    <span>My Profile</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="logout.php">
                    <i class="bi bi-box-arrow-right"></i>
                    <span>Logout</span>
                </a>
            </li>
        </ul>
    </div>
</nav>

<!-- Main Content Area -->
<div class="main-wrapper">
    <!-- Page-specific content will go here -->
    <?php if (isset($page_content)) { echo $page_content; } ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Enhanced Search Features
const coachFeatures = {
    "Dashboard": "coachdashboard.php",
    "Overview": "coachdashboard.php",
    "View Profiles": "view_user_profiles.php",
    "Client Profiles": "view_user_profiles.php",
    "Coach Chats": "coach_chats.php", 
    "Messages": "coach_chats.php",
    "Chat with Users": "coach_chats.php",
    "Assign Workout Plan": "assignworkoutplan.php",
    "Workout Plan": "assignworkoutplan.php",
    "Workout Plans": "assignworkoutplan.php",
    "Assign Diet Plan": "assigndietplan.php",
    "Diet Plan": "assigndietplan.php",
    "Diet Plans": "assigndietplan.php",
    "View User Workouts": "viewuserworkouts.php",
    "User Workouts": "viewuserworkouts.php",
    "Workout Logs": "viewuserworkouts.php",
    "View User Meals": "viewusermeals.php",
    "User Meals": "viewusermeals.php",
    "Nutrition Logs": "viewusermeals.php",
    "View User Progress": "view_user_progress.php",
    "User Progress": "view_user_progress.php",
    "Progress Tracking": "view_user_progress.php",
    "My Profile": "coach_profile.php",
    "Profile": "coach_profile.php",
    "Logout": "logout.php"
};

function initializeSearch() {
    const searchInput = document.getElementById("coachSearch");
    const resultList = document.getElementById("coachFeatureList");

    if (!searchInput || !resultList) return;

    searchInput.addEventListener("input", function () {
        const query = this.value.toLowerCase().trim();
        resultList.innerHTML = "";
        
        if (!query) {
            resultList.style.display = "none";
            return;
        }
        
        const matches = Object.keys(coachFeatures).filter(feature => 
            feature.toLowerCase().includes(query)
        );
        
        if (matches.length > 0) {
            matches.slice(0, 6).forEach(feature => {
                const li = document.createElement("li");
                li.className = "list-group-item";
                li.innerHTML = `<i class="bi bi-search me-2"></i>${feature}`;
                li.addEventListener("click", function() {
                    window.location.href = coachFeatures[feature];
                });
                resultList.appendChild(li);
            });
            resultList.style.display = "block";
        } else {
            resultList.innerHTML = `<li class="list-group-item text-muted">
                <i class="bi bi-exclamation-circle me-2"></i>No results found
            </li>`;
            resultList.style.display = "block";
        }
    });

    // Keyboard navigation
    searchInput.addEventListener("keydown", function(e) {
        const items = resultList.querySelectorAll('.list-group-item:not(.text-muted)');
        const activeItem = resultList.querySelector('.list-group-item.active');
        let currentIndex = Array.from(items).indexOf(activeItem);
        
        switch(e.key) {
            case 'ArrowDown':
                e.preventDefault();
                if (activeItem) activeItem.classList.remove('active');
                currentIndex = (currentIndex + 1) % items.length;
                if (items[currentIndex]) items[currentIndex].classList.add('active');
                break;
            case 'ArrowUp':
                e.preventDefault();
                if (activeItem) activeItem.classList.remove('active');
                currentIndex = currentIndex <= 0 ? items.length - 1 : currentIndex - 1;
                if (items[currentIndex]) items[currentIndex].classList.add('active');
                break;
            case 'Enter':
                e.preventDefault();
                if (activeItem) activeItem.click();
                break;
            case 'Escape':
                resultList.style.display = "none";
                break;
        }
    });

    document.addEventListener("click", function(event) {
        if (!searchInput.contains(event.target) && !resultList.contains(event.target)) {
            resultList.style.display = "none";
        }
    });
}

// Sidebar toggle
function toggleSidebar() {
    document.getElementById("sidebarMenu")?.classList.toggle("show");
}

// Highlight active page
function setActiveMenuItem() {
    const currentPage = window.location.pathname.split('/').pop();
    document.querySelectorAll('.sidebar-nav .nav-link[href]').forEach(link => {
        if (link.getAttribute('href') === currentPage) {
            link.classList.add('active');
            const collapse = link.closest('.collapse');
            if (collapse) collapse.classList.add('show');
        }
    });
}

// Close mobile sidebar after clicking
function initializeMobileMenu() {
    document.querySelectorAll('.sidebar-nav .nav-link[href]').forEach(link => {
        link.addEventListener('click', function() {
            if (window.innerWidth <= 768) {
                document.getElementById("sidebarMenu")?.classList.remove("show");
            }
        });
    });
}

// Ensure sidebar closes on resize
function handleResize() {
    window.addEventListener('resize', () => {
        if (window.innerWidth > 768) {
            document.getElementById("sidebarMenu")?.classList.remove("show");
        }
    });
}

// Auto-expand parent collapses if needed
function handleCollapseStates() {
    const activeLink = document.querySelector('.sidebar-nav .nav-link.active');
    if (activeLink) {
        const collapse = activeLink.closest('.collapse');
        if (collapse) collapse.classList.add('show');
    }
}

// Init all
document.addEventListener("DOMContentLoaded", function() {
    initializeSearch();
    setActiveMenuItem();
    initializeMobileMenu();
    handleResize();
    handleCollapseStates();
});
</script>


</body>
</html>