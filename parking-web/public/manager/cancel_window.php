<?php
// TEMP: show errors while fixing; remove in production
ini_set('display_errors','1'); ini_set('display_startup_errors','1'); error_reporting(E_ALL);

// Includes
require_once __DIR__ . '/../../app/config.php';
require_once __DIR__ . '/../../app/manager_auth.php';
require_once __DIR__ . '/../../app/db.php';
require_once __DIR__ . '/../../app/csrf.php';
require_once __DIR__ . '/../../app/flash.php';

// Escape helper
if (!function_exists('e')) {
  function e($s){ return htmlspecialchars((string)($s ?? ''), ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
}

require_manager();
$cn   = db_link();
$csrf = csrf_token();
$ok   = flash_get('ok');
$err  = flash_get('err');

$q = trim($_GET['q'] ?? '');
$where  = "b.P_Status IN ('Pending') AND NOW() > (b.StartTime + INTERVAL 15 MINUTE)";
$params = []; $types = '';

if ($q !== '') {
  $where .= " AND (b.VehicleNo LIKE CONCAT('%',?,'%')
                OR b.UserName LIKE CONCAT('%',?,'%')
                OR ps.SlotNumber LIKE CONCAT('%',?,'%'))";
  $params = [$q,$q,$q]; $types='sss';
}

$sql = "
SELECT b.BookingID,b.VehicleNo,b.UserName,b.PhoneNo,b.SlotName,
       b.StartTime,b.EndTime,b.P_Status,
       ps.Location,ps.SlotNumber
FROM booking_table b
LEFT JOIN parking_slot ps ON ps.SlotID = b.SlotID
WHERE $where
ORDER BY b.StartTime ASC
LIMIT 200";

if ($types) {
  $st = mysqli_prepare($cn,$sql);
  mysqli_stmt_bind_param($st,$types,...$params);
  mysqli_stmt_execute($st);
  $res  = mysqli_stmt_get_result($st);
  $rows = mysqli_fetch_all($res,MYSQLI_ASSOC);
  mysqli_stmt_close($st);
} else {
  $res  = mysqli_query($cn,$sql);
  $rows = mysqli_fetch_all($res,MYSQLI_ASSOC);
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Cancel (No-Show)</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<style>
/* ===== Root Colors ===== */
:root{
  --emerald:#00c16a;
  --sidebar-grad-start:#0f1a13;
  --sidebar-grad-end:#16241b;
  --card-bg:#1b1f1c;
  --text-light:#e0e0e0;
  --muted:#9ba09d;
}

body{
  background:#0c0f0d;
  color:var(--text-light);
  font-family:'Segoe UI',Roboto,Helvetica,Arial,sans-serif;
  margin:0;
}

.layout{display:flex;min-height:100vh;}
.sidebar{
  width:220px;
  background:linear-gradient(180deg,var(--sidebar-grad-start),var(--sidebar-grad-end));
  padding:20px 0;
  box-sizing:border-box;
}
.brand{padding:0 20px 20px;text-align:center;}
.brand h2{color:var(--emerald);margin:0;font-size:20px;}
.nav{display:flex;flex-direction:column;padding:0 10px;}
.nav a{
  display:block;
  width:100%;
  padding:12px 16px;
  margin:4px 0;
  color:var(--text-light);
  text-decoration:none;
  border-radius:8px;
  transition:background .2s,color .2s;
  white-space:nowrap;
}
.nav a:hover{background:rgba(0,193,106,0.15);}
.nav a.active{background:rgba(0,193,106,0.25);color:var(--emerald);}

.main{flex:1;padding:20px;}
.topbar{display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;}
.search input{
  padding:8px 10px;
  border-radius:6px;
  border:1px solid #273255;
  background:#1a1f1d;
  color:var(--text-light);
}
.btn-small{
  padding:8px 10px;
  border:1px solid #273255;
  border-radius:8px;
  background:#0b1220;
  color:var(--text-light);
  cursor:pointer;
}
.table table{
  width:100%;
  border-collapse:collapse;
  background:var(--card-bg);
}
.table th, .table td{
  padding:10px;
  border-bottom:1px solid #273255;
  text-align:left;
}
.table th{background:#121613;}
.alert-ok{background:#124d2d;padding:10px;border-radius:6px;margin-bottom:10px;}
.error{background:#5b1e1e;padding:10px;border-radius:6px;margin-bottom:10px;}
</style>
</head>
<body>
<div class="layout">
  <aside class="sidebar">
    <div class="brand"><h2>ParkExpert</h2></div>
    <nav class="nav">
      <a href="dashboard.php">Dashboard</a>
      <a href="confirm_window.php">Confirm Window</a>
      <a class="active" href="cancel_window.php">Cancel (No-Show)</a>
      <a href="extend_window.php">Extend/Overstay</a>
      <a href="complete_window.php">Complete Window</a>
      <a href="bookings.php">All Bookings</a>
      <a href="report.php">Reports</a>
      <a href="logout.php">Logout</a>
    </nav>
  </aside>

  <main class="main">
    <div class="topbar">
      <form class="search" method="get" action="cancel_window.php" style="display:flex; gap:10px">
        <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search vehicle/user/slot">
        <button class="btn-small" type="submit">Search</button>
      </form>
    </div>

    <?php if($ok): ?><div class="alert-ok"><?= e($ok) ?></div><?php endif; ?>
    <?php if($err): ?><div class="error"><?= e($err) ?></div><?php endif; ?>

    <div class="table">
      <table>
        <thead>
          <tr>
            <th>ID</th><th>Slot</th><th>Vehicle</th><th>User</th><th>Phone</th>
            <th>Start</th><th>Status</th><th>Action</th>
          </tr>
        </thead>
        <tbody>
        <?php if(!$rows): ?>
          <tr><td colspan="8" style="text-align:center;color:var(--muted)">No no-show eligible bookings.</td></tr>
        <?php else: foreach($rows as $b):
          $slot = $b['SlotName'] ?: trim(($b['Location'] ?? '') . ' • ' . ($b['SlotNumber'] ?? ''),' •'); ?>
          <tr>
            <td><?= e((string)$b['BookingID']) ?></td>
            <td><?= e($slot ?: '—') ?></td>
            <td><?= e($b['VehicleNo'] ?? '—') ?></td>
            <td><?= e($b['UserName'] ?? '—') ?></td>
            <td><?= e($b['PhoneNo'] ?? '—') ?></td>
            <td><?= e($b['StartTime'] ?? '—') ?></td>
            <td><?= e($b['P_Status'] ?? '—') ?></td>
            <td>
              <form method="post" action="cancel.php" onsubmit="return confirm('Cancel booking as no-show?')" style="display:inline">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="BookingID" value="<?= e((string)$b['BookingID']) ?>">
                <button class="btn-small" type="submit">Cancel</button>
              </form>
            </td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </main>
</div>
</body>
</html>
