<?php
// Start session to check for CSRF token or form submission status (optional)
session_start();

// If no session variable or token is set, redirect to index.php
if (!isset($_SESSION['form_submitted'])) {
    header("Location: index.php");
    exit;
}

// Clear session variable after displaying success (optional)
unset($_SESSION['form_submitted']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>National Muslim League - Submission Success</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/index.css">
</head>
<body>
    <div class="container">
        <div class="row">
            <div class="col-sm-12 text-center">
                <h1>Form Submitted Successfully</h1>
                <div class="form-message show">
                    Thank you for your submission! Your information has been recorded.
                </div>
                <p><a href="index.php" class="btn btn-primary">Return to Form</a></p>
            </div>
        </div>
    </div>
</body>
</html>