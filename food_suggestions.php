<?php
include("db.php");
$term = strtolower(trim($_GET['term'] ?? ''));
$suggestions = [];

if ($term && strlen($term) > 1) {
    $stmt = $conn->prepare("SELECT food_name FROM foods WHERE LOWER(food_name) LIKE CONCAT('%', ?, '%') LIMIT 10");
    $stmt->bind_param("s", $term);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $suggestions[] = $row['food_name'];
    }
    $stmt->close();
}

header('Content-Type: application/json');
echo json_encode($suggestions);