<?php
session_start();

// Database connection
require 'db.php';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    $_SESSION['errors'] = ["Database connection failed: " . $e->getMessage()];
    header("Location: register.php");
    exit();
}

// Verify CSRF token
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    $_SESSION['errors'] = ["Invalid CSRF token."];
    header("Location: register.php");
    exit();
}

// Initialize errors array
$errors = [];

// Validate required fields
$required_fields = ['member_name', 'gender', 'marital_status', 'nationality', 'email', 'username', 'user_email', 'password'];
foreach ($required_fields as $field) {
    if (empty($_POST[$field])) {
        $errors[] = ucfirst(str_replace('_', ' ', $field)) . " is required.";
    }
}

// Validate email
if (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL) || !filter_var($_POST['user_email'], FILTER_VALIDATE_EMAIL)) {
    $errors[] = "Invalid email format.";
}

// Validate academic records (if provided)
if (!empty($_POST['academic'])) {
    foreach ($_POST['academic'] as $index => $record) {
        if (empty($record['level']) || empty($record['school']) || empty($record['start_year'])) {
            $errors[] = "Academic record #$index: Level, school, and start year are required.";
        }
        if (!empty($record['start_year']) && $record['start_year'] > date('Y')) {
            $errors[] = "Academic record #$index: Start year cannot be in the future.";
        }
        if (!empty($record['end_year']) && !empty($record['start_year']) && $record['end_year'] < $record['start_year']) {
            $errors[] = "Academic record #$index: End year cannot be earlier than start year.";
        }
    }
}

// Validate current employment (if not N/A)
if (empty($_POST['na_current_employment']) && empty($_POST['current_employment_type'])) {
    $errors[] = "Current employment type is required if not marked as N/A.";
}

// If errors, redirect back
if (!empty($errors)) {
    $_SESSION['errors'] = $errors;
    header("Location: register.php");
    exit();
}

// Start transaction
try {
    $pdo->beginTransaction();

    // Insert into user table
    $username = $_POST['username'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $user_email = $_POST['user_email'];
    $contact = $_POST['contact'] ?? null;

    $stmt = $pdo->prepare("INSERT INTO user (username, password, email, contact, role) VALUES (?, ?, ?, ?, 'Member')");
    $stmt->execute([$username, $password, $user_email, $contact]);
    $user_id = $pdo->lastInsertId();

    // Insert into member table (including guardianship fields)
    $upload_dir = 'Uploads/photos/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    $current_photo = null;
    if (!empty($_FILES['current_photo']['name'])) {
        $current_photo = $upload_dir . uniqid() . '_' . basename($_FILES['current_photo']['name']);
        if (!move_uploaded_file($_FILES['current_photo']['tmp_name'], $current_photo)) {
            throw new Exception("Failed to upload current photo.");
        }
    }

    $member_data = [
        $user_id, // member_id
        $user_id, // user_id
        $_POST['member_name'],
        $_POST['maiden_name'] ?? null,
        $_POST['gender'],
        $_POST['marital_status'],
        $_POST['nationality'],
        $_POST['tribe'] ?? null,
        $_POST['email'],
        $_POST['phone1'] ?? null,
        $_POST['phone2'] ?? null,
        $current_photo,
        $_POST['current_district'] ?? null,
        $_POST['current_parish'] ?? null,
        $_POST['current_town'] ?? null,
        $_POST['district_of_origin'] ?? null,
        $_POST['town_of_origin'] ?? null,
        $_POST['father_name'] ?? null,
        $_POST['father_address'] ?? null,
        $_POST['mother_name'] ?? null,
        $_POST['mother_address'] ?? null
    ];

    $stmt = $pdo->prepare("
        INSERT INTO member (
            member_id, user_id, member_name, maiden_name, gender, marital_status, nationality, tribe, email,
            phone1, phone2, current_photo, current_district, current_parish, current_town,
            district_of_origin, town_of_origin, father_name, father_address, mother_name, mother_address
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute($member_data);
    $member_id = $user_id; // Assuming member_id is same as user_id for consistency

    // Insert academic records
    if (!empty($_POST['academic'])) {
        $award_upload_dir = 'Uploads/awards/';
        if (!is_dir($award_upload_dir)) {
            mkdir($award_upload_dir, 0755, true);
        }
        foreach ($_POST['academic'] as $index => $record) {
            $award_file = null;
            if (!empty($_FILES['academic']['name'][$index]['award_file'])) {
                $award_file = $award_upload_dir . uniqid() . '_' . basename($_FILES['academic']['name'][$index]['award_file']);
                if (!move_uploaded_file($_FILES['academic']['tmp_name'][$index]['award_file'], $award_file)) {
                    throw new Exception("Failed to upload award file for academic record #$index.");
                }
            }
            $stmt = $pdo->prepare("
                INSERT INTO academic_background (
                    member_id, academic_level, school_name, start_year, end_year, award_received, awarding_body, award_file
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $member_id,
                $record['level'],
                $record['school'],
                $record['start_year'],
                $record['end_year'] ?? null,
                $record['award'] ?? null,
                $record['awarding_body'] ?? null,
                $award_file
            ]);
        }
    }

    // Insert previous employment records
    if (!empty($_POST['previous_employment'])) {
        foreach ($_POST['previous_employment'] as $record) {
            $employment_status = !empty($record['employer_name']) ? 'Employed' : 'Unemployed';
            $stmt = $pdo->prepare("
                INSERT INTO employment (
                    member_id, employment_status, employer_name, employment_type, job_name, is_current, start_year, end_year, willing_to_employ
                ) VALUES (?, ?, ?, ?, ?, FALSE, ?, ?, 'No')
            ");
            $stmt->execute([
                $member_id,
                $employment_status,
                $record['employer_name'] ?? null,
                $record['employment_type'] ?? null,
                $record['job_name'] ?? null,
                $record['start_year'] ?? null,
                $record['end_year'] ?? null
            ]);
        }
    }

    // Insert current employment (if not N/A)
    if (empty($_POST['na_current_employment'])) {
        $employment_status = !empty($_POST['current_employer_name']) ? 'Employed' : 'Unemployed';
        $stmt = $pdo->prepare("
            INSERT INTO employment (
                member_id, employment_status, employer_name, employment_type, job_name, is_current, willing_to_employ
            ) VALUES (?, ?, ?, ?, ?, TRUE, ?)
        ");
        $stmt->execute([
            $member_id,
            $employment_status,
            $_POST['current_employer_name'] ?? null,
            $_POST['current_employment_type'] ?? null,
            $_POST['current_job_name'] ?? null,
            $_POST['willing_to_employ'] ?? 'No'
        ]);
    } elseif (!empty($_POST['na_current_employment'])) {
        // Insert unemployed status if N/A is checked
        $stmt = $pdo->prepare("
            INSERT INTO employment (member_id, employment_status, is_current) VALUES (?, 'Unemployed', TRUE)
        ");
        $stmt->execute([$member_id]);
    }

    // Commit transaction
    $pdo->commit();
    // Redirect to login page
    header("Location: login.php");
    exit();
} catch (Exception $e) {
    // Rollback only if transaction is active
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $_SESSION['errors'] = ["Error processing registration: " . $e->getMessage()];
    header("Location: register.php");
    exit();
}
?>