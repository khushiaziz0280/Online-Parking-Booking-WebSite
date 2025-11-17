<?php
require_once __DIR__ . '/../../app/config.php';
require_once __DIR__ . '/../../app/manager_auth.php';
require_once __DIR__ . '/../../app/helpers.php';
require_once __DIR__ . '/../../app/db.php';
require_manager();
$cn = db_link();

// KPIs per day windows
$kpis = [
  'today_complete' => 0,
  'today_cancel'   => 0,
  'today_extend'   => 0,
  'week_complete'  => 0,
  'week_cancel'    => 0,
  'week_extend'    => 0,
];

// Today Completed
$r = mysqli_query($cn, "SELECT COUNT(*) c FROM booking_table WHERE P_Status='Completed' AND DATE(EndTime)=CURRENT_DATE()");
$kpis['today_complete'] = (int)mysqli_fetch_assoc($r)['c'];

// Today Cancelled
$r = mysqli_query($cn, "SELECT COUNT(*) c FROM booking_table WHERE P_Status='Cancelled' AND DATE(StartTime)=CURRENT_DATE()");
$kpis['today_cancel'] = (int)mysqli_fetch_assoc($r)['c'];

// Today Extension
$r = mysqli_query($cn, "SELECT COUNT(*) c FROM payment_table WHERE DATE(PaymentTime)=CURRENT_DATE() AND ExtraCharge>0");
$kpis['today_extend'] = (int)mysqli_fetch_assoc($r)['c'];

// Week Completed
$r = mysqli_query($cn, "SELECT COUNT(*) c FROM booking_table WHERE P_Status='Completed' AND EndTime >= (CURRENT_DATE() - INTERVAL 7 DAY)");
$kpis['week_complete'] = (int)mysqli_fetch_assoc($r)['c'];

// Week Cancelled
$r = mysqli_query($cn, "SELECT COUNT(*) c FROM booking_table WHERE P_Status='Cancelled' AND StartTime >= (CURRENT_DATE() - INTERVAL 7 DAY)");
$kpis['week_cancel'] = (int)mysqli_fetch_assoc($r)['c'];

// Week Extension
$r = mysqli_query($cn, "SELECT COUNT(*) c FROM payment_table WHERE PaymentTime >= (CURRENT_DATE() - INTERVAL 7 DAY) AND ExtraCharge>0");
$kpis['week_extend'] = (int)mysqli_fetch_assoc($r)['c'];

