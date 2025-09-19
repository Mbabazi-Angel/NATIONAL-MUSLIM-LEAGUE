<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

require 'db.php';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['user_id'])) {
        $user_id = $_POST['user_id'];
        // Prevent removing self
        if ($user_id == $_SESSION['user_id']) {
            echo json_encode(['success' => false, 'message' => 'Cannot remove yourself']);
            exit();
        }
        // Update role to regular user
        $stmt = $pdo->prepare("UPDATE user SET role = 'Member' WHERE user_id = ? AND role = 'Admin'");
        if ($stmt->execute([$user_id])) {
            echo json_encode(['success' => true, 'message' => 'Admin removed successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to remove admin']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid request']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}