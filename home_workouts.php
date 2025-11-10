<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Home Workouts - FitTrack</title>
  <style>
    body {
      font-family: Arial, sans-serif;
      padding: 1rem 2rem;
      background-color: #0d1117; /* Dark background */
      color: #e0e0e0;
    }

    h1 {
      text-align: center;
      color: #e76f51;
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
      border-radius: 10px;
      box-shadow: 0 4px 12px rgba(255, 255, 255, 0.05);
      width: 300px;
      overflow: hidden;
    }

    .workout-card video,
    .workout-card img {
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
      color: #ffb997;
    }

    .workout-info p {
      margin: 0.3rem 0;
      font-size: 0.95rem;
      color: #c0c0c0;
    }

    .muscle-group {
      font-weight: bold;
      color: #e76f51;
    }
  </style>
</head>
<body>

  <h1>🏠 Home Workouts</h1>

  <div class="workouts-container">

    <div class="workout-card">
      <video controls src="h1.mp4"></video>
      <div class="workout-info">
        <h3>Push-Ups</h3>
        <p class="muscle-group">Target: Chest & Triceps</p>
        <p>Build upper body strength without equipment. Keep your core tight and back straight.</p>
      </div>
    </div>

    <div class="workout-card">
      <video controls src="s4.mp4"></video>
      <div class="workout-info">
        <h3>Bodyweight Squats</h3>
        <p class="muscle-group">Target: Quads & Glutes</p>
        <p>Lower your hips below knee level and rise slowly for leg development.</p>
      </div>
    </div>

    <div class="workout-card">
      <video controls src="h3.mp4"></video>
      <div class="workout-info">
        <h3>Plank</h3>
        <p class="muscle-group">Target: Core</p>
        <p>Hold the body in a straight line to strengthen abdominal and stabilizer muscles.</p>
      </div>
    </div>

  </div>

</body>
</html>
