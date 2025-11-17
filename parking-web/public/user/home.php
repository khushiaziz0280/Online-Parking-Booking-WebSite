<?php
require_once __DIR__ . '/../../app/config.php';
require_once __DIR__ . '/../../app/user_auth.php';
require_once __DIR__ . '/../../app/db.php';
require_once __DIR__ . '/../../app/helpers.php';

require_user();
$cn = db_link();

$entry = trim($_GET['entry'] ?? '');
$exit = trim($_GET['exit'] ?? '');
$errorMsg = '';
$slots = [];

if ($entry !== '' && $exit !== '') {
    if (strtotime($exit) <= strtotime($entry)) {
        $errorMsg = 'End time must be after start time.';
    }
}

if (!$errorMsg) {
    if ($entry !== '' && $exit !== '') {
        $sql = "
            SELECT s.SlotID, s.Location, s.SlotNumber, s.RatePerHour, s.ExtraCharge,
                EXISTS(
                    SELECT 1 FROM booking_table b
                    WHERE b.SlotID = s.SlotID
                      AND b.P_Status IN ('Pending','Confirmed')
                      AND NOT (b.EndTime <= ? OR b.StartTime >= ?)
                ) AS IsOccupied
            FROM parking_slot s
            ORDER BY s.Location, s.SlotNumber
        ";
        $stmt = mysqli_prepare($cn, $sql);
        mysqli_stmt_bind_param($stmt, "ss", $entry, $exit);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $slots = mysqli_fetch_all($res, MYSQLI_ASSOC);
        mysqli_stmt_close($stmt);
    } else {
        $res = mysqli_query($cn, "SELECT SlotID, Location, SlotNumber, RatePerHour, ExtraCharge, 0 AS IsOccupied FROM parking_slot ORDER BY Location, SlotNumber");
        $slots = mysqli_fetch_all($res, MYSQLI_ASSOC);
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Smart Parking Home</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
  <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body {
      font-family: 'Inter', sans-serif;
      background: #1a1f2e;
      color: #e0e0e0;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      overflow-x: hidden;
    }
    a { text-decoration: none; color: inherit; }

    .layout { display: flex; flex: 1; }
    .sidebar {
      width: 260px;
      background: rgba(0, 0, 0, 0.5);
      backdrop-filter: blur(20px);
      border-right: 1px solid rgba(255,255,255,0.1);
      padding: 30px 20px;
      display: flex;
      flex-direction: column;
      transition: width 0.3s ease;
    }
    .sidebar:hover { width: 280px; }

    .brand { display: flex; align-items: center; gap: 12px; margin-bottom: 40px; }
    .brand img.logo {
      width: 50px; height: 50px;
      border-radius: 50%;
      object-fit: cover;
      border: 2px solid rgba(255,255,255,0.2);
      animation: spinLogo 8s linear infinite;
    }
    @keyframes spinLogo {
      0% { transform: rotate(0deg); }
      100% { transform: rotate(360deg); }
    }
    .brand h2 { font-size: 24px; font-weight: 700; color: #fff; }

    .nav { flex-grow: 1; }
    .nav a {
      display: block; padding: 12px 0; font-size: 16px;
      color: #bbb; position: relative; transition: color 0.3s, transform 0.3s;
    }
    .nav a::before {
      content: ''; position: absolute; left: 0; top: 50%; width: 4px; height: 0%;
      background: linear-gradient(180deg, #667eea, #764ba2);
      border-radius: 2px; transition: height 0.3s; transform: translateY(-50%);
    }
    .nav a:hover::before, .nav a.active::before { height: 100%; }
    .nav a:hover, .nav a.active { color: #fff; transform: translateX(8px); }

    .user-info {
      margin-top: auto; font-size: 14px; color: #ccc;
      padding-top: 20px; border-top: 1px solid rgba(255,255,255,0.2);
    }

    .main { flex: 1; padding: 30px; overflow-y: auto; position: relative; }

    .note {
      background: rgba(255, 255, 0, 0.1);
      border-left: 4px solid #ffeb3b;
      color: #ffeb3b;
      padding: 12px 18px;
      border-radius: 8px;
      margin-bottom: 20px;
      font-weight: 600;
      font-size: 15px;
    }

    .topbar { margin-bottom: 30px; }
    .search { display: flex; gap: 15px; flex-wrap: wrap; align-items: center; }
    .search input[type="datetime-local"] {
      padding: 12px; border: none; border-radius: 12px;
      background: rgba(255,255,255,0.1);
      color: #fff; outline: none;
    }
    .search .btn-small {
      padding: 12px 20px; font-size: 16px; border: none; border-radius: 12px;
      background: linear-gradient(135deg, #667eea, #764ba2);
      color: #fff; cursor: pointer; box-shadow: 0 8px 20px rgba(102,126,234,0.5);
    }
    .search .btn-small:hover { transform: scale(1.05); }

    .grid3 {
      display: grid; grid-template-columns: repeat(auto-fit, minmax(300px,1fr)); gap: 25px;
    }
    .widget {
      background: rgba(255, 255, 255, 0.05);
      border: 1px solid rgba(255,255,255,0.2);
      border-radius: 20px; padding: 25px; transition: transform 0.4s;
    }
    .widget:hover { transform: scale(1.03); }
    .widget h4 { font-size: 20px; font-weight: 600; margin-bottom: 12px; color: #fff; }
    .value { font-size: 32px; font-weight: 700; color: #fff; margin-bottom: 8px; }
    .muted { font-size: 14px; color: #aaa; }
    .status.ok { color: #4caf50; font-weight: bold; }
    .status.bad { color: #f44336; font-weight: bold; }

    .btn {
      width: 100%; margin-top: 20px; padding: 14px;
      font-size: 18px; font-weight: 600; border: none;
      border-radius: 14px;
      background: linear-gradient(135deg, #11998e, #38ef7d);
      color: #fff; cursor: pointer;
    }
    .btn:disabled { background: #555; cursor: not-allowed; }

    .error-msg {
      background: rgba(255, 0, 0, 0.2);
      color: #ffaaaa;
      padding: 16px; border-radius: 12px;
      margin-bottom: 25px; font-weight: 600; text-align: center;
    }

    @media(max-width: 768px) {
      .sidebar { width: 200px; }
      .search input[type="datetime-local"], .search .btn-small { width: 100%; }
      .grid3 { grid-template-columns: 1fr; }
    }
  </style>

  <script>
    function validateForm() {
      const entry = document.getElementById('entry').value;
      const exit = document.getElementById('exit').value;
      if (entry === '' || exit === '') {
        alert('Please fill both Entry and Exit date.');
        return false;
      }
      if (exit <= entry) {
        alert('Exit must be after Entry.');
        return false;
      }
      return true;
    }
  </script>
</head>
<body>
  <div class="layout">
    <aside class="sidebar">
      <div class="brand">
        <img src="logo.jpg" alt="Logo" class="logo">
        <h2>ParkExpert</h2>
      </div>
      <nav class="nav">
        <a class="active" href="home.php">Home</a>
        <a href="bookings.php">Your Bookings</a>
        <a href="history.php">Booking History</a>
        <a href="about.php">About Us</a>
        <a href="logout.php">Logout</a>
      </nav>
      <div class="user-info">
        User: <?= e($_SESSION['user']['name']) ?> (ID: <?= e($_SESSION['user']['id']) ?>)
      </div>
    </aside>

    <main class="main">
      <div class="note">⚠️Please search slots by entering Entry and Exit date first.</div>

      <div class="topbar">
        <form class="search" method="get" action="home.php" onsubmit="return validateForm()">
          <input type="datetime-local" id="entry" name="entry" value="<?= e($entry) ?>" required>
          <input type="datetime-local" id="exit" name="exit" value="<?= e($exit) ?>" required>
          <button class="btn-small" type="submit">Search</button>
        </form>
      </div>

      <div class="content">
        <?php if ($errorMsg): ?>
          <div class="error-msg"><?= e($errorMsg) ?></div>
        <?php endif; ?>
        <div class="grid3">
          <?php foreach ($slots as $s):
            $occupied = (int)$s['IsOccupied'] === 1;
            $disabled = ($entry === '' || $exit === '') ? 'disabled' : '';
          ?>
            <div class="widget">
              <h4><?= e($s['Location']) ?></h4>
              <div class="value">Slot <?= e($s['SlotNumber']) ?></div>
              <div class="muted">₹ <?= e(number_format((float)$s['RatePerHour'], 2)) ?>/hr • Extra ₹ <?= e((string)$s['ExtraCharge']) ?></div>
              <div class="muted" style="margin-top:12px;">
                Status: <span class="status <?= $occupied ? 'bad' : 'ok' ?>"><?= $occupied ? 'Not Available' : 'Available' ?></span>
              </div>
              <form method="get" action="book.php" style="margin-top:20px;">
                <input type="hidden" name="slot" value="<?= e((string)$s['SlotID']) ?>">
                <input type="hidden" name="startTime" value="<?= e($entry) ?>">
                <input type="hidden" name="endTime" value="<?= e($exit) ?>">
                <button class="btn" type="submit" <?= $occupied || $disabled ? 'disabled' : '' ?>>Book Now</button>
              </form>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </main>
  </div>
</body>
</html>
