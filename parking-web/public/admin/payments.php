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
$q      = trim($_GET['q'] ?? ''); // match user name/email/phone or booking id
$status = $_GET['status'] ?? '';
$method = trim($_GET['method'] ?? '');
$from   = trim($_GET['from'] ?? '');
$to     = trim($_GET['to'] ?? '');

$where = [];
$params = [];
$types  = '';

if ($q !== '') {
    if (ctype_digit($q)) {
        $where[] = "(p.BookingID = ? OR u.Phone LIKE CONCAT('%',?,'%'))";
        array_push($params, (int)$q, $q);
        $types .= 'is';
    } else {
        $where[] = "(u.Name LIKE CONCAT('%',?,'%') OR u.Email LIKE CONCAT('%',?,'%') OR u.Phone LIKE CONCAT('%',?,'%'))";
        array_push($params, $q, $q, $q);
        $types .= 'sss';
    }
}
if ($status !== '' && in_array($status, ['Success','Failed','Pending'], true)) {
    $where[] = "p.Status = ?";
    $params[] = $status; $types .= 's';
}
if ($method !== '') {
    $where[] = "p.PaymentMethod LIKE CONCAT('%',?,'%')";
    $params[] = $method; $types .= 's';
}
if ($from !== '') {
    $where[] = "p.PaymentTime >= ?";
    $params[] = $from; $types .= 's';
}
if ($to !== '') {
    $where[] = "p.PaymentTime <= ?";
    $params[] = $to; $types .= 's';
}

$wsql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$sql = "
SELECT 
  p.PaymentID, p.BookingID, p.UserID, p.Amount, p.PaymentTime, p.PaymentMethod, p.Status, p.ExtraCharge,
  u.Name AS UName, u.Email AS UEmail, u.Phone AS UPhone
FROM payment_table p
LEFT JOIN user_table u ON u.UserID = p.UserID
$wsql
ORDER BY p.PaymentTime DESC
LIMIT 200
";

if ($where) {
    $stmt = mysqli_prepare($cn, $sql);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $payments = mysqli_fetch_all($res, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
} else {
    $res = mysqli_query($cn, $sql);
    $payments = mysqli_fetch_all($res, MYSQLI_ASSOC);
}

// Daily totals
$totalsSql = "
SELECT DATE(p.PaymentTime) AS d, SUM(p.Amount) AS total
FROM payment_table p
WHERE p.Status='Success'
GROUP BY DATE(p.PaymentTime)
ORDER BY d DESC
LIMIT 7
";
$daily = [];
$r = mysqli_query($cn, $totalsSql);
if ($r) $daily = mysqli_fetch_all($r, MYSQLI_ASSOC);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Payments • Smart Parking</title>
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
    .grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:20px}
    .kpi{padding:18px;border-radius:14px;background:linear-gradient(180deg,rgba(30,30,30,.95),rgba(12,12,12,.9));border:1px solid rgba(148,163,184,.14)}
    .widget{grid-column:span 12;background:rgba(30,30,30,0.95);border-radius:14px;padding:20px;box-shadow:0 4px 20px rgba(0,0,0,0.6)}
    .toolbar{display:flex;align-items:center;justify-content:space-between;margin-bottom:12px}
    .btn-small{padding:8px 10px;border-radius:8px;border:1px solid #444;background:#1f1f1f;color:#d4af37;cursor:pointer}
    .btn-small:hover{background:#333}
    table{width:100%;border-collapse:collapse;margin-top:10px}
    th,td{padding:10px 12px;border-bottom:1px solid #333;text-align:left}
    th{color:#d4af37}
    .status{padding:6px 10px;border-radius:999px;font-size:12px;border:1px solid transparent}
    .ok{background:rgba(132,204,22,.12);border-color:rgba(132,204,22,.4);color:#a3e635}
    .bad{background:rgba(239,68,68,.12);border-color:rgba(239,68,68,.4);color:#f87171}
    .warn{background:rgba(250,204,21,.12);border-color:rgba(250,204,21,.4);color:#facc15}
    .alert-ok{background:rgba(132,204,22,.1);border:1px solid rgba(132,204,22,.4);color:#d9f99d;padding:10px;border-radius:10px;margin-bottom:10px}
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
        <a class="active" href="payments.php">Payments</a>
        <a href="history.php">History</a>
        <a href="reports.php">Reports</a>
        <a href="logout.php">Logout</a>
      </nav>
    </aside>

    <main class="main">
      <div class="topbar">
        <form class="search" method="get" action="payments.php" style="display:flex; gap:10px; align-items:center">
          <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search user or BookingID">
          <select name="status">
            <option value="">All Status</option>
            <?php foreach (['Success','Failed','Pending'] as $s): ?>
              <option value="<?= e($s) ?>" <?= $status===$s?'selected':'' ?>><?= e($s) ?></option>
            <?php endforeach; ?>
          </select>
          <input type="text" name="method" value="<?= e($method) ?>" placeholder="Method e.g. UPI">
          <input type="datetime-local" name="from" value="<?= e($from) ?>">
          <input type="datetime-local" name="to" value="<?= e($to) ?>">
          <button class="btn-small" type="submit">Filter</button>
        </form>
      </div>

      <div class="content">
        <div class="grid">
          <div class="kpi">
            <div class="muted" style="font-size:12px">Daily totals (Success)</div>
            <?php if (!$daily): ?>
              <div class="muted">No data.</div>
            <?php else: foreach ($daily as $d): ?>
              <div><?= e($d['d']) ?> — ₹ <?= e(number_format((float)$d['total'], 2)) ?></div>
            <?php endforeach; endif; ?>
          </div>

          <div class="widget">
            <div class="toolbar">
              <div>
                <div style="font-weight:700; font-size:18px">Payments</div>
                <div class="muted" style="font-size:12px"><?= count($payments) ?> records</div>
              </div>
            </div>
            <?php if ($success): ?><div class="alert-ok"><?= e($success) ?></div><?php endif; ?>
            <?php if ($error): ?><div class="error"><?= e($error) ?></div><?php endif; ?>

            <div class="table">
              <table>
                <thead>
                  <tr>
                    <th>ID</th>
                    <th>Booking</th>
                    <th>User</th>
                    <th>Phone</th>
                    <th>Amount</th>
                    <th>Method</th>
                    <th>Status</th>
                    <th>Time</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (!$payments): ?>
                    <tr><td colspan="9" style="text-align:center; color:#777">No payments found.</td></tr>
                  <?php else: ?>
                    <?php foreach ($payments as $p): ?>
                      <tr>
                        <td><?= e((string)$p['PaymentID']) ?></td>
                        <td><?= e((string)$p['BookingID']) ?></td>
                        <td><?= e($p['UName'] ?? '—') ?></td>
                        <td><?= e($p['UPhone'] ?? '—') ?></td>
                        <td>₹ <?= e(number_format((float)$p['Amount'], 2)) ?></td>
                        <td><?= e($p['PaymentMethod']) ?></td>
                        <td><span class="status <?= e($p['Status']==='Success'?'ok':($p['Status']==='Pending'?'warn':'bad')) ?>"><?= e($p['Status']) ?></span></td>
                        <td><?= e($p['PaymentTime']) ?></td>
                        <td>
                          <form method="post" action="payment_delete.php" onsubmit="return confirm('Delete this payment?')">
                            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                            <input type="hidden" name="PaymentID" value="<?= e((string)$p['PaymentID']) ?>">
                            <button class="btn-small" type="submit">Delete</button>
                          </form>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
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
