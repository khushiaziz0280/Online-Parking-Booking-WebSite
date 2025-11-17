<?php
require_once __DIR__ . '/../../app/config.php';
require_once __DIR__ . '/../../app/auth.php';
require_once __DIR__ . '/../../app/helpers.php';
require_once __DIR__ . '/../../app/db.php';
require_once __DIR__ . '/../../app/csrf.php';
require_once __DIR__ . '/../../app/flash.php';
require_once __DIR__ . '/../../app/validate.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_validate($_POST['csrf'] ?? '')) {
    flash_set('err', 'Invalid request.');
    redirect('admin/bookings.php');
}

$BookingID = $_POST['BookingID'] ?? '';
$StartTime = trim($_POST['StartTime'] ?? '');
$EndTime   = trim($_POST['EndTime'] ?? '');
$P_Status  = trim($_POST['P_Status'] ?? '');
$SlotID    = trim($_POST['SlotID'] ?? ''); // optional; when provided, reassign

if (!ctype_digit((string)$BookingID)) {
    flash_set('err', 'Invalid BookingID.');
    redirect('admin/bookings.php');
}
if (!dt_valid($StartTime) || !dt_valid($EndTime)) {
    flash_set('err', 'Invalid start or end time.');
    redirect('admin/bookings.php');
}
$StartTime = to_mysql_dt($StartTime);
$EndTime   = to_mysql_dt($EndTime);
if (strtotime($EndTime) <= strtotime($StartTime)) {
    flash_set('err', 'End time must be after start time.');
    redirect('admin/bookings.php');
}
$allowed = ['Pending','Confirmed','Cancelled','Completed'];
if (!in_array($P_Status, $allowed, true)) {
    flash_set('err', 'Invalid status.');
    redirect('admin/bookings.php');
}

$cn = db_link();

// If reassigning to another slot, check conflicts in target slot
if ($SlotID !== '') {
    if (!ctype_digit($SlotID)) {
        flash_set('err', 'Invalid SlotID.');
        redirect('admin/bookings.php');
    }
    $sql = "SELECT COUNT(*) AS c FROM booking_table 
            WHERE SlotID=? 
              AND BookingID<>?
              AND P_Status IN ('Pending','Confirmed')
              AND NOT (EndTime <= ? OR StartTime >= ?)";
    $stmt = mysqli_prepare($cn, $sql);
    mysqli_stmt_bind_param($stmt, "iiss", $SlotID, $BookingID, $StartTime, $EndTime);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);
    if ((int)$row['c'] > 0) {
        flash_set('err', 'Selected slot is not available in the given time window.');
        redirect('admin/bookings.php');
    }
}

// Build update
if ($SlotID === '') {
    $sql = "UPDATE booking_table SET StartTime=?, EndTime=?, P_Status=? WHERE BookingID=?";
    $stmt = mysqli_prepare($cn, $sql);
    mysqli_stmt_bind_param($stmt, "sssi", $StartTime, $EndTime, $P_Status, $BookingID);
} else {
    $sql = "UPDATE booking_table SET StartTime=?, EndTime=?, P_Status=?, SlotID=? WHERE BookingID=?";
    $stmt = mysqli_prepare($cn, $sql);
    $sid = (int)$SlotID;
    mysqli_stmt_bind_param($stmt, "sssii", $StartTime, $EndTime, $P_Status, $sid, $BookingID);
}
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

flash_set('ok', 'Booking updated successfully.');
redirect('admin/bookings.php');
