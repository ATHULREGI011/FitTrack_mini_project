<?php
session_start();

// Prevent access if not logged in as admin
if (!isset($_SESSION['admin_id'])) {
    http_response_code(403);
    exit(json_encode(["error" => "Unauthorized"]));
}

$admin_features = [
    ["name" => "🏠 Admin Dashboard", "url" => "admindashboard.php"],
    ["name" => "🖼 Approve Transformations", "url" => "approve_transformation.php"],
    ["name" => "📸 Admin Gallery", "url" => "gallery.php"],
    ["name" => "🧾 Coach Applications", "url" => "admin_coach_applications.php"],
    ["name" => "💬 Chat Monitor", "url" => "admin_chat_monitor.php"],
    ["name" => "👥 Manage Users", "url" => "admindashboard.php#users"],
    ["name" => "👤 View User Details", "url" => "view_user_profiles.php"]  // ✅ Newly added
];


$query = strtolower(trim($_GET['q'] ?? ''));
$results = [];

if ($query !== '') {
    foreach ($admin_features as $feature) {
        if (strpos(strtolower($feature['name']), $query) !== false) {
            $results[] = $feature;
        }
    }
}

header('Content-Type: application/json');
echo json_encode($results);
