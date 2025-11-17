<?php
require_once __DIR__ . '/../../app/config.php';
require_once __DIR__ . '/../../app/auth.php';
require_once __DIR__ . '/../../app/helpers.php';
require_once __DIR__ . '/../../app/db.php';
require_once __DIR__ . '/../../app/csrf.php';
require_once __DIR__ . '/../../app/flash.php';
require_once __DIR__ . '/../../app/validate.php';
require_admin();
$cn = db_link();

$csrf    = csrf_token();
$success = flash_get('ok');
$error   = flash_get('err');

// Filters
$status = $_GET['status'] ?? '';
$q      = trim($_GET['q'] ?? '');
$from   = trim($_GET['from'] ?? '');
$to     = trim($_GET['to'] ?? '');

$where = [];
$params = [];
$types = '';

if ($status !== '' && in_array($status, ['Pending','Confirmed','Cancelled','Completed'], true)) {
    $where[] = "b.P_Status = ?";
    $params[] = $status; $types .= 's';
}
if ($q !== '') {
    $where[] = "(b.UserName LIKE CONCAT('%',?,'%') OR u.Name LIKE CONCAT('%',?,'%') OR b.VehicleNo LIKE CONCAT('%',?,'%') OR b.SlotName LIKE CONCAT('%',?,'%') OR ps.SlotNumber LIKE CONCAT('%',?,'%'))";
    array_push($params, $q, $q, $q, $q, $q);
    $types .= 'sssss';
}
if ($from !== '' && dt_valid($from)) {
    $where[] = "b.StartTime >= ?";
    $params[] = to_mysql_dt($from); $types .= 's';
}
if ($to !== '' && dt_valid($to)) {
    $where[] = "b.EndTime <= ?";
    $params[] = to_mysql_dt($to); $types .= 's';
}

$wsql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$sql = "
SELECT 
  b.BookingID, b.UserID, b.SlotID, b.VehicleNo, b.StartTime, b.EndTime, b.P_Status,
  b.UserName, b.SlotName, b.OTP, b.PhoneNo,
  u.Name AS UName, u.Phone AS UPhone,
  ps.SlotNumber AS SlotNumber, ps.Location
FROM booking_table b
LEFT JOIN user_table u ON u.UserID = b.UserID
LEFT JOIN parking_slot ps ON ps.SlotID = b.SlotID
$wsql
ORDER BY b.StartTime DESC
LIMIT 100
";

