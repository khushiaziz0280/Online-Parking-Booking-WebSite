<?php
require_once __DIR__ . '/../../app/config.php';
require_once __DIR__ . '/../../app/auth.php';
require_once __DIR__ . '/../../app/helpers.php';
require_once __DIR__ . '/../../app/db.php';
require_admin();

$cn = db_link();

// KPIs
$kpis = [
  'total'      => 0,
  'completed'  => 0,
  'cancelled'  => 0,
  'earnings'   => 0.0,
  'paid'       => 0.0,
  'pendingPay' => 0.0,
];

$res = mysqli_query($cn, "SELECT COUNT(*) c FROM booking_table");
$kpis['total'] = (int)mysqli_fetch_assoc($res)['c'];

$res = mysqli_query($cn, "SELECT COUNT(*) c FROM booking_table WHERE P_Status='Completed'");
$kpis['completed'] = (int)mysqli_fetch_assoc($res)['c'];

$res = mysqli_query($cn, "SELECT COUNT(*) c FROM booking_table WHERE P_Status='Cancelled'");
$kpis['cancelled'] = (int)mysqli_fetch_assoc($res)['c'];

$res = mysqli_query($cn, "SELECT COALESCE(SUM(Amount),0) amt FROM payment_table WHERE Status='Success'");
$kpis['earnings'] = (float)mysqli_fetch_assoc($res)['amt'];

$res = mysqli_query($cn, "SELECT COALESCE(SUM(Amount),0) amt FROM payment_table WHERE Status='Success'");
$kpis['paid'] = (float)mysqli_fetch_assoc($res)['amt'];

$res = mysqli_query($cn, "SELECT COALESCE(SUM(Amount),0) amt FROM payment_table WHERE Status='Pending'");
$kpis['pendingPay'] = (float)mysqli_fetch_assoc($res)['amt'];

// Status breakdown
$break = ['Pending'=>0,'Confirmed'=>0,'Cancelled'=>0,'Completed'=>0];
$res = mysqli_query($cn, "SELECT P_Status, COUNT(*) c FROM booking_table GROUP BY P_Status");
while ($r = mysqli_fetch_assoc($res)) {
  $break[$r['P_Status']] = (int)$r['c'];
}

// Daily earnings last 7 and last 30
$daily7 = []; $daily30 = [];
$r = mysqli_query($cn, "SELECT DATE(PaymentTime) d, SUM(Amount) total FROM payment_table WHERE Status='Success' GROUP BY DATE(PaymentTime) ORDER BY d DESC LIMIT 7");
if ($r) $daily7 = mysqli_fetch_all($r, MYSQLI_ASSOC);

$r = mysqli_query($cn, "SELECT DATE(PaymentTime) d, SUM(Amount) total FROM payment_table WHERE Status='Success' GROUP BY DATE(PaymentTime) ORDER BY d DESC LIMIT 30");
if ($r) $daily30 = mysqli_fetch_all($r, MYSQLI_ASSOC);

// Top locations/slots by bookings
$topLocations = [];
$r = mysqli_query($cn, "SELECT ps.Location, COUNT(*) cnt FROM booking_table b JOIN parking_slot ps ON ps.SlotID=b.SlotID GROUP BY ps.Location ORDER BY cnt DESC LIMIT 5");
if ($r) $topLocations = mysqli_fetch_all($r, MYSQLI_ASSOC);

$topSlots = [];
$r = mysqli_query($cn, "SELECT ps.Location, ps.SlotNumber, COUNT(*) cnt FROM booking_table b JOIN parking_slot ps ON ps.SlotID=b.SlotID GROUP BY ps.Location, ps.SlotNumber ORDER BY cnt DESC LIMIT 5");
if ($r) $topSlots = mysqli_fetch_all($r, MYSQLI_ASSOC);

// Top users by bookings
$topUsers = [];
$r = mysqli_query($cn, "SELECT COALESCE(b.UserName, u.Name) UName, COUNT(*) cnt FROM booking_table b LEFT JOIN user_table u ON u.UserID=b.UserID GROUP BY COALESCE(b.UserName, u.Name) ORDER BY cnt DESC LIMIT 5");
if ($r) $topUsers = mysqli_fetch_all($r, MYSQLI_ASSOC);

// No-show rate
$noShow = ['count'=>0,'rate'=>0.0];
$r = mysqli_query($cn, "SELECT COUNT(*) c FROM booking_table WHERE P_Status='Cancelled' AND NOW() > (StartTime + INTERVAL 15 MINUTE)");
$noShow['count'] = (int)mysqli_fetch_assoc($r)['c'];
$noShow['rate'] = $kpis['total'] > 0 ? round($noShow['count'] * 100 / $kpis['total'], 2) : 0.0;

