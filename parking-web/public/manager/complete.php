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
  header('Location: ' . APP_URL . '/manager/complete_window.php'); exit;
}
$BookingID = $_POST['BookingID'] ?? '';
$OTP       = $_POST['OTP'] ?? '';
if (!ctype_digit((string)$BookingID) || !ctype_digit((string)$OTP)) {
  flash_set('err','Invalid data.');
  header('Location: ' . APP_URL . '/manager/complete_window.php'); exit;
}

$cn = db_link();

// Load booking and related info
$stmt = mysqli_prepare($cn, "
  SELECT b.BookingID, b.UserID, b.SlotID, b.VehicleNo, b.StartTime, b.EndTime, b.P_Status, b.OTP,
         b.UserName, b.SlotName, b.PhoneNo, b.PaymentID,
         ps.SlotNumber, ps.Location
  FROM booking_table b
  LEFT JOIN parking_slot ps ON ps.SlotID=b.SlotID
  WHERE b.BookingID=?
");
mysqli_stmt_bind_param($stmt, "i", $BookingID);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$b = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$b) { flash_set('err','Booking not found.'); header('Location: ' . APP_URL . '/manager/complete_window.php'); exit; }
if ($b['P_Status'] !== 'Confirmed') { flash_set('err','Only confirmed bookings can be completed.'); header('Location: ' . APP_URL . '/manager/complete_window.php'); exit; }
if ((int)$OTP !== (int)$b['OTP']) { flash_set('err','OTP mismatch.'); header('Location: ' . APP_URL . '/manager/complete_window.php'); exit; }

// Completion window: from 5 min before EndTime to 10 min after EndTime, server-enforced
$stmt = mysqli_prepare($cn, "
  SELECT (NOW() BETWEEN (EndTime - INTERVAL 5 MINUTE) AND (EndTime  INTERVAL 10 MINUTE)) AS ok
  FROM booking_table WHERE BookingID=?
");
mysqli_stmt_bind_param($stmt, "i", $BookingID);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$ok = (int)(mysqli_fetch_assoc($res)['ok'] ?? 0);
mysqli_stmt_close($stmt);
if ($ok !== 1) { flash_set('err','Outside completion window.'); header('Location: ' . APP_URL . '/manager/complete_window.php'); exit; }

// Mark booking as Completed
$stmt = mysqli_prepare($cn, "UPDATE booking_table SET P_Status='Completed' WHERE BookingID=?");
mysqli_stmt_bind_param($stmt, "i", $BookingID);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

// Archive to booking_history using existing details and payment
// Pull payment details if PaymentID is set
$pay = ['PaymentID'=>null,'PaymentMethod'=>null,'Amount'=>0.0];
if (!empty($b['PaymentID'])) {
  $stmt = mysqli_prepare($cn, "SELECT PaymentID, PaymentMethod, Amount FROM payment_table WHERE PaymentID=?");
  mysqli_stmt_bind_param($stmt, "i", $b['PaymentID']);
  mysqli_stmt_execute($stmt);
  $res = mysqli_stmt_get_result($stmt);
  $pr = mysqli_fetch_assoc($res);
  mysqli_stmt_close($stmt);
  if ($pr) {
    $pay['PaymentID']     = (int)$pr['PaymentID'];
    $pay['PaymentMethod'] = $pr['PaymentMethod'];
    $pay['Amount']        = (float)$pr['Amount'];
  }
}

// Use fallbacks if SlotName/UserName missing
$userName = $b['UserName'] ?? '';
$slotName = $b['SlotName'] ?: (($b['Location'] ?? '') . ' • ' . ($b['SlotNumber'] ?? ''));

// Insert into history
$stmt = mysqli_prepare($cn, "
  INSERT INTO booking_history
    (userId, bookingId, paymentId, User_Name, Phone_No, Vehicle_No, StartTime, EndTime, SlotName, Payment_Method, Payment_Amount)
  VALUES (?,?,?,?,?,?,?,?,?,?,?)
");
$pid     = $pay['PaymentID'] ?: null;               // may be null
$pmethod = $pay['PaymentMethod'] ?: 'UPI';          // default label if missing
$pamt    = $pay['Amount'] ?? 0.0;

mysqli_stmt_bind_param(
  $stmt,
  "iissssssssd",
  $b['UserID'],
  $b['BookingID'],
  $pid,
  $userName,
  $b['PhoneNo'],
  $b['VehicleNo'],
  $b['StartTime'],
  $b['EndTime'],
  $slotName,
  $pmethod,
  $pamt
);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

flash_set('ok','Booking completed and archived.');
header('Location: ' . APP_URL . '/manager/complete_window.php'); exit;
