<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = "Please log in to access the dashboard.";
    header("Location: login.php");
    exit();
}

// Database connection
require 'db.php';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Fetch user profile data
    $stmt = $pdo->prepare("
        SELECT u.user_id, u.username, u.email AS user_email, u.contact, u.role,
               m.member_name, m.gender, m.marital_status, m.nationality, m.tribe,
               m.phone1, m.phone2, m.current_photo, m.current_district, m.current_town,
               m.current_parish, m.district_of_origin, m.town_of_origin, m.father_name,
               m.mother_name, m.resume_path, m.additional_info
        FROM user u
        LEFT JOIN member m ON u.user_id = m.user_id
        WHERE u.user_id = ?
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $profile = $stmt->fetch(PDO::FETCH_ASSOC);

    // Fetch members for search (including academic background)
    $stmt = $pdo->prepare("
        SELECT u.user_id, u.username, m.member_id, m.member_name, m.current_district, m.current_town,
               m.current_parish, m.current_photo, GROUP_CONCAT(ab.school_name) AS schools
        FROM member m
        INNER JOIN user u ON m.user_id = u.user_id
        LEFT JOIN academic_background ab ON m.member_id = ab.member_id
        WHERE u.user_id != ?
        GROUP BY m.member_id
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $members = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch posted jobs with member_name and company details
    $stmt = $pdo->query("
        SELECT j.*, m.member_name AS poster_name, j.company_name, j.company_logo
        FROM jobs j 
        JOIN user u ON j.posted_by = u.user_id
        LEFT JOIN member m ON u.user_id = m.user_id
    ");
    $jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $_SESSION['error'] = "Database error: " . $e->getMessage();
    header("Location: login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Dashboard - National Muslim League</title>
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

        .profile-img {
            width: 120px;
            height: 120px;
            object-fit: cover;
            border-radius: 50%;
            margin-bottom: 0.75rem;
        }

        .member-photo {
            width: 40px;
            height: 40px;
            object-fit: cover;
            border-radius: 50%;
            margin-right: 0.75rem;
        }

        .section {
            display: none;
        }

        .section.active {
            display: block;
        }

        .search-form, .filter-form, .employment-form, .job-post-form, .job-edit-form {
            margin-bottom: 1.5rem;
        }

        .member-card {
            border: 1px solid #ddd;
            padding: 0.75rem;
            margin-bottom: 0.75rem;
            border-radius: 4px;
            display: flex;
            align-items: center;
        }

        .job-card {
            border: 1px solid #ddd;
            padding: 0.75rem;
            margin-bottom: 0.75rem;
            border-radius: 4px;
        }

        .job-card .job-title {
            cursor: pointer;
            color: #007bff;
            margin: 0;
        }

        .job-card .job-title:hover {
            text-decoration: underline;
        }

        .job-card-details {
            display: none;
            flex-direction: column;
            gap: 0.5rem;
            margin-top: 0.75rem;
        }

        .job-card-details.show {
            display: flex;
        }

        .job-card-details p {
            margin: 0;
        }

        .company-link {
            color: #007bff;
            cursor: pointer;
            text-decoration: none;
        }

        .company-link:hover {
            text-decoration: underline;
        }

        .company-logo {
            width: 50px;
            height: 50px;
            object-fit: contain;
            margin-right: 0.75rem;
        }

        .member-name {
            cursor: pointer;
            color: #007bff;
            font-size: 0.95rem;
        }

        .member-name:hover {
            text-decoration: underline;
        }

        .alert-success {
            color: #155724;
            background-color: #d4edda;
            border-color: #c3e6cb;
            padding: 0.5rem;
            border-radius: 0.2rem;
            font-size: 0.9rem;
        }

        .alert-danger {
            color: #721c24;
            background-color: #f8d7da;
            border-color: #f5c6cb;
            padding: 0.5rem;
            border-radius: 0.2rem;
            font-size: 0.9rem;
        }

        .form-control, .form-select {
            font-size: 0.9rem;
            padding: 0.4rem 0.6rem;
        }

        .btn {
            font-size: 0.9rem;
            padding: 0.4rem 0.6rem;
            vertical-align: middle;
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

            .profile-img {
                width: 100px;
                height: 100px;
            }

            .member-photo {
                width: 35px;
                height: 35px;
            }

            .job-card .btn {
                margin-top: 0.5rem !important;
            }

            .back-button {
                font-size: 0.85rem;
            }

            .search-form .row > div {
                margin-bottom: 0.5rem;
            }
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

        .sidebar .dropdown-item:hover {
            background: #3498db;
        }

        .sidebar .dropdown-item.active {
            background: #3498db;
            color: white;
            border-radius: 4px;
            margin: 0 0.75rem;
        }

        .job-post-form .form-control[type="text"],
        .job-post-form .form-control[type="file"],
        .job-post-form textarea.form-control,
        .job-edit-form .form-control[type="text"],
        .job-edit-form .form-control[type="file"],
        .job-edit-form textarea.form-control {
            width: 100%;
        }

        .job-post-form .form-group,
        .job-edit-form .form-group {
            margin-bottom: 1rem;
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

        .job-card {
            border: 1px solid #ddd;
            padding: 1rem;
            margin-bottom: 1rem;
            border-radius: 8px;
            background: #fff;
        }

        .company-logo {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 50%; /* Makes logos circular */
        }

        .job-title {
            cursor: pointer;
            color: #007bff;
            font-size: 1.1rem;
            margin-bottom: 0.25rem;
        }

        .job-title:hover {
            text-decoration: underline;
        }

        .job-card-details {
            display: none;
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid #eee;
        }

        .job-card-details.show {
            display: block;
        }

        @media (max-width: 768px) {
            .company-logo {
                width: 40px;
                height: 40px;
            }

            .job-title {
                font-size: 1rem;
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

            $('.collapse').each(function() {
                new bootstrap.Collapse(this, { toggle: false });
            });
            console.log('Accordions initialized');

            $('.dropdown-toggle').each(function() {
                $(this).dropdown();
            });

            let isJobsDropdownOpen = false;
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

            // Navigation history array to track visited sections
            let navigationHistory = ['#home-section'];

            // Function to update navigation history
            function updateNavigationHistory(target) {
                // Avoid adding the same section consecutively
                if (navigationHistory[navigationHistory.length - 1] !== target) {
                    navigationHistory.push(target);
                }
                console.log('Navigation history:', navigationHistory);
                // Enable/disable back buttons based on history
                $('.back-button').prop('disabled', navigationHistory.length <= 1);
            }

            // Function to handle back navigation
            $('.back-button').click(function() {
                if (navigationHistory.length <= 1) {
                    console.log('No previous section in history');
                    return;
                }
                // Remove the current section from history
                navigationHistory.pop();
                // Get the previous section
                let previousSection = navigationHistory[navigationHistory.length - 1];
                console.log('Navigating back to:', previousSection);

                // Hide all sections and show the previous one
                $('.section').removeClass('active');
                $(previousSection).addClass('active');

                // Update sidebar active link
                $('.nav-link').removeClass('active');
                $('.dropdown-item').removeClass('active');
                let navLink = $(`.nav-link[data-target="${previousSection}"]`);
                let dropdownItem = $(`.dropdown-item[data-target="${previousSection}"]`);
                if (navLink.length) {
                    navLink.addClass('active');
                } else if (dropdownItem.length) {
                    dropdownItem.addClass('active');
                    dropdownItem.closest('.nav-item.dropdown').find('.nav-link.dropdown-toggle').addClass('active');
                }

                // Update back button state
                $('.back-button').prop('disabled', navigationHistory.length <= 1);
            });

            $('.nav-link:not(.dropdown-toggle)').click(function(e) {
                e.preventDefault();
                let target = $(this).data('target');
                if ($(target).length) {
                    $('.section').removeClass('active');
                    $(target).addClass('active');
                    $('.nav-link').removeClass('active');
                    $('.dropdown-item').removeClass('active');
                    $(this).addClass('active');
                    updateNavigationHistory(target);
                } else {
                    console.error('Target section not found:', target);
                }
            });

            $('.dropdown-item').click(function(e) {
                e.preventDefault();
                e.stopPropagation();
                let target = $(this).data('target');
                if ($(target).length) {
                    $('.section').removeClass('active');
                    $(target).addClass('active');
                    $('.nav-link').removeClass('active');
                    $('.dropdown-item').removeClass('active');
                    $(this).addClass('active');
                    $(this).closest('.nav-item.dropdown').find('.nav-link.dropdown-toggle').addClass('active');
                    updateNavigationHistory(target);
                    console.log('Navigated to section:', target);
                } else {
                    console.error('Target section not found:', target);
                }
            });

            $('#nav-home').addClass('active');
            $('#home-section').addClass('active');

            $('#profile-form').submit(function(e) {
                e.preventDefault();
                $.ajax({
                    url: 'update_profile.php',
                    method: 'POST',
                    data: new FormData(this),
                    contentType: false,
                    processData: false,
                    success: function(response) {
                        try {
                            let res = typeof response === 'string' ? JSON.parse(response) : response;
                            if (res.success) {
                                alert('Profile updated successfully!');
                                location.reload();
                            } else {
                                alert('Error: ' + res.message);
                            }
                        } catch (e) {
                            console.error('Invalid JSON response:', response, e);
                            alert('An error occurred while updating profile.');
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX Error:', status, error, xhr.responseText);
                        alert('Failed to update profile.');
                    }
                });
            });

            $('#member-search-form').submit(function(e) {
                e.preventDefault();
                let location = $('#location').val().toLowerCase().trim();
                let school = $('#school').val().toLowerCase().trim();
                let name = $('#name').val().toLowerCase().trim();
                
                $('.member-card').each(function() {
                    let cardLocation = $(this).data('location').toLowerCase();
                    let cardSchool = $(this).data('school').toLowerCase();
                    let cardName = $(this).data('name').toLowerCase();
                    
                    let showCard = true;
                    
                    if (location !== '' && !cardLocation.includes(location)) {
                        showCard = false;
                    }
                    
                    if (school !== '' && !cardSchool.includes(school)) {
                        showCard = false;
                    }
                    
                    if (name !== '' && !cardName.includes(name)) {
                        showCard = false;
                    }
                    
                    $(this).toggle(showCard);
                });

                if (location !== '' || school !== '' || name !== '') {
                    $('#clear-search').show();
                } else {
                    $('#clear-search').hide();
                }
            });

            $('#clear-search').click(function() {
                $('#location').val('');
                $('#school').val('');
                $('#name').val('');
                $('.member-card').show();
                $(this).hide();
            });

            $('#job-filter-form').submit(function(e) {
                e.preventDefault();
                let location = $('#job_location').val().toLowerCase().trim();
                let profession = $('#profession').val().toLowerCase().trim();
                
                $('.job-card').each(function() {
                    let cardLocation = ($(this).data('location') || '').toString().toLowerCase();
                    let cardProfession = ($(this).data('profession') || '').toString().toLowerCase();
                    
                    let showCard = true;
                    
                    if (location !== '' && !cardLocation.includes(location)) {
                        showCard = false;
                    }
                    
                    if (profession !== '' && !cardProfession.includes(profession)) {
                        showCard = false;
                    }
                    
                    $(this).toggle(showCard);
                });

                if (location !== '' || profession !== '') {
                    $('#clear-job-filter').show();
                } else {
                    $('#clear-job-filter').hide();
                }
            });

            $('#clear-job-filter').click(function() {
                $('#job_location').val('');
                $('#profession').val('');
                $('.job-card').show();
                $(this).hide();
            });

            $('#job-seeker-form').submit(function(e) {
                e.preventDefault();
                let submitButton = $('#job-seeker-submit');
                let messageDiv = $('#job-seeker-message');
                submitButton.prop('disabled', true).text('Submitting...');
                messageDiv.hide();

                $.ajax({
                    url: 'submit_job_application.php',
                    method: 'POST',
                    data: new FormData(this),
                    contentType: false,
                    processData: false,
                    success: function(response) {
                        try {
                            let res = typeof response === 'string' ? JSON.parse(response) : response;
                            messageDiv.text(res.message).removeClass('alert-danger').addClass(res.success ? 'alert-success' : 'alert-danger').show();
                            if (res.success) {
                                setTimeout(() => location.reload(), 2000);
                            }
                        } catch (e) {
                            console.error('Invalid JSON response:', response, e);
                            messageDiv.text('An error occurred while submitting application.').addClass('alert-danger').show();
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX Error:', status, error, xhr.responseText);
                        messageDiv.text('Failed to submit application.').addClass('alert-danger').show();
                    },
                    complete: function() {
                        submitButton.prop('disabled', false).text('Submit Application');
                    }
                });
            });

            $('#post-job-form').submit(function(e) {
                e.preventDefault();
                let submitButton = $('#post-job-submit');
                let messageDiv = $('#post-job-message');
                submitButton.prop('disabled', true).text('Posting...');
                messageDiv.hide();

                $.ajax({
                    url: 'post_job.php',
                    method: 'POST',
                    data: new FormData(this),
                    contentType: false,
                    processData: false,
                    success: function(response) {
                        console.log('Raw response:', response);
                        try {
                            let res = typeof response === 'string' ? JSON.parse(response) : response;
                            messageDiv.text(res.message).removeClass('alert-danger').addClass(res.success ? 'alert-success' : 'alert-danger').show();
                            if (res.success) {
                                setTimeout(() => location.reload(), 2000);
                            }
                        } catch (e) {
                            console.error('Error processing response:', response, e);
                            messageDiv.text('An error occurred while posting job.').addClass('alert-danger').show();
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX Error:', status, error, xhr.responseText);
                        messageDiv.text('Failed to post job.').addClass('alert-danger').show();
                    },
                    complete: function() {
                        submitButton.prop('disabled', false).text('Post Job');
                    }
                });
            });

            $('.edit-job').click(function() {
                let jobId = $(this).data('job-id');
                $.ajax({
                    url: 'get_job_details.php',
                    method: 'POST',
                    data: { job_id: jobId },
                    dataType: 'json',
                    success: function(response) {
                        try {
                            if (response.success) {
                                $('#edit_job_id').val(response.job.job_id);
                                $('#edit_company_name').val(response.job.company_name);
                                $('#edit_company_description').val(response.job.company_description);
                                $('#edit_job_title').val(response.job.job_title);
                                $('#edit_profession').val(response.job.profession);
                                $('#edit_job_location').val(response.job.job_location);
                                $('#edit_qualifications').val(response.job.qualifications);
                                $('#edit_job_description').val(response.job.job_description);
                                $('#editJobCollapse').collapse('show');
                            } else {
                                alert('Error: ' + response.message);
                            }
                        } catch (e) {
                            console.error('Invalid JSON response:', response, e);
                            alert('An error occurred while loading job details.');
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX Error:', status, error, xhr.responseText);
                        alert('Failed to load job details.');
                    }
                });
            });

            $('#edit-job-form').submit(function(e) {
                e.preventDefault();
                let submitButton = $('#edit-job-submit');
                let messageDiv = $('#edit-job-message');
                submitButton.prop('disabled', true).text('Updating...');
                messageDiv.hide();

                $.ajax({
                    url: 'edit_job.php',
                    method: 'POST',
                    data: new FormData(this),
                    contentType: false,
                    processData: false,
                    success: function(response) {
                        console.log('Raw response:', response);
                        try {
                            let res = typeof response === 'string' ? JSON.parse(response) : response;
                            messageDiv.text(res.message).removeClass('alert-danger').addClass(res.success ? 'alert-success' : 'alert-danger').show();
                            if (res.success) {
                                setTimeout(() => location.reload(), 2000);
                            }
                        } catch (e) {
                            console.error('Error processing response:', response, e);
                            messageDiv.text('An error occurred while updating job.').addClass('alert-danger').show();
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX Error:', status, error, xhr.responseText);
                        messageDiv.text('Failed to update job.').addClass('alert-danger').show();
                    },
                    complete: function() {
                        submitButton.prop('disabled', false).text('Update Job');
                    }
                });
            });

            $('.delete-job').click(function() {
                if (confirm('Are you sure you want to delete this job?')) {
                    let jobId = $(this).data('job-id');
                    $.ajax({
                        url: 'delete_job.php',
                        method: 'POST',
                        data: { job_id: jobId },
                        dataType: 'json',
                        success: function(response) {
                            try {
                                let res = typeof response === 'string' ? JSON.parse(response) : response;
                                if (res.success) {
                                    alert('Job deleted successfully!');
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
                            alert('Failed to delete job.');
                        }
                    });
                }
            });

            $('.apply-job').click(function() {
                let jobId = $(this).data('job-id');
                $.ajax({
                    url: 'apply_job.php',
                    method: 'POST',
                    data: { job_id: jobId },
                    dataType: 'json',
                    success: function(response) {
                        try {
                            let res = typeof response === 'string' ? JSON.parse(response) : response;
                            if (res.success) {
                                alert('Application submitted successfully!');
                                location.reload();
                            } else {
                                alert('Error: ' + res.message);
                            }
                        } catch (e) {
                            console.error('Invalid JSON response:', response, e);
                            alert('An error occurred while applying for job.');
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX Error:', status, error, xhr.responseText);
                        alert('Failed to apply for job.');
                    }
                });
            });

            $('.job-title').click(function() {
                let jobCard = $(this).closest('.job-card');
                let details = jobCard.find('.job-card-details');
                $('.job-card-details').not(details).removeClass('show');
                details.toggleClass('show');
                console.log('Toggled job details for job ID:', $(this).data('job-id'));
            });

            $('.view-applicants').click(function() {
                let jobId = $(this).data('job-id');
                window.location.href = 'view_applicants.php?job_id=' + jobId;
            });

            $('.member-name').click(function() {
                let userId = $(this).data('user-id');
                $.ajax({
                    url: 'get_member_details.php',
                    method: 'POST',
                    data: { user_id: userId },
                    success: function(response) {
                        $('#memberDetailsBody').html(response);
                        if (typeof bootstrap !== 'undefined' && $.fn.modal) {
                            $('#memberDetailsModal').modal('show');
                        } else {
                            console.error('Bootstrap modal function is not available');
                            alert('Cannot open member details modal.');
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX Error:', status, error, xhr.responseText);
                        alert('Failed to load member details.');
                    }
                });
            });

            $('.company-link').click(function() {
                let jobId = $(this).data('job-id');
                $.ajax({
                    url: 'get_company_details.php',
                    method: 'POST',
                    data: { job_id: jobId },
                    success: function(response) {
                        $('#companyDetailsBody').html(response);
                        $('#companyDetailsModal').modal('show');
                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX Error:', status, error, xhr.responseText);
                        alert('Failed to load company details.');
                    }
                });
            });

            $('.connect-member').click(function() {
                let receiverId = $(this).data('member-id');
                $.ajax({
                    url: 'send_connection.php',
                    method: 'POST',
                    data: { receiver_id: receiverId },
                    dataType: 'json',
                    success: function(response) {
                        try {
                            let res = typeof response === 'string' ? JSON.parse(response) : response;
                            if (res.success) {
                                alert('Connection request sent!');
                            } else {
                                alert('Error: ' + res.message);
                            }
                        } catch (e) {
                            console.error('Invalid JSON response:', response, e);
                            alert('An error occurred while sending connection request.');
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX Error:', status, error, xhr.responseText);
                        alert('Failed to send connection request.');
                    }
                });
            });

            $('.accept-connection, .reject-connection').click(function() {
                let connectionId = $(this).data('connection-id');
                let status = $(this).hasClass('accept-connection') ? 'accepted' : 'rejected';
                $.ajax({
                    url: 'update_connection.php',
                    method: 'POST',
                    data: { connection_id: connectionId, status: status },
                    dataType: 'json',
                    success: function(response) {
                        try {
                            let res = typeof response === 'string' ? JSON.parse(response) : response;
                            if (res.success) {
                                alert('Connection request ' + status + '!');
                                location.reload();
                            } else {
                                alert('Error: ' + res.message);
                            }
                        } catch (e) {
                            console.error('Invalid JSON response:', response, e);
                            alert('An error occurred while updating connection request.');
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX Error:', status, error, xhr.responseText);
                        alert('Failed to update connection request.');
                    }
                });
            });

            $('.withdraw-application').click(function() {
                if (confirm('Are you sure you want to withdraw this application?')) {
                    let applicationId = $(this).data('application-id');
                    $.ajax({
                        url: 'withdraw_application.php',
                        method: 'POST',
                        data: { application_id: applicationId },
                        dataType: 'json',
                        success: function(response) {
                            try {
                                let res = typeof response === 'string' ? JSON.parse(response) : response;
                                if (res.success) {
                                    alert('Application withdrawn successfully!');
                                    location.reload();
                                } else {
                                    alert('Error: ' + res.message);
                                }
                            } catch (e) {
                                console.error('Invalid JSON response:', response, e);
                                alert('An error occurred while withdrawing application.');
                            }
                        },
                        error: function(xhr, status, error) {
                            console.error('AJAX Error:', status, error, xhr.responseText);
                            alert('Failed to withdraw application.');
                        }
                    });
                }
            });

            $('.accordion .btn-link').click(function() {
                console.log('Accordion button clicked:', $(this).attr('id'));
                try {
                    let target = $(this).data('bs-target');
                    $(target).collapse('toggle');
                    console.log('Toggling collapse for:', target);
                } catch (e) {
                    console.error('Failed to toggle collapse:', e);
                }
            });

            $('#logout-link').click(function(e) {
                e.preventDefault();
                if (confirm('Are you sure you want to log out?')) {
                    window.location.href = 'logout.php';
                }
            });
        });
    </script>
</head>
<body>
    <!-- Company Details Modal -->
    <div class="modal fade" id="companyDetailsModal" tabindex="-1" aria-labelledby="companyDetailsModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="companyDetailsModalLabel">Company Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="companyDetailsBody"></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Member Details Modal -->
    <div class="modal fade" id="memberDetailsModal" tabindex="-1" aria-labelledby="memberDetailsModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="memberDetailsModalLabel">Member Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="memberDetailsBody"></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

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
            <!-- Home Section -->
            <div id="home-section" class="section active">
                <button class="btn btn-outline-secondary back-button" disabled><i class="bi bi-arrow-left"></i> Back</button>
                <div class="dashboard-card">
                    <h2>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</h2>
                    <p>Role: <?php echo htmlspecialchars($_SESSION['role']); ?></p>
                    <p>Explore members, jobs, and employment opportunities.</p>
                </div>
                <div class="dashboard-card">
                    <h3>Find Members</h3>
                    <form id="member-search-form" class="search-form">
                        <div class="row">
                            <div class="col-md-4">
                                <input type="text" class="form-control" id="location" placeholder="Location (District/Parish/Town)">
                            </div>
                            <div class="col-md-4">
                                <input type="text" class="form-control" id="school" placeholder="School">
                            </div>
                            <div class="col-md-4">
                                <input type="text" class="form-control" id="name" placeholder="Name">
                            </div>
                        </div>
                        <div class="row mt-2">
                            <div class="col-md-12">
                                <button type="submit" class="btn btn-primary">Search</button>
                                <button type="button" class="btn btn-secondary" id="clear-search" style="display:none;">Clear Search</button>
                            </div>
                        </div>
                    </form>
                    <div id="members-list">
                        <?php foreach ($members as $member): ?>
                        <div class="member-card" 
                             data-location="<?php echo htmlspecialchars($member['current_district'] . ' ' . $member['current_parish'] . ' ' . $member['current_town']); ?>"
                             data-school="<?php echo htmlspecialchars($member['schools'] ?? ''); ?>"
                             data-name="<?php echo htmlspecialchars($member['member_name'] ?? $member['username']); ?>">
                            <?php if ($member['current_photo']): ?>
                                <img src="<?php echo htmlspecialchars($member['current_photo']); ?>" alt="Profile Photo" class="member-photo">
                            <?php else: ?>
                                <img src="images/default-profile.png" alt="Default Profile Photo" class="member-photo">
                            <?php endif; ?>
                            <div>
                                <h4><span class="member-name" data-user-id="<?php echo $member['user_id']; ?>"><?php echo htmlspecialchars($member['member_name'] ?? $member['username']); ?></span></h4>
                                <p>Location: <?php echo htmlspecialchars($member['current_district'] . ', ' . $member['current_parish'] . ', ' . $member['current_town']); ?></p>
                                <p>Schools: <?php echo htmlspecialchars($member['schools'] ?? 'N/A'); ?></p>
                                <button class="btn btn-primary connect-member" data-member-id="<?php echo $member['user_id']; ?>">Connect</button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Profile Section -->
            <div id="profile-section" class="section">
                <button class="btn btn-outline-secondary back-button" disabled><i class="bi bi-arrow-left"></i> Back</button>
                <div class="dashboard-card">
                    <h2>Your Profile</h2>
                    <div class="text-center">
                        <?php if ($profile['current_photo']): ?>
                            <img src="<?php echo htmlspecialchars($profile['current_photo']); ?>" alt="Profile Photo" class="profile-img">
                        <?php else: ?>
                            <img src="images/default-profile.png" alt="Default Profile Photo" class="profile-img">
                        <?php endif; ?>
                    </div>
                    <form id="profile-form" enctype="multipart/form-data">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="username">Username</label>
                                    <input type="text" class="form-control" id="username" name="username" value="<?php echo htmlspecialchars($profile['username']); ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="user_email">Email</label>
                                    <input type="email" class="form-control" id="user_email" name="user_email" value="<?php echo htmlspecialchars($profile['user_email']); ?>" required>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="contact">Contact</label>
                                    <input type="text" class="form-control" id="contact" name="contact" value="<?php echo htmlspecialchars($profile['contact'] ?? ''); ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="member_name">Full Name</label>
                                    <input type="text" class="form-control" id="member_name" name="member_name" value="<?php echo htmlspecialchars($profile['member_name'] ?? ''); ?>">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="gender">Gender</label>
                                    <select class="form-control" id="gender" name="gender">
                                        <option value="Male" <?php echo $profile['gender'] === 'Male' ? 'selected' : ''; ?>>Male</option>
                                        <option value="Female" <?php echo $profile['gender'] === 'Female' ? 'selected' : ''; ?>>Female</option>
                                        <option value="Other" <?php echo $profile['gender'] === 'Other' ? 'selected' : ''; ?>>Other</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="nationality">Nationality</label>
                                    <input type="text" class="form-control" id="nationality" name="nationality" value="<?php echo htmlspecialchars($profile['nationality'] ?? ''); ?>">
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="current_photo">Update Profile Photo</label>
                            <input type="file" class="form-control" id="current_photo" name="current_photo" accept=".png,.jpg,.jpeg">
                        </div>
                        <button type="submit" class="btn btn-primary">Update Profile</button>
                    </form>
                </div>
            </div>

            <!-- Connections Section -->
            <div id="connections-section" class="section">
                <button class="btn btn-outline-secondary back-button" disabled><i class="bi bi-arrow-left"></i> Back</button>
                <div class="dashboard-card">
                    <h2>Connections</h2>
                    <h3>Sent Requests</h3>
                    <?php
                    $stmt = $pdo->prepare("
                        SELECT c.connection_id, c.status, u.user_id, u.username, m.member_name, m.current_photo
                        FROM connections c
                        JOIN user u ON c.receiver_id = u.user_id
                        LEFT JOIN member m ON u.user_id = m.user_id
                        WHERE c.sender_id = ?
                    ");
                    $stmt->execute([$_SESSION['user_id']]);
                    $sent_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    ?>
                    <div>
                        <?php if (empty($sent_requests)): ?>
                            <p>No sent connection requests.</p>
                        <?php else: ?>
                            <div class="row">
                                <?php foreach ($sent_requests as $request): ?>
                                <div class="col-md-4 mb-3">
                                    <div class="member-card">
                                        <?php if ($request['current_photo']): ?>
                                            <img src="<?php echo htmlspecialchars($request['current_photo']); ?>" alt="Profile Photo" class="member-photo">
                                        <?php else: ?>
                                            <img src="images/default-profile.png" alt="Default Profile Photo" class="member-photo">
                                        <?php endif; ?>
                                        <div>
                                            <h4>
                                                <span class="member-name" data-user-id="<?php echo $request['user_id']; ?>">
                                                    <?php echo htmlspecialchars($request['member_name'] ?? $request['username']); ?>
                                                </span>
                                            </h4>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <h3>Received Requests</h3>
                    <?php
                    $stmt = $pdo->prepare("
                        SELECT c.connection_id, c.status, u.user_id, u.username, m.member_name, m.current_photo
                        FROM connections c
                        JOIN user u ON c.sender_id = u.user_id
                        LEFT JOIN member m ON u.user_id = m.user_id
                        WHERE c.receiver_id = ?
                    ");
                    $stmt->execute([$_SESSION['user_id']]);
                    $received_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    ?>
                    <div>
                        <?php if (empty($received_requests)): ?>
                            <p>No received connection requests.</p>
                        <?php else: ?>
                            <div class="row">
                                <?php foreach ($received_requests as $request): ?>
                                <div class="col-md-4 mb-3">
                                    <div class="member-card">
                                        <?php if ($request['current_photo']): ?>
                                            <img src="<?php echo htmlspecialchars($request['current_photo']); ?>" alt="Profile Photo" class="member-photo">
                                        <?php else: ?>
                                            <img src="images/default-profile.png" alt="Default Profile Photo" class="member-photo">
                                        <?php endif; ?>
                                        <div>
                                            <h4>
                                                <span class="member-name" data-user-id="<?php echo $request['user_id']; ?>">
                                                    <?php echo htmlspecialchars($request['member_name'] ?? $request['username']); ?>
                                                </span>
                                            </h4>
                                            <?php if ($request['status'] === 'pending'): ?>
                                                <button class="btn btn-success accept-connection" data-connection-id="<?php echo $request['connection_id']; ?>">Accept</button>
                                                <button class="btn btn-danger reject-connection" data-connection-id="<?php echo $request['connection_id']; ?>">Reject</button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Employ Others Section -->
            <div id="employ-others-section" class="section">
                <button class="btn btn-outline-secondary back-button"><i class="bi bi-arrow-left"></i> Back</button>
                <div class="dashboard-card">
                    <h2>Employ Others</h2>
                    <div class="accordion" id="employOthersAccordion">
                        <div class="card">
                            <div class="card-header" id="postJobHeading">
                                <h5 class="mb-0">
                                    <button class="btn btn-link" id="postJobButton" type="button" data-bs-toggle="collapse" data-bs-target="#postJobCollapse" aria-expanded="false" aria-controls="postJobCollapse">
                                        Post a Job
                                    </button>
                                </h5>
                            </div>
                            <div id="postJobCollapse" class="collapse" aria-labelledby="postJobHeading" data-bs-parent="#employOthersAccordion">
                                <div class="card-body">
                                    <form id="post-job-form" class="job-post-form" enctype="multipart/form-data">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="company_name">Company Name</label>
                                                    <input type="text" class="form-control" id="company_name" name="company_name" required>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="company_logo">Company Logo</label>
                                                    <input type="file" class="form-control" id="company_logo" name="company_logo" accept=".png,.jpg,.jpeg">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="company_description">Company Description</label>
                                                    <textarea class="form-control" id="company_description" name="company_description" required></textarea>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="job_title">Job Title</label>
                                                    <input type="text" class="form-control" id="job_title" name="job_title" required>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="profession">Profession</label>
                                                    <input type="text" class="form-control" id="profession" name="profession" required>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="job_location">Location</label>
                                                    <input type="text" class="form-control" id="job_location" name="job_location" required>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="qualifications">Qualifications</label>
                                                    <textarea class="form-control" id="qualifications" name="qualifications" required></textarea>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="job_description">Description</label>
                                                    <textarea class="form-control" id="job_description" name="job_description" required></textarea>
                                                </div>
                                            </div>
                                        </div>
                                        <button type="submit" class="btn btn-primary" id="post-job-submit">Post Job</button>
                                        <div id="post-job-message" class="mt-2" style="display:none;"></div>
                                    </form>
                                </div>
                            </div>
                        </div><br><br>
                        <div class="card">
                            <div class="card-header" id="editJobHeading">
                                <h5 class="mb-0">
                                    <button class="btn btn-link" id="editJobButton" type="button" data-bs-toggle="collapse" data-bs-target="#editJobCollapse" aria-expanded="false" aria-controls="editJobCollapse">
                                        Edit a Job
                                    </button>
                                </h5>
                            </div>
                            <div id="editJobCollapse" class="collapse" aria-labelledby="editJobHeading" data-bs-parent="#employOthersAccordion">
                                <div class="card-body">
                                    <form id="edit-job-form" class="job-edit-form" enctype="multipart/form-data">
                                        <input type="hidden" id="edit_job_id" name="job_id">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="edit_company_name">Company Name</label>
                                                    <input type="text" class="form-control" id="edit_company_name" name="company_name" required>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="edit_company_logo">Company Logo</label>
                                                    <input type="file" class="form-control" id="edit_company_logo" name="company_logo" accept=".png,.jpg,.jpeg">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="edit_company_description">Company Description</label>
                                                    <textarea class="form-control" id="edit_company_description" name="company_description" required></textarea>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="edit_job_title">Job Title</label>
                                                    <input type="text" class="form-control" id="edit_job_title" name="job_title" required>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="edit_profession">Profession</label>
                                                    <input type="text" class="form-control" id="edit_profession" name="profession" required>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="edit_job_location">Location</label>
                                                    <input type="text" class="form-control" id="edit_job_location" name="job_location" required>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="edit_qualifications">Qualifications</label>
                                                    <textarea class="form-control" id="edit_qualifications" name="qualifications" required></textarea>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="edit_job_description">Description</label>
                                                    <textarea class="form-control" id="edit_job_description" name="job_description" required></textarea>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="form-group">
                                            <label>
                                                <input type="checkbox" id="extend_expiry" name="extend_expiry" value="1"> Extend Expiration Date (Set to 2 weeks from now)
                                            </label>
                                        </div>
                                        <button type="submit" class="btn btn-primary" id="edit-job-submit">Update Job</button>
                                        <div id="edit-job-message" class="mt-2" style="display:none;"></div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div><br><br>
                    <h3>Your Posted Jobs</h3>
                    <div id="posted-jobs">
                        <?php
                        $stmt = $pdo->prepare("
                            SELECT job_id, job_title, expiry_date, is_active 
                            FROM jobs 
                            WHERE posted_by = ? AND is_active = 1
                        ");
                        $stmt->execute([$_SESSION['user_id']]);
                        $posted_jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        if (empty($posted_jobs)) {
                            echo '<p>You have not posted any active jobs.</p>';
                        } else {
                            foreach ($posted_jobs as $job): ?>
                                <div class="job-card">
                                    <h4><?php echo htmlspecialchars($job['job_title']); ?></h4>
                                    <p><strong>Expires On:</strong> <?php echo $job['expiry_date'] ? date('M d, Y', strtotime($job['expiry_date'])) : 'N/A'; ?></p>
                                    <button class="btn btn-info view-applicants" data-job-id="<?php echo $job['job_id']; ?>">View Applicants</button>
                                    <button class="btn btn-warning edit-job" data-job-id="<?php echo $job['job_id']; ?>">Edit Job</button>
                                    <button class="btn btn-danger delete-job" data-job-id="<?php echo $job['job_id']; ?>">Remove Job</button>
                                </div>
                            <?php endforeach;
                        } ?>
                    </div>
                </div>
            </div>

            <!-- Find Employment Section -->
            <div id="find-employment-section" class="section">
                <button class="btn btn-outline-secondary back-button"><i class="bi bi-arrow-left"></i> Back</button>
                <div class="dashboard-card">
                    <h2>Find Employment</h2>
                    <div class="accordion" id="jobSeekerAccordion">
                        <div class="card">
                            <div class="card-header" id="jobSeekerHeading">
                                <h5 class="mb-0">
                                    <button class="btn btn-link" id="jobSeekerButton" type="button" data-bs-toggle="collapse" data-bs-target="#jobSeekerCollapse" aria-expanded="false" aria-controls="jobSeekerCollapse">
                                        Job Seeker Form
                                    </button>
                                </h5>
                            </div>
                            <div id="jobSeekerCollapse" class="collapse" aria-labelledby="jobSeekerHeading" data-bs-parent="#jobSeekerAccordion">
                                <div class="card-body">
                                    <form id="job-seeker-form" enctype="multipart/form-data" class="employment-form">
                                        <div class="form-group">
                                            <label for="resume">Upload Resume</label>
                                            <input type="file" class="form-control" id="resume" name="resume" accept=".pdf,.doc,.docx">
                                        </div>
                                        <div class="form-group">
                                            <label for="additional_info">Additional Information</label>
                                            <textarea class="form-control" id="additional_info" name="additional_info"></textarea>
                                        </div>
                                        <button type="submit" class="btn btn-primary" id="job-seeker-submit">Submit Application</button>
                                        <div id="job-seeker-message" class="mt-2" style="display:none;"></div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div><br><br>
                    <h3>Available Jobs</h3>
                    <form id="job-filter-form" class="filter-form">
                        <div class="row">
                            <div class="col-md-5">
                                <input type="text" class="form-control" id="job_location" placeholder="Location">
                            </div>
                            <div class="col-md-5">
                                <input type="text" class="form-control" id="profession" placeholder="Profession">
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-primary">Filter</button>
                                <button type="button" class="btn btn-secondary" id="clear-job-filter" style="display:none;">Clear Filter</button>
                            </div>
                        </div>
                    </form>
                    <div id="jobs-list">
                        <?php
                        $stmt = $pdo->prepare("
                            SELECT j.job_id, j.job_title, j.job_location, j.profession, j.company_name, 
                                j.company_logo, j.job_description, j.qualifications, m.member_name AS poster_name,
                                j.expiry_date
                            FROM jobs j
                            JOIN user u ON j.posted_by = u.user_id
                            LEFT JOIN member m ON u.user_id = m.user_id
                            WHERE j.is_active = 1
                        ");
                        $stmt->execute();
                        $jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        foreach ($jobs as $job): ?>
                            <div class="job-card" 
                                data-location="<?php echo htmlspecialchars($job['job_location'] ?? ''); ?>"
                                data-profession="<?php echo htmlspecialchars($job['profession'] ?? ''); ?>">
                                <div class="d-flex align-items-start">
                                    <?php if ($job['company_logo']): ?>
                                        <img src="<?php echo htmlspecialchars($job['company_logo']); ?>" alt="Company Logo" class="company-logo me-3">
                                    <?php else: ?>
                                        <img src="images/default-logo.png" alt="Default Company Logo" class="company-logo me-3">
                                    <?php endif; ?>
                                    <div class="flex-grow-1">
                                        <h4 class="job-title mb-1" data-job-id="<?php echo $job['job_id']; ?>">
                                            <?php echo htmlspecialchars($job['job_title'] ?? 'N/A'); ?>
                                        </h4>
                                        <p class="mb-2">
                                            <span class="company-link" data-job-id="<?php echo $job['job_id']; ?>">
                                                <?php echo htmlspecialchars($job['company_name'] ?? 'N/A'); ?>
                                            </span>
                                            · <?php echo htmlspecialchars($job['job_location'] ?? 'N/A'); ?>
                                            <?php 
                                            // Placeholder for work type (since not in DB)
                                            $work_types = ['On-site', 'Remote', 'Hybrid'];
                                            $work_type = $work_types[array_rand($work_types)];
                                            echo " ($work_type)";
                                            ?>
                                        </p>
                                        <p><strong>Expires On:</strong> <?php echo $job['expiry_date'] ? date('M d, Y', strtotime($job['expiry_date'])) : 'N/A'; ?></p>
                                        <button class="btn btn-primary apply-job" data-job-id="<?php echo $job['job_id']; ?>">Apply</button>
                                    </div>
                                </div>
                                <div class="job-card-details mt-3">
                                    <p><strong>Description:</strong> <?php echo htmlspecialchars($job['job_description'] ?? 'N/A'); ?></p>
                                    <p><strong>Qualifications:</strong> <?php echo htmlspecialchars($job['qualifications'] ?? 'N/A'); ?></p>
                                    <p><strong>Profession:</strong> <?php echo htmlspecialchars($job['profession'] ?? 'N/A'); ?></p>
                                    <p><strong>Posted by:</strong> <?php echo htmlspecialchars($job['poster_name'] ?? 'N/A'); ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Applied Jobs Section -->
            <div id="applied-jobs-section" class="section">
                <button class="btn btn-outline-secondary back-button"><i class="bi bi-arrow-left"></i> Back</button>
                <div class="dashboard-card">
                    <h2>Applied Jobs</h2>
                    <?php
                    $stmt = $pdo->prepare("
                        SELECT ja.application_id, ja.job_id, ja.application_date, ja.status,
                            j.job_title, j.job_location, j.company_name, m.member_name AS poster_name,
                            j.expiry_date, j.is_active
                        FROM job_applications ja
                        JOIN jobs j ON ja.job_id = j.job_id
                        JOIN user u ON j.posted_by = u.user_id
                        LEFT JOIN member m ON u.user_id = m.user_id
                        WHERE ja.applicant_id = ?
                    ");
                    $stmt->execute([$_SESSION['user_id']]);
                    $applied_jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    ?>
                    <?php if (empty($applied_jobs)): ?>
                        <p>You have not applied for any jobs yet.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>Job Title</th>
                                        <th>Company</th>
                                        <th>Location</th>
                                        <th>Posted By</th>
                                        <th>Applied On</th>
                                        <th>Status</th>
                                        <th>Expires On</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($applied_jobs as $job): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($job['job_title']); ?></td>
                                            <td><?php echo htmlspecialchars($job['company_name'] ?? 'N/A'); ?></td>
                                            <td><?php echo htmlspecialchars($job['job_location'] ?? 'N/A'); ?></td>
                                            <td><?php echo htmlspecialchars($job['poster_name'] ?? 'N/A'); ?></td>
                                            <td><?php echo date('M d, Y', strtotime($job['application_date'])); ?></td>
                                            <td><?php echo htmlspecialchars($job['status']); ?><?php echo $job['is_active'] ? '' : ' (Expired)'; ?></td>
                                            <td><?php echo $job['expiry_date'] ? date('M d, Y', strtotime($job['expiry_date'])) : 'N/A'; ?></td>
                                            <td>
                                                <?php if ($job['is_active']): ?>
                                                    <button class="btn btn-danger withdraw-application" data-application-id="<?php echo $job['application_id']; ?>">Withdraw</button>
                                                <?php else: ?>
                                                    <span>Expired</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Settings Section -->
            <div id="settings-section" class="section">
                <button class="btn btn-outline-secondary back-button" disabled><i class="bi bi-arrow-left"></i> Back</button>
                <div class="dashboard-card">
                    <h2>Settings</h2>
                    <p>Manage your account settings here.</p>
                    <form id="settings-form">
                        <div class="form-group">
                            <label for="new_password">Change Password</label>
                            <input type="password" class="form-control" id="new_password" name="new_password" placeholder="New Password">
                        </div>
                        <button type="submit" class="btn btn-primary">Update Password</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>