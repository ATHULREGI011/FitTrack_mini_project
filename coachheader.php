<?php
if (!isset($_SESSION['coach_id'])) {
    header("Location: login.php");
    exit();
}

$coach_id = $_SESSION['coach_id'];
$coach_name = $_SESSION['user_name'] ?? "Coach";

$photo_query = mysqli_query($conn, "SELECT photo_path FROM user_profile WHERE user_id = $coach_id LIMIT 1");
$photo_data = mysqli_fetch_assoc($photo_query);
$photo_path = (!empty($photo_data['photo_path']) && file_exists($photo_data['photo_path'])) 
    ? $photo_data['photo_path'] 
    : 'assets/default_user.png';
?>

<!-- 🌟 Enhanced Styles -->
<style>
    :root {
        --header-height: 70px; /* Matches sidebar offset */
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
    
    .fittrack-glow {
        font-family: 'Poppins', sans-serif;
        font-size: 1.75rem;
        font-weight: 800;
        background: linear-gradient(135deg, var(--coach-gold) 0%, #ffd700 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        text-shadow: 0 0 8px rgba(246, 173, 85, 0.4), 0 0 16px rgba(79, 209, 199, 0.3);
        text-align: center;
        padding: 0;
        margin: 0;
        letter-spacing: 0.05em;
        text-transform: uppercase;
        position: relative;
        filter: drop-shadow(0 2px 4px rgba(246, 173, 85, 0.3));
    }
    
    .fittrack-subtitle {
        font-family: 'Inter', sans-serif;
        font-size: 0.65rem;
        font-weight: 600;
        color: rgba(255, 255, 255, 0.8);
        text-align: center;
        letter-spacing: 0.15em;
        text-transform: uppercase;
        margin-top: -2px;
    }
    
    .navbar-coach {
        background: linear-gradient(135deg, var(--coach-primary) 0%, var(--coach-secondary) 50%, var(--coach-accent) 100%) !important;
        box-shadow: 
            0 4px 20px rgba(26, 54, 93, 0.15),
            0 1px 3px rgba(0, 0, 0, 0.1),
            inset 0 1px 0 rgba(255, 255, 255, 0.1);
        height: var(--header-height);
        display: flex;
        align-items: center;
        border-bottom: 1px solid rgba(79, 209, 199, 0.2);
        backdrop-filter: blur(10px);
        position: relative;
        overflow: hidden;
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
        min-width: 240px;
        max-width: 280px;
        width: 16.666667%;
        background: rgba(255, 255, 255, 0.05);
        backdrop-filter: blur(10px);
        border-right: 1px solid rgba(79, 209, 199, 0.2);
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        padding: 0 1rem;
        position: relative;
    }
    
    .brand-section::after {
        content: '';
        position: absolute;
        right: 0;
        top: 20%;
        bottom: 20%;
        width: 1px;
        background: linear-gradient(180deg, transparent 0%, var(--coach-gold) 50%, transparent 100%);
    }
    
    .search-container {
        flex: 1;
        max-width: 600px;
        margin: 0 auto;
        padding: 0 2rem;
        position: relative;
    }
    
    .search-input {
        background: rgba(255, 255, 255, 0.1) !important;
        border: 1px solid rgba(255, 255, 255, 0.2) !important;
        border-radius: 25px !important;
        color: #ffffff !important;
        font-family: 'Inter', sans-serif;
        font-weight: 500;
        padding: 0.75rem 1.5rem !important;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        backdrop-filter: blur(10px);
        box-shadow: 
            inset 0 1px 2px rgba(0, 0, 0, 0.1),
            0 0 0 0 rgba(79, 209, 199, 0);
    }
    
    .search-input::placeholder {
        color: rgba(255, 255, 255, 0.7) !important;
        font-weight: 400;
    }
    
    .search-input:focus {
        background: rgba(255, 255, 255, 0.15) !important;
        border-color: var(--coach-accent) !important;
        box-shadow: 
            inset 0 1px 2px rgba(0, 0, 0, 0.1),
            0 0 0 3px rgba(79, 209, 199, 0.2),
            0 0 20px rgba(79, 209, 199, 0.1) !important;
        outline: none !important;
        transform: scale(1.02);
    }
    
    .navbar-coach .nav-link,
    .navbar-coach .navbar-brand,
    .navbar-coach .dropdown-toggle {
        color: rgba(255, 255, 255, 0.95) !important;
        font-family: 'Inter', sans-serif;
        font-weight: 500;
        transition: all 0.3s ease;
    }
    
    .profile-section {
        padding: 0 1.5rem;
        display: flex;
        align-items: center;
    }
    
    .profile-dropdown {
        background: rgba(255, 255, 255, 0.1);
        border-radius: 25px;
        padding: 0.5rem 1rem;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        border: 1px solid rgba(255, 255, 255, 0.15);
        backdrop-filter: blur(10px);
    }
    
    .profile-dropdown:hover {
        background: rgba(79, 209, 199, 0.2) !important;
        transform: translateY(-1px);
        box-shadow: 0 8px 25px rgba(79, 209, 199, 0.15);
        border-color: rgba(79, 209, 199, 0.3);
    }
    
    .profile-dropdown .nav-link {
        padding: 0 !important;
        display: flex;
        align-items: center;
        gap: 0.75rem;
        font-weight: 600;
    }
    
    .profile-avatar {
        width: 36px;
        height: 36px;
        border: 2px solid rgba(255, 255, 255, 0.3);
        transition: all 0.3s ease;
        object-fit: cover;
    }
    
    .profile-dropdown:hover .profile-avatar {
        border-color: var(--coach-gold);
        transform: scale(1.05);
        box-shadow: 0 0 10px rgba(246, 173, 85, 0.3);
    }
    
    .profile-name {
        font-weight: 600;
        font-size: 0.9rem;
        color: rgba(255, 255, 255, 0.95);
    }
    
    .navbar-coach .dropdown-menu {
        background: rgba(255, 255, 255, 0.95) !important;
        backdrop-filter: blur(20px);
        border: 1px solid rgba(79, 209, 199, 0.3) !important;
        border-radius: 12px !important;
        box-shadow: 
            0 10px 40px rgba(26, 54, 93, 0.15),
            0 0 20px rgba(79, 209, 199, 0.1);
        padding: 0.5rem 0;
        margin-top: 0.5rem;
        z-index: 9999 !important;
        position: absolute !important;
    }
    
    .navbar-coach .dropdown-item {
        color: var(--coach-primary) !important;
        font-weight: 500;
        padding: 0.75rem 1.25rem;
        transition: all 0.2s ease;
        border-radius: 8px;
        margin: 0 0.5rem;
    }
    
    .navbar-coach .dropdown-item:hover {
        background: linear-gradient(135deg, var(--coach-accent) 0%, var(--coach-secondary) 100%) !important;
        color: #ffffff !important;
        transform: translateX(4px);
    }
    
    .navbar-coach .dropdown-item:active {
        background: var(--coach-primary) !important;
        color: #fff !important;
    }
    
    #coachFeatureList {
        max-height: 300px;
        overflow-y: auto;
        box-shadow: 
            0 10px 40px rgba(26, 54, 93, 0.2),
            0 0 20px rgba(79, 209, 199, 0.1);
        border-radius: 12px !important;
        border: 1px solid rgba(79, 209, 199, 0.3);
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(20px);
        margin-top: 0.5rem;
        z-index: 9999 !important;
        position: absolute !important;
    }
    
    #coachFeatureList .list-group-item {
        cursor: pointer;
        font-weight: 500;
        color: var(--coach-primary) !important;
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        border: none !important;
        background: transparent !important;
        padding: 0.75rem 1.25rem;
        border-radius: 8px !important;
        margin: 0 0.5rem;
        position: relative;
    }
    
    #coachFeatureList .list-group-item::before {
        content: '';
        position: absolute;
        left: 0;
        top: 50%;
        transform: translateY(-50%);
        width: 3px;
        height: 0;
        background: var(--coach-gold);
        border-radius: 2px;
        transition: height 0.2s ease;
    }
    
    #coachFeatureList .list-group-item:hover {
        background: linear-gradient(135deg, var(--coach-accent) 0%, var(--coach-secondary) 100%) !important;
        color: #ffffff !important;
        transform: translateX(8px);
        box-shadow: 0 4px 15px rgba(79, 209, 199, 0.2);
    }
    
    #coachFeatureList .list-group-item:hover::before {
        height: 60%;
    }
    
    /* Custom Scrollbar for Search Results */
    #coachFeatureList::-webkit-scrollbar {
        width: 4px;
    }
    
    #coachFeatureList::-webkit-scrollbar-track {
        background: rgba(79, 209, 199, 0.1);
        border-radius: 2px;
    }
    
    #coachFeatureList::-webkit-scrollbar-thumb {
        background: rgba(79, 209, 199, 0.5);
        border-radius: 2px;
    }
    
    #coachFeatureList::-webkit-scrollbar-thumb:hover {
        background: rgba(79, 209, 199, 0.8);
    }
    
    /* Mobile Responsive */
    @media (max-width: 768px) {
        .fittrack-glow,
        .brand-section {
            display: none !important;
        }
        
        .search-container {
            padding: 0 1rem;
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
        
        .navbar-coach {
            padding: 0 !important;
        }
    }
    
    @media (max-width: 576px) {
        .search-container {
            padding: 0 0.5rem;
        }
        
        .search-input {
            font-size: 0.9rem;
            padding: 0.6rem 1.2rem !important;
        }
    }
    
    /* Loading Animation */
    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(-10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    #coachFeatureList .list-group-item {
        animation: fadeIn 0.2s ease-out;
    }
    
    /* Focus States */
    .profile-dropdown:focus-within {
        box-shadow: 0 0 0 3px rgba(79, 209, 199, 0.3);
    }
    
    .navbar-coach .dropdown-item:focus {
        outline: 2px solid var(--coach-gold);
        outline-offset: -2px;
    }
</style>

<!-- 🔥 Enhanced Top Navigation -->
<nav class="navbar navbar-coach flex-md-nowrap p-0 shadow">

    <!-- 🟪 Enhanced Sidebar Branding Section -->
    <div class="brand-section d-none d-md-flex">
        <div class="fittrack-glow">FitTrack</div>
        <div class="fittrack-subtitle">Coach Portal</div>
    </div>

    <!-- 🔍 Enhanced Search Box -->
    <div class="search-container">
        <input class="form-control search-input" type="text" placeholder="🔍 Search..." id="coachSearch" aria-label="Search">
        <ul id="coachFeatureList" class="list-group position-absolute w-100" style="top: 100%; left: 0; display: none; z-index: 9999;"></ul>
    </div>

    <!-- 🧑‍🏫 Enhanced Profile Dropdown -->
    <div class="profile-section">
        <div class="profile-dropdown dropdown">
            <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                <img src="<?= $photo_path ?>" alt="Coach" class="rounded-circle profile-avatar">
                <span class="profile-name"><?= htmlspecialchars($coach_name) ?></span>
            </a>
            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                <li><a class="dropdown-item" href="logout.php">🚪 Logout</a></li>
            </ul>
        </div>
    </div>
</nav>

<!-- 🔍 Enhanced Coach Search Script -->
<script>
const coachFeatures = {
    "Dashboard": "coachdashboard.php",
    "View Profiles": "view_user_profiles.php",
    "Coach Chats": "coach_chats.php",
    "Assign Workout Plan": "assignworkoutplan.php",
    "Assign Diet Plan": "assigndietplan.php",
    "View User Workouts": "viewuserworkouts.php",
    "View User Meals": "viewusermeals.php",
    "View User Progress": "view_user_progress.php",
    "Logout": "logout.php"
};

const input = document.getElementById("coachSearch");
const resultList = document.getElementById("coachFeatureList");

input?.addEventListener("input", function () {
    const query = this.value.toLowerCase().trim();
    resultList.innerHTML = "";
    
    if (!query) {
        resultList.style.display = "none";
        return;
    }

    let matchCount = 0;
    const matches = [];
    
    // Find matches
    for (const feature in coachFeatures) {
        if (feature.toLowerCase().includes(query)) {
            matches.push(feature);
            matchCount++;
        }
    }
    
    // Sort matches by relevance (exact matches first)
    matches.sort((a, b) => {
        const aIndex = a.toLowerCase().indexOf(query);
        const bIndex = b.toLowerCase().indexOf(query);
        if (aIndex === 0 && bIndex !== 0) return -1;
        if (bIndex === 0 && aIndex !== 0) return 1;
        return a.localeCompare(b);
    });
    
    // Create list items
    matches.forEach((feature, index) => {
        const li = document.createElement("li");
        li.className = "list-group-item list-group-item-action";
        li.textContent = feature;
        li.style.animationDelay = `${index * 50}ms`;
        li.onclick = () => {
            window.location.href = coachFeatures[feature];
        };
        resultList.appendChild(li);
    });

    resultList.style.display = matchCount > 0 ? "block" : "none";
});

// Enhanced keyboard navigation
input?.addEventListener("keydown", function(e) {
    const items = resultList.querySelectorAll('.list-group-item');
    const activeItem = resultList.querySelector('.list-group-item.active');
    let currentIndex = Array.from(items).indexOf(activeItem);
    
    switch(e.key) {
        case 'ArrowDown':
            e.preventDefault();
            if (activeItem) activeItem.classList.remove('active');
            currentIndex = (currentIndex + 1) % items.length;
            if (items[currentIndex]) {
                items[currentIndex].classList.add('active');
                items[currentIndex].scrollIntoView({ block: 'nearest' });
            }
            break;
        case 'ArrowUp':
            e.preventDefault();
            if (activeItem) activeItem.classList.remove('active');
            currentIndex = currentIndex <= 0 ? items.length - 1 : currentIndex - 1;
            if (items[currentIndex]) {
                items[currentIndex].classList.add('active');
                items[currentIndex].scrollIntoView({ block: 'nearest' });
            }
            break;
        case 'Enter':
            e.preventDefault();
            if (activeItem) {
                activeItem.click();
            } else if (items[0]) {
                items[0].click();
            }
            break;
        case 'Escape':
            resultList.style.display = "none";
            input.blur();
            break;
    }
});

// Close search results when clicking outside
document.addEventListener("click", (e) => {
    if (!input?.contains(e.target) && !resultList?.contains(e.target)) {
        resultList.style.display = "none";
    }
});

// Add some interactive feedback
input?.addEventListener("focus", function() {
    this.style.transform = "scale(1.02)";
});

input?.addEventListener("blur", function() {
    setTimeout(() => {
        this.style.transform = "scale(1)";
    }, 200);
});
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>