<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = "Please log in to access this page.";
    header("Location: login.php");
    exit();
}

// Database connection
require 'db.php';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Get job_id from URL
    $job_id = isset($_GET['job_id']) ? (int)$_GET['job_id'] : 0;
    if ($job_id <= 0) {
        $_SESSION['error'] = "Invalid job ID.";
        header("Location: dashboard.php");
        exit();
    }

    // Verify user owns the job
    $stmt = $pdo->prepare("SELECT job_title FROM jobs WHERE job_id = ? AND posted_by = ?");
    $stmt->execute([$job_id, $_SESSION['user_id']]);
    $job = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$job) {
        $_SESSION['error'] = "You do not have permission to view applicants for this job or the job does not exist.";
        header("Location: dashboard.php");
        exit();
    }

    // Fetch applicants with additional details
    $stmt = $pdo->prepare("
        SELECT 
            ja.application_id, 
            ja.job_id, 
            ja.applicant_id, 
            ja.application_date,
            u.username, 
            u.email,
            m.member_name,
            m.current_photo,
            m.phone1,
            m.resume_path,
            GROUP_CONCAT(
                DISTINCT CONCAT(
                    ab.academic_level, ': ', 
                    ab.school_name, ' (', 
                    ab.start_year, '-', 
                    COALESCE(ab.end_year, 'Present'), ')'
                )
                SEPARATOR '<br>'
            ) AS academic_details,
            GROUP_CONCAT(
                DISTINCT COALESCE(ab.award_file, 'N/A')
                SEPARATOR ','
            ) AS awards,
            GROUP_CONCAT(
                DISTINCT CONCAT(
                    e.employer_name, ': ', 
                    e.job_name, ' (', 
                    e.employment_type, ', ', 
                    e.start_year, '-', 
                    COALESCE(e.end_year, 'Present'), ')'
                )
                SEPARATOR '<br>'
            ) AS employment_details
        FROM 
            job_applications ja
        JOIN 
            user u ON ja.applicant_id = u.user_id
        LEFT JOIN 
            member m ON u.user_id = m.user_id
        LEFT JOIN 
            academic_background ab ON m.member_id = ab.member_id
        LEFT JOIN 
            employment e ON m.member_id = e.member_id
        WHERE 
            ja.job_id = ?
        GROUP BY 
            ja.application_id
    ");
    $stmt->execute([$job_id]);
    $applicants = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $_SESSION['error'] = "Database error: " . $e->getMessage();
    header("Location: dashboard.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>View Applicants - National Muslim League</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/index.css">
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

        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }
        .back-button {
            margin-bottom: 1rem;
            font-size: 0.9rem;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
        }

        .back-button i {
            font-size: 1rem;
        }

        .back-button:disabled {
            opacity: 0.5;
            cursor: not-allowed;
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
        }

        .sidebar .dropdown-item:hover {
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
            font-size: 0.9rem;
            padding: 0.4rem 0.8rem;
            vertical-align: middle;
        }

        .alert-danger {
            color: #721c24;
            background-color: #f8d7da;
            border-color: #f5c6cb;
            padding: 0.5rem;
            border-radius: 0.2rem;
            font-size: 0.9rem;
        }

        .applicant-photo {
            width: 40px;
            height: 40px;
            object-fit: cover;
            border-radius: 50%;
            margin-right: 0.75rem;
        }

        .file-link {
            color: #007bff;
            text-decoration: none;
        }

        .file-link:hover {
            text-decoration: underline;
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

            .table-responsive {
                overflow-x: auto;
            }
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
    </style>
    <script>
        $(document).ready(function() {
            // Initialize navigation history
            let navigationHistory = JSON.parse(localStorage.getItem('navigationHistory')) || ['#home-section'];

            // Set current section for this page
            const currentSection = '#applicants-section';
            if (navigationHistory[navigationHistory.length - 1] !== currentSection) {
                navigationHistory.push(currentSection);
                localStorage.setItem('navigationHistory', JSON.stringify(navigationHistory));
            }

            // Update back button state
            $('.back-button').prop('disabled', navigationHistory.length <= 1);

            // Section toggle for sidebar links
            $('.nav-link').click(function(e) {
                if ($(this).attr('href') === '#') {
                    e.preventDefault();
                    const targetSection = $(this).data('target');
                    window.location.href = 'dashboard.php#' + targetSection.substring(1);
                    // Update navigation history
                    if (navigationHistory[navigationHistory.length - 1] !== targetSection) {
                        navigationHistory.push(targetSection);
                        localStorage.setItem('navigationHistory', JSON.stringify(navigationHistory));
                    }
                    $('.back-button').prop('disabled', navigationHistory.length <= 1);
                }
            });

            $('.dropdown-item').click(function(e) {
                e.preventDefault();
                const targetSection = $(this).data('target');
                window.location.href = 'dashboard.php#' + targetSection.substring(1);
                // Update navigation history
                if (navigationHistory[navigationHistory.length - 1] !== targetSection) {
                    navigationHistory.push(targetSection);
                    localStorage.setItem('navigationHistory', JSON.stringify(navigationHistory));
                }
                $('.back-button').prop('disabled', navigationHistory.length <= 1);
            });

            // Handle back navigation
            $('.back-button').click(function(e) {
                e.preventDefault();
                if (navigationHistory.length <= 1) {
                    console.log('No previous section in history');
                    return;
                }
                // Remove the current section from history
                navigationHistory.pop();
                // Get the previous section
                const previousSection = navigationHistory[navigationHistory.length - 1];
                console.log('Navigating back to:', previousSection);

                // Navigate to the previous section
                window.location.href = 'dashboard.php' + previousSection;

                // Update navigation history in localStorage
                localStorage.setItem('navigationHistory', JSON.stringify(navigationHistory));

                // Update back button state
                $('.back-button').prop('disabled', navigationHistory.length <= 1);
            });

            // Logout confirmation
            $('#logout-link').click(function(e) {
                e.preventDefault();
                if (confirm('Are you sure you want to logout?')) {
                    $.ajax({
                        url: 'logout.php',
                        method: 'POST',
                        success: function() {
                            // Clear navigation history on logout
                            localStorage.removeItem('navigationHistory');
                            window.location.href = 'login.php';
                        },
                        error: function(xhr, status, error) {
                            console.error('AJAX Error:', status, error, xhr.responseText);
                            alert('Failed to logout.');
                        }
                    });
                }
            });
        });
    </script>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar Navigation -->
        <nav class="sidebar">
            <h4>National Muslim League</h4>
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a href="#" class="nav-link" id="nav-home" data-target="#home-section">Home</a>
                </li>
                <li class="nav-item">
                    <a href="#" class="nav-link" id="nav-profile" data-target="#profile-section">Profile</a>
                </li>
                <li class="nav-item">
                    <a href="#" class="nav-link" id="nav-connections" data-target="#connections-section">Connections</a>
                </li>
                <li class="nav-item dropdown">
                    <a href="#" class="nav-link dropdown-toggle" id="nav-jobs" data-bs-toggle="dropdown" aria-expanded="false">Jobs</a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="#" data-target="#employ-others-section">Employ Others</a></li>
                        <li><a class="dropdown-item" href="#" data-target="#find-employment-section">Find Employment</a></li>
                        <li><a class="dropdown-item" href="#" data-target="#applied-jobs-section">Applied Jobs</a></li>
                    </ul>
                </li>
                <li class="nav-item">
                    <a href="#" class="nav-link" id="nav-settings" data-target="#settings-section">Settings</a>
                </li>
                <li class="nav-item">
                    <a href="logout.php" class="nav-link-logout" id="logout-link">Logout</a>
                </li>
            </ul>
        </nav>

        <!-- Main Content -->
        <div class="content">
            <button class="btn btn-outline-secondary back-button"><i class="bi bi-arrow-left"></i> Back</button>
            <div class="dashboard-card">
                <h2>Applicants for <?php echo htmlspecialchars($job['job_title']); ?></h2>
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger">
                        <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
                    </div>
                <?php endif; ?>
                <?php if (empty($applicants)): ?>
                    <p>No applicants for this job yet.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Applicant</th>
                                    <th>Academic Background</th>
                                    <th>Awards</th>
                                    <th>Resume</th>
                                    <th>Employment History</th>
                                    <th>Applied On</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($applicants as $index => $applicant): ?>
                                <tr>
                                    <td><?php echo $index + 1; ?></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <?php if ($applicant['current_photo']): ?>
                                                <img src="<?php echo htmlspecialchars($applicant['current_photo']); ?>" alt="Profile Photo" class="applicant-photo">
                                            <?php else: ?>
                                                <img src="images/default-profile.png" alt="Default Profile Photo" class="applicant-photo">
                                            <?php endif; ?>
                                            <div>
                                                <p><strong><?php echo htmlspecialchars($applicant['member_name'] ?? $applicant['username']); ?></strong></p>
                                                <p>Email: <?php echo htmlspecialchars($applicant['email']); ?></p>
                                                <p>Phone: <?php echo htmlspecialchars($applicant['phone1'] ?? 'N/A'); ?></p>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <?php 
                                        echo $applicant['academic_details'] 
                                            ? htmlspecialchars($applicant['academic_details']) 
                                            : 'N/A'; 
                                        ?>
                                    </td>
                                    <td>
                                        <?php 
                                        if ($applicant['awards'] && $applicant['awards'] !== 'N/A') {
                                            $award_files = explode(',', $applicant['awards']);
                                            foreach ($award_files as $index => $award_file) {
                                                echo '<a href="' . htmlspecialchars(trim($award_file)) . '" class="file-link" target="_blank">Download Certificate ' . ($index + 1) . '</a><br>';
                                            }
                                        } else {
                                            echo 'N/A';
                                        }
                                        ?>
                                    </td>
                                    <td>
                                        <?php if ($applicant['resume_path']): ?>
                                            <a href="<?php echo htmlspecialchars($applicant['resume_path']); ?>" class="file-link" target="_blank">Download Resume</a>
                                        <?php else: ?>
                                            N/A
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php 
                                        echo $applicant['employment_details'] 
                                            ? htmlspecialchars($applicant['employment_details']) 
                                            : 'N/A'; 
                                        ?>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($applicant['application_date'])); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>