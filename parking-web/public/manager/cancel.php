<?php
require_once __DIR__ . '/../../app/config.php';
require_once __DIR__ . '/../../app/manager_auth.php';
require_once __DIR__ . '/../../app/helpers.php';
require_once __DIR__ . '/../../app/csrf.php';
require_once __DIR__ . '/../../app/flash.php';
require_once __DIR__ . '/../../app/db.php';
require_manager();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_validate($_POST['csrf'] ?? '')) {
  flash_set('err','Invalid request.');
  header('Location: ' . APP_URL . '/manager/cancel_window.php'); exit;
}

$BookingID = $_POST['BookingID'] ?? '';
if (!ctype_digit((string)$BookingID)) {
  flash_set('err','Invalid booking.');
  header('Location: ' . APP_URL . '/manager/cancel_window.php'); exit;
}

$cn = db_link();

// Enforce no‑show rule on server: only cancel if past StartTime + 15 minutes and current status is Pending/Confirmed
$sql = "
UPDATE booking_table 
SET P_Status='Cancelled'
WHERE BookingID=? 
  AND P_Status IN ('Pending','Confirmed')
  AND NOW() > (StartTime + INTERVAL 15 MINUTE)
";
$stmt = mysqli_prepare($cn, $sql);
mysqli_stmt_bind_param($stmt, "i", $BookingID);
mysqli_stmt_execute($stmt);
$affected = mysqli_stmt_affected_rows($stmt);
mysqli_stmt_close($stmt);

if ($affected > 0) {
  flash_set('ok','Booking cancelled as no‑show.');
} else {
  // Not eligible (window not reached or already handled)
  flash_set('err','Not eligible to cancel. Either within arrival window or already processed.');
}

header('Location: ' . APP_URL . '/manager/cancel_window.php'); exit;
