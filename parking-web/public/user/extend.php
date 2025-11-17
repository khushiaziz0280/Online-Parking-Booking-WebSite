<?php
require_once __DIR__ . '/../../app/config.php';
require_once __DIR__ . '/../../app/user_auth.php';
require_once __DIR__ . '/../../app/helpers.php';
require_once __DIR__ . '/../../app/db.php';
require_user();
$cn = db_link();
$BookingID = $_GET['BookingID'] ?? '';
if (!ctype_digit((string)$BookingID)) { header('Location: ' . APP_URL . '/user/bookings.php'); exit; }

// Fetch booking + alternatives if conflict
$sql = "SELECT b.BookingID, b.SlotID, b.EndTime, ps.Location, ps.SlotNumber FROM booking_table b JOIN parking_slot ps ON ps.SlotID=b.SlotID WHERE b.BookingID=?";
$stmt = mysqli_prepare($cn, $sql);
mysqli_stmt_bind_param($stmt, "i", $BookingID);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$bk = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);
if (!$bk){ header('Location: ' . APP_URL . '/user/bookings.php'); exit; }
?>
<!doctype html><html><head><meta charset="utf-8"><title>Extend Booking</title><meta name="viewport" content="width=device-width, initial-scale=1"><link rel="stylesheet" href="../assets/css/base.css"></head>
<body><div class="center"><div class="card" style="max-width:520px">
<h1 style="margin:0 0 8px">Extend Booking #<?= e((string)$bk['BookingID']) ?></h1>
<p class="muted">Current slot: <?= e($bk['Location'] . ' • ' . $bk['SlotNumber']) ?></p>
<form method="post" action="extend_save.php" autocomplete="off">
<input type="hidden" name="BookingID" value="<?= e((string)$bk['BookingID']) ?>">
<div class="input"><label>New End Time</label><input type="datetime-local" name="NewEndTime" required></div>
<div class="input"><label>Prefer different slot if current is reserved?</label><select name="AllowReassign"><option value="Yes">Yes</option><option value="No">No</option></select></div>
<button class="btn" type="submit">Submit</button>
</form>
</div></div></body></html>
