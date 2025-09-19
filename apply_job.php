<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'You must be logged in to apply for a job.']);
    exit();
}

// Database connection
require 'db.php';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Get job_id from POST
    $job_id = isset($_POST['job_id']) ? (int)$_POST['job_id'] : 0;
    $applicant_id = (int)$_SESSION['user_id'];

    if ($job_id <= 0) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Invalid job ID.']);
        exit();
    }

    // Check if job exists
    $stmt = $pdo->prepare("SELECT job_id FROM jobs WHERE job_id = ?");
    $stmt->execute([$job_id]);
    if (!$stmt->fetch()) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Job does not exist.']);
        exit();
    }

    // Check if user has already applied
    $stmt = $pdo->prepare("SELECT application_id FROM job_applications WHERE job_id = ? AND applicant_id = ?");
    $stmt->execute([$job_id, $applicant_id]);
    if ($stmt->fetch()) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'You have already applied for this job.']);
        exit();
    }

    // Insert new application
    $stmt = $pdo->prepare("
        INSERT INTO job_applications (job_id, applicant_id, application_date)
        VALUES (?, ?, NOW())
    ");
    $stmt->execute([$job_id, $applicant_id]);

    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'message' => 'Application submitted successfully!']);
    exit();

} catch (PDOException $e) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    exit();
}
?>