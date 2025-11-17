<?php
require_once __DIR__ . '/../../app/config.php';
require_once __DIR__ . '/../../app/auth.php';
require_once __DIR__ . '/../../app/helpers.php';
require_once __DIR__ . '/../../app/db.php';
require_once __DIR__ . '/../../app/csrf.php';
require_once __DIR__ . '/../../app/flash.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_validate($_POST['csrf'] ?? '')) {
    flash_set('err', 'Invalid request.');
    redirect('admin/users.php');
}

$Role = $_POST['Role'] ?? '';
$Name = trim($_POST['Name'] ?? '');
$Email = trim($_POST['Email'] ?? '');
$Phone = trim($_POST['Phone'] ?? '');
$Password = trim($_POST['Password'] ?? '');

if (!in_array($Role, ['User','Manager'], true)) { flash_set('err','Invalid role.'); redirect('admin/users.php'); }
if ($Name === '' || $Email === '' || $Phone === '' || $Password === '') { flash_set('err','All fields are required.'); redirect('admin/users.php'); }
if (!filter_var($Email, FILTER_VALIDATE_EMAIL)) { flash_set('err','Invalid email.'); redirect('admin/users.php'); }
if (strlen($Password) > 30) { flash_set('err','Password too long for schema (30 chars).'); redirect('admin/users.php'); }

$cn = db_link();

// Unique email check (optional if not unique in schema)
$sql = "SELECT COUNT(*) AS c FROM user_table WHERE Email=?";
$stmt = mysqli_prepare($cn, $sql);
mysqli_stmt_bind_param($stmt, "s", $Email);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);
if ((int)$row['c'] > 0) {
    flash_set('err', 'Email already exists.');
    redirect('admin/users.php');
}

$sql = "INSERT INTO user_table (Role, Name, Email, Password, Phone, Status, RegistrationDate) VALUES (?,?,?,?,?,'Active', NOW())";
$stmt = mysqli_prepare($cn, $sql);
mysqli_stmt_bind_param($stmt, "sssss", $Role, $Name, $Email, $Password, $Phone);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

flash_set('ok', 'User created successfully.');
redirect('admin/users.php');
