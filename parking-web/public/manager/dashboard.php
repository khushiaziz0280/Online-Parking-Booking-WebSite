<?php
require_once __DIR__ . '/../../app/config.php';
require_once __DIR__ . '/../../app/manager_auth.php';
require_once __DIR__ . '/../../app/helpers.php';
require_once __DIR__ . '/../../app/db.php';
require_manager();
$cn = db_link();

// KPI counts by operational windows
$q1 = mysqli_query($cn,"
  SELECT COUNT(*) c FROM booking_table b
  WHERE b.P_Status='Pending'
    AND NOW() BETWEEN (b.StartTime - INTERVAL 5 MINUTE) AND (b.StartTime + INTERVAL 15 MINUTE)
");
$kConfirm = (int)mysqli_fetch_assoc($q1)['c'];

$q2 = mysqli_query($cn,"
  SELECT COUNT(*) c FROM booking_table b
  WHERE b.P_Status IN ('Pending','Confirmed')
    AND NOW() > (b.StartTime + INTERVAL 15 MINUTE)
");
$kCancel = (int)mysqli_fetch_assoc($q2)['c'];

$q3 = mysqli_query($cn,"
  SELECT COUNT(*) c FROM booking_table b
  WHERE b.P_Status='Confirmed'
    AND NOW() > (b.EndTime + INTERVAL 10 MINUTE)
");
$kExtend = (int)mysqli_fetch_assoc($q3)['c'];

$q4 = mysqli_query($cn,"
  SELECT COUNT(*) c FROM booking_table b
  WHERE b.P_Status='Confirmed'
    AND NOW() BETWEEN (b.EndTime - INTERVAL 5 MINUTE) AND (b.EndTime + INTERVAL 10 MINUTE)
");
$kComplete = (int)mysqli_fetch_assoc($q4)['c'];

$q5 = mysqli_query($cn,"
  SELECT COUNT(*) c FROM booking_table b
  WHERE b.P_Status IN ('Pending','Confirmed')
    AND (
      (NOW() BETWEEN (b.StartTime - INTERVAL 5 MINUTE) AND (b.StartTime + INTERVAL 15 MINUTE))
      OR
      (NOW() BETWEEN (b.EndTime - INTERVAL 5 MINUTE) AND (b.EndTime + INTERVAL 10 MINUTE))
    )
");
$kNear = (int)mysqli_fetch_assoc($q5)['c'];

$today = [];
$r = mysqli_query($cn,"
  SELECT b.BookingID, b.VehicleNo, b.UserName, b.PhoneNo, b.SlotName, b.StartTime, b.EndTime, b.P_Status, b.OTP,
         ps.Location, ps.SlotNumber
  FROM booking_table b
  LEFT JOIN parking_slot ps ON ps.SlotID=b.SlotID
  WHERE DATE(b.StartTime)=CURRENT_DATE()
  ORDER BY b.StartTime ASC
  LIMIT 100
");
if ($r) $today = mysqli_fetch_all($r, MYSQLI_ASSOC);

$upcoming = [];
$r = mysqli_query($cn,"
  SELECT b.BookingID, b.VehicleNo, b.UserName, b.PhoneNo, b.SlotName, b.StartTime, b.EndTime, b.P_Status, b.OTP,
         ps.Location, ps.SlotNumber
  FROM booking_table b
  LEFT JOIN parking_slot ps ON ps.SlotID=b.SlotID
  WHERE b.P_Status IN ('Pending','Confirmed')
    AND b.StartTime BETWEEN NOW() AND (NOW() + INTERVAL 2 HOUR)
  ORDER BY b.StartTime ASC
  LIMIT 50
");
if ($r) $upcoming = mysqli_fetch_all($r, MYSQLI_ASSOC);

function slot_label(array $b): string {
  return $b['SlotName'] ?: (($b['Location'] ?? '') . ' • ' . ($b['SlotNumber'] ?? ''));
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Manager • Dashboard</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<!-- Theme Styles -->
<style>
:root{
  --emerald:#00c16a;
  --sidebar-start:#0f1a13;
  --sidebar-end:#16241b;
  --card-bg:#1b1f1c;
  --text-light:#e0e0e0;
  --muted:#9ba09d;
}
body{
  margin:0;
  background:#0c0f0d;
  color:var(--text-light);
  font-family:"Segoe UI",Roboto,Helvetica,Arial,sans-serif;
}
.layout{
  display:flex;
  min-height:100vh;
}

/* ===== Sidebar ===== */
.sidebar{
  width:220px;
  flex-shrink:0;
  background:linear-gradient(180deg,var(--sidebar-start),var(--sidebar-end));
  display:flex;
  flex-direction:column;
  padding-top:20px;
  border-right:1px solid rgba(0,193,106,0.15);
}
.sidebar .brand{
  text-align:center;
  margin-bottom:30px;
}
.sidebar .brand h2{
  color:var(--emerald);
  margin:0;
}
.nav{
  display:flex;
  flex-direction:column;
  padding:0 14px;
}
.nav a{
  display:block;
  width:100%;
  padding:10px 14px;
  color:var(--text-light);
  text-decoration:none;
  border-radius:6px;
  margin-bottom:6px;
  white-space:normal; /* allow text to wrap if needed */
  box-sizing:border-box;
  transition:background .2s,color .2s;
}
.nav a:hover,
.nav a.active{
  background:rgba(0,193,106,0.15);
  color:var(--emerald);
}

/* ===== Main ===== */
.main{
  flex:1;
  display:flex;
  flex-direction:column;
}
.topbar{
  display:flex;
  justify-content:space-between;
  align-items:center;
  padding:14px 20px;
  background:#121512;
  border-bottom:1px solid rgba(0,193,106,0.12);
}
.topbar .search input{
  background:#1b1f1c;
  border:1px solid #273255;
  border-radius:8px;
  padding:6px 10px;
  color:var(--text-light);
}
.content{
  padding:20px;
}
.grid{
  display:grid;
  grid-template-columns:repeat(12,1fr);
  gap:18px;
}
.action-card{
  grid-column:span 2;
  padding:18px;
  border-radius:14px;
  background:var(--card-bg);
  border:1px solid rgba(148,163,184,.14);
  box-shadow:0 0 10px rgba(0,193,106,0.08);
  display:flex;
  flex-direction:column;
  gap:8px;
}
.muted{color:var(--muted);}
.value{font-size:1.8rem;font-weight:600;color:var(--emerald);}
.btn-wide{
  padding:10px 12px;
  border-radius:10px;
  border:1px solid #273255;
  background:#0b1220;
  color:var(--text-light);
  text-align:center;
  text-decoration:none;
}
.btn-small{
  padding:6px 10px;
  border-radius:8px;
  border:1px solid #273255;
  background:#0b1220;
  color:var(--text-light);
  text-decoration:none;
  font-size:0.85rem;
}
.table table{
  width:100%;
  border-collapse:collapse;
  font-size:0.9rem;
}
.table th,.table td{
  padding:8px 10px;
  border-bottom:1px solid rgba(255,255,255,0.08);
}
.table th{
  text-align:left;
  color:var(--emerald);
}
@media (max-width:1000px){.action-card{grid-column:span 6}}
@media (max-width:700px){.action-card{grid-column:span 12}}
</style>
</head>
<body>
<div class="layout">
  <aside class="sidebar">
    <div class="brand"><h2>ParkExpert</h2></div>
    <nav class="nav">
      <a class="active" href="dashboard.php">Dashboard</a>
      <a href="confirm_window.php">Confirm Window</a>
      <a href="cancel_window.php">Cancel (No-Show)</a>
      <a href="extend_window.php">Extend/Overstay</a>
      <a href="complete_window.php">Complete Window</a>
      <a href="bookings.php">All Bookings</a>
      <a href="report.php">Reports</a>
      <a href="logout.php">Logout</a>
    </nav>
  </aside>

  <main class="main">
    <div class="topbar">
      <div class="search"><input type="text" placeholder="Quick navigate…" disabled></div>
      <div class="user"><div class="avatar"></div></div>
    </div>

    <div class="content">
      <!-- KPI Cards -->
      <div class="grid">
        <div class="action-card">
          <div class="muted">Confirm Window</div>
          <div class="value"><?= e((string)$kConfirm) ?></div>
          <a class="btn-wide" href="confirm_window.php">Open Confirm</a>
        </div>
        <div class="action-card">
          <div class="muted">Cancel (No-Show)</div>
          <div class="value"><?= e((string)$kCancel) ?></div>
          <a class="btn-wide" href="cancel_window.php">Open Cancel</a>
        </div>
        <div class="action-card">
          <div class="muted">Extend / Overstay</div>
          <div class="value"><?= e((string)$kExtend) ?></div>
          <a class="btn-wide" href="extend_window.php">Open Extend</a>
        </div>
        <div class="action-card">
          <div class="muted">Complete Window</div>
          <div class="value"><?= e((string)$kComplete) ?></div>
          <a class="btn-wide" href="complete_window.php">Open Complete</a>
        </div>
        <div class="action-card">
          <div class="muted">Near-time Bookings</div>
          <div class="value"><?= e((string)$kNear) ?></div>
          <a class="btn-wide" href="bookings.php">Open All Bookings</a>
        </div>
        <div class="action-card">
          <div class="muted">Manager Reports</div>
          <div class="value">View</div>
          <a class="btn-wide" href="report.php">Open Reports</a>
        </div>
      </div>

      <!-- Today’s bookings -->
      <div class="grid" style="margin-top:16px">
        <div class="widget" style="grid-column: span 12">
          <h4 style="color:var(--emerald)">Today’s Bookings</h4>
          <div class="table">
            <table>
              <thead>
                <tr>
                  <th>ID</th><th>Slot</th><th>Vehicle</th><th>User</th><th>Phone</th>
                  <th>Start</th><th>End</th><th>Status</th><th>Actions</th>
                </tr>
              </thead>
              <tbody>
              <?php if(!$today): ?>
                <tr><td colspan="9" style="text-align:center;color:var(--muted)">No bookings today.</td></tr>
              <?php else: foreach($today as $b): ?>
                <tr>
                  <td><?= e((string)$b['BookingID']) ?></td>
                  <td><?= e(slot_label($b)) ?></td>
                  <td><?= e($b['VehicleNo']) ?></td>
                  <td><?= e($b['UserName'] ?? '—') ?></td>
                  <td><?= e($b['PhoneNo'] ?? '—') ?></td>
                  <td><?= e($b['StartTime']) ?></td>
                  <td><?= e($b['EndTime']) ?></td>
                  <td><?= e($b['P_Status']) ?></td>
                  <td style="display:flex;gap:6px;flex-wrap:wrap">
                    <a class="btn-small" href="confirm_window.php?focus=<?= e((string)$b['BookingID']) ?>">Confirm</a>
                    <a class="btn-small" href="cancel_window.php?focus=<?= e((string)$b['BookingID']) ?>">Cancel</a>
                    <a class="btn-small" href="extend_window.php?focus=<?= e((string)$b['BookingID']) ?>">Extend</a>
                    <a class="btn-small" href="complete_window.php?focus=<?= e((string)$b['BookingID']) ?>">Complete</a>
                    <a class="btn-small" href="bookings.php?focus=<?= e((string)$b['BookingID']) ?>">Open</a>
                  </td>
                </tr>
              <?php endforeach; endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Upcoming -->
      <div class="grid" style="margin-top:16px">
        <div class="widget" style="grid-column: span 12">
          <h4 style="color:var(--emerald)">Upcoming (next 2 hours)</h4>
          <div class="table">
            <table>
              <thead>
                <tr>
                  <th>ID</th><th>Slot</th><th>Vehicle</th><th>User</th>
                  <th>Start</th><th>End</th><th>Status</th><th>Actions</th>
                </tr>
              </thead>
              <tbody>
              <?php if(!$upcoming): ?>
                <tr><td colspan="8" style="text-align:center;color:var(--muted)">No upcoming within 2 hours.</td></tr>
              <?php else: foreach($upcoming as $b): ?>
                <tr>
                  <td><?= e((string)$b['BookingID']) ?></td>
                  <td><?= e(slot_label($b)) ?></td>
                  <td><?= e($b['VehicleNo']) ?></td>
                  <td><?= e($b['UserName'] ?? '—') ?></td>
                  <td><?= e($b['StartTime']) ?></td>
                  <td><?= e($b['EndTime']) ?></td>
                  <td><?= e($b['P_Status']) ?></td>
                  <td style="display:flex;gap:6px;flex-wrap:wrap">
                    <a class="btn-small" href="confirm_window.php?focus=<?= e((string)$b['BookingID']) ?>">Confirm</a>
                    <a class="btn-small" href="cancel_window.php?focus=<?= e((string)$b['BookingID']) ?>">Cancel</a>
                    <a class="btn-small" href="extend_window.php?focus=<?= e((string)$b['BookingID']) ?>">Extend</a>
                    <a class="btn-small" href="complete_window.php?focus=<?= e((string)$b['BookingID']) ?>">Complete</a>
                    <a class="btn-small" href="bookings.php?focus=<?= e((string)$b['BookingID']) ?>">Open</a>
                  </td>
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