// Occupancy insights
$occToday = [];
$r = mysqli_query($cn, "
  SELECT ps.Location, ps.SlotNumber,
         SUM(CASE WHEN b.P_Status IN ('Pending','Confirmed') AND DATE(b.StartTime)=CURRENT_DATE() THEN 1 ELSE 0 END) AS today_cnt,
         SUM(CASE WHEN b.P_Status IN ('Pending','Confirmed') AND DATE(b.StartTime)=CURRENT_DATE()+INTERVAL 1 DAY THEN 1 ELSE 0 END) AS tomorrow_cnt
  FROM parking_slot ps
  LEFT JOIN booking_table b ON b.SlotID=ps.SlotID
  GROUP BY ps.Location, ps.SlotNumber
  ORDER BY today_cnt DESC, tomorrow_cnt DESC
  LIMIT 8
");
if ($r) $occToday = mysqli_fetch_all($r, MYSQLI_ASSOC);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Reports • Smart Parking</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    body{font-family:"Segoe UI",Roboto,sans-serif;background:#121212;margin:0;color:#e0e0e0}
    .layout{display:flex;min-height:100vh}
    /* Sidebar */
    .sidebar{width:240px;background:linear-gradient(180deg,#000,#1a1a1a);color:#fff;padding:20px 0;box-shadow:4px 0 20px rgba(0,0,0,0.6);display:flex;flex-direction:column}
    .sidebar .brand{text-align:center;margin-bottom:40px}
    .sidebar .brand .logo{width:60px;height:60px;margin:0 auto 10px;border-radius:50%;background:linear-gradient(135deg,#d4af37,#8a6d1d);box-shadow:0 0 12px rgba(212,175,55,0.7)}
    .sidebar h2{font-size:1.3rem;letter-spacing:1px;color:#d4af37}
    .sidebar .nav{display:flex;flex-direction:column}
    .sidebar .nav a{padding:12px 30px;color:#aaa;text-decoration:none;transition:0.3s}
    .sidebar .nav a:hover,.sidebar .nav a.active{background:linear-gradient(90deg,#2a2a2a,#000);border-left:4px solid #d4af37;color:#fff}
    /* Main */
    .main{flex:1;display:flex;flex-direction:column}
    .topbar{display:flex;justify-content:space-between;align-items:center;background:#1a1a1a;padding:12px 20px;box-shadow:0 2px 10px rgba(0,0,0,0.7);position:sticky;top:0;z-index:99}
    .topbar input,.topbar select{padding:8px 10px;border:1px solid #333;border-radius:6px;background:#111;color:#ccc}
    .topbar .user .avatar{width:40px;height:40px;border-radius:50%;background:#d4af37 url('https://i.pravatar.cc/100') center/cover no-repeat;box-shadow:0 0 8px rgba(212,175,55,0.6)}
    /* Content */
    .content{padding:20px}
    .grid{display:grid;grid-template-columns:repeat(12,1fr);gap:20px}
    .kpi{grid-column:span 3;background:rgba(30,30,30,0.95);border-radius:14px;padding:20px;box-shadow:0 4px 20px rgba(0,0,0,0.6);border:1px solid rgba(212,175,55,0.3)}
    .kpi .muted-sm{color:#aaa;font-size:12px}
    .kpi .value{font-size:20px;font-weight:600;color:#d4af37;margin-top:6px}
    @media(max-width:1000px){.kpi{grid-column:span 12}}
    .widget{background:rgba(30,30,30,0.95);padding:18px;border-radius:14px;box-shadow:0 4px 20px rgba(0,0,0,0.6);border:1px solid rgba(212,175,55,0.25)}
    .widget h4{margin:0 0 12px;font-size:16px;color:#d4af37}
    .list{display:grid;gap:8px}
    .row{display:flex;justify-content:space-between;font-size:14px}
    .row span:last-child{font-weight:600;color:#d4af37}
    .muted-sm{color:#888;font-size:12px}
    table{width:100%;border-collapse:collapse;margin-top:10px}
    th,td{padding:10px 12px;border-bottom:1px solid #333;text-align:left;font-size:14px}
    th{color:#d4af37;text-transform:uppercase;font-size:13px;letter-spacing:0.5px}
    tr:hover td{background:rgba(212,175,55,.08)}
  </style>
</head>
<body>
  <div class="layout">
    <aside class="sidebar">
      <div class="brand"><img src="logo.jpg" alt="Logo" class="logo"><h2>ParkExpert</h2></div>
      <nav class="nav">
        <a href="dashboard.php">Dashboard</a>
        <a href="slots.php">Slots</a>
        <a href="bookings.php">Bookings</a>
        <a href="users.php">Users</a>
        <a href="payments.php">Payments</a>
        <a href="history.php">History</a>
        <a class="active" href="report.php">Reports</a>
        <a href="logout.php">Logout</a>
      </nav>
    </aside>

    <main class="main">
      <div class="topbar">
        <div style="color:#d4af37;font-weight:600">Reports & Insights</div>
      </div>

      <div class="content">
        <div class="grid">
          <div class="kpi"><div class="muted-sm">Total Bookings</div><div class="value"><?= e((string)$kpis['total']) ?></div></div>
          <div class="kpi"><div class="muted-sm">Completed</div><div class="value"><?= e((string)$kpis['completed']) ?></div></div>
          <div class="kpi"><div class="muted-sm">Cancelled</div><div class="value"><?= e((string)$kpis['cancelled']) ?></div></div>
          <div class="kpi"><div class="muted-sm">Total Earnings</div><div class="value">₹ <?= e(number_format($kpis['earnings'], 2)) ?></div><div class="muted-sm">Paid ₹ <?= e(number_format($kpis['paid'],2)) ?> • Pending ₹ <?= e(number_format($kpis['pendingPay'],2)) ?></div></div>

          <div class="widget" style="grid-column:span 6">
            <h4>Status Breakdown</h4>
            <div class="list">
              <div class="row"><span>Pending</span><span><?= e((string)$break['Pending']) ?></span></div>
              <div class="row"><span>Confirmed</span><span><?= e((string)$break['Confirmed']) ?></span></div>
              <div class="row"><span>Cancelled</span><span><?= e((string)$break['Cancelled']) ?></span></div>
              <div class="row"><span>Completed</span><span><?= e((string)$break['Completed']) ?></span></div>
            </div>
          </div>

          <div class="widget" style="grid-column:span 6">
            <h4>No-show Rate</h4>
            <div class="list">
              <div class="row"><span>No-show count</span><span><?= e((string)$noShow['count']) ?></span></div>
              <div class="row"><span>No-show rate</span><span><?= e(number_format($noShow['rate'],2)) ?>%</span></div>
            </div>
          </div>

          <div class="widget" style="grid-column:span 6">
            <h4>Daily Earnings (7 days)</h4>
            <div class="list">
              <?php if(!$daily7): ?><div class="muted-sm">No data.</div>
              <?php else: foreach($daily7 as $d): ?><div class="row"><span><?= e($d['d']) ?></span><span>₹ <?= e(number_format((float)$d['total'],2)) ?></span></div><?php endforeach; endif; ?>
            </div>
          </div>

          <div class="widget" style="grid-column:span 6">
            <h4>Daily Earnings (30 days)</h4>
            <div class="list">
              <?php if(!$daily30): ?><div class="muted-sm">No data.</div>
              <?php else: foreach($daily30 as $d): ?><div class="row"><span><?= e($d['d']) ?></span><span>₹ <?= e(number_format((float)$d['total'],2)) ?></span></div><?php endforeach; endif; ?>
            </div>
          </div>

          <div class="widget" style="grid-column:span 6">
            <h4>Top Locations</h4>
            <div class="list">
              <?php if(!$topLocations): ?><div class="muted-sm">No data.</div>
              <?php else: foreach($topLocations as $t): ?><div class="row"><span><?= e($t['Location']) ?></span><span><?= e((string)$t['cnt']) ?></span></div><?php endforeach; endif; ?>
            </div>
          </div>

          <div class="widget" style="grid-column:span 6">
            <h4>Top Slots</h4>
            <div class="list">
              <?php if(!$topSlots): ?><div class="muted-sm">No data.</div>
              <?php else: foreach($topSlots as $t): ?><div class="row"><span><?= e($t['Location'].' • '.$t['SlotNumber']) ?></span><span><?= e((string)$t['cnt']) ?></span></div><?php endforeach; endif; ?>
            </div>
          </div>

          <div class="widget" style="grid-column:span 12">
            <h4>Top Users</h4>
            <div class="list">
              <?php if(!$topUsers): ?><div class="muted-sm">No data.</div>
              <?php else: foreach($topUsers as $t): ?><div class="row"><span><?= e($t['UName'] ?? '—') ?></span><span><?= e((string)$t['cnt']) ?></span></div><?php endforeach; endif; ?>
            </div>
          </div>

          <div class="widget" style="grid-column:span 12">
            <h4>Occupancy Insights</h4>
            <div class="table">
              <table>
                <thead><tr><th>Slot</th><th>Today</th><th>Tomorrow</th></tr></thead>
                <tbody>
                  <?php if(!$occToday): ?><tr><td colspan="3" style="text-align:center;color:#777">No data.</td></tr>
                  <?php else: foreach($occToday as $o): ?>
                    <tr>
                      <td><?= e($o['Location'].' • '.$o['SlotNumber']) ?></td>
                      <td><?= e((string)$o['today_cnt']) ?></td>
                      <td><?= e((string)$o['tomorrow_cnt']) ?></td>
                    </tr>
                  <?php endforeach; endif; ?>
                </tbody>
              </table>
            </div>
          </div>

        </div>
      </div>
    </main>
  </div>
</body>
</html>
