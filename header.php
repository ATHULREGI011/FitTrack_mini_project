<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include("db.php");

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

$user_name = $_SESSION['user_name'] ?? 'User';
$photo_path = (!empty($profile['photo_path']) && file_exists($profile['photo_path'])) ? $profile['photo_path'] : 'assets/default.jpg';
?>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">

<style>
    .navbar {
        background: linear-gradient(90deg, #0f2027, #203a43, #2c5364);
        border-bottom: 1px solid #ccc;
        z-index: 1030;
    }
    .fittrack-glow {
        font-size: 20px;
        font-weight: bold;
        color: #fff;
        text-shadow: 0 0 8px #0ff, 0 0 16px #0ff;
        white-space: nowrap;
    }
    .search-wrapper { position: relative; width: 100%; max-width: 400px; }
    .search-wrapper i.bi-search { position: absolute; left: 12px; top:50%; transform: translateY(-50%); color: #aaa; }
    .search-input { width:100%; padding-left:2rem; height:36px; border-radius:.375rem; border:none; background:#2c2c2c; color:white; }
    .search-input::placeholder { color: #ccc; }
    .search-input:focus { outline:none; background:#2c2c2c; box-shadow:0 0 0 2px #0d6efd50; }
    .dropdown-menu { background:#1e1e1e; color:#fff; border-radius:.5rem; border:1px solid #333; min-width:220px; }
    .dropdown-header { font-size:.875rem; color:#ccc; padding:.5rem 1rem; border-bottom:1px solid #444; background:#1a1a1a; text-align:center; }
    .dropdown-header img { width:48px; height:48px; border-radius:50%; margin-bottom:.5rem; border:2px solid #0d6efd; object-fit:cover; }
    .dropdown-item { color:#fff; padding:.5rem 1rem; }
    .dropdown-item:hover { background:#0d6efd; color:white; }
    .profile-pic { border-radius:50%; width:32px; height:32px; object-fit:cover; border:2px solid #00ffb8; }
    @media (max-width:768px){ .fittrack-glow { display:none; } }
</style>

<nav class="navbar navbar-expand-lg navbar-dark sticky-top px-3 py-2">
    <span class="fittrack-glow">FitTrack</span>
    <div class="mx-auto d-flex justify-content-center w-100">
        <div class="search-wrapper">
            <i class="bi bi-search"></i>
            <input id="featureSearch" class="search-input" type="text" placeholder="You can search here...">
            <ul id="featureList" class="list-group position-absolute w-100" style="top:100%; display:none;"></ul>
        </div>
    </div>
    <ul class="navbar-nav ms-auto">
        <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                <img src="<?= $photo_path ?>" alt="User" class="me-2 profile-pic">
                <span><?= htmlspecialchars($user_name) ?></span>
            </a>
            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                <li class="dropdown-header">
                    <img src="<?= $photo_path ?>" alt="User">
                    <div><strong><?= htmlspecialchars($user_name) ?></strong></div>
                    <small><?= htmlspecialchars($profile['email']) ?></small><br>
                    <span class="badge bg-secondary"><?= ucfirst($profile['role']) ?></span>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="user_profile.php"><i class="bi bi-person"></i> My Profile</a></li>
                <li><a class="dropdown-item" href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
            </ul>
        </li>
    </ul>
</nav>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
document.addEventListener("DOMContentLoaded", () => {
    // Search functionality
    const searchInput = document.getElementById("featureSearch");
    const suggestionBox = document.getElementById("featureList");

    searchInput?.addEventListener("input", function() {
        const val = this.value.trim();
        suggestionBox.innerHTML = "";
        if (!val) { suggestionBox.style.display="none"; return; }

        fetch(`search.php?q=${encodeURIComponent(val)}`)
        .then(res=>res.json())
        .then(data=>{
            suggestionBox.innerHTML = "";
            if(Array.isArray(data) && data.length>0){
                data.forEach(item=>{
                    const li = document.createElement("li");
                    li.className="list-group-item list-group-item-action";
                    li.textContent=item.name;
                    li.onclick = ()=>window.location.href=item.url;
                    suggestionBox.appendChild(li);
                });
                suggestionBox.style.display="block";
            } else { suggestionBox.style.display="none"; }
        }).catch(()=>{ suggestionBox.style.display="none"; });
    });

    document.addEventListener("click", e=>{
        if(!searchInput.contains(e.target) && !suggestionBox.contains(e.target)){
            suggestionBox.style.display="none";
        }
    });
});
</script>
