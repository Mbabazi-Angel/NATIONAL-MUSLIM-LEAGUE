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

    if (!isset($_POST['job_id'])) {
        echo json_encode(['success' => false, 'message' => 'Job ID is required']);
        exit();
    }

    $job_id = $_POST['job_id'];
    $user_id = $_SESSION['user_id'];
    $company_name = $_POST['company_name'] ?? '';
    $company_description = $_POST['company_description'] ?? '';
    $job_title = $_POST['job_title'] ?? '';
    $profession = $_POST['profession'] ?? '';
    $job_location = $_POST['job_location'] ?? '';
    $qualifications = $_POST['qualifications'] ?? '';
    $job_description = $_POST['job_description'] ?? '';
    $extend_expiry = isset($_POST['extend_expiry']) && $_POST['extend_expiry'] === '1';

    // Verify the user owns the job
    $stmt = $pdo->prepare("SELECT posted_by FROM jobs WHERE job_id = ?");
    $stmt->execute([$job_id]);
    $job = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$job || $job['posted_by'] != $user_id) {
        echo json_encode(['success' => false, 'message' => 'You do not have permission to edit this job']);
        exit();
    }

    // Handle file upload for company logo
    $company_logo = null;
    if (!empty($_FILES['company_logo']['name'])) {
        $upload_dir = 'Uploads/logos/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        $file_name = time() . '_' . basename($_FILES['company_logo']['name']);
        $file_path = $upload_dir . $file_name;
        $allowed_types = ['image/png', 'image/jpeg', 'image/jpg'];

        if (!in_array($_FILES['company_logo']['type'], $allowed_types)) {
            echo json_encode(['success' => false, 'message' => 'Invalid file type. Only PNG and JPEG are allowed']);
            exit();
        }

        if (!move_uploaded_file($_FILES['company_logo']['tmp_name'], $file_path)) {
            echo json_encode(['success' => false, 'message' => 'Failed to upload company logo']);
            exit();
        }
        $company_logo = $file_path;
    }

    // Update job details
    $query = "
        UPDATE jobs 
        SET company_name = ?, company_description = ?, job_title = ?, profession = ?, 
            job_location = ?, qualifications = ?, job_description = ?
    ";
    $params = [
        $company_name,
        $company_description,
        $job_title,
        $profession,
        $job_location,
        $qualifications,
        $job_description
    ];

    if ($company_logo) {
        $query .= ", company_logo = ?";
        $params[] = $company_logo;
    }

    if ($extend_expiry) {
        $query .= ", expiry_date = ?, is_active = ?";
        $params[] = date('Y-m-d H:i:s', strtotime('+2 weeks'));
        $params[] = 1;
    }

    $query .= " WHERE job_id = ? AND posted_by = ?";
    $params[] = $job_id;
    $params[] = $user_id;

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);

    echo json_encode(['success' => true, 'message' => 'Job updated successfully']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . htmlspecialchars($e->getMessage())]);
}
?>