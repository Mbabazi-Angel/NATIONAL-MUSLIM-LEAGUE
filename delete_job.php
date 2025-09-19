<?php
session_start();
require 'db.php';

header('Content-Type: application/json');

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
        echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
        exit();
    }

    if (!isset($_POST['job_id'])) {
        echo json_encode(['success' => false, 'message' => 'Job ID is required']);
        exit();
    }

    $job_id = (int)$_POST['job_id'];
    if ($job_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid Job ID']);
        exit();
    }

    // Check if job exists
    $stmt = $pdo->prepare("SELECT job_id FROM jobs WHERE job_id = ?");
    $stmt->execute([$job_id]);
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Job not found']);
        exit();
    }

    // Delete job
    $stmt = $pdo->prepare("DELETE FROM jobs WHERE job_id = ?");
    $stmt->execute([$job_id]);

    echo json_encode(['success' => true, 'message' => 'Job deleted successfully']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . htmlspecialchars($e->getMessage())]);
}
?>