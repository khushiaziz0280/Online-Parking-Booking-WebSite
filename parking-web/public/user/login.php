<?php
require_once __DIR__ . '/../../app/config.php';
require_once __DIR__ . '/../../app/db.php';
require_once __DIR__ . '/../../app/csrf.php';
require_once __DIR__ . '/../../app/helpers.php';
require_once __DIR__ . '/../../app/user_auth.php';

if (user_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

$cn = db_link();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_validate($_POST['csrf'] ?? '')) {
        $error = 'Invalid request.';
    } else {
        $Email = trim($_POST['Email'] ?? '');
        $Password = trim($_POST['Password'] ?? '');

        if ($Email === '' || $Password === '') {
            $error = 'Email and password are required.';
        } else {
            $stmt = mysqli_prepare($cn, "SELECT UserID, Name, Email, Password, Status FROM user_table WHERE Email = ? LIMIT 1");
            mysqli_stmt_bind_param($stmt, "s", $Email);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            $user = mysqli_fetch_assoc($res);
            mysqli_stmt_close($stmt);

            if (!$user || $user['Status'] !== 'Active' || $user['Password'] !== $Password) {
                $error = 'Invalid credentials or account inactive.';
            } else {
                user_login($user['UserID'], $user['Name'], $user['Email']);
                header('Location: dashboard.php');
                exit;
            }
        }
    }
}

$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>User Login - Smart Parking</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
  <style>
    body {
      margin: 0;
      padding: 0;
      font-family: 'Inter', sans-serif;
      background: linear-gradient(135deg, #0f2027, #203a43, #2c5364);
      color: #e0f7ff;
      display: flex;
      align-items: center;
      justify-content: center;
      min-height: 100vh;
    }

    .login-card {
      background: rgba(0, 20, 40, 0.65);
      backdrop-filter: blur(16px);
      padding: 40px;
      border-radius: 16px;
      width: 100%;
      max-width: 460px;
      box-shadow: 0 0 25px rgba(0, 255, 247, 0.15);
      animation: fadeIn 0.8s ease-in-out;
    }

    h1 {
      font-size: 2rem;
      margin-bottom: 10px;
      color: #00fff7;
      text-align: center;
      text-shadow: 0 0 8px rgba(0, 255, 247, 0.3);
    }

    .muted {
      text-align: center;
      color: #b0e3ff;
      margin-bottom: 25px;
      font-size: 0.95rem;
    }

    .input {
      margin-bottom: 20px;
    }

    .input label {
      display: block;
      margin-bottom: 6px;
      font-weight: 600;
    }

    .input input {
      width: 100%;
      padding: 12px;
      border: none;
      border-radius: 10px;
      background: rgba(255, 255, 255, 0.08);
      color: #fff;
      font-size: 1rem;
    }

    .input input:focus {
      outline: none;
      box-shadow: 0 0 10px rgba(0, 255, 255, 0.4);
    }

    .btn {
      width: 100%;
      padding: 12px;
      border: none;
      border-radius: 10px;
      background: linear-gradient(to right, #00fff7, #00bcd4);
      color: #000;
      font-size: 1.1rem;
      font-weight: bold;
      cursor: pointer;
      transition: all 0.3s ease;
    }

    .btn:hover {
      background: linear-gradient(to right, #00e5ff, #00acc1);
    }

    .error {
      background-color: rgba(255, 100, 100, 0.15);
      border: 1px solid #ff6b6b;
      padding: 12px;
      border-radius: 10px;
      margin-bottom: 20px;
      color: #ffaaaa;
    }

    .muted a {
      color: #00e5ff;
      text-decoration: none;
    }

    .muted a:hover {
      text-decoration: underline;
    }

    @keyframes fadeIn {
      from {opacity: 0; transform: scale(0.95);}
      to {opacity: 1; transform: scale(1);}
    }
  </style>
</head>
<body>
  <div class="login-card">
    <h1>Welcome back</h1>
    <p class="muted">Login to manage your bookings</p>
    <?php if ($error): ?>
      <div class="error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" autocomplete="off" novalidate>
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>" />
      <div class="input">
        <label>Email</label>
        <input type="email" name="Email" required />
      </div>
      <div class="input">
        <label>Password</label>
        <input type="password" name="Password" required />
      </div>
      <button class="btn" type="submit">Login</button>
      <div class="muted" style="margin-top:16px;">
        New here? <a href="register.php">Create account</a>
      </div>
    </form>
  </div>
</body>
</html>
