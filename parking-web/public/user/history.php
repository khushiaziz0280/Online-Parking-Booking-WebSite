<?php
require_once __DIR__ . '/../../app/config.php';
require_once __DIR__ . '/../../app/user_auth.php';
require_once __DIR__ . '/../../app/db.php';
require_once __DIR__ . '/../../app/helpers.php';

require_user();
$cn = db_link();
$UserID = $_SESSION['user']['id'];

$sql = "SELECT bh.b_history_id, bh.User_Name, bh.Phone_No, bh.Vehicle_No, bh.StartTime, bh.EndTime, bh.SlotName, bh.Payment_Method, bh.Payment_Amount
        FROM booking_history bh WHERE bh.userId = ? ORDER BY bh.StartTime DESC";

$stmt = mysqli_prepare($cn, $sql);
mysqli_stmt_bind_param($stmt, "i", $UserID);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$history = mysqli_fetch_all($res, MYSQLI_ASSOC);
mysqli_stmt_close($stmt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Booking History</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet" />
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }
    body {
      background: linear-gradient(135deg, #0f2027, #203a43, #2c5364);
      color: #e0e0e0;
      font-family: 'Inter', sans-serif;
      min-height: 100vh;
    }
    .center {
      max-width: 1000px;
      margin: 60px auto;
      padding: 0 20px;
      position: relative;
    }
    h1 {
      font-size: 2.5rem;
      font-weight: 700;
      background: linear-gradient(90deg, #00fff7, #00aaff);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      margin-bottom: 30px;
      animation: fadeInSlide 1s ease forwards;
    }
    table {
      width: 100%;
      border-collapse: collapse;
      border-radius: 20px;
      overflow: hidden;
      background: rgba(255,255,255,0.05);
      backdrop-filter: blur(15px);
      -webkit-backdrop-filter: blur(15px);
      box-shadow: 0 8px 32px rgba(0,0,0,0.4);
      color: #e0f7ff;
      animation: fadeInUp 1s ease forwards;
    }
    th, td {
      padding: 14px 15px;
      text-align: center;
    }
    th {
      background: rgba(0, 31, 51, 0.8);
      color: #00fff7;
      font-weight: 600;
      text-transform: uppercase;
    }
    td {
      background: rgba(0, 40, 68, 0.5);
      transition: transform 0.3s, box-shadow 0.3s;
    }
    td:hover {
      transform: scale(1.02);
      box-shadow: 0 0 15px rgba(0,255,247,0.6);
    }
    a {
      color: #00ffd9;
      text-decoration: none;
      font-weight: 600;
      display: inline-block;
      margin-top: 25px;
      transition: color 0.3s;
    }
    a:hover {
      color: #00aaff;
    }

    .center::before, .center::after {
      content: '';
      position: fixed;
      width: 400px;
      height: 400px;
      border-radius: 50%;
      filter: blur(200px);
      pointer-events: none;
    }
    .center::before {
      background: radial-gradient(circle at top left, #667eea, transparent);
      top: -150px;
      left: -150px;
      animation: floatGlow1 15s infinite alternate ease-in-out;
    }
    .center::after {
      background: radial-gradient(circle at bottom right, #00fff7, transparent);
      bottom: -150px;
      right: -150px;
      animation: floatGlow2 18s infinite alternate ease-in-out;
    }
    @keyframes fadeInSlide {
      from { opacity:0; transform: translateY(-20px); }
      to { opacity:1; transform: translateY(0); }
    }
    @keyframes fadeInUp {
      from { opacity:0; transform: translateY(20px); }
      to { opacity:1; transform: translateY(0); }
    }
    @keyframes floatGlow1 {
      from { transform: translate(0,0); }
      to { transform: translate(30px, 30px); }
    }
    @keyframes floatGlow2 {
      from { transform: translate(0,0); }
      to { transform: translate(-30px, -30px); }
    }
    @media(max-width: 768px) {
      th, td {
        font-size: 0.9rem;
        padding: 10px 8px;
      }
    }
  </style>
</head>
<body>
  <div class="center">
    <h1>Booking History</h1>

    <?php if (!$history): ?>
      <p>No past bookings found.</p>
    <?php else: ?>
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>User</th>
            <th>Phone</th>
            <th>Vehicle</th>
            <th>Start</th>
            <th>End</th>
            <th>Slot</th>
            <th>Method</th>
            <th>Paid</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($history as $h): ?>
          <tr>
            <td><?= htmlspecialchars($h['b_history_id']) ?></td>
            <td><?= htmlspecialchars($h['User_Name']) ?></td>
            <td><?= htmlspecialchars($h['Phone_No']) ?></td>
            <td><?= htmlspecialchars($h['Vehicle_No']) ?></td>
            <td><?= htmlspecialchars($h['StartTime']) ?></td>
            <td><?= htmlspecialchars($h['EndTime']) ?></td>
            <td><?= htmlspecialchars($h['SlotName']) ?></td>
            <td><?= htmlspecialchars($h['Payment_Method']) ?></td>
            <td>₹ <?= number_format($h['Payment_Amount'], 2) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>

    <a href="home.php">← Back to Home</a>
  </div>
</body>
</html>
