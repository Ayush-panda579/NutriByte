<?php
session_start();
require_once 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $food_name = trim($_POST['food_name'] ?? '');

    if (empty($food_name)) {
        echo json_encode(['error' => 'Food name is required']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO user_food_log (user_id, food_name, selected_at) VALUES (?, ?, NOW())");
        $stmt->execute([$_SESSION['user_id'], $food_name]);
        echo json_encode(['success' => 'Food logged']);
    } catch (PDOException $e) {
        error_log("Log Food Error: " . $e->getMessage(), 3, 'error.log');
        echo json_encode(['error' => 'Database error']);
    }
} else {
    echo json_encode(['error' => 'Invalid request method']);
}
?>