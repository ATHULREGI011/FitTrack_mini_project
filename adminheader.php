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
    SELECT email, photo_path FROM users WHERE id = {$_SESSION['admin_id']}
"));
?>

<!-- Bootstrap & Icons -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="adminstyle.css">

<style>
:root {
    --header-bg: #0f172a;
    --header-text: #e2e8f0;
    --header-accent: #8b5cf6;
    --header-accent-dark: #7c3aed;
    --header-border: rgba(255, 255, 255, 0.1);
    --header-shadow: 0 4px 20px rgba(0, 0, 0, 0.25);
    --search-bg: rgba(30, 41, 59, 0.8);
}

.admin-navbar {
    background: var(--header-bg) !important;
    color: var(--header-text) !important;
    border-bottom: 1px solid var(--header-border);
    box-shadow: var(--header-shadow);
    min-height: 56px;
    padding: 0.5rem 1rem;
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
}

.admin-navbar .navbar-brand {
    color: var(--header-text) !important;
    font-weight: 700;
    font-size: 1.4rem;
    letter-spacing: 0.05em;
    transition: all 0.3s ease;
    position: relative;
    padding: 0.5rem 0;
}

.admin-navbar .navbar-brand:hover {
    color: var(--header-accent) !important;
    transform: translateY(-1px);
}

.admin-navbar .navbar-brand::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    width: 0;
    height: 2px;
    background: linear-gradient(90deg, #6366f1, #8b5cf6);
    transition: width 0.3s ease;
}

.admin-navbar .navbar-brand:hover::after {
    width: 100%;
}

.admin-navbar .form-control {
    background: var(--search-bg);
    color: var(--header-text);
    border: 1px solid var(--header-border);
    box-shadow: 0 0 10px rgba(99, 102, 241, 0.1);
    padding: 0.5rem 1rem 0.5rem 2.5rem;
    font-size: 0.9rem;
    transition: all 0.3s ease;
    border-radius: 8px;
}

.admin-navbar .form-control:focus {
    border-color: var(--header-accent);
    box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.25);
    outline: none;
}

.admin-navbar .bi-search {
    color: var(--header-accent);
    pointer-events: none;
    font-size: 1rem;
    top: 50%;
    left: 12px;
    transform: translateY(-50%);
    z-index: 5;
}

#adminSearchResults {
    background: #1e293b;
    color: var(--header-text);
    border: 1px solid var(--header-border);
    max-height: 300px;
    overflow-y: auto;
    border-radius: 8px;
    z-index: 1000;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
    margin-top: 0.5rem;
}

#adminSearchResults li {
    padding: 0.75rem 1rem;
    border-bottom: 1px solid var(--header-border);
    font-size: 0.9rem;
    transition: all 0.2s ease;
}

#adminSearchResults li:hover {
    background: linear-gradient(135deg, rgba(99, 102, 241, 0.2), rgba(139, 92, 246, 0.2));
    color: #ffffff;
    cursor: pointer;
    transform: translateX(4px);
}

.admin-navbar .dropdown-menu {
    background: #1e293b;
    color: var(--header-text);
    border: 1px solid var(--header-border);
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
    border-radius: 8px;
    padding: 0.5rem;
}

.admin-navbar .dropdown-menu a {
    color: var(--header-text);
    border-radius: 6px;
    padding: 0.5rem 1rem;
    transition: all 0.2s ease;
}

