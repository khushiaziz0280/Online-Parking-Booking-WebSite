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
$UserID = $_POST['UserID'] ?? '';
$NewStatus = $_POST['NewStatus'] ?? '';
if (!ctype_digit((string)$UserID) || !in_array($NewStatus, ['Active','Blocked'], true)) {
    flash_set('err', 'Invalid input.');
    redirect('admin/users.php');
}

$cn = db_link();
$sql = "UPDATE user_table SET Status=? WHERE UserID=?";
$stmt = mysqli_prepare($cn, $sql);
$uid = (int)$UserID;
mysqli_stmt_bind_param($stmt, "si", $NewStatus, $uid);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

flash_set('ok', 'User status updated.');
redirect('admin/users.php');
