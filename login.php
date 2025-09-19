<!DOCTYPE html>
<html lang="en">
<head>
    <title>Login - National Muslim League</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/bootstrap.min.css">

    <script src="js/jquery.min.js"></script>
    
    <style>
                /* Apply background image to the entire page */
        body {
            background-image: url('./schoolgirls.jpeg'); /* Path to your image */
            background-size: cover; /* Scales image to cover entire page */
            background-position: center; /* Centers the image */
            background-repeat: no-repeat; /* Prevents tiling */
            background-attachment: fixed; /* Keeps image fixed during scroll */
            min-height: 100vh; /* Ensures body covers full viewport height */
            margin: 0; /* Removes default margin */
            position: relative; /* For overlay */
        }

        /* Optional overlay for text readability */
        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.4); /* Dark overlay for contrast */
            z-index: 1;
        }

        /* Ensure content is above overlay */
        body > * {
            position: relative;
            z-index: 2;
        }

        /* Style for login section (full-page container) */
        .login-section {
            min-height: 100vh; /* Full viewport height */
            width: 100%; /* Full width */
            display: flex;
            align-items: center; /* Vertical centering */
            justify-content: center; /* Horizontal centering */
            color: white; /* For any text outside .login-form */
        }

        /* Style for login form (inner container) */
        .login-form {
            background: rgba(255, 255, 255, 0.9); /* Semi-transparent white background */
            padding: 2rem;
            border-radius: 10px;
            width: 100%;
            max-width: 400px; /* Limits form width */
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
            color: #333; /* Dark text for readability */
            text-align: center; /* Center form content */
        }

        /* Form heading */
        .login-form h2 {
            color: #333;
            margin-bottom: 1.5rem;
        }

        /* Form inputs */
        .form-control {
            margin-bottom: 1rem;
        }

        /* Error messages */
        .error {
            color: red;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
    <section class="login-section">
        <div class="container">
            <div class="login-form">
                <h2>Login to Your Account</h2>
                <?php
                session_start();
                if (isset($_SESSION['error'])) {
                    echo '<p class="error">' . $_SESSION['error'] . '</p>';
                    unset($_SESSION['error']);
                }
                ?>
                <form action="login_process.php" method="POST">
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" class="form-control" id="username" name="username" required>
                    </div>
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                    </div>
                    <button type="submit" class="btn btn-primary btn-custom btn-block">Login</button>
                    <p class="text-center mt-3">
                        Don't have an account? <a href="register.php">Register here</a>
                    </p>
                </form>
            </div>
        </div>
    </section>
</body>
</html>