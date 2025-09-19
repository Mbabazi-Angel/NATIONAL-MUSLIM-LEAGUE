<?php
session_start();
require 'db.php';

header('Content-Type: application/json');

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
        exit();
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $job_title = $_POST['job_title'] ?? '';
        $job_location = $_POST['job_location'] ?? '';
        $profession = $_POST['profession'] ?? '';
        $company_name = $_POST['company_name'] ?? '';
        $qualifications = $_POST['qualifications'] ?? '';
        $job_description = $_POST['job_description'] ?? '';
        $company_description = $_POST['company_description'] ?? '';
        $posted_by = $_SESSION['user_id'];

        // Calculate expiry date (2 weeks from now)
        $expiry_date = date('Y-m-d H:i:s', strtotime('+2 weeks'));

        // Handle company logo upload
        $company_logo = '';
        if (isset($_FILES['company_logo']) && $_FILES['company_logo']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = 'Uploads/logos/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            $logo_name = time() . '_' . basename($_FILES['company_logo']['name']);
            $logo_path = $upload_dir . $logo_name;
            if (!move_uploaded_file($_FILES['company_logo']['tmp_name'], $logo_path)) {
                echo json_encode(['success' => false, 'message' => 'Failed to upload logo']);
                exit;
            }
            $company_logo = $logo_path;
        }

        $sql = "
            INSERT INTO jobs (
                job_title, job_description, job_location, qualifications, posted_by, 
                profession, company_name, company_description, company_logo, created_at, 
                is_active, expiry_date
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), 1, ?)
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $job_title,
            $job_description,
            $job_location,
            $qualifications,
            $posted_by,
            $profession,
            $company_name,
            $company_description,
            $company_logo,
            $expiry_date
        ]);

        echo json_encode(['success' => true, 'message' => 'Job added successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . htmlspecialchars($e->getMessage())]);
}
?>