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
    redirect('admin/bookings.php');
}
$BookingID = $_POST['BookingID'] ?? '';
if (!ctype_digit((string)$BookingID)) {
    flash_set('err', 'Invalid BookingID.');
    redirect('admin/bookings.php');
}

$cn = db_link();
$sql = "UPDATE booking_table SET P_Status='Cancelled' WHERE BookingID=?";
$stmt = mysqli_prepare($cn, $sql);
mysqli_stmt_bind_param($stmt, "i", $BookingID);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

flash_set('ok', 'Booking cancelled.');
redirect('admin/bookings.php');
