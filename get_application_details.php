<?php
session_start();
require 'db.php';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    if (isset($_GET['application_id'])) {
        $application_id = $_GET['application_id'];
        $sql = "
            SELECT ja.application_id, ja.job_id, ja.applicant_id, ja.education_history, ja.employment_history, 
                   ja.application_date, ja.status, j.job_title, j.company_name, u.email, m.member_name
            FROM job_applications ja
            LEFT JOIN jobs j ON ja.job_id = j.job_id
            LEFT JOIN user u ON ja.applicant_id = u.user_id
            LEFT JOIN member m ON u.user_id = m.user_id
            WHERE ja.application_id = ?
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$application_id]);
        $application = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($application) {
            $html = "
                <p><strong>Application ID:</strong> " . htmlspecialchars($application['application_id']) . "</p>
                <p><strong>Job Title:</strong> " . htmlspecialchars($application['job_title'] ?? 'N/A') . "</p>
                <p><strong>Company:</strong> " . htmlspecialchars($application['company_name'] ?? 'N/A') . "</p>
                <p><strong>Applicant Name:</strong> " . htmlspecialchars($application['member_name'] ?? 'N/A') . "</p>
                <p><strong>Email:</strong> " . htmlspecialchars($application['email'] ?? 'N/A') . "</p>
                <p><strong>Application Date:</strong> " . date('M d, Y', strtotime($application['application_date'])) . "</p>
                <p><strong>Status:</strong> " . htmlspecialchars($application['status'] ?? 'N/A') . "</p>
                <p><strong>Education History:</strong> " . htmlspecialchars($application['education_history'] ?? 'N/A') . "</p>
                <p><strong>Employment History:</strong> " . htmlspecialchars($application['employment_history'] ?? 'N/A') . "</p>
            ";
            echo json_encode(['success' => true, 'data' => $html]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Application not found']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid application ID']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . htmlspecialchars($e->getMessage())]);
}
?>