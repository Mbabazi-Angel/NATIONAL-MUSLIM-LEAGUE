<?php
session_start();

require 'db.php';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $job_id = $_POST['job_id'] ?? 0;
    if ($job_id <= 0) {
        echo '<p>Invalid job ID.</p>';
        exit();
    }

    $stmt = $pdo->prepare("
        SELECT company_name, company_description, company_logo
        FROM jobs
        WHERE job_id = ?
    ");
    $stmt->execute([$job_id]);
    $job = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($job) {
        echo '<h5>' . htmlspecialchars($job['company_name']) . '</h5>';
        if ($job['company_logo']) {
            echo '<img src="' . htmlspecialchars($job['company_logo']) . '" alt="Company Logo" style="max-width: 100px; margin-bottom: 1rem;">';
        }
        echo '<p>' . htmlspecialchars($job['company_description']) . '</p>';
    } else {
        echo '<p>Company details not found.</p>';
    }
} catch (PDOException $e) {
    echo '<p>Error loading company details: ' . htmlspecialchars($e->getMessage()) . '</p>';
}
?>