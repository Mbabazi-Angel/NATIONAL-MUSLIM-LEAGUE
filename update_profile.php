<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit();
}

require 'db.php';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $user_id = $_SESSION['user_id'];
    $username = $_POST['username'] ?? '';
    $user_email = $_POST['user_email'] ?? '';
    $contact = $_POST['contact'] ?? null;
    $member_name = $_POST['member_name'] ?? null;
    $gender = $_POST['gender'] ?? null;
    $nationality = $_POST['nationality'] ?? null;

    // Validate inputs
    if (empty($username) || empty($user_email)) {
        echo json_encode(['success' => false, 'message' => 'Username and email are required.']);
        exit();
    }
    if (!filter_var($user_email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Invalid email format.']);
        exit();
    }

    // Handle photo upload
    $current_photo = null;
    if (!empty($_FILES['current_photo']['name'])) {
        $upload_dir = 'Uploads/photos/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        $current_photo = $upload_dir . uniqid() . '_' . basename($_FILES['current_photo']['name']);
        if (!move_uploaded_file($_FILES['current_photo']['tmp_name'], $current_photo)) {
            echo json_encode(['success' => false, 'message' => 'Failed to upload photo.']);
            exit();
        }
    }

    $pdo->beginTransaction();

    // Update user table
    $stmt = $pdo->prepare("UPDATE user SET username = ?, email = ?, contact = ? WHERE user_id = ?");
    $stmt->execute([$username, $user_email, $contact, $user_id]);

    // Update member table
    $member_data = [$member_name, $gender, $nationality, $user_id];
    $sql = "UPDATE member SET member_name = ?, gender = ?, nationality = ? WHERE user_id = ?";
    if ($current_photo) {
        $sql = "UPDATE member SET member_name = ?, gender = ?, nationality = ?, current_photo = ? WHERE user_id = ?";
        $member_data = [$member_name, $gender, $nationality, $current_photo, $user_id];
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($member_data);

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Profile updated successfully.']);
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>