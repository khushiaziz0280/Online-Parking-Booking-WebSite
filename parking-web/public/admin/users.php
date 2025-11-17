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
$q      = trim($_GET['q'] ?? '');
$role   = $_GET['role'] ?? '';
$status = $_GET['status'] ?? '';

$where = [];
$params = [];
$types  = '';

if ($q !== '') {
    $where[] = "(Name LIKE CONCAT('%',?,'%') OR Email LIKE CONCAT('%',?,'%') OR Phone LIKE CONCAT('%',?,'%'))";
    array_push($params, $q, $q, $q);
    $types .= 'sss';
}
if ($role !== '' && in_array($role, ['User','Manager'], true)) {
    $where[] = "Role = ?";
    $params[] = $role; $types .= 's';
}
if ($status !== '' && in_array($status, ['Active','Blocked'], true)) {
    $where[] = "Status = ?";
    $params[] = $status; $types .= 's';
}

$wsql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';
$sql = "SELECT UserID, Role, Name, Email, Phone, Status, RegistrationDate FROM user_table $wsql ORDER BY UserID DESC LIMIT 200";

if ($where) {
    $stmt = mysqli_prepare($cn, $sql);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $users = mysqli_fetch_all($res, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
} else {
    $res = mysqli_query($cn, $sql);
    $users = mysqli_fetch_all($res, MYSQLI_ASSOC);
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Users • Smart Parking</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    body { font-family:"Segoe UI",sans-serif; background:#121212; margin:0; color:#e0e0e0; }
    .layout{display:flex;min-height:100vh;}

    /* Sidebar */
    .sidebar{width:240px;background:linear-gradient(180deg,#000,#1a1a1a);color:#fff;padding:20px 0;box-shadow:4px 0 20px rgba(0,0,0,0.6);display:flex;flex-direction:column;}
    .sidebar .brand{text-align:center;margin-bottom:40px;}
    .sidebar .brand .logo{width:60px;height:60px;margin:0 auto 10px;border-radius:50%;background:linear-gradient(135deg,#d4af37,#8a6d1d);box-shadow:0 0 12px rgba(212,175,55,0.7);}
    .sidebar h2{font-size:1.3rem;letter-spacing:1px;color:#d4af37;}
    .sidebar .nav{display:flex;flex-direction:column;}
    .sidebar .nav a{padding:12px 30px;color:#aaa;text-decoration:none;transition:0.3s;}
    .sidebar .nav a:hover,.sidebar .nav a.active{background:linear-gradient(90deg,#2a2a2a,#000);border-left:4px solid #d4af37;color:#fff;}

    /* Main */
    .main{flex:1;display:flex;flex-direction:column;}

    /* Topbar */
    .topbar{display:flex;justify-content:space-between;align-items:center;background:#1a1a1a;padding:12px 20px;box-shadow:0 2px 10px rgba(0,0,0,0.7);}
    .topbar input,.topbar select{padding:8px 10px;border:1px solid #333;border-radius:8px;background:#111;color:#ccc;}
    .topbar button{padding:8px 12px;border-radius:8px;border:none;background:linear-gradient(135deg,#d4af37,#8a6d1d);color:#000;font-weight:600;cursor:pointer;}

    /* Content */
    .content{padding:20px;}
    .widget{background:rgba(30,30,30,0.95);border-radius:14px;padding:20px;box-shadow:0 4px 20px rgba(0,0,0,0.6);animation:fadeUp .4s ease;}
    @keyframes fadeUp{from{opacity:0;transform:translateY(20px);}to{opacity:1;transform:translateY(0);}}

    .toolbar{display:flex;gap:10px;align-items:center;justify-content:space-between;margin-bottom:12px;}
    .row-actions{display:flex;gap:8px;}
    .btn-small{padding:8px 12px;border-radius:8px;border:1px solid #444;background:linear-gradient(135deg,#222,#111);color:#f1c40f;cursor:pointer;transition:.2s;}
    .btn-small:hover{background:linear-gradient(135deg,#d4af37,#8a6d1d);color:#000;transform:scale(1.05);}

    /* Table */
    .table{background:#1b1b1b;border-radius:12px;overflow:hidden;box-shadow:0 2px 14px rgba(0,0,0,0.6);}
    table{width:100%;border-collapse:collapse;}
    thead{background:#2a2a2a;color:#d4af37;}
    th,td{padding:12px 15px;text-align:left;}
    tbody tr:nth-child(even){background:#181818;}
    tbody tr:hover{background:#222;transition:.2s;}

    /* Status */
    .status{padding:6px 12px;border-radius:999px;font-size:12px;border:1px solid transparent;}
    .ok{background:rgba(132,204,22,.12);border-color:rgba(132,204,22,.4);color:#d9f99d;}
    .bad{background:rgba(239,68,68,.12);border-color:rgba(239,68,68,.4);color:#fecaca;}

    /* Modal */
    .modal{position:fixed;inset:0;background:rgba(0,0,0,.65);display:none;align-items:center;justify-content:center;padding:16px;}
    .modal.show{display:flex;animation:fadeIn .3s ease;}
    @keyframes fadeIn{from{opacity:0;}to{opacity:1;}}
    .modal .dialog{width:100%;max-width:520px;background:#1e1e1e;padding:20px;border-radius:14px;box-shadow:0 0 18px rgba(212,175,55,0.5);}
    .modal label{display:block;margin-top:10px;color:#d4af37;font-size:0.9rem;}
    .modal input,.modal select{width:100%;padding:10px;margin-top:4px;border-radius:8px;border:1px solid #444;background:#111;color:#fff;}
    .btn{padding:10px 16px;border:none;border-radius:8px;cursor:pointer;background:linear-gradient(135deg,#d4af37,#8a6d1d);color:#000;font-weight:600;transition:.2s;}
    .btn:hover{transform:translateY(-2px);box-shadow:0 4px 10px rgba(212,175,55,0.4);}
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
        <a href="slots.php">Slots</a>
        <a href="bookings.php">Bookings</a>
        <a class="active" href="users.php">Users</a>
        <a href="payments.php">Payments</a>
        <a href="history.php">History</a>
        <a href="reports.php">Reports</a>
        <a href="logout.php">Logout</a>
      </nav>
    </aside>

    <main class="main">
      <div class="topbar">
        <form method="get" action="users.php" style="display:flex;gap:10px;align-items:center">
          <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search name, email, phone">
          <select name="role">
            <option value="">All Roles</option>
            <option value="User" <?= $role==='User'?'selected':'' ?>>User</option>
            <option value="Manager" <?= $role==='Manager'?'selected':'' ?>>Manager</option>
          </select>
          <select name="status">
            <option value="">All Status</option>
            <option value="Active" <?= $status==='Active'?'selected':'' ?>>Active</option>
            <option value="Blocked" <?= $status==='Blocked'?'selected':'' ?>>Blocked</option>
          </select>
          <button type="submit">Filter</button>
        </form>
      </div>

      <div class="content">
        <div class="widget">
          <div class="toolbar">
            <div>
              <div style="font-weight:700; font-size:18px;color:#f1c40f">Users</div>
              <div class="tag"><?= count($users) ?> records</div>
            </div>
            <div class="row-actions">
              <button class="btn-small" id="addBtn">Add User/Manager</button>
            </div>
          </div>

          <?php if ($success): ?><div class="alert-ok"><?= e($success) ?></div><?php endif; ?>
          <?php if ($error): ?><div class="error"><?= e($error) ?></div><?php endif; ?>

          <div class="table">
            <table>
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Role</th>
                  <th>Name</th>
                  <th>Email</th>
                  <th>Phone</th>
                  <th>Status</th>
                  <th>Registered</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!$users): ?>
                  <tr><td colspan="8" style="text-align:center; color:#666">No users found.</td></tr>
                <?php else: ?>
                  <?php foreach ($users as $u):
                    $cls = $u['Status'] === 'Active' ? 'ok' : 'bad';
                    $toggleTo = $u['Status'] === 'Active' ? 'Blocked' : 'Active';
                  ?>
                    <tr>
                      <td><?= e((string)$u['UserID']) ?></td>
                      <td><?= e($u['Role']) ?></td>
                      <td><?= e($u['Name']) ?></td>
                      <td><?= e($u['Email']) ?></td>
                      <td><?= e($u['Phone']) ?></td>
                      <td><span class="status <?= e($cls) ?>"><?= e($u['Status']) ?></span></td>
                      <td><?= e($u['RegistrationDate']) ?></td>
                      <td class="row-actions">
                        <form method="post" action="user_toggle_status.php" onsubmit="return confirm('Change status to <?= e($toggleTo) ?>?')">
                          <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                          <input type="hidden" name="UserID" value="<?= e((string)$u['UserID']) ?>">
                          <input type="hidden" name="NewStatus" value="<?= e($toggleTo) ?>">
                          <button class="btn-small" type="submit"><?= e($toggleTo) ?></button>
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

  <!-- Add Modal -->
  <div class="modal" id="userModal">
    <div class="dialog">
      <h2 style="margin:0 0 6px;color:#f1c40f">Add User/Manager</h2>
      <p style="margin-top:0;color:#aaa">Password stored in plain text (demo purpose only).</p>
      <form method="post" action="user_save.php" id="userForm" novalidate>
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <label>Role</label>
        <select name="Role" required>
          <option value="User">User</option>
          <option value="Manager">Manager</option>
        </select>
        <label>Name</label>
        <input name="Name" type="text" required>
        <label>Email</label>
        <input name="Email" type="email" required>
        <label>Phone</label>
        <input name="Phone" type="text" required>
        <label>Password</label>
        <input name="Password" type="text" required>
        <div style="display:flex; gap:10px; margin-top:12px">
          <button class="btn" type="submit">Save</button>
          <button class="btn" type="button" id="closeBtn" style="background:linear-gradient(135deg,#ef4444,#f59e0b);color:#fff">Cancel</button>
        </div>
      </form>
    </div>
  </div>

  <script>
    const modal = document.getElementById('userModal');
    const addBtn = document.getElementById('addBtn');
    const closeBtn = document.getElementById('closeBtn');
    addBtn.addEventListener('click', ()=> modal.classList.add('show'));
    closeBtn.addEventListener('click', ()=> modal.classList.remove('show'));
    modal.addEventListener('click', (e)=> { if (e.target === modal) modal.classList.remove('show'); });
  </script>
</body>
</html>
