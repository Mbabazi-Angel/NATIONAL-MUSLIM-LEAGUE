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

    // Update expired jobs
    $stmt = $pdo->prepare("
        UPDATE jobs 
        SET is_active = 0 
        WHERE expiry_date <= NOW() AND is_active = 1
    ");
    $stmt->execute();

    // Fetch active posted jobs
    $sql = "
        SELECT j.job_id, j.job_title, j.job_description, j.job_location, j.qualifications, 
               j.created_at, j.expiry_date, j.is_active, j.profession, j.company_name, 
               j.company_description, j.company_logo, u.email AS posted_by_email
        FROM jobs j
        LEFT JOIN user u ON j.posted_by = u.user_id
        WHERE j.is_active = 1
        ORDER BY j.created_at DESC
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $_SESSION['error'] = "Database error: " . htmlspecialchars($e->getMessage());
    header("Location: login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Posted Jobs - National Muslim League</title>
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
        .form-control, .form-select, .form-control-file {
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
        #addJobFormContainer {
            display: none;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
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
        .job-logo {
            width: 40px;
            height: 40px;
            object-fit: cover;
            border-radius: 50%;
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
            .job-logo {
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

            if (typeof bootstrap === 'undefined' || !$.fn.modal || !$.fn.dropdown) {
                console.error('Bootstrap plugins are not available');
                alert('Bootstrap failed to load or required plugins are missing. Please ensure the Bootstrap CDN is accessible.');
                return;
            }
            console.log('Bootstrap plugins loaded');

            // Initialize navigation history
            let navigationHistory = JSON.parse(localStorage.getItem('navigationHistory')) || ['#home-section'];
            const currentSection = '#posted-jobs-section';
            if (navigationHistory[navigationHistory.length - 1] !== currentSection) {
                navigationHistory.push(currentSection);
                localStorage.setItem('navigationHistory', JSON.stringify(navigationHistory));
            }
            $('.back-button').prop('disabled', navigationHistory.length <= 1);

            // Section toggle for sidebar links
            $('.nav-link').click(function(e) {
                if ($(this).attr('href') === '#') {
                    e.preventDefault();
                    const targetSection = $(this).data('target');
                    window.location.href = 'admin_dashboard.php#' + targetSection.substring(1);
                    if (navigationHistory[navigationHistory.length - 1] !== targetSection) {
                        navigationHistory.push(targetSection);
                        localStorage.setItem('navigationHistory', JSON.stringify(navigationHistory));
                    }
                    $('.back-button').prop('disabled', navigationHistory.length <= 1);
                }
            });

            $('.dropdown-item').click(function(e) {
                e.preventDefault();
                const targetSection = $(this).data('target') || $(this).attr('href');
                if (targetSection.startsWith('#')) {
                    window.location.href = 'admin_dashboard.php#' + targetSection.substring(1);
                    if (navigationHistory[navigationHistory.length - 1] !== targetSection) {
                        navigationHistory.push(targetSection);
                        localStorage.setItem('navigationHistory', JSON.stringify(navigationHistory));
                    }
                    $('.back-button').prop('disabled', navigationHistory.length <= 1);
                }
            });

            // Handle back navigation
            $('.back-button').click(function(e) {
                e.preventDefault();
                if (navigationHistory.length <= 1) {
                    console.log('No previous section in history');
                    return;
                }
                navigationHistory.pop();
                const previousSection = navigationHistory[navigationHistory.length - 1];
                console.log('Navigating back to:', previousSection);
                window.location.href = 'admin_dashboard.php' + previousSection;
                localStorage.setItem('navigationHistory', JSON.stringify(navigationHistory));
                $('.back-button').prop('disabled', navigationHistory.length <= 1);
            });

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
                    $.ajax({
                        url: 'logout.php',
                        method: 'POST',
                        success: function() {
                            localStorage.removeItem('navigationHistory');
                            window.location.href = 'login.php';
                        },
                        error: function(xhr, status, error) {
                            console.error('AJAX Error:', status, error, xhr.responseText);
                            alert('Failed to log out.');
                        }
                    });
                }
            });

            // Toggle Add Job form
            $('#addJobBtn').click(function() {
                $('#addJobFormContainer').toggle();
            });

            // Handle Add Job form submission
            $('#addJobForm').submit(function(e) {
                e.preventDefault();
                var formData = new FormData(this);
                $.ajax({
                    url: 'add_job.php',
                    method: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    dataType: 'json',
                    success: function(response) {
                        try {
                            let res = typeof response === 'string' ? JSON.parse(response) : response;
                            if (res.success) {
                                $('#addJobFormContainer').hide();
                                $('#addJobForm')[0].reset();
                                alert('Job added successfully');
                                location.reload();
                            } else {
                                alert('Error: ' + res.message);
                            }
                        } catch (e) {
                            console.error('Invalid JSON response:', response, e);
                            alert('An error occurred while adding job.');
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX Error:', status, error, xhr.responseText);
                        alert('Failed to add job: ' + xhr.responseText);
                    }
                });
            });

            // Search functionality
            $('#searchInput').on('keyup', function() {
                var value = $(this).val().toLowerCase();
                $('#jobTable tbody tr').filter(function() {
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
                });
            });

            // View job details
            $(document).on('click', '.view-details', function(e) {
                e.preventDefault();
                var jobId = $(this).data('id');
                console.log('View job ID:', jobId); // Debug
                if (!jobId) {
                    alert('Error: Job ID is missing');
                    return;
                }
                $.ajax({
                    url: 'get_job_details.php',
                    method: 'GET',
                    data: { job_id: jobId },
                    dataType: 'json',
                    success: function(response) {
                        try {
                            let res = typeof response === 'string' ? JSON.parse(response) : response;
                            if (res.success) {
                                $('#jobDetailsBody').html(res.data);
                                $('#jobDetailsModal').modal('show');
                            } else {
                                alert('Error: ' + res.message);
                            }
                        } catch (e) {
                            console.error('Invalid JSON response:', response, e);
                            alert('An error occurred while fetching job details.');
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX Error:', status, error, xhr.responseText);
                        alert('Failed to fetch job details: ' + xhr.responseText);
                    }
                });
            });

            // Delete job
            $(document).on('click', '.delete-job', function(e) {
                e.preventDefault();
                var jobId = $(this).data('id');
                console.log('Delete job ID:', jobId); // Debug
                if (!jobId) {
                    alert('Error: Job ID is missing');
                    return;
                }
                if (confirm('Are you sure you want to delete this job?')) {
                    $.ajax({
                        url: 'delete_job.php',
                        method: 'POST',
                        data: { job_id: jobId },
                        dataType: 'json',
                        success: function(response) {
                            try {
                                let res = typeof response === 'string' ? JSON.parse(response) : response;
                                if (res.success) {
                                    alert('Job deleted successfully');
                                    location.reload();
                                } else {
                                    alert('Error: ' + res.message);
                                }
                            } catch (e) {
                                console.error('Invalid JSON response:', response, e);
                                alert('An error occurred while deleting job.');
                            }
                        },
                        error: function(xhr, status, error) {
                            console.error('AJAX Error:', status, error, xhr.responseText);
                            alert('Failed to delete job: ' + xhr.responseText);
                        }
                    });
                }
            });
        });
    </script>
</head>
<body>
    <!-- Job Details Modal -->
    <div class="modal fade" id="jobDetailsModal" tabindex="-1" aria-labelledby="jobDetailsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="jobDetailsModalLabel">Job Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="jobDetailsBody"></div>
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
                        <li><a class="dropdown-item" href="applicants.php">Applicants</a></li>
                        <li><a class="dropdown-item active" href="posted_jobs.php">Posted Jobs</a></li>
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
            <button class="btn btn-outline-secondary back-button"><i class="bi bi-arrow-left"></i> Back</button>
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
                <h2>Posted Jobs</h2>
                <div class="import-export-container">
                    <button id="addJobBtn" class="btn btn-success">Add Job</button>
                </div>
                <div id="addJobFormContainer">
                    <h3>Add New Job</h3>
                    <form id="addJobForm" enctype="multipart/form-data">
                        <div class="row">
                            <div class="col-md-4 form-group">
                                <label for="job_title">Job Title *</label>
                                <input type="text" class="form-control" id="job_title" name="job_title" required>
                            </div>
                            <div class="col-md-4 form-group">
                                <label for="job_location">Location *</label>
                                <input type="text" class="form-control" id="job_location" name="job_location" required>
                            </div>
                            <div class="col-md-4 form-group">
                                <label for="profession">Profession</label>
                                <input type="text" class="form-control" id="profession" name="profession">
                            </div>
                            <div class="col-md-4 form-group">
                                <label for="company_name">Company Name *</label>
                                <input type="text" class="form-control" id="company_name" name="company_name" required>
                            </div>
                            <div class="col-md-4 form-group">
                                <label for="company_logo">Company Logo</label>
                                <input type="file" class="form-control" id="company_logo" name="company_logo" accept="image/*">
                            </div>
                            <div class="col-md-4 form-group">
                                <label for="qualifications">Qualifications</label>
                                <textarea class="form-control" id="qualifications" name="qualifications"></textarea>
                            </div>
                            <div class="col-md-12 form-group">
                                <label for="job_description">Job Description</label>
                                <textarea class="form-control" id="job_description" name="job_description" rows="4"></textarea>
                            </div>
                            <div class="col-md-12 form-group">
                                <label for="company_description">Company Description</label>
                                <textarea class="form-control" id="company_description" name="company_description" rows="4"></textarea>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary">Save Job</button>
                    </form>
                </div>
                <div class="table-responsive">
                    <div class="search-container">
                        <input type="text" id="searchInput" placeholder="Search jobs...">
                    </div>
                    <table class="table table-bordered" id="jobTable">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Job Title</th>
                                <th>Company</th>
                                <th>Location</th>
                                <th>Profession</th>
                                <th>Posted By</th>
                                <th>Posted On</th>
                                <th>Expires On</th>
                                <th>Logo</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($jobs as $index => $job): ?>
                                <tr>
                                    <td><?php echo $index + 1; ?></td>
                                    <td><?php echo htmlspecialchars($job['job_title'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($job['company_name'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($job['job_location'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($job['profession'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($job['posted_by_email'] ?? 'N/A'); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($job['created_at'])); ?></td>
                                    <td><?php echo $job['expiry_date'] ? date('M d, Y', strtotime($job['expiry_date'])) : 'N/A'; ?></td>
                                    <td>
                                        <?php if (!empty($job['company_logo']) && file_exists($job['company_logo'])): ?>
                                            <img src="<?php echo htmlspecialchars($job['company_logo']); ?>" alt="Company Logo" class="job-logo">
                                        <?php else: ?>
                                            No Logo
                                        <?php endif; ?>
                                    </td>
                                    <td class="action-buttons">
                                        <button class="btn btn-info btn-sm view-details" data-id="<?php echo htmlspecialchars($job['job_id']); ?>">View</button>
                                        <a href="edit_job.php?id=<?php echo htmlspecialchars($job['job_id']); ?>" class="btn btn-warning btn-sm">Edit</a>
                                        <button class="btn btn-danger btn-sm delete-job" data-id="<?php echo htmlspecialchars($job['job_id']); ?>">Delete</button>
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