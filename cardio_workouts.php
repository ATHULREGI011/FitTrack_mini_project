<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Cardio Workouts - FitTrack</title>
  <style>
    body {
      font-family: Arial, sans-serif;
      padding: 1rem 2rem;
      background-color: #fdfcfb;
    }

    h1 {
      text-align: center;
      color: #d62828;
      margin-bottom: 1.5rem;
    }

    .workouts-container {
      display: flex;
      flex-wrap: wrap;
      gap: 2rem;
      justify-content: center;
    }

    .workout-card {
      background-color: #fff;
      border-radius: 10px;
      box-shadow: 0 4px 8px rgba(0,0,0,0.1);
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
    }

    .workout-info p {
      margin: 0.3rem 0;
      font-size: 0.95rem;
      color: #555;
    }

    .benefit {
      font-weight: bold;
      color: #d62828;
    }
  </style>
</head>
<body>

  <h1>🏃 Cardio Workouts</h1>

  <div class="workouts-container">

    <div class="workout-card">
      <video controls src="videos/jumping-jacks.mp4"></video>
      <div class="workout-info">
        <h3>Jumping Jacks</h3>
        <p class="benefit">Benefit: Full-Body Warm-Up</p>
        <p>A great way to get the blood flowing and warm up before intense workouts.</p>
      </div>
    </div>

    <div class="workout-card">
      <video controls src="videos/high-knees.mp4"></video>
      <div class="workout-info">
        <h3>High Knees</h3>
        <p class="benefit">Benefit: Fat Burn & Agility</p>
        <p>Boost heart rate and burn calories quickly. Keep your knees high and fast.</p>
      </div>
    </div>

    <div class="workout-card">
      <video controls src="videos/burpees.mp4"></video>
      <div class="workout-info">
        <h3>Burpees</h3>
        <p class="benefit">Benefit: Full-Body Endurance</p>
        <p>High-intensity movement for cardio endurance and fat loss. Involves squat, jump, and push-up.</p>
      </div>
    </div>

    <!-- Add more cardio workouts as needed -->
  </div>

</body>
</html>
