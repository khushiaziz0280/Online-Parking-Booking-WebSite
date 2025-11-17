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
  header('Location: ' . APP_URL . '/manager/extend_window.php'); exit;
}
$BookingID = $_POST['BookingID'] ?? '';
$NewEnd    = trim($_POST['NewEndTime'] ?? '');
if (!ctype_digit((string)$BookingID) || $NewEnd===''){ flash_set('err','Invalid data.'); header('Location: ' . APP_URL . '/manager/extend_window.php'); exit; }

$cn = db_link();

// Fetch current booking (Confirmed only), including PaymentID
$stmt = mysqli_prepare($cn, "SELECT SlotID, EndTime, UserID, PaymentID FROM booking_table WHERE BookingID=? AND P_Status='Confirmed'");
mysqli_stmt_bind_param($stmt, "i", $BookingID);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$b = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);
if (!$b) { flash_set('err','Only confirmed bookings can be extended.'); header('Location: ' . APP_URL . '/manager/extend_window.php'); exit; }

// Normalize NewEnd from datetime-local to 'Y-m-d H:i:s'
$normNew = str_replace('T', ' ', $NewEnd);
if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $normNew)) { $normNew .= ':00'; }

// Validate: NewEnd > NOW and > old EndTime
$stmt = mysqli_prepare($cn, "
  SELECT 
    (STR_TO_DATE(?, '%Y-%m-%d %H:%i:%s') > NOW()) AS gt_now,
    (STR_TO_DATE(?, '%Y-%m-%d %H:%i:%s') > EndTime) AS gt_old
  FROM booking_table WHERE BookingID=?
");
mysqli_stmt_bind_param($stmt, "ssi", $normNew, $normNew, $BookingID);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$flags = mysqli_fetch_assoc($res) ?: ['gt_now'=>0,'gt_old'=>0];
mysqli_stmt_close($stmt);
if ((int)$flags['gt_now'] !== 1) { flash_set('err','New end must be after current time.'); header('Location: ' . APP_URL . '/manager/extend_window.php'); exit; }
if ((int)$flags['gt_old'] !== 1) { flash_set('err','New end must be after previous end time.'); header('Location: ' . APP_URL . '/manager/extend_window.php'); exit; }

// Conflict check on same slot in new window
$sql = "SELECT COUNT(*) AS c FROM booking_table 
        WHERE SlotID=? 
          AND BookingID<>?
          AND P_Status IN ('Pending','Confirmed')
          AND NOT (EndTime <= (SELECT EndTime FROM booking_table WHERE BookingID=?) 
                   OR StartTime >= ?)";
$stmt = mysqli_prepare($cn, $sql);
mysqli_stmt_bind_param($stmt, "iiis", $b['SlotID'], $BookingID, $BookingID, $normNew);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$cnt = (int)(mysqli_fetch_assoc($res)['c'] ?? 0);
mysqli_stmt_close($stmt);
if ($cnt > 0) {
  flash_set('err','Current slot reserved in the new window. Reassign required.');
  header('Location: ' . APP_URL . '/manager/extend_window.php'); exit;
}

// Fetch slot ExtraCharge
$stmt = mysqli_prepare($cn, "SELECT ExtraCharge FROM parking_slot WHERE SlotID=?");
mysqli_stmt_bind_param($stmt, "i", $b['SlotID']);
mysqli_stmt_execute($stmt);
$res  = mysqli_stmt_get_result($stmt);
$slot = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);
$extra = (int)($slot['ExtraCharge'] ?? 0);

// Update booking EndTime
$stmt = mysqli_prepare($cn, "UPDATE booking_table SET EndTime=? WHERE BookingID=?");
mysqli_stmt_bind_param($stmt, "si", $normNew, $BookingID);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

// Increment ExtraCharge in existing payment row instead of creating a new payment
if (!empty($b['PaymentID'])) {
  $stmt = mysqli_prepare($cn, "UPDATE payment_table SET ExtraCharge = COALESCE(ExtraCharge,0) + ?, Status='Pending' WHERE PaymentID=?");
  mysqli_stmt_bind_param($stmt, "ii", $extra, $b['PaymentID']);
  mysqli_stmt_execute($stmt);
  mysqli_stmt_close($stmt);
  flash_set('ok','Booking extended. Extra charge added to existing payment.');
} else {
  // No PaymentID linked — per requirement, do NOT create new payment
  // Optionally, inform manager to collect later
  flash_set('ok','Booking extended. Note: No existing payment linked; extra charge not recorded.');
}

header('Location: ' . APP_URL . '/manager/extend_window.php'); exit;
