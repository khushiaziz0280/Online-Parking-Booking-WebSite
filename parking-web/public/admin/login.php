<?php
require_once __DIR__ . '/../../app/config.php';
require_once __DIR__ . '/../../app/auth.php';
require_once __DIR__ . '/../../app/csrf.php';
require_once __DIR__ . '/../../app/helpers.php';

if (admin_logged_in()) redirect('admin/dashboard.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_validate($_POST['csrf'] ?? '')) {
        $error = 'Invalid request. Please refresh and try again.';
    } else {
        $pass = $_POST['password'] ?? '';
        if ($pass === '') $error = 'Password is required.';
        else if (admin_login_static($pass)) redirect('admin/dashboard.php');
        else $error = 'Invalid admin password.';
    }
}
$csrf = csrf_token();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Admin Login • Smart Parking</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    body {
      margin:0;
      font-family: "Segoe UI", sans-serif;
      background: linear-gradient(135deg, #0a0a0a, #1a1a1a 50%, #0a0a0a);
      color: #f5f5f5;
      display:flex;
      justify-content:center;
      align-items:center;
      height:100vh;
    }
    .card {
      background: rgba(20,20,20,0.9);
      border: 1px solid rgba(255,215,0,0.4);
      box-shadow: 0 0 25px rgba(255,215,0,0.15);
      border-radius: 14px;
      padding: 30px 28px;
      width: 100%;
      max-width: 420px;
      animation: fadeIn 0.6s ease;
    }
    h1 {
      margin:0 0 6px;
      font-size: 26px;
      font-weight: 700;
      background: linear-gradient(90deg, #FFD700, #FFB800);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
    }
    p.muted {
      margin-top:0;
      font-size:14px;
      color:#aaa;
    }
    .input {
      margin-bottom:18px;
    }
    label {
      display:block;
      font-size:14px;
      margin-bottom:6px;
      color:#ddd;
    }
    input {
      width:100%;
      padding:12px;
      border-radius:8px;
      border:1px solid #333;
      background:#111;
      color:#f5f5f5;
      font-size:15px;
      transition: all .2s ease;
    }
    input:focus {
      border-color: #FFD700;
      outline:none;
      box-shadow: 0 0 8px rgba(255,215,0,0.4);
    }
    .btn {
      width:100%;
      padding:12px;
      border:none;
      border-radius:8px;
      background: linear-gradient(90deg,#FFD700,#FFB800);
      color:#000;
      font-weight:600;
      font-size:16px;
      cursor:pointer;
      transition: transform .2s ease, box-shadow .2s ease;
    }
    .btn:hover {
      transform: translateY(-2px);
      box-shadow:0 0 12px rgba(255,215,0,0.5);
    }
    .error {
      background: rgba(220,38,38,0.15);
      border:1px solid rgba(220,38,38,0.4);
      color:#f87171;
      padding:10px;
      border-radius:8px;
      margin-bottom:14px;
      font-size:14px;
    }
    @keyframes fadeIn {
      from {opacity:0; transform: translateY(-10px);}
      to {opacity:1; transform: translateY(0);}
    }
  </style>
</head>
<body>
  <div class="card">
    <h1>Admin Login</h1>
    <p class="muted">Enter the static admin password to continue.</p>
    <?php if ($error): ?><div class="error"><?= e($error) ?></div><?php endif; ?>
    <form method="post" autocomplete="off" novalidate>
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <div class="input">
        <label for="password">Admin Password</label>
        <input id="password" name="password" type="password" placeholder="••••••••" required>
      </div>
      <button class="btn" type="submit">Sign in</button>
    </form>
  </div>
</body>
</html>
