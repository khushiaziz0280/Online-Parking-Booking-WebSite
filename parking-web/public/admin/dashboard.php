<?php
require_once __DIR__ . '/../../app/config.php';
require_once __DIR__ . '/../../app/auth.php';
require_once __DIR__ . '/../../app/helpers.php';
require_once __DIR__ . '/../../app/db.php';
require_once __DIR__ . '/../../app/pagination.php';
require_admin();

$cn = db_link();

// Metrics
$res = mysqli_query($cn, "SELECT COUNT(*) AS c FROM booking_table");
$row = mysqli_fetch_assoc($res);
$totalBookings = (int)$row['c'];

$res = mysqli_query($cn, "SELECT COUNT(*) AS c FROM parking_slot");
$row = mysqli_fetch_assoc($res);
$totalSlots = (int)$row['c'];

$res = mysqli_query($cn, "SELECT COUNT(*) AS c FROM user_table WHERE Status='Active'");
$row = mysqli_fetch_assoc($res);
$activeUsers = (int)$row['c'];

$res = mysqli_query($cn, "SELECT COALESCE(SUM(Amount),0) AS amt FROM payment_table WHERE Status='Success'");
$row = mysqli_fetch_assoc($res);
$totalEarnings = (float)$row['amt'];

// Pagination
[$page, $perPage, $offset] = paginate_params(10);

$res = mysqli_query($cn, "SELECT COUNT(*) AS c FROM booking_table");
$row = mysqli_fetch_assoc($res);
$totalRows = (int)$row['c'];

$sql = "
SELECT 
  b.BookingID, b.UserID, b.SlotID, b.VehicleNo, b.StartTime, b.EndTime, b.P_Status,
  b.UserName, b.SlotName, b.PaymentID, b.CreatedAt,
  b.PhoneNo AS BPhone,
  u.Name AS UName, u.Phone AS UPhone,
  ps.SlotNumber AS SlotNumber,
  p.Amount AS PayAmount, p.Status AS PayStatus, p.PaymentMethod AS PayMethod
FROM booking_table b
LEFT JOIN user_table u ON u.UserID = b.UserID
LEFT JOIN parking_slot ps ON ps.SlotID = b.SlotID
LEFT JOIN payment_table p ON p.PaymentID = b.PaymentID
ORDER BY b.CreatedAt DESC
LIMIT ? OFFSET ?
";
$stmt = mysqli_prepare($cn, $sql);
mysqli_stmt_bind_param($stmt, "ii", $perPage, $offset);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

