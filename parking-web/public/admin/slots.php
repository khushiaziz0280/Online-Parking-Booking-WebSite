<?php
require_once __DIR__ . '/../../app/config.php';
require_once __DIR__ . '/../../app/auth.php';
require_once __DIR__ . '/../../app/helpers.php';
require_once __DIR__ . '/../../app/db.php';
require_once __DIR__ . '/../../app/csrf.php';
require_once __DIR__ . '/../../app/flash.php';
require_admin();
$cn = db_link();

$q = trim($_GET['q'] ?? '');
$where = '';
$params = [];
$types = '';
if ($q !== '') {
    $where = "WHERE Location LIKE CONCAT('%',?,'%') OR SlotNumber LIKE CONCAT('%',?,'%')";
    $params = [$q, $q];
    $types = 'ss';
}

// Fetch slots
$sql = "SELECT SlotID, Location, SlotNumber, RatePerHour, ExtraCharge FROM parking_slot $where ORDER BY SlotID DESC";
if ($where) {
    $stmt = mysqli_prepare($cn, $sql);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $slots = mysqli_fetch_all($res, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
} else {
    $res = mysqli_query($cn, $sql);
    $slots = mysqli_fetch_all($res, MYSQLI_ASSOC);
}

$csrf = csrf_token();
$success = flash_get('ok');
$error = flash_get('err');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Slots • Smart Parking</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    body { font-family:"Segoe UI",sans-serif; background:#0b0b0b; margin:0; color:#e0e0e0; }
    .layout{display:flex;min-height:100vh;}

    /* Sidebar */
    .sidebar{width:240px;background:linear-gradient(180deg,#000,#141414);color:#fff;padding:20px 0;box-shadow:4px 0 20px rgba(0,0,0,0.7);display:flex;flex-direction:column;}
    .sidebar .brand{text-align:center;margin-bottom:40px;}
    .sidebar .brand .logo{width:60px;height:60px;margin:0 auto 10px;border-radius:50%;background:linear-gradient(135deg,#d4af37,#8a6d1d);box-shadow:0 0 15px rgba(212,175,55,0.8);}
    .sidebar h2{font-size:1.3rem;letter-spacing:1px;color:#d4af37;}
    .sidebar .nav{display:flex;flex-direction:column;}
    .sidebar .nav a{padding:12px 30px;color:#aaa;text-decoration:none;transition:0.3s;}
    .sidebar .nav a:hover,.sidebar .nav a.active{background:linear-gradient(90deg,#2a2a2a,#000);border-left:4px solid #d4af37;color:#fff;}

    /* Main */
    .main{flex:1;display:flex;flex-direction:column;}

    /* Topbar */
    .topbar{display:flex;justify-content:space-between;align-items:center;background:#111;padding:12px 20px;box-shadow:0 2px 12px rgba(0,0,0,0.8);}
    .topbar .search input{padding:8px 14px;border:1px solid #333;border-radius:20px;width:280px;background:#0a0a0a;color:#ccc;box-shadow:inset 0 0 6px rgba(0,0,0,0.7);}
    .topbar .user .avatar{width:40px;height:40px;border-radius:50%;background:#d4af37 url('https://i.pravatar.cc/100') center/cover no-repeat;box-shadow:0 0 10px rgba(212,175,55,0.7);}

    /* Content */
    .content{padding:20px;}
    .widget{background:rgba(20,20,20,0.95);border-radius:14px;padding:20px;box-shadow:0 4px 24px rgba(0,0,0,0.7);animation:fadeUp .4s ease;}
    @keyframes fadeUp{from{opacity:0;transform:translateY(20px);}to{opacity:1;transform:translateY(0);}}

    .toolbar{display:flex;gap:10px;align-items:center;justify-content:space-between;margin-bottom:12px;}
    .tag{font-size:12px;color:#b5a642;}
    .row-actions{display:flex;gap:8px;}
    .btn-small{padding:8px 12px;border-radius:8px;border:1px solid #444;background:linear-gradient(135deg,#222,#111);color:#f1c40f;cursor:pointer;transition:.2s;}
    .btn-small:hover{background:linear-gradient(135deg,#d4af37,#8a6d1d);color:#000;transform:scale(1.05);}

    /* Table */
    .table{background:#1a1a1a;border-radius:12px;overflow:hidden;box-shadow:0 2px 16px rgba(0,0,0,0.7);}
    table{width:100%;border-collapse:collapse;}
    thead{background:#242424;color:#d4af37;}
    th,td{padding:12px 15px;text-align:left;}
    tbody tr:nth-child(even){background:#161616;}
    tbody tr:hover{background:#222;transition:.2s;}

    /* Modal */
    .modal{position:fixed;inset:0;background:rgba(0,0,0,.7);display:none;align-items:center;justify-content:center;padding:16px;}
    .modal.show{display:flex;animation:fadeIn .3s ease;}
    @keyframes fadeIn{from{opacity:0;}to{opacity:1;}}
    .modal .dialog{width:100%;max-width:520px;background:#1c1c1c;padding:20px;border-radius:14px;box-shadow:0 0 20px rgba(212,175,55,0.6);animation:zoomIn .3s ease;}
    @keyframes zoomIn{from{opacity:0;transform:scale(0.9);}to{opacity:1;transform:scale(1);}}
    .modal label{display:block;margin-top:10px;color:#d4af37;font-size:0.9rem;}
    .modal input{width:100%;padding:10px;margin-top:4px;border-radius:8px;border:1px solid #444;background:#111;color:#fff;}
    .btn{padding:10px 16px;border:none;border-radius:8px;cursor:pointer;background:linear-gradient(135deg,#d4af37,#8a6d1d);color:#000;font-weight:600;transition:.2s;}
    .btn:hover{transform:translateY(-2px);box-shadow:0 4px 12px rgba(212,175,55,0.5);}
    .alert-ok{background:rgba(132,204,22,.1);border:1px solid rgba(132,204,22,.4);color:#d9f99d;padding:10px;border-radius:10px;margin-bottom:10px;}
    .error{background:rgba(220,38,38,.1);border:1px solid rgba(220,38,38,.4);color:#fca5a5;padding:10px;border-radius:10px;margin-bottom:10px;}
  </style>
</head>
<body>
  <div class="layout">
    <aside class="sidebar">
      <div class="brand"><img src="logo.jpg" alt="Logo" class="logo"><h2>ParkExpert</h2></div>
      <nav class="nav">
        <a href="dashboard.php">Dashboard</a>
        <a class="active" href="slots.php">Slots</a>
        <a href="bookings.php">Bookings</a>
        <a href="users.php">Users</a>
        <a href="payments.php">Payments</a>
        <a href="history.php">History</a>
        <a href="reports.php">Reports</a>
        <a href="logout.php">Logout</a>
      </nav>
    </aside>

    <main class="main">
      <div class="topbar">
        <form class="search" method="get" action="slots.php">
          <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search by location or slot number">
</form>
      </div>

      <div class="content">
        <div class="widget">
          <div class="toolbar">
            <div>
              <div style="font-weight:700; font-size:18px;color:#f1c40f">Parking Slots</div>
              <div class="tag"><?= count($slots) ?> slots found</div>
            </div>
            <div class="row-actions">
              <button class="btn-small" id="addBtn">Add Slot</button>
            </div>
          </div>
          <?php if ($success): ?><div class="alert-ok"><?= e($success) ?></div><?php endif; ?>
          <?php if ($error): ?><div class="error"><?= e($error) ?></div><?php endif; ?>

          <div class="table">
            <table>
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Location</th>
                  <th>Slot Number</th>
                  <th>Rate/Hour</th>
                  <th>Extra Charge</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!$slots): ?>
                  <tr><td colspan="6" style="text-align:center; color:#666">No slots yet.</td></tr>
                <?php else: ?>
                  <?php foreach ($slots as $s): ?>
                    <tr>
                      <td><?= e((string)$s['SlotID']) ?></td>
                      <td><?= e($s['Location']) ?></td>
                      <td><?= e($s['SlotNumber']) ?></td>
                      <td>₹ <?= e(number_format((float)$s['RatePerHour'], 2)) ?></td>
                      <td><?= e((string)$s['ExtraCharge']) ?></td>
                      <td>
                        <div class="row-actions">
                          <button class="btn-small" data-edit='<?= e(json_encode($s, JSON_UNESCAPED_UNICODE)) ?>'>Edit</button>
                          <form method="post" action="slot_delete.php" onsubmit="return confirm('Delete this slot?')">
                            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                            <input type="hidden" name="SlotID" value="<?= e((string)$s['SlotID']) ?>">
                            <button class="btn-small" type="submit">Delete</button>
                          </form>
                        </div>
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

  <!-- Modal -->
  <div class="modal" id="slotModal">
    <div class="dialog">
      <h2 id="modalTitle" style="margin:0 0 6px;color:#f1c40f">Add Slot</h2>
      <p class="muted" style="margin-top:0;color:#aaa">Provide slot details.</p>
      <form method="post" action="slot_save.php" id="slotForm" novalidate>
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="SlotID" id="SlotID" value="">
        <label>Location</label>
        <input name="Location" id="Location" type="text" placeholder="A-Wing Basement" required>
        <label>Slot Number</label>
        <input name="SlotNumber" id="SlotNumber" type="text" placeholder="A-12" required>
        <label>Rate Per Hour (₹)</label>
        <input name="RatePerHour" id="RatePerHour" type="number" step="0.01" min="0" placeholder="30.00" required>
        <label>Extra Charge (₹)</label>
        <input name="ExtraCharge" id="ExtraCharge" type="number" step="1" min="0" placeholder="10" required>
        <div style="display:flex; gap:10px; margin-top:12px">
          <button class="btn" type="submit">Save</button>
          <button class="btn" type="button" id="closeBtn" style="background:linear-gradient(135deg,#ef4444,#f59e0b);color:#fff">Cancel</button>
        </div>
      </form>
    </div>
  </div>

  <script>
    const modal = document.getElementById('slotModal');
    const addBtn = document.getElementById('addBtn');
    const closeBtn = document.getElementById('closeBtn');
    const form = document.getElementById('slotForm');
    const title = document.getElementById('modalTitle');

    const fields = ['SlotID','Location','SlotNumber','RatePerHour','ExtraCharge'].reduce((acc,id)=>{acc[id]=document.getElementById(id);return acc;},{})

    function openModal(editData=null){
      modal.classList.add('show');
      if (editData){
        title.textContent = 'Edit Slot';
        fields.SlotID.value = editData.SlotID;
        fields.Location.value = editData.Location;
        fields.SlotNumber.value = editData.SlotNumber;
        fields.RatePerHour.value = editData.RatePerHour;
        fields.ExtraCharge.value = editData.ExtraCharge;
      } else {
        title.textContent = 'Add Slot';
        fields.SlotID.value = '';
        form.reset();
      }
    }
    function closeModal(){ modal.classList.remove('show'); }

    addBtn.addEventListener('click', ()=> openModal());
    closeBtn.addEventListener('click', closeModal);
    modal.addEventListener('click', e=>{ if(e.target===modal) closeModal(); });

    document.querySelectorAll('[data-edit]').forEach(btn=>{
      btn.addEventListener('click', ()=>{
        const data = JSON.parse(btn.getAttribute('data-edit'));
        openModal(data);
      });
    });
  </script>
</body>
</html>
