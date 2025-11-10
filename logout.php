<?php
// ✅ Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 🚫 Prevent caching (back-button logout protection)
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

// 🔒 Unset all session variables
$_SESSION = [];

// 🔒 Delete session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// ❌ Delete the remember_token cookie
setcookie("remember_token", "", time() - 3600, "/");

// 🧹 Destroy the session
session_destroy();

// 🔁 Redirect to homepage or login page
header("Location: index.php"); // or use login.php if preferred
exit();
?>
