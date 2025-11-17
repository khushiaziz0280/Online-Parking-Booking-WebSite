<?php
require_once __DIR__ . '/../../app/config.php';
require_once __DIR__ . '/../../app/auth.php';
require_once __DIR__ . '/../../app/helpers.php';
require_once __DIR__ . '/../../app/db.php';
require_once __DIR__ . '/../../app/csrf.php';
require_once __DIR__ . '/../../app/flash.php';
require_admin();

$cn = db_link();
$csrf = csrf_token();
$success = flash_get('ok');
$error   = flash_get('err');

// Filters
$q      = trim($_GET['q'] ?? '');   // user, phone, vehicle, slot
$method = trim($_GET['method'] ?? '');
$from   = trim($_GET['from'] ?? '');
$to     = trim($_GET['to'] ?? '');

$where = [];
$params = [];
$types  = '';

if ($q !== '') {
  $where[] = "(h.User_Name LIKE CONCAT('%',?,'%') OR h.Phone_No LIKE CONCAT('%',?,'%') OR h.Vehicle_No LIKE CONCAT('%',?,'%') OR h.SlotName LIKE CONCAT('%',?,'%'))";
  array_push($params, $q, $q, $q, $q);
  $types .= 'ssss';
}
if ($method !== '') {
  $where[] = "h.Payment_Method LIKE CONCAT('%',?,'%')";
  $params[] = $method; $types .= 's';
}
if ($from !== '') {
  $where[] = "h.StartTime >= ?";
  $params[] = $from; $types .= 's';
}
if ($to !== '') {
  $where[] = "h.EndTime <= ?";
  $params[] = $to; $types .= 's';
}

$wsql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$sql = "
SELECT 
  h.b_history_id, h.userId, h.bookingId, h.paymentId,
  h.User_Name, h.Phone_No, h.Vehicle_No,
  h.SlotName, h.StartTime, h.EndTime,
  h.Payment_Method, h.Payment_Amount
FROM booking_history h
$wsql
ORDER BY h.EndTime DESC
LIMIT 300
";

if ($where) {
  $stmt = mysqli_prepare($cn, $sql);
  mysqli_stmt_bind_param($stmt, $types, ...$params);
  mysqli_stmt_execute($stmt);
  $res = mysqli_stmt_get_result($stmt);
  $rows = mysqli_fetch_all($res, MYSQLI_ASSOC);
  mysqli_stmt_close($stmt);
} else {
  $res = mysqli_query($cn, $sql);
  $rows = mysqli_fetch_all($res, MYSQLI_ASSOC);
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>History • Smart Parking</title>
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
    .widget{grid-column:span 12;background:rgba(30,30,30,0.95);border-radius:14px;padding:20px;box-shadow:0 4px 20px rgba(0,0,0,0.6)}
    .toolbar{display:flex;align-items:center;justify-content:space-between;margin-bottom:12px}
    .btn-small{padding:8px 10px;border-radius:8px;border:1px solid #444;background:#1f1f1f;color:#d4af37;cursor:pointer}
    .btn-small:hover{background:#333}
    table{width:100%;border-collapse:collapse;margin-top:10px}
    th,td{padding:10px 12px;border-bottom:1px solid #333;text-align:left}
    th{color:#d4af37;text-transform:uppercase;font-size:13px}
    td{font-size:14px}
    .alert-ok{background:rgba(132,204,22,.1);border:1px solid rgba(132,204,22,.4);color:#d9f99d;padding:10px;border-radius:10px;margin-bottom:10px}
    .error{background:rgba(239,68,68,.12);border:1px solid rgba(239,68,68,.4);color:#f87171;padding:10px;border-radius:10px;margin-bottom:10px}
    tr:hover{background:rgba(212,175,55,.08)}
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
        <a class="active" href="history.php">History</a>
        <a href="reports.php">Reports</a>
        <a href="logout.php">Logout</a>
      </nav>
    </aside>

    <main class="main">
      <div class="topbar">
        <form class="search" method="get" action="history.php" style="display:flex; gap:10px; align-items:center">
          <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search user, phone, vehicle, slot">
          <input type="text" name="method" value="<?= e($method) ?>" placeholder="Method e.g. UPI">
          <input type="datetime-local" name="from" value="<?= e($from) ?>">
          <input type="datetime-local" name="to" value="<?= e($to) ?>">
          <button class="btn-small" type="submit">Filter</button>
        </form>
      </div>

      <div class="content">
        <div class="widget">
          <div class="toolbar">
            <div>
              <div style="font-weight:700; font-size:18px;color:#d4af37">Booking History</div>
              <div class="muted" style="font-size:12px"><?= count($rows) ?> records</div>
            </div>
          </div>
          <?php if ($success): ?><div class="alert-ok"><?= e($success) ?></div><?php endif; ?>
          <?php if ($error): ?><div class="error"><?= e($error) ?></div><?php endif; ?>

          <div class="table">
            <table>
              <thead>
                <tr>
                  <th>ID</th>
                  <th>User</th>
                  <th>Phone</th>
                  <th>Vehicle</th>
                  <th>Slot</th>
                  <th>Start</th>
                  <th>End</th>
                  <th>Method</th>
                  <th>Amount</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!$rows): ?>
                  <tr><td colspan="10" style="text-align:center; color:#777">No history found.</td></tr>
                <?php else: foreach ($rows as $r): ?>
                  <tr>
                    <td><?= e((string)$r['b_history_id']) ?></td>
                    <td><?= e($r['User_Name'] ?? '—') ?></td>
                    <td><?= e($r['Phone_No'] ?? '—') ?></td>
                    <td><?= e($r['Vehicle_No'] ?? '—') ?></td>
                    <td><?= e($r['SlotName'] ?? '—') ?></td>
                    <td><?= e($r['StartTime'] ?? '—') ?></td>
                    <td><?= e($r['EndTime'] ?? '—') ?></td>
                    <td><?= e($r['Payment_Method'] ?? '—') ?></td>
                    <td>₹ <?= e(number_format((float)$r['Payment_Amount'], 2)) ?></td>
                    <td>
                      <form method="post" action="history_delete.php" onsubmit="return confirm('Delete this history record?')">
                        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                        <input type="hidden" name="b_history_id" value="<?= e((string)$r['b_history_id']) ?>">
                        <button class="btn-small" type="submit">Delete</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; endif; ?>
              </tbody>
            </table>
          </div>

        </div>
      </div>
    </main>
  </div>
</body>
</html>