// Recent Completed
$recentCompleted = [];
$r = mysqli_query($cn, "
  SELECT b.BookingID, b.UserName, b.VehicleNo, COALESCE(b.SlotName, ps.SlotNumber) SlotName, b.EndTime
  FROM booking_table b LEFT JOIN parking_slot ps ON ps.SlotID=b.SlotID
  WHERE b.P_Status='Completed' ORDER BY b.EndTime DESC LIMIT 20
");
if ($r) $recentCompleted = mysqli_fetch_all($r, MYSQLI_ASSOC);

// Recent Cancelled
$recentCancelled = [];
$r = mysqli_query($cn, "
  SELECT b.BookingID, b.UserName, b.VehicleNo, COALESCE(b.SlotName, ps.SlotNumber) SlotName, b.StartTime
  FROM booking_table b LEFT JOIN parking_slot ps ON ps.SlotID=b.SlotID
  WHERE b.P_Status='Cancelled' ORDER BY b.StartTime DESC LIMIT 20
");
if ($r) $recentCancelled = mysqli_fetch_all($r, MYSQLI_ASSOC);

// Recent Extensions
$recentExt = [];
$r = mysqli_query($cn, "
  SELECT p.BookingID, p.Amount, p.PaymentTime
  FROM payment_table p
  WHERE p.ExtraCharge>0
  ORDER BY p.PaymentTime DESC
  LIMIT 20
");
if ($r) $recentExt = mysqli_fetch_all($r, MYSQLI_ASSOC);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Manager • Reports</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <style>
  :root{
    --emerald:#00c16a;
    --dark:#0d0f0e;
    --sidebar-start:#0f1a13;
    --sidebar-end:#16241b;
    --card-bg:#1b1f1c;
    --text:#e0e0e0;
    --muted:#9ba09d;
    --border:#243028;
  }
  body{margin:0;background:var(--dark);color:var(--text);font-family:'Segoe UI',Roboto,Arial,sans-serif;display:flex;min-height:100vh;}
  .layout{display:flex;width:100%}
  .sidebar{width:240px;background:linear-gradient(180deg,var(--sidebar-start),var(--sidebar-end));padding:20px 0;box-shadow:2px 0 6px rgba(0,0,0,0.4);}
  .brand{text-align:center;margin-bottom:20px;}
  .brand h2{color:var(--emerald);margin:0;}
  .nav{display:flex;flex-direction:column;}
  .nav a{color:var(--text);text-decoration:none;padding:12px 20px;border-radius:8px;margin:4px 10px;transition:background .2s;}
  .nav a:hover{background:rgba(0,193,106,0.15);}
  .nav a.active{background:var(--emerald);color:#000;font-weight:600;}
  .main{flex:1;display:flex;flex-direction:column;}
  .topbar{background:#131715;padding:12px 20px;display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid var(--border);}
  .search input{padding:8px 12px;border-radius:6px;border:1px solid var(--border);background:var(--card-bg);color:var(--text);}
  .content{padding:20px;}
  .grid{display:grid;grid-template-columns:repeat(12,1fr);gap:20px;}
  .kpi{grid-column:span 4;padding:18px;border-radius:14px;background:var(--card-bg);border:1px solid var(--border);}
  .kpi .muted{color:var(--muted);font-size:14px;margin-bottom:6px;}
  .kpi .value{font-size:22px;font-weight:bold;color:var(--emerald);}
  .widget{background:var(--card-bg);padding:16px;border-radius:14px;border:1px solid var(--border);}
  .widget h4{margin-top:0;color:var(--emerald);}
  .table table{width:100%;border-collapse:collapse;background:var(--card-bg);border:1px solid var(--border);}
  .table th,.table td{padding:12px 10px;border-bottom:1px solid var(--border);text-align:left;}
  .table th{background:#151b17;color:var(--emerald);}
  .table tr:hover td{background:rgba(0,193,106,0.05);}
  @media(max-width:768px){.sidebar{width:200px;}.grid{grid-template-columns:repeat(6,1fr);} }
  </style>
</head>
<body>
  <div class="layout">
    <aside class="sidebar">
      <div class="brand"><h2>ParkExpert</h2></div>
      <nav class="nav">
        <a href="dashboard.php">Dashboard</a>
        <a href="confirm_window.php">Confirm Window</a>
        <a href="cancel_window.php">Cancel (No-Show)</a>
        <a href="extend_window.php">Extend/Overstay</a>
        <a href="complete_window.php">Complete Window</a>
        <a href="bookings.php">All Bookings</a>
        <a class="active" href="report.php">Reports</a>
        <a href="logout.php">Logout</a>
      </nav>
    </aside>

    <main class="main">
      <div class="topbar">
        <div class="search"><input type="text" placeholder="Reports..." disabled></div>
        <div class="user"></div>
      </div>

      <div class="content">
        <div class="grid">
          <div class="kpi"><div class="muted">Today Completed</div><div class="value"><?= e((string)$kpis['today_complete']) ?></div></div>
          <div class="kpi"><div class="muted">Today Cancelled</div><div class="value"><?= e((string)$kpis['today_cancel']) ?></div></div>
          <div class="kpi"><div class="muted">Today Extensions</div><div class="value"><?= e((string)$kpis['today_extend']) ?></div></div>
          <div class="kpi"><div class="muted">7-day Completed</div><div class="value"><?= e((string)$kpis['week_complete']) ?></div></div>
          <div class="kpi"><div class="muted">7-day Cancelled</div><div class="value"><?= e((string)$kpis['week_cancel']) ?></div></div>
          <div class="kpi"><div class="muted">7-day Extensions</div><div class="value"><?= e((string)$kpis['week_extend']) ?></div></div>

          <div class="widget" style="grid-column: span 12">
            <h4>Recent Completed</h4>
            <div class="table">
              <table><thead><tr><th>Booking</th><th>User</th><th>Vehicle</th><th>Slot</th><th>End</th></tr></thead><tbody>
              <?php if(!$recentCompleted): ?>
                <tr><td colspan="5" style="text-align:center; color:var(--muted)">No data.</td></tr>
              <?php else: foreach($recentCompleted as $r): ?>
                <tr><td>#<?= e((string)$r['BookingID']) ?></td><td><?= e($r['UserName'] ?? '—') ?></td><td><?= e($r['VehicleNo'] ?? '—') ?></td><td><?= e($r['SlotName'] ?? '—') ?></td><td><?= e($r['EndTime']) ?></td></tr>
              <?php endforeach; endif; ?>
              </tbody></table>
            </div>
          </div>

          <div class="widget" style="grid-column: span 12">
            <h4>Recent Cancelled</h4>
            <div class="table">
              <table><thead><tr><th>Booking</th><th>User</th><th>Vehicle</th><th>Slot</th><th>Start</th></tr></thead><tbody>
              <?php if(!$recentCancelled): ?>
                <tr><td colspan="5" style="text-align:center; color:var(--muted)">No data.</td></tr>
              <?php else: foreach($recentCancelled as $r): ?>
                <tr><td>#<?= e((string)$r['BookingID']) ?></td><td><?= e($r['UserName'] ?? '—') ?></td><td><?= e($r['VehicleNo'] ?? '—') ?></td><td><?= e($r['SlotName'] ?? '—') ?></td><td><?= e($r['StartTime']) ?></td></tr>
              <?php endforeach; endif; ?>
              </tbody></table>
            </div>
          </div>

          <div class="widget" style="grid-column: span 12">
            <h4>Recent Extensions</h4>
            <div class="table">
              <table><thead><tr><th>Booking</th><th>Extra Amount</th><th>Time</th></tr></thead><tbody>
              <?php if(!$recentExt): ?>
                <tr><td colspan="3" style="text-align:center; color:var(--muted)">No data.</td></tr>
              <?php else: foreach($recentExt as $r): ?>
                <tr><td>#<?= e((string)$r['BookingID']) ?></td><td>₹ <?= e(number_format((float)$r['Amount'],2)) ?></td><td><?= e($r['PaymentTime']) ?></td></tr>
              <?php endforeach; endif; ?>
              </tbody></table>
            </div>
          </div>

        </div>
      </div>
    </main>
  </div>
</body>
</html>
