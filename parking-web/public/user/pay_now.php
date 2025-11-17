<?php
require_once __DIR__ . '/../../app/config.php';
require_once __DIR__ . '/../../app/user_auth.php';
require_once __DIR__ . '/../../app/helpers.php';
require_once __DIR__ . '/../../app/db.php';
require_once __DIR__ . '/../../app/csrf.php';
require_once __DIR__ . '/../../app/flash.php';
require_user();
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_validate($_POST['csrf'] ?? '')) { flash_set('err','Invalid request.'); header('Location: ' . APP_URL . '/user/bookings.php'); exit; }

$BookingID = $_POST['BookingID'] ?? '';
if (!ctype_digit((string)$BookingID)) { flash_set('err','Invalid booking.'); header('Location: ' . APP_URL . '/user/bookings.php'); exit; }
$cn = db_link();
// Mark payment success (UPI mock)
$stmt = mysqli_prepare($cn, "UPDATE payment_table SET Status='Success', PaymentTime=NOW() WHERE BookingID=?");
mysqli_stmt_bind_param($stmt, "i", $BookingID);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);
flash_set('ok','Payment successful (mock).');
header('Location: ' . APP_URL . '/user/bookings.php'); exit;
