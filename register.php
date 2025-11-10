<?php
session_start();
include("db.php");

$error = "";

// Validation functions
function isValidName($name) {
    return preg_match("/^[A-Za-z]+(?: [A-Za-z]+)+$/", $name);
}


function isValidEmail($email) {
    // Only lowercase emails allowed
    return filter_var($email, FILTER_VALIDATE_EMAIL) && strtolower($email) === $email;
}

function isStrongPassword($password) {
    return preg_match("/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/", $password);
}

if (isset($_POST['register'])) {
    $name     = preg_replace('/\s+/', ' ', trim($_POST['name']));
    $email    = trim($_POST['email']);
    $password = $_POST['password'];

    // Force email to lowercase for consistent storage
    $email = strtolower($email);

    if (!isValidName($name)) {
        $error = "❌ Name must contain only alphabets and single spaces between words.";
    } elseif (!isValidEmail($email)) {
        $error = "❌ Invalid email format or uppercase letters not allowed.";
    } elseif (!isStrongPassword($password)) {
        $error = "❌ Password must be at least 8 characters with uppercase, lowercase, and a number.";
    } else {
        $name = mysqli_real_escape_string($conn, $name);
        $email = mysqli_real_escape_string($conn, $email);
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        $check = mysqli_query($conn, "SELECT * FROM users WHERE email='$email'");
        if (mysqli_num_rows($check) > 0) {
            $error = "❌ Email already registered.";
        } else {
            $query = mysqli_query($conn, "INSERT INTO users (name, email, password) VALUES ('$name', '$email', '$hashedPassword')");
            if ($query) {
                $user_id = mysqli_insert_id($conn);
                $_SESSION['user_id'] = $user_id;
                $_SESSION['user_name'] = $name;
                header("Location: profile_form.php");
                exit();
            } else {
                $error = "❌ Registration failed. Try again.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Register - FitTrack</title>
    <link rel="stylesheet" href="login.css">
    <style>
        .error { color: red; margin-top: 10px; }
        input:invalid { border-color: red; }
    </style>
</head>
<body>
    <div id="tsparticles"></div>

    <div class="login-box">
        <h2 class="glow-title">📝 Create Your FitTrack Account</h2>
        <p>Join us and start your transformation journey.</p>

        <?php if (!empty($error)) echo "<p class='error'>$error</p>"; ?>

        <form method="POST" onsubmit="return validateForm()">
            <input type="text" name="name" id="name" placeholder="👤 Full Name" required>
            <input type="email" name="email" id="email" placeholder="📧 Email (lowercase only)" required>
            <input type="password" name="password" id="password" placeholder="🔒 Password" required>
            <button type="submit" name="register">🚀 Register</button>
        </form>

        <p>Already have an account? <a href="login.php">Login here</a></p>
    </div>

    <script>
    function validateForm() {
        const nameInput = document.getElementById("name");
        const emailInput = document.getElementById("email");
        const passwordInput = document.getElementById("password");

        const name = nameInput.value.trim().replace(/\s+/g, ' ');
        const email = emailInput.value.trim();
        const password = passwordInput.value;

       const nameRegex = /^[A-Za-z]+(?: [A-Za-z]+)+$/;

        const emailRegex = /^[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}$/; // lowercase only
        const passwordRegex = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/;

        let valid = true;

        if (!nameRegex.test(name)) {
            nameInput.setCustomValidity("❌ Name must contain only alphabets and single spaces between words both first and last name should be present.");
            valid = false;
        } else {
            nameInput.setCustomValidity("");
        }

        if (!emailRegex.test(email)) {
            emailInput.setCustomValidity("❌ Invalid email format or uppercase letters not allowed.");
            valid = false;
        } else {
            emailInput.setCustomValidity("");
        }

        if (!passwordRegex.test(password)) {
            passwordInput.setCustomValidity("❌ Password must be at least 8 characters, with uppercase, lowercase, and number.");
            valid = false;
        } else {
            passwordInput.setCustomValidity("");
        }

        return valid;
    }

    document.addEventListener("DOMContentLoaded", function () {
        const nameInput = document.getElementById("name");
        const emailInput = document.getElementById("email");
        const passwordInput = document.getElementById("password");

        nameInput.addEventListener("input", () => nameInput.setCustomValidity(""));
        emailInput.addEventListener("input", () => emailInput.setCustomValidity(""));
        passwordInput.addEventListener("input", () => passwordInput.setCustomValidity(""));
    });
    </script>

    <!-- tsParticles Script -->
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
                move: { enable: true, speed: 1, direction: "none", outModes: { default: "bounce" } },
                links: { enable: true, distance: 120, color: "#00f2ff", opacity: 0.2, width: 1 }
            },
            detectRetina: true
        });
    </script>
</body>
</html>
