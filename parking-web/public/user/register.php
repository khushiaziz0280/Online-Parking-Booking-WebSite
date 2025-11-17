<?php
require_once __DIR__ . '/../../app/config.php';
require_once __DIR__ . '/../../app/db.php';
require_once __DIR__ . '/../../app/csrf.php';
require_once __DIR__ . '/../../app/helpers.php';

$cn = db_link();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_validate($_POST['csrf'] ?? '')) {
        $error = 'Invalid request.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $confirm_password = trim($_POST['confirm_password'] ?? '');

        if ($name === '' || $email === '' || $password === '' || $confirm_password === '') {
            $error = 'All fields are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Invalid email format.';
        } elseif ($password !== $confirm_password) {
            $error = 'Passwords do not match.';
        } else {
            $stmt = mysqli_prepare($cn, "SELECT UserID FROM user_table WHERE Email = ?");
            mysqli_stmt_bind_param($stmt, 's', $email);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            if (mysqli_num_rows($res) > 0) {
                $error = 'Email already exists.';
            } else {
                $stmtIns = mysqli_prepare($cn, "INSERT INTO user_table (Name, Email, Password, Status) VALUES (?, ?, ?, 'Active')");
                mysqli_stmt_bind_param($stmtIns, 'sss', $name, $email, $password);
                if ($stmtIns->execute()) {
                    $success = 'Registration successful, please login.';
                } else {
                    $error = 'Error creating account.';
                }
                $stmtIns->close();
            }
            mysqli_stmt_close($stmt);
        }
    }
}

$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Register - Smart Parking</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
  <style>
    body {
      margin: 0;
      padding: 0;
      background: linear-gradient(135deg, #0f2027, #203a43, #2c5364);
      font-family: 'Inter', sans-serif;
      display: flex;
      justify-content: center;
      align-items: center;
      min-height: 100vh;
      color: #f0f8ff;
    }

    .register-card {
      background: rgba(0, 20, 40, 0.6);
      backdrop-filter: blur(18px);
      border-radius: 16px;
      padding: 40px 32px;
      width: 100%;
      max-width: 460px;
      box-shadow: 0 0 25px rgba(0, 255, 255, 0.2);
      animation: fadeIn 0.7s ease-out;
    }

    h1 {
      font-size: 2rem;
      margin-bottom: 20px;
      text-align: center;
      color: #00fff7;
      text-shadow: 0 0 8px rgba(0, 255, 247, 0.3);
    }

    .input {
      margin-bottom: 18px;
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
      border-radius: 8px;
      background: rgba(255, 255, 255, 0.08);
      color: #fff;
      font-size: 1rem;
    }

    .input input:focus {
      outline: none;
      box-shadow: 0 0 8px rgba(0, 255, 255, 0.4);
    }

    .btn {
      width: 100%;
      padding: 12px;
      background: linear-gradient(to right, #00fff7, #00bcd4);
      border: none;
      border-radius: 8px;
      color: #000;
      font-size: 1.1rem;
      font-weight: bold;
      cursor: pointer;
      transition: background 0.3s ease;
    }

    .btn:hover {
      background: linear-gradient(to right, #00e5ff, #00acc1);
    }

    .muted {
      margin-top: 14px;
      text-align: center;
      font-size: 0.95rem;
      color: #c1eaff;
    }

    .muted a {
      color: #00e5ff;
      text-decoration: none;
    }

    .muted a:hover {
      text-decoration: underline;
    }

    .error, .alert-ok {
      background-color: rgba(255, 100, 100, 0.15);
      border: 1px solid #ff6b6b;
      padding: 12px;
      border-radius: 8px;
      margin-bottom: 20px;
      color: #ffaaaa;
    }

    .alert-ok {
      background-color: rgba(100, 255, 150, 0.12);
      border: 1px solid #00e676;
      color: #b2fccc;
    }

    @keyframes fadeIn {
      from { opacity: 0; transform: scale(0.95);}
      to { opacity: 1; transform: scale(1);}
    }
  </style>
</head>
<body>
  <div class="register-card">
    <h1>Create an Account</h1>
    <?php if ($error): ?>
      <div class="error"><?= e($error) ?></div>
    <?php elseif ($success): ?>
      <div class="alert-ok"><?= e($success) ?></div>
    <?php endif; ?>

    <form method="post" autocomplete="off" novalidate>
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>" />
      <div class="input">
        <label>Name</label>
        <input type="text" name="name" required />
      </div>
      <div class="input">
        <label>Email</label>
        <input type="email" name="email" required />
      </div>
      <div class="input">
        <label>Password</label>
        <input type="password" name="password" required />
      </div>
      <div class="input">
        <label>Confirm Password</label>
        <input type="password" name="confirm_password" required />
      </div>
      <button class="btn" type="submit">Register</button>
      <div class="muted">
        Already have an account? <a href="login.php">Login here</a>
      </div>
    </form>
  </div>
</body>
</html>
