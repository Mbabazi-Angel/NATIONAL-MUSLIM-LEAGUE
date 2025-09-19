<?php
require 'includes/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// Set headers
$headers = [
    'member_name', 'Maiden Name', 'gender', 'marital_status', 'nationality', 'tribe',
    'email', 'phone1', 'phone2', 'current_photo', 'current_district', 'current_parish', 'current_town',
    'district_of_origin', 'town_of_origin', 'father_name', 'father_address', 'mother_name', 'mother_address'
];
$col = 'A';
foreach ($headers as $header) {
    $sheet->setCellValue($col . '1', $header);
    $col++;
}

// Add sample data
$sheet->setCellValue('A2', 'Atukunda Charlotte');
$sheet->setCellValue('B2', 'Atukunda');
$sheet->setCellValue('C2', 'Female');
$sheet->setCellValue('D2', 'Single');
$sheet->setCellValue('E2', 'Ugandan');
$sheet->setCellValue('F2', 'Munyoro');
$sheet->setCellValue('G2', 'alex@gmail.com');
$sheet->setCellValue('H2', '770935269');
$sheet->setCellValue('I2', '770956347');
$sheet->setCellValue('J2', 'Uploads/photos/68510a8793512_schoolgirls.jpeg');
$sheet->setCellValue('K2', 'Kampala');
$sheet->setCellValue('L2', 'Kampala');
$sheet->setCellValue('M2', 'Kampala');
$sheet->setCellValue('N2', 'Masindi');
$sheet->setCellValue('O2', 'Masindi');
$sheet->setCellValue('P2', 'Donald');
$sheet->setCellValue('Q2', 'Kampala');
$sheet->setCellValue('R2', 'Lydia');
$sheet->setCellValue('S2', 'Kampala');

// Format headers
$sheet->getStyle('A1:S1')->getFont()->setBold(true);
foreach (range('A', 'S') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}

// Save the template
if (!is_dir('templates')) {
    mkdir('templates');
}
$writer = new Xlsx($spreadsheet);
$writer->save('templates/template_members.xlsx');
echo "Template generated at templates/template_members.xlsx";
?>