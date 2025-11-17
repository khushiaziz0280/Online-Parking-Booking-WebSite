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
    redirect('admin/slots.php');
}

$SlotID      = trim($_POST['SlotID'] ?? '');
$Location    = trim($_POST['Location'] ?? '');
$SlotNumber  = trim($_POST['SlotNumber'] ?? '');
$RatePerHour = trim($_POST['RatePerHour'] ?? '');
$ExtraCharge = trim($_POST['ExtraCharge'] ?? '');

if ($Location === '' || $SlotNumber === '' || $RatePerHour === '' || $ExtraCharge === '') {
    flash_set('err', 'All fields are required.');
    redirect('admin/slots.php');
}
if (!is_numeric($RatePerHour) || (float)$RatePerHour < 0) {
    flash_set('err', 'Rate Per Hour must be a non-negative number.');
    redirect('admin/slots.php');
}
if (!ctype_digit($ExtraCharge) || (int)$ExtraCharge < 0) {
    flash_set('err', 'Extra Charge must be a non-negative integer.');
    redirect('admin/slots.php');
}

$cn = db_link();
if ($SlotID === '') {
    // Insert
    $sql = "INSERT INTO parking_slot (Location, SlotNumber, RatePerHour, ExtraCharge) VALUES (?,?,?,?)";
    $stmt = mysqli_prepare($cn, $sql);
    $rph = (float)$RatePerHour;
    $exc = (int)$ExtraCharge;
    mysqli_stmt_bind_param($stmt, "ssdi", $Location, $SlotNumber, $rph, $exc);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    flash_set('ok', 'Slot added successfully.');
} else {
    // Update
    if (!ctype_digit($SlotID)) {
        flash_set('err', 'Invalid SlotID.');
        redirect('admin/slots.php');
    }
    $sql = "UPDATE parking_slot SET Location=?, SlotNumber=?, RatePerHour=?, ExtraCharge=? WHERE SlotID=?";
    $stmt = mysqli_prepare($cn, $sql);
    $rph = (float)$RatePerHour;
    $exc = (int)$ExtraCharge;
    $sid = (int)$SlotID;
    mysqli_stmt_bind_param($stmt, "ssdii", $Location, $SlotNumber, $rph, $exc, $sid);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    flash_set('ok', 'Slot updated successfully.');
}

redirect('admin/slots.php');
