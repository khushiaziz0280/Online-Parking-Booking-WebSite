<?php
require_once __DIR__ . '/../../app/config.php';
require_once __DIR__ . '/../../app/manager_auth.php';
require_once __DIR__ . '/../../app/csrf.php';
require_once __DIR__ . '/../../app/helpers.php';

if (manager_logged_in()) { header('Location: ' . APP_URL . '/manager/dashboard.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_validate($_POST['csrf'] ?? '')) {
        $error = 'Invalid request.';
    } else {
        $email = trim($_POST['Email'] ?? '');
        $pass  = trim($_POST['Password'] ?? '');
        if ($email === '' || $pass === '') {
            $error = 'Email and password are required.';
        } else {
            if (manager_login_db($email, $pass)) {
                header('Location: ' . APP_URL . '/manager/dashboard.php'); exit;
            } else {
                $error = 'Invalid credentials or inactive manager.';
            }
        }
    }
}
$csrf = csrf_token();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><title>Manager Login</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="../assets/css/base.css">
  <style>
    :root {
      --dark: #0d0f0e;
      --card-bg: #1b1f1c;
      --emerald: #00c16a;
      --text: #f8fafc;
      --muted: #9ba09d;
      --border: #243028;
    }
    body {
      background: var(--dark);
      color: var(--text);
      font-family: system-ui, sans-serif;
      margin: 0;
      display: flex;
      justify-content: center;
      align-items: center;
      min-height: 100vh;
    }
    .card {
      background: var(--card-bg);
      border: 1px solid var(--border);
      border-radius: 16px;
      padding: 30px;
      max-width: 420px;
      width: 100%;
      box-shadow: 0 0 18px rgba(0,0,0,0.6);
    }
    h1 {
      color: var(--emerald);
      margin: 0 0 8px;
      font-size: 24px;
      text-align: center;
    }
    p.muted {
      margin-top: 0;
      text-align: center;
      color: var(--muted);
    }
    .error {
      background: rgba(255,0,0,0.1);
      border: 1px solid rgba(255,0,0,0.3);
      color: #ff6b6b;
      padding: 10px;
      border-radius: 8px;
      margin-bottom: 12px;
      font-size: 14px;
      text-align: center;
    }
    .input {
      margin-bottom: 16px;
    }
    .input label {
      display: block;
      font-size: 14px;
      margin-bottom: 6px;
      color: var(--muted);
    }
    .input input {
      width: 100%;
      padding: 10px 14px;
      border-radius: 10px;
      border: 1px solid var(--border);
      background: #111512;
      color: var(--text);
      font-size: 15px;
    }
    .input input:focus {
      border-color: var(--emerald);
      outline: none;
      box-shadow: 0 0 0 2px rgba(0,193,106,0.2);
    }
    .btn {
      width: 100%;
      padding: 12px;
      border: none;
      border-radius: 10px;
      background: var(--emerald);
      color: #fff;
      font-size: 16px;
      font-weight: 600;
      cursor: pointer;
      transition: background .2s;
    }
    .btn:hover {
      background: #00a85c;
    }
    .muted-note {
      margin-top: 12px;
      color: var(--muted);
      font-size: 13px;
      text-align: center;
    }
  </style>
</head>
<body>
  <div class="card">
    <h1>System Manager</h1>
    <p class="muted">Sign in with manager account</p>
    <?php if ($error): ?><div class="error"><?= e($error) ?></div><?php endif; ?>
    <form method="post" autocomplete="off" novalidate>
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <div class="input">
        <label>Email</label>
        <input name="Email" type="email" placeholder="manager@example.com" required>
      </div>
      <div class="input">
        <label>Password</label>
        <input name="Password" type="password" placeholder="••••••••" required>
      </div>
      <button class="btn" type="submit">Sign in</button>
    </form>
    <div class="muted-note">
      Need an account? Ask admin to create a Manager user in Admin > Users.
    </div>
  </div>
</body>
</html>
