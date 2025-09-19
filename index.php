<!DOCTYPE html>
<html lang="en">
<head>
    <title>National Muslim League</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/index.css">
    <script src="js/jquery.min.js"></script>
    <script src="js/bootstrap.bundle.min.js"></script>
    <script>
        // Debug: Confirm jQuery is loaded
        if (typeof jQuery === 'undefined') {
            console.error("jQuery is not loaded. Check the path to js/jquery.min.js.");
        }

        $(document).ready(function() {
            console.log("Document ready. jQuery is loaded.");

            // Hero image transition
            const images = [
                'url("./manymuslims.jpeg")',
                'url("./muslim girls.jpg")',
                'url("./schoolgirls.jpeg")'
            ];
            let currentImage = 0;
            const $heroSection = $('.hero-section');

            function changeBackground() {
                currentImage = (currentImage + 1) % images.length;
                $heroSection.css({
                    'background-image': images[currentImage],
                    'opacity': 0
                }).animate({ opacity: 1 }, 1000); // Fade effect
            }

            // Initial image
            $heroSection.css('background-image', images[0]);

            // Change every 5 seconds
            setInterval(changeBackground, 5000);
        });
    </script>
</head>
<body>
    <section class="hero-section">
        <div class="container h-100 d-flex align-items-center justify-content-center">
            <div class="text-center">
                <h1 class="hero-title">Welcome to the National Muslim League</h1>
                <p class="lead hero-subtitle">Join our community or sign in to your account.</p>
                <div class="mt-2">
                    <a href="register.php" class="btn btn-primary btn-custom mx-2">Register</a>
                    <a href="login.php" class="btn btn-secondary btn-custom mx-2">Login</a>
                </div>
            </div>
        </div>
    </section>
    <section id="about" class="about-section py-5">
        <div class="container">
            <h1 class="text-center mb-4">About the National Muslim League</h1>
            <h2 class="lead">
                The National Muslim League is dedicated to fostering unity, empowerment, and progress within our communities.
            </h2>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <h2>Our Mission</h2>
                    <p>
                        We aim to promote social justice, education, and economic opportunities for Muslims and beyond. Through collaborative efforts, we strive to build a stronger, more inclusive society.
                    </p>
                </div>
                <div class="col-md-6 mb-3">
                    <h2>Our Vision</h2>
                    <p>
                        To be a leading organization that uplifts communities through advocacy, cultural enrichment, and sustainable development initiatives.
                    </p>
                </div>
                <div class="col-md-12">
                    <h2>Our Values</h2>
                    <ul>
                        <li><strong>Unity:</strong> Bringing people together for a common purpose.</li>
                        <li><strong>Integrity:</strong> Upholding honesty and transparency.</li>
                        <li><strong>Empowerment:</strong> Equipping individuals with tools for success.</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>
</body>
</html>