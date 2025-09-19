<?php
session_start();
require 'db.php';

header('Content-Type: application/json');

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    if (!isset($_GET['job_id'])) {
        echo json_encode(['success' => false, 'message' => 'Job ID is required']);
        exit();
    }

    $job_id = (int)$_GET['job_id'];
    if ($job_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid Job ID']);
        exit();
    }

    $stmt = $pdo->prepare("
        SELECT j.job_title, j.job_description, j.job_location, j.qualifications, 
               j.profession, j.company_name, j.company_description, j.company_logo, 
               j.created_at, j.expiry_date, j.is_active, u.email AS posted_by_email
        FROM jobs j
        LEFT JOIN user u ON j.posted_by = u.user_id
        WHERE j.job_id = ?
    ");
    $stmt->execute([$job_id]);
    $job = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$job) {
        echo json_encode(['success' => false, 'message' => 'Job not found']);
        exit();
    }

    // Format job details as HTML
    $data = "
        <p><strong>Job Title:</strong> " . htmlspecialchars($job['job_title'] ?? 'N/A') . "</p>
        <p><strong>Company:</strong> " . htmlspecialchars($job['company_name'] ?? 'N/A') . "</p>
        <p><strong>Location:</strong> " . htmlspecialchars($job['job_location'] ?? 'N/A') . "</p>
        <p><strong>Profession:</strong> " . htmlspecialchars($job['profession'] ?? 'N/A') . "</p>
        <p><strong>Qualifications:</strong> " . htmlspecialchars($job['qualifications'] ?? 'N/A') . "</p>
        <p><strong>Job Description:</strong> " . htmlspecialchars($job['job_description'] ?? 'N/A') . "</p>
        <p><strong>Company Description:</strong> " . htmlspecialchars($job['company_description'] ?? 'N/A') . "</p>
        <p><strong>Posted By:</strong> " . htmlspecialchars($job['posted_by_email'] ?? 'N/A') . "</p>
        <p><strong>Posted On:</strong> " . date('M d, Y', strtotime($job['created_at'])) . "</p>
        <p><strong>Expires On:</strong> " . ($job['expiry_date'] ? date('M d, Y', strtotime($job['expiry_date'])) : 'N/A') . "</p>
        <p><strong>Status:</strong> " . ($job['is_active'] ? 'Active' : 'Expired') . "</p>
    ";

    echo json_encode(['success' => true, 'data' => $data]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . htmlspecialchars($e->getMessage())]);
}
?>