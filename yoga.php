<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Yoga & Flexibility - FitTrack</title>
  <style>
    body {
      font-family: Arial, sans-serif;
      padding: 1rem 2rem;
      background-color: #0d1117; /* dark background */
      color: #e0e0e0;
    }

    h1 {
      text-align: center;
      color: #81c784; /* soft green for calm yoga tone */
      margin-bottom: 1.5rem;
    }

    .workouts-container {
      display: flex;
      flex-wrap: wrap;
      gap: 2rem;
      justify-content: center;
    }

    .workout-card {
      background-color: #1c1f26; /* dark card */
      border-radius: 12px;
      box-shadow: 0 4px 12px rgba(255, 255, 255, 0.05);
      width: 300px;
      overflow: hidden;
    }

    .workout-card video {
      width: 100%;
      height: 200px;
      object-fit: cover;
    }

    .workout-info {
      padding: 1rem;
    }

    .workout-info h3 {
      margin: 0 0 0.5rem 0;
      font-size: 1.2rem;
      color: #b2dfdb; /* light teal */
    }

    .workout-info p {
      margin: 0.3rem 0;
      font-size: 0.95rem;
      color: #c0c0c0;
    }

    .benefit {
      font-weight: bold;
      color: #81c784; /* soft green for benefits */
    }
  </style>
</head>
<body>

  <h1>🧘 Yoga & Flexibility</h1>

  <div class="workouts-container">

    <div class="workout-card">
      <video controls src="y1.mp4"></video>
      <div class="workout-info">
        <h3>Downward Dog</h3>
        <p class="benefit">Target: Hamstrings & Calves</p>
        <p>This classic pose stretches your legs, spine, and shoulders. Great for full-body flexibility.</p>
      </div>
    </div>

    <div class="workout-card">
      <video controls src="y2.mp4"></video>
      <div class="workout-info">
        <h3>Seated Forward Bend</h3>
        <p class="benefit">Target: Lower Back & Hamstrings</p>
        <p>Helps calm the mind and stretch the spine. A good pose for recovery and stress relief.</p>
      </div>
    </div>

    <div class="workout-card">
      <video controls src="y3.mp4"></video>
      <div class="workout-info">
        <h3>Guided Meditation</h3>
        <p class="benefit">Target: Mindfulness & Relaxation</p>
        <p>Improve focus and reduce stress with this short breathing-focused meditation session.</p>
      </div>
    </div>

  </div>

</body>
</html>
