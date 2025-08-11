<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Irrigation Planner System</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/style.css">
    <style>
        body {
            margin: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(to right, #a8e063, #56ab2f);
            color: #fff;
            text-align: center;
        }

        header {
            padding: 50px 20px;
            background: rgba(0, 0, 0, 0.3);
        }

        header h1 {
            font-size: 3em;
            margin: 0;
        }

        header p {
            font-size: 1.2em;
            margin-top: 10px;
        }

        .btn-group {
            margin-top: 30px;
        }

        .btn-group a {
            display: inline-block;
            padding: 15px 30px;
            margin: 10px;
            background-color: #fff;
            color: #2d6a4f;
            text-decoration: none;
            border-radius: 30px;
            font-weight: bold;
            transition: all 0.3s ease;
        }

        .btn-group a:hover {
            background-color: #2d6a4f;
            color: #fff;
        }

        /* Slideshow Styles */
        .slideshow-container {
            max-width: 100%;
            position: relative;
            margin: 0 auto;
            overflow: hidden;
            height: 400px;
        }

        .slide {
            display: none;
            height: 100%;
        }

        .slide img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .fade {
            animation-name: fade;
            animation-duration: 1.5s;
        }

        @keyframes fade {
            from { opacity: 0.4; }
            to { opacity: 1; }
        }

        section.features {
            background-color: #fff;
            color: #333;
            padding: 50px 20px;
        }

        .features h2 {
            font-size: 2em;
            margin-bottom: 20px;
        }

        .feature-grid {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 30px;
        }

        .feature {
            background: #e9f5e9;
            padding: 20px;
            border-radius: 15px;
            max-width: 300px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        }

        .feature h3 {
            margin-bottom: 10px;
            color: #2d6a4f;
        }

        footer {
            padding: 20px;
            background-color: rgba(0, 0, 0, 0.2);
            color: #eee;
            font-size: 0.9em;
        }

        @media (max-width: 768px) {
            header h1 { font-size: 2em; }
            .feature-grid { flex-direction: column; align-items: center; }
            .slideshow-container { height: 250px; }
        }
    </style>
</head>
<body>

<header>
    <h1>Irrigation Planner System</h1>
    <p>Smart watering advice for farmers, powered by weather and soil data</p>
    <div class="btn-group">
        <a href="views/login.html">Login</a>
        <a href="views/register.html">Sign Up</a>
    </div>
</header>

<!-- Slideshow Section -->
<div class="slideshow-container">
     <div class="slide fade">
        <img src="images/image1.png" alt="Irrigation Field 1">
    </div>
   <div class="slide fade">
        <img src="images/image2.png" alt="Irrigation Field 2">
    </div>
    <div class="slide fade">
        <img src="images/image3.png" alt="Irrigation Field 3">
    </div>
    <div class="slide fade">
        <img src="images/image4.png" alt="Irrigation Field 4">
    </div>
    <div class="slide fade">
        <img src="images/image5.png" alt="Irrigation Field 5">
    </div>
</div>

<!-- Feature Section -->
<section class="features">
    <h2>Why Use This System?</h2>
    <div class="feature-grid">
        <div class="feature">
            <h3>Smart Scheduling</h3>
            <p>Get suggestions on when and how much to water your crops based on real-time weather.</p>
        </div>
        <div class="feature">
            <h3>Water Tracking</h3>
            <p>Monitor and log your water usage per farm to optimize resource management.</p>
        </div>
        <div class="feature">
            <h3>Mobile Friendly</h3>
            <p>Access your dashboard from anywhere, anytime using your phone or computer.</p>
        </div>
        <div class="feature">
            <h3>Soil & Crop Based</h3>
            <p>Advice tailored to soil type, crop needs, and upcoming weather forecasts.</p>
        </div>
    </div>
</section>

<!-- Footer -->
<footer>
    &copy; <?php echo date("Y"); ?> Irrigation Planner System. Built to help farmers thrive.
</footer>

<!-- Slideshow Script -->
<script>
    let slideIndex = 0;
    showSlides();

    function showSlides() {
        let slides = document.getElementsByClassName("slide");
        for (let i = 0; i < slides.length; i++) {
            slides[i].style.display = "none";
        }
        slideIndex++;
        if (slideIndex > slides.length) { slideIndex = 1 }
        slides[slideIndex - 1].style.display = "block";
        setTimeout(showSlides, 4000); // Change image every 4 seconds
    }
</script>

</body>
</html>
