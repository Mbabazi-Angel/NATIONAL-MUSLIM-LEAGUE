<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit();
}

require 'db.php';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $user_id = $_GET['user_id'] ?? 0;
    if (!$user_id) {
        echo json_encode(['success' => false, 'message' => 'Invalid user ID.']);
        exit();
    }

    // Fetch academic background
    $stmt = $pdo->prepare("SELECT academic_level, school_name, start_year, end_year, award_received, awarding_body FROM academic_background WHERE member_id = ?");
    $stmt->execute([$user_id]);
    $academics = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch employment history
    $stmt = $pdo->prepare("SELECT employment_status, employer_name, employment_type, job_name, is_current, start_year, end_year, willing_to_employ FROM employment WHERE member_id = ?");
    $stmt->execute([$user_id]);
    $employments = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Build HTML for popup
    $html = "<h4>Academic Background</h4>";
    if ($academics) {
        $html .= "<ul>";
        foreach ($academics as $academic) {
            $html .= "<li>" . htmlspecialchars($academic['academic_level']) . " at " . htmlspecialchars($academic['school_name']) . 
                     " (" . ($academic['start_year'] ?? 'N/A') . "-" . ($academic['end_year'] ?? 'Present') . "), Award: " . 
                     htmlspecialchars($academic['award_received'] ?? 'N/A') . ", Body: " . htmlspecialchars($academic['awarding_body'] ?? 'N/A') . "</li>";
        }
        $html .= "</ul>";
    } else {
        $html .= "<p>No academic records found.</p>";
    }

    $html .= "<h4>Employment History</h4>";
    if ($employments) {
        $html .= "<ul>";
        foreach ($employments as $employment) {
            $html .= "<li>" . htmlspecialchars($employment['employment_status']) . ": " . htmlspecialchars($employment['job_name'] ?? 'N/A') . 
                     " at " . htmlspecialchars($employment['employer_name'] ?? 'N/A') . " (" . ($employment['is_current'] ? 'Current' : 
                     (($employment['start_year'] ?? 'N/A') . "-" . ($employment['end_year'] ?? 'Present'))) . "), Type: " . 
                     htmlspecialchars($employment['employment_type'] ?? 'N/A') . "</li>";
        }
        $html .= "</ul>";
    } else {
        $html .= "<p>No employment records found.</p>";
    }

    echo json_encode(['success' => true, 'data' => $html]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>