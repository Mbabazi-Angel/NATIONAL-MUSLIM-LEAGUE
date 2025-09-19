<?php
session_start();
require 'db.php';

$response = ['success' => false, 'message' => ''];

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $sender_id = $_SESSION['user_id'];
    $receiver_id = $_POST['receiver_id'] ?? 0;

    if ($receiver_id <= 0 || $receiver_id == $sender_id) {
        throw new Exception('Invalid receiver ID.');
    }

    // Check if connection request already exists
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM connections WHERE sender_id = ? AND receiver_id = ?");
    $stmt->execute([$sender_id, $receiver_id]);
    if ($stmt->fetchColumn() > 0) {
        throw new Exception('Connection request already sent.');
    }

    // Get sender's name
    $stmt = $pdo->prepare("SELECT m.member_name, u.username FROM member m JOIN user u ON m.user_id = u.user_id WHERE u.user_id = ?");
    $stmt->execute([$sender_id]);
    $sender = $stmt->fetch(PDO::FETCH_ASSOC);
    $sender_name = $sender['member_name'] ?? $sender['username'];

    // Insert connection request
    $message = "$sender_name wants to connect with you.";
    $stmt = $pdo->prepare("
        INSERT INTO connections (sender_id, receiver_id, message, status, created_at)
        VALUES (?, ?, ?, 'pending', NOW())
    ");
    $stmt->execute([$sender_id, $receiver_id, $message]);

    $response['success'] = true;
    $response['message'] = 'Connection request sent successfully.';
} catch (Exception $e) {
    $response['message'] = 'Error: ' . $e->getMessage();
}

header('Content-Type: application/json');
echo json_encode($response);
?>