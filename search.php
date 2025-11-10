<?php
session_start();
header('Content-Type: application/json');

// Ensure the user is logged in and query is set
if (!isset($_SESSION['user_id']) || !isset($_GET['q'])) {
    http_response_code(400);
    echo json_encode(["error" => "Bad Request"]);
    exit;
}

$q = strtolower(trim($_GET['q']));

// Static list of features/pages with names and URLs
$features = [
    "Dashboard" => "dashboard.php",
    "Basic Workouts" => "workouts.php",
    "Add Workout" => "addworkout.php",
    "Meal Tracker" => "mealtracker.php",
    "Calorie Calculator" => "calorietracker.php",
    "Apply as Coach" => "apply_coach.php",
    "Premium Subscription" => "subscribe_plan.php",
    "Choose Coach" => "choose_coach.php",
    "Chat" => "chat.php",
    "Reminders" => "reminder.php",
    "Track Progress" => "track_progress.php",
    "View Progress" => "view_progress.php",
    "Submit Transformation" => "transformation.php",
    "View Transformations" => "gallery.php",
    "My Profile" => "user_profile.php",
    "Change Password" => "change_password.php",
    "Delete Account" => "delete_account.php",
    "Logout" => "logout.php"
];

// Filter matching results
$matches = [];
foreach ($features as $name => $url) {
    if (strpos(strtolower($name), $q) !== false) {
        $matches[] = ["name" => $name, "url" => $url];
    }
}

// Return matches as JSON
echo json_encode($matches);
