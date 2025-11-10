<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Gym Workouts - FitTrack</title>
  <style>
    body {
      font-family: Arial, sans-serif;
      padding: 1rem 2rem;
      background-color: #0d1117; /* changed to dark background */
    }

    h1 {
      text-align: center;
      color: #0077b6;
      margin-bottom: 1rem;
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
    }

    .workout-info p {
      margin: 0.3rem 0;
      font-size: 0.95rem;
      color: #555;
    }

    .muscle-group {
      font-weight: bold;
      color: #0077b6;
    }
  </style>
</head>
<body>

  <h1>💪 Gym Workouts</h1>

  <div class="workouts-container">

    <div class="workout-card">
      <video controls src="w3.mp4"></video>
      <div class="workout-info">
        <h3>Incline Dumbbell Press</h3>
        <p class="muscle-group">Target: Upper Chest</p>
        <p>Focuses on the upper part of your chest. Keep a moderate incline and controlled reps.</p>
      </div>
    </div>

    <div class="workout-card">
      <video controls src="w4.mp4"></video>
      <div class="workout-info">
        <h3>Flat Bench Press</h3>
        <p class="muscle-group">Target: Middle Chest</p>
        <p>Works the center portion of the chest. Maintain stability and form throughout.</p>
      </div>
    </div>

    <div class="workout-card">
      <video controls src="w5.mp4"></video>
      <div class="workout-info">
        <h3>Lat Pulldown</h3>
        <p class="muscle-group">Target: Lats (Back)</p>
        <p>Pull the bar down to your chest to activate lats effectively. Don't swing the body.</p>
      </div>
    </div>

    <div class="workout-card">
      <video controls src="w6.mp4"></video>
      <div class="workout-info">
        <h3>Squats</h3>
        <p class="muscle-group">Target: Legs (Quads)</p>
      </div>
    </div>

  </div>

</body>
</html>
