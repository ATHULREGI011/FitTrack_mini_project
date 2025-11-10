<?php
$required_role = 'user'; // Set the required role
include("session_protect.php"); // Handles session_start and role checking
include("db.php");
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current = $_POST['current_password'];
    $new = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];
    $user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT password FROM users WHERE id = $user_id"));
    if (!password_verify($current, $user['password'])) {
        $errors[] = "Current password is incorrect.";
    } elseif ($new !== $confirm) {
        $errors[] = "New password and confirmation do not match.";
    } elseif (strlen($new) < 6) {
        $errors[] = "New password must be at least 6 characters.";
    } else {
        $hashed = password_hash($new, PASSWORD_DEFAULT);
        mysqli_query($conn, "UPDATE users SET password = '$hashed' WHERE id = $user_id");
        header("Location: user_profile.php");
        exit();
    }
}

// Set page title for layout
$page_title = "Change Password - FitTrack";

// Additional CSS for this page
ob_start();
?>
<style>
  :root {
    --main-bg: #121212;
    --main-text: #f0f0f0;
    --card-bg: #1e1e2f;
    --accent-green: #00ffb8;
    --accent-blue: #00bfff;
    --muted-text: #cccccc;
  }

  * { margin: 0; padding: 0; box-sizing: border-box; }
  body {
    font-family: 'Poppins', sans-serif;
    background-color: var(--main-bg);
    color: var(--main-text);
    overflow-x: hidden;
  }

  main {
    padding: 100px 2rem 2rem 2rem; /* Fixed top padding for header */
    background-color: var(--main-bg);
    z-index: 1;
    position: relative;
  }

  header {
    background-color: #1a1a1a !important;
    color: var(--main-text) !important;
    border-bottom: none !important;
    box-shadow: none;
  }

  .card {
    background: var(--card-bg);
    border-radius: 15px;
    color: var(--main-text);
    padding: 20px;
    margin-bottom: 20px;
  }

  .card-subtitle, .text-muted {
    color: var(--muted-text) !important;
  }

  .form-control {
    background-color: #2a2a2a;
    border: 1px solid #444;
    color: var(--main-text);
  }

  .form-control:focus {
    background-color: #2a2a2a;
    border-color: var(--accent-green);
    color: var(--main-text);
    box-shadow: 0 0 0 0.2rem rgba(0, 255, 184, 0.25);
  }

  .btn-primary {
    background-color: var(--accent-green);
    border-color: var(--accent-green);
    color: #121212;
  }

  .btn-primary:hover {
    background-color: #00e0a0;
    border-color: #00e0a0;
    color: #121212;
  }

  .glow-text {
    color: #fff;
    text-shadow: 0 0 5px #0ff, 0 0 10px #0ff;
  }
</style>
<?php
$additional_head_content = ob_get_clean();

// Page content
ob_start();
?>
<div class="container mt-5">
  <div class="card">
    <h2 class="glow-text mb-4">🔒 Change Password</h2>
    <?php if (!empty($errors)): ?>
      <div class="alert alert-danger">
        <?php foreach ($errors as $e) echo "<p>$e</p>"; ?>
      </div>
    <?php endif; ?>
    <form method="POST">
      <div class="mb-3">
        <label class="form-label">Current Password</label>
        <input type="password" name="current_password" class="form-control" required>
      </div>
      <div class="mb-3">
        <label class="form-label">New Password</label>
        <input type="password" name="new_password" class="form-control" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Confirm New Password</label>
        <input type="password" name="confirm_password" class="form-control" required>
      </div>
      <button class="btn btn-primary" type="submit">Update Password</button>
      <a href="user_profile.php" class="btn btn-secondary ms-2">Back</a>
    </form>
  </div>
</div>
<?php
$page_content = ob_get_clean();

// Include the layout
include("layout.php");
?>