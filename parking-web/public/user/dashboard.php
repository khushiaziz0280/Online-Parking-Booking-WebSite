<?php
require_once __DIR__ . '/../../app/config.php';
require_once __DIR__ . '/../../app/user_auth.php';
require_once __DIR__ . '/../../app/db.php';

require_user();
$cn = db_link();

$userID = $_SESSION['user']['id'];

$stats = [
    'total_bookings' => 0,
    'active_bookings' => 0,
    'completed_bookings' => 0,
    'pending_payments' => 0,
];

$stmt = $cn->prepare("SELECT COUNT(*) FROM booking_table WHERE UserID = ?");
$stmt->bind_param('i', $userID);
$stmt->execute();
$stmt->bind_result($stats['total_bookings']);
$stmt->fetch();
$stmt->close();

$stmt = $cn->prepare("SELECT COUNT(*) FROM booking_table WHERE UserID = ? AND P_Status IN ('Confirmed','Pending')");
$stmt->bind_param('i', $userID);
$stmt->execute();
$stmt->bind_result($stats['active_bookings']);
$stmt->fetch();
$stmt->close();

$stmt = $cn->prepare("SELECT COUNT(*) FROM booking_table WHERE UserID = ? AND P_Status = 'Completed'");
$stmt->bind_param('i', $userID);
$stmt->execute();
$stmt->bind_result($stats['completed_bookings']);
$stmt->fetch();
$stmt->close();

$stmt = $cn->prepare("SELECT COUNT(*) FROM payment_table p JOIN booking_table b ON p.BookingID = b.BookingID WHERE b.UserID = ? AND p.Status = 'Pending'");
$stmt->bind_param('i', $userID);
$stmt->execute();
$stmt->bind_result($stats['pending_payments']);
$stmt->fetch();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>User Dashboard — Smart Parking</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{
  font-family:'Inter',sans-serif;
  background:#0b0f22;
  color:#c0e7ff;
}
.top-nav{
  width:100%;height:60px;
  background:rgba(0,40,68,0.9);
  backdrop-filter:blur(10px);
  display:flex;align-items:center;justify-content:space-between;
  padding:0 30px;
  box-shadow:0 2px 15px rgba(0,255,247,0.15);
}
.logo{font-size:1.5rem;font-weight:700;color:#00e5ff;text-transform:uppercase;letter-spacing:1px;}
.nav-links{display:flex;gap:25px;}
.nav-links a{color:#c0e7ff;text-decoration:none;font-weight:600;padding-bottom:4px;transition:color 0.3s,border-bottom 0.3s;}
.nav-links a:hover{color:#00e5ff;border-bottom:2px solid #00e5ff;}

.main-content{padding:30px;max-width:1200px;margin:20px auto;}
.welcome{
  font-size:2.4rem;
  font-weight:700;
  background:linear-gradient(90deg,#00e5ff,#008cff);
  -webkit-background-clip:text;
  -webkit-text-fill-color:transparent;
  margin:20px 0 40px;
  text-align:center;
}

/* ===== Slider ===== */
.slider{
  position:relative;
  width:100%;
  max-width:1000px;
  height:300px;
  margin:0 auto 40px;
  overflow:hidden;
  border-radius:20px;
  box-shadow:0 0 25px rgba(0,255,247,0.3);
}
.slider img{
  width:100%;
  height:100%;
  object-fit:cover;
  display:none;
}
.slider img.active{
  display:block;
  animation:fade 1s ease-in-out;
}
@keyframes fade{
  from{opacity:0.3} to{opacity:1}
}

/* ===== Stats ===== */
.stats-grid{
  display:grid;
  grid-template-columns:repeat(auto-fit,minmax(250px,1fr));
  gap:30px;
}
.stat-card{
  background:rgba(255,255,255,0.03);
  backdrop-filter:blur(20px);
  border-radius:20px;
  padding:35px 25px;
  text-align:center;
  box-shadow:0 0 28px rgba(0,255,247,0.2);
  transition:transform 0.35s ease,box-shadow 0.35s ease;
}
.stat-card:hover{
  transform:translateY(-12px) scale(1.05);
  box-shadow:0 0 45px rgba(0,255,247,0.6);
}
.stat-value{
  font-size:3.5rem;
  font-weight:700;
  color:#00e5ff;
  margin-bottom:12px;
}
.stat-label{
  font-size:1.2rem;
  font-weight:600;
  color:#76c7ff;
}
@media(max-width:768px){
  .welcome{font-size:2rem;}
  .stat-value{font-size:2.8rem;}
}
</style>
</head>
<body>

<div class="top-nav">
  <div class="logo">Smart Parking</div>
  <div class="nav-links">
    <a href="home.php">Home</a>
    <a href="bookings.php">Bookings</a>
    <a href="history.php">History</a>
    <a href="logout.php">Logout</a>
  </div>
</div>

<div class="main-content">

  <!-- ===== Image Slider ===== -->
  <div class="slider" id="slider">
    <img src="../../assets/css/imgu2.jpg" alt="Parking 1" class="active">
    <img src="../../assets/css/imgu3.jpg" alt="Parking 2">
    <img src="../../assets/css/imgu1.jpg"  alt="Parking 3">
    <img src="../../assets/css/imgu5.jpg" alt="Parking 4">
  </div>

  <h1 class="welcome">Welcome, <?= htmlspecialchars($_SESSION['user']['name']) ?> 👋</h1>

  <div class="stats-grid">
    <div class="stat-card">
      <div class="stat-value"><?= $stats['total_bookings'] ?></div>
      <div class="stat-label">Total Bookings</div>
    </div>
    <div class="stat-card">
      <div class="stat-value"><?= $stats['active_bookings'] ?></div>
      <div class="stat-label">Active Bookings</div>
    </div>
    <div class="stat-card">
      <div class="stat-value"><?= $stats['completed_bookings'] ?></div>
      <div class="stat-label">Completed Bookings</div>
    </div>
    <div class="stat-card">
      <div class="stat-value"><?= $stats['pending_payments'] ?></div>
      <div class="stat-label">Pending Payments</div>
    </div>
  </div>

</div>

<script>
// Simple JS slider that changes image every 5 seconds
const slides = document.querySelectorAll('#slider img');
let index = 0;
setInterval(() => {
  slides[index].classList.remove('active');
  index = (index + 1) % slides.length;
  slides[index].classList.add('active');
}, 5000);
</script>

</body>
</html>
