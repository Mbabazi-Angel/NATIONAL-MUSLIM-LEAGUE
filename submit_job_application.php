<?php
session_start();
require 'db.php';

$response = ['success' => false, 'message' => ''];

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $user_id = $_SESSION['user_id'];
    $additional_info = $_POST['additional_info'] ?? '';

    // Handle resume upload
    $resume_path = '';
    if (isset($_FILES['resume']) && $_FILES['resume']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/resumes/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        $resume_name = time() . '_' . basename($_FILES['resume']['name']);
        $resume_path = $upload_dir . $resume_name;
        if (!move_uploaded_file($_FILES['resume']['tmp_name'], $resume_path)) {
            throw new Exception('Failed to upload resume.');
        }
    }

    // Update member table
    $stmt = $pdo->prepare("
        UPDATE member 
        SET resume_path = ?, additional_info = ?
        WHERE user_id = ?
    ");
    $stmt->execute([$resume_path ?: null, $additional_info, $user_id]);

    $response['success'] = true;
    $response['message'] = 'Application details submitted successfully.';
} catch (Exception $e) {
    $response['message'] = 'Error: ' . $e->getMessage();
}

header('Content-Type: application/json');
echo json_encode($response);
?>