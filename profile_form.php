<?php
include("session_protect.php");
include("db.php"); // ✅ Ensure DB connection is included

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

function isValidName($name) {
    return preg_match("/^[A-Za-z]+(?: [A-Za-z]+)+$/", $name);
}

function isValidAge($age) {
    return $age >= 12 && $age <= 100;
}
function isValidHeight($height) {
    return $height >= 100 && $height <= 250;
}
function isValidWeight($weight) {
    return $weight >= 30 && $weight <= 250;
}
function isValidAddress($address) {
    return strlen(trim($address)) >= 10;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_id   = $_SESSION['user_id'];
    $full_name = trim($_POST['full_name']);
    $gender    = $_POST['gender'];
    $age       = (int)$_POST['age'];
    $height    = (float)$_POST['height'];
    $weight    = (float)$_POST['weight'];
    $activity  = $_POST['activity'];
    $address   = trim($_POST['address']);
    $goal      = $_POST['goal'];
    $photo_path = null;

    // Validations
    if (!isValidName($full_name)) {
        $error = "❌ Full Name must contain only letters and be at least 2 characters.";
    } elseif (!isValidAge($age)) {
        $error = "❌ Age must be between 12 and 100.";
    } elseif (!isValidHeight($height)) {
        $error = "❌ Height must be between 100 cm and 250 cm.";
    } elseif (!isValidWeight($weight)) {
        $error = "❌ Weight must be between 30 kg and 250 kg.";
    } elseif (!isValidAddress($address)) {
        $error = "❌ Address must be at least 10 characters.";
    }

    // 📸 Handle Image Upload
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === 0) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $file_type = mime_content_type($_FILES['photo']['tmp_name']);

        if (in_array($file_type, $allowed_types)) {
            $uploadDir = 'uploads/profile_photos/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
            $filename = 'user_' . $user_id . '_' . time() . '.' . $ext;
            $target = $uploadDir . $filename;

            if (move_uploaded_file($_FILES['photo']['tmp_name'], $target)) {
                $photo_path = $target;
            }
        } else {
            $error = "❌ Invalid image type. Only JPG, PNG, GIF, and WebP are allowed.";
        }
    }

    if (empty($error)) {
        // BMI & BMR
        $height_m = $height / 100;
        $bmi = $weight / ($height_m * $height_m);
        $body_type = $bmi < 18.5 ? "Slim" : ($bmi < 25 ? "Normal" : ($bmi < 30 ? "Overweight" : "Obese"));

        $bmr = ($gender == "male")
            ? (10 * $weight + 6.25 * $height - 5 * $age + 5)
            : (10 * $weight + 6.25 * $height - 5 * $age - 161);

        $activity_multiplier = match ($activity) {
            'light' => 1.375,
            'moderate' => 1.55,
            'active' => 1.725,
            default => 1.2,
        };
        $tdee = $bmr * $activity_multiplier;

        $calorie_goal = match ($goal) {
            'fat_loss' => $tdee - 500,
            'muscle_gain' => $tdee + 300,
            default => $tdee,
        };
        $protein_goal = $weight * 2;

        // Insert/Update Query
        $stmt = $conn->prepare("INSERT INTO user_profile 
            (user_id, full_name, gender, age, height_cm, weight_kg, activity_level, address, body_type, goal, calorie_goal, protein_goal, photo_path)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
            full_name=VALUES(full_name), gender=VALUES(gender), age=VALUES(age),
            height_cm=VALUES(height_cm), weight_kg=VALUES(weight_kg),
            activity_level=VALUES(activity_level), address=VALUES(address),
            body_type=VALUES(body_type), goal=VALUES(goal),
            calorie_goal=VALUES(calorie_goal), protein_goal=VALUES(protein_goal),
            photo_path=IF(VALUES(photo_path) IS NOT NULL, VALUES(photo_path), photo_path)");

        $stmt->bind_param("issiddssssdds", $user_id, $full_name, $gender, $age, $height, $weight, $activity, $address, $body_type, $goal, $calorie_goal, $protein_goal, $photo_path);
        $stmt->execute();
        $stmt->close();

        header("Location: dashboard.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complete Your Profile - FitTrack</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #e65c00 0%, #F9A826 100%);
            --secondary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --dark-bg: #0f141a;
            --card-bg: rgba(30, 30, 30, 0.95);
            --input-bg: rgba(15, 20, 26, 0.8);
            --border-color: rgba(255, 165, 0, 0.2);
            --text-primary: #e2e8f0;
            --text-secondary: #94a3b8;
            --accent-orange: #ffa500;
            --accent-blue: #4facfe;
            --success-green: #43e97b;
            --error-red: #ff6b6b;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--dark-bg);
            background-image: 
                radial-gradient(at 0% 0%, rgba(230, 92, 0, 0.1) 0px, transparent 50%),
                radial-gradient(at 100% 100%, rgba(249, 168, 38, 0.1) 0px, transparent 50%),
                radial-gradient(at 50% 50%, rgba(102, 126, 234, 0.05) 0px, transparent 50%);
            min-height: 100vh;
            padding: 40px 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-primary);
            position: relative;
            overflow-x: hidden;
        }

        body::before {
            content: '';
            position: fixed;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: 
                repeating-linear-gradient(
                    0deg,
                    transparent,
                    transparent 2px,
                    rgba(255, 165, 0, 0.03) 2px,
                    rgba(255, 165, 0, 0.03) 4px
                );
            animation: gridMove 20s linear infinite;
            pointer-events: none;
            z-index: 0;
        }

        @keyframes gridMove {
            0% { transform: translate(0, 0); }
            100% { transform: translate(50px, 50px); }
        }

        .container {
            background: var(--card-bg);
            backdrop-filter: blur(20px);
            border-radius: 30px;
            padding: 50px;
            width: 100%;
            max-width: 900px;
            box-shadow: 
                0 30px 60px rgba(0, 0, 0, 0.5),
                0 0 0 1px var(--border-color),
                inset 0 1px 0 rgba(255, 255, 255, 0.1);
            position: relative;
            z-index: 1;
            animation: slideUp 0.6s ease-out;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: var(--primary-gradient);
            border-radius: 30px 30px 0 0;
        }

        .header {
            text-align: center;
            margin-bottom: 50px;
            position: relative;
        }

        .header::after {
            content: '';
            display: block;
            width: 100px;
            height: 4px;
            background: var(--primary-gradient);
            margin: 20px auto 0;
            border-radius: 2px;
        }

        .header-icon {
            font-size: 4rem;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 20px;
            animation: pulse 2s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }

        .header h2 {
            font-size: 2.8rem;
            font-weight: 800;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 12px;
            letter-spacing: -0.5px;
        }

        .header p {
            color: var(--text-secondary);
            font-size: 1.15rem;
            font-weight: 400;
            line-height: 1.6;
        }

        .error {
            background: linear-gradient(135deg, rgba(255, 107, 107, 0.2) 0%, rgba(238, 90, 36, 0.2) 100%);
            border: 2px solid rgba(255, 107, 107, 0.3);
            color: #ff6b6b;
            padding: 18px 24px;
            border-radius: 16px;
            margin-bottom: 30px;
            font-weight: 600;
            text-align: center;
            box-shadow: 0 8px 20px rgba(255, 107, 107, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            animation: shake 0.5s ease-in-out;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-10px); }
            75% { transform: translateX(10px); }
        }

        .error i {
            font-size: 1.5rem;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 25px;
            margin-bottom: 30px;
        }

        .form-group {
            position: relative;
            animation: fadeIn 0.6s ease-out backwards;
        }

        .form-group:nth-child(1) { animation-delay: 0.1s; }
        .form-group:nth-child(2) { animation-delay: 0.15s; }
        .form-group:nth-child(3) { animation-delay: 0.2s; }
        .form-group:nth-child(4) { animation-delay: 0.25s; }
        .form-group:nth-child(5) { animation-delay: 0.3s; }
        .form-group:nth-child(6) { animation-delay: 0.35s; }
        .form-group:nth-child(7) { animation-delay: 0.4s; }
        .form-group:nth-child(8) { animation-delay: 0.45s; }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .form-group.full-width {
            grid-column: 1 / -1;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 10px;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .form-group label i {
            color: var(--accent-orange);
            font-size: 1.1rem;
        }

        .input-wrapper {
            position: relative;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 16px 20px 16px 50px;
            border: 2px solid var(--border-color);
            border-radius: 14px;
            font-size: 1rem;
            font-family: inherit;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            background: var(--input-bg);
            color: var(--text-primary);
            backdrop-filter: blur(10px);
        }

        .form-group textarea {
            padding-left: 20px;
            resize: vertical;
            min-height: 120px;
        }

        .input-icon {
            position: absolute;
            left: 18px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--accent-orange);
            font-size: 1.2rem;
            z-index: 2;
            transition: all 0.3s ease;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--accent-orange);
            background: rgba(15, 20, 26, 0.95);
            box-shadow: 
                0 0 0 4px rgba(255, 165, 0, 0.1),
                0 8px 20px rgba(0, 0, 0, 0.3);
            transform: translateY(-2px);
        }

        .form-group input:focus ~ .input-icon,
        .form-group select:focus ~ .input-icon {
            color: var(--accent-orange);
            transform: translateY(-50%) scale(1.1);
        }

        .form-group select {
            appearance: none;
            cursor: pointer;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%23ffa500' d='M6 9L1 4h10z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 20px center;
            padding-right: 45px;
        }

        .form-group select option {
            background: var(--card-bg);
            color: var(--text-primary);
            padding: 10px;
        }

        .file-input-wrapper {
            position: relative;
            overflow: hidden;
            width: 100%;
        }

        .file-input-wrapper input[type=file] {
            position: absolute;
            left: -9999px;
        }

        .file-input-label {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            border: 2px dashed var(--border-color);
            border-radius: 14px;
            background: var(--input-bg);
            cursor: pointer;
            transition: all 0.3s ease;
            color: var(--accent-orange);
            font-weight: 600;
            gap: 12px;
        }

        .file-input-label:hover {
            background: rgba(255, 165, 0, 0.1);
            border-color: var(--accent-orange);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(255, 165, 0, 0.2);
        }

        .file-input-label i {
            font-size: 1.5rem;
        }

        .submit-btn {
            width: 100%;
            padding: 20px 40px;
            background: var(--primary-gradient);
            color: white;
            border: none;
            border-radius: 14px;
            font-size: 1.15rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 30px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(230, 92, 0, 0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
        }

        .submit-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.7s ease;
        }

        .submit-btn:hover::before {
            left: 100%;
        }

        .submit-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 40px rgba(230, 92, 0, 0.4);
        }

        .submit-btn:active {
            transform: translateY(-1px);
        }

        .submit-btn i {
            font-size: 1.3rem;
        }

        .submit-btn:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none;
        }

        /* Loading Animation */
        .loading {
            display: inline-block;
            width: 24px;
            height: 24px;
            border: 3px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 0.8s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Success validation state */
        .form-group.success input,
        .form-group.success select,
        .form-group.success textarea {
            border-color: var(--success-green);
            background: rgba(67, 233, 123, 0.05);
        }

        .form-group.success .input-icon {
            color: var(--success-green);
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            body {
                padding: 20px 15px;
            }

            .container {
                padding: 30px 20px;
                border-radius: 20px;
            }

            .form-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }

            .header h2 {
                font-size: 2rem;
            }

            .header p {
                font-size: 1rem;
            }

            .header-icon {
                font-size: 3rem;
            }

            .form-group input,
            .form-group select,
            .form-group textarea {
                padding: 14px 18px 14px 45px;
            }

            .submit-btn {
                padding: 18px 32px;
                font-size: 1.05rem;
            }
        }

        /* Placeholder styling */
        ::placeholder {
            color: var(--text-secondary);
            opacity: 0.6;
        }

        /* Scrollbar styling */
        ::-webkit-scrollbar {
            width: 10px;
        }

        ::-webkit-scrollbar-track {
            background: var(--input-bg);
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb {
            background: var(--primary-gradient);
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(135deg, #d35400 0%, #e89826 100%);
        }

        /* Focus glow effect */
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            animation: focusGlow 1.5s ease-in-out infinite;
        }

        @keyframes focusGlow {
            0%, 100% {
                box-shadow: 
                    0 0 0 4px rgba(255, 165, 0, 0.1),
                    0 8px 20px rgba(0, 0, 0, 0.3);
            }
            50% {
                box-shadow: 
                    0 0 0 4px rgba(255, 165, 0, 0.2),
                    0 8px 20px rgba(0, 0, 0, 0.3);
            }
        }
    </style>
    <script>
        function validateForm() {
            const name = document.forms[0]["full_name"].value.trim();
            const age = parseInt(document.forms[0]["age"].value);
            const height = parseFloat(document.forms[0]["height"].value);
            const weight = parseFloat(document.forms[0]["weight"].value);
            const address = document.forms[0]["address"].value.trim();
            const nameRegex = /^[A-Za-z]+(?: [A-Za-z]+)+$/;


            if (!nameRegex.test(name)) {
                alert("❌ Name must contain only letters and be at least 2 characters both first and last name should be present.");
                return false;
            }
            if (isNaN(age) || age < 12 || age > 100) {
                alert("❌ Age must be between 12 and 100.");
                return false;
            }
            if (isNaN(height) || height < 100 || height > 250) {
                alert("❌ Height must be between 100 cm and 250 cm.");
                return false;
            }
            if (isNaN(weight) || weight < 30 || weight > 250) {
                alert("❌ Weight must be between 30 kg and 250 kg.");
                return false;
            }
            if (address.length < 10) {
                alert("❌ Address must be at least 10 characters.");
                return false;
            }
            
            // Add loading state to button
            const submitBtn = document.querySelector('.submit-btn');
            submitBtn.innerHTML = '<div class="loading"></div>Saving Profile...';
            submitBtn.disabled = true;
            
            return true;
        }

        // Enhanced file input functionality
        document.addEventListener('DOMContentLoaded', function() {
            const fileInput = document.querySelector('input[type="file"]');
            const fileLabel = document.querySelector('.file-input-label');
            
            if (fileInput && fileLabel) {
                fileInput.addEventListener('change', function() {
                    if (this.files && this.files[0]) {
                        fileLabel.innerHTML = `<i class="fas fa-check-circle"></i> ${this.files[0].name}`;
                        fileLabel.style.background = 'rgba(67, 233, 123, 0.1)';
                        fileLabel.style.borderColor = '#43e97b';
                        fileLabel.style.color = '#43e97b';
                    }
                });
            }

            // Add real-time validation feedback
            const inputs = document.querySelectorAll('input, select, textarea');
            inputs.forEach(input => {
                input.addEventListener('input', function() {
                    const formGroup = this.closest('.form-group');
                    if (this.value.trim() !== '') {
                        formGroup.classList.add('success');
                    } else {
                        formGroup.classList.remove('success');
                    }
                });
            });
        });
    </script>
</head>
<body>

<div class="container">
    <div class="header">
        <div class="header-icon">
            <i class="fas fa-user-circle"></i>
        </div>
        <h2>Complete Your Profile</h2>
        <p>Tell us about yourself to get personalized fitness recommendations and unlock your full potential</p>
    </div>

    <?php if (!empty($error)) echo "<div class='error'><i class='fas fa-exclamation-triangle'></i>$error</div>"; ?>

    <form method="POST" enctype="multipart/form-data" onsubmit="return validateForm()">
        <div class="form-grid">
            <div class="form-group">
                <label><i class="fas fa-user"></i> Full Name</label>
                <div class="input-wrapper">
                    <input type="text" name="full_name" required placeholder="Enter your full name">
                    <i class="input-icon fas fa-user"></i>
                </div>
            </div>

            <div class="form-group">
                <label><i class="fas fa-venus-mars"></i> Gender</label>
                <div class="input-wrapper">
                    <select name="gender" required>
                        <option value="">Select Gender</option>
                        <option value="male">♂️ Male</option>
                        <option value="female">♀️ Female</option>
                        <option value="other">⚧️ Other</option>
                    </select>
                    <i class="input-icon fas fa-venus-mars"></i>
                </div>
            </div>

            <div class="form-group">
                <label><i class="fas fa-birthday-cake"></i> Age</label>
                <div class="input-wrapper">
                    <input type="number" name="age" min="12" max="100" required placeholder="Your age">
                    <i class="input-icon fas fa-birthday-cake"></i>
                </div>
            </div>

            <div class="form-group">
                <label><i class="fas fa-ruler-vertical"></i> Height (cm)</label>
                <div class="input-wrapper">
                    <input type="number" name="height" step="0.1" required placeholder="Height in cm">
                    <i class="input-icon fas fa-ruler-vertical"></i>
                </div>
            </div>

            <div class="form-group">
                <label><i class="fas fa-weight"></i> Weight (kg)</label>
                <div class="input-wrapper">
                    <input type="number" name="weight" step="0.1" required placeholder="Weight in kg">
                    <i class="input-icon fas fa-weight"></i>
                </div>
            </div>

            <div class="form-group">
                <label><i class="fas fa-running"></i> Activity Level</label>
                <div class="input-wrapper">
                    <select name="activity" required>
                        <option value="">Select Activity Level</option>
                        <option value="sedentary">🛋️ Sedentary</option>
                        <option value="light">🚶 Lightly Active</option>
                        <option value="moderate">🏃 Moderately Active</option>
                        <option value="active">💪 Very Active</option>
                    </select>
                    <i class="input-icon fas fa-running"></i>
                </div>
            </div>

            <div class="form-group full-width">
                <label><i class="fas fa-map-marker-alt"></i> Address</label>
                <textarea name="address" required placeholder="Enter your full address (minimum 10 characters)"></textarea>
            </div>

            <div class="form-group">
                <label><i class="fas fa-bullseye"></i> Fitness Goal</label>
                <div class="input-wrapper">
                    <select name="goal" required>
                        <option value="">Select Your Goal</option>
                        <option value="fat_loss">🔥 Lose Fat</option>
                        <option value="muscle_gain">💪 Gain Muscle</option>
                        <option value="maintenance">⚖️ Maintain Weight</option>
                        <option value="endurance">🏃 Increase Endurance</option>
                        <option value="flexibility">🤸 Improve Flexibility</option>
                    </select>
                    <i class="input-icon fas fa-bullseye"></i>
                </div>
            </div>

            <div class="form-group">
                <label><i class="fas fa-camera"></i> Profile Picture</label>
                <div class="file-input-wrapper">
                    <input type="file" name="photo" accept="image/*" id="photo-upload">
                    <label for="photo-upload" class="file-input-label">
                        <i class="fas fa-cloud-upload-alt"></i>
                        Choose Photo or Drag & Drop
                    </label>
                </div>
            </div>
        </div>

        <button type="submit" class="submit-btn">
            <i class="fas fa-save"></i>
            Save Profile
        </button>
    </form>
</div>

</body>
</html>