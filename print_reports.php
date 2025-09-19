<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.php");
    exit();
}

require 'db.php';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Available filter fields
    $filter_options = [
        'academic_level' => 'Education Level',
        'employment_status' => 'Employment Status',
        'employment_type' => 'Employment Type',
        'gender' => 'Gender',
        'marital_status' => 'Marital Status',
        'nationality' => 'Nationality',
        'district' => 'District',
        'school' => 'School'
    ];

    // Get selected filter fields from URL
    $selected_filters = isset($_GET['filter_by']) && is_array($_GET['filter_by']) ? array_intersect($_GET['filter_by'], array_keys($filter_options)) : [];

    // Build report data
    $report_data = [];
    $total_users = 0;

    // Base query for reports
    $sql_reports = "
        SELECT COUNT(DISTINCT u.user_id) as count,
               %s as label
        FROM user u
        LEFT JOIN member m ON u.user_id = m.user_id
        LEFT JOIN academic_background ab ON u.user_id = ab.member_id
        LEFT JOIN employment e ON u.user_id = e.member_id
        WHERE 1=1
    ";
    $params = [];

    // Apply filters
    if (in_array('academic_level', $selected_filters) && !empty($_GET['academic_level']) && is_array($_GET['academic_level']) && count($_GET['academic_level']) > 0) {
        $placeholders = implode(',', array_fill(0, count($_GET['academic_level']), '?'));
        $sql_reports .= " AND ab.academic_level IN ($placeholders)";
        $params = array_merge($params, array_filter($_GET['academic_level'], function($value) { return $value !== ''; }));
    }
    if (in_array('employment_status', $selected_filters) && !empty($_GET['employment_status'])) {
        $sql_reports .= " AND e.employment_status = ?";
        $params[] = $_GET['employment_status'];
    }
    if (in_array('employment_type', $selected_filters) && !empty($_GET['employment_type'])) {
        $sql_reports .= " AND e.employment_type = ?";
        $params[] = $_GET['employment_type'];
    }
    if (in_array('gender', $selected_filters) && !empty($_GET['gender'])) {
        $sql_reports .= " AND m.gender = ?";
        $params[] = $_GET['gender'];
    }
    if (in_array('marital_status', $selected_filters) && !empty($_GET['marital_status'])) {
        $sql_reports .= " AND m.marital_status = ?";
        $params[] = $_GET['marital_status'];
    }
    if (in_array('nationality', $selected_filters) && !empty($_GET['nationality'])) {
        $sql_reports .= " AND m.nationality = ?";
        $params[] = $_GET['nationality'];
    }
    if (in_array('district', $selected_filters) && !empty($_GET['district'])) {
        $sql_reports .= " AND (m.current_district = ? OR m.district_of_origin = ?)";
        $params[] = $_GET['district'];
        $params[] = $_GET['district'];
    }
    if (in_array('school', $selected_filters) && !empty($_GET['school'])) {
        $sql_reports .= " AND ab.school_name = ?";
        $params[] = $_GET['school'];
    }

    // Generate report data
    foreach ($filter_options as $key => $label) {
        if (in_array($key, $selected_filters) || empty($selected_filters)) {
            $field = '';
            switch ($key) {
                case 'academic_level':
                    $field = 'ab.academic_level';
                    break;
                case 'employment_status':
                    $field = 'e.employment_status';
                    break;
                case 'employment_type':
                    $field = 'e.employment_type';
                    break;
                case 'gender':
                    $field = 'm.gender';
                    break;
                case 'marital_status':
                    $field = 'm.marital_status';
                    break;
                case 'nationality':
                    $field = 'm.nationality';
                    break;
                case 'district':
                    $field = 'COALESCE(m.current_district, m.district_of_origin)';
                    break;
                case 'school':
                    $field = 'ab.school_name';
                    break;
            }
            $sql = sprintf($sql_reports, $field);
            $sql .= " GROUP BY $field HAVING label IS NOT NULL";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $report_data[$key] = $results;

            if (!$total_users) {
                $sql_total = "SELECT COUNT(DISTINCT u.user_id) as total FROM user u LEFT JOIN member m ON u.user_id = m.user_id LEFT JOIN academic_background ab ON u.user_id = ab.member_id LEFT JOIN employment e ON u.user_id = e.member_id WHERE 1=1";
                $stmt_total = $pdo->prepare($sql_total);
                $stmt_total->execute($params);
                $total_users = $stmt_total->fetchColumn();
            }
        }
    }

} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Print Report - National Muslim League</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <script src="js/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body {
            font-family: Arial, sans-serif;
            padding: 20px;
            background: #f8f9fa;
        }
        .print-container {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .btn-custom {
            background: #3498db;
            color: white;
        }
        .btn-custom:hover {
            background: #2980b9;
        }
        .print-options {
            margin-bottom: 20px;
        }
        .stats-container {
            margin-top: 20px;
        }
        .stats-table {
            font-size: 0.85rem;
        }
        .stats-table th, .stats-table td {
            padding: 0.5rem;
        }
        .chart-container {
            max-width: 300px;
            height: 150px;
            margin: 10px auto;
        }
        @media print {
            .no-print {
                display: none;
            }
            .print-container {
                box-shadow: none;
                padding: 0;
            }
            .chart-container {
                display: none;
            }
            @page {
                margin: 0;
            }
            /* Suppress browser headers and footers */
            html, body {
                margin: 0;
                padding: 0;
            }
        }
        @media (max-width: 768px) {
            .print-container {
                padding: 10px;
            }
            .chart-container {
                max-width: 100%;
            }
        }
        .print-specs {
            display: none;
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: white;
            padding: 20px;
            border: 1px solid #ddd;
            box-shadow: 0 0 10px rgba(0,0,0,0.2);
            z-index: 1000;
        }
        .print-specs.show {
            display: block;
        }
    </style>
    <script>
        console.log('Script loading check started.');
        if (typeof jQuery === 'undefined') {
            console.error('jQuery is not loaded! Check path: js/jquery.min.js');
        } else {
            console.log('jQuery loaded, version:', jQuery.fn.jquery);
        }
        if (typeof Chart === 'undefined') {
            console.error('Chart.js is not loaded! Check CDN.');
        } else {
            console.log('Chart.js loaded.');
        }

        jQuery(document).ready(function($) {
            console.log('jQuery document ready.');

            // Initialize charts
            <?php foreach ($filter_options as $key => $label): ?>
                <?php if (isset($report_data[$key])): ?>
                    new Chart(document.getElementById('chart-<?php echo htmlspecialchars($key); ?>'), {
                        type: '<?php echo in_array($key, ['gender', 'employment_status']) ? 'pie' : 'bar'; ?>',
                        data: {
                            labels: [<?php echo implode(',', array_map(function($row) { return '"' . htmlspecialchars($row['label']) . '"'; }, $report_data[$key])); ?>],
                            datasets: [{
                                label: '<?php echo htmlspecialchars($label); ?>',
                                data: [<?php echo implode(',', array_map(function($row) { return $row['count']; }, $report_data[$key])); ?>],
                                backgroundColor: [
                                    'rgba(54, 162, 235, 0.5)',
                                    'rgba(255, 99, 132, 0.5)',
                                    'rgba(75, 192, 192, 0.5)',
                                    'rgba(153, 102, 255, 0.5)',
                                    'rgba(255, 159, 64, 0.5)'
                                ],
                                borderColor: [
                                    'rgba(54, 162, 235, 1)',
                                    'rgba(255, 99, 132, 1)',
                                    'rgba(75, 192, 192, 1)',
                                    'rgba(153, 102, 255, 1)',
                                    'rgba(255, 159, 64, 1)'
                                ],
                                borderWidth: 1
                            }]
                        },
                        options: {
                            responsive: true,
                            plugins: {
                                legend: {
                                    position: 'top',
                                    labels: {
                                        font: {
                                            size: 10
                                        }
                                    }
                                },
                                title: {
                                    display: true,
                                    text: '<?php echo htmlspecialchars($label); ?>',
                                    font: {
                                        size: 12
                                    }
                                }
                            },
                            scales: {
                                y: {
                                    ticks: {
                                        font: {
                                            size: 10
                                        }
                                    }
                                },
                                x: {
                                    ticks: {
                                        font: {
                                            size: 10
                                        }
                                    }
                                }
                            }
                        }
                    });
                <?php endif; ?>
            <?php endforeach; ?>

            // Show print specifications
            $('#showPrintSpecs').click(function() {
                $('#printSpecs').toggleClass('show');
            });

            // Close print specs
            $('#cancelPrint').click(function() {
                $('#printSpecs').removeClass('show');
            });

            // Print function
            $('#printReport').click(function() {
                var paperSize = $('#paperSize').val();
                var orientation = $('#orientation').val();
                document.body.style.width = paperSize === 'A4' ? '210mm' : '297mm';
                if (orientation === 'landscape') {
                    $('head').append('<style>@media print { @page { size: ' + paperSize + ' landscape; } }</style>');
                } else {
                    $('head').append('<style>@media print { @page { size: ' + paperSize + ' portrait; } }</style>');
                }
                $('#printSpecs').removeClass('show');
                window.print();
            });
        });
    </script>
</head>
<body>
    <div class="print-container">
        <div class="print-options no-print">
            <button id="showPrintSpecs" class="btn btn-primary">Print</button>
            <a href="reports.php" class="btn btn-secondary">Back</a>
            <div id="printSpecs" class="print-specs">
                <h4>Print Specifications</h4>
                <div class="form-group">
                    <label for="paperSize">Paper Size:</label>
                    <select id="paperSize" class="form-control">
                        <option value="A4">A4</option>
                        <option value="A3">A3</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="orientation">Orientation:</label>
                    <select id="orientation" class="form-control">
                        <option value="portrait">Portrait</option>
                        <option value="landscape">Landscape</option>
                    </select>
                </div>
                <button id="printReport" class="btn btn-primary">Print Now</button>
                <button id="cancelPrint" class="btn btn-secondary">Cancel</button>
            </div>
        </div>

        <h2>Statistical Report</h2>

        <div class="stats-container">
            <?php if ($total_users): ?>
                <h4>Total Users: <?php echo $total_users; ?></h4>
                <?php foreach ($report_data as $key => $data): ?>
                    <h5><?php echo htmlspecialchars($filter_options[$key]); ?></h5>
                    <table class="table table-bordered table-sm stats-table">
                        <thead>
                            <tr>
                                <th>Value</th>
                                <th>Count</th>
                                <th>%</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($data as $row): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['label']); ?></td>
                                    <td><?php echo $row['count']; ?></td>
                                    <td><?php echo number_format(($row['count'] / $total_users) * 100, 1); ?>%</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <div class="chart-container no-print">
                        <canvas id="chart-<?php echo htmlspecialchars($key); ?>"></canvas>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p>No data available for the selected filters.</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>