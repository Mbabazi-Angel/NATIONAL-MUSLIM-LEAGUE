<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    $_SESSION['error'] = "Access denied. Admins only.";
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

    // Get selected filter fields (multiple allowed, ensure unique)
    $selected_filters = [];
    if (isset($_GET['filter_by']) && is_array($_GET['filter_by'])) {
        foreach ($_GET['filter_by'] as $filter_key) {
            if (is_string($filter_key) && in_array($filter_key, array_keys($filter_options))) {
                $selected_filters[] = $filter_key;
            }
        }
        $selected_filters = array_unique($selected_filters); // Remove duplicates
    }

    // Build report data
    $report_data = [];
    $total_users = 0;

    // Get total users
    $sql_total = "
        SELECT COUNT(DISTINCT u.user_id) as total
        FROM user u
    ";
    $stmt_total = $pdo->prepare($sql_total);
    $stmt_total->execute();
    $total_users = $stmt_total->fetchColumn();

    // Generate report data for each selected filter
    if (!empty($selected_filters)) {
        foreach ($selected_filters as $filter) {
            $field = '';
            $table = '';
            switch ($filter) {
                case 'academic_level':
                    $field = 'COALESCE(ab.academic_level, "Unknown")';
                    $table = 'academic_background ab';
                    $join = 'LEFT JOIN academic_background ab ON u.user_id = ab.member_id';
                    break;
                case 'employment_status':
                    $field = 'COALESCE(e.employment_status, "Unknown")';
                    $table = 'employment e';
                    $join = 'LEFT JOIN employment e ON u.user_id = e.member_id';
                    break;
                case 'employment_type':
                    $field = 'COALESCE(e.employment_type, "Unknown")';
                    $table = 'employment e';
                    $join = 'LEFT JOIN employment e ON u.user_id = e.member_id';
                    break;
                case 'gender':
                    $field = 'COALESCE(m.gender, "Unknown")';
                    $table = 'member m';
                    $join = 'LEFT JOIN member m ON u.user_id = m.user_id';
                    break;
                case 'marital_status':
                    $field = 'COALESCE(m.marital_status, "Unknown")';
                    $table = 'member m';
                    $join = 'LEFT JOIN member m ON u.user_id = m.user_id';
                    break;
                case 'nationality':
                    $field = 'COALESCE(m.nationality, "Unknown")';
                    $table = 'member m';
                    $join = 'LEFT JOIN member m ON u.user_id = m.user_id';
                    break;
                case 'district':
                    $field = 'COALESCE(m.current_district, m.district_of_origin, "Unknown")';
                    $table = 'member m';
                    $join = 'LEFT JOIN member m ON u.user_id = m.user_id';
                    break;
                case 'school':
                    $field = 'COALESCE(ab.school_name, "Unknown")';
                    $table = 'academic_background ab';
                    $join = 'LEFT JOIN academic_background ab ON u.user_id = ab.member_id';
                    break;
            }

            if ($field && $table) {
                // Use a subquery to ensure one row per user
                $sql = "
                    SELECT $field as label, COUNT(DISTINCT u.user_id) as count
                    FROM user u
                    $join
                    GROUP BY $field
                ";
                $stmt = $pdo->prepare($sql);
                $stmt->execute();
                $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $report_data[$filter] = $results;

                // Debugging: Log the counts for verification
                error_log("Filter: $filter, Results: " . print_r($results, true));
            }
        }
    }

} catch (PDOException $e) {
    $_SESSION['error'] = "Database error: " . $e->getMessage();
    header("Location: login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Reports - National Muslim League</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        html, body {
            font-family: Arial, sans-serif;
            font-size: 14px;
            background: white;
            color: #333;
        }
        h1 { font-size: 1.75rem; }
        h2 { font-size: 1.5rem; }
        h3 { font-size: 1.25rem; }
        h4 { font-size: 1.1rem; }
        h5 { font-size: 1rem; }
        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }
        .sidebar {
            width: 200px;
            background: #2c3e50;
            color: white;
            padding: 0.75rem;
            position: fixed;
            height: 100%;
            overflow-y: auto;
        }
        .sidebar h4 {
            text-align: center;
            margin-bottom: 1.5rem;
            font-size: 1.1rem;
        }
        .sidebar .nav-link {
            color: white;
            padding: 0.5rem 0.75rem;
            border-radius: 4px;
            margin-bottom: 0.3rem;
            font-size: 0.9rem;
            transition: background 0.3s;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            background: #3498db;
        }
        .sidebar .nav-link.dropdown-toggle::after {
            margin-left: 0.5rem;
        }
        .sidebar .dropdown-menu {
            background: #2c3e50;
            border: none;
            width: 100%;
            padding: 0.5rem 0;
        }
        .sidebar .dropdown-item {
            color: white;
            padding: 0.5rem 1.5rem;
            font-size: 0.9rem;
            transition: background 0.3s;
        }
        .sidebar .dropdown-item:hover, .sidebar .dropdown-item.active {
            background: #3498db;
        }
        .content {
            margin-left: 200px;
            flex-grow: 1;
            padding: 1.5rem;
        }
        .dashboard-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 8px;
            padding: 1rem;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            margin-bottom: 1.5rem;
            min-height: calc(100vh - 3rem);
        }
        .filter-form {
            background: rgba(255, 255, 255, 0.95);
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
        }
        .btn {
            font-size: 0.9rem;
            padding: 0.4rem 0.6rem;
            vertical-align: middle;
        }
        .form-control, .form-select {
            font-size: 0.9rem;
            padding: 0.4rem 0.6rem;
        }
        .table {
            font-size: 0.9rem;
        }
        .table th, .table td {
            padding: 0.5rem;
            vertical-align: middle;
        }
        .stats-container {
            max-height: 60vh;
            overflow-y: auto;
            margin-top: 1rem;
        }
        .stats-table {
            font-size: 0.9rem;
        }
        .chart-container {
            max-width: 300px;
            height: 150px;
            margin: 10px auto;
        }
        .charts-display {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-around;
            gap: 20px;
        }
        .print-btn-container {
            text-align: right;
            margin-top: 10px;
        }
        .dropdown-checkbox {
            position: relative;
        }
        .dropdown-checkbox .dropdown-menu {
            position: absolute;
            background: white;
            border: 1px solid #ddd;
            padding: 10px;
            z-index: 1000;
            max-height: 200px;
            overflow-y: auto;
            width: 200px;
        }
        .dropdown-checkbox .form-check {
            margin-bottom: 5px;
        }
        .alert {
            padding: 0.5rem;
            margin-bottom: 1.5rem;
            border-radius: 0.2rem;
            font-size: 0.9rem;
        }
        .alert-success {
            color: #155724;
            background-color: #d4edda;
            border-color: #c3e6cb;
        }
        .alert-danger {
            color: #721c24;
            background-color: #f8d7da;
            border-color: #f5c6cb;
        }
        .nav-link-logout {
            color: white;
            padding: 0.5rem 0.75rem;
            border-radius: 4px;
            margin-bottom: 0.3rem;
            font-size: 0.9rem;
            transition: background 0.3s;
            display: block;
            text-decoration: none;
        }
        .nav-link-logout:hover {
            background: #3498db;
            text-decoration: none;
        }
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                position: static;
                height: auto;
                padding: 0.5rem;
            }
            .content {
                margin-left: 0;
                padding: 1rem;
            }
            .dashboard-card {
                min-height: calc(100vh - 2rem);
            }
            .chart-container {
                max-width: 100%;
            }
            .charts-display {
                flex-direction: column;
                align-items: center;
            }
        }
    </style>
    <script>
        $(document).ready(function() {
            if (typeof jQuery === 'undefined') {
                console.error('jQuery is not loaded');
                alert('jQuery failed to load. Please ensure the jQuery CDN is accessible.');
                return;
            }
            console.log('jQuery loaded:', $.fn.jquery);

            if (typeof bootstrap === 'undefined' || !$.fn.dropdown) {
                console.error('Bootstrap dropdown plugin is not available');
                alert('Bootstrap failed to load or dropdown plugin is missing. Please ensure the Bootstrap CDN is accessible.');
                return;
            }
            console.log('Bootstrap dropdown plugin loaded');

            if (typeof Chart === 'undefined') {
                console.error('Chart.js is not loaded');
                alert('Chart.js failed to load. Please ensure the Chart.js CDN is accessible.');
                return;
            }
            console.log('Chart.js loaded');

            // Initialize Bootstrap dropdowns
            $('.dropdown-toggle').dropdown();

            // Prevent filter dropdown from closing when clicking inside
            $('#filterByMenu').on('click', '.form-check, .form-check-input, .form-check-label', function(e) {
                e.stopPropagation();
            });

            // Close filter dropdown when clicking outside
            $(document).on('click', function(e) {
                if (!$(e.target).closest('.dropdown-checkbox').length && !$(e.target).is('#filterByBtn')) {
                    $('#filterByMenu').removeClass('show');
                }
            });

            // Toggle dropdown menus for sidebar
            let isUsersDropdownOpen = false;
            let isJobsDropdownOpen = false;
            $('#nav-users').click(function(e) {
                e.preventDefault();
                e.stopPropagation();
                isUsersDropdownOpen = !isUsersDropdownOpen;
                $(this).next('.dropdown-menu').toggleClass('show', isUsersDropdownOpen);
                console.log('Users dropdown toggled:', isUsersDropdownOpen ? 'open' : 'closed');
            });
            $('#nav-jobs').click(function(e) {
                e.preventDefault();
                e.stopPropagation();
                isJobsDropdownOpen = !isJobsDropdownOpen;
                $(this).next('.dropdown-menu').toggleClass('show', isJobsDropdownOpen);
                console.log('Jobs dropdown toggled:', isJobsDropdownOpen ? 'open' : 'closed');
            });

            $('.dropdown-menu').not('#filterByMenu').click(function(e) {
                e.stopPropagation();
            });

            // Highlight active page
            $('.nav-link, .dropdown-item').each(function() {
                if ($(this).attr('href') === window.location.pathname.split('/').pop()) {
                    $(this).addClass('active');
                    if ($(this).hasClass('dropdown-item')) {
                        $(this).closest('.nav-item.dropdown').find('.nav-link.dropdown-toggle').addClass('active');
                    }
                }
            });

            // Logout confirmation
            $('#logout-link').click(function(e) {
                e.preventDefault();
                if (confirm('Are you sure you want to log out?')) {
                    window.location.href = 'logout.php';
                }
            });

            // Filter checkbox handling
            $('.filter-checkbox').change(function() {
                let selectedFilters = [];
                $('.filter-checkbox:checked').each(function() {
                    selectedFilters.push($(this).val());
                });
                $('#filter-form').find('input[name="filter_by[]"]').remove();
                selectedFilters.forEach(function(filter) {
                    $('<input>').attr({
                        type: 'hidden',
                        name: 'filter_by[]',
                        value: filter
                    }).appendTo('#filter-form');
                });
            });

            // Initialize filters from URL
            const urlParams = new URLSearchParams(window.location.search);
            const initialFilters = urlParams.getAll('filter_by[]');
            if (initialFilters.length > 0) {
                initialFilters.forEach(function(filterValue) {
                    $(`.filter-checkbox[value="${filterValue}"]`).prop('checked', true);
                    $('<input>').attr({
                        type: 'hidden',
                        name: 'filter_by[]',
                        value: filterValue
                    }).appendTo('#filter-form');
                });
            }

            // Clear filters
            $('#clear-filters').click(function() {
                $('#filter-form')[0].reset();
                $('.filter-checkbox').prop('checked', false);
                $('#filter-form').find('input[name="filter_by[]"]').remove();
                window.location.href = 'reports.php';
            });

            // Chart generation
            <?php if (!empty($selected_filters) && !empty($report_data)): ?>
                <?php foreach ($selected_filters as $selected_filter): ?>
                    <?php if (isset($report_data[$selected_filter])): ?>
                        new Chart(document.getElementById('chart-<?php echo htmlspecialchars($selected_filter); ?>'), {
                            type: '<?php echo in_array($selected_filter, ['gender', 'employment_status']) ? 'pie' : 'bar'; ?>',
                            data: {
                                labels: [<?php echo implode(',', array_map(function($row) { return '"' . htmlspecialchars($row['label']) . '"'; }, $report_data[$selected_filter])); ?>],
                                datasets: [{
                                    label: '<?php echo htmlspecialchars($filter_options[$selected_filter]); ?>',
                                    data: [<?php echo implode(',', array_map(function($row) { return $row['count']; }, $report_data[$selected_filter])); ?>],
                                    backgroundColor: [
                                        'rgba(54, 162, 235, 0.5)',
                                        'rgba(255, 99, 132, 0.5)',
                                        'rgba(75, 192, 192, 0.5)',
                                        'rgba(153, 102, 255, 0.5)',
                                        'rgba(255, 159, 64, 0.5)',
                                        'rgba(100, 100, 100, 0.5)',
                                        'rgba(200, 50, 150, 0.5)',
                                        'rgba(50, 200, 100, 0.5)'
                                    ],
                                    borderColor: [
                                        'rgba(54, 162, 235, 1)',
                                        'rgba(255, 99, 132, 1)',
                                        'rgba(75, 192, 192, 1)',
                                        'rgba(153, 102, 255, 1)',
                                        'rgba(255, 159, 64, 1)',
                                        'rgba(100, 100, 100, 1)',
                                        'rgba(200, 50, 150, 1)',
                                        'rgba(50, 200, 100, 1)'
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
                                        text: '<?php echo htmlspecialchars($filter_options[$selected_filter]); ?>',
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
                                            },
                                            beginAtZero: true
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
            <?php endif; ?>
        });
    </script>
</head>
<body>
    <div class="dashboard-container">
        <nav class="sidebar">
            <h4>Admin - National Muslim League</h4>
            <ul class="nav flex-column">
                <li class="nav-item dropdown">
                    <a href="#" class="nav-link dropdown-toggle" id="nav-users" data-bs-toggle="dropdown" aria-expanded="false">Manage Users</a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="admin_dashboard.php">Manage Members</a></li>
                        <li><a class="dropdown-item" href="manage_admins.php">Manage Admins</a></li>
                    </ul>
                </li>
                <li class="nav-item dropdown">
                    <a href="#" class="nav-link dropdown-toggle" id="nav-jobs" data-bs-toggle="dropdown" aria-expanded="false">Jobs</a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="applicants.php">Applicants</a></li>
                        <li><a class="dropdown-item" href="posted_jobs.php">Posted Jobs</a></li>
                    </ul>
                </li>
                <li class="nav-item">
                    <a href="reports.php" class="nav-link active">Reports</a>
                </li>
                <li class="nav-item">
                    <a href="logout.php" class="nav-link-logout" id="logout-link">Logout</a>
                </li>
            </ul>
        </nav>

        <div class="content">
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success">
                    <?php echo htmlspecialchars($_SESSION['success']); ?>
                    <?php unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger">
                    <?php echo htmlspecialchars($_SESSION['error']); ?>
                    <?php unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>
            <div class="dashboard-card">
                <h2>Reports</h2>
                <div class="filter-form">
                    <form id="filter-form" method="GET" action="reports.php">
                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group dropdown-checkbox">
                                    <label for="filter_by">Filter By</label>
                                    <button type="button" id="filterByBtn" class="btn btn-primary dropdown-toggle form-control" data-bs-toggle="dropdown" aria-expanded="false">
                                        Choose Filter(s)
                                    </button>
                                    <ul class="dropdown-menu" id="filterByMenu">
                                        <?php foreach ($filter_options as $key => $label): ?>
                                            <li>
                                                <div class="form-check">
                                                    <input type="checkbox" class="form-check-input filter-checkbox" value="<?php echo htmlspecialchars($key); ?>" 
                                                        name="filter_by[]" id="filter_<?php echo htmlspecialchars($key); ?>"
                                                        <?php echo in_array($key, $selected_filters) ? 'checked' : ''; ?>>
                                                    <label class="form-check-label" for="filter_<?php echo htmlspecialchars($key); ?>">
                                                        <?php echo htmlspecialchars($label); ?>
                                                    </label>
                                                </div>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            </div>
                        </div><br><br>
                        <button type="submit" class="btn btn-primary">Generate Report</button>
                        <button type="button" id="clear-filters" class="btn btn-secondary">Clear Filters</button>
                    </form>

                    <?php if ($total_users && !empty($selected_filters)): ?>
                        <div class="stats-container">
                            <h4>Total Users: <?php echo $total_users; ?></h4>
                            
                            <?php foreach ($selected_filters as $selected_filter): ?>
                                <?php if (isset($report_data[$selected_filter]) && !empty($report_data[$selected_filter])): ?>
                                    <hr>
                                    <h5><?php echo htmlspecialchars($filter_options[$selected_filter]); ?> Report</h5>
                                    <table class="table table-bordered table-sm stats-table">
                                        <thead>
                                            <tr>
                                                <th>Value</th>
                                                <th>Count</th>
                                                <th>%</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            $filter_total = array_sum(array_column($report_data[$selected_filter], 'count'));
                                            foreach ($report_data[$selected_filter] as $row): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($row['label']); ?></td>
                                                    <td><?php echo $row['count']; ?></td>
                                                    <td><?php echo $filter_total > 0 ? number_format(($row['count'] / $filter_total) * 100, 1) : 0; ?>%</td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                <?php endif; ?>
                            <?php endforeach; ?>

                            <div class="charts-display">
                                <?php foreach ($selected_filters as $selected_filter): ?>
                                    <?php if (isset($report_data[$selected_filter]) && !empty($report_data[$selected_filter])): ?>
                                        <div class="chart-container">
                                            <canvas id="chart-<?php echo htmlspecialchars($selected_filter); ?>"></canvas>
                                        </div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>

                            <div class="print-btn-container">
                                <a href="print_reports.php?<?php echo http_build_query(['filter_by' => $selected_filters]); ?>" class="btn btn-primary">Print Selected Reports</a>
                            </div>
                        </div>
                    <?php else: ?>
                        <p>Please select one or more filters to view statistics.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