if ($where) {
    $stmt = mysqli_prepare($cn, $sql);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $bookings = mysqli_fetch_all($res, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
} else {
    $res = mysqli_query($cn, $sql);
    $bookings = mysqli_fetch_all($res, MYSQLI_ASSOC);
}

$slots = [];
$r = mysqli_query($cn, "SELECT SlotID, Location, SlotNumber FROM parking_slot ORDER BY Location, SlotNumber");
if ($r) $slots = mysqli_fetch_all($r, MYSQLI_ASSOC);

function status_class(string $s): string {
    return match ($s) {
        'Completed','Confirmed' => 'ok',
        'Pending' => 'warn',
        'Cancelled' => 'bad',
        default => 'warn'
    };
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Bookings • Smart Parking</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    body{margin:0;font-family:"Segoe UI",Roboto,sans-serif;background:#121212;color:#e5e5e5}
    .layout{display:flex;min-height:100vh}
    /* Sidebar */
    .sidebar{width:240px;background:linear-gradient(180deg,#000,#1a1a1a);padding:20px 0;color:#fff;box-shadow:4px 0 20px rgba(0,0,0,.6);display:flex;flex-direction:column}
    .sidebar .brand{text-align:center;margin-bottom:35px}
    .sidebar .brand .logo{width:60px;height:60px;margin:0 auto 10px;border-radius:50%;background:linear-gradient(135deg,#d4af37,#8a6d1d);box-shadow:0 0 12px rgba(212,175,55,.7)}
    .sidebar h2{font-size:1.3rem;letter-spacing:1px;color:#d4af37}
    .sidebar .nav{display:flex;flex-direction:column}
    .sidebar .nav a{padding:12px 30px;color:#aaa;text-decoration:none;transition:.3s}
    .sidebar .nav a:hover,.sidebar .nav a.active{background:linear-gradient(90deg,#2a2a2a,#000);border-left:4px solid #d4af37;color:#fff}

    /* Main */
    .main{flex:1;display:flex;flex-direction:column}
    .topbar{display:flex;justify-content:space-between;align-items:center;background:#1a1a1a;padding:12px 20px;box-shadow:0 2px 10px rgba(0,0,0,.6)}
    .topbar .search input,.topbar .search select{background:#000;border:1px solid #333;color:#fff;padding:7px 10px;border-radius:8px}
    .btn-small{padding:7px 12px;border-radius:8px;border:none;background:linear-gradient(135deg,#d4af37,#8a6d1d);color:#000;font-weight:600;cursor:pointer}
    .btn-small:hover{box-shadow:0 0 10px rgba(212,175,55,.7)}
    .content{flex:1;padding:20px}
    .widget{background:rgba(255,255,255,.04);padding:20px;border-radius:14px;box-shadow:0 0 15px rgba(0,0,0,.5)}
    .table table{width:100%;border-collapse:collapse;margin-top:14px}
    .table th,.table td{padding:10px;border-bottom:1px solid rgba(255,255,255,.1);text-align:left;font-size:14px}
    .table th{color:#d4af37;text-transform:uppercase;font-size:12px}
    .status.ok{color:#22c55e;font-weight:600}
    .status.warn{color:#eab308;font-weight:600}
    .status.bad{color:#ef4444;font-weight:600}
    .modal{position:fixed;inset:0;background:rgba(0,0,0,.7);display:none;align-items:center;justify-content:center;padding:16px;z-index:50}
    .modal.show{display:flex}
    .modal .dialog{background:#1a1a1a;padding:20px;border-radius:12px;max-width:600px;width:100%;box-shadow:0 0 20px rgba(0,0,0,.7)}
    .input label{font-size:13px;color:#aaa;display:block;margin-bottom:4px}
    .input input,.input select{width:100%;padding:8px 10px;background:#000;border:1px solid #333;border-radius:8px;color:#fff}
    .btn{padding:10px 16px;border-radius:10px;border:none;background:linear-gradient(135deg,#d4af37,#8a6d1d);color:#000;font-weight:600;cursor:pointer}
  </style>
</head>
<body>
  <div class="layout">
    <!-- Sidebar -->
    <aside class="sidebar">
      <div class="brand">
        <img src="logo.jpg" alt="Logo" class="logo">
        <h2>ParkExpert</h2>
      </div>
      <nav class="nav">
        <a href="dashboard.php">Dashboard</a>
        <a href="slots.php">Slots</a>
        <a class="active" href="bookings.php">Bookings</a>
        <a href="users.php">Users</a>
        <a href="payments.php">Payments</a>
        <a href="history.php">History</a>
        <a href="reports.php">Reports</a>
        <a href="logout.php">Logout</a>
      </nav>
    </aside>

    <!-- Main -->
    <main class="main">
      <div class="topbar">
        <form class="search" method="get" action="bookings.php" style="display:flex;gap:10px;align-items:center">
          <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search user, vehicle, slot">
          <select name="status">
            <option value="">All Status</option>
            <?php foreach (['Pending','Confirmed','Cancelled','Completed'] as $s): ?>
              <option value="<?= e($s) ?>" <?= $status===$s?'selected':'' ?>><?= e($s) ?></option>
            <?php endforeach; ?>
          </select>
          <input type="datetime-local" name="from" value="<?= e($from) ?>">
          <input type="datetime-local" name="to" value="<?= e($to) ?>">
          <button class="btn-small" type="submit">Filter</button>
        </form>
      </div>

      <div class="content">
        <div class="widget">
          <h3 style="margin:0 0 10px">Bookings</h3>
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
                  <th>Status</th>
                  <th>OTP</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
              <?php if (!$bookings): ?>
                <tr><td colspan="10" style="text-align:center;color:#aaa">No bookings found.</td></tr>
              <?php else: ?>
                <?php foreach ($bookings as $b):
                  $uname = $b['UserName'] ?: ($b['UName'] ?? '—');
                  $phone = $b['PhoneNo'] ?: ($b['UPhone'] ?? '—');
                  $slot  = $b['SlotName'] ?: ($b['SlotNumber'] ? ($b['Location'].' • '.$b['SlotNumber']) : '—');
                  $cls   = status_class($b['P_Status'] ?? 'Pending');
                ?>
                <tr>
                  <td><?= e((string)$b['BookingID']) ?></td>
                  <td><?= e($uname) ?></td>
                  <td><?= e($phone) ?></td>
                  <td><?= e($b['VehicleNo']) ?></td>
                  <td><?= e($slot) ?></td>
                  <td><?= e($b['StartTime']) ?></td>
                  <td><?= e($b['EndTime']) ?></td>
                  <td><span class="status <?= e($cls) ?>"><?= e($b['P_Status']) ?></span></td>
                  <td><?= e((string)$b['OTP']) ?></td>
                  <td style="display:flex;gap:6px">
                    <button class="btn-small" data-edit='<?= e(json_encode($b, JSON_UNESCAPED_UNICODE)) ?>'>Edit</button>
                    <form method="post" action="booking_cancel.php" onsubmit="return confirm('Cancel this booking?')">
                      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                      <input type="hidden" name="BookingID" value="<?= e((string)$b['BookingID']) ?>">
                      <button class="btn-small" type="submit">Cancel</button>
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
    </main>
  </div>

  <!-- Edit Modal -->
  <div class="modal" id="editModal">
    <div class="dialog">
      <h2>Edit Booking</h2>
      <form method="post" action="booking_save.php" id="editForm">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="BookingID" id="BookingID">
        <div class="input">
          <label>Start Time</label>
          <input type="datetime-local" name="StartTime" id="StartTime" required>
        </div>
        <div class="input">
          <label>End Time</label>
          <input type="datetime-local" name="EndTime" id="EndTime" required>
        </div>
        <div class="input">
          <label>Status</label>
          <select name="P_Status" id="P_Status" required>
            <?php foreach (['Pending','Confirmed','Cancelled','Completed'] as $s): ?>
              <option value="<?= e($s) ?>"><?= e($s) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="input">
          <label>Reassign Slot</label>
          <select name="SlotID" id="SlotID">
            <option value="">Keep current</option>
            <?php foreach ($slots as $s): ?>
              <option value="<?= e((string)$s['SlotID']) ?>"><?= e($s['Location'].' • '.$s['SlotNumber']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div style="display:flex;gap:10px;margin-top:10px">
          <button class="btn" type="submit">Save</button>
          <button class="btn" type="button" id="closeBtn" style="background:linear-gradient(135deg,#ef4444,#f59e0b);color:#fff">Cancel</button>
        </div>
      </form>
    </div>
  </div>

  <script>
    const modal = document.getElementById('editModal');
    const closeBtn = document.getElementById('closeBtn');
    const fields = ['BookingID','StartTime','EndTime','P_Status','SlotID']
      .reduce((a,k)=>{a[k]=document.getElementById(k);return a;},{})

    function openModal(data){
      modal.classList.add('show');
      fields.BookingID.value = data.BookingID;
      const st = data.StartTime ? data.StartTime.replace(' ','T').slice(0,16) : '';
      const et = data.EndTime ? data.EndTime.replace(' ','T').slice(0,16) : '';
      fields.StartTime.value = st;
      fields.EndTime.value = et;
      fields.P_Status.value = data.P_Status || 'Pending';
      fields.SlotID.value = '';
    }
    function closeModal(){modal.classList.remove('show')}
    closeBtn.addEventListener('click',closeModal);
    modal.addEventListener('click',(e)=>{if(e.target===modal)closeModal()});
    document.querySelectorAll('[data-edit]').forEach(btn=>{
      btn.addEventListener('click',()=>{
        const data=JSON.parse(btn.getAttribute('data-edit'));
        openModal(data);
      });
    });
  </script>
</body>
</html>