function status_class(string $s): string {
    return match ($s) {
        'Completed','Confirmed','Success' => 'ok',
        'Pending' => 'warn',
        'Cancelled','Failed' => 'bad',
        default => 'warn'
    };
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Dashboard • Smart Parking</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    body {
      font-family: "Segoe UI", Roboto, sans-serif;
      background: #121212;
      margin: 0;
      color: #e0e0e0;
    }
    .layout { display: flex; min-height: 100vh; }

    /* Sidebar */
    .sidebar {
      width: 240px;
      background: linear-gradient(180deg,#000,#1a1a1a);
      color: #fff;
      padding: 20px 0;
      box-shadow: 4px 0 20px rgba(0,0,0,0.6);
      display:flex;flex-direction:column;
    }
    .sidebar .brand { text-align:center; margin-bottom:40px; }
    .sidebar .brand .logo {
      width:60px;height:60px;margin:0 auto 10px;border-radius:50%;
      background:linear-gradient(135deg,#d4af37,#8a6d1d);
      box-shadow:0 0 12px rgba(212,175,55,0.7);
    }
    .sidebar h2 { font-size:1.3rem;letter-spacing:1px;color:#d4af37; }
    .sidebar .nav { display:flex;flex-direction:column; }
    .sidebar .nav a {
      padding:12px 30px;
      color:#aaa;
      text-decoration:none;
      transition:0.3s;
    }
    .sidebar .nav a:hover,
    .sidebar .nav a.active {
      background:linear-gradient(90deg,#2a2a2a,#000);
      border-left:4px solid #d4af37;
      color:#fff;
    }

    /* Main */
    .main { flex:1;display:flex;flex-direction:column; }

    /* Topbar */
    .topbar {
      display:flex;justify-content:space-between;align-items:center;
      background:#1a1a1a;padding:12px 20px;
      box-shadow:0 2px 10px rgba(0,0,0,0.7);
      position:sticky;top:0;z-index:99;
    }
    .topbar .search input {
      padding:8px 12px;
      border:1px solid #333;
      border-radius:20px;
      width:280px;
      background:#111;
      color:#ccc;
    }
    .topbar .user .avatar {
      width:40px;height:40px;border-radius:50%;
      background:#d4af37 url('https://i.pravatar.cc/100') center/cover no-repeat;
      box-shadow:0 0 8px rgba(212,175,55,0.6);
    }

    /* Widgets */
    .grid {
      display:grid;
      grid-template-columns:repeat(auto-fill,minmax(220px,1fr));
      gap:20px;padding:20px;
    }
    .widget {
      background:rgba(30,30,30,0.95);
      border-radius:14px;
      padding:20px;
      box-shadow:0 4px 20px rgba(0,0,0,0.6);
      transition:transform 0.2s;
    }
    .widget:hover { transform:translateY(-4px); }
    .widget h4 { font-size:0.9rem;color:#b5a642; }
    .widget .value {
      font-size:1.8rem;font-weight:bold;
      color:#f1c40f;margin:8px 0;
      text-shadow:0 0 6px rgba(241,196,15,0.4);
    }
    .widget .trend { font-size:0.8rem;color:#888; }

    /* Table */
    .table {
      background:#1b1b1b;border-radius:12px;overflow:hidden;
      box-shadow:0 2px 14px rgba(0,0,0,0.6);
      grid-column:1/-1;
    }
    .table table { width:100%;border-collapse:collapse; }
    .table thead { background:#2a2a2a;color:#d4af37; }
    .table th,.table td { padding:12px 15px;text-align:left; }
    .table tbody tr:nth-child(even) { background:#181818; }
    .table tbody tr:hover { background:#222;transition:0.2s; }

    /* Status Chips */
    .status {
      padding:4px 10px;border-radius:20px;
      font-size:0.8rem;font-weight:bold;
    }
    .status.ok { background:#2ecc71;color:#fff; }
    .status.warn { background:#f39c12;color:#fff; }
    .status.bad { background:#e74c3c;color:#fff; }
  </style>
</head>
<body>
  <div class="layout">
    <aside class="sidebar">
      <div class="brand"><img src="logo.jpg" alt="Logo" class="logo"><h2>ParkExpert</h2></div>
      <nav class="nav">
        <a class="active" href="dashboard.php">Dashboard</a>
        <a href="slots.php">Slots</a>
        <a href="bookings.php">Bookings</a>
        <a href="users.php">Users</a>
        <a href="payments.php">Payments</a>
        <a href="history.php">History</a>
        <a href="reports.php">Reports</a>
        <a href="logout.php">Logout</a>
      </nav>
    </aside>

      <div class="content">
        <div class="grid">
          <div class="widget">
            <h4>Total Bookings</h4>
            <div class="value"><?= e((string)$totalBookings) ?></div>
            <div class="trend">All time</div>
          </div>
          <div class="widget">
            <h4>Total Slots</h4>
            <div class="value"><?= e((string)$totalSlots) ?></div>
            <div class="trend">Across locations</div>
          </div>
          <div class="widget">
            <h4>Active Users</h4>
            <div class="value"><?= e((string)$activeUsers) ?></div>
            <div class="trend">Status=Active</div>
          </div>
          <div class="widget">
            <h4>Total Earnings</h4>
            <div class="value">₹ <?= e(number_format($totalEarnings, 2)) ?></div>
            <div class="trend">Successful payments</div>
          </div>

          <div class="table">
            <table>
              <thead>
                <tr>
                  <th>Booking ID</th>
                  <th>User</th>
                  <th>Phone</th>
                  <th>Slot</th>
                  <th>Start</th>
                  <th>End</th>
                  <th>Status</th>
                  <th>Amount</th>
                  <th>Method</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!$rows): ?>
                  <tr><td colspan="9" style="text-align:center; color:#666">No bookings yet.</td></tr>
                <?php else: ?>
                  <?php foreach ($rows as $r):
                    $userName = $r['UserName'] ?: ($r['UName'] ?? '—');
                    $phone    = $r['BPhone'] ?? ($r['UPhone'] ?? '—');
                    $slotName = $r['SlotName'] ?: ($r['SlotNumber'] ?? '—');
                    $amt      = $r['PayAmount'] !== null ? number_format((float)$r['PayAmount'], 2) : '0.00';
                    $pstat    = $r['P_Status'] ?? 'Pending';
                    $pclass   = status_class($pstat);
                    $method   = $r['PayMethod'] ?: '—';
                  ?>
                  <tr>
                    <td><?= e((string)$r['BookingID']) ?></td>
                    <td><?= e($userName) ?></td>
                    <td><?= e($phone) ?></td>
                    <td><?= e($slotName) ?></td>
                    <td><?= e($r['StartTime']) ?></td>
                    <td><?= e($r['EndTime']) ?></td>
                    <td><span class="status <?= e($pclass) ?>"><?= e($pstat) ?></span></td>
                    <td>₹ <?= e($amt) ?></td>
                    <td><?= e($method) ?></td>
                  </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>

         
        </div>
      </div>
    </main>
  </div>
</body>
</html>
