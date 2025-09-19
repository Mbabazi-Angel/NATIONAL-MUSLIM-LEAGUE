<?php
session_start();
require 'db.php';

$response = ['success' => false, 'message' => ''];

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $connection_id = $_POST['connection_id'] ?? 0;
    $status = $_POST['status'] ?? '';

    if ($connection_id <= 0 || !in_array($status, ['accepted', 'rejected'])) {
        throw new Exception('Invalid connection ID or status.');
    }

    // Verify the user is the receiver
    $stmt = $pdo->prepare("SELECT receiver_id FROM connections WHERE connection_id = ?");
    $stmt->execute([$connection_id]);
    $connection = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($connection['receiver_id'] != $_SESSION['user_id']) {
        throw new Exception('Unauthorized action.');
    }

    // Update connection status
    $stmt = $pdo->prepare("UPDATE connections SET status = ? WHERE connection_id = ?");
    $stmt->execute([$status, $connection_id]);

    $response['success'] = true;
    $response['message'] = 'Connection request updated successfully.';
} catch (Exception $e) {
    $response['message'] = 'Error: ' . $e->getMessage();
}

header('Content-Type: application/json');
echo json_encode($response);
?>