<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Health Articles - FitTrack</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <style>
    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    body {
      background-color: #f8f9fa;
      color: #212529;
      padding: 2rem;
    }

    .container {
      max-width: 1100px;
      margin: auto;
    }

    h1 {
      text-align: center;
      margin-bottom: 2rem;
      color: #0077b6;
    }

    .articles-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
      gap: 1.5rem;
    }

    .article-card {
      background-color: white;
      border-radius: 12px;
      box-shadow: 0 6px 16px rgba(0, 0, 0, 0.08);
      overflow: hidden;
      transition: transform 0.3s ease;
    }

    .article-card:hover {
      transform: translateY(-5px);
    }

    .article-image {
      width: 100%;
      height: 180px;
      object-fit: cover;
    }

    .article-content {
      padding: 1.2rem;
    }

    .article-content h2 {
      font-size: 1.3rem;
      margin-bottom: 0.5rem;
      color: #0077b6;
    }

    .article-content p {
      font-size: 1rem;
      color: #444;
      margin-bottom: 1rem;
    }

    .read-more {
      text-decoration: none;
      color: #00b4d8;
      font-weight: 600;
      font-size: 0.95rem;
    }

    .read-more:hover {
      text-decoration: underline;
    }

    @media (max-width: 768px) {
      .article-content {
        padding: 1rem;
      }
    }
  </style>
</head>
<body>

  <div class="container">
    <h1>Latest Health & Fitness Articles</h1>

    <div class="articles-grid">

      <div class="article-card">
        <img src="cardio.jpg" alt="Cardio Benefits" class="article-image">
        <div class="article-content">
          <h2>The Benefits of Daily Cardio</h2>
          <p>Cardio exercises like walking, running, or cycling improve heart health, burn fat, and boost mood. Here's how to get started.</p>
          <a href="login.php" class="read-more">Login to Read More →</a>
        </div>
      </div>

      <div class="article-card">
        <img src="diet.jpg" alt="High Protein Diet" class="article-image">
        <div class="article-content">
          <h2>What Makes a Balanced Diet?</h2>
          <p>A balanced diet includes proteins, healthy fats, complex carbs, and fiber. Learn how to balance your meals for energy and fitness.</p>
          <a href="login.php" class="read-more">Login to Read More →</a>
        </div>
      </div>

      <div class="article-card">
        <img src="strength.jpg" alt="Strength Training" class="article-image">
        <div class="article-content">
          <h2>Beginner’s Guide to Strength Training</h2>
          <p>Strength training improves posture, bone density, and metabolism. Here are simple beginner-friendly workouts you can try.</p>
          <a href="login.php" class="read-more">Login to Read More →</a>
        </div>
      </div>

      <div class="article-card">
        <img src="hydration.jpg" alt="Hydration Tips" class="article-image">
        <div class="article-content">
          <h2>Hydration Tips for Active Days</h2>
          <p>Staying hydrated boosts performance and focus. Learn how much water your body really needs during intense workouts.</p>
          <a href="login.php" class="read-more">Login to Read More →</a>
        </div>
      </div>

    </div>
  </div>

</body>
</html>
