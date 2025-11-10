<?php
session_start();
include("db.php");

header('Content-Type: application/json');

$user_id = $_SESSION['user_id'] ?? 0;
$type = $_GET['type'] ?? '';
$duration = floatval($_GET['duration'] ?? 0);

if (!$user_id || !$type || !$duration) {
    echo json_encode(["error" => "Invalid input"]);
    exit;
}

$user = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT weight_kg FROM user_profile WHERE user_id = $user_id
"));

$weight = floatval($user['weight_kg'] ?? 70); // default to 70 kg

$met_values = [
    'Chest' => 5.5,
    'Shoulders' => 5.5,
    'Back' => 5.5,
    'Legs' => 6.0,
    'Abs' => 5.0,
    'Biceps' => 5.0,
    'Triceps' => 5.0,
    'Full Body' => 6.5,
    'Weightlifting' => 6.0,
    'Running' => 9.8,
    'Walking' => 3.5,
    'Cycling' => 7.5,
    'Swimming' => 8.0,
    'Yoga' => 3.0,
    'Other' => 5.0
];

$met = $met_values[$type] ?? 5.0;

// Calories burned = (MET * weight_kg * 3.5) / 200 * duration
$calories_burned = round(($met * $weight * 3.5 / 200) * $duration);

echo json_encode(["calories" => $calories_burned]);
