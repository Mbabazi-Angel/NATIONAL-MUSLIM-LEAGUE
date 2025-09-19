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

    // Fetch all admins
    $stmt = $pdo->query("SELECT u.user_id, u.email, m.member_name FROM user u LEFT JOIN member m ON u.user_id = m.user_id WHERE u.role = 'Admin'");
    $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Handle promote member to admin form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_admin'])) {
        $user_id = $_POST['user_id'];
        // Update user role to Admin
        $stmt = $pdo->prepare("UPDATE user SET role = 'Admin' WHERE user_id = ? AND role != 'Admin'");
        if ($stmt->execute([$user_id])) {
            $_SESSION['success'] = "Admin added successfully.";
            header("Location: manage_admins.php");
            exit();
        } else {
            $_SESSION['error'] = "Failed to add admin.";
        }
    }

} catch (PDOException $e) {
    $_SESSION['error'] = "Database error: " . htmlspecialchars($e->getMessage());
    header("Location: login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Manage Admins - National Muslim League</title>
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
        .action-buttons {
            display: flex;
            gap: 5px;
        }
        .action-buttons .btn-sm {
            padding: 4px 8px;
        }
        #addAdminFormContainer {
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

            // Toggle Add Admin form
            $('#addAdminBtn').click(function() {
                $('#addAdminFormContainer').toggle();
            });

            // Handle Add Admin form submission (new admin registration)
            $('#addAdminForm').submit(function(e) {
                e.preventDefault();
                var formData = new FormData(this);
                $.ajax({
                    url: 'register_admin.php',
                    method: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    dataType: 'json',
                    success: function(response) {
                        try {
                            let res = typeof response === 'string' ? JSON.parse(response) : response;
                            if (res.success) {
                                $('#addAdminFormContainer').hide();
                                $('#addAdminForm')[0].reset();
                                alert('Admin added successfully');
                                location.reload();
                            } else {
                                alert('Error: ' + res.message);
                            }
                        } catch (e) {
                            console.error('Invalid JSON response:', response, e);
                            alert('An error occurred while adding admin.');
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX Error:', status, error, xhr.responseText);
                        alert('Failed to add admin.');
                    }
                });
            });

            // Cancel button handler
            $('#cancelAddAdmin').click(function() {
                $('#addAdminFormContainer').hide();
                $('#addAdminForm')[0].reset();
            });

            // Delete admin handler
            $(document).on('click', '.delete-admin', function(e) {
                e.preventDefault();
                var userId = $(this).data('id');
                if (confirm('Are you sure you want to remove this admin?')) {
                    $.ajax({
                        url: 'delete_admin.php',
                        method: 'POST',
                        data: { user_id: userId },
                        dataType: 'json',
                        success: function(response) {
                            try {
                                let res = typeof response === 'string' ? JSON.parse(response) : response;
                                if (res.success) {
                                    alert('Admin removed successfully');
                                    location.reload();
                                } else {
                                    alert('Error: ' + res.message);
                                }
                            } catch (e) {
                                console.error('Invalid JSON response:', response, e);
                                alert('An error occurred while removing admin.');
                            }
                        },
                        error: function(xhr, status, error) {
                            console.error('AJAX Error:', status, error, xhr.responseText);
                            alert('Failed to remove admin.');
                        }
                    });
                }
            });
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
                        <li><a class="dropdown-item active" href="manage_admins.php">Manage Admins</a></li>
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
                <h2>Manage Admins</h2>
                <div class="mb-3">
                    <button id="addAdminBtn" class="btn btn-primary">Register New Admin</button>
                </div>
                <div id="addAdminFormContainer">
                    <h3>Add New Admin</h3>
                    <form id="addAdminForm">
                        <div class="row">
                            <div class="col-md-2 form-group">
                                <label for="member_name">Full Name *</label>
                                <input type="text" class="form-control" id="member_name" name="member_name" required>
                            </div>
                            <div class="col-md-2 form-group">
                                <label for="email">Email *</label>
                                <input type="email" class="form-control" id="email" name="email" required>
                            </div>
                            <div class="col-md-2 form-group">
                                <label for="password">Password *</label>
                                <input type="password" class="form-control" id="password" name="password" required>
                            </div>
                            <div class="col-md-2 form-group">
                                <label for="phone1">Phone (Optional)</label>
                                <input type="text" class="form-control" id="phone1" name="phone1">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary">Save Admin</button>
                        <button type="button" id="cancelAddAdmin" class="btn btn-secondary">Cancel</button>
                    </form>
                </div>
                <form method="POST" action="manage_admins.php" class="mb-3">
                    <div class="form-group mb-3">
                        <label for="user_id">Promote Member to Admin</label>
                        <select name="user_id" class="form-control" id="user_id" required>
                            <option value="">Select Member</option>
                            <?php
                            $stmt = $pdo->query("SELECT u.user_id, m.member_name FROM user u LEFT JOIN member m ON u.user_id = m.user_id WHERE u.role != 'Admin'");
                            $members = $stmt->fetchAll(PDO::FETCH_ASSOC);
                            foreach ($members as $member): ?>
                                <option value="<?php echo htmlspecialchars($member['user_id']); ?>">
                                    <?php echo htmlspecialchars($member['member_name'] ?? 'N/A'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" name="add_admin" class="btn btn-primary">Promote to Admin</button>
                </form>
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($admins as $index => $admin): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td><?php echo htmlspecialchars($admin['member_name'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($admin['email']); ?></td>
                                <td class="action-buttons">
                                    <a href="edit_admin.php?id=<?php echo htmlspecialchars($admin['user_id']); ?>" class="btn btn-warning btn-sm">Edit</a>
                                    <button class="btn btn-danger btn-sm delete-admin" data-id="<?php echo htmlspecialchars($admin['user_id']); ?>">Remove</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>