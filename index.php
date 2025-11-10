<?php
session_start();
session_unset();
session_destroy();

// Prevent browser caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>FitTrack - Start Your Journey</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  
  <!-- ✅ JS to force reload on back/forward nav -->
  <script>
    window.addEventListener("pageshow", function (event) {
      if (event.persisted || (performance && performance.navigation.type === 2)) {
        window.location.reload();
      }
    });
  </script>

  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    html, body {
      height: 100%;
      overflow-x: hidden;
    }

    body {
      background-color: #f8f9fa;
      color: #212529;
    }

    .navbar {
      position: absolute;
      top: 0;
      width: 100%;
      height: 60px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 0 1rem;
      background: rgba(255, 255, 255, 0.1);
      backdrop-filter: blur(10px);
      z-index: 1000;
    }

    .navbar .logo {
      font-size: 1.5rem;
      font-weight: bold;
      color: #0077b6;
    }

    .navbar .logo span {
      color: #00b4d8;
    }

    .menu-toggle {
      font-size: 1.5rem;
      background: none;
      border: none;
      cursor: pointer;
      color: #0077b6;
    }

    .nav-links {
      position: absolute;
      top: 60px;
      right: 1rem;
      background: white;
      border-radius: 8px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.1);
      display: none;
      flex-direction: column;
      padding: 0.5rem 1rem;
    }

    .nav-links a {
      text-decoration: none;
      color: #343a40;
      font-weight: 500;
      margin: 0.5rem 0;
      transition: color 0.2s ease;
    }

    .nav-links a:hover {
      color: #0077b6;
    }

    .nav-links.show {
      display: flex;
    }

    @media (min-width: 768px) {
      .menu-toggle {
        display: none;
      }

      .nav-links {
        position: static;
        display: flex !important;
        flex-direction: row;
        background: none;
        box-shadow: none;
        padding: 0;
      }

      .nav-links a {
        margin: 0 1rem;
      }
    }

    .scrolling-notice-wrapper {
      position: relative;
      width: 100%;
      z-index: 900;
      margin-top: 60px;
    }

    .scrolling-notice {
      background: #f8d7da;
      color: #721c24;
      font-size: 14px;
      font-weight: 500;
      padding: 5px 0;
      text-align: center;
      border-top: 1px solid #f5c6cb;
      border-bottom: 1px solid #f5c6cb;
    }

    .scrolling-notice a {
      color: #c82333;
      font-weight: bold;
      text-decoration: underline;
      margin-left: 10px;
    }

    .hero {
      position: relative;
      display: flex;
      justify-content: center;
      align-items: center;
      height: 100vh;
      padding: 0 2rem;
      z-index: 1;
    }

    .hero-bg-video {
      position: absolute;
      top: 0;
      left: 0;
      width: 100vw;
      height: 100vh;
      object-fit: cover;
      z-index: 0;
    }

    .hero-overlay {
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0, 0, 0, 0.45);
      z-index: 1;
    }

    .hero-left {
      position: relative;
      z-index: 2;
      max-width: 600px;
      color: #fff;
      text-align: left;
      padding-top: 60px;
    }

    .hero-left h1 {
      font-size: 2.6rem;
      margin-bottom: 1rem;
    }

    .hero-left p {
      font-size: 1.1rem;
      margin-bottom: 1.5rem;
    }

    .btn {
      background-color: #00b4d8;
      color: #fff;
      padding: 0.8rem 1.6rem;
      border: none;
      border-radius: 6px;
      text-decoration: none;
      font-size: 1rem;
      font-weight: 600;
      transition: background 0.3s ease;
    }

    .btn:hover {
      background-color: #0077b6;
    }

    .login-link {
      margin-top: 1rem;
      font-size: 0.95rem;
    }

    .login-link a {
      color: #ffffff;
      text-decoration: underline;
    }

    .about-section {
      padding: 4rem 2rem;
      background-color: #e9f7f9;
    }

    .about-container {
      max-width: 900px;
      margin: auto;
      text-align: center;
    }

    .about-container h2 {
      font-size: 2.2rem;
      margin-bottom: 2rem;
      color: #0077b6;
    }

    .about-container h2 span {
      color: #00b4d8;
    }

    .about-card {
      background: #ffffff;
      padding: 2rem;
      border-radius: 16px;
      box-shadow: 0 8px 20px rgba(0, 0, 0, 0.05);
      text-align: left;
    }

    .about-card p {
      font-size: 1.1rem;
      margin-bottom: 1.2rem;
      color: #333;
    }

    .about-card ul {
      list-style: none;
      padding-left: 0;
      margin-bottom: 1.5rem;
    }

    .about-card ul li {
      margin-bottom: 0.8rem;
      font-size: 1rem;
      color: #444;
      position: relative;
      padding-left: 1.5rem;
    }

    .about-card ul li::before {
      content: "✔️";
      position: absolute;
      left: 0;
    }

    @media (max-width: 768px) {
      .hero-left {
        padding-top: 80px;
        text-align: center;
      }
    }
  </style>
</head>
<body>

  <!-- Navbar -->
  <header class="navbar">
    <div class="logo">Fit<span>Track</span></div>
    <button class="menu-toggle" onclick="toggleMenu()">☰</button>
    <nav class="nav-links" id="navLinks">
      <a href="workoutmessage.php">Workouts</a>
      <a href="foodmessage.php">Food</a>
      <a href="article.php">Articles</a>
      <a href="gallery.php">Transformations</a>
    </nav>
  </header>

  <!-- 🔔 Scrolling Notification -->
  <div class="scrolling-notice-wrapper">
    <div class="scrolling-notice">
      <marquee behavior="scroll" direction="left" scrollamount="5">
        🚨 <strong>We’re hiring fitness coaches!</strong> <a href="coachjobdetails.php">View job details & apply</a>
      </marquee>
    </div>
  </div>

  <!-- Hero Section -->
  <section class="hero">
    <video autoplay muted loop playsinline class="hero-bg-video">
      <source src="video2.mp4" type="video/mp4">
      Your browser does not support the video tag.
    </video>
    <div class="hero-overlay"></div>

    <div class="hero-left">
      <h1>Fitness starts<br>with what you eat.</h1>
      <p>Set your goals, count your calories, log meals & track progress — all in one place.</p>
      <a href="register.php" class="btn">START FOR FREE</a>
      <p class="login-link">Already have an account? <a href="login.php">Login</a></p>
    </div>
  </section>

  <!-- About Section -->
  <section class="about-section">
    <div class="about-container">
      <h2>About <span>FitTrack</span></h2>
      <div class="about-card">
        <p>
          <strong>FitTrack</strong> is your all-in-one fitness and nutrition companion, helping you stay consistent with your health goals. Track meals, monitor calories, log workouts, and see your progress — effortlessly.
        </p>
        <ul>
          <li>🧠 Simple, clean dashboard to monitor daily health habits</li>
          <li>🍱 Meal logging with calorie breakdowns</li>
          <li>💪 Workout tracking across multiple muscle groups</li>
          <li>📊 Analytics to visualize your progress</li>
          <li>🛠️ Admin panel for user and activity management</li>
        </ul>
        <p>
          Whether you're a beginner or a fitness enthusiast, FitTrack adapts to your journey. Stay fit. Stay motivated.
        </p>
      </div>
    </div>
  </section>

  <script>
    function toggleMenu() {
      document.getElementById('navLinks').classList.toggle('show');
    }
  </script>

</body>
</html>
