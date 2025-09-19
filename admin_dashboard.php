<?php
session_start();

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    $_SESSION['error'] = "Access denied. Admins only.";
    header("Location: login.php");
    exit();
}

// Database connection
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

    // Get selected filter fields
    $selected_filters = isset($_GET['filter_by']) && is_array($_GET['filter_by']) ? array_intersect($_GET['filter_by'], array_keys($filter_options)) : [];

    // Build dynamic query for Members section, excluding Admins
    $sql = "
        SELECT DISTINCT u.user_id, u.email, u.contact, u.role, u.created_at,
               m.member_name, m.maiden_name, m.gender, m.marital_status, m.nationality, m.tribe,
               m.phone1, m.phone2, m.current_district, m.current_town, m.current_parish, m.district_of_origin, m.town_of_origin,
               m.father_name, m.father_address, m.mother_name, m.mother_address, m.current_photo
        FROM user u
        LEFT JOIN member m ON u.user_id = m.user_id
        LEFT JOIN academic_background ab ON u.user_id = ab.member_id
        LEFT JOIN employment e ON u.user_id = e.member_id
        WHERE u.role != 'Admin'
    ";

    $params = [];

    // Apply filters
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

    $sql .= " ORDER BY u.created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch filter options
    $stmt = $pdo->query("SELECT DISTINCT academic_level FROM academic_background WHERE academic_level IS NOT NULL ORDER BY academic_level");
    $academic_levels = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];

    $stmt = $pdo->query("SELECT DISTINCT employment_status FROM employment WHERE employment_status IS NOT NULL ORDER BY employment_status");
    $employment_statuses = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];

    $stmt = $pdo->query("SELECT DISTINCT employment_type FROM employment WHERE employment_type IS NOT NULL ORDER BY employment_type");
    $employment_types = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];

    $genders = ['Male', 'Female'];

    $stmt = $pdo->query("SELECT DISTINCT marital_status FROM member WHERE marital_status IS NOT NULL ORDER BY marital_status");
    $marital_statuses = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];

    $stmt = $pdo->query("SELECT DISTINCT nationality FROM member WHERE nationality IS NOT NULL ORDER BY nationality");
    $nationalities = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];

    $stmt = $pdo->query("SELECT DISTINCT current_district FROM member WHERE current_district IS NOT NULL 
                         UNION SELECT DISTINCT district_of_origin FROM member WHERE district_of_origin IS NOT NULL 
                         ORDER BY current_district");
    $districts = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];

    $stmt = $pdo->query("SELECT DISTINCT school_name FROM academic_background WHERE school_name IS NOT NULL ORDER BY school_name");
    $schools = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];

} catch (PDOException $e) {
    $_SESSION['error'] = "Database error: " . htmlspecialchars($e->getMessage());
    header("Location: login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Admin Dashboard - National Muslim League</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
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
        }
        .filter-form {
            margin-bottom: 1.5rem;
        }
        .table-responsive {
            border-radius: 8px;
            padding: 1rem;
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
            align-items: center;
        }
        .table .btn {
            margin: 0 !important;
            vertical-align: middle;
        }
        .search-container {
            float: right;
            margin-bottom: 10px;
        }
        #searchInput {
            padding: 0.4rem 0.6rem;
            width: 200px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 0.9rem;
        }
        .dropdown-checkbox {
            position: relative;
        }
        .dropdown-checkbox .dropdown-menu {
            display: none;
            position: absolute;
            background: white;
            border: 1px solid #ddd;
            padding: 10px;
            z-index: 1000;
            max-height: 200px;
            overflow-y: auto;
            width: 200px;
        }
        .dropdown-checkbox .dropdown-menu.show {
            display: block;
        }
        .dropdown-checkbox .form-check {
            margin-bottom: 5px;
        }
        .print-btn-container {
            text-align: right;
            margin-top: 10px;
        }
        .import-export-container {
            margin-bottom: 1.5rem;
            display: flex;
            gap: 10px;
            align-items: center;
        }
        .action-buttons {
            display: flex;
            gap: 5px;
        }
        .action-buttons .btn-sm {
            padding: 4px 8px;
        }
        .filter-field {
            display: none;
        }
        .selected-filters {
            margin-top: 10px;
            display: flex;
            flex-wrap: wrap;
            gap: 5px;
        }
        .selected-filter {
            background: #e9ecef;
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 0.9em;
            display: flex;
            align-items: center;
        }
        .selected-filter .remove-filter {
            margin-left: 5px;
            cursor: pointer;
            color: #dc3545;
            font-weight: bold;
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
        #addMemberFormContainer {
            display: none;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        .member-photo {
            width: 40px;
            height: 40px;
            object-fit: cover;
            border-radius: 50%;
            margin-right: 0.75rem;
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
            .search-container {
                float: none;
                text-align: center;
            }
            #searchInput {
                width: 100%;
            }
            .import-export-container {
                flex-direction: column;
                align-items: flex-start;
            }
            .member-photo {
                width: 35px;
                height: 35px;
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

            // Initialize Bootstrap dropdowns
            $('.dropdown-toggle').each(function() {
                $(this).dropdown();
            });

            // Toggle dropdown menus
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

            $('.dropdown-menu').click(function(e) {
                e.stopPropagation();
            });

            // Highlight active page
            $('.dropdown-item').each(function() {
                if ($(this).attr('href') === window.location.pathname.split('/').pop()) {
                    $(this).addClass('active');
                    $(this).closest('.nav-item.dropdown').find('.nav-link.dropdown-toggle').addClass('active');
                }
            });

            // Logout confirmation
            $('#logout-link').click(function(e) {
                e.preventDefault();
                if (confirm('Are you sure you want to log out?')) {
                    window.location.href = 'logout.php';
                }
            });

            // Toggle Add Member form
            $('#addMemberBtn').click(function() {
                $('#addMemberFormContainer').toggle();
            });

            // Handle Add Member form submission
            $('#addMemberForm').submit(function(e) {
                e.preventDefault();
                var formData = new FormData(this);
                $.ajax({
                    url: 'add_member.php',
                    method: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    dataType: 'json',
                    success: function(response) {
                        try {
                            let res = typeof response === 'string' ? JSON.parse(response) : response;
                            if (res.success) {
                                $('#addMemberFormContainer').hide();
                                $('#addMemberForm')[0].reset();
                                alert('Member added successfully');
                                location.reload();
                            } else {
                                alert('Error: ' + res.message);
                            }
                        } catch (e) {
                            console.error('Invalid JSON response:', response, e);
                            alert('An error occurred while adding member.');
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX Error:', status, error, xhr.responseText);
                        alert('Failed to add member.');
                    }
                });
            });

            // Update selected filters display
            function updateSelectedFiltersDisplay() {
                var selected = $('.filter-checkbox:checked').map(function() {
                    return {
                        value: $(this).val(),
                        label: $(this).next('label').text()
                    };
                }).get();
                
                $('#selectedFilters').empty();
                selected.forEach(function(filter) {
                    $('#selectedFilters').append(
                        '<span class="selected-filter">' + 
                        filter.label + 
                        '<span class="remove-filter" data-value="' + filter.value + '">×</span>' +
                        '</span>'
                    );
                    $('#filter-' + filter.value).show();
                });
                $('#filterByHidden').val(selected.map(f => f.value).join(','));
            }

            $('#clear-filters').click(function() {
                $('#filter-form')[0].reset();
                $('.filter-checkbox').prop('checked', false);
                $('.filter-field').hide();
                $('#filterByHidden').val('');
                $('#selectedFilters').empty();
                window.location.href = 'admin_dashboard.php';
            });

            $('#searchInput').on('keyup', function() {
                var value = $(this).val().toLowerCase();
                $('#userTable tbody tr').filter(function() {
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
                });
            });

            $('#filterByBtn').click(function(e) {
                e.stopPropagation();
                $('#filterByMenu').toggleClass('show');
            });

            $(document).click(function(e) {
                if (!$(e.target).closest('.dropdown-checkbox').length) {
                    $('#filterByMenu').removeClass('show');
                }
            });

            $('.filter-checkbox').change(function() {
                var value = $(this).val();
                if ($(this).is(':checked')) {
                    $('#filter-' + value).show();
                } else {
                    $('#filter-' + value).hide();
                    $('#filter-' + value).find('select, input').val('');
                }
                updateSelectedFiltersDisplay();
            });

            $(document).on('click', '.remove-filter', function() {
                var value = $(this).data('value');
                $('.filter-checkbox[value="' + value + '"]').prop('checked', false);
                $('#filter-' + value).hide();
                $('#filter-' + value).find('select, input').val('');
                updateSelectedFiltersDisplay();
            });

            <?php if (!empty($selected_filters)): ?>
                <?php foreach ($selected_filters as $field): ?>
                    $('#filter-<?php echo htmlspecialchars($field); ?>').show();
                    $('.filter-checkbox[value="<?php echo htmlspecialchars($field); ?>"]').prop('checked', true);
                <?php endforeach; ?>
                updateSelectedFiltersDisplay();
            <?php endif; ?>

            $(document).on('click', '.view-details', function(e) {
                e.preventDefault();
                var userId = $(this).data('id');
                $.ajax({
                    url: 'get_user_details.php',
                    method: 'GET',
                    data: { user_id: userId },
                    success: function(response) {
                        $('#userDetailsBody').html(response);
                        if (typeof bootstrap !== 'undefined' && $.fn.modal) {
                            $('#userDetailsModal').modal('show');
                        } else {
                            console.error('Bootstrap modal function is not available');
                            alert('Cannot open member details modal.');
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX Error:', status, error, xhr.responseText);
                        alert('Failed to fetch member details.');
                    }
                });
            });

            $(document).on('click', '.delete-member', function(e) {
                e.preventDefault();
                var userId = $(this).data('id');
                if (confirm('Are you sure you want to delete this member?')) {
                    $.ajax({
                        url: 'delete_member.php',
                        method: 'POST',
                        data: { user_id: userId },
                        dataType: 'json',
                        success: function(response) {
                            try {
                                let res = typeof response === 'string' ? JSON.parse(response) : response;
                                if (res.success) {
                                    alert('Member deleted successfully');
                                    location.reload();
                                } else {
                                    alert('Error: ' + res.message);
                                }
                            } catch (e) {
                                console.error('Invalid JSON response:', response, e);
                                alert('An error occurred while deleting member.');
                            }
                        },
                        error: function(xhr, status, error) {
                            console.error('AJAX Error:', status, error, xhr.responseText);
                            alert('Failed to delete member.');
                        }
                    });
                }
            });
        });
    </script>
</head>
<body>
    <!-- User Details Modal -->
    <div class="modal fade" id="userDetailsModal" tabindex="-1" aria-labelledby="userDetailsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="userDetailsModalLabel">Member Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="userDetailsBody"></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <div class="dashboard-container">
        <nav class="sidebar">
            <h4>Admin - National Muslim League</h4>
            <ul class="nav flex-column">
                <li class="nav-item dropdown">
                    <a href="#" class="nav-link dropdown-toggle" id="nav-users" data-bs-toggle="dropdown" aria-expanded="false">Manage Users</a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item active" href="admin_dashboard.php">Manage Members</a></li>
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
                    <a href="reports.php" class="nav-link">Reports</a>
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
                <h2>Manage Members</h2>
                <div class="import-export-container">
                    <button id="addMemberBtn" class="btn btn-success">Add Member</button>
                    <form action="import_members.php" method="POST" enctype="multipart/form-data" style="display: inline;">
                        <label for="excel_file">Upload Excel File</label>
                        <input type="file" id="excel_file" name="excel_file" accept=".xlsx, .xls" required style="display: inline-block; margin-right: 10px;">
                        <button type="submit" class="btn btn-primary">Import Excel</button>
                    </form>
                    <a href="templates/template_members .xlsx" class="btn btn-info">Download Excel Template</a>
                    <a href="export_members.php?<?php echo htmlspecialchars(http_build_query($_GET)); ?>" class="btn btn-info">Export to Excel</a>
                </div>
                <div id="addMemberFormContainer">
                    <h3>Add New Member</h3>
                    <form id="addMemberForm" enctype="multipart/form-data">
                        <div class="row">
                            <div class="col-md-2 form-group">
                                <label for="member_name">Full Name *</label>
                                <input type="text" class="form-control" id="member_name" name="member_name" required>
                            </div>
                            <div class="col-md-2 form-group">
                                <label for="maiden_name">Maiden Name</label>
                                <input type="text" class="form-control" id="maiden_name" name="maiden_name">
                            </div>
                            <div class="col-md-2 form-group">
                                <label for="gender">Gender</label>
                                <select class="form-control" id="gender" name="gender">
                                    <option value="">Select Gender</option>
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                </select>
                            </div>
                            <div class="col-md-2 form-group">
                                <label for="marital_status">Marital Status</label>
                                <select class="form-control" id="marital_status" name="marital_status">
                                    <option value="">Select Marital Status</option>
                                    <?php foreach ($marital_statuses as $status): ?>
                                        <option value="<?php echo htmlspecialchars($status); ?>"><?php echo htmlspecialchars($status); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2 form-group">
                                <label for="nationality">Nationality</label>
                                <input type="text" class="form-control" id="nationality" name="nationality">
                            </div>
                            <div class="col-md-2 form-group">
                                <label for="tribe">Tribe</label>
                                <input type="text" class="form-control" id="tribe" name="tribe">
                            </div>
                            <div class="col-md-2 form-group">
                                <label for="email">Email *</label>
                                <input type="email" class="form-control" id="email" name="email" required>
                            </div>
                            <div class="col-md-2 form-group">
                                <label for="phone1">Phone 1</label>
                                <input type="text" class="form-control" id="phone1" name="phone1">
                            </div>
                            <div class="col-md-2 form-group">
                                <label for="phone2">Phone 2</label>
                                <input type="text" class="form-control" id="phone2" name="phone2">
                            </div>
                            <div class="col-md-2 form-group">
                                <label for="current_photo">Photo</label>
                                <input type="file" class="form-control" id="current_photo" name="current_photo" accept="image/*">
                            </div>
                            <div class="col-md-2 form-group">
                                <label for="current_district">Current District</label>
                                <select class="form-control" id="current_district" name="current_district">
                                    <option value="">Select District</option>
                                    <?php foreach ($districts as $district): ?>
                                        <option value="<?php echo htmlspecialchars($district); ?>"><?php echo htmlspecialchars($district); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2 form-group">
                                <label for="current_parish">Current Parish</label>
                                <input type="text" class="form-control" id="current_parish" name="current_parish">
                            </div>
                            <div class="col-md-2 form-group">
                                <label for="current_town">Current Town</label>
                                <input type="text" class="form-control" id="current_town" name="current_town">
                            </div>
                            <div class="col-md-2 form-group">
                                <label for="district_of_origin">District of Origin</label>
                                <select class="form-control" id="district_of_origin" name="district_of_origin">
                                    <option value="">Select District</option>
                                    <?php foreach ($districts as $district): ?>
                                        <option value="<?php echo htmlspecialchars($district); ?>"><?php echo htmlspecialchars($district); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2 form-group">
                                <label for="town_of_origin">Town of Origin</label>
                                <input type="text" class="form-control" id="town_of_origin" name="town_of_origin">
                            </div>
                            <div class="col-md-2 form-group">
                                <label for="father_name">Father's Name</label>
                                <input type="text" class="form-control" id="father_name" name="father_name">
                            </div>
                            <div class="col-md-2 form-group">
                                <label for="father_address">Father's Address</label>
                                <input type="text" class="form-control" id="father_address" name="father_address">
                            </div>
                            <div class="col-md-2 form-group">
                                <label for="mother_name">Mother's Name</label>
                                <input type="text" class="form-control" id="mother_name" name="mother_name">
                            </div>
                            <div class="col-md-2 form-group">
                                <label for="mother_address">Mother's Address</label>
                                <input type="text" class="form-control" id="mother_address" name="mother_address">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary">Save Member</button>
                    </form>
                </div>
                <div class="filter-form">
                    <form id="filter-form" method="GET" action="admin_dashboard.php">
                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group dropdown-checkbox">
                                    <label for="filterByHidden">Filter By</label>
                                    <button type="button" id="filterByBtn" class="btn btn-outline-secondary form-control">Select Filters</button>
                                    <div class="dropdown-menu" id="filterByMenu">
                                        <?php foreach ($filter_options as $key => $label): ?>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input filter-checkbox" value="<?php echo htmlspecialchars($key); ?>" 
                                                       <?php echo in_array($key, $selected_filters) ? 'checked' : ''; ?> id="checkbox-<?php echo htmlspecialchars($key); ?>">
                                                <label class="form-check-label" for="checkbox-<?php echo htmlspecialchars($key); ?>"><?php echo htmlspecialchars($label); ?></label>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <input type="hidden" id="filterByHidden" name="filter_by[]">
                                </div>
                                <div id="selectedFilters" class="selected-filters"></div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-2 filter-field" id="filter-academic_level">
                                <div class="form-group">
                                    <label for="academic_level">Education Level</label>
                                    <select class="form-control" id="academic_level" name="academic_level[]">
                                        <option value="">All</option>
                                        <?php foreach ($academic_levels as $level): ?>
                                            <option value="<?php echo htmlspecialchars($level); ?>" <?php echo isset($_GET['academic_level']) && in_array($level, (array)$_GET['academic_level']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($level); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2 filter-field" id="filter-employment_status">
                                <div class="form-group">
                                    <label for="employment_status">Employment Status</label>
                                    <select class="form-control" id="employment_status" name="employment_status">
                                        <option value="">All</option>
                                        <?php foreach ($employment_statuses as $status): ?>
                                            <option value="<?php echo htmlspecialchars($status); ?>" <?php echo isset($_GET['employment_status']) && $_GET['employment_status'] === $status ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($status); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2 filter-field" id="filter-employment_type">
                                <div class="form-group">
                                    <label for="employment_type">Employment Type</label>
                                    <select class="form-control" id="employment_type" name="employment_type">
                                        <option value="">All</option>
                                        <?php foreach ($employment_types as $type): ?>
                                            <option value="<?php echo htmlspecialchars($type); ?>" <?php echo isset($_GET['employment_type']) && $_GET['employment_type'] === $type ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($type); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2 filter-field" id="filter-gender">
                                <div class="form-group">
                                    <label for="gender">Gender</label>
                                    <select class="form-control" id="gender" name="gender">
                                        <option value="">All</option>
                                        <?php foreach ($genders as $gender): ?>
                                            <option value="<?php echo htmlspecialchars($gender); ?>" <?php echo isset($_GET['gender']) && $_GET['gender'] === $gender ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($gender); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2 filter-field" id="filter-marital_status">
                                <div class="form-group">
                                    <label for="marital_status">Marital Status</label>
                                    <select class="form-control" id="marital_status" name="marital_status">
                                        <option value="">All</option>
                                        <?php foreach ($marital_statuses as $status): ?>
                                            <option value="<?php echo htmlspecialchars($status); ?>" <?php echo isset($_GET['marital_status']) && $_GET['marital_status'] === $status ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($status); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2 filter-field" id="filter-nationality">
                                <div class="form-group">
                                    <label for="nationality">Nationality</label>
                                    <select class="form-control" id="nationality" name="nationality">
                                        <option value="">All</option>
                                        <?php foreach ($nationalities as $nationality): ?>
                                            <option value="<?php echo htmlspecialchars($nationality); ?>" <?php echo isset($_GET['nationality']) && $_GET['nationality'] === $nationality ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($nationality); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2 filter-field" id="filter-district">
                                <div class="form-group">
                                    <label for="district">District</label>
                                    <select class="form-control" id="district" name="district">
                                        <option value="">All</option>
                                        <?php foreach ($districts as $district): ?>
                                            <option value="<?php echo htmlspecialchars($district); ?>" <?php echo isset($_GET['district']) && $_GET['district'] === $district ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($district); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2 filter-field" id="filter-school">
                                <div class="form-group">
                                    <label for="school">School</label>
                                    <select class="form-control" id="school" name="school">
                                        <option value="">All</option>
                                        <?php foreach ($schools as $school): ?>
                                            <option value="<?php echo htmlspecialchars($school); ?>" <?php echo isset($_GET['school']) && $_GET['school'] === $school ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($school); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary">Apply Filters</button>
                        <button type="button" id="clear-filters" class="btn btn-secondary">Clear Filters</button>
                    </form>
                </div>
                <div class="print-btn-container">
                    <a href="print_users.php?<?php echo htmlspecialchars(http_build_query($_GET)); ?>" class="btn btn-info">Print</a>
                </div>
                <div class="table-responsive">
                    <div class="search-container">
                        <input type="text" id="searchInput" placeholder="Search table...">
                    </div>
                    <table class="table table-bordered" id="userTable">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Full Name</th>
                                <th>Contact Info</th>
                                <th>Demographics</th>
                                <th>Address</th>
                                <th>Family</th>
                                <th>Photo</th>
                                <th>Role</th>
                                <th>Registered On</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $index => $user): ?>
                                <tr>
                                    <td><?php echo $index + 1; ?></td>
                                    <td>
                                        <?php echo htmlspecialchars($user['member_name'] ?? 'N/A'); ?><br>
                                        Maiden: <?php echo htmlspecialchars($user['maiden_name'] ?? 'N/A'); ?>
                                    </td>
                                    <td>
                                        Email: <?php echo htmlspecialchars($user['email'] ?? 'N/A'); ?><br>
                                        Phone1: <?php echo htmlspecialchars($user['phone1'] ?? 'N/A'); ?><br>
                                        Phone2: <?php echo htmlspecialchars($user['phone2'] ?? 'N/A'); ?>
                                    </td>
                                    <td>
                                        Gender: <?php echo htmlspecialchars($user['gender'] ?? 'N/A'); ?><br>
                                        Nationality: <?php echo htmlspecialchars($user['nationality'] ?? 'N/A'); ?><br>
                                        Marital: <?php echo htmlspecialchars($user['marital_status'] ?? 'N/A'); ?><br>
                                        Tribe: <?php echo htmlspecialchars($user['tribe'] ?? 'N/A'); ?>
                                    </td>
                                    <td>
                                        Current: <?php echo htmlspecialchars($user['current_district'] ?? 'N/A'); ?>, 
                                        <?php echo htmlspecialchars($user['current_parish'] ?? 'N/A'); ?>, 
                                        <?php echo htmlspecialchars($user['current_town'] ?? 'N/A'); ?><br>
                                        Origin: <?php echo htmlspecialchars($user['district_of_origin'] ?? 'N/A'); ?>, 
                                        <?php echo htmlspecialchars($user['town_of_origin'] ?? 'N/A'); ?>
                                    </td>
                                    <td>
                                        Father: <?php echo htmlspecialchars($user['father_name'] ?? 'N/A'); ?>, 
                                        <?php echo htmlspecialchars($user['father_address'] ?? 'N/A'); ?><br>
                                        Mother: <?php echo htmlspecialchars($user['mother_name'] ?? 'N/A'); ?>, 
                                        <?php echo htmlspecialchars($user['mother_address'] ?? 'N/A'); ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($user['current_photo']) && file_exists($user['current_photo'])): ?>
                                            <img src="<?php echo htmlspecialchars($user['current_photo']); ?>" alt="Member Photo" class="member-photo">
                                        <?php else: ?>
                                            <img src="images/default-profile.png" alt="No Photo" class="member-photo">
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($user['role'] ?? 'N/A'); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                    <td class="action-buttons">
                                        <button class="btn btn-info btn-sm view-details" data-id="<?php echo htmlspecialchars($user['user_id']); ?>">View</button>
                                        <a href="edit_member.php?id=<?php echo htmlspecialchars($user['user_id']); ?>" class="btn btn-warning btn-sm">Edit</a>
                                        <button class="btn btn-danger btn-sm delete-member" data-id="<?php echo htmlspecialchars($user['user_id']); ?>">Delete</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>