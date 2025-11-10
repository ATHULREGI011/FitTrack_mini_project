<?php
session_start();
include("db.php");

error_reporting(E_ALL);
ini_set('display_errors', 1);

// 🚫 Prevent browser caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

// ✅ Already logged in? Redirect to correct dashboard based on role
if (isset($_SESSION['admin_id'])) {
    header("Location: admindashboard.php");
    exit();
}
if (isset($_SESSION['coach_id'])) {
    header("Location: coachdashboard.php");
    exit();
}
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = "";

// 🔐 Handle login request
if (isset($_POST['login'])) {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];

    $query = mysqli_query($conn, "SELECT * FROM users WHERE email = '$email' LIMIT 1");

    if ($query && mysqli_num_rows($query) === 1) {
        $user = mysqli_fetch_assoc($query);

        if (password_verify($password, $user['password'])) {
            // ✅ Reset session to avoid role conflicts
            session_unset();

            // ✅ Set role and session data
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['role'] = $user['role']; // New role tracker

            // ✅ Set role-specific session ID
            if ($user['role'] === 'admin') {
                $_SESSION['admin_id'] = $user['id'];
                header("Location: admindashboard.php");
            } elseif ($user['role'] === 'coach') {
                $_SESSION['coach_id'] = $user['id'];
                header("Location: coachdashboard.php");
            } else {
                $_SESSION['user_id'] = $user['id'];
                header("Location: dashboard.php");
            }

            // ✅ Set "remember me" cookie (valid for 30 days)
            setcookie("remember_token", $user['id'] . ':' . hash('sha256', $user['password']), time() + (86400 * 30), "/");
            exit();
        } else {
            $error = "❌ Invalid password.";
        }
    } else {
        $error = "❌ User not found.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login - FitTrack</title>
    <link rel="stylesheet" href="login.css">

    <!-- 🔄 Reload if from back/forward browser cache -->
    <script>
        window.addEventListener("pageshow", function (event) {
            if (event.persisted || (performance && performance.navigation.type === 2)) {
                window.location.reload();
            }
        });
    </script>
</head>
<body>

<script>
    // 🧹 Clear form data on page load
    window.history.replaceState(null, "", window.location.href);
    window.onload = function () {
        document.querySelectorAll("input").forEach(input => input.value = "");
    };
</script>

<!-- 🌌 Particle Background -->
<div id="tsparticles"></div>

<!-- 📥 Login Box -->
<div class="login-box">
    <h2 class="glow-title">💪 Welcome to FitTrack</h2>
    <p>Track your goals. Transform your life.</p>

    <?php if (!empty($error)): ?>
        <p class='error'><?php echo htmlspecialchars($error); ?></p>
    <?php endif; ?>

    <form method="POST" autocomplete="off">
        <input type="email" name="email" placeholder="📧 Email" required autocomplete="off">
        <input type="password" name="password" placeholder="🔒 Password" required autocomplete="new-password">
        <button type="submit" name="login">🔓 Login</button>
    </form>

    <p>Don't have an account? <a href="register.php">Register here</a></p>
</div>

<!-- 🌌 tsParticles Script -->
<script src="https://cdn.jsdelivr.net/npm/tsparticles@2/tsparticles.bundle.min.js"></script>
<script>
    tsParticles.load("tsparticles", {
        fullScreen: { enable: true, zIndex: -1 },
        background: { color: "#000000" },
        particles: {
            number: { value: 60, density: { enable: true, area: 800 } },
            color: { value: "#00f2ff" },
            shape: { type: "circle" },
            opacity: { value: 0.3 },
            size: { value: { min: 1, max: 3 } },
            move: {
                enable: true,
                speed: 1,
                direction: "none",
                outModes: { default: "bounce" }
            },
            links: {
                enable: true,
                distance: 120,
                color: "#00f2ff",
                opacity: 0.2,
                width: 1
            }
        },
        detectRetina: true
    });
</script>

</body>
</html>
