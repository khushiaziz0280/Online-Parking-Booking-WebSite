<?php
require_once __DIR__ . '/../../app/config.php';
require_once __DIR__ . '/../../app/manager_auth.php';
require_once __DIR__ . '/../../app/helpers.php';
require_once __DIR__ . '/../../app/csrf.php';
require_once __DIR__ . '/../../app/flash.php';
require_once __DIR__ . '/../../app/db.php';
require_manager();

$cn = db_link();

$csrf    = csrf_token();
$success = flash_get('ok');
$error   = flash_get('err');

$q      = trim($_GET['q'] ?? '');
$filter = $_GET['filter'] ?? '';
$focus  = $_GET['focus'] ?? '';

$where = [];
$params = [];
$types  = '';

if ($filter === 'all') {
  $statusList = "'Pending','Confirmed','Completed'";
} else {
  $statusList = "'Pending','Confirmed'";
}

if ($filter === 'confirm') {
  $where[] = "b.P_Status='Pending' AND NOW() BETWEEN (b.StartTime - INTERVAL 5 MINUTE) AND (b.StartTime + INTERVAL 15 MINUTE)";
} elseif ($filter === 'cancel') {
  $where[] = "b.P_Status IN ('Pending','Confirmed') AND NOW() > (b.StartTime + INTERVAL 15 MINUTE)";
} elseif ($filter === 'extend') {
  $where[] = "b.P_Status='Confirmed' AND NOW() > (b.EndTime + INTERVAL 10 MINUTE)";
} elseif ($filter === 'complete') {
  $where[] = "b.P_Status='Confirmed' AND NOW() BETWEEN (b.EndTime - INTERVAL 5 MINUTE) AND (b.EndTime + INTERVAL 10 MINUTE)";
}

$where[] = "b.P_Status IN ($statusList)";

if ($q !== '') {
  $where[] = "(b.VehicleNo LIKE CONCAT('%',?,'%') OR b.UserName LIKE CONCAT('%',?,'%') OR ps.SlotNumber LIKE CONCAT('%',?,'%'))";
  array_push($params, $q, $q, $q);
  $types .= 'sss';
}

$wsql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = max(1, min(50, (int)($_GET['per_page'] ?? 20)));
$offset = ($page - 1) * $perPage;

$countSql = "
SELECT COUNT(*) AS c
FROM booking_table b
LEFT JOIN parking_slot ps ON ps.SlotID=b.SlotID
$wsql
";
if ($types) {
  $st = mysqli_prepare($cn, $countSql);
  mysqli_stmt_bind_param($st, $types, ...$params);
  mysqli_stmt_execute($st);
  $res = mysqli_stmt_get_result($st);
  $totalRows = (int)(mysqli_fetch_assoc($res)['c'] ?? 0);
  mysqli_stmt_close($st);
} else {
  $res = mysqli_query($cn, $countSql);
  $totalRows = (int)(mysqli_fetch_assoc($res)['c'] ?? 0);
}
$pages = max(1, (int)ceil($totalRows / $perPage));

$sql = "
SELECT b.BookingID, b.UserID, b.SlotID, b.VehicleNo, b.StartTime, b.EndTime, b.P_Status, b.OTP,
       b.UserName, b.SlotName, b.PhoneNo,
       ps.Location, ps.SlotNumber
FROM booking_table b
LEFT JOIN parking_slot ps ON ps.SlotID=b.SlotID
$wsql
ORDER BY b.StartTime DESC
LIMIT ? OFFSET ?
";
if ($types) {
  $bindTypes = $types . 'ii';
  $st = mysqli_prepare($cn, $sql);
  mysqli_stmt_bind_param($st, $bindTypes, ...array_merge($params, [$perPage, $offset]));
  mysqli_stmt_execute($st);
  $res = mysqli_stmt_get_result($st);
  $rows = mysqli_fetch_all($res, MYSQLI_ASSOC);
  mysqli_stmt_close($st);
} else {
  $st = mysqli_prepare($cn, $sql);
  mysqli_stmt_bind_param($st, "ii", $perPage, $offset);
  mysqli_stmt_execute($st);
  $res = mysqli_stmt_get_result($st);
  $rows = mysqli_fetch_all($res, MYSQLI_ASSOC);
  mysqli_stmt_close($st);
}

