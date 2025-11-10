<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Warm-Up & Cooldown - FitTrack</title>
  <style>
    body {
      font-family: Arial, sans-serif;
      padding: 1rem 2rem;
      background-color: #0d1117; /* Dark background */
      color: #e0e0e0;
    }

    h1 {
      text-align: center;
      color: #0d6efd; /* Accent blue */
      margin-bottom: 1.5rem;
    }

    .workouts-container {
      display: flex;
      flex-wrap: wrap;
      gap: 2rem;
      justify-content: center;
    }

    .workout-card {
      background-color: #1c1f26; /* Dark card */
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
      color: #66b2ff; /* Slightly lighter blue */
    }

    .workout-info p {
      margin: 0.3rem 0;
      font-size: 0.95rem;
      color: #c0c0c0;
    }

    .target {
      font-weight: bold;
      color: #0d6efd;
    }
  </style>
</head>
<body>

  <h1>🧎 Warm-Up & Cooldown</h1>

  <div class="workouts-container">

    <div class="workout-card">
      <video controls src="wa1.mp4"></video>
      <div class="workout-info">
        <h3>Arm Circles</h3>
        <p class="target">Target: Shoulders & Arms</p>
        <p>Simple dynamic warm-up move to increase blood flow and mobility in the shoulders.</p>
      </div>
    </div>

    <div class="workout-card">
      <video controls src="wa2.mp4"></video>
      <div class="workout-info">
        <h3>Leg Swings</h3>
        <p class="target">Target: Hips & Hamstrings</p>
        <p>Prepares your legs for intense lower-body work and increases range of motion.</p>
      </div>
    </div>

    <div class="workout-card">
      <video controls src="wa3.mp4"></video>
      <div class="workout-info">
        <h3>Full Body Cooldown</h3>
        <p class="target">Target: Whole Body Recovery</p>
        <p>A relaxing cooldown stretch that helps reduce soreness and lower heart rate post workout.</p>
      </div>
    </div>

  </div>

</body>
</html>
