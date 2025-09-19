<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    $_SESSION['error'] = "Access denied.";
    header("Location: login.php");
    exit();
}

if (!file_exists('includes/vendor/autoload.php')) {
    $_SESSION['error'] = "PHPSpreadsheet not found. Please install it via composer.";
    header("Location: admin_dashboard.php");
    exit();
}

if (!class_exists('ZipArchive')) {
    $_SESSION['error'] = "ZipArchive extension is not enabled. Please enable ext-zip in php.ini.";
    header("Location: admin_dashboard.php");
    exit();
}

require 'includes/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

require 'db.php';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Fetch valid values for validation
    $stmt = $pdo->query("SELECT DISTINCT marital_status FROM member WHERE marital_status IS NOT NULL");
    $valid_marital_statuses = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
    $valid_genders = ['Male', 'Female'];

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['excel_file']) && $_FILES['excel_file']['error'] === UPLOAD_ERR_OK) {
        $allowed_types = ['application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'];
        if (!in_array($_FILES['excel_file']['type'], $allowed_types)) {
            $_SESSION['error'] = "Invalid file type. Only .xls or .xlsx allowed.";
            header("Location: admin_dashboard.php");
            exit();
        }

        $file = $_FILES['excel_file']['tmp_name'];
        try {
            $spreadsheet = IOFactory::load($file);
        } catch (Exception $e) {
            $_SESSION['error'] = "Failed to read Excel file: " . htmlspecialchars($e->getMessage());
            header("Location: admin_dashboard.php");
            exit();
        }
        $worksheet = $spreadsheet->getActiveSheet();
        $rows = $worksheet->toArray();

        // Validate headers
        $expected_headers = [
            'member_name', 'maiden_name', 'gender', 'marital_status', 'nationality', 'tribe',
            'email', 'phone1', 'phone2', 'current_photo', 'current_district', 'current_parish', 'current_town',
            'district_of_origin', 'town_of_origin', 'father_name', 'father_address', 'mother_name', 'mother_address'
        ];
        $actual_headers = array_map('trim', array_slice($rows[0], 0, count($expected_headers)));
        // Log headers for debugging
        error_log("Expected headers: " . implode(', ', $expected_headers));
        error_log("Actual headers: " . implode(', ', $actual_headers));
        // Case-insensitive comparison
        $normalized_actual = array_map('strtolower', $actual_headers);
        $normalized_expected = array_map('strtolower', $expected_headers);
        if ($normalized_actual !== $normalized_expected) {
            $_SESSION['error'] = "Invalid template. Check error log for header mismatch details.";
            header("Location: admin_dashboard.php");
            exit();
        }

        // Skip header
        array_shift($rows);
        $success_count = 0;
        $error_rows = [];
        $skipped_rows = [];
        set_time_limit(300);

        foreach ($rows as $index => $row) {
            // Extract data
            $member_name = trim($row[0] ?? '');
            $maiden_name = trim($row[1] ?? '');
            $gender = trim($row[2] ?? '');
            $marital_status = trim($row[3] ?? '');
            $nationality = trim($row[4] ?? '');
            $tribe = trim($row[5] ?? '');
            $email = trim($row[6] ?? '');
            $phone1 = trim($row[7] ?? '');
            $phone2 = trim($row[8] ?? '');
            $current_photo = trim($row[9] ?? '');
            $current_district = trim($row[10] ?? '');
            $current_parish = trim($row[11] ?? '');
            $current_town = trim($row[12] ?? '');
            $district_of_origin = trim($row[13] ?? '');
            $town_of_origin = trim($row[14] ?? '');
            $father_name = trim($row[15] ?? '');
            $father_address = trim($row[16] ?? '');
            $mother_name = trim($row[17] ?? '');
            $mother_address = trim($row[18] ?? '');

            // Validation
            $row_errors = [];

            // Required fields
            if (empty($member_name) || strlen($member_name) > 255) {
                $row_errors[] = "Invalid or missing member_name";
            }
            if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $row_errors[] = "Invalid or missing email";
            }
            if (empty($gender) || !in_array($gender, $valid_genders)) {
                $row_errors[] = "Invalid or missing gender (must be Male or Female)";
            }

            // Optional fields with validation
            if (!empty($maiden_name) && strlen($maiden_name) > 255) {
                $row_errors[] = "Maiden name too long";
            }
            if (!empty($marital_status) && !in_array($marital_status, $valid_marital_statuses)) {
                $row_errors[] = "Invalid marital status";
            }
            if (!empty($nationality) && strlen($nationality) > 100) {
                $row_errors[] = "Nationality too long";
            }
            if (!empty($tribe) && strlen($tribe) > 100) {
                $row_errors[] = "Tribe too long";
            }
            if (!empty($phone1) && !preg_match('/^\+?[0-9]{7,15}$/', $phone1)) {
                $row_errors[] = "Invalid phone1 format";
            }
            if (!empty($phone2) && !preg_match('/^\+?[0-9]{7,15}$/', $phone2)) {
                $row_errors[] = "Invalid phone2 format";
            }
            if (!empty($current_photo) && !file_exists($current_photo)) {
                $row_errors[] = "Photo file does not exist";
            }
            if (!empty($current_district) && strlen($current_district) > 100) {
                $row_errors[] = "Current district too long";
            }
            if (!empty($current_parish) && strlen($current_parish) > 100) {
                $row_errors[] = "Current parish too long";
            }
            if (!empty($current_town) && strlen($current_town) > 100) {
                $row_errors[] = "Current town too long";
            }
            if (!empty($district_of_origin) && strlen($district_of_origin) > 100) {
                $row_errors[] = "District of origin too long";
            }
            if (!empty($town_of_origin) && strlen($town_of_origin) > 100) {
                $row_errors[] = "Town of origin too long";
            }
            if (!empty($father_name) && strlen($father_name) > 255) {
                $row_errors[] = "Father name too long";
            }
            if (!empty($father_address) && strlen($father_address) > 255) {
                $row_errors[] = "Father address too long";
            }
            if (!empty($mother_name) && strlen($mother_name) > 255) {
                $row_errors[] = "Mother name too long";
            }
            if (!empty($mother_address) && strlen($mother_address) > 255) {
                $row_errors[] = "Mother address too long";
            }

            // Check for duplicate email
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM user WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetchColumn() > 0) {
                $skipped_rows[] = $index + 2;
                continue;
            }

            if (!empty($row_errors)) {
                $error_rows[$index + 2] = implode(', ', $row_errors);
                continue;
            }

            try {
                $pdo->beginTransaction();
                // Insert into user table
                $password_hash = password_hash('default_password', PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("
                    INSERT INTO user (email, password, contact, role, created_at) 
                    VALUES (?, ?, ?, 'Member', NOW())
                ");
                $stmt->execute([$email, $password_hash, $phone1]);
                $user_id = $pdo->lastInsertId();

                // Insert into member table
                $stmt = $pdo->prepare("
                    INSERT INTO member (
                        user_id, member_name, maiden_name, gender, marital_status, nationality, tribe, 
                        phone1, phone2, current_photo, current_district, current_parish, current_town, 
                        district_of_origin, town_of_origin, father_name, father_address, mother_name, mother_address, created_at
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
                ");
                $stmt->execute([
                    $user_id, $member_name, $maiden_name ?: null, $gender, $marital_status ?: null, 
                    $nationality ?: null, $tribe ?: null, $phone1 ?: null, $phone2 ?: null, 
                    $current_photo ?: null, $current_district ?: null, $current_parish ?: null, $current_town ?: null,
                    $district_of_origin ?: null, $town_of_origin ?: null, $father_name ?: null, 
                    $father_address ?: null, $mother_name ?: null, $mother_address ?: null
                ]);
                $pdo->commit();
                $success_count++;
            } catch (Exception $e) {
                $pdo->rollBack();
                $error_rows[$index + 2] = "Database error: " . htmlspecialchars($e->getMessage());
                error_log("Row " . ($index + 2) . ": " . $e->getMessage());
                continue;
            }
        }

        $messages = [];
        if ($success_count > 0) {
            $messages[] = "$success_count members imported successfully.";
        }
        if (!empty($skipped_rows)) {
            $messages[] = "Skipped rows (duplicate email): " . implode(', ', $skipped_rows);
        }
        if (!empty($error_rows)) {
            $error_messages = [];
            foreach ($error_rows as $row_num => $errors) {
                $error_messages[] = "Row $row_num: $errors";
            }
            $messages[] = "Errors in rows: " . implode('; ', $error_messages);
        }

        if (!empty($messages)) {
            $_SESSION['success'] = implode(' ', $messages);
        } else {
            $_SESSION['error'] = "No valid rows to import.";
        }
        header("Location: admin_dashboard.php");
        exit();
    } else {
        $_SESSION['error'] = "No valid file uploaded.";
        header("Location: admin_dashboard.php");
        exit();
    }
} catch (Exception $e) {
    error_log("Import error: " . $e->getMessage());
    $_SESSION['error'] = "Import failed: " . htmlspecialchars($e->getMessage());
    header("Location: admin_dashboard.php");
    exit();
}
?>