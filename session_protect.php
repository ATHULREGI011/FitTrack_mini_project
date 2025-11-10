<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include("db.php");

// Prevent caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

// Auto logout after inactivity
$timeout_duration = 1800;
if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY']) > $timeout_duration) {
    session_unset();
    session_destroy();
    header("Location: login.php?timeout=1");
    exit();
}
$_SESSION['LAST_ACTIVITY'] = time();

// Active session flags
$user_logged_in  = isset($_SESSION['user_id']);
$coach_logged_in = isset($_SESSION['coach_id']);
$admin_logged_in = isset($_SESSION['admin_id']);

// Auto login from cookie
if (!$user_logged_in && !$coach_logged_in && !$admin_logged_in && isset($_COOKIE['remember_token'])) {
    list($user_id, $hash) = explode(":", $_COOKIE['remember_token'], 2);
    $user_id = intval($user_id);

    $query = mysqli_query($conn, "SELECT * FROM users WHERE id = $user_id LIMIT 1");
    if ($query && mysqli_num_rows($query) === 1) {
        $user = mysqli_fetch_assoc($query);
        $valid = hash('sha256', $user['password']);

        if (hash_equals($valid, $hash)) {
            session_unset();
            $_SESSION['user_name'] = $user['name'];

            switch ($user['role']) {
                case 'admin':
                    $_SESSION['admin_id'] = $user['id'];
                    break;
                case 'coach':
                    $_SESSION['coach_id'] = $user['id'];
                    break;
                default:
                    $_SESSION['user_id'] = $user['id'];
                    break;
            }
        } else {
            setcookie("remember_token", "", time() - 3600, "/");
        }
    } else {
        setcookie("remember_token", "", time() - 3600, "/");
    }
}

// Role enforcement
if (isset($required_role)) {
    $has_access = false;
    if ($required_role === 'admin' && $admin_logged_in) $has_access = true;
    if ($required_role === 'coach' && $coach_logged_in) $has_access = true;
    if ($required_role === 'user'  && $user_logged_in)  $has_access = true;

    if (!$has_access) {
        header("Location: login.php?unauthorized=1");
        exit();
    }
}

// Multi-role allowance
if (isset($allowed_roles) && is_array($allowed_roles)) {
    $current_role = null;
    if ($admin_logged_in) $current_role = 'admin';
    elseif ($coach_logged_in) $current_role = 'coach';
    elseif ($user_logged_in)  $current_role = 'user';

    if (!in_array($current_role, $allowed_roles)) {
        header("Location: login.php?unauthorized=1");
        exit();
    }
}

// Redirect if no session active
if (!$user_logged_in && !$admin_logged_in && !$coach_logged_in) {
    header("Location: login.php");
    exit();
}
?>