.admin-navbar .dropdown-menu a:hover {
    background: linear-gradient(135deg, #6366f1, #8b5cf6);
    color: #ffffff;
    transform: translateX(4px);
}

.admin-navbar .dropdown-header {
    color: var(--header-accent);
    font-weight: 600;
    padding: 0.75rem 1rem 0.25rem;
}

.admin-navbar .dropdown-divider {
    border-color: var(--header-border);
    margin: 0.5rem 0;
}

.admin-navbar .nav-link,
.admin-navbar .dropdown-toggle {
    color: var(--header-text) !important;
    transition: all 0.3s ease;
}

.admin-navbar .dropdown-toggle:hover {
    color: var(--header-accent) !important;
}

.admin-navbar .nav-link .rounded-circle {
    border: 2px solid var(--header-accent);
    transition: all 0.3s ease;
    box-shadow: 0 0 10px rgba(139, 92, 246, 0.3);
}

.admin-navbar .nav-link:hover .rounded-circle {
    border-color: #a78bfa;
    box-shadow: 0 0 15px rgba(167, 139, 250, 0.5);
    transform: scale(1.05);
}

.badge-admin {
    background: linear-gradient(135deg, #10b981, #059669);
    color: #ffffff;
    font-size: 0.7rem;
    padding: 0.25rem 0.5rem;
    border-radius: 50px;
    box-shadow: 0 2px 8px rgba(16, 185, 129, 0.3);
}

/* Mobile menu button */
.navbar-toggler {
    border: 1px solid var(--header-border);
    padding: 0.25rem 0.5rem;
}

.navbar-toggler:focus {
    box-shadow: 0 0 0 2px rgba(139, 92, 246, 0.25);
}

.navbar-toggler-icon {
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 30 30'%3e%3cpath stroke='rgba%28167, 139, 250, 1%29' stroke-linecap='round' stroke-miterlimit='10' stroke-width='2' d='M4 7h22M4 15h22M4 23h22'/%3e%3c/svg%3e");
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .admin-navbar .navbar-brand {
        font-size: 1.2rem;
    }
    
    #adminSearch {
        margin-top: 0.5rem;
    }
}
</style>

<header class="navbar admin-navbar sticky-top p-0 shadow">
    <div class="container-fluid">
        <!-- Brand & Toggle -->
        <div class="d-flex align-items-center">
            <button class="navbar-toggler d-md-none me-2" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu" aria-controls="sidebarMenu" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <a class="navbar-brand" href="admindashboard.php">
                <i class="fas fa-shield-alt me-2"></i>FitTrack Admin
            </a>
        </div>

        <!-- Search -->
        <div class="d-flex align-items-center position-relative" id="adminSearch">
            <input 
                class="form-control" 
                type="text" 
                placeholder="Search admin features..." 
                id="adminSearchInput" 
                autocomplete="off"
                style="width: 300px;"
            >
            <i class="bi bi-search position-absolute"></i>
            <ul id="adminSearchResults" class="list-group position-absolute w-100" style="display: none; top: 100%; left: 0;"></ul>
        </div>

        <!-- Admin Dropdown -->
        <div class="navbar-nav">
            <div class="nav-item dropdown">
                <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" role="button" data-bs-toggle="dropdown">
                    <img src="<?= !empty($admin_info['photo_path']) && file_exists($admin_info['photo_path']) ? $admin_info['photo_path'] : 'assets/default.jpg'; ?>" 
                         alt="Admin" class="rounded-circle me-2" width="32" height="32">
                    <?= $admin_name ?>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li class="dropdown-header text-center">
                        <strong><?= $admin_name ?></strong><br>
                        <small><?= htmlspecialchars($admin_info['email']) ?></small><br>
                        <span class="badge-admin mt-1">Administrator</span>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="adminprofile.php"><i class="fas fa-user-cog me-2"></i>Profile & Settings</a></li>
                    <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></li>
                </ul>
            </div>
        </div>
    </div>
</header>

<!-- 🔍 Fuzzy Search Script -->
<script>
const searchInput = document.getElementById('adminSearchInput');
const resultsBox = document.getElementById('adminSearchResults');

searchInput.addEventListener('input', () => {
    const query = searchInput.value.trim();

    if (query.length === 0) {
        resultsBox.style.display = 'none';
        return;
    }

    fetch(`adminsearch.php?q=${encodeURIComponent(query)}`)
        .then(response => response.json())
        .then(data => {
            resultsBox.innerHTML = '';

            if (data.length === 0) {
                resultsBox.style.display = 'none';
                return;
            }

            data.forEach(item => {
                const li = document.createElement('li');
                li.className = 'list-group-item list-group-item-action';
                li.textContent = item.name;
                li.onclick = () => window.location.href = item.url;
                resultsBox.appendChild(li);
            });

            resultsBox.style.display = 'block';
        })
        .catch(error => {
            console.error('Search error:', error);
            resultsBox.style.display = 'none';
        });
});

document.addEventListener('click', (e) => {
    if (!searchInput.contains(e.target) && !resultsBox.contains(e.target)) {
        resultsBox.style.display = 'none';
    }
});
</script>