function slot_label(array $b): string {
  return $b['SlotName'] ?: (($b['Location'] ?? '') . ' • ' . ($b['SlotNumber'] ?? ''));
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Manager • Booking Windows</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
  :root{
    --emerald:#00c16a;
    --sidebar-grad-start:#0f1a13;
    --sidebar-grad-end:#16241b;
    --card-bg:#1b1f1c;
    --text-light:#e0e0e0;
    --muted:#9ba09d;
  }
  body{background:#0c0f0d;color:var(--text-light);font-family:'Segoe UI',Roboto,Helvetica,Arial,sans-serif;margin:0;}
  .layout{display:flex;min-height:100vh;}
  .sidebar{width:220px;background:linear-gradient(180deg,var(--sidebar-grad-start),var(--sidebar-grad-end));padding:20px 0;box-sizing:border-box;}
  .brand{padding:0 20px 20px;text-align:center;}
  .brand h2{color:var(--emerald);margin:0;font-size:20px;}
  .nav{display:flex;flex-direction:column;padding:0 10px;}
  .nav a{display:block;width:100%;padding:12px 16px;margin:4px 0;color:var(--text-light);text-decoration:none;border-radius:8px;transition:background .2s,color .2s;white-space:nowrap;}
  .nav a:hover{background:rgba(0,193,106,0.15);}
  .nav a.active{background:rgba(0,193,106,0.25);color:var(--emerald);}
  .main{flex:1;padding:20px;}
  .topbar{display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;}
  .search input,.search select{padding:8px 10px;border-radius:6px;border:1px solid #273255;background:#1a1f1d;color:var(--text-light);}
  .btn-small{padding:8px 10px;border:1px solid #273255;border-radius:8px;background:#0b1220;color:var(--text-light);cursor:pointer;}
  .table table{width:100%;border-collapse:collapse;background:var(--card-bg);}
  .table th,.table td{padding:10px;border-bottom:1px solid #273255;text-align:left;}
  .table th{background:#121613;}
  .alert-ok{background:#124d2d;padding:10px;border-radius:6px;margin-bottom:10px;}
  .error{background:#5b1e1e;padding:10px;border-radius:6px;margin-bottom:10px;}
  .pager{display:flex;gap:8px;align-items:center;justify-content:flex-end;padding:10px 0}
  .pager .btn-small{background:var(--emerald);color:#fff;padding:6px 12px;border-radius:8px;text-decoration:none;font-size:14px;}
  .pager .btn-small:hover{background:#00a85c;}
  .muted{color:var(--muted);}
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
        <a class="active" href="bookings.php">All Bookings</a>
        <a href="report.php">Reports</a>
        <a href="logout.php">Logout</a>
      </nav>
    </aside>
    <main class="main">
      <div class="topbar">
        <form class="search" method="get" action="bookings.php" style="display:flex; gap:10px; align-items:center">
          <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search vehicle, user, slot">
          <select name="filter">
            <option value="">By window (default)</option>
            <option value="confirm" <?= $filter==='confirm'?'selected':'' ?>>Confirm window</option>
            <option value="cancel" <?= $filter==='cancel'?'selected':'' ?>>No-show eligible</option>
            <option value="extend" <?= $filter==='extend'?'selected':'' ?>>Extend/Overstay</option>
            <option value="complete" <?= $filter==='complete'?'selected':'' ?>>Complete window</option>
            <option value="all" <?= $filter==='all'?'selected':'' ?>>All time (show completed)</option>
          </select>
          <select name="per_page">
            <?php foreach ([10,20,30,50] as $pp): ?>
              <option value="<?= e((string)$pp) ?>" <?= $perPage===$pp?'selected':'' ?>><?= e((string)$pp) ?>/page</option>
            <?php endforeach; ?>
          </select>
          <button class="btn-small" type="submit">Apply</button>
        </form>
      </div>
      <div class="content">
        <?php if ($success): ?><div class="alert-ok"><?= e($success) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="error"><?= e($error) ?></div><?php endif; ?>
        <div class="grid">
          <div class="widget" style="grid-column: span 12">
            <div class="muted" style="font-size:12px">Total: <?= e((string)$totalRows) ?> • Page <?= e((string)$page) ?> of <?= e((string)$pages) ?></div>
            <div class="table">
              <table>
                <thead>
                  <tr>
                    <th>ID</th>
                    <th>Slot</th>
                    <th>Vehicle</th>
                    <th>User</th>
                    <th>Phone</th>
                    <th>Start</th>
                    <th>End</th>
                    <th>Status</th>
                    <th>OTP</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (!$rows): ?>
                    <tr><td colspan="9" style="text-align:center; color:var(--muted)">No records.</td></tr>
                  <?php else: foreach ($rows as $b): ?>
                    <tr>
                      <td><?= e((string)$b['BookingID']) ?></td>
                      <td><?= e(slot_label($b)) ?></td>
                      <td><?= e($b['VehicleNo']) ?></td>
                      <td><?= e($b['UserName'] ?? '—') ?></td>
                      <td><?= e($b['PhoneNo'] ?? '—') ?></td>
                      <td><?= e($b['StartTime']) ?></td>
                      <td><?= e($b['EndTime']) ?></td>
                      <td><?= e($b['P_Status']) ?></td>
                      <td><?= e((string)$b['OTP']) ?></td>
                    </tr>
                  <?php endforeach; endif; ?>
                </tbody>
              </table>
            </div>
            <div class="pager">
              <?php
                $base = 'bookings.php?q=' . urlencode($q) . '&filter=' . urlencode($filter) . '&per_page=' . $perPage;
                $prev = max(1, $page - 1);
                $next = min($pages, $page + 1);
              ?>
              <a class="btn-small" href="<?= e($base . '&page=1') ?>">First</a>
              <a class="btn-small" href="<?= e($base . '&page=' . $prev) ?>">Prev</a>
              <span class="muted">Page <?= e((string)$page) ?> / <?= e((string)$pages) ?></span>
              <a class="btn-small" href="<?= e($base . '&page=' . $next) ?>">Next</a>
              <a class="btn-small" href="<?= e($base . '&page=' . $pages) ?>">Last</a>
            </div>
          </div>
        </div>
      </div>
    </main>
  </div>
</body>
</html>
