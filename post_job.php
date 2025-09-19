<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'You must be logged in to post a job.']);
    exit();
}

require 'db.php';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Validate input
    $job_title = $_POST['job_title'] ?? '';
    $job_description = $_POST['job_description'] ?? '';
    $job_location = $_POST['job_location'] ?? '';
    $qualifications = $_POST['qualifications'] ?? '';
    $profession = $_POST['profession'] ?? '';
    $company_name = $_POST['company_name'] ?? '';
    $company_description = $_POST['company_description'] ?? '';

    if (empty($job_title) || empty($job_description) || empty($job_location) || empty($qualifications) || empty($profession) || empty($company_name) || empty($company_description)) {
        echo json_encode(['success' => false, 'message' => 'All fields are required.']);
        exit();
    }

    // Handle company logo upload
    $company_logo_path = '';
    if (isset($_FILES['company_logo']) && $_FILES['company_logo']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/company_logos/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $logo_file = $_FILES['company_logo'];
        $logo_ext = strtolower(pathinfo($logo_file['name'], PATHINFO_EXTENSION));
        $allowed_exts = ['png', 'jpg', 'jpeg'];

        if (!in_array($logo_ext, $allowed_exts)) {
            echo json_encode(['success' => false, 'message' => 'Invalid logo file format. Only PNG, JPG, and JPEG are allowed.']);
            exit();
        }

        $logo_filename = uniqid('logo_') . '.' . $logo_ext;
        $logo_path = $upload_dir . $logo_filename;

        if (!move_uploaded_file($logo_file['tmp_name'], $logo_path)) {
            echo json_encode(['success' => false, 'message' => 'Failed to upload company logo.']);
            exit();
        }

        $company_logo_path = $logo_path;
    }

    // Insert job into database
    $stmt = $pdo->prepare("
        INSERT INTO jobs (
            job_title, job_description, job_location, qualifications, profession, 
            company_name, company_description, company_logo, posted_by
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $job_title,
        $job_description,
        $job_location,
        $qualifications,
        $profession,
        $company_name,
        $company_description,
        $company_logo_path,
        $_SESSION['user_id']
    ]);

    echo json_encode(['success' => true, 'message' => 'Job posted successfully!']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>