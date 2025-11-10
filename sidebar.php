<nav id="sidebarMenu" class="col-md-3 col-lg-2 d-md-block bg-dark sidebar collapse">
    <div class="position-sticky pt-3 sidebar">
        <ul class="nav flex-column">

            <!-- 🏠 Dashboard -->
            <li class="nav-item">
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : '' ?>" href="dashboard.php">
                    <i class="bi bi-house"></i> Dashboard
                </a>
            </li>

            <!-- 💪 Workouts Section -->
            <li class="nav-item">
                <a class="nav-link collapsed text-white" data-bs-toggle="collapse" href="#workoutsMenu" role="button" aria-expanded="false" aria-controls="workoutsMenu">
                    💪 Workouts
                </a>
                <div class="collapse" id="workoutsMenu">
                    <ul class="btn-toggle-nav list-unstyled fw-normal small ps-3">
                        <li><a href="workouts.php" class="nav-link text-white <?= basename($_SERVER['PHP_SELF']) === 'workouts.php' ? 'active' : '' ?>">📋 View Workouts</a></li>
                        <li><a href="addworkout.php" class="nav-link text-white <?= basename($_SERVER['PHP_SELF']) === 'addworkout.php' ? 'active' : '' ?>">➕ Add Workout</a></li>
                    </ul>
                </div>
            </li>

            <!-- 🥗 Nutrition Section -->
            <li class="nav-item">
                <a class="nav-link collapsed text-white" data-bs-toggle="collapse" href="#nutritionMenu" role="button" aria-expanded="false" aria-controls="nutritionMenu">
                    🥗 Nutrition
                </a>
                <div class="collapse" id="nutritionMenu">
                    <ul class="btn-toggle-nav list-unstyled fw-normal small ps-3">
                        <li><a href="mealtracker.php" class="nav-link text-white <?= basename($_SERVER['PHP_SELF']) === 'mealtracker.php' ? 'active' : '' ?>">🍽️ Meal Tracker</a></li>
                        <li><a href="calorietracker.php" class="nav-link text-white <?= basename($_SERVER['PHP_SELF']) === 'calorietracker.php' ? 'active' : '' ?>">🧮 Calorie Calculator</a></li>
                    </ul>
                </div>
            </li>

            <!-- 📝 Coach Assigned Plans Section -->
            <li class="nav-item">
                <a class="nav-link collapsed text-white" data-bs-toggle="collapse" href="#coachPlansMenu" role="button" aria-expanded="false" aria-controls="coachPlansMenu">
                    📝 Coach Assigned Plans
                </a>
                <div class="collapse" id="coachPlansMenu">
                    <ul class="btn-toggle-nav list-unstyled fw-normal small ps-3">
                        <li><a href="assigned_workouts.php" class="nav-link text-white <?= basename($_SERVER['PHP_SELF']) === 'assigned_workouts.php' ? 'active' : '' ?>">🏋️ Assigned Workouts</a></li>
                        <li><a href="assigned_diets.php" class="nav-link text-white <?= basename($_SERVER['PHP_SELF']) === 'assigned_diets.php' ? 'active' : '' ?>">🥗 Assigned Diets</a></li>
                    </ul>
                </div>
            </li>

            <!-- 📈 Progress Section -->
            <li class="nav-item">
                <a class="nav-link collapsed text-white" data-bs-toggle="collapse" href="#progressMenu" role="button" aria-expanded="false" aria-controls="progressMenu">
                    📈 Progress
                </a>
                <div class="collapse" id="progressMenu">
                    <ul class="btn-toggle-nav list-unstyled fw-normal small ps-3">
                        <li><a href="track_progress.php" class="nav-link text-white <?= basename($_SERVER['PHP_SELF']) === 'track_progress.php' ? 'active' : '' ?>">📍 Track Progress</a></li>
                        <li><a href="view_progress.php" class="nav-link text-white <?= basename($_SERVER['PHP_SELF']) === 'view_progress.php' ? 'active' : '' ?>">📊 View Progress</a></li>
                        <li><a href="transformation.php" class="nav-link text-white <?= basename($_SERVER['PHP_SELF']) === 'transformation.php' ? 'active' : '' ?>">📷 Submit Transformation</a></li>
                        <li><a href="gallery.php" class="nav-link text-white <?= basename($_SERVER['PHP_SELF']) === 'gallery.php' ? 'active' : '' ?>">🖼️ View Transformations</a></li>
                    </ul>
                </div>
            </li>

            <!-- 👑 Premium Section -->
            <li class="nav-item">
                <a class="nav-link collapsed text-white" data-bs-toggle="collapse" href="#premiumMenu" role="button" aria-expanded="false" aria-controls="premiumMenu">
                    👑 Premium
                </a>
                <div class="collapse" id="premiumMenu">
                    <ul class="btn-toggle-nav list-unstyled fw-normal small ps-3">
                        <li><a href="choose_coach.php" class="nav-link text-white <?= basename($_SERVER['PHP_SELF']) === 'choose_coach.php' ? 'active' : '' ?>">🎓 Choose Coach</a></li>
                        <li><a href="chat.php" class="nav-link text-white <?= basename($_SERVER['PHP_SELF']) === 'chat.php' ? 'active' : '' ?>">💬 Chat</a></li>
                        <li><a href="reminder.php" class="nav-link text-white <?= basename($_SERVER['PHP_SELF']) === 'reminder.php' ? 'active' : '' ?>">🔔 Reminders</a></li>
                    </ul>
                </div>
            </li>

            <!-- 📨 Apply as Coach -->
            <li class="nav-item">
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'apply_coach.php' ? 'active' : '' ?>" href="apply_coach.php">
                    📨 Apply as Coach
                </a>
            </li>

            <!-- 👤 Account Section -->
            <li class="nav-item">
                <a class="nav-link collapsed text-white" data-bs-toggle="collapse" href="#accountMenu" role="button" aria-expanded="false" aria-controls="accountMenu">
                    👤 Account
                </a>
                <div class="collapse" id="accountMenu">
                    <ul class="btn-toggle-nav list-unstyled fw-normal small ps-3">
                        <li><a href="user_profile.php" class="nav-link text-white <?= basename($_SERVER['PHP_SELF']) === 'user_profile.php' ? 'active' : '' ?>"><i class="bi bi-person-lines-fill"></i> My Profile</a></li>
                        <li><a href="change_password.php" class="nav-link text-white <?= basename($_SERVER['PHP_SELF']) === 'change_password.php' ? 'active' : '' ?>">🔑 Change Password</a></li>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'delete_account.php' ? 'active' : '' ?>" href="delete_account.php">
                                <i class="bi bi-trash"></i> Delete Account
                            </a>
                        </li>
                    </ul>
                </div>
            </li>

            <!-- 🚪 Logout -->
            <li class="nav-item">
                <a class="nav-link" href="logout.php">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </a>
            </li>

        </ul>
    </div>
</nav>
