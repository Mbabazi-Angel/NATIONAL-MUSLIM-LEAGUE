<?php
ob_start();
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    $_SESSION['error'] = "Access denied.";
    header("Location: login.php");
    exit();
}

if (!file_exists('vendor/autoload.php')) {
    $_SESSION['error'] = "PHPSpreadsheet not found. Please run 'composer install'.";
    header("Location: admin_dashboard.php");
    exit();
}

require 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

require 'db.php';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Build query
    $sql = "
        SELECT DISTINCT u.user_id, u.email, u.role, u.created_at,
               m.member_name, m.maiden_name, m.gender, m.marital_status, m.nationality, m.tribe,
               m.phone1, m.phone2, m.current_photo, m.current_district, m.current_parish, m.current_town,
               m.district_of_origin, m.town_of_origin, m.father_name, m.father_address,
               m.mother_name, m.mother_address
        FROM user u
        LEFT JOIN member m ON u.user_id = m.user_id
        LEFT JOIN academic_background ab ON u.user_id = ab.member_id
        LEFT JOIN employment e ON u.user_id = e.member_id
        WHERE 1=1";
    $params = [];

    if (!empty($_GET['filter_by']) && is_array($_GET['filter_by'])) {
        $selected_filters = array_intersect($_GET['filter_by'], ['academic_level', 'employment_status', 'employment_type', 'gender', 'marital_status', 'nationality', 'district', 'school']);
        if (in_array('academic_level', $selected_filters) && !empty($_GET['academic_level']) && is_array($_GET['academic_level'])) {
            $placeholders = implode(',', array_fill(0, count($_GET['academic_level']), '?'));
            $sql .= " AND ab.academic_level IN ($placeholders)";
            $params = array_merge($params, $_GET['academic_level']);
        }
        if (in_array('employment_status', $selected_filters) && !empty($_GET['employment_status'])) {
            $sql .= " AND e.employment_status = ?";
            $params[] = $_GET['employment_status'];
        }
        if (in_array('employment_type', $selected_filters) && !empty($_GET['employment_type'])) {
            $sql .= " AND e.employment_type = ?";
            $params[] = $_GET['employment_type'];
        }
        if (in_array('gender', $selected_filters) && !empty($_GET['gender'])) {
            $sql .= " AND m.gender = ?";
            $params[] = $_GET['gender'];
        }
        if (in_array('marital_status', $selected_filters) && !empty($_GET['marital_status'])) {
            $sql .= " AND m.marital_status = ?";
            $params[] = $_GET['marital_status'];
        }
        if (in_array('nationality', $selected_filters) && !empty($_GET['nationality'])) {
            $sql .= " AND m.nationality = ?";
            $params[] = $_GET['nationality'];
        }
        if (in_array('district', $selected_filters) && !empty($_GET['district'])) {
            $sql .= " AND (m.current_district = ? OR m.district_of_origin = ?)";
            $params[] = $_GET['district'];
            $params[] = $_GET['district'];
        }
        if (in_array('school', $selected_filters) && !empty($_GET['school'])) {
            $sql .= " AND ab.school_name = ?";
            $params[] = $_GET['school'];
        }
    }

    $sql .= " ORDER BY u.created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Create spreadsheet
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();

    // Set headers
    $headers = [
        'Email', 'Contact', 'Full Name', 'Maiden Name', 'Gender', 'Marital Status', 'Nationality', 'Tribe',
        'Phone 1', 'Phone 2', 'Current Photo', 'Current District', 'Current Parish', 'Current Town',
        'District of Origin', 'Town of Origin', 'Father Name', 'Father Address', 'Mother Name', 'Mother Address',
        'Role', 'Registered On'
    ];
    $col = 'A';
    foreach ($headers as $header) {
        $sheet->setCellValue($col . '1', $header);
        $col++;
    }

    // Format headers
    $sheet->getStyle('A1:V1')->getFont()->setBold(true);
    $sheet->freezePane('A2');
    foreach (range('A', 'V') as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }

    // Populate data
    $row = 2;
    foreach ($users as $user) {
        $sheet->setCellValue("A$row", $user['email'] ?? '');
        $sheet->setCellValue("B$row", $user['phone1'] ?? '');
        $sheet->setCellValue("C$row", $user['member_name'] ?? '');
        $sheet->setCellValue("D$row", $user['maiden_name'] ?? '');
        $sheet->setCellValue("E$row", $user['gender'] ?? '');
        $sheet->setCellValue("F$row", $user['marital_status'] ?? '');
        $sheet->setCellValue("G$row", $user['nationality'] ?? '');
        $sheet->setCellValue("H$row", $user['tribe'] ?? '');
        $sheet->setCellValue("I$row", $user['phone1'] ?? '');
        $sheet->setCellValue("J$row", $user['phone2'] ?? '');
        $sheet->setCellValue("K$row", $user['current_photo'] ?? '');
        $sheet->setCellValue("L$row", $user['current_district'] ?? '');
        $sheet->setCellValue("M$row", $user['current_parish'] ?? '');
        $sheet->setCellValue("N$row", $user['current_town'] ?? '');
        $sheet->setCellValue("O$row", $user['district_of_origin'] ?? '');
        $sheet->setCellValue("P$row", $user['town_of_origin'] ?? '');
        $sheet->setCellValue("Q$row", $user['father_name'] ?? '');
        $sheet->setCellValue("R$row", $user['father_address'] ?? '');
        $sheet->setCellValue("S$row", $user['mother_name'] ?? '');
        $sheet->setCellValue("T$row", $user['mother_address'] ?? '');
        $sheet->setCellValue("U$row", $user['role'] ?? '');
        $sheet->setCellValue("V$row", $user['created_at'] ? date('Y-m-d', strtotime($user['created_at'])) : '');
        $row++;
    }

    $sheet->setCellValue('A' . ($row + 1), 'Exported on: ' . date('Y-m-d H:i:s'));

    // Output
    $writer = new Xlsx($spreadsheet);
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="members_export_' . date('Ymd_His') . '.xlsx"');
    header('Cache-Control: max-age=0');
    ob_end_clean();
    $writer->save('php://output');
    exit();
} catch (Exception $e) {
    error_log("Export error: " . $e->getMessage());
    $_SESSION['error'] = "Export failed. Please contact support.";
    header("Location: admin_dashboard.php");
    exit();
}
?>