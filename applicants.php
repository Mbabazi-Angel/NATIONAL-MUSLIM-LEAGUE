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

    // Fetch job applications with related job and applicant details
    $sql = "
        SELECT ja.application_id, ja.job_id, ja.applicant_id, ja.education_history, ja.employment_history, 
               ja.application_date, ja.status, j.job_title, u.email, m.member_name
        FROM job_applications ja
        LEFT JOIN jobs j ON ja.job_id = j.job_id
        LEFT JOIN user u ON ja.applicant_id = u.user_id
        LEFT JOIN member m ON u.user_id = m.user_id
        ORDER BY ja.application_date DESC
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $applications = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $_SESSION['error'] = "Database error: " . htmlspecialchars($e->getMessage());
    header("Location: login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Applicants - National Muslim League</title>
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
        .action-buttons {
            display: flex;
            gap: 5px;
        }
        .action-buttons .btn-sm {
            padding: 4px 8px;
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
            .search-container {
                float: none;
                text-align: center;
            }
            #searchInput {
                width: 100%;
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

            if (typeof bootstrap === 'undefined' || !$.fn.modal || !$.fn.dropdown) {
                console.error('Bootstrap plugins are not available');
                alert('Bootstrap failed to load or required plugins are missing. Please ensure the Bootstrap CDN is accessible.');
                return;
            }
            console.log('Bootstrap plugins loaded');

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

            // Search functionality
            $('#searchInput').on('keyup', function() {
                var value = $(this).val().toLowerCase();
                $('#applicationTable tbody tr').filter(function() {
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
                });
            });

            // View application details
            $(document).on('click', '.view-details', function(e) {
                e.preventDefault();
                var applicationId = $(this).data('id');
                $.ajax({
                    url: 'get_application_details.php',
                    method: 'GET',
                    data: { application_id: applicationId },
                    dataType: 'json',
                    success: function(response) {
                        try {
                            let res = typeof response === 'string' ? JSON.parse(response) : response;
                            if (res.success) {
                                $('#applicationDetailsBody').html(res.data);
                                $('#applicationDetailsModal').modal('show');
                            } else {
                                alert('Error: ' + res.message);
                            }
                        } catch (e) {
                            console.error('Invalid JSON response:', response, e);
                            alert('An error occurred while fetching application details.');
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX Error:', status, error, xhr.responseText);
                        alert('Failed to fetch application details.');
                    }
                });
            });

            // Delete application
            $(document).on('click', '.delete-application', function(e) {
                e.preventDefault();
                var applicationId = $(this).data('id');
                if (confirm('Are you sure you want to delete this application?')) {
                    $.ajax({
                        url: 'delete_application.php',
                        method: 'POST',
                        data: { application_id: applicationId },
                        dataType: 'json',
                        success: function(response) {
                            try {
                                let res = typeof response === 'string' ? JSON.parse(response) : response;
                                if (res.success) {
                                    alert('Application deleted successfully');
                                    location.reload();
                                } else {
                                    alert('Error: ' + res.message);
                                }
                            } catch (e) {
                                console.error('Invalid JSON response:', response, e);
                                alert('An error occurred while deleting application.');
                            }
                        },
                        error: function(xhr, status, error) {
                            console.error('AJAX Error:', status, error, xhr.responseText);
                            alert('Failed to delete application.');
                        }
                    });
                }
            });
        });
    </script>
</head>
<body>
    <!-- Application Details Modal -->
    <div class="modal fade" id="applicationDetailsModal" tabindex="-1" aria-labelledby="applicationDetailsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="applicationDetailsModalLabel">Application Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="applicationDetailsBody"></div>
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
                        <li><a class="dropdown-item" href="admin_dashboard.php">Manage Members</a></li>
                        <li><a class="dropdown-item" href="manage_admins.php">Manage Admins</a></li>
                    </ul>
                </li>
                <li class="nav-item dropdown">
                    <a href="#" class="nav-link dropdown-toggle" id="nav-jobs" data-bs-toggle="dropdown" aria-expanded="false">Jobs</a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item active" href="applicants.php">Applicants</a></li>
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
                <h2>Job Applicants</h2>
                <div class="table-responsive">
                    <div class="search-container">
                        <input type="text" id="searchInput" placeholder="Search applicants...">
                    </div>
                    <table class="table table-bordered" id="applicationTable">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Applicant Name</th>
                                <th>Email</th>
                                <th>Job Title</th>
                                <th>Application Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($applications as $index => $application): ?>
                                <tr>
                                    <td><?php echo $index + 1; ?></td>
                                    <td><?php echo htmlspecialchars($application['member_name'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($application['email'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($application['job_title'] ?? 'N/A'); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($application['application_date'])); ?></td>
                                    <td><?php echo htmlspecialchars($application['status'] ?? 'N/A'); ?></td>
                                    <td class="action-buttons">
                                        <button class="btn btn-info btn-sm view-details" data-id="<?php echo htmlspecialchars($application['application_id']); ?>">View</button>
                                        <button class="btn btn-danger btn-sm delete-application" data-id="<?php echo htmlspecialchars($application['application_id']); ?>">Delete</button>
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