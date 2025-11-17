<?php
require_once __DIR__ . '/../../app/config.php';
require_once __DIR__ . '/../../app/manager_auth.php';
require_once __DIR__ . '/../../app/helpers.php';
require_once __DIR__ . '/../../app/csrf.php';
require_once __DIR__ . '/../../app/flash.php';
require_once __DIR__ . '/../../app/db.php';
require_manager();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_validate($_POST['csrf'] ?? '')) {
  flash_set('err','Invalid request.'); header('Location: ' . APP_URL . '/manager/bookings.php'); exit;
}
$BookingID = $_POST['BookingID'] ?? '';
$OTP = $_POST['OTP'] ?? '';
if (!ctype_digit((string)$BookingID) || !ctype_digit((string)$OTP)) {
  flash_set('err','Invalid data.'); header('Location: ' . APP_URL . '/manager/bookings.php'); exit;
}
$cn = db_link();
// Fetch booking
$stmt = mysqli_prepare($cn, "SELECT StartTime, P_Status, OTP FROM booking_table WHERE BookingID=?");
mysqli_stmt_bind_param($stmt, "i", $BookingID);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$b = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$b) { flash_set('err','Booking not found.'); header('Location: ' . APP_URL . '/manager/bookings.php'); exit; }

// Time window: 5 minutes before to 15 after StartTime
$stmt = mysqli_prepare($cn, "SELECT 
  (NOW() BETWEEN (StartTime - INTERVAL 5 MINUTE) AND (StartTime + INTERVAL 15 MINUTE)) AS ok
  FROM booking_table WHERE BookingID=?");
mysqli_stmt_bind_param($stmt, "i", $BookingID);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$w = mysqli_fetch_assoc($res)['ok'] ?? 0;
mysqli_stmt_close($stmt);

if ((int)$w !== 1) { flash_set('err','Outside confirm window.'); header('Location: ' . APP_URL . '/manager/bookings.php'); exit; }
if ($b['P_Status'] === 'Cancelled' || $b['P_Status'] === 'Completed') { flash_set('err','Invalid status.'); header('Location: ' . APP_URL . '/manager/bookings.php'); exit; }
if ((int)$OTP !== (int)$b['OTP']) { flash_set('err','OTP mismatch.'); header('Location: ' . APP_URL . '/manager/bookings.php'); exit; }

// Confirm
$stmt = mysqli_prepare($cn, "UPDATE booking_table SET P_Status='Confirmed' WHERE BookingID=?");
mysqli_stmt_bind_param($stmt, "i", $BookingID);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

flash_set('ok','Booking confirmed.');
header('Location: ' . APP_URL . '/manager/bookings.php'); exit;
