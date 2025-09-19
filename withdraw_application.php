<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'You must be logged in to withdraw an application.']);
    exit();
}

require 'db.php';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $application_id = $_POST['application_id'] ?? 0;
    if ($application_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid application ID.']);
        exit();
    }

    // Verify the application belongs to the user
    $stmt = $pdo->prepare("SELECT applicant_id FROM job_applications WHERE application_id = ?");
    $stmt->execute([$application_id]);
    $application = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$application || $application['applicant_id'] != $_SESSION['user_id']) {
        echo json_encode(['success' => false, 'message' => 'You do not have permission to withdraw this application.']);
        exit();
    }

    // Delete the application
    $stmt = $pdo->prepare("DELETE FROM job_applications WHERE application_id = ?");
    $stmt->execute([$application_id]);

    echo json_encode(['success' => true, 'message' => 'Application withdrawn successfully!']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>